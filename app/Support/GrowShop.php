<?php

namespace App\Support;

use App\Exceptions\InsufficientFunds;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Selling followers, likes and views from the customer's wallet.
 *
 * ── Rules ───────────────────────────────────────────────────────────────
 *
 *   DEBIT FIRST     the wallet debit and the order row are one transaction.
 *
 *   SEND ONCE       the provider cannot recognise a repeated order, so an order
 *                   is marked "sending" BEFORE the call and never sent again.
 *
 *   REFUND ONCE     when the provider clearly says no, cancels, or delivers only
 *                   part. An order can be closed only one time.
 *
 *   NO ANSWER       goes to "review" with an alert in laravel.log. It may have
 *                   gone through, so a person decides: php artisan followers:fix
 *
 *   STATUSES        new → sending → processing → delivered | partial | refunded
 *                   review (needs you)
 */
class GrowShop
{
    public const OPEN   = ['new', 'sending', 'processing', 'review'];
    private const TABLE = 'follower_orders';

    // ═════════════════════════ Prices ═════════════════════════

    public static function markupMode(): string
    {
        return strtolower(trim((string) GrowApi::setting('followers.markup_mode', 'percent'))) === 'flat' ? 'flat' : 'percent';
    }

    public static function markupValue(): float
    {
        return max(0, (float) GrowApi::setting('followers.markup_value', 35));
    }

    /** Naira for one unit of the provider's currency. Null means unknown, so nothing is sold. */
    public static function rate(): ?float
    {
        $own = (float) GrowApi::setting('followers.rate', 0);
        if ($own > 0) {
            return $own;
        }

        $local    = strtoupper((string) GrowApi::setting('numbers.currency.code', config('services.numbers.currency.code', 'NGN')));
        $currency = GrowApi::currency();

        if ($currency === $local) {
            return 1.0;
        }

        if ($currency === 'USD') {
            $usd = (float) GrowApi::setting('numbers.currency.usd_rate', config('services.numbers.currency.usd_rate', 1600));

            return $usd > 0 ? $usd : null;
        }

        if ($currency !== null) {
            Log::critical('Followers: closed. Set the rate for ' . $currency . ' in Admin, Settings, Followers.');
        }

        return null;
    }

    /** Selling price of one unit in millionths of a naira. Whole numbers, so PHP and the page agree. */
    public static function micro(array $service, float $rate): int
    {
        $percent = self::markupMode() === 'flat' ? 0 : self::markupValue();

        return max(1, (int) ceil($service['rate'] / 1000 * $rate * (1 + $percent / 100) * 1000000 - 0.0001));
    }

    /** Fixed profit per order in flat mode, else 0. */
    public static function flat(): int
    {
        return self::markupMode() === 'flat' ? (int) ceil(self::markupValue()) : 0;
    }

    /** Whole-naira total, rounded up. Null when it cannot be sold. */
    public static function price(array $service, int $quantity): ?int
    {
        $rate = self::rate();

        if (! $rate || $quantity < $service['min'] || $quantity > $service['max']) {
            return null;
        }

        return intdiv($quantity * self::micro($service, $rate) + 999999, 1000000) + self::flat();
    }

    // ═════════════════════════ Buying ═════════════════════════

    /**
     * Debits the wallet and writes the order. Does not contact the provider.
     *
     * @throws InsufficientFunds
     */
    public static function open(int $userId, array $service, string $link, int $quantity, int $total, string $requestId): object
    {
        $reference = 'GR' . strtoupper(Str::random(12));

        DB::transaction(function () use ($userId, $service, $link, $quantity, $total, $requestId, $reference) {
            self::walletMove($userId, -$total, 'purchase', $reference, mb_substr(number_format($quantity) . ' × ' . $service['name'], 0, 180));

            DB::table(self::TABLE)->insert([
                'user_id'      => $userId,
                'reference'    => $reference,
                'request_id'   => $requestId,
                'service'      => $service['id'],
                'product_name' => $service['name'],
                'platform'     => $service['platform'],
                'goal'         => $service['goal'],
                'link'         => $link,
                'quantity'     => $quantity,
                'total'        => $total,
                'refunded'     => 0,
                'currency'     => (string) config('services.numbers.currency.code', 'NGN'),
                'status'       => 'new',
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
        });

        return self::find($reference);
    }

    /** Sends a new order to the provider. Only the first caller ever gets through. */
    public static function send(object $order): object
    {
        $mine = DB::table(self::TABLE)->where('id', $order->id)->where('status', 'new')
            ->update(['status' => 'sending', 'updated_at' => now()]);

        if ($mine !== 1) {
            return self::find($order->reference);
        }

        $res   = GrowApi::add((string) $order->service, $order->link, (int) $order->quantity);
        $error = is_string($res['error'] ?? null) ? trim($res['error']) : null;

        if (! empty($res['order']) && is_scalar($res['order'])) {
            DB::table(self::TABLE)->where('id', $order->id)->where('status', 'sending')
                ->update(['status' => 'processing', 'provider_order' => (string) $res['order'], 'updated_at' => now()]);
        } elseif ($error || isset($res['_unsent'])) {
            if ($error && preg_match('/fund|balance/i', $error)) {
                Log::critical('Followers: YOUR PROVIDER BALANCE IS TOO LOW, orders are being refunded', ['ref' => $order->reference]);
            }
            DB::table(self::TABLE)->where('id', $order->id)->update(['last_error' => mb_substr($error ?? 'not sent', 0, 190)]);
            self::close($order, 'refunded', (float) $order->total);
        } else {
            self::review($order, 'no clear answer');
        }

        return self::find($order->reference);
    }

    /** Asks the provider about many orders at once and closes the finished ones. */
    public static function sync(iterable $orders): void
    {
        $byCode = [];

        foreach ($orders as $o) {
            if ($o->status === 'processing' && $o->provider_order) {
                $byCode[(string) $o->provider_order] = $o;
            }
        }

        foreach (array_chunk($byCode, 100, true) as $batch) {
            $all = GrowApi::statuses(array_map('strval', array_keys($batch)));

            foreach ($batch as $code => $order) {
                DB::table(self::TABLE)->where('id', $order->id)->where('status', 'processing')->update(['updated_at' => now()]);

                if (is_array($all[$code] ?? null)) {
                    try {
                        self::apply($order, $all[$code]);
                    } catch (\Throwable $e) {   // one bad order must not hold up the rest
                        Log::error('Followers: could not update order', ['ref' => $order->reference, 'error' => $e->getMessage()]);
                    }
                }
            }
        }
    }

    private static function apply(object $order, array $res): void
    {
        $status = strtolower(trim((string) ($res['status'] ?? '')));
        $left   = is_numeric($res['remains'] ?? null) ? min((int) $order->quantity, max(0, (int) $res['remains'])) : null;

        DB::table(self::TABLE)->where('id', $order->id)->where('status', 'processing')->update(array_filter([
            'remains'       => $left,
            'start_count'   => is_numeric($res['start_count'] ?? null) ? (int) $res['start_count'] : null,
            'cost'          => is_numeric($res['charge'] ?? null) ? (float) $res['charge'] : null,
            'cost_currency' => isset($res['currency']) ? substr((string) $res['currency'], 0, 8) : null,
        ], fn ($v) => $v !== null) + ['updated_at' => now()]);

        if ($status === 'completed') {
            self::close($order, 'delivered', 0);
        } elseif (in_array($status, ['canceled', 'cancelled', 'refunded'], true)) {
            self::close($order, 'refunded', (float) $order->total);
        } elseif ($status === 'partial') {
            if ($left === null) {
                self::review($order, 'partial without an amount');
            } elseif ($left === 0) {
                self::close($order, 'delivered', 0);
            } elseif ($left >= (int) $order->quantity) {
                self::close($order, 'refunded', (float) $order->total);
            } else {
                self::close($order, 'partial', round($order->total * $left / $order->quantity, 2));
            }
        }
    }

    /**
     * How far an order has gone, for the customer. "done" and "left" are null
     * until we really know: some services say "0 left" before they have started,
     * and that must not look like a finished order.
     *
     * @return array{quantity:int, done:?int, left:?int, start:?int, percent:int}
     */
    public static function progress(object $o): array
    {
        $all  = (int) $o->quantity;
        $left = $o->remains === null ? null : min($all, max(0, (int) $o->remains));

        $done = match ($o->status) {
            'delivered'             => $all,
            'refunded'              => 0,
            'partial'               => $left === null ? null : $all - $left,
            'processing', 'review'  => $left ? $all - $left : null,
            default                 => null,
        };

        return [
            'quantity' => $all,
            'done'     => $done,
            'left'     => $done === null ? null : $all - $done,
            'start'    => $o->start_count !== null && (int) $o->start_count > 0 ? (int) $o->start_count : null,
            'percent'  => $done === null ? 0 : (int) floor($done / max(1, $all) * 100),
        ];
    }

    /** Tidies up orders whose request was cut off by a crash or restart. */
    public static function rescue(): void
    {
        // Paid but never sent: nothing was ordered, so the money goes back.
        foreach (DB::table(self::TABLE)->where('status', 'new')->where('updated_at', '<', now()->subMinutes(5))->limit(50)->get() as $o) {
            $mine = DB::table(self::TABLE)->where('id', $o->id)->where('status', 'new')->update(['status' => 'sending', 'last_error' => 'not sent', 'updated_at' => now()]);
            if ($mine === 1) {
                self::close($o, 'refunded', (float) $o->total);
            }
        }

        // Cut off while sending: it may have gone through.
        foreach (DB::table(self::TABLE)->where('status', 'sending')->where('updated_at', '<', now()->subMinutes(5))->limit(50)->get() as $o) {
            self::review($o, 'stopped while sending');
        }
    }

    // ───────────────────── Decided by you ─────────────────────

    /** The order exists at the provider: carry on with their order number. */
    public static function attach(object $order, string $providerOrder): bool
    {
        return DB::table(self::TABLE)->where('id', $order->id)->where('status', 'review')
            ->update(['status' => 'processing', 'provider_order' => $providerOrder, 'last_error' => null, 'updated_at' => now()]) === 1;
    }

    /** The order does not exist at the provider: give the money back. */
    public static function refundReview(object $order): bool
    {
        return $order->status === 'review' && self::close($order, 'refunded', (float) $order->total);
    }

    // ═════════════════════════ Helpers ═════════════════════════

    public static function find(string $reference): ?object
    {
        return DB::table(self::TABLE)->where('reference', $reference)->first();
    }

    private static function review(object $order, string $why): void
    {
        $moved = DB::table(self::TABLE)->where('id', $order->id)->whereIn('status', ['sending', 'processing'])
            ->update(['status' => 'review', 'last_error' => $why, 'updated_at' => now()]);

        if ($moved === 1) {
            Log::critical('Followers: check this order by hand, then run: php artisan followers:fix ' . $order->reference, ['why' => $why]);
        }
    }

    /** Finishes an order exactly once, with its refund, in one transaction. */
    private static function close(object $order, string $status, float $refund): bool
    {
        $closed = DB::transaction(function () use ($order, $status, $refund) {
            $row = DB::table(self::TABLE)->where('id', $order->id)->lockForUpdate()->first();

            if (! $row || ! in_array($row->status, self::OPEN, true)) {
                return false;
            }

            if ($refund > 0) {
                self::walletMove((int) $row->user_id, $refund, 'refund', 'R' . $row->reference, mb_substr('Refund: ' . $row->product_name, 0, 180));
            }

            DB::table(self::TABLE)->where('id', $row->id)
                ->update(['status' => $status, 'refunded' => $refund, 'updated_at' => now()]);

            return true;
        });

        $spent = round((float) $order->total - $refund, 2);

        if ($closed && $spent > 0) {
            try {
                Referral::recordSpend((int) $order->user_id, $spent);
            } catch (\Throwable $e) {
                Log::error('Followers: referral not recorded', ['ref' => $order->reference, 'error' => $e->getMessage()]);
            }
        }

        return $closed;
    }

    /** Same ledger rules as the rest of the site. MUST run inside a transaction. */
    private static function walletMove(int $userId, float $amount, string $type, string $reference, string $note): void
    {
        $balance = (float) DB::table('users')->where('id', $userId)->lockForUpdate()->value('wallet_balance');
        $after   = round($balance + $amount, 2);

        if ($amount < 0 && $after < 0) {
            throw new InsufficientFunds($balance);
        }

        DB::table('wallet_transactions')->insert([
            'user_id'       => $userId,
            'reference'     => $reference,
            'type'          => $type,
            'status'        => 'settled',
            'amount'        => $amount,
            'balance_after' => $after,
            'currency'      => (string) config('services.numbers.currency.code', 'NGN'),
            'note'          => $note,
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        DB::table('users')->where('id', $userId)->update(['wallet_balance' => $after]);
    }
}