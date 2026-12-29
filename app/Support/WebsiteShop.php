<?php

namespace App\Support;

use App\Exceptions\InsufficientFunds;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Selling ready-made websites from the customer's wallet.
 *
 *   files   the customer downloads the website at once       done
 *   setup   you put it online for the customer               waiting → processing → done
 *
 * The payment and the order are saved together or not at all, and money goes
 * back once at most. The files live outside the public folder, so they can only
 * be reached through a paid order.
 */
class WebsiteShop
{
    /** Where website files and pictures are kept. */
    public static function path(string $folder, string $name = ''): string
    {
        $dir = storage_path('app/websites/' . $folder);
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        return $name === '' ? $dir : $dir . '/' . basename($name);
    }

    public static function hasFile(object $product): bool
    {
        return (string) $product->file !== '' && is_file(self::path('files', $product->file));
    }

    /** The price of a choice today, or null when it is not for sale. */
    public static function price(object $product, string $kind): ?int
    {
        $price = $kind === 'files' ? $product->file_price : $product->setup_price;

        return $price === null || (int) $price < 1 || ($kind === 'files' && ! self::hasFile($product)) ? null : (int) $price;
    }

    /** How many are left, or null when there is no limit. */
    public static function left(object $product): ?int
    {
        return $product->stock === null ? null : max(0, (int) $product->stock - DB::table('site_orders')->where('product_id', $product->id)->where('status', '!=', 'refunded')->count());
    }

    /**
     * Takes the money and saves the order.
     *
     * @return object|string the order, or why there is none: gone, sold_out, price
     * @throws InsufficientFunds
     */
    public static function buy(int $userId, int $productId, string $kind, int $expected, string $requestId, array $details): object|string
    {
        $mine = fn () => DB::table('site_orders')->where('user_id', $userId)->where('request_id', $requestId)->first();

        // The same tap sent twice returns the first order.
        if ($first = $mine()) {
            return $first;
        }

        try {
            $order = DB::transaction(function () use ($userId, $productId, $kind, $expected, $requestId, $details) {
                // The website row is held first, so the last one cannot be sold twice.
                $p     = DB::table('site_products')->where('id', $productId)->lockForUpdate()->first();
                $price = $p && $p->active ? self::price($p, $kind) : null;

                if ($price === null) {
                    return 'gone';
                }

                // Files are paid for once. Asking again gives the ones the customer already has.
                if ($kind === 'files' && $own = DB::table('site_orders')->where('user_id', $userId)->where('product_id', $p->id)->where('kind', 'files')->where('status', 'done')->first()) {
                    return $own;
                }
                if (self::left($p) === 0) {
                    return 'sold_out';
                }
                if ($price > $expected) {
                    return 'price';
                }

                $reference = 'WS' . strtoupper(Str::random(14));
                self::walletMove($userId, -$price, 'purchase', $reference, 'Website: ' . $p->name);

                DB::table('site_orders')->insert([
                    'reference' => $reference, 'request_id' => $requestId, 'user_id' => $userId, 'product_id' => $p->id,
                    'label' => $p->name, 'kind' => $kind, 'total' => $price, 'status' => $kind === 'files' ? 'done' : 'waiting',
                    'setup_days' => $kind === 'setup' ? $p->setup_days : 0, 'done_at' => $kind === 'files' ? now() : null,
                    'created_at' => now(), 'updated_at' => now(),
                ] + ($kind === 'setup' ? $details : []));

                return self::find($reference);
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            return $mine() ?? throw $e;
        }

        if (is_object($order) && $order->request_id === $requestId && $order->status === 'done') {
            self::earned($order);
        }

        return $order;
    }

    public static function find(string $reference): ?object
    {
        return DB::table('site_orders')->where('reference', $reference)->first();
    }

    /** Marks a setup as finished, once. */
    public static function finish(object $order, string $liveUrl, ?string $reply): bool
    {
        $won = DB::table('site_orders')->where('id', $order->id)->where('kind', 'setup')->whereIn('status', ['waiting', 'processing'])
            ->update(['status' => 'done', 'live_url' => $liveUrl, 'reply' => $reply, 'done_at' => now(), 'updated_at' => now()]) === 1;

        if ($won) {
            self::earned($order);
        }

        return $won;
    }

    /** Gives all the money back, exactly once. $from: the statuses in which it is allowed. */
    public static function refund(string $reference, array $from, ?string $reply = null): bool
    {
        return DB::transaction(function () use ($reference, $from, $reply) {
            $o = DB::table('site_orders')->where('reference', $reference)->lockForUpdate()->first();

            if (! $o || ! in_array($o->status, $from, true) || $o->status === 'refunded') {
                return false;
            }

            self::walletMove((int) $o->user_id, (float) $o->total, 'refund', 'R' . $o->reference, 'Refund: Website, ' . $o->label);
            DB::table('site_orders')->where('id', $o->id)->update(['status' => 'refunded', 'refunded_at' => now(), 'updated_at' => now()] + ($reply ? ['reply' => $reply] : []));

            return true;
        }, 3);
    }

    /** Referral earnings, only for money that stays. */
    private static function earned(object $order): void
    {
        try {
            Referral::recordSpend((int) $order->user_id, (float) $order->total);
        } catch (\Throwable $e) {
            Log::error('Websites: referral not recorded', ['ref' => $order->reference, 'error' => $e->getMessage()]);
        }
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