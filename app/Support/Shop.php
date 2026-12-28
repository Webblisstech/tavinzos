<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * What buyers see: products on sale, sellers, ratings.
 * Every number here is counted from real orders and real reviews.
 */
final class Shop
{
    private const TREND_DAYS = 14;

    /** Your own products, and sellers' products that may be sold. Needs log_products and sellers in the query. */
    public static function onSale($q): void
    {
        $q->whereNull('log_products.seller_id')
          ->orWhere(fn ($q) => $q->where('log_products.review_status', 'approved')
              ->where('log_products.seller_paused', false)
              ->where('sellers.status', 'approved'));
    }

    /** Every product a buyer can get now, ready for a product card. */
    public static function products(int $userId, ?int $sellerId = null): Collection
    {
        $stock   = DB::table('log_items')->selectRaw('COUNT(*)')->whereColumn('log_items.log_product_id', 'log_products.id')->where('log_items.status', 'available');
        $ratings = DB::table('product_reviews')->where('hidden', false)->groupBy('log_product_id')->selectRaw('log_product_id, AVG(stars) AS rating, COUNT(*) AS reviews');
        $sold    = self::sales()->groupBy('log_orders.log_product_id')
            ->selectRaw('log_orders.log_product_id, SUM(log_orders.quantity) AS sold, SUM(CASE WHEN log_orders.created_at >= ? THEN log_orders.quantity ELSE 0 END) AS trend', [now()->subDays(self::TREND_DAYS)]);

        $rows = DB::table('log_products')
            ->where('log_products.is_active', true)
            ->when($sellerId, fn ($q) => $q->where('log_products.seller_id', $sellerId))
            ->leftJoin('log_categories', 'log_categories.id', '=', 'log_products.log_category_id')
            ->where(fn ($q) => $q->whereNull('log_categories.id')->orWhere('log_categories.is_active', true))
            ->leftJoin('sellers', 'sellers.id', '=', 'log_products.seller_id')
            ->where(fn ($q) => self::onSale($q))
            ->leftJoinSub($ratings, 'r', 'r.log_product_id', '=', 'log_products.id')
            ->leftJoinSub($sold, 'o', 'o.log_product_id', '=', 'log_products.id')
            ->leftJoin('log_favourites as f', fn ($j) => $j->on('f.log_product_id', '=', 'log_products.id')->where('f.user_id', $userId))
            // Sold out: hidden until stock is added again.
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('log_items as i')->whereColumn('i.log_product_id', 'log_products.id')->where('i.status', 'available'))
            ->select('log_products.*')
            ->selectRaw('sellers.shop_name AS seller_name, sellers.photo AS seller_photo, log_categories.icon AS cat_icon, log_categories.name AS cat_name')
            ->selectRaw('r.rating, r.reviews, o.sold, o.trend, f.id AS saved')
            ->selectSub($stock, 'stock')
            ->selectRaw('COALESCE(log_products.previewable, 0) AS previewable')
            ->selectRaw('EXISTS (SELECT 1 FROM log_items WHERE log_items.log_product_id = log_products.id AND log_items.status = ? AND log_items.preview_url IS NOT NULL) AS has_previews', ['available'])
            ->orderBy('log_products.sort')->orderBy('log_products.category')->orderBy('log_products.name')
            ->get();

        $sellers = self::sellers($rows->pluck('seller_id')->filter()->unique()->all())->keyBy('id');

        return $rows->map(fn ($p) => self::card($p, (int) $p->stock) + ['shop' => $sellers[$p->seller_id] ?? null]);
    }

    /** For people who are not logged in. Kept for 30 seconds, so many visitors at once do not slow the site. */
    public static function forVisitors(): array
    {
        return Cache::remember('shop.visitors', 30, fn () => self::products(0)->all());
    }

    /** One product in the shape that the pages and the buy sheet use. */
    public static function card(object $p, int $stock): array
    {
        return [
            'id'           => (int) $p->id,
            'slug'         => $p->slug,
            'name'         => $p->name,
            'seller'       => $p->seller_name ?? null,
            'category'     => $p->cat_name ?? $p->category,
            'category_id'  => $p->log_category_id ?? 0,
            'icon'         => $p->cat_icon ?? null,
            'image'        => $p->image ? route('media.show', $p->image) : null,
            'country'      => $p->country,
            'flag'         => $p->flag,
            'description'  => $p->description,
            'instructions' => $p->instructions,
            'price'        => self::money((float) $p->price),
            // Lower prices for bigger orders: [{ min, price }], smallest quantity first.
            'bulk'         => array_map(
                fn ($level) => ['min' => $level['min'], 'price' => self::money($level['price'])],
                array_values(array_filter(BulkPrice::levels($p->bulk_prices ?? null), fn ($level) => $level['price'] < (float) $p->price && $level['min'] <= (int) $p->max_per_order))
            ),
            'max'          => (int) $p->max_per_order,
            'stock'        => $stock,
            // Checkout always needs stock, so nothing is offered as a pre-order.
            'pre_order'    => false,
            'previewable'  => (bool) ($p->previewable ?? false),
            'has_previews' => (bool) ($p->has_previews ?? false),
            'rating'       => isset($p->rating) ? round((float) $p->rating, 1) : null,
            'reviews'      => (int) ($p->reviews ?? 0),
            'sold'         => (int) ($p->sold ?? 0),
            'trend'        => (int) ($p->trend ?? 0),
            'saved'        => ! empty($p->saved),
        ];
    }

    /** Best sellers of the last two weeks first, then your own order. */
    public static function trending(int $userId, int $limit): Collection
    {
        return self::products($userId)->sortByDesc('trend')->take($limit)->values();
    }

    /** Approved sellers with something to sell, most sold first. */
    public static function top(?int $limit = null): Collection
    {
        $ids = DB::table('log_products')->join('sellers', 'sellers.id', '=', 'log_products.seller_id')
            ->where('sellers.status', 'approved')->where('log_products.is_active', true)->where('log_products.review_status', 'approved')->where('log_products.seller_paused', false)
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('log_items')->whereColumn('log_items.log_product_id', 'log_products.id')->where('log_items.status', 'available'))
            ->distinct()->pluck('sellers.id')->all();

        $list = self::sellers($ids)->sortBy([['sold', 'desc'], ['rating', 'desc'], ['name', 'asc']])->values();

        return $limit ? $list->take($limit) : $list;
    }

    /** @return Collection<int, array> name, photo, link, rating, reviews and accounts sold for each seller */
    public static function sellers(array $ids): Collection
    {
        if (! $ids) {
            return collect();
        }
        $ratings = DB::table('product_reviews')->whereIn('seller_id', $ids)->where('hidden', false)->groupBy('seller_id')->selectRaw('seller_id, AVG(stars) AS rating, COUNT(*) AS reviews')->get()->keyBy('seller_id');
        $sold    = self::sales()->whereIn('seller_earnings.seller_id', $ids)->groupBy('seller_earnings.seller_id')->selectRaw('seller_earnings.seller_id, SUM(log_orders.quantity) AS sold')->pluck('sold', 'seller_id');

        return DB::table('sellers')->whereIn('id', $ids)->get(['id', 'shop_name', 'photo', 'status'])->map(fn ($s) => [
            'id'      => (int) $s->id,
            'name'    => $s->shop_name,
            'letter'  => mb_strtoupper(mb_substr($s->shop_name, 0, 1)),
            'photo'   => self::photo($s),
            'url'     => self::url($s),
            'rating'  => isset($ratings[$s->id]) ? round((float) $ratings[$s->id]->rating, 1) : null,
            'reviews' => (int) ($ratings[$s->id]->reviews ?? 0),
            'sold'    => (int) ($sold[$s->id] ?? 0),
        ]);
    }

    public static function url(object $seller): string
    {
        return route('shop.show', ['shop' => rtrim($seller->id . '-' . Str::slug($seller->shop_name), '-')]);
    }

    public static function photo(object $seller): ?string
    {
        // "v" changes with the picture, so a new one shows at once.
        return $seller->photo ? route('shop.photo', ['seller' => $seller->id, 'v' => substr(md5($seller->photo), 0, 8)]) : null;
    }

    /** 1,240 is shown as 1.2k. */
    public static function short(int $n): string
    {
        return $n < 1000 ? (string) $n : rtrim(rtrim(number_format(floor($n / 100) / 10, 1), '0'), '.') . 'k';
    }

    /** Orders that were not refunded. */
    private static function sales()
    {
        return DB::table('log_orders')->leftJoin('seller_earnings', 'seller_earnings.log_order_id', '=', 'log_orders.id')
            ->where(fn ($q) => $q->whereNull('seller_earnings.id')->orWhere('seller_earnings.status', '!=', 'refunded'));
    }

    private static function money(float $amount): array
    {
        return ['amount' => $amount, 'formatted' => SellerMoney::format($amount)];
    }
}