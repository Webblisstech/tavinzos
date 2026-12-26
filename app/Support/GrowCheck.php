<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * "Is this account or post real?", asked before the customer pays.
 *
 * Only official lookups are used:
 *   Instagram   Business Discovery. Sees business and creator accounts, never personal ones.
 *   TikTok      oEmbed: accounts and videos.
 *   YouTube     oEmbed: videos.
 *
 * Answers: found   it exists.
 *          unsure  we asked and it did not come back. It may still be real
 *                  (a personal Instagram, for example), so it never blocks an order.
 *          open    nothing to ask, or the lookup is down: the customer opens the link.
 */
class GrowCheck
{
    private const GRAPH = 'https://graph.facebook.com/v27.0/';

    /** $link must already have passed the controller's link check. */
    public static function look(string $platform, string $goal, string $link): array
    {
        $key = 'grow:seen:' . sha1($platform . '|' . $goal . '|' . $link);
        $hit = Cache::get($key);
        if (is_array($hit)) {
            return $hit;
        }

        $path = trim((string) parse_url($link, PHP_URL_PATH), '/');

        $res = match (true) {
            $platform === 'instagram' && $goal === 'followers' && ! str_contains($path, '/') => self::instagram($path),
            $platform === 'tiktok' && str_starts_with($path, '@')                            => self::oembed('https://www.tiktok.com/oembed', $link),
            $platform === 'youtube' && self::isVideo($link, $path)                           => self::oembed('https://www.youtube.com/oembed', $link),
            default                                                                          => ['state' => 'open'],
        };

        $res += ['name' => null, 'followers' => null];

        if ($res['state'] !== 'open') {
            Cache::put($key, $res, $res['state'] === 'found' ? 900 : 120);
        }

        return $res;
    }

    private static function instagram(string $user): array
    {
        $id    = trim((string) GrowApi::setting('followers.ig_user_id', ''));
        $token = trim((string) GrowApi::setting('followers.ig_token', ''));

        if (! preg_match('/^\d{5,25}$/', $id) || $token === '' || ! preg_match('/^[A-Za-z0-9._]{1,30}$/', $user) || Cache::has('grow:igdown')) {
            return ['state' => 'open'];
        }

        try {
            $json = Http::withToken($token)->acceptJson()->timeout(7)->connectTimeout(4)->get(self::GRAPH . $id, [
                'fields' => 'business_discovery.username(' . $user . '){username,name,followers_count}',
            ])->json();
        } catch (\Throwable) {
            return ['state' => 'open'];
        }

        $found = is_array($json) ? ($json['business_discovery'] ?? null) : null;
        if (is_array($found)) {
            return ['state' => 'found', 'name' => self::text($found['name'] ?? null), 'followers' => isset($found['followers_count']) ? (int) $found['followers_count'] : null];
        }

        $error = is_array($json) ? ($json['error'] ?? []) : [];
        if ((int) ($error['error_subcode'] ?? 0) === 2207013 || (int) ($error['code'] ?? 0) === 110) {
            return ['state' => 'unsure'];
        }

        // Expired token, missing permission or too many lookups: rest 5 minutes and tell the owner.
        Cache::put('grow:igdown', 1, 300);
        Log::warning('Followers: Instagram check is not working', ['code' => $error['code'] ?? null, 'type' => $error['type'] ?? null]);

        return ['state' => 'open'];
    }

    private static function oembed(string $api, string $link): array
    {
        try {
            $res  = Http::acceptJson()->timeout(7)->connectTimeout(4)->get($api, ['url' => $link, 'format' => 'json']);
            $json = $res->json();
        } catch (\Throwable) {
            return ['state' => 'open'];
        }

        if ($res->status() === 200 && is_array($json) && ! empty($json['author_name'])) {
            return ['state' => 'found', 'name' => self::text($json['author_name'])];
        }

        return ['state' => in_array($res->status(), [400, 404], true) ? 'unsure' : 'open'];
    }

    private static function isVideo(string $link, string $path): bool
    {
        return str_contains((string) parse_url($link, PHP_URL_HOST), 'youtu.be') || $path === 'watch' || str_starts_with($path, 'shorts/');
    }

    private static function text(mixed $value): ?string
    {
        $value = is_string($value) ? trim(mb_substr($value, 0, 80)) : '';

        return $value === '' ? null : $value;
    }
}