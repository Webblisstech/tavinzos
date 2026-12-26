<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientFunds;
use App\Support\ProxyApi;
use App\Support\ProxyShop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProxyController extends Controller
{
    private const TYPES = ['cellular' => 'Mobile data', 'wifi' => 'Wi-Fi', 'double_speed' => 'Double speed', 'http' => 'HTTP', 'https' => 'HTTPS', 'socks5' => 'SOCKS5', 'socks' => 'SOCKS5'];

    public function index(Request $request)
    {
        return view('proxies.index', [
            'open'    => ProxyApi::ready(),
            'balance' => (float) $request->user()->wallet_balance,
            'symbol'  => (string) config('services.numbers.currency.symbol', '₦'),
            'orders'  => DB::table('proxy_orders')->where('user_id', $request->user()->id)
                ->orderByDesc('id')->limit(50)->get()->map(fn ($o) => $this->present($o))->all(),
        ]);
    }

    // ── Lists for the selection boxes. Prices are always the customer's price. ──

    public function catalog(): JsonResponse
    {
        return $this->listed(ProxyApi::ready() ? ProxyApi::categories() : null, fn ($c) => [
            'id' => $c['id'], 'name' => $c['name'], 'section' => $c['section'], 'unit' => $c['unit'], 'max' => in_array('item.proxyId', $c['needs'], true) ? 1 : $c['max'],
            'country' => in_array('ipv4.countryId', $c['needs'], true), 'type' => in_array('ipv4.type', $c['needs'], true), 'item' => in_array('item.proxyId', $c['needs'], true),
        ]);
    }

    public function plans(int $category): JsonResponse
    {
        $cat = $this->category($category);

        return $this->listed($cat ? ProxyApi::plans($category) : null, fn ($p) => [
            'id' => $p['id'], 'name' => $this->planName($cat, $p['size']), 'stock' => $p['stock'], 'price' => ProxyShop::each($p['usd']),
            // Kinds with their own price first; otherwise the plain list of the category, at the plan's price.
            'types' => ! in_array('ipv4.type', $cat['needs'], true) || in_array('ipv4.countryId', $cat['needs'], true) ? [] : array_map(
                fn ($v) => ['key' => $v['type'], 'name' => $this->typeName($v['type']), 'stock' => $v['stock'], 'price' => ProxyShop::each($v['usd'])],
                $p['variants'] ?: array_map(fn ($t) => ['type' => $t, 'stock' => $p['stock'], 'usd' => $p['usd']], $cat['types'])),
        ]);
    }

    public function countries(int $category, int $plan): JsonResponse
    {
        return $this->listed($this->category($category) ? ProxyApi::countries($category, $plan) : null, fn ($c) => [
            'id' => $c['id'], 'code' => $c['code'], 'name' => $c['name'], 'price' => ProxyShop::each($c['usd']),
            'types' => array_map(fn ($t) => ['key' => $t['type'], 'name' => $this->typeName($t['type']), 'stock' => $t['stock']], $c['types']),
        ]);
    }

    public function items(Request $request, int $category): JsonResponse
    {
        $data = $request->validate(['country' => ['nullable', 'string', 'regex:/^[A-Z]{2}$/'], 'page' => ['nullable', 'integer', 'between:0,200']]);

        return $this->listed($this->category($category) ? ProxyApi::items($category, $data['country'] ?? null, (int) ($data['page'] ?? 0)) : null,
            fn ($i) => ['id' => $i['id'], 'country' => $i['country'], 'city' => $i['city'], 'isp' => $i['isp'], 'price' => ProxyShop::each($i['usd'])]);
    }

    // ── Buying ──

    public function purchase(Request $request): JsonResponse
    {
        $data = $request->validate([
            'category'   => ['required', 'integer', 'min:1'],
            'plan'       => ['required', 'integer', 'min:1'],
            'country'    => ['nullable', 'integer', 'min:1'],
            'type'       => ['nullable', 'string', 'regex:/^[a-z0-9_-]{2,30}$/i'],
            'item'       => ['nullable', 'integer', 'min:1'],
            'place'      => ['nullable', 'string', 'regex:/^[A-Z]{2}$/'],
            'page'       => ['nullable', 'integer', 'between:0,200'],
            'quantity'   => ['required', 'integer', 'between:1,100'],
            'expected'   => ['required', 'integer', 'min:1'],
            'request_id' => ['required', 'string', 'regex:/^[A-Za-z0-9-]{16,40}$/'],
        ]);

        $userId = (int) $request->user()->id;
        $lock   = Cache::lock('proxies:buy:' . $userId, 120);

        if (! $lock->get()) {
            return $this->fail(__('One order is already going. Please wait a moment.'), 'IN_PROGRESS', 429);
        }

        try {
            // The same tap sent twice (bad network, double click) returns the first order.
            $first = DB::table('proxy_orders')->where('user_id', $userId)->where('request_id', $data['request_id'])->first();
            if ($first) {
                return $this->answer($userId, $first);
            }

            if (! ProxyApi::ready()) {
                return $this->fail(__('Proxies are closed right now. Please try again later.'), 'UNAVAILABLE', 503);
            }

            if (DB::table('proxy_orders')->where('user_id', $userId)->whereIn('status', ProxyShop::OPEN)->count() >= 3) {
                return $this->fail(__('You have orders still being checked. Please wait for them to finish.'), 'BUSY', 409);
            }

            $what = $this->quote($data);
            if (is_string($what)) {
                return $this->fail($what, 'NOT_AVAILABLE', 409);
            }

            $total = $what['each'] * $what['quantity'];

            // Never charge more than the price the customer saw.
            if ($total > (int) $data['expected']) {
                return $this->fail(__('The price has just changed. Please check it and try again.'), 'PRICE_CHANGED', 409);
            }

            // Look at our own balance first, so nobody is charged and then refunded.
            $have = ProxyApi::balance();
            if ($have !== null && $have < $what['cost']) {
                Log::critical('Proxies: an order was turned away. YOUR PROVIDER BALANCE IS TOO LOW, please top it up.', ['have' => $have, 'needed' => $what['cost']]);

                return $this->fail(__('This one is not available right now. You were not charged. Please try again later or choose a smaller one.'), 'LOW_STOCK', 409);
            }

            try {
                $order = ProxyShop::open($userId, $what, $total, $data['request_id']);
            } catch (InsufficientFunds $e) {
                return $this->fail(__('You need :gap more in your wallet.', ['gap' => $this->cash(ceil($total - $e->balance))]), 'INSUFFICIENT_FUNDS');
            }

            return $this->answer($userId, ProxyShop::send($order));
        } finally {
            $lock->release();
        }
    }

    /** One order with its proxies. Only for its owner, and never kept by the browser. */
    public function show(Request $request, string $ref): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $order  = DB::table('proxy_orders')->where('reference', $ref)->where('user_id', $userId)->first();
        abort_unless($order, 404);

        if ($order->status === 'processing' && Cache::add('proxies:look:' . $ref, 1, 4)) {
            $order = ProxyShop::check($order);
        }

        return $this->answer($userId, $order);
    }

    // ─────────────────────────────────────────────────────────

    private function category(int $id): ?array
    {
        return ProxyApi::ready() ? ProxyApi::category($id) : null;
    }

    /**
     * Checks the choice against the provider's live list and works out the price.
     * Nothing about price or stock is taken from the browser.
     *
     * @return array|string an order to place, or why it cannot be placed
     */
    private function quote(array $data): array|string
    {
        $gone = __('This one has just sold out. Please choose another.');
        $cat  = $this->category((int) $data['category']);
        $plan = $cat ? collect(ProxyApi::plans($cat['id'], true) ?? [])->firstWhere('id', (int) $data['plan']) : null;

        if (! $plan) {
            return $gone;
        }

        $quantity = (int) $data['quantity'];
        $body     = ['subId' => $plan['id'], 'amount' => $quantity];
        $usd      = $plan['usd'];
        $stock    = $plan['stock'];
        $country  = null;
        $label    = $cat['name'];
        $needs    = fn (string $what) => in_array($what, $cat['needs'], true);
        $type     = (string) ($data['type'] ?? '');

        if ($quantity > ($needs('item.proxyId') ? 1 : $cat['max'])) {
            return __('That is more than you can buy at once.');
        }

        if ($needs('ipv4.countryId')) {
            $place = collect(ProxyApi::countries($cat['id'], $plan['id'], true) ?? [])->firstWhere('id', (int) ($data['country'] ?? 0));
            $kind  = $place ? collect($place['types'])->firstWhere('type', $type) : null;
            if (! $place || ($needs('ipv4.type') && ! $kind)) {
                return $gone;
            }
            $usd     = $place['usd'] ?? $usd;
            $stock   = $kind['stock'] ?? $stock;
            $country = $place['code'];
            $body['ipv4']['countryId'] = $place['id'];
            $label  .= ', ' . $place['name'];
        } elseif ($needs('ipv4.type')) {
            if ($plan['variants']) {
                $kind = collect($plan['variants'])->firstWhere('type', $type);
                if (! $kind) {
                    return $gone;
                }
                [$usd, $stock] = [$kind['usd'], $kind['stock']];
            } elseif (! in_array($type, $cat['types'], true)) {
                return $gone;
            }
        }

        if ($needs('ipv4.type')) {
            $body['ipv4']['type'] = $type;
            $label .= ', ' . $this->typeName($type);
        }

        if ($needs('item.proxyId')) {
            $item = collect(ProxyApi::items($cat['id'], $data['place'] ?? null, (int) ($data['page'] ?? 0), true) ?? [])->firstWhere('id', (int) ($data['item'] ?? 0));
            if (! $item) {
                return $gone;
            }
            [$usd, $stock, $country] = [$item['usd'], null, $item['country'] ?: null];
            $body['item']['proxyId'] = $item['id'];
            $label .= $item['city'] !== '' ? ', ' . $item['city'] : '';
        }

        $each = ProxyShop::each($usd);
        if ($each === null || ($stock !== null && $stock < $quantity)) {
            return $stock ? __('Only :n left. Please buy fewer.', ['n' => $stock]) : $gone;
        }

        return ['label' => $label, 'plan' => $this->planName($cat, $plan['size']), 'country' => $country, 'quantity' => $quantity, 'body' => $body, 'each' => $each, 'cost' => round($usd * $quantity, 2)];
    }

    private function planName(array $cat, float $size): string
    {
        $n = rtrim(rtrim(number_format($size, 2, '.', ''), '0'), '.');

        return $cat['unit'] === 'gb' ? $n . ' GB' : ($n === '1' ? __('1 day') : __(':n days', ['n' => $n]));
    }

    private function typeName(string $key): string
    {
        return self::TYPES[strtolower($key)] ?? ucfirst(str_replace(['_', '-'], ' ', $key));
    }

    private function listed(?array $rows, callable $shape): JsonResponse
    {
        return $rows === null
            ? $this->fail(ProxyApi::ready() ? __('Could not load this right now. Please try again.') : __('Proxies are closed for a few minutes. Please try again soon.'), 'UNAVAILABLE', 503)
            : response()->json(['success' => true, 'data' => array_map($shape, $rows)]);
    }

    private function answer(int $userId, object $order): JsonResponse
    {
        $balance = (float) DB::table('users')->where('id', $userId)->value('wallet_balance');

        return response()->json(['success' => true, 'data' => [
            'order'   => $this->present($order),
            'proxies' => array_map(fn ($p) => ['line' => $p['key'], 'part' => $p['part']], ProxyShop::secrets($order)),
            'balance' => ['amount' => $balance, 'formatted' => $this->cash($balance, 2)],
        ]], 200, ['Cache-Control' => 'no-store, private']);
    }

    private function present(object $o): array
    {
        $ends = $o->ends_at ? strtotime((string) $o->ends_at) : null;

        return [
            'ref'      => $o->reference,
            'label'    => $o->label,
            'country'  => $o->country ? strtolower($o->country) : null,
            'plan'     => $o->plan,
            'quantity' => (int) $o->quantity,
            'total'    => $this->cash((float) $o->total),
            'status'   => $o->status === 'done' ? ($ends && $ends < time() ? 'ended' : 'active') : ($o->status === 'refunded' ? 'refunded' : 'open'),
            'ends'     => $ends,
            'at'       => \Illuminate\Support\Carbon::parse($o->created_at)->diffForHumans(),
        ];
    }

    private function cash(float $amount, int $decimals = 0): string
    {
        return config('services.numbers.currency.symbol', '₦') . number_format($amount, $decimals);
    }

    private function fail(string $message, string $code, int $http = 422): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message, 'code' => $code], $http);
    }
}