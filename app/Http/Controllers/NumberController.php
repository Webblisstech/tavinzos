<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientFunds;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Virtual numbers — upstream calls, caching, retail pricing and the
 * customer-facing responses.
 *
 * Nothing upstream is ever passed through. Every response is rebuilt from a
 * whitelist, so a customer never sees the supplier, the cost price, a route
 * handle, an activation ID, or upstream error wording.
 *
 * ── Money rules (each enforced in more than one place) ──────────────────
 *
 *   PURCHASE   one at a time per customer (cache lock)
 *              debit first, inside a row lock, then buy
 *              a failed buy is reversed ONCE — the reversal reference is
 *              derived from the hold, so a repeat collides on the unique key
 *
 *   CANCEL     one at a time per order AND per customer (cache locks) —
 *              a double-click's second request is refused outright
 *              refund only through an atomic claim on refunded_at
 *              the refund reference is derived from the order, so even a
 *              bug elsewhere cannot write a second refund for one order
 *
 *   LEDGER     every balance change is made by walletMove(), inside a
 *              transaction, with the user row locked, and writes exactly
 *              one wallet_transactions row with the true balance_after
 */
class NumberController extends Controller
{
    /** Seconds a cancel lock is held — longer than any upstream timeout. */
    private const CANCEL_LOCK_SECONDS = 45;

    /** Seconds a purchase lock is held. */
    private const PURCHASE_LOCK_SECONDS = 60;

    // ═════════════════════════ Pages ═════════════════════════

    /** The servers: address word => [order mode, name, what it is]. */
    private const SERVERS = [
        'usa-1' => ['usa', 'USA Server 1', 'United States numbers'],
        'usa-2' => ['usa2', 'USA Server 2', 'United States numbers'],
        'usa-3' => ['usa3', 'USA Server 3', 'United States numbers'],
        'all'   => ['global', 'All countries', 'Numbers from other countries'],
        'all-2' => ['global2', 'All countries 2', 'Numbers from other countries'],
    ];

    /**
     * /numbers               choose a server
     * /numbers?server=usa-1  one server's own page
     */
    public function index(Request $request)
    {
        $open = $this->openServers();

        abort_if($open === [], 503, __('Number service is temporarily unavailable.'));

        // Older links use ?tab=usa and ?tab=global.
        $asked = $request->query('server') ?? ['usa' => 'usa-1', 'global' => 'all'][(string) (is_string($t = $request->query('tab')) ? $t : '')] ?? null;

        if (is_string($asked) && isset($open[$asked])) {
            return $this->serverPage($request, $asked, $open);
        }
        if (count($open) === 1) {
            return $this->serverPage($request, array_key_first($open), $open);
        }

        return view('numbers.servers', [
            'servers' => collect($open)->map(fn ($s, $slug) => [
                'slug' => $slug, 'name' => __($s[1]), 'about' => __($s[2]), 'global' => $this->isWorld($s[0]),
            ] + $this->glance($s[0]))->values(),
            'orders'  => $this->activeOrders($request)->where('status', 'Waiting')->values()
                ->map(fn ($o) => $o + ['server' => collect($open)->search(fn ($s) => $s[0] === $o['mode']) ?: array_key_first($open)]),
        ]);
    }

    private function openServers(): array
    {
        return array_filter(self::SERVERS, fn ($s) => $this->serverOpen($s[0]));
    }

    private function serverOpen(string $mode): bool
    {
        return (bool) $this->setting('numbers.' . $mode . '.enabled', true)
            && ($mode !== 'usa2' || \App\Support\NumberServer2::ready())
            && ($mode !== 'usa3' || \App\Support\NumberServer3::ready())
            && ($mode !== 'global2' || \App\Support\NumberWorld2::ready());
    }

    /** Servers where the customer picks a country first. */
    private function isWorld(string $mode): bool
    {
        return $mode === 'global' || $mode === 'global2';
    }

    /** Which worldwide server a page is asking for: its address word, all or all-2. */
    private function worldAsked(Request $request): string
    {
        return $request->input('server') === 'all-2' ? 'global2' : 'global';
    }

    private function serverPage(Request $request, string $slug, array $open)
    {
        [$mode, $name] = $open[$slug];
        $global = $this->isWorld($mode);
        $list   = $global ? $this->countries(mode: $mode) : $this->catalogueOf($mode);

        return view('numbers.index', [
            'server'        => ['slug' => $slug, 'mode' => $mode, 'name' => __($name), 'more' => count($open) > 1],
            'tab'           => $global ? 'global' : 'usa',
            'usaEnabled'    => ! $global,
            'globalEnabled' => $global,
            'orders'        => $this->activeOrders($request),
            'balance'       => $this->moneyRaw($this->balance($request)),
            'tutorial'      => (string) $this->setting('site.tutorial_url', ''),
            'usaServices'   => ! $global && $list['ok'] ? $this->presentCatalogue($list['data'], $mode) : collect(),
            'usaError'      => $global || $list['ok'] ? null : $this->message($list),
            'countries'     => $global && $list['ok'] ? $this->presentCountries($list['data']) : collect(),
            'countryError'  => ! $global || $list['ok'] ? null : $this->message($list),
            'pollUsa'       => config('services.numbers.usa.poll'),
            'pollGlobal'    => config('services.numbers.global.poll'),
            'cancelLock'    => $this->setting('numbers.cancel_lock'),
        ]);
    }

    /** A few words for the choosing page. Reads only what is already saved, so that page never waits for a supplier. */
    private function glance(string $mode): array
    {
        if ($this->isWorld($mode)) {
            $saved = Cache::get("numbers:$mode:countries") ?? Cache::get("numbers:$mode:countries:last");

            return ['count' => $saved ? $this->presentCountries($saved)->count() : 0, 'from' => null];
        }

        $saved = Cache::get("numbers:$mode:catalogue") ?? Cache::get("numbers:$mode:catalogue:last");
        $list  = $saved ? $this->presentCatalogue($saved, $mode) : collect();

        return ['count' => $list->pluck('name')->unique()->count(), 'from' => $list->sortBy('price.amount')->first()['price']['formatted'] ?? null];
    }

    /** Everything still in flight, so a page reload never loses an order. */
    public function orders(Request $request): JsonResponse
    {
        return $this->ok($this->activeOrders($request));
    }

    private function activeOrders(Request $request)
    {
        return DB::table('verifications')
            ->where('user_id', $request->user()->id)
            ->where(function ($q) {
                $q->where('status', 'waiting')
                  ->orWhere('updated_at', '>=', now()->subHours(2));
            })
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->map(fn ($row) => $this->presentOrder($row))
            ->values();
    }

    /** The ONLY shape an order is sent out in. No cost, no activation id. */
    private function presentOrder(object $row): array
    {
        return [
            'ref'       => $row->reference,
            'mode'      => $row->gateway,
            'service'   => $row->service,
            'country'   => $row->country,
            'number'    => $row->phone_number,
            'status'    => ucfirst($row->status),
            'code'      => $row->code,
            // Only an old number that was asked for another code: when it can receive again, at the latest.
            'wake'      => $row->gateway === 'usa3' && $row->status === 'waiting' ? \App\Support\NumberServer3::wake((string) $row->activation_id) : null,
            'charged'   => [
                'amount'    => (float) $row->price,
                'formatted' => $this->format((float) $row->price),
            ],
            'refunded'  => (bool) $row->refunded_at,
            'bought_at' => $row->purchased_at
                ? strtotime($row->purchased_at)
                : strtotime($row->created_at),
        ];
    }

    // ═══════════════════════ Catalogue ═══════════════════════

    public function usaServices(Request $request): JsonResponse
    {
        $response = $this->usaCatalogue(fresh: $request->boolean('fresh'));

        return $response['ok']
            ? $this->ok($this->presentCatalogue($response['data'])->values())
            : $this->fail($response);
    }

    public function globalServices(Request $request, int $country): JsonResponse
    {
        $mode = $this->worldAsked($request);

        if (! $this->serverOpen($mode) || ($mode === 'global2' && $this->world2Country($country) === null)) {
            return $this->fail(['code' => 'POOL_DISABLED', 'status' => 422]);
        }

        $response = $this->call($mode, 'get', '/services/' . $country);

        if (! $response['ok']) {
            return $this->fail($response);
        }

        $services = collect($response['data']['services'] ?? [])
            ->reject(fn ($s) => $mode === 'global2' && \App\Support\NumberOverrides::serviceBlocked($s['name'], $s['code']))
            ->map(fn ($s) => ['code' => $s['code'], 'name' => $s['name']])
            ->values();

        return $this->ok($services);
    }

    /**
     * Price tiers as retail figures plus an opaque quote token. The real cost
     * and the route handle stay in the cache — neither crosses the wire.
     */
    public function globalPrices(Request $request): JsonResponse
    {
        $input = $request->validate([
            'country' => ['required', 'integer', 'min:0', 'max:199999'],
            'service' => ['required', 'string', 'max:64'],
        ]);

        if (\App\Support\NumberOverrides::serviceBlocked($input['service'], $input['service'])) {
            return $this->fail(['code' => 'INVALID_SERVICE', 'status' => 422]);
        }

        $mode  = $this->worldAsked($request);
        $place = $mode === 'global2' ? $this->world2Country((int) $input['country']) : null;

        if (! $this->serverOpen($mode) || ($mode === 'global2' && $place === null)) {
            return $this->fail(['code' => 'POOL_DISABLED', 'status' => 422]);
        }

        $response = $this->call($mode, 'post', '/prices', [
            'country' => $input['country'],
            'service' => $input['service'],
        ]);

        if (! $response['ok']) {
            return $this->fail($response);
        }

        // Server 2 rules go by names, because its ids mean other things on the first server.
        $name = $response['data']['name'] ?? null;
        $for  = $mode === 'global2' ? [$name, $place] : [$input['service'], (string) $input['country']];

        if ($mode === 'global2' && \App\Support\NumberOverrides::serviceBlocked($name, $input['service'])) {
            return $this->fail(['code' => 'INVALID_SERVICE', 'status' => 422]);
        }

        $tiers = collect($response['data']['tiers'] ?? [])
            ->reject(fn ($tier, $index) => \App\Support\NumberOverrides::tierBlocked(
                (int) $input['country'], $input['service'], $tier['route'] ?? $index
            ))
            ->values()
            ->map(function ($tier, $index) use ($request, $input, $mode, $name, $for) {
                $token = Str::random(24);

                Cache::put($this->quoteKey($request, $token), [
                    'country' => $input['country'],
                    'service' => $input['service'],
                    'price'   => (float) $tier['price'],
                    'route'   => $tier['route'] ?? null,
                    'mode'    => $mode,
                    'name'    => $name,
                    'for'     => $for,
                ], config('services.numbers.cache.quote'));

                return [
                    'quote'     => $token,
                    'label'     => $index === 0 ? __('Best price') : __('Option :n', ['n' => $index + 1]),
                    'price'     => $this->money((float) $tier['price'], $for[0], $for[1], $mode),
                    'available' => (int) ($tier['available'] ?? 0),
                ];
            })
            ->values();

        return $this->ok($tiers);
    }

    // ════════════════════════ Purchase ═══════════════════════

    /**
     *   1. work out cost and price WITHOUT calling upstream
     *   2. debit the wallet inside a locked transaction
     *   3. only then buy the number
     *   4. if the purchase fails, reverse the debit — exactly once
     */
    public function purchase(Request $request): JsonResponse
    {
        $request->validate(['mode' => ['required', Rule::in(['usa', 'usa2', 'usa3', 'global', 'global2'])]]);

        $lock = Cache::lock('numbers:buy:' . $request->user()->id, self::PURCHASE_LOCK_SECONDS);

        if (! $lock->get()) {
            return $this->fail(['code' => 'PURCHASE_IN_PROGRESS', 'status' => 429]);
        }

        try {
            return $this->doPurchase($request);
        } finally {
            $lock->release();
        }
    }

    private function doPurchase(Request $request): JsonResponse
    {
        $mode   = $request->input('mode');
        $userId = $request->user()->id;

        if (! $this->serverOpen($mode)) {
            return $this->fail(['code' => 'POOL_DISABLED', 'status' => 422]);
        }

        // ── 1. Price it ──────────────────────────────────────────────
        $intent = $this->isWorld($mode) ? $this->globalIntent($request, $mode) : $this->usaIntent($request, $mode);

        if (isset($intent['error'])) {
            return $this->fail($intent['error']);
        }

        $ceiling = (int) $this->setting('numbers.max_active_per_user', 10);

        if ($ceiling > 0 && $this->activeCount($userId) >= $ceiling) {
            return response()->json([
                'success' => false,
                'message' => __('You already have :n numbers waiting. Use or cancel one first.', ['n' => $ceiling]),
            ], 422);
        }

        $cost  = (float) $intent['cost'];
        $price = $this->sell($cost, $intent['price_service'] ?? null, $intent['price_country'] ?? null, $mode);

        if ($price <= 0) {
            return $this->fail(['code' => 'INVALID_SERVICE', 'status' => 422]);
        }

        // The price the customer agreed to. If ours went up since the page opened, ask again.
        if (is_numeric($request->input('expect')) && $price > (float) $request->input('expect') + 0.01) {
            return $this->fail(['code' => 'PRICE_CHANGED', 'status' => 422, 'price' => $this->format($price)]);
        }

        // ── 2. Take the money ────────────────────────────────────────
        $hold = 'HOLD' . strtoupper(Str::random(10));

        try {
            $balanceAfter = $this->debit($userId, $price, $hold, $intent['name']);
        } catch (InsufficientFunds $e) {
            return response()->json([
                'success' => false,
                'message' => __('Short by :gap. This costs :price and your balance is :have.', [
                    'gap'   => $this->format(max(0, $price - $e->balance)),
                    'price' => $this->format($price),
                    'have'  => $this->format($e->balance),
                ]),
                'code'    => 'INSUFFICIENT_FUNDS',
            ], 422);
        }

        // ── 3. Buy it ────────────────────────────────────────────────
        $response = $this->call($mode, 'post', '/purchase', $intent['payload']);

        if (! $response['ok'] && $this->isWorld($mode) && $this->quoteWentStale($response)) {
            $replacement = $this->requote($intent, $cost, $mode);

            if ($replacement) {
                $response = $this->call($mode, 'post', '/purchase', $replacement['payload']);

                if ($response['ok']) {
                    $cost = $replacement['cost'];
                    Log::info('Re-quoted a lapsed price', ['user_id' => $userId]);
                }
            }
        }

        // ── 4. Failed: give the hold back, once ──────────────────────
        if (! $response['ok']) {
            if (($response['code'] ?? null) === 'TRANSPORT_ERROR') {
                Log::warning('Number purchase outcome unknown — reversed, check upstream', [
                    'user_id' => $userId, 'mode' => $mode, 'hold' => $hold,
                ]);
            }

            $this->reverseHold($userId, $price, $hold);

            // Server 3 got dearer a moment ago: tell the new price, so the customer can decide.
            if ($mode === 'usa3' && ($response['code'] ?? null) === 'INVALID_PRICE') {
                $now = collect($this->catalogueOf($mode)['data'] ?? [])->first(fn ($s) => (string) $s['code'] === (string) $intent['code']);
                $new = $now ? $this->sell((float) $now['price'], $intent['name'], null, $mode) : null;

                return $this->fail($new !== null && $new > $price
                    ? ['code' => 'PRICE_CHANGED', 'status' => 422, 'price' => $this->format($new)]
                    : ['code' => 'OUT_OF_STOCK', 'status' => 422]);
            }

            return $this->fail($response);
        }

        // This server says what it really charged us.
        if (in_array($mode, ['usa2', 'usa3', 'global2'], true) && isset($response['data']['cost'])) {
            if ($response['data']['cost'] > $cost + 0.0001) {
                Log::warning('A numbers server charged more than its list price', ['server' => $mode, 'listed' => $cost, 'charged' => $response['data']['cost']]);
            }
            $cost = (float) $response['data']['cost'];
        }

        // ── 5. Succeeded: record it and tie the debit to the order ───
        $ref = $this->record($userId, $mode, $response['data'] ?? [], $cost, $price, $intent, $hold);

        if (! empty($intent['token'])) {
            Cache::forget($this->quoteKey($request, $intent['token']));
        }

        \App\Support\Referral::recordSpend($userId, $price);

        $row = DB::table('verifications')->where('reference', $ref)->first();

        return $this->ok(
            $this->presentOrder($row) + ['balance' => $this->moneyRaw($balanceAfter)],
            201
        );
    }

    private function quoteWentStale(array $response): bool
    {
        return in_array($response['code'] ?? null, [
            'INVALID_PRICE',
            'PRICE_VERIFICATION_FAILED',
            'NO_NUMBERS_AVAILABLE',
        ], true) || ($response['status'] ?? 0) === 422;
    }

    /** A live tier that costs no more than the original quote, or null. */
    private function requote(array $intent, float $ceiling, string $mode = 'global'): ?array
    {
        $payload = $intent['payload'];

        $prices = $this->call($mode, 'post', '/prices', [
            'country' => $payload['country'],
            'service' => $payload['service'],
        ]);

        if (! $prices['ok']) {
            return null;
        }

        $tier = collect($prices['data']['tiers'] ?? [])
            ->filter(fn ($t) => (float) $t['price'] <= $ceiling + 0.0001)
            ->sortByDesc('price')
            ->first();

        if (! $tier) {
            return null;
        }

        return [
            'cost'    => (float) $tier['price'],
            'payload' => array_filter([
                'country'      => $payload['country'],
                'service'      => $payload['service'],
                'price'        => $tier['price'],
                'route'        => $tier['route'] ?? null,
                'service_name' => $payload['service_name'] ?? null,
            ], fn ($v) => $v !== null),
        ];
    }

    private function usaIntent(Request $request, string $mode = 'usa'): array
    {
        $input = $request->validate(['code' => ['required', 'string', 'max:64']]);

        $service = collect($this->catalogueOf($mode)['data'] ?? [])->first(fn ($s) => (string) $s['code'] === $input['code']);

        if (! $service) {
            return ['error' => $this->err('INVALID_SERVICE', 422)];
        }

        if ($this->hidden($service, $mode)) {
            return ['error' => $this->err('INVALID_SERVICE', 422)];
        }

        if ($mode !== 'usa' && ($service['available'] ?? 1) < 1) {
            return ['error' => $this->err('OUT_OF_STOCK', 422)];
        }

        return [
            'cost'          => (float) $service['price'],
            'name'          => $service['name'] ?? null,
            'code'          => $input['code'],
            'price_service' => $service['name'] ?? null,
            'price_country' => null,
            'payload'       => [
                'country'  => 'USA',
                'app'      => $input['code'],
                'app_name' => $service['name'] ?? null,
            ] + ($mode === 'usa3' ? ['max' => (float) $service['price']] : []),   // the most we pay
        ];
    }

    private function globalIntent(Request $request, string $mode = 'global'): array
    {
        $input = $request->validate([
            'quote'        => ['required', 'string', 'size:24'],
            'service_name' => ['nullable', 'string', 'max:64'],
        ]);

        // Read, don't consume — the token is forgotten only once a number
        // has actually been issued.
        $quote = Cache::get($this->quoteKey($request, $input['quote']));

        // A price only works on the server that gave it.
        if (! $quote || ($quote['mode'] ?? 'global') !== $mode) {
            return ['error' => $this->err('QUOTE_EXPIRED', 422)];
        }

        return [
            'cost'          => (float) $quote['price'],
            'name'          => $quote['name'] ?? $input['service_name'] ?? null,
            'code'          => $quote['service'],
            'token'         => $input['quote'],
            'price_service' => $quote['for'][0] ?? $quote['service'],
            'price_country' => $quote['for'][1] ?? (string) $quote['country'],
            'payload'       => array_filter([
                'country'      => $quote['country'],
                'service'      => $quote['service'],
                'price'        => $quote['price'],
                'route'        => $quote['route'],
                'service_name' => $input['service_name'] ?? null,
            ], fn ($v) => $v !== null),
        ];
    }

    /**
     * Saves the order and links the debit to it, in one transaction. The
     * number is already bought and paid for, so a failure here is logged with
     * everything needed to find it.
     */
    private function record(int $userId, string $mode, array $data, float $cost, float $price, array $intent, string $hold): string
    {
        $ref = strtoupper(Str::random(10));

        try {
            DB::transaction(function () use ($userId, $mode, $data, $cost, $price, $intent, $hold, $ref) {
                $id = DB::table('verifications')->insertGetId([
                    'user_id'       => $userId,
                    'reference'     => $ref,
                    'gateway'       => $mode,
                    'activation_id' => (string) ($data['activation_id'] ?? ''),
                    'country'       => $data['country'] ?? null,
                    'service'       => $intent['name'] ?: ($data['service'] ?? null),
                    'service_code'  => $intent['code'] ?? null,
                    'phone_number'  => $data['phone_number'] ?? null,
                    'status'        => 'waiting',
                    'cost'          => $cost,
                    'price'         => $price,
                    'currency'      => (string) $this->setting('numbers.currency.code', 'NGN'),
                    'purchased_at'  => now(),
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]);

                DB::table('wallet_transactions')
                    ->where('reference', $hold)
                    ->update(['verification_id' => $id, 'updated_at' => now()]);
            });
        } catch (\Throwable $e) {
            Log::error('Verification row failed to save — number is orphaned', [
                'gateway'       => $mode,
                'activation_id' => $data['activation_id'] ?? null,
                'user_id'       => $userId,
                'hold'          => $hold,
                'error'         => $e->getMessage(),
            ]);

            throw $e;
        }

        return $ref;
    }

    private function activeCount(int $userId): int
    {
        return (int) DB::table('verifications')
            ->where('user_id', $userId)
            ->where('status', 'waiting')
            ->count();
    }

    // ═════════════════════ Check and cancel ══════════════════

    /** Polls upstream for a code. A poll never moves money. */
    public function check(string $ref, Request $request): JsonResponse
    {
        $order = $this->resolveRef($request, $ref);

        if ($order->status === 'completed' && $order->code) {
            return $this->ok([
                'ref'              => $ref,
                'status'           => 'Completed',
                'code'             => $order->code,
                'number'           => $order->phone_number,
                'refunded'         => $order->refunded_at !== null,
                'refund_claimable' => false,
            ]);
        }

        if ($order->refunded_at) {
            return $this->ok([
                'ref'              => $ref,
                'mode'             => $order->gateway,
                'status'           => 'Cancelled',
                'code'             => null,
                'number'           => $order->phone_number,
                'refunded'         => true,
                'refund_claimable' => false,
            ]);
        }

        $response = $this->call($order->gateway, 'get', '/check/' . rawurlencode($order->activation_id));

        if (! $response['ok']) {
            return $this->fail($response);
        }

        $data   = $response['data'] ?? [];
        $status = $data['status'] ?? 'Waiting';

        if (in_array($order->gateway, ['usa3', 'global2'], true) && $this->oldCode($order, $data['code'] ?? null)) {
            [$status, $data['code']] = ['Waiting', null];
        }

        $this->syncStatus($order, $status, $data['code'] ?? null);

        return $this->ok([
            'ref'              => $ref,
            'mode'             => $order->gateway,
            'status'           => $status,
            'code'             => $data['code'] ?? null,
            'number'           => $data['phone_number'] ?? $order->phone_number,
            'refunded'         => false,
            'refund_claimable' => $status === 'Cancelled' && empty($data['code']) && ! $order->code,
        ]);
    }

    /**
     * One more code on a number that already got one. The first call only tells the
     * price. The second one, with that price in "expect", asks for the code. It becomes
     * an order of its own, so the first code stays in the history and the usual
     * waiting, cancel and refund rules work for the new one.
     */
    public function resend(string $ref, Request $request): JsonResponse
    {
        $order  = $this->resolveRef($request, $ref);
        $userId = $request->user()->id;

        if (! in_array($order->gateway, ['usa3', 'global2'], true) || $order->status !== 'completed' || ! $order->code || $order->refunded_at) {
            return $this->fail(['code' => 'NO_RESEND', 'status' => 422]);
        }

        // The same lock as buying: a double tap can never ask or pay twice.
        $lock = Cache::lock('numbers:buy:' . $userId, self::PURCHASE_LOCK_SECONDS);
        if (! $lock->get()) {
            return $this->fail(['code' => 'PURCHASE_IN_PROGRESS', 'status' => 429]);
        }

        try {
            return $this->doResend($order, $userId, $request);
        } finally {
            $lock->release();
        }
    }

    private function doResend(object $order, int $userId, Request $request): JsonResponse
    {
        $open = DB::table('verifications')->where('user_id', $userId)->where('gateway', $order->gateway)
            ->where('phone_number', $order->phone_number)->where('status', 'waiting')->exists();
        if ($open) {
            return $this->fail(['code' => 'ALREADY_ASKED', 'status' => 422]);
        }

        $ceiling = (int) $this->setting('numbers.max_active_per_user', 10);
        if ($ceiling > 0 && $this->activeCount($userId) >= $ceiling) {
            return $this->fail(['code' => 'TOO_MANY', 'status' => 422]);
        }

        $can = $order->gateway === 'usa3' ? $this->server3Resend($order) : \App\Support\NumberWorld2::canResend((string) $order->activation_id);
        if (! $can['ok']) {
            return $this->fail($can);
        }

        $cost  = $can['data']['cost'];
        $price = $cost > 0 ? $this->sell($cost, $order->service, $order->country, $order->gateway) : 0.0;

        if (! is_numeric($request->input('expect'))) {
            return $this->ok(['ask' => true, 'free' => $price <= 0, 'price' => $this->moneyRaw($price)]);
        }
        if ($price > (float) $request->input('expect') + 0.01) {
            return $this->fail(['code' => 'PRICE_CHANGED', 'status' => 422, 'price' => $this->format($price)]);
        }

        $hold    = 'HOLD' . strtoupper(Str::random(10));
        $balance = $this->balance($request);

        if ($price > 0) {
            try {
                $balance = $this->debit($userId, $price, $hold, $order->service);
            } catch (InsufficientFunds $e) {
                return response()->json([
                    'success' => false, 'code' => 'INSUFFICIENT_FUNDS',
                    'message' => __('This costs :price and your balance is :have.', ['price' => $this->format($price), 'have' => $this->format($e->balance)]),
                ], 422);
            }
        }

        $response = $order->gateway === 'usa3'
            ? \App\Support\NumberServer3::resend((string) $order->activation_id)
            : \App\Support\NumberWorld2::resend((string) $order->activation_id);

        if (! $response['ok']) {
            if ($price > 0) {
                $this->reverseHold($userId, $price, $hold);
            }

            return $this->fail($response);
        }

        $real = $response['data']['cost'] ?? $cost;
        if ($real > $cost + 0.0001) {
            Log::warning('A new code cost more than the supplier said', ['ref' => $order->reference, 'said' => $cost, 'charged' => $real]);
        }

        $ref = $this->record($userId, $order->gateway, [
            'activation_id' => $response['data']['activation_id'], 'phone_number' => $order->phone_number, 'country' => $order->country,
        ], $real, $price, ['name' => $order->service, 'code' => $order->service_code], $hold);

        if ($price > 0) {
            \App\Support\Referral::recordSpend($userId, $price);
        }

        return $this->ok($this->presentOrder(DB::table('verifications')->where('reference', $ref)->first()) + ['balance' => $this->moneyRaw($balance)], 201);
    }

    /** Server 3 has no price check for another code, so it is sold at the service's price of today. */
    private function server3Resend(object $order): array
    {
        $service = \App\Support\NumberServer3::ready()
            ? collect($this->catalogueOf('usa3')['data'] ?? [])->first(fn ($s) => (string) $s['code'] === (string) $order->service_code)
            : null;

        return $service
            ? ['ok' => true, 'status' => 200, 'data' => ['cost' => (float) $service['price']], 'message' => null, 'code' => null]
            : $this->err('NO_RESEND', 422);
    }

    /** If the supplier kept the same order for a new code, the code we already have is not the new one. */
    private function oldCode(object $order, ?string $code): bool
    {
        return $code && DB::table('verifications')->where('gateway', $order->gateway)->where('activation_id', $order->activation_id)
            ->where('id', '<', $order->id)->where('code', $code)->exists();
    }

    /** Mirrors the upstream status onto our row. Never touches refunded_at. */
    private function syncStatus(object $order, string $status, ?string $code): void
    {
        $next = match ($status) {
            'Completed' => 'completed',
            'Cancelled' => 'cancelled',
            default     => 'waiting',
        };

        if ($next === $order->status && ! ($code && ! $order->code)) {
            return;
        }

        // A refund that finished while we were asking must stay as it is.
        DB::table('verifications')->where('id', $order->id)->whereNull('refunded_at')->update(array_filter([
            'status'           => $next,
            'code'             => $code ?: $order->code,
            'code_received_at' => $code && ! $order->code ? now() : null,
            'updated_at'       => now(),
        ], fn ($v) => $v !== null));
    }

    /**
     * Cancels an order and refunds it — exactly once.
     *
     * Four independent guards:
     *   1. per-order lock    — a double-click's second request gets 429
     *   2. per-customer lock — a script can't fire cancels on many orders
     *                          in parallel to race anything
     *   3. atomic claim      — UPDATE … WHERE refunded_at IS NULL; only one
     *                          request can ever win it
     *   4. unique reference  — the refund row is 'RFND' + order ref, so a
     *                          second refund for the same order cannot be
     *                          written even if 1–3 were somehow bypassed
     */
    public function cancel(string $ref, Request $request): JsonResponse
    {
        $order = $this->resolveRef($request, $ref);

        // Cheap exits before taking any lock.
        if ($order->refunded_at) {
            return $this->alreadyRefunded($order);
        }
        if ($order->code) {
            return $this->codeReceived($ref, $order->code);
        }

        $orderLock = Cache::lock('numbers:cancel:order:' . $order->id, self::CANCEL_LOCK_SECONDS);
        if (! $orderLock->get()) {
            return $this->fail(['code' => 'IN_PROGRESS', 'status' => 429]);
        }

        $userLock = Cache::lock('numbers:cancel:user:' . $order->user_id, self::CANCEL_LOCK_SECONDS);
        if (! $userLock->get()) {
            $orderLock->release();
            return $this->fail(['code' => 'IN_PROGRESS', 'status' => 429]);
        }

        try {
            return $this->doCancel($ref, $order->id);
        } finally {
            $userLock->release();
            $orderLock->release();
        }
    }

    private function doCancel(string $ref, int $orderId): JsonResponse
    {
        // Re-read under the locks: another request may have finished in between.
        $order = DB::table('verifications')->where('id', $orderId)->first();

        if ($order->refunded_at) {
            return $this->alreadyRefunded($order);
        }
        if ($order->code) {
            return $this->codeReceived($ref, $order->code);
        }

        $response = $this->call($order->gateway, 'post', '/cancel/' . rawurlencode($order->activation_id));

        // Code landed in the race window — customer keeps it, charge stands.
        if (($response['code'] ?? null) === 'CODE_RECEIVED') {
            $code = $response['data']['code'] ?? null;
            if (in_array($order->gateway, ['usa3', 'global2'], true) && $this->oldCode($order, $code)) {
                return $this->fail(['code' => 'NOT_YET', 'status' => 422]);
            }
            $this->syncStatus($order, 'Completed', $code);

            return $this->codeReceived($ref, $code);
        }

        // Upstream already voided it and we never got a code: refund locally.
        $goneUpstream = in_array($response['code'] ?? null, [
            'ALREADY_CANCELLED', 'ORDER_CANCELLED', 'ORDER_NOT_FOUND',
            'NOT_FOUND', 'ORDER_EXPIRED', 'EXPIRED',
        ], true);

        if (! $response['ok'] && ! $goneUpstream) {
            // Server 2 may hold a new number for up to 5 minutes. Say how long is left.
            if ($order->gateway === 'usa2' && ($response['code'] ?? null) === 'TOO_EARLY') {
                $response['message'] = max(15, 300 - (time() - strtotime($order->purchased_at ?? $order->created_at))) . ' seconds';
            }

            return $this->fail($response);
        }

        $refund       = (float) $order->price;
        $balanceAfter = $this->refundOrder($order, $refund);

        if ($balanceAfter === null) {
            Log::warning('Blocked a duplicate refund', ['ref' => $order->reference]);

            $fresh = DB::table('verifications')->where('id', $order->id)->first();

            return $fresh->code && ! $fresh->refunded_at
                ? $this->codeReceived($ref, $fresh->code)
                : $this->alreadyRefunded($fresh);
        }

        if ($goneUpstream) {
            Log::info('Refunding upstream-voided order', [
                'ref' => $order->reference, 'code' => $response['code'] ?? null,
            ]);
        }

        return $this->ok([
            'ref'     => $ref,
            'status'  => 'Cancelled',
            'outcome' => 'refunded',
            'refund'  => ['amount' => $refund, 'formatted' => $this->format($refund)],
            'balance' => $this->moneyRaw($balanceAfter),
        ]);
    }

    private function alreadyRefunded(object $order): JsonResponse
    {
        return $this->ok([
            'ref'     => $order->reference,
            'status'  => 'Cancelled',
            'outcome' => 'refunded',
            'refund'  => [
                'amount'    => (float) $order->refund_amount,
                'formatted' => $this->format((float) $order->refund_amount),
            ],
        ]);
    }

    private function codeReceived(string $ref, ?string $code): JsonResponse
    {
        return $this->ok([
            'ref'     => $ref,
            'status'  => 'Completed',
            'code'    => $code,
            'outcome' => 'code_received',
        ]);
    }

    // ═══════════════════════ The wallet ══════════════════════
    //
    // Every balance change goes through walletMove(). Nothing else in this
    // file writes users.wallet_balance or inserts a wallet_transactions row.

    /** @throws InsufficientFunds */
    private function debit(int $userId, float $amount, string $hold, ?string $note): float
    {
        $floor = (float) $this->setting('numbers.min_wallet_balance', 0);

        return DB::transaction(fn () => $this->walletMove(
            $userId, -$amount, 'purchase', $hold, null, $note, $floor
        ));
    }

    /** Gives back a failed purchase's hold. Safe to call twice — the second is a no-op. */
    private function reverseHold(int $userId, float $amount, string $hold): ?float
    {
        $reference = 'RVSL' . substr($hold, 4);   // HOLDXXXXXXXXXX → RVSLXXXXXXXXXX

        try {
            return DB::transaction(fn () => $this->walletMove(
                $userId, $amount, 'reversal', $reference, null,
                'Purchase failed — hold ' . $hold . ' released'
            ));
        } catch (QueryException $e) {
            if ($this->isDuplicateKey($e)) {
                Log::warning('Blocked a duplicate reversal', ['hold' => $hold]);
                return null;
            }
            throw $e;
        }
    }

    /**
     * Claims the order's refund and credits it in ONE transaction.
     * Returns the new balance, or null if this order was already refunded.
     */
    private function refundOrder(object $order, float $refund): ?float
    {
        try {
            return DB::transaction(function () use ($order, $refund) {
                $claimed = DB::table('verifications')
                    ->where('id', $order->id)
                    ->whereNull('refunded_at')
                    ->whereNull('code')
                    ->update([
                        'status'        => 'cancelled',
                        'refund_amount' => $refund,
                        'refunded_at'   => now(),
                        'updated_at'    => now(),
                    ]);

                if ($claimed !== 1) {
                    return null;
                }

                // A free new code has nothing to give back.
                if ($refund <= 0) {
                    return (float) DB::table('users')->where('id', $order->user_id)->value('wallet_balance');
                }

                return $this->walletMove(
                    $order->user_id, $refund, 'refund',
                    'RFND' . $order->reference,          // one possible refund row per order
                    $order->id,
                    'Refund for ' . $order->reference
                );
            });
        } catch (QueryException $e) {
            if ($this->isDuplicateKey($e)) {
                return null;   // a refund row for this order already exists
            }
            throw $e;
        }
    }

    /**
     * The single place a balance changes. MUST be called inside a transaction.
     * Locks the user row, applies the change, and writes one ledger row whose
     * balance_after is the true balance.
     *
     * @throws InsufficientFunds when a debit would go below $floor
     */
    private function walletMove(
        int $userId,
        float $signedAmount,
        string $type,
        string $reference,
        ?int $verificationId,
        ?string $note,
        ?float $floor = null
    ): float {
        $balance = (float) DB::table('users')
            ->where('id', $userId)
            ->lockForUpdate()
            ->value('wallet_balance');

        $after = round($balance + $signedAmount, 2);

        if ($signedAmount < 0 && $floor !== null && $after < $floor) {
            throw new InsufficientFunds($balance);
        }

        // Ledger row first: a duplicate reference throws here, before the
        // balance is touched, and the whole transaction rolls back.
        DB::table('wallet_transactions')->insert([
            'user_id'         => $userId,
            'verification_id' => $verificationId,
            'reference'       => $reference,
            'type'            => $type,
            'status'          => 'settled',
            'amount'          => $signedAmount,
            'balance_after'   => $after,
            'currency'        => (string) $this->setting('numbers.currency.code', 'NGN'),
            'note'            => $note,
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);

        DB::table('users')->where('id', $userId)->update(['wallet_balance' => $after]);

        return $after;
    }

    private function isDuplicateKey(QueryException $e): bool
    {
        return (int) ($e->errorInfo[1] ?? 0) === 1062;   // MySQL/MariaDB duplicate entry
    }

    private function balance(Request $request): float
    {
        return (float) DB::table('users')
            ->where('id', $request->user()->id)
            ->value('wallet_balance');
    }

    private function moneyRaw(float $amount): array
    {
        return ['amount' => $amount, 'formatted' => $this->format($amount)];
    }

    // ═════════════════════ Upstream plumbing ═════════════════

    private function client(string $gateway): PendingRequest
    {
        $base = $gateway === 'usa'
            ? \App\Support\Gateway::numbersUsaBase()
            : \App\Support\Gateway::numbersGlobalBase();

        return Http::baseUrl(rtrim($base, '/'))
            ->withToken(\App\Support\Gateway::numbersKey())
            ->acceptJson()
            ->timeout(config('services.numbers.timeout'));
    }

    /**
     * Single entry point for every upstream call. Never auto-retried.
     *
     * @return array{ok: bool, status: int, data: mixed, message: ?string, code: ?string}
     */
    private function call(string $gateway, string $method, string $path, array $payload = []): array
    {
        if ($gateway === 'global2') {
            $end = rawurldecode((string) preg_replace('~^/[a-z]+/?~', '', $path));

            return match (strtok($path, '/')) {
                'countries' => \App\Support\NumberWorld2::countries(),
                'services'  => \App\Support\NumberWorld2::services((int) $end),
                'prices'    => \App\Support\NumberWorld2::prices((int) $payload['country'], (string) $payload['service']),
                'purchase'  => \App\Support\NumberWorld2::rent($payload),
                'check'     => \App\Support\NumberWorld2::check($end),
                'cancel'    => \App\Support\NumberWorld2::cancel($end),
                default     => $this->err('PROVIDER_ERROR', 503),
            };
        }

        if ($gateway === 'usa3') {
            $id = rawurldecode((string) preg_replace('~^/(check|cancel)/~', '', $path));

            return match (true) {
                $path === '/purchase'              => \App\Support\NumberServer3::rent((string) $payload['app'], (float) $payload['max']),
                str_starts_with($path, '/check/')  => \App\Support\NumberServer3::check($id),
                str_starts_with($path, '/cancel/') => \App\Support\NumberServer3::cancel($id),
                default                            => \App\Support\NumberServer3::services(),
            };
        }

        if ($gateway === 'usa2') {
            $id = rawurldecode((string) preg_replace('~^/(check|cancel)/~', '', $path));

            return match (true) {
                $path === '/purchase'                => \App\Support\NumberServer2::rent((string) $payload['app']),
                str_starts_with($path, '/check/')    => \App\Support\NumberServer2::check($id),
                str_starts_with($path, '/cancel/')   => \App\Support\NumberServer2::cancel($id),
                default                              => \App\Support\NumberServer2::services(),
            };
        }

        try {
            $response = $method === 'get'
                ? $this->client($gateway)->get($path, $payload)
                : $this->client($gateway)->post($path, $payload);
        } catch (ConnectionException) {
            Log::warning('Number gateway unreachable', ['gateway' => $gateway, 'path' => $path]);

            return $this->err('TRANSPORT_ERROR', 0);
        }

        $body = $response->json();

        if (! is_array($body)) {
            Log::warning('Number gateway bad payload', [
                'gateway' => $gateway, 'path' => $path, 'status' => $response->status(),
            ]);

            return $this->err('TRANSPORT_ERROR', 0);
        }

        $result = [
            'ok'      => (bool) ($body['success'] ?? false),
            'status'  => $response->status(),
            'data'    => $body['data'] ?? null,
            'message' => $body['message'] ?? $body['error'] ?? null,
            'code'    => $body['code'] ?? null,
        ];

        if (! $result['ok']) {
            Log::info('Number gateway error', [
                'gateway' => $gateway, 'path' => $path,
                'status'  => $result['status'], 'code' => $result['code'],
            ]);
        }

        return $result;
    }

    private function err(string $code, int $status): array
    {
        return ['ok' => false, 'status' => $status, 'data' => null, 'message' => null, 'code' => $code];
    }

    // ══════════════════════ Admin catalog ════════════════════

    /** $mode: usa for server 1, usa2 for server 2, usa3 for server 3. */
    public function catalogServiceNames(string $mode = 'usa'): array
    {
        if (($mode === 'usa2' && ! \App\Support\NumberServer2::ready()) || ($mode === 'usa3' && ! \App\Support\NumberServer3::ready())) {
            return [];
        }

        $usa = $this->catalogueOf($mode);
        if (! ($usa['ok'] ?? false)) {
            return [];
        }

        return collect($usa['data'] ?? [])
            ->map(fn ($s) => [
                'code'  => (string) ($s['code'] ?? ''),
                'name'  => (string) ($s['name'] ?? ''),
                'price' => (float) ($s['price'] ?? 0),
            ])
            ->filter(fn ($s) => $s['code'] !== '')
            ->sortBy(fn ($s) => [mb_strtolower($s['name']), $s['price']])
            ->values()
            ->all();
    }

    public function catalogCountryNames(): array
    {
        $c = $this->countries();
        if (! ($c['ok'] ?? false)) {
            return [];
        }

        // Hiding a country hides it on both worldwide servers.
        $two = \App\Support\NumberWorld2::ready() ? ($this->countries(mode: 'global2')['data']['countries'] ?? []) : [];

        return collect($c['data']['countries'] ?? [])->concat($two)
            ->pluck('name')->filter()->unique()->sort()->values()->all();
    }

    public function catalogCountries(): array
    {
        $c = $this->countries();
        if (! ($c['ok'] ?? false)) {
            return [];
        }

        return collect($c['data']['countries'] ?? [])
            ->map(fn ($x) => ['id' => $x['id'] ?? null, 'name' => $x['name'] ?? ''])
            ->filter(fn ($x) => $x['id'] !== null && $x['name'] !== '')
            ->sortBy('name')->values()->all();
    }

    public function catalogCountryServices(int $country): array
    {
        $r = $this->call('global', 'get', '/services/' . $country);
        if (! ($r['ok'] ?? false)) {
            return [];
        }

        return collect($r['data']['services'] ?? [])
            ->map(fn ($s) => ['code' => (string) ($s['code'] ?? ''), 'name' => (string) ($s['name'] ?? '')])
            ->filter(fn ($s) => $s['code'] !== '')
            ->sortBy('name')->values()->all();
    }

    public function catalogTiers(int $country, string $service): array
    {
        $r = $this->call('global', 'post', '/prices', ['country' => $country, 'service' => $service]);
        if (! ($r['ok'] ?? false)) {
            return [];
        }

        return collect($r['data']['tiers'] ?? [])
            ->map(fn ($t, $i) => [
                'index'     => $i,
                'cost'      => (float) ($t['price'] ?? 0),
                'price'     => $this->money((float) ($t['price'] ?? 0), $service, (string) $country, 'global')['formatted'],
                'available' => (int) ($t['available'] ?? 0),
                'route'     => $t['route'] ?? null,
            ])
            ->values()->all();
    }

    // ═════════════════════════ Caches ════════════════════════

    /** One USA server's services. Servers 2 and 3 are kept for one minute only, because their stock and prices move. */
    private function catalogueOf(string $mode): array
    {
        if ($mode === 'usa') {
            return $this->usaCatalogue();
        }

        $key = "numbers:$mode:catalogue";

        if (($cached = Cache::get($key)) !== null) {
            return ['ok' => true, 'status' => 200, 'data' => $cached, 'message' => null, 'code' => null];
        }

        $response = $this->call($mode, 'get', '/services');

        if ($response['ok']) {
            Cache::put($key, $response['data'], 60);
            Cache::put($key . ':last', $response['data'], 600);

            return $response;
        }

        // The last list is fine for a few minutes when the supplier is slow.
        return ($stale = Cache::get($key . ':last')) !== null
            ? ['ok' => true, 'status' => 200, 'data' => $stale, 'message' => null, 'code' => 'STALE']
            : $response;
    }

    private function usaCatalogue(bool $fresh = false): array
    {
        $key  = 'numbers:usa:catalogue';
        $safe = $key . ':last';

        if ($fresh) {
            Cache::forget($key);
        }

        if (($cached = Cache::get($key)) !== null) {
            return ['ok' => true, 'status' => 200, 'data' => $cached, 'message' => null, 'code' => null];
        }

        $response = $this->call('usa', 'get', '/apps/USA');

        if ($response['ok']) {
            Cache::put($key, $response['data'], config('services.numbers.cache.services'));
            Cache::put($safe, $response['data'], now()->addDay());

            return $response;
        }

        if (($stale = Cache::get($safe)) !== null) {
            Log::info('Serving stale USA catalogue', ['code' => $response['code']]);

            return ['ok' => true, 'status' => 200, 'data' => $stale, 'message' => null, 'code' => 'STALE'];
        }

        return $response;
    }

    /** The name of a server 2 country that is on sale, or null. */
    private function world2Country(int $id): ?string
    {
        $c = collect($this->countries(mode: 'global2')['data']['countries'] ?? [])->first(fn ($c) => (int) $c['id'] === $id);

        return $c && ! \App\Support\NumberOverrides::countryBlocked($c['name']) ? $c['name'] : null;
    }

    private function countries(bool $fresh = false, string $mode = 'global'): array
    {
        $key  = "numbers:$mode:countries";
        $safe = $key . ':last';

        if ($fresh) {
            Cache::forget($key);
        }

        if (($cached = Cache::get($key)) !== null) {
            return ['ok' => true, 'status' => 200, 'data' => $cached, 'message' => null, 'code' => null];
        }

        $response = $this->call($mode, 'get', '/countries');

        if ($response['ok']) {
            Cache::put($key, $response['data'], config('services.numbers.cache.countries'));
            Cache::put($safe, $response['data'], now()->addWeek());

            return $response;
        }

        if (($stale = Cache::get($safe)) !== null) {
            return ['ok' => true, 'status' => 200, 'data' => $stale, 'message' => null, 'code' => 'STALE'];
        }

        return $response;
    }

    // ══════════════════════ Retail pricing ═══════════════════

    private ?array $settingsCache = null;

    private function setting(string $key, mixed $default = null): mixed
    {
        if ($this->settingsCache === null) {
            $this->settingsCache = Cache::remember('settings', 300, function () {
                try {
                    return DB::table('settings')
                        ->get(['key', 'value', 'type'])
                        ->mapWithKeys(fn ($row) => [$row->key => match ($row->type) {
                            'int'   => (int) $row->value,
                            'float' => (float) $row->value,
                            'bool'  => filter_var($row->value, FILTER_VALIDATE_BOOL),
                            default => $row->value,
                        }])
                        ->all();
                } catch (\Throwable) {
                    return [];
                }
            });
        }

        return $this->settingsCache[$key] ?? $default ?? config('services.' . $key);
    }

    /** A server's own profit setting. Until it has one, the general numbers profit is used. */
    private function profit(string $server, string $part): mixed
    {
        $own = $this->setting("numbers.$server.markup_$part");

        return $own === null || $own === '' ? $this->setting('numbers.markup.' . $part) : $own;
    }

    /** Upstream cost (USD) → retail price in the display currency. $server: usa, usa2, usa3, global or global2. */
    private function sell(float $cost, ?string $service = null, ?string $country = null, string $server = 'usa'): float
    {
        $local = $cost * (float) $this->setting('numbers.currency.usd_rate');
        $value = (float) $this->profit($server, 'value');

        $price = $this->profit($server, 'mode') === 'flat'
            ? $local + $value
            : $local * (1 + $value / 100);

        $price = \App\Support\NumberOverrides::adjustPrice($price, $service, $country);

        return round($price, (int) $this->setting('numbers.currency.decimals'));
    }

    private function money(float $cost, ?string $service = null, ?string $country = null, string $server = 'usa'): array
    {
        $price = $this->sell($cost, $service, $country, $server);

        return ['amount' => $price, 'formatted' => $this->format($price)];
    }

    private function format(float $amount): string
    {
        return $this->setting('numbers.currency.symbol')
            . number_format($amount, (int) $this->setting('numbers.currency.decimals'));
    }

    // ════════════════════════ Presenters ═════════════════════

    /** Hidden in the admin. Server 2 and 3 codes get their own word in front, so the servers never mix. */
    private function hidden(array $service, string $mode): bool
    {
        $code = $service['code'] ?? null;

        return \App\Support\NumberOverrides::serviceBlocked($service['name'] ?? null, $mode === 'usa' ? $code : $mode . ':' . $code);
    }

    private function presentCatalogue(mixed $catalogue, string $mode = 'usa')
    {
        return collect($catalogue ?? [])
            ->reject(fn ($s) => $this->hidden($s, $mode) || ($mode !== 'usa' && ($s['available'] ?? 0) < 1))
            ->map(fn ($s) => [
                'code'  => (string) $s['code'],
                'name'  => $s['name'],
                'price' => $this->money((float) $s['price'], $s['name'] ?? null, null, $mode),
            ] + ($mode !== 'usa' ? ['available' => $s['available']] : []))
            ->sortBy(fn ($s) => [mb_strtolower($s['name']), $s['price']['amount']])
            ->values();
    }

    /** Country name (as the gateway spells it) → ISO 3166-1 alpha-2, for flags. */
    private const ISO = [
        'Afghanistan' => 'af', 'Albania' => 'al', 'Algeria' => 'dz', 'Angola' => 'ao',
        'Anguilla' => 'ai', 'Antigua and Barbuda' => 'ag', 'Argentina' => 'ar',
        'Armenia' => 'am', 'Aruba' => 'aw', 'Australia' => 'au', 'Austria' => 'at',
        'Azerbaijan' => 'az', 'Bahamas' => 'bs', 'Bahrain' => 'bh', 'Bangladesh' => 'bd',
        'Barbados' => 'bb', 'Belarus' => 'by', 'Belgium' => 'be', 'Belize' => 'bz',
        'Benin' => 'bj', 'Bermuda' => 'bm', 'Bhutan' => 'bt', 'Bolivia' => 'bo',
        'Bosnia' => 'ba', 'Botswana' => 'bw', 'Brazil' => 'br', 'Brunei' => 'bn',
        'Bulgaria' => 'bg', 'Burkina Faso' => 'bf', 'Burundi' => 'bi', 'Cambodia' => 'kh',
        'Cameroon' => 'cm', 'Canada' => 'ca', 'Cape Verde' => 'cv', 'Cayman Islands' => 'ky',
        'Central African Republic' => 'cf', 'Chad' => 'td', 'Chile' => 'cl', 'China' => 'cn',
        'Colombia' => 'co', 'Comoros' => 'km', 'Congo' => 'cg', 'Costa Rica' => 'cr',
        'Croatia' => 'hr', 'Cuba' => 'cu', 'Cyprus' => 'cy', 'Czech' => 'cz',
        'DR Congo' => 'cd', 'Denmark' => 'dk', 'Djibouti' => 'dj', 'Dominica' => 'dm',
        'Dominican Republic' => 'do', 'Ecuador' => 'ec', 'Egypt' => 'eg',
        'Equatorial Guinea' => 'gq', 'Eritrea' => 'er', 'Estonia' => 'ee',
        'Ethiopia' => 'et', 'Fiji' => 'fj', 'Finland' => 'fi', 'France' => 'fr',
        'French Guiana' => 'gf', 'Gabon' => 'ga', 'Gambia' => 'gm', 'Georgia' => 'ge',
        'Germany' => 'de', 'Ghana' => 'gh', 'Gibraltar' => 'gi', 'Greece' => 'gr',
        'Greenland' => 'gl', 'Grenada' => 'gd', 'Guadeloupe' => 'gp', 'Guatemala' => 'gt',
        'Guinea' => 'gn', 'Guinea-Bissau' => 'gw', 'Guyana' => 'gy', 'Haiti' => 'ht',
        'Honduras' => 'hn', 'Hong Kong' => 'hk', 'Hungary' => 'hu', 'Iceland' => 'is',
        'India' => 'in', 'Indonesia' => 'id', 'Iran' => 'ir', 'Iraq' => 'iq',
        'Ireland' => 'ie', 'Israel' => 'il', 'Italy' => 'it', 'Ivory Coast' => 'ci',
        'Jamaica' => 'jm', 'Japan' => 'jp', 'Jordan' => 'jo', 'Kazakhstan' => 'kz',
        'Kenya' => 'ke', 'Korea' => 'kr', 'Kosovo' => 'xk', 'Kuwait' => 'kw',
        'Kyrgyzstan' => 'kg', 'Laos' => 'la', 'Latvia' => 'lv', 'Lebanon' => 'lb',
        'Lesotho' => 'ls', 'Liberia' => 'lr', 'Libya' => 'ly', 'Liechtenstein' => 'li',
        'Lithuania' => 'lt', 'Luxembourg' => 'lu', 'Macao' => 'mo', 'Madagascar' => 'mg',
        'Malawi' => 'mw', 'Malaysia' => 'my', 'Maldives' => 'mv', 'Mali' => 'ml',
        'Malta' => 'mt', 'Martinique' => 'mq', 'Mauritania' => 'mr', 'Mauritius' => 'mu',
        'Mexico' => 'mx', 'Moldova' => 'md', 'Monaco' => 'mc', 'Mongolia' => 'mn',
        'Montenegro' => 'me', 'Montserrat' => 'ms', 'Morocco' => 'ma', 'Mozambique' => 'mz',
        'Myanmar' => 'mm', 'Namibia' => 'na', 'Nepal' => 'np', 'Netherlands' => 'nl',
        'New Caledonia' => 'nc', 'New Zealand' => 'nz', 'Nicaragua' => 'ni',
        'Niger' => 'ne', 'Nigeria' => 'ng', 'Niue' => 'nu', 'North Macedonia' => 'mk',
        'Norway' => 'no', 'Oman' => 'om', 'Pakistan' => 'pk', 'Palestine' => 'ps',
        'Panama' => 'pa', 'Papua' => 'pg', 'Paraguay' => 'py', 'Peru' => 'pe',
        'Philippines' => 'ph', 'Poland' => 'pl', 'Portugal' => 'pt', 'Puerto Rico' => 'pr',
        'Qatar' => 'qa', 'Reunion' => 're', 'Romania' => 'ro', 'Russian Federation' => 'ru',
        'Rwanda' => 'rw', 'Saint Kitts and Nevis' => 'kn', 'Saint Lucia' => 'lc',
        'Saint Vincent and the Grenadines' => 'vc', 'Salvador' => 'sv', 'Samoa' => 'ws',
        'Sao Tome and Principe' => 'st', 'Saudi Arabia' => 'sa', 'Senegal' => 'sn',
        'Serbia' => 'rs', 'Seychelles' => 'sc', 'Sierra Leone' => 'sl', 'Singapore' => 'sg',
        'Sint Maarten' => 'sx', 'Slovakia' => 'sk', 'Slovenia' => 'si', 'Somalia' => 'so',
        'South Africa' => 'za', 'South Sudan' => 'ss', 'Spain' => 'es', 'Sri Lanka' => 'lk',
        'Sudan' => 'sd', 'Suriname' => 'sr', 'Swaziland' => 'sz', 'Sweden' => 'se',
        'Switzerland' => 'ch', 'Syria' => 'sy', 'Taiwan' => 'tw', 'Tajikistan' => 'tj',
        'Tanzania' => 'tz', 'Thailand' => 'th', 'Timor-Leste' => 'tl', 'Togo' => 'tg',
        'Trinidad and Tobago' => 'tt', 'Tunisia' => 'tn', 'Turkey' => 'tr',
        'Turkmenistan' => 'tm', 'UAE' => 'ae', 'USA' => 'us', 'Uganda' => 'ug',
        'Ukraine' => 'ua', 'United Kingdom' => 'gb', 'United States (virtual)' => 'us',
        'Uruguay' => 'uy', 'Uzbekistan' => 'uz', 'Vanuatu' => 'vu', 'Venezuela' => 've',
        'Vietnam' => 'vn', 'Yemen' => 'ye', 'Zambia' => 'zm', 'Zimbabwe' => 'zw',
    ];

    private function presentCountries(mixed $payload)
    {
        return collect($payload['countries'] ?? [])
            ->reject(fn ($c) => \App\Support\NumberOverrides::countryBlocked($c['name'] ?? null))
            ->map(fn ($c) => [
                'id'   => $c['id'],
                'name' => $c['name'],
                'iso'  => $c['iso'] ?? self::ISO[$c['name']] ?? null,
            ])
            ->sortBy('name')
            ->values();
    }

    // ═════════════════════ Tokens and refs ═══════════════════

    private function quoteKey(Request $request, string $token): string
    {
        return sprintf('numbers:quote:%d:%s', $request->user()->id, $token);
    }

    /** The order row, scoped to the signed-in user. 404 for anyone else's. */
    private function resolveRef(Request $request, string $ref): object
    {
        $order = DB::table('verifications')
            ->where('reference', $ref)
            ->where('user_id', $request->user()->id)
            ->first();

        abort_unless($order, 404);

        return $order;
    }

    // ═══════════════════════ Responses ═══════════════════════

    private function ok(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $data], $status);
    }

    private function fail(array $response): JsonResponse
    {
        return response()->json([
            'success'     => false,
            'message'     => $this->message($response),
            'retry_after' => $this->secondsRemaining($response),
            // Tells the page this is a clear answer: nothing was bought and nothing was charged.
            'code'        => ($response['code'] ?? null) === 'PRICE_CHANGED' ? 'PRICE_CHANGED' : 'NOT_DONE',
        ], $this->status($response));
    }

    private function message(array $response): string
    {
        return match ($response['code'] ?? null) {
            'OUT_OF_STOCK'              => __('That service just sold out. Pick another or try again in a moment.'),
            'PROVIDER_DISABLED'         => __('That service is switched off right now.'),
            'POOL_DISABLED'             => __('This service is currently unavailable. Please choose another server.'),
            'INVALID_SERVICE'           => __('That service is no longer available — refresh the list.'),
            'PRICE_CHANGED'             => __('The price is now :price. Check it and buy again.', ['price' => $response['price'] ?? '']),
            'QUOTE_EXPIRED',
            'INVALID_PRICE',
            'PRICE_VERIFICATION_FAILED' => __('That price has expired. Check prices again.'),
            'INVALID_COUNTRY'           => __('That country is not supported.'),
            'NOT_FOUND', 'INVALID_ID'   => __('That order could not be found.'),
            'TOO_EARLY'                 => __('You can cancel in :seconds seconds.', [
                                               'seconds' => $this->secondsRemaining($response)
                                                   ?? config('services.numbers.cancel_lock'),
                                           ]),
            'NO_RESEND'                 => __('This number cannot get another code now. Please buy a new one.'),
            'ALREADY_ASKED'             => __('This number is already waiting for a new code.'),
            'TOO_MANY'                  => __('You have too many numbers waiting. Use or cancel one first.'),
            'BUSY'                      => __('This server is busy right now. Try again in a few minutes, or choose another server.'),
            'NOT_YET'                   => __('This number cannot be cancelled yet. Please try again in a minute.'),
            'CONCURRENT_ERROR'          => __('Two orders collided — nothing was charged. Try again.'),
            'IN_PROGRESS'               => __('A cancellation is already running. Please wait.'),
            'PURCHASE_IN_PROGRESS'      => __('A purchase is already being processed. Please wait a moment.'),
            'RATE_LIMITED'              => __('Too many requests. Wait a few seconds.'),
            default                     => __('This service is temporarily unavailable. Please try again shortly.'),
        };
    }

    private function status(array $response): int
    {
        return match ($response['code'] ?? null) {
            'UNAUTHENTICATED', 'ACCOUNT_SUSPENDED', 'ACCOUNT_LOCKED',
            'INSUFFICIENT_BALANCE', 'TRANSPORT_ERROR',
            'PROVIDER_ERROR', 'SERVER_ERROR'                       => 503,
            'RATE_LIMITED', 'IN_PROGRESS', 'PURCHASE_IN_PROGRESS'  => 429,
            'NOT_FOUND', 'INVALID_ID'                              => 404,
            default                                                => 422,
        };
    }

    private function secondsRemaining(array $response): ?int
    {
        if (($response['code'] ?? null) !== 'TOO_EARLY' || empty($response['message'])) {
            return null;
        }

        return preg_match('/(\d+)\s*second/i', $response['message'], $m) ? (int) $m[1] : null;
    }
}