<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * SwiftKash checkout. The site creates the payment and the customer pays in a
 * popup on our page. Amounts go out and come back in kobo.
 *
 * Nothing here moves money. Keys come from admin Settings and are never logged.
 */
class SwiftKash
{
    public const BASE = 'https://swiftkash.co/api/v1';

    /** Smallest payment it accepts, in naira. */
    public const MIN = 100;

    /** Our references for it start with this, so we always know who to ask about a payment. */
    public const PREFIX = 'TSK-';

    /** A test key would let people "pay" without money, so only a real secret key opens it. */
    public static function ready(): bool
    {
        return self::keyProblem(self::secret()) === null && self::base() !== '';
    }

    /** What is wrong with this secret key, or null when it looks right. */
    public static function keyProblem(string $key): ?string
    {
        return match (true) {
            $key === ''                       => __('Paste the secret key.'),
            str_starts_with($key, 'pk_')      => __('This is the public key. Paste the secret key, which starts with sk_live_'),
            str_starts_with($key, 'sk_test_') => __('This is a test key. Paste the live secret key, which starts with sk_live_'),
            default                           => null,
        };
    }

    public static function base(): string
    {
        $base = rtrim(self::saved('gateway.swiftkash_api_base') ?: self::BASE, '/');

        return str_starts_with(strtolower($base), 'https://') ? $base : '';
    }

    public static function secret(): string
    {
        return self::saved('gateway.swiftkash_secret');
    }

    public static function webhookSecret(): string
    {
        return self::saved('gateway.swiftkash_webhook_secret');
    }

    /** The popup script, from the same website as the API. */
    public static function script(): string
    {
        return preg_replace('~^(https://[^/]+).*$~i', '$1', self::base()) . '/js/inline.js';
    }

    public static function kobo(float $naira): int
    {
        return (int) round($naira * 100);
    }

    /** @return array{url: string, code: string}|null */
    public static function start(float $naira, string $reference, string $email, string $name, string $callback, int $userId): ?array
    {
        $r = self::send('post', '/checkout/initialize', [
            'amount'       => self::kobo($naira),
            'email'        => $email,
            'reference'    => $reference,
            'callback_url' => $callback,
            'name'         => $name,
            'metadata'     => ['user_id' => (string) $userId],
        ]);

        $url  = $r['data']['authorization_url'] ?? null;
        $code = $r['data']['access_code'] ?? null;
        $host = fn ($u) => strtolower((string) parse_url((string) $u, PHP_URL_HOST));

        // Customers are only ever sent to the payment company's own website.
        if (! $r['ok'] || ! is_string($url) || ! str_starts_with($url, 'https://') || $host($url) !== $host(self::base())) {
            Log::warning('SwiftKash payment did not start', ['ref' => $reference, 'status' => $r['status'], 'message' => $r['message']]);

            return null;
        }

        return ['url' => $url, 'code' => is_string($code) ? $code : ''];
    }

    /** 'paid', 'waiting', 'closed' (failed, cancelled, abandoned), 'mismatch' or 'unknown' (no clear answer). */
    public static function check(string $reference, float $naira): string
    {
        $r = self::send('get', '/checkout/verify/' . rawurlencode($reference));
        $d = $r['data'];

        if (! $r['ok'] || ! is_string($d['status'] ?? null)) {
            return 'unknown';
        }
        if ($d['status'] !== 'success') {
            return in_array($d['status'], ['failed', 'cancelled', 'abandoned'], true) ? 'closed' : 'waiting';
        }

        $same = ($d['reference'] ?? null) === $reference
            && strtoupper((string) ($d['currency'] ?? '')) === 'NGN'
            && is_numeric($d['amount'] ?? null) && (float) $d['amount'] === (float) self::kobo($naira)
            && (float) ($d['refunded_amount'] ?? 0) == 0.0
            && empty($d['refund_status']);

        if (! $same) {
            Log::warning('SwiftKash payment does not match', [
                'ref' => $reference, 'expected' => self::kobo($naira), 'got' => $d['amount'] ?? null,
                'currency' => $d['currency'] ?? null, 'refund' => $d['refund_status'] ?? null,
            ]);

            return 'mismatch';
        }

        return 'paid';
    }

    /** Is this message really from SwiftKash? Without a saved webhook secret the answer is always no. */
    public static function signed(string $body, string $signature): bool
    {
        $secret = self::webhookSecret();

        return $secret !== '' && $signature !== '' && hash_equals(hash_hmac('sha512', $body, $secret), strtolower(trim($signature)));
    }

    private static function send(string $method, string $path, array $payload = []): array
    {
        try {
            $response = Http::withToken(self::secret())->acceptJson()->asJson()
                ->withoutRedirecting()          // the key only ever goes to the saved address
                ->connectTimeout(8)->timeout(20)
                ->{$method}(self::base() . $path, $payload);
        } catch (ConnectionException) {
            return ['ok' => false, 'status' => 0, 'data' => [], 'message' => 'no answer'];
        }

        $body = $response->json();
        $data = is_array($body) && is_array($body['data'] ?? null) ? $body['data'] : [];

        return [
            'ok'      => $response->successful() && ($body['status'] ?? false) === true,
            'status'  => $response->status(),
            'data'    => $data,
            'message' => is_array($body) && is_string($body['message'] ?? null) ? mb_substr($body['message'], 0, 200) : null,
        ];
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