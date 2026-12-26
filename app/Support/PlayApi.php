<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Talks to the AI provider. Address, key and models live in Admin, Settings,
 * Playground, so nothing here names the provider.
 */
class PlayApi
{
    public static function setting(string $key, mixed $default = null): mixed
    {
        return GrowApi::setting('playground.' . $key, $default);
    }

    public static function base(): string
    {
        return rtrim(trim((string) self::setting('api_base', '')), '/');
    }

    public static function key(): string
    {
        return trim((string) self::setting('api_key', ''));
    }

    public static function enabled(): bool
    {
        return (bool) self::setting('enabled', true);
    }

    public static function model(string $tool): string
    {
        $model = trim((string) self::setting('model_' . $tool, ''), " \t/");

        return preg_match('~^[A-Za-z0-9._-]+(/[A-Za-z0-9._-]+)+$~', $model) ? $model : '';
    }

    public static function ready(): bool
    {
        return self::enabled() && self::key() !== '' && str_starts_with(strtolower(self::base()), 'https://');
    }

    /**
     * Starts one job. Called ONCE per order and never repeated.
     *
     * @return array{id?: string, error?: string, closed?: bool} closed: key or balance problem.
     */
    public static function start(string $model, array $input): array
    {
        try {
            $res = self::http(60)->post(self::base() . '/' . $model, $input);
        } catch (\Throwable $e) {
            Log::warning('Playground: no reply when starting', ['type' => get_class($e)]);

            return ['error' => 'no reply'];
        }

        $id = $res->json('request_id');

        if ($res->successful() && is_string($id) && preg_match('/^[A-Za-z0-9-]{8,80}$/', $id)) {
            return ['id' => $id];
        }

        $closed = in_array($res->status(), [401, 402, 403], true);
        Log::log($closed ? 'critical' : 'warning', $closed
            ? 'Playground: closed for 5 minutes. CHECK YOUR PROVIDER BALANCE AND API KEY.'
            : 'Playground: could not start', ['http' => $res->status(), 'detail' => self::detail($res->json())]);

        return ['error' => 'http ' . $res->status(), 'closed' => $closed];
    }

    /**
     * @return array{state: string, url?: string, error?: string}
     *         state: wait | done | failed | blocked
     */
    public static function check(string $model, string $id): array
    {
        // Job addresses use only the first two parts of the model name.
        $job = self::base() . '/' . implode('/', array_slice(explode('/', $model), 0, 2)) . '/requests/' . $id;

        try {
            $res = self::http(15)->get($job . '/status');

            if ($res->status() === 404) {
                return ['state' => 'failed', 'error' => 'job not found'];
            }
            if (! $res->successful() || $res->json('status') !== 'COMPLETED') {
                return ['state' => 'wait'];
            }
            if ($res->json('error')) {
                return ['state' => 'failed', 'error' => self::detail($res->json())];
            }

            $res = self::http(20)->get($job);
        } catch (\Throwable) {
            return ['state' => 'wait'];
        }

        if ($res->status() >= 500 || $res->status() === 429) {
            return ['state' => 'wait'];
        }
        if (! $res->successful()) {
            return ['state' => 'failed', 'error' => self::detail($res->json())];
        }
        if (in_array(true, (array) $res->json('has_nsfw_concepts', []), true)) {
            return ['state' => 'blocked'];
        }

        $url = $res->json('images.0.url') ?? $res->json('image.url') ?? $res->json('audio.url');

        return is_string($url) && self::trusted($url) ? ['state' => 'done', 'url' => $url] : ['state' => 'failed', 'error' => 'no usable file'];
    }

    /** The finished file, or null to try again later. */
    public static function download(string $url): ?string
    {
        try {
            $res = Http::timeout(40)->connectTimeout(8)->withOptions(['allow_redirects' => false])->get($url);
        } catch (\Throwable) {
            return null;
        }

        $body = $res->successful() ? $res->body() : '';

        return $body !== '' && strlen($body) <= 40 * 1024 * 1024 ? $body : null;
    }

    /** Files are only fetched from the provider's own file address. */
    public static function trusted(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        foreach (preg_split('/[\s,]+/', strtolower((string) self::setting('file_hosts', '')), -1, PREG_SPLIT_NO_EMPTY) as $ok) {
            if (str_starts_with(strtolower($url), 'https://') && ($host === $ok || str_ends_with($host, '.' . $ok))) {
                return true;
            }
        }

        Log::warning('Playground: file address not in the allowed list', ['host' => $host]);

        return false;
    }

    private static function http(int $timeout)
    {
        return Http::withHeaders(['Authorization' => 'Key ' . self::key()])->acceptJson()->asJson()
            ->withOptions(['allow_redirects' => false])->timeout($timeout)->connectTimeout(8);
    }

    private static function detail(mixed $json): string
    {
        $d = is_array($json) ? ($json['error'] ?? $json['detail'] ?? '') : '';

        return mb_substr(is_string($d) ? $d : (string) json_encode($d), 0, 180);
    }
}