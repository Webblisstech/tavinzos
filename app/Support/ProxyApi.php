<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Talks to the proxy provider. The address and key live in Admin, Settings,
 * Proxies, so nothing here names the provider.
 */
class ProxyApi
{
    /** Refused before anything was charged: safe to give the money back at once. */
    private const REFUSED = [
        'VALIDATION_ERROR', 'CATEGORY_NOT_FOUND', 'CATEGORY_NOT_ALLOWED', 'SUB_NOT_FOUND', 'IPV4_TYPE_REQUIRED',
        'IPV4_COUNTRY_REQUIRED', 'ITEM_REQUIRED', 'WRONG_AMOUNT', 'SUB_ALREADY_SOLD', 'PRODUCT_NOT_FOUND',
        'PRODUCT_UNAVAILABLE', 'PROXY_UNAVAILABLE', 'INSUFFICIENT_BALANCE', 'COUNTRY_NOT_AVAILABLE', 'API_ERROR',
        'UNAUTHORIZED', 'API_DISABLED',
    ];

    /** A key problem: every customer would fail, so the shop closes for a while. */
    private const CLOSED = ['UNAUTHORIZED', 'API_DISABLED'];

    public static function setting(string $key, mixed $default = null): mixed
    {
        return GrowApi::setting('proxies.' . $key, $default);
    }

    public static function base(): string
    {
        return rtrim(trim((string) self::setting('api_base', '')), '/');
    }

    private static function key(): string
    {
        return trim((string) self::setting('api_key', ''));
    }

    public static function ready(): bool
    {
        return (bool) self::setting('enabled', true) && self::key() !== ''
            && str_starts_with(strtolower(self::base()), 'https://') && ! Cache::has('proxies:down');
    }

    // ═════════════════════════ What is for sale ═════════════════════════

    /**
     * Ready-to-use proxies only. Products the customer would have to activate on
     * another company's website are left out.
     */
    public static function categories(): ?array
    {
        return self::remember('proxies:cats', 600, '/v1/categories', [], function (array $c) {
            if (($c['delivery']['type'] ?? '') !== 'proxy_list' || ! is_numeric($c['id'] ?? null)) {
                return null;
            }
            $buy     = (array) ($c['purchase'] ?? []);
            $section = strtolower((string) ($c['section'] ?? ''));

            return [
                'id'      => (int) $c['id'],
                'name'    => self::cleanName((string) ($c['name']['en'] ?? ''), $section),
                'section' => $section,
                'unit'    => strtoupper((string) ($c['format'] ?? '')) === 'GB' ? 'gb' : 'days',
                'needs'   => array_values(array_intersect((array) ($buy['requires'] ?? []), ['ipv4.type', 'ipv4.countryId', 'item.proxyId'])),
                'extra'   => (bool) array_diff((array) ($buy['requires'] ?? []), ['ipv4.type', 'ipv4.countryId', 'item.proxyId']),
                'types'   => array_values(array_filter((array) ($buy['ipv4Types'] ?? []), 'is_string')),
                'max'     => max(1, min(100, (int) ($buy['maxAmount'] ?? 1))),
            ];
        }, fn ($all) => array_values(array_filter($all, fn ($c) => ! $c['extra'])));   // a new kind of order we cannot place yet
    }

    public static function category(int $id): ?array
    {
        foreach (self::categories() ?? [] as $c) {
            if ($c['id'] === $id) {
                return $c;
            }
        }

        return null;
    }

    /** Periods or traffic sizes of one category. $fresh skips the saved copy: used when somebody is paying. */
    public static function plans(int $category, bool $fresh = false): ?array
    {
        return self::remember("proxies:plans:$category", 180, "/v1/categories/$category/subcategories", [], fn (array $s) => is_numeric($s['id'] ?? null) ? [
            'id'       => (int) $s['id'],
            'size'     => (float) ($s['amount'] ?? 0),
            'stock'    => self::stock($s['available'] ?? null, $s['inStock'] ?? null),
            'usd'      => self::usd($s['price'] ?? null),
            'variants' => array_map(fn ($v) => ['type' => (string) ($v['type'] ?? ''), 'stock' => self::stock($v['available'] ?? null), 'usd' => self::usd($v['price'] ?? null)], array_filter((array) ($s['variants'] ?? []), 'is_array')),
        ] : null, null, $fresh);
    }

    public static function countries(int $category, int $plan, bool $fresh = false): ?array
    {
        return self::remember("proxies:places:$category:$plan", 180, "/v1/categories/$category/countries", ['subId' => $plan], fn (array $c) => is_numeric($c['id'] ?? null) ? [
            'id'    => (int) $c['id'],
            'code'  => preg_match('/^[A-Za-z]{2}$/', (string) ($c['code'] ?? '')) ? strtoupper($c['code']) : null,
            'name'  => (string) ($c['name']['en'] ?? $c['code'] ?? ''),
            'types' => array_map(fn ($t) => ['type' => (string) ($t['type'] ?? ''), 'stock' => self::stock($t['available'] ?? null)], array_filter((array) ($c['types'] ?? []), 'is_array')),
            'usd'   => self::usd($c['price'] ?? null),
        ] : null, null, $fresh);
    }

    /** Exact addresses that are sold one by one. 50 on a page. */
    public static function items(int $category, ?string $country, int $page, bool $fresh = false): ?array
    {
        return self::remember("proxies:items:$category:$country:$page", 40, "/v1/categories/$category/items",
            array_filter(['page' => $page, 'pageSize' => 50, 'country' => $country], fn ($v) => $v !== null), fn (array $i) => is_numeric($i['proxyId'] ?? null) ? [
                'id'      => (int) $i['proxyId'],
                'country' => strtoupper((string) ($i['country'] ?? '')),
                'city'    => (string) ($i['city'] ?? ''),
                'isp'     => (string) ($i['isp'] ?? ''),
                'usd'     => self::usd($i['price'] ?? null),
            ] : null, null, $fresh);
    }

    // ═════════════════════════ Buying ═════════════════════════

    /** Your balance at the provider in US dollars. Null when it cannot be read. */
    public static function balance(): ?float
    {
        try {
            $res = self::http(12)->get(self::base() . '/v1/balance');
        } catch (\Throwable) {
            return null;
        }

        return $res->successful() && is_numeric($res->json('partnerBalance')) ? (float) $res->json('partnerBalance') : null;
    }

    /**
     * Sends one purchase. $reference is our own order number and the provider
     * never charges twice for the same one.
     *
     * @return array{state: string, purchase?: array, error?: string}  state: done | refused | unknown
     */
    public static function buy(array $body, string $reference): array
    {
        try {
            $res = self::http(60)->withHeaders(['Idempotency-Key' => $reference])->post(self::base() . '/v1/purchase', $body);
        } catch (\Throwable $e) {
            Log::warning('Proxies: no reply when buying', ['ref' => $reference, 'type' => get_class($e)]);

            return ['state' => 'unknown', 'error' => 'no reply'];
        }

        return self::read($res->successful() ? $res->json() : null, (string) $res->json('error', ''), $res->status(), $reference);
    }

    /** What happened to a purchase whose answer we did not get. state "missing": the provider never received it. */
    public static function outcome(string $reference): array
    {
        try {
            $res = self::http(20)->get(self::base() . '/v1/purchases/status', ['key' => $reference]);
        } catch (\Throwable) {
            return ['state' => 'unknown'];
        }

        if (! $res->successful()) {
            return ['state' => $res->status() === 400 && $res->json('error') === 'PURCHASE_NOT_FOUND' ? 'missing' : 'unknown'];
        }

        return match ($res->json('status')) {
            'completed' => self::read($res->json('purchase'), '', 200, $reference),
            'failed'    => ['state' => 'refused', 'error' => self::code($res->json('error.error', 'failed'))],
            default     => ['state' => 'unknown'],
        };
    }

    private static function read(mixed $purchase, string $error, int $http, string $reference): array
    {
        if (is_array($purchase) && ! empty($purchase['operationId'])) {
            $list = [];
            foreach ((array) ($purchase['products'] ?? []) as $p) {
                if (is_array($p) && is_string($p['key'] ?? null) && $p['key'] !== '') {
                    $list[] = [
                        'key'  => $p['key'],
                        'ends' => is_string($p['endDate'] ?? null) ? $p['endDate'] : null,
                        'part' => is_array($p['proxy'] ?? null) ? array_intersect_key($p['proxy'], array_flip(['protocol', 'host', 'port', 'username', 'password'])) : null,
                    ];
                }
            }
            if ($list) {
                return ['state' => 'done', 'purchase' => ['id' => (string) $purchase['operationId'], 'charge' => (float) ($purchase['charge'] ?? 0), 'list' => $list]];
            }
            Log::critical('Proxies: paid, but no proxies in the answer. CHECK THIS ORDER.', ['ref' => $reference, 'operation' => $purchase['operationId']]);

            return ['state' => 'unknown', 'error' => 'empty answer'];
        }

        if (in_array($error, self::REFUSED, true) && $http < 500) {
            if (in_array($error, self::CLOSED, true)) {
                Cache::put('proxies:down', 1, 300);
                Log::critical('Proxies: closed for 5 minutes. CHECK YOUR API KEY.', ['error' => $error]);
            } elseif ($error === 'WRONG_AMOUNT') {
                Log::critical('Proxies: refused. YOUR PROVIDER BALANCE IS TOO LOW, please top it up.', ['ref' => $reference]);
            } else {
                Log::warning('Proxies: refused', ['ref' => $reference, 'error' => $error]);
            }

            return ['state' => 'refused', 'error' => $error];
        }

        Log::warning('Proxies: unclear answer', ['ref' => $reference, 'http' => $http, 'error' => self::code($error)]);

        return ['state' => 'unknown', 'error' => 'http ' . $http];
    }

    // ═════════════════════════ Helpers ═════════════════════════

    private static function remember(string $name, int $seconds, string $path, array $query, callable $shape, ?callable $after = null, bool $fresh = false): ?array
    {
        if (! $fresh && is_array($saved = Cache::get($name))) {
            return $saved;
        }

        // Reading a list is harmless, so a slip on the network gets one more try.
        for ($try = 1, $res = null; $try <= 2; $try++) {
            try {
                $res = self::http(20)->get(self::base() . $path, $query);
                if ($res->status() < 500) {
                    break;
                }
            } catch (\Throwable $e) {
                Log::warning('Proxies: no reply', ['path' => $path, 'try' => $try, 'type' => get_class($e)]);
            }
        }

        if (! $res) {
            return null;
        }

        if (! $res->successful() || ! is_array($res->json('items'))) {
            $error = self::code($res->json('error', ''));
            Log::warning('Proxies: list refused', ['path' => $path, 'http' => $res->status(), 'error' => $error]);
            if (in_array($error, self::CLOSED, true)) {
                Cache::put('proxies:down', 1, 60);
            }

            return null;
        }

        $list = array_values(array_filter(array_map(fn ($row) => is_array($row) ? $shape($row) : null, $res->json('items'))));
        $list = $after ? $after($list) : $list;
        Cache::put($name, $list, $seconds);

        return $list;
    }

    private static function http(int $timeout)
    {
        return Http::withHeaders(['Authorization' => 'Bearer ' . self::key()])->acceptJson()->asJson()
            ->withOptions(['allow_redirects' => false])->timeout($timeout)->connectTimeout(8);
    }

    private static function usd(mixed $price): ?float
    {
        $final = is_array($price) ? ($price['final'] ?? null) : null;

        return is_numeric($final) && $final > 0 ? (float) $final : null;
    }

    /** null: the provider did not say. */
    private static function stock(mixed $count, mixed $in = null): ?int
    {
        return $in === false ? 0 : (is_numeric($count) ? max(0, (int) $count) : null);
    }

    private static function code(mixed $value): string
    {
        return is_string($value) ? mb_substr($value, 0, 60) : '';
    }

    /** Takes other companies' brand names out of a product name. The words are in Admin, Settings, Proxies. */
    private static function cleanName(string $name, string $section): string
    {
        $words = array_filter(array_map('trim', preg_split('/[,\n]+/', (string) self::setting('hide_words', ''))));
        usort($words, fn ($a, $b) => strlen($b) <=> strlen($a));

        foreach ($words as $word) {
            $name = preg_replace('/(?<![a-z0-9])' . preg_quote($word, '/') . '(?![a-z0-9])/iu', ' ', $name) ?? $name;
        }

        $name = trim((string) preg_replace(['/\(\s*\)|\[\s*\]/', '/\s+/'], ['', ' '], $name), " -|:,.·");

        return mb_strlen($name) >= 3 ? $name : ucfirst(str_replace(['_', '-'], ' ', $section ?: 'private')) . ' ' . __('proxies');
    }
}