<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientFunds;
use App\Support\BulkPrice;
use App\Support\SellerMoney;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * The account store: pre-made accounts the admin uploads, sold from our
 * own stock only.
 *
 * ── Rules (each enforced in more than one place) ────────────────────────
 *
 *   ONE BUY AT A TIME   per customer, across the whole store (cache lock)
 *
 *   OWN STOCK           debit, claim items, write order — one transaction.
 *                       The customer is charged for EXACTLY the number of
 *                       items they receive: picking more than the per-order
 *                       cap is refused, never silently capped.
 *                       An item is delivered to exactly one buyer (row locks
 *                       + "WHERE status = available" on the final update).
 *
 *   NO FREE ITEMS       a zero or negative total is refused everywhere.
 *
 *   SAME TAP, ONE ORDER  the page sends one request_id per order. Its reference
 *                       is built from that id, so a double click, a retry after
 *                       a lost connection or a replay returns the first order.
 *
 *   LEDGER              every balance change goes through walletMove().
 */
class LogStoreController extends Controller
{
    private const BUY_LOCK_SECONDS     = 120;
    private const REPEAT_SECONDS       = 60;   // ask before the same order is bought again
    private const PREVIEW_LIST_LIMIT   = 200;

    // ═════════════════════════ Pages ═════════════════════════

    public function index(Request $request)
    {
        if ((bool) $this->setting('store.maintenance', false)) {
            return view('logs.maintenance', [
                'balance' => $this->money((float) $request->user()->wallet_balance),
            ]);
        }

        $stock = DB::table('log_items')
            ->selectRaw('COUNT(*)')
            ->whereColumn('log_items.log_product_id', 'log_products.id')
            ->where('log_items.status', 'available');

        $products = DB::table('log_products')
            ->where('log_products.is_active', true)
            ->leftJoin('log_categories', 'log_categories.id', '=', 'log_products.log_category_id')
            ->where(function ($q) {
                $q->whereNull('log_categories.id')
                  ->orWhere('log_categories.is_active', true);
            })
            ->leftJoin('sellers', 'sellers.id', '=', 'log_products.seller_id')
            ->where(fn ($q) => $this->allowedSeller($q))
            ->select('log_products.*')
            ->selectRaw('sellers.shop_name AS seller_name')
            ->selectSub($stock, 'stock')
            ->selectRaw('COALESCE(log_products.previewable, 0) AS previewable')
            ->selectRaw('EXISTS (SELECT 1 FROM log_items WHERE log_items.log_product_id = log_products.id AND log_items.status = ? AND log_items.preview_url IS NOT NULL) AS has_previews', ['available'])
            ->selectRaw('log_categories.icon AS cat_icon')
            ->orderBy('log_products.sort')
            ->orderBy('log_products.category')
            ->orderBy('log_products.name')
            ->get()
            ->map(fn ($p) => $this->present($p))
            // Sold out: hidden until stock is added again. Pre-order products stay.
            ->reject(fn ($p) => $p['stock'] < 1 && ! $p['pre_order'])
            ->values();

        $catRows = DB::table('log_categories')
            ->where('is_active', true)
            ->orderBy('sort')->orderBy('name')
            ->get(['id', 'name', 'slug', 'icon'])
            ->keyBy('id');

        $groups = [];

        foreach ($products as $product) {
            $cid = isset($catRows[$product['category_id']]) ? $product['category_id'] : 0;
            if (! isset($groups[$cid])) {
                $cat = $catRows[$cid] ?? null;
                $groups[$cid] = [
                    'name'     => $cat->name ?? $product['category'] ?? __('Other'),
                    'icon'     => $cat->icon ?? null,
                    'products' => [],
                ];
            }
            $groups[$cid]['products'][] = $product;
        }

        $order = $catRows->keys()->push(0)->all();
        uksort($groups, fn ($a, $b) => array_search($a, $order) <=> array_search($b, $order));

        return view('logs.index', [
            'groups'  => $groups,
            'balance' => $this->money((float) $request->user()->wallet_balance),
        ]);
    }

    /** The buy modal's live detail — fresh stock, in case it moved. */
    public function show(Request $request, string $slug): JsonResponse
    {
        $product = $this->sellableProduct($slug);
        abort_unless($product, 404);

        return $this->ok($this->present($product, $this->stockOf($product->id)));
    }

    /**
     * Previewable accounts for a product — token, label and preview URL only.
     * Never the credentials; those are handed over only after purchase.
     */
    public function items(Request $request, string $slug): JsonResponse
    {
        $product = $this->sellableProduct($slug);
        abort_unless($product, 404);

        $items = DB::table('log_items')
            ->where('log_product_id', $product->id)
            ->where('status', 'available')
            ->orderBy('id')
            ->limit(self::PREVIEW_LIST_LIMIT)
            ->get(['token', 'label', 'preview_url']);

        return $this->ok([
            'slug'  => $product->slug,
            'name'  => $product->name,
            'price' => $this->money((float) $product->price),
            'max'   => (int) $product->max_per_order,
            'items' => $items->map(fn ($i) => [
                'token'   => $i->token,
                'label'   => $i->label,
                'preview' => $i->preview_url,
            ])->all(),
        ]);
    }

    // ════════════════════════ Purchase ═══════════════════════

    public function purchase(Request $request): JsonResponse
    {
        if ((bool) $this->setting('store.maintenance', false)) {
            return $this->fail(__('The store is under maintenance. Please check back soon.'), 503);
        }

        $data = $request->validate([
            'slug'     => ['required', 'string', 'max:120'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'tokens'   => ['nullable', 'array', 'max:500'],
            'tokens.*' => ['string', 'size:20'],
            'delivery' => ['nullable', 'in:screen,file'],
            'request_id' => ['nullable', 'string', 'regex:/^[A-Za-z0-9-]{16,40}$/'],
            'expected'   => ['nullable', 'numeric', 'min:0'],
            'again'      => ['nullable', 'boolean'],
        ]);

        $userId = (int) $request->user()->id;

        // One store purchase at a time per customer — double-clicks, retries
        // and parallel scripts all queue behind this or are refused.
        $lock = Cache::lock('store:buy:' . $userId, self::BUY_LOCK_SECONDS);

        if (! $lock->get()) {
            return $this->fail(__('A purchase is already being processed. Please wait a moment.'), 429, 'IN_PROGRESS');
        }

        try {
            $data['key'] = $this->orderKey($userId, $data['request_id'] ?? null);

            if (! empty($data['request_id']) && ($first = $this->firstResult($userId, $data['key']))) {
                return $first;
            }

            return $this->purchaseOwn($userId, $data);
        } finally {
            $lock->release();
        }
    }

    // ─────────────────────── Buying once ─────────────────────

    /** The same customer + request_id always gives the same 10-character key. */
    private function orderKey(int $userId, ?string $requestId): string
    {
        if (! $requestId) {
            return strtoupper(Str::random(10));
        }

        $hash = substr(hash('sha256', $userId . '|' . $requestId), 0, 12);

        return strtoupper(str_pad(base_convert($hash, 16, 36), 10, '0', STR_PAD_LEFT));
    }

    /** What already happened to this request, or null when it is new. */
    private function firstResult(int $userId, string $key): ?JsonResponse
    {
        $order = DB::table('log_orders')->where('user_id', $userId)->whereIn('reference', [$key, 'AC' . $key])->first();

        if ($order) {
            $items = DB::table('log_items')->where('log_order_id', $order->id)->orderBy('id')->pluck('content')->all();

            if (! $items && ! empty($order->meta)) {
                $items = json_decode($order->meta, true)['accounts'] ?? [];
            }

            return $this->ok([
                'ref'      => $order->reference,
                'product'  => $order->product_name,
                'quantity' => (int) $order->quantity,
                'total'    => $this->money((float) $order->total),
                'balance'  => $this->money((float) DB::table('users')->where('id', $userId)->value('wallet_balance')),
                'items'    => $items,
            ]);
        }

        $moves = DB::table('wallet_transactions')->where('user_id', $userId)
            ->whereIn('reference', ['ACH' . $key, 'ACR' . $key])->pluck('reference')->all();

        if (in_array('ACR' . $key, $moves, true)) {
            return $this->notCharged();
        }

        // Paid, but the server stopped before the result was saved. Never buy it again.
        if (in_array('ACH' . $key, $moves, true)) {
            Log::critical('Store: paid order without a result, check it by hand', ['user_id' => $userId, 'key' => $key]);

            return $this->fail(__('Your payment was received and we are checking this order. Please do not pay again; contact support with code :c.', ['c' => $key]), 409, 'CHECKING');
        }

        return null;
    }

    /** Stops a second identical order placed moments later, unless the customer says yes. */
    private function justBought(int $userId, string $name, int $qty, array $data): bool
    {
        return empty($data['again']) && DB::table('log_orders')
            ->where('user_id', $userId)->where('product_name', $name)->where('quantity', $qty)
            ->where('created_at', '>=', now()->subSeconds(self::REPEAT_SECONDS))->exists();
    }

    private function askAgain(): JsonResponse
    {
        return $this->fail(__('You bought this a moment ago and it is in My orders. Tap Buy again only if you want another one.'), 409, 'DUPLICATE');
    }

    /** The customer only ever pays the price they saw. */
    private function priceMoved(float $total, array $data): ?JsonResponse
    {
        return isset($data['expected']) && abs($total - (float) $data['expected']) > 0.01
            ? $this->fail(__('The price is now :p. Reload the page to continue.', ['p' => $this->format($total)]), 409, 'PRICE_CHANGED')
            : null;
    }

    private function notCharged(): JsonResponse
    {
        return $this->fail(__('This purchase could not be completed and you have not been charged. Please try again later or pick another item.'), 422, 'PROVIDER_FAILED');
    }

    /** A referral problem must never turn a paid order into an error page. */
    private function recordSpend(int $userId, float $total): void
    {
        try {
            \App\Support\Referral::recordSpend($userId, $total);
        } catch (\Throwable $e) {
            Log::error('Store: referral not recorded', ['user_id' => $userId, 'error' => $e->getMessage()]);
        }
    }

    // ─────────────────────── Own stock ───────────────────────

    private function purchaseOwn(int $userId, array $data): JsonResponse
    {
        $product = $this->sellableProduct($data['slug']);

        if (! $product) {
            return $this->fail(__('That product is no longer available.'), 404);
        }

        if ($product->seller_id && (int) $product->seller_user_id === $userId) {
            return $this->fail(__('This is your own product, so you cannot buy it.'), 422, 'OWN_PRODUCT');
        }

        $max    = max(0, (int) $product->max_per_order);
        $chosen = array_values(array_unique($data['tokens'] ?? []));

        if ($chosen) {
            // Refuse, don't cap: capping the charge while delivering every
            // chosen token is exactly how 200 accounts went out for the price of 5.
            if (count($chosen) > $max) {
                return $this->fail(__('You can pick at most :n accounts per order.', ['n' => $max]), 422, 'TOO_MANY');
            }
            $qty = count($chosen);
        } else {
            $qty = (int) ($data['quantity'] ?? 0);
            if ($qty > $max) {
                return $this->fail(__('You can buy at most :n per order.', ['n' => $max]), 422, 'TOO_MANY');
            }
        }

        if ($qty < 1) {
            return $this->fail(__('Choose at least one.'), 422);
        }

        // The bulk price for this many, or the normal price. Always worked out here
        // from the database; what the page sent is only compared with it below.
        $unit  = round(BulkPrice::unit((float) $product->price, $product->bulk_prices ?? null, $qty), 2);
        $total = round($unit * $qty, 2);

        if ($unit <= 0 || $total <= 0) {
            Log::error('Store: blocked a zero/negative price', ['slug' => $product->slug, 'price' => $product->price]);
            return $this->fail(__('That product is temporarily unavailable.'), 422);
        }

        if ($moved = $this->priceMoved($total, $data)) {
            return $moved;
        }

        if (! $chosen && $this->justBought($userId, $product->name, $qty, $data)) {
            return $this->askAgain();
        }

        $ref = $data['key'];

        try {
            $result = DB::transaction(fn () => $this->sellOne($userId, $product, $qty, $unit, $total, $chosen, $ref));
        } catch (OutOfStock $e) {
            return $this->fail(
                $e->available === 0
                    ? __('This just sold out.')
                    : ($chosen
                        ? __('Some of the accounts you picked were just sold. Refresh and pick again.')
                        : __('Only :n left — reduce the quantity.', ['n' => $e->available])),
                422,
                'OUT_OF_STOCK'
            );
        } catch (InsufficientFunds $e) {
            return $this->insufficient($total, $e->balance);
        }

        // A seller's sale can still be refunded, so its referral reward waits until the
        // seller withdraws the money (see SellerController::withdraw).
        if (! $product->seller_id) {
            $this->recordSpend($userId, $total);
        }

        return $this->ok([
            'ref'      => $result['ref'],
            'product'  => $product->name,
            'quantity' => $qty,
            'total'    => $this->money($total),
            'balance'  => $this->money($result['balance']),
            'items'    => $result['items']->pluck('content')->all(),
            'seller'   => $product->seller_id ? ['name' => $product->seller_name, 'days' => (int) SellerMoney::rules()->hold_days] : null,
        ], 201);
    }

    /**
     * Sells one product: locks the items, takes the money, writes the order, marks them
     * sold. MUST be called inside a transaction; any problem throws and undoes all of it.
     */
    private function sellOne(int $userId, object $product, int $qty, float $unit, float $total, array $chosen, string $ref): array
    {
        // 1. Lock exactly the items being sold.
        $query = DB::table('log_items')
            ->where('log_product_id', $product->id)
            ->where('status', 'available')
            ->orderBy('id')
            ->lockForUpdate();

        $chosen ? $query->whereIn('token', $chosen) : $query->limit($qty);

        $items = $query->get();

        // Chosen: every token must still be available. Pool: enough stock.
        if ($items->count() !== $qty) {
            throw new OutOfStock($chosen ? $items->count() : $this->stockOf($product->id));
        }

        // 2. Take the money.
        $balanceAfter = $this->walletMove(
            $userId, -$total, 'purchase', 'LOG' . $ref, $product->name, 0.0
        );

        // 3. The order.
        $orderId = DB::table('log_orders')->insertGetId([
            'user_id'        => $userId,
            'log_product_id' => $product->id,
            'reference'      => $ref,
            'product_name'   => $product->name,
            'quantity'       => $qty,
            'unit_price'     => $unit,
            'total'          => $total,
            'currency'       => $product->currency,
            'status'         => 'delivered',
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        // 4. Mark sold. The status condition is a second guard: if any
        //    row was somehow taken, the counts differ and we roll back.
        $sold = DB::table('log_items')
            ->whereIn('id', $items->pluck('id'))
            ->where('status', 'available')
            ->update([
                'status'       => 'sold',
                'user_id'      => $userId,
                'log_order_id' => $orderId,
                'sold_at'      => now(),
                'updated_at'   => now(),
            ]);

        if ($sold !== $qty) {
            throw new OutOfStock($this->stockOf($product->id));
        }

        // 5. A seller's product: their share is written down now and held.
        //    Same transaction, so a sale can never exist without it.
        if ($product->seller_id) {
            SellerMoney::recordSale((int) $product->seller_id, $orderId, $total);
        }

        return ['ref' => $ref, 'items' => $items, 'balance' => $balanceAfter];
    }

    // ═════════════════════════ The cart ══════════════════════

    /**
     * Several products, one payment. Every product becomes its own order, so downloads,
     * reports and refunds work the same as for a single purchase. It is all or nothing:
     * if one product cannot be delivered, nothing is sold and nothing is charged.
     */
    public function purchaseCart(Request $request): JsonResponse
    {
        if ((bool) $this->setting('store.maintenance', false)) {
            return $this->fail(__('The store is under maintenance. Please check back soon.'), 503);
        }

        $data = $request->validate([
            'items'            => ['required', 'array', 'min:1', 'max:20'],
            'items.*.slug'     => ['required', 'string', 'max:120', 'distinct:ignore_case'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'items.*.tokens'   => ['nullable', 'array', 'max:500'],
            'items.*.tokens.*' => ['string', 'size:20'],
            'request_id'       => ['required', 'string', 'regex:/^[A-Za-z0-9-]{16,40}$/'],
            'expected'         => ['required', 'numeric', 'min:0'],
        ]);

        $userId = (int) $request->user()->id;
        $lock   = Cache::lock('store:buy:' . $userId, self::BUY_LOCK_SECONDS);

        if (! $lock->get()) {
            return $this->fail(__('A purchase is already being processed. Please wait a moment.'), 429, 'IN_PROGRESS');
        }

        try {
            return $this->sellCart($userId, $data);
        } finally {
            $lock->release();
        }
    }

    private function sellCart(int $userId, array $data): JsonResponse
    {
        // Every line has a reference made from this request, so a double tap or a retry
        // after a lost connection finds the first orders instead of buying again.
        $refs = [];
        foreach ($data['items'] as $item) {
            $refs[$item['slug']] = $this->orderKey($userId, $data['request_id'] . '|' . $item['slug']);
        }
        if (DB::table('log_orders')->where('user_id', $userId)->whereIn('reference', array_values($refs))->exists()) {
            return $this->cartResult($userId, array_values($refs));
        }

        $lines = [];
        foreach ($data['items'] as $item) {
            $product = $this->sellableProduct($item['slug']);
            if (! $product) {
                return $this->fail(__('Something in your cart is no longer sold. Reload the page to update your cart.'), 409, 'GONE');
            }
            if ($product->seller_id && (int) $product->seller_user_id === $userId) {
                return $this->fail(__(':p is your own product, so you cannot buy it.', ['p' => $product->name]), 422, 'OWN_PRODUCT');
            }

            $chosen = array_values(array_unique($item['tokens'] ?? []));
            $qty    = $chosen ? count($chosen) : (int) ($item['quantity'] ?? 0);
            $max    = max(0, (int) $product->max_per_order);

            if ($qty < 1 || $qty > $max) {
                return $this->fail(__('You can buy up to :n of :p in one order.', ['n' => $max, 'p' => $product->name]), 422, 'TOO_MANY');
            }

            $unit  = round(BulkPrice::unit((float) $product->price, $product->bulk_prices ?? null, $qty), 2);
            $total = round($unit * $qty, 2);
            if ($unit <= 0 || $total <= 0) {
                Log::error('Store: blocked a zero/negative price', ['slug' => $product->slug, 'price' => $product->price]);
                return $this->fail(__(':p is temporarily unavailable.', ['p' => $product->name]), 422);
            }

            $lines[] = compact('product', 'qty', 'unit', 'total', 'chosen') + ['ref' => $refs[$product->slug] ?? $refs[$item['slug']]];
        }

        $sum = round(array_sum(array_column($lines, 'total')), 2);
        if ($moved = $this->priceMoved($sum, $data)) {
            return $moved;
        }

        // Always in the same order, so two carts can never wait for each other.
        usort($lines, fn ($a, $b) => $a['product']->id <=> $b['product']->id);
        $now = null;

        try {
            DB::transaction(function () use ($userId, $lines, $sum, &$now) {
                $balance = (float) DB::table('users')->where('id', $userId)->lockForUpdate()->value('wallet_balance');
                if (round($balance - $sum, 2) < 0) {
                    throw new InsufficientFunds($balance);
                }
                foreach ($lines as $line) {
                    $now = $line;
                    $this->sellOne($userId, $line['product'], $line['qty'], $line['unit'], $line['total'], $line['chosen'], $line['ref']);
                }
            });
        } catch (OutOfStock $e) {
            $p = ['p' => $now['product']->name, 'n' => $e->available];
            return $this->fail(
                $now['chosen'] ? __('Some of the :p accounts you picked were just sold. Remove it and pick again. Nothing was charged.', $p)
                    : ($e->available === 0 ? __(':p just sold out. Remove it to continue. Nothing was charged.', $p)
                        : __('Only :n left of :p. Change the quantity. Nothing was charged.', $p)),
                422, 'OUT_OF_STOCK'
            );
        } catch (InsufficientFunds $e) {
            return $this->insufficient($sum, $e->balance);
        }

        foreach ($lines as $line) {
            if (! $line['product']->seller_id) {
                $this->recordSpend($userId, $line['total']);
            }
        }

        return $this->cartResult($userId, array_column($lines, 'ref'), 201);
    }

    private function cartResult(int $userId, array $refs, int $status = 200): JsonResponse
    {
        $orders = DB::table('log_orders')->leftJoin('seller_earnings', 'seller_earnings.log_order_id', '=', 'log_orders.id')
            ->leftJoin('sellers', 'sellers.id', '=', 'seller_earnings.seller_id')
            ->where('log_orders.user_id', $userId)->whereIn('log_orders.reference', $refs)->orderBy('log_orders.id')
            ->get(['log_orders.id', 'log_orders.reference', 'log_orders.product_name', 'log_orders.quantity', 'log_orders.total', 'sellers.shop_name']);
        $items = DB::table('log_items')->whereIn('log_order_id', $orders->pluck('id'))->orderBy('id')->get(['log_order_id', 'content'])->groupBy('log_order_id');

        return $this->ok([
            'orders'  => $orders->map(fn ($o) => [
                'ref'      => $o->reference,
                'product'  => $o->product_name,
                'quantity' => (int) $o->quantity,
                'total'    => $this->money((float) $o->total),
                'items'    => ($items[$o->id] ?? collect())->pluck('content')->all(),
                'seller'   => $o->shop_name,
            ])->all(),
            'total'   => $this->money((float) $orders->sum('total')),
            'balance' => $this->money((float) DB::table('users')->where('id', $userId)->value('wallet_balance')),
            'days'    => $orders->contains(fn ($o) => $o->shop_name !== null) ? (int) SellerMoney::rules()->hold_days : null,
        ], $status);
    }

    // ════════════════════════ Downloads ══════════════════════

    /** A signed-in customer downloading their own past order — txt or pdf. */
    public function download(Request $request, string $ref)
    {
        $format = $request->query('format') === 'pdf' ? 'pdf' : 'txt';

        $order = DB::table('log_orders')
            ->where('reference', $ref)
            ->where('user_id', $request->user()->id)
            ->first();

        abort_unless($order, 404);

        $items = DB::table('log_items')
            ->where('log_order_id', $order->id)
            ->orderBy('id')
            ->get(['content', 'label', 'preview_url']);

        // Older orders from the outside supplier (no longer sold) have no item rows: theirs live in meta.
        if ($items->isEmpty() && $order->meta) {
            $meta  = json_decode($order->meta, true) ?: [];
            $items = collect($meta['accounts'] ?? [])->map(fn ($a) => (object) [
                'content' => (string) $a, 'label' => null, 'preview_url' => null,
            ]);
        }

        $base = Str::slug($order->product_name) . '-' . $order->reference;

        if ($format === 'pdf') {
            return $this->downloadPdf($order, $items, $base . '.pdf');
        }

        return $this->textDownload($items, $base . '.txt');
    }

    private function downloadPdf(object $order, $items, string $filename)
    {
        if (! class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            Log::warning('PDF requested but dompdf is not installed');
            return $this->textDownload($items, str_replace('.pdf', '.txt', $filename));
        }

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('orders.pdf', [
            'order'    => $order,
            'items'    => $items,
            'total'    => $this->money((float) $order->total),
            'siteName' => (string) $this->setting('site.name', config('app.name', 'Numera')),
        ])->setPaper('a4')->download($filename);
    }

    private function textDownload($items, string $filename)
    {
        $body = collect($items)->pluck('content')->implode("\n\n" . str_repeat('-', 40) . "\n\n");

        return response($body, 200, [
            'Content-Type'        => 'text/plain; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    // ═════════════════════ Product lookups ═══════════════════

    /** An own-stock product that may be sold: active, and its category visible. */
    private function sellableProduct(string $slug): ?object
    {
        return DB::table('log_products')
            ->where('log_products.slug', $slug)
            ->where('log_products.is_active', true)
            ->leftJoin('log_categories', 'log_categories.id', '=', 'log_products.log_category_id')
            ->where(function ($q) {
                $q->whereNull('log_categories.id')
                  ->orWhere('log_categories.is_active', true);
            })
            ->leftJoin('sellers', 'sellers.id', '=', 'log_products.seller_id')
            ->where(fn ($q) => $this->allowedSeller($q))
            ->select('log_products.*')
            ->selectRaw('log_categories.icon AS cat_icon')
            ->selectRaw('sellers.shop_name AS seller_name')
            ->selectRaw('sellers.user_id AS seller_user_id')
            ->first();
    }

    /** Your own products, or a seller's: approved, not paused, from a seller in good standing. */
    private function allowedSeller($q): void
    {
        $q->whereNull('log_products.seller_id')
          ->orWhere(fn ($q) => $q->where('log_products.review_status', 'approved')
              ->where('log_products.seller_paused', false)
              ->where('sellers.status', 'approved'));
    }

    // ═══════════════════════ Presenters ══════════════════════

    private function present(object $p, ?int $stock = null): array
    {
        $stock ??= (int) ($p->stock ?? $this->stockOf($p->id));

        return [
            'slug'         => $p->slug,
            'name'         => $p->name,
            'seller'       => $p->seller_name ?? null,
            'category'     => $p->category,
            'category_id'  => $p->log_category_id ?? 0,
            'icon'         => $p->cat_icon ?? null,
            'image'        => $p->image ? route('media.show', $p->image) : null,
            'country'      => $p->country,
            'flag'         => $p->flag,
            'description'  => $p->description,
            'instructions' => $p->instructions,
            'price'        => $this->money((float) $p->price),
            // Lower prices for bigger orders: [{ min, price }], smallest quantity first.
            'bulk'         => array_map(
                fn ($level) => ['min' => $level['min'], 'price' => $this->money($level['price'])],
                array_values(array_filter(BulkPrice::levels($p->bulk_prices ?? null), fn ($level) => $level['price'] < (float) $p->price && $level['min'] <= (int) $p->max_per_order))
            ),
            'max'          => (int) $p->max_per_order,
            'stock'        => $stock,
            // Pre-orders cannot be delivered yet: checkout always needs stock, so
            // showing the button only led to an error. Shows "Sold out" instead.
            'pre_order'    => false,
            'previewable'  => (bool) ($p->previewable ?? false),
            'has_previews' => (bool) ($p->has_previews ?? false),
        ];
    }

    private function stockOf(int $productId): int
    {
        return (int) DB::table('log_items')
            ->where('log_product_id', $productId)
            ->where('status', 'available')
            ->count();
    }

    // ═══════════════════════ The wallet ══════════════════════

    /**
     * The single place a balance changes. MUST be called inside a transaction.
     * Locks the user row, applies the change, writes one ledger row with the
     * true balance_after. A duplicate reference throws before the balance moves.
     *
     * @throws InsufficientFunds when a debit would go below $floor
     */
    private function walletMove(int $userId, float $signedAmount, string $type, string $reference, ?string $note, ?float $floor = null): float
    {
        $balance = (float) DB::table('users')
            ->where('id', $userId)
            ->lockForUpdate()
            ->value('wallet_balance');

        $after = round($balance + $signedAmount, 2);

        if ($signedAmount < 0 && $floor !== null && $after < $floor) {
            throw new InsufficientFunds($balance);
        }

        DB::table('wallet_transactions')->insert([
            'user_id'       => $userId,
            'reference'     => $reference,
            'type'          => $type,
            'status'        => 'settled',
            'amount'        => $signedAmount,
            'balance_after' => $after,
            'currency'      => (string) $this->setting('numbers.currency.code', 'NGN'),
            'note'          => $note,
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        DB::table('users')->where('id', $userId)->update(['wallet_balance' => $after]);

        return $after;
    }

    // ═════════════════════ Shared readers ════════════════════

    private ?array $settingsCache = null;

    private function setting(string $key, mixed $default = null): mixed
    {
        if ($this->settingsCache === null) {
            $this->settingsCache = Cache::remember('settings', 300, function () {
                try {
                    return DB::table('settings')->get(['key', 'value', 'type'])
                        ->mapWithKeys(fn ($r) => [$r->key => match ($r->type) {
                            'int'   => (int) $r->value,
                            'float' => (float) $r->value,
                            'bool'  => filter_var($r->value, FILTER_VALIDATE_BOOL),
                            default => $r->value,
                        }])->all();
                } catch (\Throwable) {
                    return [];
                }
            });
        }

        $value = $this->settingsCache[$key] ?? null;

        // An empty string saved in settings means "not set", not "zero".
        if ($value === null || $value === '') {
            return $default ?? config('services.' . $key);
        }

        return $value;
    }

    private function format(float $amount): string
    {
        return $this->setting('numbers.currency.symbol')
            . number_format($amount, (int) $this->setting('numbers.currency.decimals'));
    }

    private function money(float $amount): array
    {
        return ['amount' => $amount, 'formatted' => $this->format($amount)];
    }

    private function insufficient(float $total, float $have): JsonResponse
    {
        return response()->json([
            'success' => false,
            'code'    => 'INSUFFICIENT_FUNDS',
            'message' => __('Short by :gap. This costs :price and your balance is :have.', [
                'gap'   => $this->format(max(0, $total - $have)),
                'price' => $this->format($total),
                'have'  => $this->format($have),
            ]),
        ], 422);
    }

    private function ok(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $data], $status);
    }

    private function fail(string $message, int $status = 422, ?string $code = null): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message, 'code' => $code], $status);
    }
}

/** Thrown inside the purchase transaction when stock ran short. */
class OutOfStock extends \RuntimeException
{
    public function __construct(public readonly int $available)
    {
        parent::__construct('Out of stock.');
    }
}