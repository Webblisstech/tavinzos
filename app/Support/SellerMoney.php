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
     * The status is the guard, so one order can only ever be refunded once.
     *
     * The buyer gets the whole price: the seller's share leaves their balance, and the
     * fee the site took from the sale is given back too.
     */
    public static function refund(int $orderId, array $from = ['disputed']): bool
    {
        $changed = DB::table('seller_earnings')->where('log_order_id', $orderId)->whereIn('status', $from)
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

    /** Sales a seller may still refund: held or reported, or released but not withdrawn yet. */
    public static function refundable(int $sellerId, int $buyerId)
    {
        return DB::table('seller_earnings')->join('log_orders', 'log_orders.id', '=', 'seller_earnings.log_order_id')
            ->where('seller_earnings.seller_id', $sellerId)->where('log_orders.user_id', $buyerId)
            ->whereIn('seller_earnings.status', ['held', 'disputed'])->whereNull('seller_earnings.settled_at')
            ->orderByDesc('log_orders.id');
    }

    /** A seller gives a buyer their money back. Returns the order, or null when it is too late. */
    public static function refundBySeller(int $sellerId, int $buyerId, int $orderId): ?object
    {
        return DB::transaction(function () use ($sellerId, $buyerId, $orderId) {
            // The same lock a withdrawal takes, so money cannot be refunded and withdrawn at once.
            DB::table('sellers')->where('id', $sellerId)->lockForUpdate()->first();

            $sale = self::refundable($sellerId, $buyerId)->where('log_orders.id', $orderId)
                ->first(['log_orders.id', 'log_orders.reference', 'log_orders.product_name', 'seller_earnings.gross', 'seller_earnings.net', 'seller_earnings.status', 'seller_earnings.release_at']);
            if (! $sale) {
                return null;
            }

            $released = $sale->status === 'held' && $sale->release_at <= now()->format('Y-m-d H:i:s');
            if ($released && self::balance($sellerId)['ready'] < (float) $sale->net) {
                return null;
            }
            if (! self::refund($sale->id, ['held', 'disputed'])) {
                return null;
            }

            DB::table('seller_reports')->where('log_order_id', $sale->id)->where('status', 'open')
                ->update(['status' => 'refunded', 'note' => __('The seller returned your money.'), 'updated_at' => now()]);

            return $sale;
        });
    }

    /**
     * Closes released sales when a seller withdraws: they can no longer be refunded by the
     * seller. Returns the ones whose referral reward is due now. Call inside the withdrawal.
     */
    public static function settle(int $sellerId)
    {
        $sales = DB::table('seller_earnings')->join('log_orders', 'log_orders.id', '=', 'seller_earnings.log_order_id')
            ->where('seller_earnings.seller_id', $sellerId)->where('seller_earnings.status', 'held')
            ->where('seller_earnings.release_at', '<=', now())->whereNull('seller_earnings.settled_at')
            ->get(['seller_earnings.id', 'seller_earnings.fee', 'seller_earnings.referral_done', 'log_orders.user_id']);

        DB::table('seller_earnings')->whereIn('id', $sales->pluck('id'))->update(['settled_at' => now(), 'referral_done' => 1]);

        return $sales->where('referral_done', 0)->values();
    }

    /**
     * What a buyer needs to know about their orders from sellers, by order reference:
     * who sold it, the chat, how long they can report it, and what happened to it.
     */
    public static function forBuyer(int $userId, ?string $reference = null): array
    {
        return DB::table('seller_earnings')->join('log_orders', 'log_orders.id', '=', 'seller_earnings.log_order_id')
            ->join('sellers', 'sellers.id', '=', 'seller_earnings.seller_id')->leftJoin('seller_reports', 'seller_reports.log_order_id', '=', 'log_orders.id')
            ->where('log_orders.user_id', $userId)->when($reference, fn ($q) => $q->where('log_orders.reference', $reference))
            ->orderByDesc('log_orders.id')->limit(500)
            ->get(['log_orders.id', 'log_orders.reference', 'sellers.shop_name', 'seller_earnings.gross', 'seller_earnings.status', 'seller_earnings.release_at', 'seller_reports.status as report', 'seller_reports.note'])
            ->mapWithKeys(function ($s) {
                $until = \Illuminate\Support\Carbon::parse($s->release_at);
                $open  = $s->status === 'held' && ! $s->report && $until->isFuture();

                return [$s->reference => [
                    'shop'   => $s->shop_name,
                    'state'  => $s->status === 'refunded' ? 'refunded' : ($s->report === 'open' ? 'checking' : ($s->report ? 'closed' : 'ok')),
                    'amount' => self::format((float) $s->gross),
                    'answer' => $s->note,
                    'until'  => $open ? $until->format('j M, H:i') : null,
                    'chat'   => route('chats.order', $s->id),
                    'report' => $open ? route('seller.reports', ['order' => $s->id]) : null,
                ]];
            })->all();
    }

    public static function format(float $amount): string
    {
        $set = Cache::get('settings') ?: [];
        $get = fn (string $key, $default) => ($set[$key] ?? '') !== '' ? $set[$key] : config('services.' . $key, $default);

        return $get('numbers.currency.symbol', '₦') . number_format($amount, (int) $get('numbers.currency.decimals', 2));
    }
}