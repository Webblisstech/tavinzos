<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * USA Server 3. Talks to the third USA numbers supplier, which answers in plain
 * words like ACCESS_NUMBER:id:number, and gives the numbers controller the same
 * shape as the other servers (see NumberServer2).
 *
 * It never moves money. Nothing the supplier says is shown to customers. The key
 * travels in the address of each call, so addresses are never written in a log.
 */
class NumberServer3
{
    /** The supplier's number for the United States. */
    private const USA = '187';

    /** Names for the usual short codes, used only when the supplier's list has no name. */
    private const NAMES = [
        'wa' => 'WhatsApp', 'tg' => 'Telegram', 'go' => 'Google', 'fb' => 'Facebook', 'ig' => 'Instagram', 'ds' => 'Discord',
        'tw' => 'Twitter / X', 'lf' => 'TikTok', 'vi' => 'Viber', 'am' => 'Amazon', 'mm' => 'Microsoft', 'mb' => 'Yahoo', 'oi' => 'Tinder',
        'ts' => 'PayPal', 'ub' => 'Uber', 'nf' => 'Netflix', 'wx' => 'Apple', 'fu' => 'Snapchat', 'me' => 'Line', 'wb' => 'WeChat',
        'tn' => 'LinkedIn', 'mt' => 'Steam', 'uk' => 'Airbnb', 'vk' => 'VK', 'dr' => 'OpenAI', 'bz' => 'Blizzard', 're' => 'Coinbase',
        'kt' => 'KakaoTalk', 'ka' => 'Shopee', 'pm' => 'AOL', 'bw' => 'Signal', 'cn' => 'Fiverr', 'dh' => 'eBay', 'hb' => 'Twitch',
        'ij' => 'Revolut', 'ew' => 'Nike', 'ot' => 'Any other app',
    ];

    public static function ready(): bool
    {
        return self::base() !== '' && self::key() !== '' && NumberServer2::tableReady('usa3');
    }

    /** The saved address. The website alone is enough: the rest of the path is added when it is missing. */
    public static function base(): string
    {
        $base = rtrim((string) strtok(self::saved('numbers.usa3.api_base'), '?'), '/');

        if (! str_starts_with(strtolower($base), 'https://')) {
            return '';
        }

        return str_ends_with($base, '.php') ? $base : $base . '/stubs/handler_api.php';
    }

    public static function key(): string
    {
        return self::saved('numbers.usa3.api_key');
    }

    /** @return array<int, array{code: string, name: string, price: float, available: int}> as data */
    public static function services(): array
    {
        $r = self::send('getPrices');
        if (! $r['ok']) {
            return $r;
        }

        $all = json_decode($r['data'], true);
        if (! is_array($all)) {
            return self::word($r['data'], 'getPrices');
        }

        $list = [];
        $nameless = 0;
        foreach (self::usaRows($all) as $code => $s) {
            $cost = $s['cost'] ?? $s['price'] ?? null;
            if (! is_numeric($cost) || (float) $cost <= 0) {
                continue;
            }
            $name = collect(['name', 'service_name', 'serviceName', 'title'])->map(fn ($k) => $s[$k] ?? null)->first(fn ($n) => is_string($n) && trim($n) !== '')
                ?? self::NAMES[strtolower((string) $code)] ?? null;
            if ($name === null) {
                $nameless++;
                continue;
            }
            $list[] = [
                'code'      => (string) $code,
                'name'      => mb_substr(trim($name), 0, 100),
                'price'     => (float) $cost,
                'available' => max(0, (int) ($s['count'] ?? $s['stock'] ?? 0)),
            ];
        }

        if ($nameless || $list === []) {
            Log::warning('USA Server 3 sent services we cannot show', ['without_name' => $nameless, 'shown' => count($list)]);
        }

        return $list === [] ? self::err('TRANSPORT_ERROR') : self::good($list);
    }

    /** The list can be country => service => data or service => country => data. Both give service => data here. */
    private static function usaRows(array $all): array
    {
        $isRow = fn ($x) => is_array($x) && (isset($x['cost']) || isset($x['price']));

        if (is_array($all[self::USA] ?? null)) {
            return array_filter($all[self::USA], $isRow);
        }

        $rows = [];
        foreach ($all as $code => $inside) {
            $row = $isRow($inside) ? $inside : (is_array($inside) ? ($inside[self::USA] ?? (count($inside) === 1 ? reset($inside) : null)) : null);
            if ($isRow($row)) {
                $rows[$code] = $row;
            }
        }
        // Only one country inside, under another number.
        if ($rows === [] && count($all) === 1 && is_array(reset($all))) {
            $rows = array_filter(reset($all), $isRow);
        }

        return $rows;
    }

    /** Buys one number, never for more than its list price. Not repeated by itself, because a repeat could buy twice. */
    public static function rent(string $code, float $max): array
    {
        $r = self::send('getNumber', ['service' => $code, 'max_price' => $max]);
        if (! $r['ok']) {
            return $r;
        }

        $got = self::number($r);
        if ($got === null) {
            $no = self::word($r['data'], 'getNumber');
            if (in_array($no['code'], ['OUT_OF_STOCK', 'INVALID_PRICE'], true)) {
                Cache::forget('numbers:usa3:catalogue');   // sold out or a new price: read the list again
            }

            return $no;
        }

        return self::good($got);
    }

    /** Has the code come? */
    public static function check(string $id): array
    {
        if (! ctype_digit($id)) {
            return self::err('NOT_FOUND', 404);
        }

        $r = self::send('getStatus', ['id' => $id]);
        if (! $r['ok']) {
            return $r;
        }

        $a = $r['data'];

        if (str_starts_with($a, 'STATUS_OK:')) {
            $code = mb_substr(trim(substr($a, 10), " \t\r\n\"'"), 0, 20);

            return $code === '' ? self::err('TRANSPORT_ERROR') : self::good(['status' => 'Completed', 'code' => $code]);
        }
        if ($a === 'STATUS_WAITING') {
            Cache::forget('numbers:usa3:wake:' . $id);   // the number is awake
        }

        return match (true) {
            str_starts_with($a, 'STATUS_WAIT'), str_contains($a, 'ASLEEP') => self::good(['status' => 'Waiting', 'code' => null]),
            $a === 'STATUS_CANCEL' => self::good(['status' => 'Cancelled', 'code' => null]),
            default                => self::word($a, 'getStatus'),
        };
    }

    /**
     * Cancels a number. ACCESS_READY can mean "a code came" or "no such order", so
     * the order itself is asked before anything is decided. No clear answer, no refund.
     */
    public static function cancel(string $id): array
    {
        if (! ctype_digit($id)) {
            return self::err('PROVIDER_ERROR', 503);
        }

        $r = self::send('setStatus', ['id' => $id, 'status' => 8]);
        if (! $r['ok']) {
            return $r;
        }
        if ($r['data'] === 'ACCESS_CANCEL') {
            return self::good(null);
        }
        if ($r['data'] !== 'ACCESS_READY') {
            $no = self::word($r['data'], 'setStatus');

            return in_array($no['code'], ['UNAUTHENTICATED', 'RATE_LIMITED', 'TRANSPORT_ERROR'], true) ? $no : self::err('PROVIDER_ERROR', 503);
        }

        $now = self::check($id);

        return match ($now['ok'] ? $now['data']['status'] : null) {
            'Completed' => ['code' => 'CODE_RECEIVED', 'data' => ['code' => $now['data']['code']]] + self::err('CODE_RECEIVED', 409),
            'Cancelled' => self::err('ALREADY_CANCELLED', 409),
            'Waiting'   => self::err('NOT_YET', 422),
            default     => self::err('PROVIDER_ERROR', 503),
        };
    }

    // ═════════════════════════ Another code ═════════════════════════

    /** Asks for one more code on a number used before. It is a new order for the supplier. Never repeated by itself. */
    public static function resend(string $id): array
    {
        if (! ctype_digit($id)) {
            return self::err('NO_RESEND', 422);
        }

        $r = self::send('getExtraActivation', ['activationId' => $id]);
        if (! $r['ok']) {
            return $r;
        }

        $got = self::number($r);
        if ($got === null) {
            return self::word($r['data'], 'getExtraActivation');
        }

        // An old number first has to be switched on. Remember until when, at most.
        if ($got['wake'] > time()) {
            Cache::put('numbers:usa3:wake:' . $got['activation_id'], $got['wake'], min(86400, $got['wake'] - time() + 60));
        }

        return self::good($got);
    }

    /** When a sleeping number is ready at the latest, as a unix time, or null when it is awake. */
    public static function wake(string $id): ?int
    {
        $at = (int) Cache::get('numbers:usa3:wake:' . $id);

        return $at > time() ? $at : null;
    }

    // ═════════════════════════ Inside ═════════════════════════

    /** ACCESS_NUMBER:id:number or ASLEEP:id:number:time. Null when the answer is something else. */
    private static function number(array $r): ?array
    {
        if (! preg_match('/^(ACCESS_NUMBER|ASLEEP):(\d+):\+?(\d{7,15})(?::(\d{9,11}))?$/', $r['data'], $m)) {
            return null;
        }

        return [
            'activation_id' => $m[2],
            'phone_number'  => strlen($m[3]) === 10 ? '1' . $m[3] : $m[3],
            'country'       => 'USA',
            'cost'          => is_numeric($r['price']) ? (float) $r['price'] : null,
            'wake'          => $m[1] === 'ASLEEP' ? (int) ($m[4] ?? time() + 60) : 0,
        ];
    }

    private static function send(string $action, array $more = []): array
    {
        try {
            $response = Http::withoutRedirecting()->connectTimeout(8)->timeout(20)
                ->get(self::base(), ['api_key' => self::key(), 'action' => $action] + $more);
        } catch (ConnectionException) {
            Log::warning('USA Server 3 did not answer', ['action' => $action]);

            return self::err('TRANSPORT_ERROR');
        }

        $body = trim((string) $response->body());

        // Refusals can come with any status, so the words decide. A web page is never a real answer.
        if ($body === '' || str_starts_with($body, '<') || $response->status() >= 500 || ($response->status() >= 300 && $response->status() < 400)) {
            Log::error('USA Server 3 gave an answer we cannot read. Check its address in Settings', ['action' => $action, 'status' => $response->status()]);

            return self::err($response->status() === 429 ? 'RATE_LIMITED' : 'TRANSPORT_ERROR', $response->status());
        }

        return ['price' => $response->header('X-Price')] + self::good($body);
    }

    /** What a refusal means for us. */
    private static function word(string $answer, string $action): array
    {
        $word = strtoupper((string) strtok($answer, ':'));

        $code = match ($word) {
            'NO_NUMBERS'                               => 'OUT_OF_STOCK',
            'MAX_PRICE_EXCEEDED', 'WRONG_MAX_PRICE'    => 'INVALID_PRICE',
            'NO_MONEY', 'NO_BALANCE'                   => 'INSUFFICIENT_BALANCE',
            'BAD_KEY', 'NO_KEY', 'BANNED'              => 'UNAUTHENTICATED',
            'BAD_SERVICE', 'WRONG_SERVICE'             => 'INVALID_SERVICE',
            'BAD_ID'                                   => 'NO_RESEND',
            'TOO_MANY_ACTIVE_RENTALS'                  => 'BUSY',
            'NO_ACTIVATION'                            => 'NOT_FOUND',
            default                                    => 'TRANSPORT_ERROR',
        };

        // Sold out is normal. The rest needs you: empty balance, refused key, or the limit of open rentals.
        if (! in_array($code, ['OUT_OF_STOCK', 'INVALID_PRICE', 'NO_RESEND'], true)) {
            Log::warning('USA Server 3 said no', ['action' => $action, 'reason' => preg_match('/^[A-Z_]{3,40}$/', $word) ? $word : 'unknown answer']);
        }

        return self::err($code, in_array($code, ['TRANSPORT_ERROR', 'BUSY', 'UNAUTHENTICATED', 'INSUFFICIENT_BALANCE'], true) ? 503 : 422);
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