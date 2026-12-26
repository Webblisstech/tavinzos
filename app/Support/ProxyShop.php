<?php

namespace App\Support;

use App\Exceptions\InsufficientFunds;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Selling proxies from the customer's wallet.
 *
 *   DEBIT FIRST   the wallet debit and the order row are one transaction.
 *   SENT ONCE     an order is never sent to the provider twice.
 *   REFUND ONCE   refused orders are refunded in full. An unclear one waits
 *                 until the provider says what happened, so nobody gets both
 *                 the proxies and the money.
 *
 *   new → sending → processing → done | refunded
 */
class ProxyShop
{
    public const OPEN   = ['new', 'sending', 'processing'];
    private const TABLE = 'proxy_orders';

    // ═════════════════════════ Prices ═════════════════════════

    private static function rate(): float
    {
        return (float) GrowApi::setting('numbers.currency.usd_rate', config('services.numbers.currency.usd_rate', 1600));
    }

    /** What one item costs the customer, in whole naira. Null: not for sale. */
    public static function each(?float $usd): ?int
    {
        $rate  = self::rate();
        $value = max(0, (float) ProxyApi::setting('markup_value', 30));

        if ($usd === null || $usd <= 0 || $rate <= 0) {
            return null;
        }

        $naira = strtolower(trim((string) ProxyApi::setting('markup_mode', 'percent'))) === 'flat'
            ? $usd * $rate + $value
            : $usd * $rate * (1 + $value / 100);

        return (int) ceil(round($naira, 4));
    }

    // ═════════════════════════ Buying ═════════════════════════

    /** Takes the money and saves the order, together or not at all. */
    public static function open(int $userId, array $what, int $total, string $requestId): object
    {
        $reference = 'PX' . strtoupper(Str::random(16));

        DB::transaction(function () use ($userId, $what, $total, $requestId, $reference) {
            self::walletMove($userId, -$total, 'purchase', $reference, 'Proxies: ' . $what['quantity'] . ' × ' . $what['label']);

            DB::table(self::TABLE)->insert([
                'user_id' => $userId, 'reference' => $reference, 'request_id' => $requestId,
                'label' => mb_substr($what['label'], 0, 160), 'country' => $what['country'], 'plan' => mb_substr($what['plan'], 0, 40),
                'quantity' => $what['quantity'], 'body' => json_encode($what['body']), 'total' => $total, 'cost' => $what['cost'],
                'status' => 'new', 'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        return self::find($reference);
    }

    public static function send(object $order): object
    {
        if (DB::table(self::TABLE)->where('id', $order->id)->where('status', 'new')->update(['status' => 'sending', 'updated_at' => now()]) !== 1) {
            return self::find($order->reference);
        }

        self::settle($order, ProxyApi::buy(json_decode($order->body, true), $order->reference));

        return self::find($order->reference);
    }

    /** Asks the provider about an order whose answer never arrived. */
    public static function check(object $order): object
    {
        if ($order->status !== 'processing') {
            return $order;
        }

        $res = ProxyApi::outcome($order->reference);

        // Never received: nothing was charged. The wait makes sure it is not still on its way.
        if ($res['state'] === 'missing') {
            $res = strtotime((string) $order->created_at) < strtotime((string) now()->subMinutes(5)) ? ['state' => 'refused', 'error' => 'never received'] : ['state' => 'unknown'];
        }

        self::settle($order, $res);

        return self::find($order->reference);
    }

    private static function settle(object $order, array $res): void
    {
        if ($res['state'] === 'done') {
            self::finish($order, $res['purchase']);
        } elseif ($res['state'] === 'refused') {
            self::refund($order, (string) ($res['error'] ?? 'refused'));
        } else {
            DB::table(self::TABLE)->where('id', $order->id)->whereIn('status', ['sending', 'processing'])
                ->update(['status' => 'processing', 'last_error' => mb_substr((string) ($res['error'] ?? 'waiting'), 0, 190), 'updated_at' => now()]);
        }
    }

    /** Run by the schedule. */
    public static function tidy(): void
    {
        // Paid but never sent: the request stopped before it reached the provider.
        foreach (DB::table(self::TABLE)->where('status', 'new')->where('updated_at', '<', now()->subMinutes(5))->limit(50)->get() as $o) {
            if (DB::table(self::TABLE)->where('id', $o->id)->where('status', 'new')->update(['status' => 'sending', 'updated_at' => now()]) === 1) {
                self::refund($o, 'not sent');
            }
        }

        // Cut off while sending: ask what happened.
        DB::table(self::TABLE)->where('status', 'sending')->where('updated_at', '<', now()->subMinutes(5))->update(['status' => 'processing']);

        foreach (DB::table(self::TABLE)->where('status', 'processing')->orderBy('updated_at')->limit(50)->get() as $o) {
            try {
                $o = self::check($o);
                if ($o->status === 'processing' && strtotime((string) $o->created_at) < strtotime((string) now()->subMinutes(30))) {
                    Log::critical('Proxies: an order is stuck. Ask the provider what happened.', ['ref' => $o->reference]);
                }
            } catch (\Throwable $e) {
                Log::error('Proxies: could not check', ['ref' => $o->reference, 'error' => $e->getMessage()]);
            }
        }
    }

    // ═════════════════════════ Helpers ═════════════════════════

    public static function find(string $reference): ?object
    {
        return DB::table(self::TABLE)->where('reference', $reference)->first();
    }

    /** The proxies of a finished order. They are saved encrypted. */
    public static function secrets(object $order): array
    {
        if ($order->status !== 'done' || ! $order->proxies) {
            return [];
        }

        try {
            return json_decode(Crypt::decryptString($order->proxies), true) ?: [];
        } catch (\Throwable $e) {
            Log::error('Proxies: could not open a saved order. Was APP_KEY changed?', ['ref' => $order->reference]);

            return [];
        }
    }

    private static function finish(object $order, array $purchase): void
    {
        $ends = array_filter(array_map(fn ($p) => $p['ends'] ? strtotime($p['ends']) : false, $purchase['list']));

        $won = DB::table(self::TABLE)->where('id', $order->id)->whereIn('status', ['sending', 'processing'])->update([
            'status' => 'done', 'proxies' => Crypt::encryptString(json_encode($purchase['list'])), 'provider_order' => $purchase['id'],
            'cost' => $purchase['charge'] ?: $order->cost, 'ends_at' => $ends ? date('Y-m-d H:i:s', min($ends)) : null, 'last_error' => null, 'updated_at' => now(),
        ]);

        if ($won !== 1) {
            return;
        }
        if (count($purchase['list']) < (int) $order->quantity) {
            Log::critical('Proxies: fewer proxies than ordered. CHECK THIS ORDER.', ['ref' => $order->reference, 'got' => count($purchase['list']), 'ordered' => (int) $order->quantity]);
        }

        try {
            Referral::recordSpend((int) $order->user_id, (float) $order->total);
        } catch (\Throwable $e) {
            Log::error('Proxies: referral not recorded', ['ref' => $order->reference, 'error' => $e->getMessage()]);
        }
    }

    /** Gives all the money back, exactly once. */
    private static function refund(object $order, string $why): bool
    {
        return DB::transaction(function () use ($order, $why) {
            $row = DB::table(self::TABLE)->where('id', $order->id)->lockForUpdate()->first();

            if (! $row || ! in_array($row->status, self::OPEN, true)) {
                return false;
            }

            self::walletMove((int) $row->user_id, (float) $row->total, 'refund', 'R' . $row->reference, 'Refund: Proxies, ' . $row->label);
            DB::table(self::TABLE)->where('id', $row->id)->update(['status' => 'refunded', 'last_error' => mb_substr($why, 0, 190), 'updated_at' => now()]);

            return true;
        });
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
            'user_id' => $userId, 'reference' => $reference, 'type' => $type, 'status' => 'settled',
            'amount' => $amount, 'balance_after' => $after, 'currency' => (string) config('services.numbers.currency.code', 'NGN'),
            'note' => mb_substr($note, 0, 180), 'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('users')->where('id', $userId)->update(['wallet_balance' => $after]);
    }
}