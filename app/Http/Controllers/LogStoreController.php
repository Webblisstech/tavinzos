<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientFunds;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * The account store: pre-made accounts the admin uploads, sold from stock,
 * plus the external catalog (presented identically).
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
 *   EXTERNAL            hidden / disabled products cannot be bought by a
 *                       crafted request. Debit first, then buy. A failure —
 *                       including an exception or an empty delivery — is
 *                       refunded ONCE: the refund reference is derived from
 *                       the debit, so a repeat collides on the unique key.
 *                       Repeated failures on one product cool down so a
 *                       customer can't hammer a broken listing.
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
    private const EXTERNAL_MAX_QTY     = 100;
    private const EXTERNAL_FAIL_COOL   = 30;   // seconds a product rests after a failed buy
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
            ->select('log_products.*')
            ->selectSub($stock, 'stock')
            ->selectRaw('COALESCE(log_products.previewable, 0) AS previewable')
            ->selectRaw('EXISTS (SELECT 1 FROM log_items WHERE log_items.log_product_id = log_products.id AND log_items.status = ? AND log_items.preview_url IS NOT NULL) AS has_previews', ['available'])
            ->selectRaw('log_categories.icon AS cat_icon')
            ->orderBy('log_products.sort')
            ->orderBy('log_products.category')
            ->orderBy('log_products.name')
            ->get()
            ->map(fn ($p) => $this->present($p));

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

        foreach ($this->externalProducts() as $ext) {
            $key = 'x:' . $ext['category'];
            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'name'     => $ext['category'],
                    'icon'     => \App\Support\PlatformIcon::forText($ext['category']),
                    'products' => [],
                ];
            }
            $groups[$key]['products'][] = $ext;
        }

        return view('logs.index', [
            'groups'  => $groups,
            'balance' => $this->money((float) $request->user()->wallet_balance),
        ]);
    }

    /** The buy modal's live detail — fresh stock, in case it moved. */
    public function show(Request $request, string $slug): JsonResponse
    {
        if ($this->isExternalSlug($slug)) {
            $ext = $this->externalProduct(substr($slug, 2));
            abort_unless($ext, 404);

            return $this->ok($this->presentExternal($ext));
        }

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

            return $this->isExternalSlug($data['slug'])
                ? $this->purchaseExternal($userId, substr($data['slug'], 2), (int) ($data['quantity'] ?? 1), $data)
                : $this->purchaseOwn($userId, $data);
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

        $unit  = round((float) $product->price, 2);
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
            $result = DB::transaction(function () use ($userId, $product, $qty, $total, $unit, $chosen, $ref) {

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

                return ['ref' => $ref, 'items' => $items, 'balance' => $balanceAfter];
            });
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

        $this->recordSpend($userId, $total);

        return $this->ok([
            'ref'      => $result['ref'],
            'product'  => $product->name,
            'quantity' => $qty,
            'total'    => $this->money($total),
            'balance'  => $this->money($result['balance']),
            'items'    => $result['items']->pluck('content')->all(),
        ], 201);
    }

    // ──────────────────────── External ───────────────────────

    private function purchaseExternal(int $userId, string $extId, int $amount, array $data): JsonResponse
    {
        $amount = max(1, min(self::EXTERNAL_MAX_QTY, $amount));

        // Same visibility rules as the store page — a hidden or disabled
        // product cannot be bought by posting its slug directly.
        $product = $this->externalProduct($extId);

        if (! $product) {
            return $this->fail(__('That product is no longer available.'), 404);
        }

        $coolKey = 'store:ext:cool:' . $userId . ':' . $extId;
        if (Cache::has($coolKey)) {
            return $this->fail(__('This item is temporarily unavailable. Please try again shortly or pick another.'), 429, 'COOLDOWN');
        }

        if ($product['stock'] < $amount) {
            return $this->fail(__('Not enough stock. Only :n left.', ['n' => $product['stock']]), 422, 'OUT_OF_STOCK');
        }

        $unit  = (float) $product['price']['amount'];
        $total = round($unit * $amount, 2);

        if ($unit <= 0 || $total <= 0) {
            Log::error('Store: blocked a zero/negative external price', ['ext_id' => $extId, 'unit' => $unit]);
            return $this->fail(__('That product is temporarily unavailable.'), 422);
        }

        if ($moved = $this->priceMoved($total, $data)) {
            return $moved;
        }

        if ($this->justBought($userId, $product['name'], $amount, $data)) {
            return $this->askAgain();
        }

        // ── 1. Debit ─────────────────────────────────────────────────
        $key = $data['key'];      // ties debit, refund and order together

        try {
            $balanceAfter = DB::transaction(fn () => $this->walletMove(
                $userId, -$total, 'purchase', 'ACH' . $key, $product['name'], 0.0
            ));
        } catch (InsufficientFunds $e) {
            return $this->insufficient($total, $e->balance);
        }

        // ── 2. Buy ───────────────────────────────────────────────────
        try {
            $result = \App\Support\ShopVia::buy($extId, $amount);
        } catch (\Throwable $e) {
            Log::warning('Store: external buy threw — refunding, reconcile with provider', [
                'user_id' => $userId, 'ext_id' => $extId, 'key' => $key, 'error' => $e->getMessage(),
            ]);
            $result = ['ok' => false];
        }

        $accounts = array_values(array_filter((array) ($result['accounts'] ?? []), fn ($a) => trim((string) $a) !== ''));

        // Paid but nothing usable came back counts as a failure too.
        if (empty($result['ok']) || count($accounts) === 0) {
            if (! empty($result['ok'])) {
                Log::warning('Store: provider said ok but delivered nothing — refunding', [
                    'user_id' => $userId, 'ext_id' => $extId, 'key' => $key,
                    'trans_id' => $result['trans_id'] ?? null,
                ]);
            }

            // "unavailable" is a clear no. Anything else may have gone through on their side.
            if (empty($result['ok']) && ($result['message'] ?? '') !== 'unavailable') {
                Log::critical('Store: no clear answer from the provider, customer refunded. Check their order list for a paid order.', [
                    'user_id' => $userId, 'ext_id' => $extId, 'quantity' => $amount, 'key' => $key,
                ]);
            }

            $this->refundOnce($userId, $total, 'ACR' . $key, $product['name']);
            Cache::put($coolKey, 1, self::EXTERNAL_FAIL_COOL);

            return $this->notCharged();
        }

        // Fewer accounts than paid for: give back the difference.
        if (count($accounts) < $amount) {
            $missing = $amount - count($accounts);
            $back    = round($unit * $missing, 2);

            try {
                $balanceAfter = $this->refundOnce($userId, $back, 'ACP' . $key, $missing . ' × ' . $product['name']) ?? $balanceAfter;
                $total        = round($total - $back, 2);
                $amount       = count($accounts);
            } catch (\Throwable $e) {
                Log::critical('Store: could not refund missing accounts', ['user_id' => $userId, 'key' => $key, 'amount' => $back, 'error' => $e->getMessage()]);
            }
        }

        // ── 3. Record ────────────────────────────────────────────────
        $ref = 'AC' . $key;

        try {
            DB::transaction(function () use ($ref, $userId, $product, $amount, $unit, $total, $result, $accounts, $key) {
                DB::table('log_orders')->insert([
                    'reference'    => $ref,
                    'user_id'      => $userId,
                    'product_name' => $product['name'],
                    'quantity'     => $amount,
                    'unit_price'   => $unit,
                    'total'        => $total,
                    'currency'     => (string) $this->setting('numbers.currency.code', 'NGN'),
                    'status'       => 'delivered',
                    'meta'         => json_encode([
                        's'        => 'x',
                        'ext_id'   => $product['ext_id'],
                        't'        => $result['trans_id'] ?? null,
                        'accounts' => $accounts,
                    ]),
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]);

                DB::table('wallet_transactions')
                    ->where('reference', 'ACH' . $key)
                    ->update(['note' => $product['name'] . ' · ' . $ref, 'updated_at' => now()]);
            });
        } catch (\Throwable $e) {
            // The customer has paid and the provider delivered: never lose the
            // credentials. Log them for support and still show them on screen.
            Log::error('Store: external order failed to save — credentials in log', [
                'user_id' => $userId, 'ref' => $ref, 'ext_id' => $extId,
                'trans_id' => $result['trans_id'] ?? null, 'accounts' => $accounts,
                'error' => $e->getMessage(),
            ]);
        }

        $this->recordSpend($userId, $total);
        Cache::forget('shopvia:products');

        return $this->ok([
            'ref'      => $ref,
            'product'  => $product['name'],
            'quantity' => $amount,
            'total'    => $this->money($total),
            'balance'  => $this->money($balanceAfter),
            'items'    => $accounts,
        ], 201);
    }

    /** Refunds a failed external buy. Safe to call twice — the second is a no-op. */
    private function refundOnce(int $userId, float $total, string $reference, string $name): ?float
    {
        try {
            return DB::transaction(fn () => $this->walletMove(
                $userId, $total, 'refund', $reference, 'Refund: ' . $name
            ));
        } catch (QueryException $e) {
            if ($this->isDuplicateKey($e)) {
                Log::warning('Store: blocked a duplicate refund', ['ref' => $reference]);
                return null;
            }
            throw $e;
        }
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

        // External orders have no item rows — their credentials live in meta.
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
            ->select('log_products.*')
            ->selectRaw('log_categories.icon AS cat_icon')
            ->first();
    }

    private function isExternalSlug(string $slug): bool
    {
        return Str::startsWith($slug, 'x-') && strlen($slug) > 2
            && ! DB::table('log_products')->where('slug', $slug)->exists();   // our own "x-..." products
    }

    /**
     * The external catalog as customers may see it: enabled, in stock, not
     * admin-hidden, priced (override wins). One definition used by the page,
     * the detail endpoint AND the purchase — so they can never disagree.
     */
    private function externalCatalog(): array
    {
        if (! (bool) $this->setting('store.external_enabled', true)) {
            return [];
        }

        $overrides = DB::table('external_overrides')->get()->keyBy('ext_id');

        return collect(\App\Support\ShopVia::products())
            ->filter(fn ($p) => (int) ($p['stock'] ?? 0) > 0)
            ->reject(fn ($p) => (bool) ($overrides[$p['id']]->hidden ?? false))
            ->map(function ($p) use ($overrides) {
                $o = $overrides[$p['id']] ?? null;

                $price = ($o && $o->price !== null)
                    ? $this->money(round((float) $o->price, 2))
                    : $this->externalRetail((float) $p['price']);

                return ['raw' => $p, 'price' => $price];
            })
            ->filter(fn ($x) => $x['price']['amount'] > 0)   // never list a free item
            ->keyBy(fn ($x) => (string) $x['raw']['id'])
            ->all();
    }

    private function externalProducts(): array
    {
        return array_values(array_map(
            fn ($x) => $this->presentExternal($this->shapeExternal($x)),
            $this->externalCatalog()
        ));
    }

    private function externalProduct(string $extId): ?array
    {
        $x = $this->externalCatalog()[$extId] ?? null;

        return $x ? $this->shapeExternal($x) : null;
    }

    private function shapeExternal(array $x): array
    {
        $p = $x['raw'];

        return [
            'ext_id'   => (string) $p['id'],
            'name'     => $p['name'],
            'category' => $p['category'] ?: __('Accounts'),
            'note'     => $p['note'] ?? null,
            'stock'    => (int) $p['stock'],
            'price'    => $x['price'],
            'raw_cat'  => $p['category'] ?? null,
        ];
    }

    /** External price → retail (FX rate + markup, admin-set). */
    private function externalRetail(float $providerPrice): array
    {
        $rate  = (float) $this->setting('shopvia.rate', $this->setting('numbers.currency.usd_rate', 1600));
        $mode  = (string) $this->setting('shopvia.markup_mode', $this->setting('numbers.markup.mode', 'percent'));
        $value = (float) $this->setting('shopvia.markup_value', $this->setting('numbers.markup.value', 35));

        // An empty or zero rate setting must not turn into a ₦0 price.
        if ($rate <= 0) {
            $rate = (float) ($this->setting('numbers.currency.usd_rate', 1600) ?: 1600);
        }

        $local = $providerPrice * $rate;
        $price = $mode === 'flat' ? $local + $value : $local * (1 + $value / 100);

        return $this->money(round($price, (int) $this->setting('numbers.currency.decimals')));
    }

    // ═══════════════════════ Presenters ══════════════════════

    private function present(object $p, ?int $stock = null): array
    {
        $stock ??= (int) ($p->stock ?? $this->stockOf($p->id));

        return [
            'slug'         => $p->slug,
            'name'         => $p->name,
            'category'     => $p->category,
            'category_id'  => $p->log_category_id ?? 0,
            'icon'         => $p->cat_icon ?? null,
            'image'        => $p->image ? route('media.show', $p->image) : null,
            'country'      => $p->country,
            'flag'         => $p->flag,
            'description'  => $p->description,
            'instructions' => $p->instructions,
            'price'        => $this->money((float) $p->price),
            'max'          => (int) $p->max_per_order,
            'stock'        => $stock,
            // Pre-orders cannot be delivered yet: checkout always needs stock, so
            // showing the button only led to an error. Shows "Sold out" instead.
            'pre_order'    => false,
            'previewable'  => (bool) ($p->previewable ?? false),
            'has_previews' => (bool) ($p->has_previews ?? false),
        ];
    }

    /** External products, shaped exactly like our own. Never reveals the provider. */
    private function presentExternal(array $e): array
    {
        return [
            'slug'         => 'x-' . $e['ext_id'],
            'source'       => 'ext',
            'name'         => $e['name'],
            'category'     => $e['category'],
            'category_id'  => 0,
            'icon'         => \App\Support\PlatformIcon::forText($e['name'], $e['raw_cat']),
            'image'        => null,
            'country'      => null,
            'flag'         => null,
            'description'  => $e['note'],
            'instructions' => null,
            'price'        => $e['price'],
            'max'          => min(self::EXTERNAL_MAX_QTY, $e['stock']),
            'stock'        => $e['stock'],
            'pre_order'    => false,
            'previewable'  => false,
            'has_previews' => false,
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

    private function isDuplicateKey(QueryException $e): bool
    {
        return (int) ($e->errorInfo[1] ?? 0) === 1062;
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