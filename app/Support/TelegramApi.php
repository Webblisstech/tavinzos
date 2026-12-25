<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Telegram provider API. One endpoint, POST only.
 * The key goes in the request body and is never logged or shown to customers.
 */
class TelegramApi
{
    /** Fixed service ids, from the provider's documentation. */
    public const STARS   = 1;
    public const PREMIUM = [2 => 3, 3 => 6, 4 => 12];   // service id => months

    public static function ready(): bool
    {
        return self::enabled() && self::key() !== '' && self::base() !== '';
    }

    // ── Settings: the admin panel wins, .env is the fallback ─────────────

    public static function enabled(): bool
    {
        return filter_var(self::setting('telegram.enabled', config('services.telegram_shop.enabled', true)), FILTER_VALIDATE_BOOL);
    }

    public static function base(): string
    {
        return trim((string) self::setting('telegram.api_base', config('services.telegram_shop.base')));
    }

    public static function key(): string
    {
        return trim((string) self::setting('telegram.api_key', config('services.telegram_shop.key')));
    }

    /** One saved setting, or $default when it is missing or empty. Same cache as the rest of the site. */
    public static function setting(string $key, mixed $default = null): mixed
    {
        $all = Cache::remember('settings', 300, function () {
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

        $value = is_array($all) ? ($all[$key] ?? null) : null;

        return $value === null || $value === '' ? $default : $value;
    }

    /**
     * The services we sell, keyed by id: ['rate' => USD per 1,000, 'min' => int, 'max' => int].
     * Cached for 5 minutes. After a failure it waits a minute, so page visits
     * can never flood the provider while it is down.
     */
    public static function services(): array
    {
        if (! self::ready() || Cache::has('telegram:down')) {
            return [];
        }

        $cached = Cache::get('telegram:services');
        if (is_array($cached) && $cached) {
            return $cached;
        }

        $rows   = self::call(['action' => 'services'], 15);
        $wanted = array_merge([self::STARS], array_keys(self::PREMIUM));
        $out    = [];

        foreach ($rows as $row) {
            $id = is_array($row) ? (int) ($row['service'] ?? 0) : 0;

            if (in_array($id, $wanted, true) && (float) ($row['rate'] ?? 0) > 0) {
                $out[$id] = ['rate' => (float) $row['rate'], 'min' => max(1, (int) ($row['min'] ?? 1)), 'max' => (int) ($row['max'] ?? 0)];
            }
        }

        if (! $out) {
            Log::warning('Telegram: could not load services', ['code' => $rows['error_code'] ?? null]);
            Cache::put('telegram:down', 1, 60);

            return [];
        }

        Cache::put('telegram:services', $out, 300);

        return $out;
    }

    /** Can this username receive this service? Costs nothing. */
    public static function check(int $service, string $link): array
    {
        return self::call(['action' => 'check', 'service' => $service, 'link' => $link], 12);
    }

    /** Safe to repeat: the same $key never charges twice. */
    public static function add(int $service, string $link, int $quantity, string $key): array
    {
        return self::call([
            'action' => 'add', 'service' => $service, 'link' => $link, 'quantity' => $quantity, 'idempotency_key' => $key,
        ], 30);
    }

    public static function status(string $order): array
    {
        return self::call(['action' => 'status', 'order' => $order], 15);
    }

    public static function statusByKey(string $key): array
    {
        return self::call(['action' => 'status', 'idempotency_key' => $key], 15);
    }

    /** The decoded reply, or ['_unreachable' => true] when we can't tell what happened. */
    private static function call(array $params, int $timeout): array
    {
        try {
            $res = Http::asForm()->acceptJson()->timeout($timeout)->connectTimeout(8)
                ->post(self::base(), ['key' => self::key()] + $params);

            $json = $res->json();

            if (is_array($json)) {
                return $json;
            }

            Log::warning('Telegram: unreadable reply', ['action' => $params['action'], 'http' => $res->status()]);
        } catch (\Throwable $e) {
            Log::warning('Telegram: no reply', ['action' => $params['action'], 'type' => get_class($e)]);
        }

        return ['_unreachable' => true];
    }
}