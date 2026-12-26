<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Social growth provider API. One endpoint, POST only.
 * The key and address come from Admin → Settings → Followers. They are never
 * logged and never sent to a customer's browser.
 */
class GrowApi
{
    /** Platforms we list: label, words that identify them, and web addresses a link may use. */
    public const PLATFORMS = [
        'instagram' => ['Instagram', '/instagram|\binsta\b|\big\b/i', ['instagram.com']],
        'tiktok'    => ['TikTok',    '/tik\s?tok/i',                  ['tiktok.com']],
        'facebook'  => ['Facebook',  '/facebook|\bfb\b/i',            ['facebook.com', 'fb.com', 'fb.watch']],
        'youtube'   => ['YouTube',   '/youtube|\byt\b/i',             ['youtube.com', 'youtu.be']],
        'twitter'   => ['X',         '/twitter|\bx\.com\b|^\W*x\b/i', ['x.com', 'twitter.com']],
        'telegram'  => ['Telegram',  '/telegram|\btg\b/i',            ['t.me', 'telegram.me']],
        'threads'   => ['Threads',   '/threads/i',                    ['threads.net', 'threads.com']],
        'spotify'   => ['Spotify',   '/spotify/i',                    ['spotify.com']],
        'snapchat'  => ['Snapchat',  '/snapchat/i',                   ['snapchat.com']],
        'linkedin'  => ['LinkedIn',  '/linked\s?in/i',                ['linkedin.com']],
        'twitch'    => ['Twitch',    '/twitch/i',                     ['twitch.tv']],
    ];

    /** What the customer wants. The word that comes first in the service name decides. */
    public const GOALS = [
        'followers' => '/followers?|subscribers?|\bsubs\b|members?|connections?/i',
        'likes'     => '/likes?|hearts?|reactions?|favou?rites?/i',
        'views'     => '/views?|plays?|streams?|watch|listeners?|impressions?|reach/i',
        'shares'    => '/shares?|saves?|retweets?|reposts?/i',
    ];

    /** Fake opinions and reports can mislead or hurt people, so they are never sold here. */
    private const NEVER = '/review|rating|testimonial|vote|voting|poll|comment|repl(y|ies)|report|petition|dislike|\bban\b/i';

    // ═════════════════════════ Settings ═════════════════════════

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

    public static function enabled(): bool
    {
        return (bool) self::setting('followers.enabled', true);
    }

    public static function base(): string
    {
        return trim((string) self::setting('followers.api_base', ''));
    }

    public static function key(): string
    {
        return trim((string) self::setting('followers.api_key', ''));
    }

    public static function ready(): bool
    {
        return self::enabled() && self::key() !== '' && str_starts_with(strtolower(self::base()), 'https://');
    }

    // ═════════════════════════ Catalog ═════════════════════════

    /**
     * Services we sell, keyed by our own code (never the provider's number):
     * [id, name, platform, goal, rate (provider currency per 1,000), min, max].
     * Kept 15 minutes. After a failure it waits a minute before asking again.
     */
    public static function services(): array
    {
        if (! self::ready()) {
            return [];
        }

        $cached = Cache::get('grow:services');
        if (is_array($cached) && isset(reset($cached)['cat'])) {
            return $cached;
        }

        if (Cache::has('grow:down')) {
            return [];
        }

        $rows = self::call(['action' => 'services'], 25);
        $out  = [];

        foreach (isset($rows['_unsent']) || isset($rows['_unknown']) ? [] : $rows as $row) {
            if (is_array($row) && ($s = self::read($row))) {
                $out[$s['code']] = $s;
            }
        }

        if (! $out) {
            Log::warning('Followers: could not load services', ['error' => is_string($rows['error'] ?? null) ? $rows['error'] : null]);
            Cache::put('grow:down', 1, 60);

            return [];
        }

        Cache::put('grow:services', $out, 900);

        return $out;
    }

    /** One provider row, or null when we do not sell it. */
    private static function read(array $row): ?array
    {
        $text = fn ($v) => trim((string) preg_replace('/\s+/', ' ', strip_tags(html_entity_decode((string) $v, ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
        $name = $text($row['name'] ?? '');
        $cat  = $text($row['category'] ?? '');
        $rate = (float) ($row['rate'] ?? 0);
        $min  = max(1, (int) ($row['min'] ?? 1));
        $max  = min(1000000, (int) ($row['max'] ?? 0));
        $id   = (string) ($row['service'] ?? '');

        // "Default" is link + quantity. Other types need extra answers we do not ask for.
        if ($id === '' || $name === '' || $rate <= 0 || $max < $min
            || strcasecmp((string) ($row['type'] ?? 'Default'), 'Default') !== 0
            || preg_match(self::NEVER, $name . ' ' . $cat)) {
            return null;
        }

        $platform = self::platformOf($cat) ?? self::platformOf($name);
        $goal     = self::goalOf($name) ?? self::goalOf($cat);

        if (! $platform || ! $goal) {
            return null;
        }

        $cat = mb_substr(self::clean($cat), 0, 120);
        $cat = $cat === 'Service' ? self::PLATFORMS[$platform][0] : $cat;

        return [
            'code'     => substr(hash_hmac('sha256', $id, self::key()), 0, 12),
            'id'       => $id,
            'name'     => mb_substr(self::clean($name), 0, 160),
            'platform' => $platform,
            'goal'     => $goal,
            'rate'     => $rate,
            'min'      => $min,
            'max'      => $max,
            'cat'      => $cat,
            'cat_code' => substr(hash_hmac('sha256', 'cat|' . $platform . '|' . $cat, self::key()), 0, 12),
            'ng'       => (bool) preg_match('/nigeria|naija|\x{1F1F3}\x{1F1EC}/iu', $name . ' ' . $cat),
            'desc'     => self::describe((string) ($row['desc'] ?? $row['description'] ?? ''), $platform),
            'refill'   => filter_var($row['refill'] ?? false, FILTER_VALIDATE_BOOL),
            'time'     => self::time($row['average_time'] ?? $row['avg_time'] ?? null),
        ];
    }

    private static function platformOf(string $text): ?string
    {
        foreach (self::PLATFORMS as $key => [, $words]) {
            if (preg_match($words, $text)) {
                return $key;
            }
        }

        return null;
    }

    private static function goalOf(string $text): ?string
    {
        $best = null;
        $at   = PHP_INT_MAX;

        foreach (self::GOALS as $key => $words) {
            if (preg_match($words, $text, $m, PREG_OFFSET_CAPTURE) && $m[0][1] < $at) {
                [$best, $at] = [$key, $m[0][1]];
            }
        }

        return $best;
    }

    /** The provider's description as plain text, without any line that has its name, another link, an email or a phone number. */
    private static function describe(string $text, string $platform): string
    {
        $text = (string) preg_replace('/<br\s*\/?>|<\/(p|li|div)>/i', "\n", $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Links stay only when they point to the platform itself, like "tiktok.com/@username".
        $text = (string) preg_replace_callback('~(https?://|www\.)\S+|\b(t\.me|wa\.me)/\S+~i', function ($m) use ($platform) {
            $host = preg_replace('/^www\./', '', strtolower((string) parse_url(preg_match('~^https?://~i', $m[0]) ? $m[0] : 'https://' . $m[0], PHP_URL_HOST)));

            foreach (self::PLATFORMS[$platform][2] as $ok) {
                if ($host === $ok || str_ends_with($host, '.' . $ok)) {
                    return $m[0];
                }
            }

            return "\x01";
        }, $text);
        $text = (string) preg_replace(['/[\w.+-]+@[\w-]+\.[\w.]+/', '/\+?\d[\d\s()-]{8,}\d/'], "\x01", $text);

        $lines = array_filter(array_map(function ($line) {
            $line = trim((string) preg_replace('/\s+/', ' ', $line));

            return str_contains($line, "\x01") || self::hideBrand($line) !== $line ? '' : $line;
        }, preg_split('/\R/', $text) ?: []), fn ($line) => preg_match('/[\p{L}\p{N}]/u', $line));

        return mb_substr(implode("\n", $lines), 0, 700);
    }

    /**
     * Your own descriptions, typed in Admin, Settings, Followers:
     *
     *   # TikTok: Nigerian Services        a category, a service name, or a service number
     *   Starts in 0-5 minutes
     *   Average time: 2 hours
     *
     *   # all                              everything without its own text
     *
     * Several # lines directly under each other share the text below them.
     *
     * The closest match wins: number, service name, category, then "all".
     *
     * @return array{desc: string, time: string}
     */
    public static function about(array $s): array
    {
        $raw   = (string) self::setting('followers.notes', '');
        $notes = self::$notes[md5($raw)] ??= self::parse($raw);

        foreach (['n:' . $s['id'], self::plain($s['name']), self::plain($s['cat']), 'all'] as $key) {
            if ($key !== '' && isset($notes[$key])) {
                return ['desc' => $notes[$key]['desc'] ?: $s['desc'], 'time' => $notes[$key]['time'] ?: $s['time']];
            }
        }

        return ['desc' => $s['desc'], 'time' => $s['time']];
    }

    private static array $notes = [];

    private static function parse(string $raw): array
    {
        $out  = [];
        $keys = [];
        $head = false;   // the line above was a # line, so this one shares its text

        foreach (preg_split('/\R/', strip_tags($raw)) ?: [] as $line) {
            $line = trim($line);

            if (str_starts_with($line, '#')) {
                $title = trim($line, "# \t");
                $key   = ctype_digit($title) ? 'n:' . $title : self::plain($title);
                $keys  = $head ? $keys : [];

                if ($key !== '') {
                    $keys[]    = $key;
                    $out[$key] = ['desc' => '', 'time' => ''];
                }

                $head = true;
                continue;
            }

            $head = false;

            // A copied line with the provider's name in it is left out.
            if (! $keys || $line === '' || self::hideBrand($line) !== $line) {
                continue;
            }

            foreach ($keys as $key) {
                if (preg_match('/^average time\s*:?-?\s*(.+)$/i', $line, $m)) {
                    $out[$key]['time'] = mb_substr($m[1], 0, 40);
                } else {
                    $out[$key]['desc'] = mb_substr(ltrim($out[$key]['desc'] . "\n" . $line), 0, 700);
                }
            }
        }

        return $out;
    }

    /** Letters and numbers only, so emojis, capitals and spaces do not matter. */
    private static function plain(string $text): string
    {
        return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($text)));
    }

    /** "161" (minutes) or "2 hours 41 minutes". Empty when the provider does not say. */
    private static function time(mixed $value): string
    {
        if (is_numeric($value)) {
            $m = (int) $value;

            return $m < 1 ? '' : trim(($m >= 60 ? intdiv($m, 60) . ' h ' : '') . ($m % 60 ? $m % 60 . ' min' : ''));
        }

        $value = is_string($value) ? trim(strip_tags($value)) : '';

        return preg_match('/\d/', $value) ? mb_substr($value, 0, 40) : '';
    }

    private static function hideBrand(string $text): string
    {
        $host  = preg_replace('/^www\./i', '', (string) parse_url(self::base(), PHP_URL_HOST));
        $brand = explode('.', $host)[0];

        return $host === '' ? $text : trim(str_ireplace([$host, $brand], '', $text));
    }

    /** Removes the provider's own name if it appears inside a service name. */
    private static function clean(string $name): string
    {
        $name = self::hideBrand($name);

        return trim((string) preg_replace(['/https?:\/\/\S+/i', '/\s{2,}/'], ['', ' '], $name), " \t|-–•:") ?: 'Service';
    }

    // ═════════════════════════ Calls ═════════════════════════

    /** The provider cannot recognise a repeat, so this must run ONCE per order. */
    public static function add(string $service, string $link, int $quantity): array
    {
        return self::call(['action' => 'add', 'service' => $service, 'link' => $link, 'quantity' => $quantity], 40);
    }

    /** Up to 100 orders in one call, keyed by the provider's order number. */
    public static function statuses(array $orders): array
    {
        $res = self::call(['action' => 'status', 'orders' => implode(',', $orders)], 25);

        // Some panels answer a single order without the outer key.
        return count($orders) === 1 && isset($res['status']) ? [(string) $orders[0] => $res] : $res;
    }

    /** The currency our provider account is billed in, e.g. USD or NGN. Null when unknown. */
    public static function currency(): ?string
    {
        $known = Cache::get('grow:currency');
        if (is_string($known)) {
            return $known;
        }

        if (! self::ready() || Cache::has('grow:down')) {
            return null;
        }

        $code = strtoupper(trim((string) (self::call(['action' => 'balance'], 15)['currency'] ?? '')));

        if (! preg_match('/^[A-Z]{3}$/', $code)) {
            Cache::put('grow:down', 1, 60);

            return null;
        }

        Cache::put('grow:currency', $code, 86400);

        return $code;
    }

    /**
     * The decoded reply, or:
     *   ['_unsent'  => true]  it certainly never reached them (safe to refund)
     *   ['_unknown' => true]  it may have gone through (never refund or resend by itself)
     */
    private static function call(array $params, int $timeout): array
    {
        try {
            $res = Http::asForm()->acceptJson()->timeout($timeout)->connectTimeout(8)
                ->post(self::base(), ['key' => self::key()] + $params);

            $json = $res->json();

            if (is_array($json)) {
                return $json;
            }

            Log::warning('Followers: unreadable reply', ['action' => $params['action'], 'http' => $res->status()]);

            return in_array($res->status(), [401, 403, 404, 405, 429], true) ? ['_unsent' => true] : ['_unknown' => true];
        } catch (\Throwable $e) {
            // 6: address not found, 7: could not connect, 35/60: no secure connection.
            $unsent = (bool) preg_match('/cURL error (6|7|35|60)\b/', $e->getMessage());
            Log::warning('Followers: no reply', ['action' => $params['action'], 'type' => get_class($e), 'reached' => ! $unsent]);

            return $unsent ? ['_unsent' => true] : ['_unknown' => true];
        }
    }
}