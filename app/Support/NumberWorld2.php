<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * All countries 2. Talks to the second worldwide numbers supplier and answers in
 * the same shape the numbers controller already understands (see NumberServer2).
 *
 * It never moves money. Nothing the supplier says is shown to customers, and the
 * key is never written in a log. Service and price codes start with "w2-", so
 * they can never be mixed up with the other servers' codes.
 */
class NumberWorld2
{
    private const MARK = 'w2-';

    /** The most price choices shown for one service. */
    private const MAX_TIERS = 8;

    public static function ready(): bool
    {
        return self::base() !== '' && self::key() !== '' && NumberServer2::tableReady('global2');
    }

    public static function base(): string
    {
        $base = rtrim(self::saved('numbers.global2.api_base'), '/');

        return str_starts_with(strtolower($base), 'https://') ? $base : '';
    }

    public static function key(): string
    {
        return self::saved('numbers.global2.api_key');
    }

    // ═════════════════════════ Catalogue ═════════════════════════

    public static function countries(): array
    {
        $r = self::send('get', '/country/retrieve_all');
        if (! $r['ok']) {
            return $r;
        }

        $list = [];
        foreach (self::rows($r['data'], 'ID') as $c) {
            if (is_numeric($c['ID'] ?? null) && is_string($c['name'] ?? null) && trim($c['name']) !== '') {
                $iso    = strtolower((string) ($c['short_name'] ?? ''));
                $list[] = ['id' => (int) $c['ID'], 'name' => trim($c['name']), 'iso' => preg_match('/^[a-z]{2}$/', $iso) ? $iso : null];
            }
        }

        return $list === [] ? self::err('TRANSPORT_ERROR') : self::good(['countries' => $list]);
    }

    /** What one country has in stock now, cheapest first. */
    public static function services(int $country): array
    {
        $r = self::stock($country);

        return $r['ok'] ? self::good(['services' => collect($r['data'])
            ->map(fn ($s, $id) => ['code' => self::MARK . $id, 'name' => $s['name']])
            ->sortBy(fn ($s) => mb_strtolower($s['name']))->values()->all()]) : $r;
    }

    /** The prices of one service in one country. Each price remembers where it comes from. */
    public static function prices(int $country, string $service): array
    {
        $r = self::stock($country);
        if (! $r['ok']) {
            return $r;
        }

        $s = $r['data'][self::bare($service)] ?? null;

        return $s ? self::good(['name' => $s['name'], 'tiers' => array_map(fn ($t) => [
            'route' => self::MARK . $t[0], 'price' => $t[1], 'available' => $t[2],
        ], $s['tiers'])]) : self::err('OUT_OF_STOCK', 422);
    }

    /** Service id => name and [pool, price, stock] rows. Kept one minute, as long as the supplier's own list. */
    private static function stock(int $country): array
    {
        $key = 'numbers:global2:stock:' . $country;
        if (($saved = Cache::get($key)) !== null) {
            return self::good($saved);
        }

        $r = self::send('post', '/sms/all_stock', ['country' => $country]);
        if (! $r['ok']) {
            // The last list is fine for a few minutes when the supplier is slow.
            return ($last = Cache::get($key . ':last')) !== null ? self::good($last) : $r;
        }

        $list = [];
        foreach (self::rows($r['data'], 'service') as $row) {
            if ((int) ($row['country'] ?? 0) !== $country || ! is_numeric($row['service'] ?? null) || ! is_numeric($row['pool'] ?? null)
                || ! is_numeric($row['price'] ?? null) || (float) $row['price'] <= 0 || (int) ($row['stock'] ?? 0) < 1 || trim((string) ($row['service_name'] ?? '')) === '') {
                continue;
            }
            $id    = (int) $row['service'];
            $price = (float) $row['price'];
            $list[$id]['name'] ??= mb_substr(trim((string) $row['service_name']), 0, 64);

            // Two sources at one price look the same to a customer: keep the one with more numbers.
            $same = (string) round($price * 10000);
            if (! isset($list[$id]['tiers'][$same]) || $list[$id]['tiers'][$same][2] < (int) $row['stock']) {
                $list[$id]['tiers'][$same] = [(int) $row['pool'], $price, (int) $row['stock']];
            }
        }
        foreach ($list as &$s) {
            ksort($s['tiers'], SORT_NUMERIC);
            $s['tiers'] = array_slice(array_values($s['tiers']), 0, self::MAX_TIERS);
        }
        unset($s);

        if ($list === [] && $r['data'] !== [] && $r['data'] !== [[]]) {
            Log::warning('All countries 2 sent a list with nothing we can sell', ['country' => $country]);
        }

        Cache::put($key, $list, 60);
        if ($list !== []) {
            Cache::put($key . ':last', $list, 600);
        }

        return self::good($list);
    }

    // ═════════════════════════ Orders ═════════════════════════

    /** Buys one number, never for more than the price the customer was shown. */
    public static function rent(array $p): array
    {
        $country = (int) ($p['country'] ?? 0);
        $pool    = self::bare((string) ($p['route'] ?? ''));
        $service = self::bare((string) ($p['service'] ?? ''));
        if ($pool === '' || $service === '') {
            return self::err('INVALID_SERVICE', 422);
        }

        $order = [
            'country' => $country, 'service' => $service, 'pool' => $pool, 'max_price' => (float) $p['price'],
            'pricing_option' => 0, 'quantity' => 1, 'activation_type' => 'SMS', 'response' => 'v2',
        ];

        // The supplier buys once for one key, however many times it is asked. So when an
        // answer is lost, asking again brings back the same number instead of a second one.
        $once = (string) Str::uuid();
        $r    = self::send('post', '/purchase/sms', $order, $once, 20);
        for ($try = 0; $try < 2 && in_array($r['code'], ['TRANSPORT_ERROR', 'WAIT'], true); $try++) {
            sleep(2);
            $r = self::send('post', '/purchase/sms', $order, $once, 10);
        }

        $o = is_array($r['data']['orders'][0] ?? null) ? $r['data']['orders'][0] : (is_array($r['data']) ? $r['data'] : []);

        if (! $r['ok'] && empty($o['order_id'])) {
            if ($r['code'] === 'TRANSPORT_ERROR' || $r['code'] === 'WAIT') {
                Log::error('All countries 2: no answer to a purchase. Check your supplier orders', ['key' => $once]);

                return self::err('TRANSPORT_ERROR');
            }
            Cache::forget('numbers:global2:stock:' . $country);   // sold out or a new price: read the list again

            return self::err($r['code'], $r['status']);
        }

        $id     = is_scalar($o['order_id'] ?? null) ? trim((string) $o['order_id']) : '';
        $digits = fn ($v) => preg_replace('/\D+/', '', is_scalar($v) ? (string) $v : '');
        $local  = $digits($o['phonenumber'] ?? '');
        $number = $local !== '' && $digits($o['cc'] ?? '') !== '' ? $digits($o['cc']) . $local : $digits($o['number'] ?? '');

        if ($id === '' || strlen($number) < 7) {
            Log::error('All countries 2 sold a number but the answer was not complete', ['order' => $id, 'key' => $once]);
            if ($id !== '') {
                self::send('post', '/sms/cancel', ['orderid' => $id]);   // give it back, so nobody pays for it
            }

            return self::err('TRANSPORT_ERROR');
        }

        return self::good([
            'activation_id' => $id,
            'phone_number'  => $number,
            'service'       => is_string($o['service'] ?? null) ? $o['service'] : null,
            'country'       => is_string($o['country'] ?? null) ? $o['country'] : null,
            'cost'          => is_numeric($o['cost'] ?? null) ? (float) $o['cost'] : null,
        ]);
    }

    /** Has the code come? */
    public static function check(string $id): array
    {
        if ($id === '') {
            return self::err('NOT_FOUND', 404);
        }

        // One shared question about all open orders every few seconds, instead of one for each customer.
        return in_array($id, self::open(), true) ? self::good(['status' => 'Waiting', 'code' => null]) : self::ask($id);
    }

    /** One order, asked directly. */
    private static function ask(string $id): array
    {
        $r = self::send('post', '/sms/check', ['orderid' => $id]);
        if (! $r['ok']) {
            return $r;
        }

        return match ((int) ($r['data']['status'] ?? 0)) {
            1, 4, 7, 8 => self::good(['status' => 'Waiting', 'code' => null]),
            3          => ($code = self::readCode($r['data'])) !== null ? self::good(['status' => 'Completed', 'code' => $code]) : self::err('TRANSPORT_ERROR'),
            2, 5, 6    => self::good(['status' => 'Cancelled', 'code' => null]),
            default    => self::err('TRANSPORT_ERROR'),
        };
    }

    /** Order ids that are still waiting. Codes are never kept here. */
    private static function open(): array
    {
        $key = 'numbers:global2:open';
        if (($saved = Cache::get($key)) !== null) {
            return $saved;
        }

        // Whoever comes first asks. The others ask about their own order this once.
        if (! Cache::add($key . ':asking', 1, 10)) {
            return [];
        }

        try {
            $r   = self::send('post', '/request/active');
            $ids = [];
            foreach ($r['ok'] ? self::rows($r['data'], 'order_code') : [] as $o) {
                if (($o['status'] ?? null) === 'pending' && in_array((string) ($o['code'] ?? ''), ['', '0'], true) && (string) ($o['full_code'] ?? '') === '') {
                    $ids[] = (string) ($o['order_code'] ?? '');
                }
            }
            Cache::put($key, $ids, 4);

            return $ids;
        } finally {
            Cache::forget($key . ':asking');
        }
    }

    /**
     * Cancels a number. Only a clear "refunded" (or an order the supplier says
     * ended without a code) lets the customer have their money back.
     */
    public static function cancel(string $id): array
    {
        if ($id === '') {
            return self::err('PROVIDER_ERROR', 503);
        }

        $r = self::send('post', '/sms/cancel', ['orderid' => $id]);

        if ($r['ok'] && ($r['data']['action'] ?? null) === 'refunded') {
            return self::good(null);
        }

        // A code came first, it is too early, or it had already ended. The order itself says which.
        if ($r['ok'] || $r['status'] === 400) {
            $now = self::ask($id);

            return match ($now['ok'] ? $now['data']['status'] : null) {
                'Completed' => ['code' => 'CODE_RECEIVED', 'data' => ['code' => $now['data']['code']]] + self::err('CODE_RECEIVED', 409),
                'Cancelled' => self::err('ALREADY_CANCELLED', 409),
                'Waiting'   => self::err('NOT_YET', 422),
                default     => self::err('PROVIDER_ERROR', 503),
            };
        }

        return in_array($r['code'], ['RATE_LIMITED', 'UNAUTHENTICATED', 'TRANSPORT_ERROR'], true) ? $r : self::err('PROVIDER_ERROR', 503);
    }

    /** Can this finished order get one more code, and what does that cost us? */
    public static function canResend(string $id): array
    {
        $r = self::send('post', '/sms/check_resend', ['orderid' => $id]);

        if ($r['ok'] && is_numeric($r['data']['resendCost'] ?? 0)) {
            return self::good(['cost' => max(0.0, (float) ($r['data']['resendCost'] ?? 0))]);
        }

        return in_array($r['status'], [400, 404, 422], true) ? self::err('NO_RESEND', 422) : ($r['ok'] ? self::err('TRANSPORT_ERROR') : $r);
    }

    /** Asks for one more code on the same number. It is a new order for the supplier. Never repeated by itself. */
    public static function resend(string $id): array
    {
        $r = self::send('post', '/sms/resend', ['orderid' => $id]);

        if (! $r['ok']) {
            return in_array($r['status'], [400, 404], true) ? self::err('NO_RESEND', 422) : $r;
        }

        Cache::forget('numbers:global2:open');
        $new = is_scalar($r['data']['order_id'] ?? null) ? trim((string) $r['data']['order_id']) : '';

        return self::good([
            'activation_id' => $new !== '' ? $new : $id,
            'cost'          => is_numeric($r['data']['charge'] ?? null) ? (float) $r['data']['charge'] : null,
        ]);
    }

    // ═════════════════════════ Inside ═════════════════════════

    private static function send(string $method, string $path, array $payload = [], ?string $once = null, int $timeout = 20): array
    {
        $public = $path === '/country/retrieve_all';

        try {
            $http = Http::acceptJson()->withoutRedirecting()->connectTimeout(8)->timeout($timeout);
            $http = $method === 'get' ? $http : $http->asForm();
            $http = $public ? $http : $http->withToken(self::key());
            $http = $once ? $http->withHeaders(['Idempotency-Key' => $once]) : $http;

            $response = $http->{$method}(self::base() . $path, $payload);
        } catch (ConnectionException) {
            Log::warning('All countries 2 did not answer', ['path' => $path]);

            return self::err('TRANSPORT_ERROR');
        }

        $status = $response->status();
        $body   = $response->json();

        // Not JSON is never a real answer: a wrong address, or the supplier is down.
        if (! is_array($body)) {
            Log::error('All countries 2 gave an answer we cannot read. Check its address in Settings', ['path' => $path, 'status' => $status]);

            return self::err('TRANSPORT_ERROR');
        }

        if ($status >= 200 && $status < 300 && (! array_key_exists('success', $body) || (int) $body['success'] === 1)) {
            return self::good($body);
        }

        $type = (string) ($body['type'] ?? $body['failed'][0]['type'] ?? '');
        $code = match (true) {
            $type === 'IDEMPOTENCY_IN_PROGRESS'               => 'WAIT',
            $type === 'OUT_OF_STOCK'                          => 'OUT_OF_STOCK',
            $type === 'PRICE_NOT_FOUND'                       => 'INVALID_PRICE',
            $type === 'BALANCE_ERROR'                         => 'INSUFFICIENT_BALANCE',
            $type === 'RATE_LIMITED', $status === 429         => 'RATE_LIMITED',
            in_array($type, ['INVALID_KEY', 'API_KEY_SCOPE'], true), $status === 401, $status === 403 => 'UNAUTHENTICATED',
            $status >= 500                                    => 'TRANSPORT_ERROR',
            default                                           => 'PROVIDER_ERROR',
        };

        // Sold out and "not yet" are normal. An empty balance or a refused key needs you.
        if (! in_array($code, ['OUT_OF_STOCK', 'INVALID_PRICE', 'WAIT'], true)) {
            Log::warning('All countries 2 error', ['path' => $path, 'status' => $status, 'reason' => $code]);
        }

        return ['data' => $body] + self::err($code, $status);
    }

    /** The code, or the start of the message when it holds something else. */
    private static function readCode(array $d): ?string
    {
        $code = trim((string) (is_scalar($d['sms'] ?? null) ? $d['sms'] : ''));
        if (preg_match('/^(?=.*\d)[A-Za-z0-9][A-Za-z0-9 -]{1,18}[A-Za-z0-9]$/', $code)) {
            return $code;
        }

        $full = trim((string) (is_scalar($d['full_sms'] ?? null) ? $d['full_sms'] : ''));
        if (preg_match('/(?<!\d)\d{4,8}(?!\d)/', $full, $m)) {
            return $m[0];
        }

        $text = trim(preg_replace('/\s+/', ' ', strip_tags($full !== '' ? $full : $code)));

        return $text === '' || $text === '0' ? null : mb_substr($text, 0, 20);
    }

    /** The supplier sometimes puts its list inside another list. Finds the real rows either way: those that have $field. */
    private static function rows(mixed $data, string $field, int $deep = 3): array
    {
        if (! is_array($data) || $deep < 1) {
            return [];
        }
        if (array_key_exists($field, $data)) {
            return [$data];
        }

        $rows = [];
        foreach ($data as $item) {
            array_push($rows, ...self::rows($item, $field, $deep - 1));
        }

        return $rows;
    }

    /** "w2-7" => "7". Anything else is not ours. */
    private static function bare(string $code): string
    {
        return preg_match('/^' . self::MARK . '(\d{1,9})$/', $code, $m) ? $m[1] : '';
    }

    private static function good(mixed $data): array
    {
        return ['ok' => true, 'status' => 200, 'data' => $data, 'message' => null, 'code' => null];
    }

    private static function err(string $code, int $status = 0): array
    {
        return ['ok' => false, 'status' => $status, 'data' => null, 'message' => null, 'code' => $code];
    }

    private static function saved(string $key): string
    {
        try {
            return trim((string) DB::table('settings')->where('key', $key)->value('value'));
        } catch (\Throwable) {
            return '';
        }
    }
}