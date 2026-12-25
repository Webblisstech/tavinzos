<?php

namespace App\Support;

use App\Exceptions\InsufficientFunds;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Selling Telegram Stars and Premium from the customer's wallet.
 *
 * ── Rules ───────────────────────────────────────────────────────────────
 *
 *   DEBIT FIRST        the wallet debit and the order row are one transaction,
 *                      so there is never a charge without an order.
 *
 *   NEVER PAY TWICE    our reference is the provider's idempotency key, so a
 *                      timed-out order is sent again safely.
 *
 *   REFUND ONCE        only when the provider says it did not charge us, or
 *                      cancelled. Never on a timeout: it may have gone through.
 *                      The order row is locked and can be closed only once.
 *
 *   STATUSES           pending     not confirmed by the provider yet
 *                      processing  accepted, being delivered
 *                      delivered / partial / refunded    final
 *                      review      needs a person (see laravel.log)
 */
class TelegramShop
{
    public const OPEN  = ['pending', 'processing'];
    private const TABLE = 'telegram_orders';

    // ═════════════════════════ Prices ═════════════════════════

    /** What the page shows. Null / empty parts are simply not for sale now. */
    public static function catalog(): array
    {
        $services = TelegramApi::services();
        $stars    = $services[TelegramApi::STARS] ?? null;
        $premium  = [];

        foreach (TelegramApi::PREMIUM as $id => $months) {
            if (isset($services[$id]) && $services[$id]['max'] > 0) {
                $premium[] = ['service' => $id, 'months' => $months, 'total' => self::price($id, 1)];
            }
        }

        return [
            'stars'   => $stars && $stars['max'] >= $stars['min']
                ? ['service' => TelegramApi::STARS, 'micro' => self::micro($stars['rate']), 'flat' => self::flat(), 'min' => $stars['min'], 'max' => $stars['max']]
                : null,
            'premium' => $premium,
        ];
    }

    /** Whole-naira price for the customer, rounded up. Null when not for sale. */
    public static function price(int $service, int $quantity): ?int
    {
        $s = TelegramApi::services()[$service] ?? null;

        if (! $s || $quantity < $s['min'] || $quantity > $s['max']) {
            return null;
        }

        $total = intdiv($quantity * self::micro($s['rate']) + 999999, 1000000) + self::flat();

        return $total > 0 ? $total : null;
    }

    public static function markupMode(): string
    {
        $mode = strtolower(trim((string) TelegramApi::setting('telegram.markup_mode', config('services.telegram_shop.markup_mode', 'percent'))));

        return $mode === 'flat' ? 'flat' : 'percent';
    }

    public static function markupValue(): float
    {
        return max(0, (float) TelegramApi::setting('telegram.markup_value', config('services.telegram_shop.markup', 35)));
    }

    /** "flat" adds a fixed amount per order; anything else means percent. */
    private static function isFlat(): bool
    {
        return self::markupMode() === 'flat';
    }

    /** Fixed profit per order, in whole naira. Zero in percent mode. */
    private static function flat(): int
    {
        return self::isFlat() ? (int) ceil(self::markupValue()) : 0;
    }

    /** Price of one unit in millionths of a naira: whole numbers, so PHP and the page always agree. */
    private static function micro(float $usdPerThousand): int
    {
        $markup = self::isFlat() ? 0 : self::markupValue();

        return (int) ceil($usdPerThousand / 1000 * self::usdRate() * (1 + $markup / 100) * 1000000);
    }

    /** Telegram's own rate when it is above 0, else the main rate from admin settings. */
    private static function usdRate(): float
    {
        $own = (float) TelegramApi::setting('telegram.usd_rate', config('services.telegram_shop.usd_rate'));
        if ($own > 0) {
            return $own;
        }

        $main = (float) TelegramApi::setting('numbers.currency.usd_rate', config('services.numbers.currency.usd_rate', 1600));

        return $main > 0 ? $main : 1600;
    }

    // ═════════════════════════ Buying ═════════════════════════

    /**
     * Debits the wallet and writes the order. Does not contact the provider.
     *
     * @throws InsufficientFunds
     */
    public static function open(int $userId, int $service, int $quantity, string $recipient, int $total, string $requestId): object
    {
        $reference = 'TG' . strtoupper(Str::random(12));
        $name      = $service === TelegramApi::STARS
            ? number_format($quantity) . ' Telegram Stars'
            : 'Telegram Premium, ' . TelegramApi::PREMIUM[$service] . ' months';

        DB::transaction(function () use ($userId, $service, $quantity, $recipient, $total, $requestId, $reference, $name) {
            self::walletMove($userId, -$total, 'purchase', $reference, $name . ' · ' . $recipient);

            DB::table(self::TABLE)->insert([
                'user_id'      => $userId,
                'reference'    => $reference,
                'request_id'   => $requestId,
                'service'      => $service,
                'product_name' => $name,
                'recipient'    => $recipient,
                'quantity'     => $quantity,
                'total'        => $total,
                'refunded'     => 0,
                'currency'     => (string) config('services.numbers.currency.code', 'NGN'),
                'status'       => 'pending',
                'attempts'     => 0,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
        });

        return self::find($reference);
    }

    /** Moves an open order forward. Safe to call at any time, from anywhere. */
    public static function advance(object $order): object
    {
        if (! in_array($order->status, self::OPEN, true)) {
            return $order;
        }

        // One worker per order: the page and the scheduled task can overlap.
        $lock = Cache::lock('tg:order:' . $order->id, 90);
        if (! $lock->get()) {
            return $order;
        }

        try {
            $fresh = self::find($order->reference);

            if ($fresh->status === 'pending') {
                self::send($fresh);
            } elseif ($fresh->status === 'processing') {
                self::sync($fresh);
            }
        } finally {
            $lock->release();
        }

        return self::find($order->reference);
    }

    /** Places the order, or places it again with the same key after a timeout. */
    private static function send(object $order): void
    {
        $attempt = (int) $order->attempts + 1;
        $res     = TelegramApi::add((int) $order->service, $order->recipient, (int) $order->quantity, $order->reference);
        $code    = self::code($res);

        self::touch($order, ['attempts' => $attempt, 'last_error' => $code]);

        if (! empty($res['order'])) {
            self::accept($order, $res);
            return;
        }

        $notCharged = ($res['charged'] ?? null) === false;

        // A clear "no": give the money back now.
        if ($notCharged && ! ($res['retryable'] ?? false)) {
            if ($code === 'insufficient_funds') {
                Log::critical('Telegram: YOUR PROVIDER BALANCE IS TOO LOW, orders are being refunded', ['ref' => $order->reference]);
            }
            self::close($order, 'refunded', (float) $order->total);
            return;
        }

        // Still no clear answer after several tries: ask about our key directly.
        if ($attempt >= 8) {
            $found = TelegramApi::statusByKey($order->reference);

            if (! empty($found['order'])) {
                self::accept($order, $found);
            } elseif (($found['error_code'] ?? null) === 'order_not_found' && ($found['charged'] ?? null) === false && $notCharged) {
                self::close($order, 'refunded', (float) $order->total);
            } elseif ($attempt >= 30) {
                self::touch($order, ['status' => 'review']);
                Log::critical('Telegram: order needs checking by hand', ['ref' => $order->reference, 'error' => $code]);
            }
        }
    }

    private static function accept(object $order, array $res): void
    {
        self::touch($order, [
            'status'         => 'processing',
            'provider_order' => (string) $res['order'],
            'cost_usd'       => isset($res['charge']) ? (float) $res['charge'] : null,
            'last_error'     => null,
        ]);
    }

    /** Reads the provider's status and closes the order when it is final. */
    private static function sync(object $order): void
    {
        $res    = TelegramApi::status((string) $order->provider_order);
        $status = strtolower((string) ($res['status'] ?? ''));
        $state  = strtolower((string) ($res['state'] ?? ''));

        self::touch($order, ['provider_state' => $state !== '' ? substr($state, 0, 40) : $order->provider_state]);

        if (in_array($status, ['canceled', 'cancelled'], true) || $state === 'refunded') {
            self::close($order, 'refunded', (float) $order->total);
        } elseif ($status === 'completed') {
            self::close($order, 'delivered', 0);
        } elseif ($status === 'partial') {
            $left = min((int) $order->quantity, max(0, (int) ($res['remains'] ?? 0)));

            if ($left > 0) {
                self::close($order, 'partial', round($order->total * $left / $order->quantity, 2));
            } else {
                self::touch($order, ['status' => 'review']);
                Log::critical('Telegram: partial order without an amount, check by hand', ['ref' => $order->reference]);
            }
        }
    }

    /** Finishes an order exactly once, with its refund, in one transaction. */
    private static function close(object $order, string $status, float $refund): void
    {
        $closed = DB::transaction(function () use ($order, $status, $refund) {
            $row = DB::table(self::TABLE)->where('id', $order->id)->lockForUpdate()->first();

            if (! $row || ! in_array($row->status, self::OPEN, true)) {
                return false;
            }

            if ($refund > 0) {
                self::walletMove((int) $row->user_id, $refund, 'refund', 'R' . $row->reference, 'Refund: ' . $row->product_name);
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
                Log::error('Telegram: referral not recorded', ['ref' => $order->reference, 'error' => $e->getMessage()]);
            }
        }
    }

    // ═════════════════════════ Helpers ═════════════════════════

    public static function find(string $reference): ?object
    {
        return DB::table(self::TABLE)->where('reference', $reference)->first();
    }

    /** Never changes an order that is already closed. */
    private static function touch(object $order, array $data): void
    {
        DB::table(self::TABLE)->where('id', $order->id)->whereIn('status', self::OPEN)
            ->update($data + ['updated_at' => now()]);
    }

    private static function code(array $res): ?string
    {
        if (! empty($res['order'])) {
            return null;
        }

        return substr((string) ($res['error_code'] ?? (isset($res['_unreachable']) ? 'no_reply' : 'unknown')), 0, 60);
    }

    /** Same ledger rules as the logs store. MUST run inside a transaction. */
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