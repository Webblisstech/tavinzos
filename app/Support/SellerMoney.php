<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Everything about money that belongs to sellers.
 *
 * A seller's balance is never stored. It is always added up from two lists, sales
 * and withdrawals, so it cannot drift or be paid out twice.
 *
 *   held      paid by a buyer, waiting for the holding time to pass
 *   disputed  the buyer reported a problem; frozen until the admin decides
 *   refunded  went back to the buyer
 */
final class SellerMoney
{
    public static function rules(): object
    {
        return DB::table('seller_rules')->where('id', 1)->first()
            ?? (object) ['fee_percent' => 20, 'hold_days' => 3, 'min_withdrawal' => 2000];
    }

    /** Call inside the purchase transaction. Returns what the site keeps. */
    public static function recordSale(int $sellerId, int $orderId, float $total): float
    {
        $rules = self::rules();
        $net   = round($total * (100 - (float) $rules->fee_percent) / 100, 2);
        $fee   = round($total - $net, 2);

        DB::table('seller_earnings')->insert([
            'seller_id'    => $sellerId,
            'log_order_id' => $orderId,
            'gross'        => $total,
            'fee'          => $fee,
            'net'          => $net,
            'status'       => 'held',
            'release_at'   => now()->addDays((int) $rules->hold_days),
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        return $fee;
    }

    /** @return array{ready: float, waiting: float, disputed: float, pending: float, paid: float} */
    public static function balance(int $sellerId): array
    {
        $sales = fn () => DB::table('seller_earnings')->where('seller_id', $sellerId);
        $out   = fn (string $status) => (float) DB::table('seller_withdrawals')->where('seller_id', $sellerId)->where('status', $status)->sum('amount');

        $released = (float) $sales()->where('status', 'held')->where('release_at', '<=', now())->sum('net');
        $pending  = $out('pending');
        $paid     = $out('paid');

        return [
            'ready'    => round($released - $pending - $paid, 2),
            'waiting'  => (float) $sales()->where('status', 'held')->where('release_at', '>', now())->sum('net'),
            'disputed' => (float) $sales()->where('status', 'disputed')->sum('net'),
            'pending'  => $pending,
            'paid'     => $paid,
        ];
    }

    /**
     * Gives the buyer the full price back in their wallet. Call inside a transaction.
     * It only works on a disputed sale, once: the status is the guard.
     */
    public static function refund(int $orderId): bool
    {
        $changed = DB::table('seller_earnings')->where('log_order_id', $orderId)->where('status', 'disputed')
            ->update(['status' => 'refunded', 'updated_at' => now()]);

        if ($changed !== 1) {
            return false;
        }

        $order   = DB::table('log_orders')->where('id', $orderId)->first();
        $balance = (float) DB::table('users')->where('id', $order->user_id)->lockForUpdate()->value('wallet_balance');
        $after   = round($balance + (float) $order->total, 2);

        DB::table('wallet_transactions')->insert([
            'user_id'       => $order->user_id,
            'reference'     => 'RFD' . $order->reference,
            'type'          => 'refund',
            'status'        => 'settled',
            'amount'        => (float) $order->total,
            'balance_after' => $after,
            'currency'      => $order->currency ?: 'NGN',
            'note'          => $order->product_name,
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        DB::table('users')->where('id', $order->user_id)->update(['wallet_balance' => $after]);

        return true;
    }

    public static function format(float $amount): string
    {
        $set = Cache::get('settings') ?: [];
        $get = fn (string $key, $default) => ($set[$key] ?? '') !== '' ? $set[$key] : config('services.' . $key, $default);

        return $get('numbers.currency.symbol', '₦') . number_format($amount, (int) $get('numbers.currency.decimals', 2));
    }
}