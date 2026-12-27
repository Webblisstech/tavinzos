<?php

namespace App\Support;

use Illuminate\Support\Str;

/** Turns pasted or uploaded text into accounts. Used by the admin and by sellers. */
final class StockText
{
    /**
     *   line  — one account per line, a preview link may follow a pipe: user:pass | https://…
     *   blank — accounts separated by an empty line; a line that is only a link is the preview
     *   comma — CSV rows: content, preview link
     *
     * @return array<int, array{content: string, preview_url: ?string, label: ?string}>
     */
    public static function split(string $raw, string $delimiter): array
    {
        $raw = str_replace(["\r\n", "\r"], "\n", trim($raw));
        $out = [];

        if ($raw === '') {
            return [];
        }

        if ($delimiter === 'blank') {
            foreach (preg_split('/\n\s*\n/', $raw) as $block) {
                $url   = null;
                $lines = [];
                foreach (explode("\n", trim($block)) as $line) {
                    if ($url === null && self::link($line)) {
                        $url = trim($line);
                    } else {
                        $lines[] = $line;
                    }
                }
                $out[] = self::item(implode("\n", $lines), $url);
            }
        } else {
            foreach (explode("\n", $raw) as $line) {
                if (trim($line) === '') {
                    continue;
                }
                if ($delimiter === 'comma') {
                    $cols  = str_getcsv($line, ',', '"', '\\');
                    $out[] = self::item((string) ($cols[0] ?? ''), $cols[1] ?? null);
                    continue;
                }
                [$content, $url] = array_pad(explode('|', $line, 2), 2, null);
                $out[] = self::link($url) ? self::item($content, $url) : self::item($line, null);
            }
        }

        return array_values(array_filter($out, fn ($i) => $i['content'] !== ''));
    }

    /** Only real web links are kept, so a stored link can never run code in a buyer's browser. */
    private static function link(?string $url): bool
    {
        return $url !== null && preg_match('~^https?://\S+$~i', trim($url)) === 1;
    }

    private static function item(string $content, ?string $url): array
    {
        $url   = self::link($url) ? trim($url) : null;
        $label = null;

        if ($url) {
            $path  = trim((string) parse_url($url, PHP_URL_PATH), '/');
            $label = Str::limit($path !== '' ? Str::afterLast($path, '/') : (string) parse_url($url, PHP_URL_HOST), 180, '');
        }

        return ['content' => trim($content), 'preview_url' => $url, 'label' => $label];
    }
}