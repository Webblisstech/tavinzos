<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * USA Server 2. Talks to the second numbers supplier and answers in the same
 * shape the numbers controller already understands:
 *
 *   ['ok' => bool, 'status' => int, 'data' => mixed, 'message' => ?string, 'code' => ?string]
 *
 * It never moves money. Nothing the supplier says is shown to customers, and
 * the key is never written in a log. No call is ever repeated by itself.
 */
class NumberServer2
{
    private const TIMEOUT = 20;

    /** Ready to sell: the address and key are saved, and the orders table can hold its orders. */
    public static function ready(): bool
    {
        return self::base() !== '' && self::key() !== '' && self::tableReady();
    }

    public static function base(): string
    {
        $base = rtrim(self::saved('numbers.usa2.api_base'), '/');

        return str_starts_with(strtolower($base), 'https://') ? $base : '';
    }

    public static function key(): string
    {
        return self::saved('numbers.usa2.api_key');
    }

    /** @return array<int, array{code: string, name: string, price: float, available: int}> as data */
    public static function services(): array
    {
        $r = self::send('get', '/services');
        if (! $r['ok']) {
            return $r;
        }
        if (! is_array($r['data'])) {
            return self::err('TRANSPORT_ERROR');
        }

        $list = [];
        foreach ($r['data'] as $code => $s) {
            if (is_array($s) && is_string($s['name'] ?? null) && trim($s['name']) !== '' && is_numeric($s['cost'] ?? null) && (float) $s['cost'] > 0) {
                $list[] = [
                    'code'      => (string) $code,
                    'name'      => trim($s['name']),
                    'price'     => (float) $s['cost'],
                    'available' => max(0, (int) ($s['stock'] ?? 0)),
                ];
            }
        }

        return $list === [] ? self::err('TRANSPORT_ERROR') : self::good($list);
    }

    /** Buys one number. */
    public static function rent(string $code): array
    {
        $r = self::send('post', '/rent', ['code' => $code]);

        if (! $r['ok']) {
            return self::err(match ($r['status']) {
                402     => 'INSUFFICIENT_BALANCE',
                404     => 'INVALID_SERVICE',
                409     => 'OUT_OF_STOCK',
                default => $r['code'],
            }, $r['status']);
        }

        $d      = is_array($r['data']) ? $r['data'] : [];
        $number = preg_replace('/\D+/', '', (string) (is_scalar($d['number'] ?? null) ? $d['number'] : ''));
        $id     = is_scalar($d['transaction_id'] ?? null) ? trim((string) $d['transaction_id']) : '';

        if (strlen($number) < 7 || $id === '') {
            Log::error('Numbers server 2 sold a number but the answer was not complete', ['has_number' => $number !== '', 'transaction' => $id]);

            // Give the number back when we can, so nobody pays for it.
            if ($id !== '') {
                self::send('post', '/cancel', ['transaction_id' => $id]);
            }

            return self::err('TRANSPORT_ERROR');
        }

        return self::good([
            'activation_id' => $id,
            'phone_number'  => strlen($number) === 10 ? '1' . $number : $number,   // with the country code, like server 1
            'service'       => is_string($d['service'] ?? null) ? $d['service'] : null,
            'country'       => 'USA',
            'cost'          => is_numeric($d['cost'] ?? null) ? (float) $d['cost'] : null,
        ]);
    }

    /** Has the code come? */
    public static function check(string $id): array
    {
        if ($id === '') {
            return self::err('NOT_FOUND', 404);
        }

        $r = self::send('get', '/code', ['transaction_id' => $id]);

        if ($r['ok']) {
            $code = self::readCode($r['data']);

            return $code === null ? self::err('TRANSPORT_ERROR') : self::good(['status' => 'Completed', 'code' => $code]);
        }

        return match ($r['status']) {
            409     => self::good(['status' => 'Waiting', 'code' => null]),
            400     => self::good(['status' => 'Cancelled', 'code' => null]),
            404     => self::err('NOT_FOUND', 404),
            default => $r,
        };
    }

    /**
     * Cancels a number. A 400 can mean "a code came" or "already cancelled", so
     * the order itself is asked before anything is decided. When that is not
     * clear either, the answer is an error and no refund is made.
     */
    public static function cancel(string $id): array
    {
        if ($id === '') {
            return self::err('PROVIDER_ERROR', 503);
        }

        $r = self::send('post', '/cancel', ['transaction_id' => $id]);

        if ($r['ok']) {
            return self::good(null);
        }

        if ($r['status'] === 400) {
            $now = self::check($id);

            return match ($now['ok'] ? $now['data']['status'] : null) {
                'Completed' => ['code' => 'CODE_RECEIVED', 'data' => ['code' => $now['data']['code']]] + self::err('CODE_RECEIVED', 409),
                'Cancelled' => self::err('ALREADY_CANCELLED', 409),
                default     => self::err('PROVIDER_ERROR', 503),
            };
        }

        return match ($r['status']) {
            409     => self::err('TOO_EARLY', 409),
            // Also what a wrong address or another account's key looks like, so it must not refund by itself.
            // The order can still be refunded from the admin.
            default => self::err('PROVIDER_ERROR', 503),
        };
    }

    // ═════════════════════════ Inside ═════════════════════════

    private static function send(string $method, string $path, array $payload = []): array
    {
        try {
            $response = Http::withHeaders(['API-KEY' => self::key()])
                ->acceptJson()->asJson()
                ->withoutRedirecting()          // the key only ever goes to the saved address
                ->connectTimeout(8)->timeout(self::TIMEOUT)
                ->{$method}(self::base() . $path, $payload);
        } catch (ConnectionException) {
            Log::warning('Numbers server 2 did not answer', ['path' => $path]);

            return self::err('TRANSPORT_ERROR');
        }

        $status = $response->status();

        if ($status >= 200 && $status < 300) {
            $body = trim((string) $response->body());

            // A web page is never a real answer: the saved address is wrong, or the supplier is down.
            if (str_starts_with($body, '<')) {
                Log::error('Numbers server 2 answered with a web page. Check its address in Settings', ['path' => $path]);

                return self::err('TRANSPORT_ERROR');
            }

            // Codes stay as text, so 0123 and 12e4 are not turned into other numbers.
            $json = $response->json();

            return self::good(is_array($json) ? $json : $body);
        }

        // 409 only means "not yet" or "sold out" here, which is normal.
        if ($status !== 409) {
            Log::info('Numbers server 2 error', ['path' => $path, 'status' => $status]);
        }

        return self::err(match (true) {
            $status === 401, $status === 403 => 'UNAUTHENTICATED',
            $status === 429                  => 'RATE_LIMITED',
            default                          => 'PROVIDER_ERROR',
        }, $status);
    }

    /** The code arrives as plain text or as JSON. Anything that does not look like a code is refused. */
    private static function readCode(mixed $data): ?string
    {
        if (is_array($data)) {
            $data = $data['code'] ?? null;
        }
        $code = is_scalar($data) && ! is_bool($data) ? trim((string) $data, " \t\r\n\"'") : '';

        return preg_match('/^(?=.*\d)[A-Za-z0-9][A-Za-z0-9 -]{1,18}[A-Za-z0-9]$/', $code) ? $code : null;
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

    /**
     * The orders table was made for server 1. If it cannot store this server's
     * name or its long order ids, a number would be bought and then lost, so the
     * server stays closed until the table is changed (numbers-server2.sql).
     */
    public static function tableReady(string $gateway = 'usa2'): bool
    {
        if (Cache::get('numbers:' . $gateway . ':table')) {
            return true;
        }

        try {
            $types = collect(DB::getSchemaBuilder()->getColumns('verifications'))->pluck('type', 'name')->map(fn ($t) => strtolower((string) $t));
            $fits  = fn (string $column, int $length, string $word) => match (true) {
                (bool) preg_match('/^(var)?char\((\d+)\)/', (string) ($types[$column] ?? ''), $m) => (int) $m[2] >= $length,
                str_starts_with((string) ($types[$column] ?? ''), 'enum')                         => $word !== '' && str_contains($types[$column], "'" . $word . "'"),
                default                                                                           => str_contains((string) ($types[$column] ?? ''), 'text'),
            };
            $ok = $fits('gateway', strlen($gateway), $gateway) && $fits('activation_id', 36, '');
        } catch (\Throwable) {
            $ok = false;
        }

        if ($ok) {
            Cache::put('numbers:' . $gateway . ':table', true, 86400);
        } else {
            Log::warning('A numbers server is closed: run numbers-server2.sql first', ['server' => $gateway]);
        }

        return $ok;
    }
}