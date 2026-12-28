<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Photos and voice notes sent in chat.
 *
 * They are kept in storage/app/chat-media, which the web cannot reach. The only way to
 * open one is through a controller that first checks who is asking.
 */
final class ChatMedia
{
    private const TYPES = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'webm' => 'audio/webm', 'ogg' => 'audio/ogg', 'm4a' => 'audio/mp4'];

    private const MAX_SIDE = 1600;

    /** @return array{file: string, w: int, h: int}|null null when it is not a usable picture */
    public static function photo(UploadedFile $upload, int|string $folder, int $side = self::MAX_SIDE): ?array
    {
        [$w, $h, $kind] = @getimagesize($upload->getRealPath()) ?: [0, 0, 0];
        $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$kind] ?? null;

        // A tiny file can unpack into a huge picture and use up all memory.
        if (! $ext || $w < 1 || $h < 1 || $w * $h > 40_000_000) {
            return null;
        }

        // Drawn again as a new JPEG: this drops the place and phone details hidden in
        // photos, and anything else that is not the picture itself.
        if (function_exists('imagecreatefromstring')) {
            if (! $from = @imagecreatefromstring($upload->get())) {
                return null;
            }
            $turn = $ext === 'jpg' && function_exists('exif_read_data') ? (@exif_read_data($upload->getRealPath())['Orientation'] ?? 1) : 1;
            if ($angle = [3 => 180, 6 => -90, 8 => 90][$turn] ?? 0) {
                $from = imagerotate($from, $angle, 0);
                [$w, $h] = [imagesx($from), imagesy($from)];
            }

            $scale = min(1, $side / max($w, $h));
            $nw    = max(1, (int) round($w * $scale));
            $nh    = max(1, (int) round($h * $scale));
            $to    = imagecreatetruecolor($nw, $nh);
            imagefill($to, 0, 0, imagecolorallocate($to, 255, 255, 255));
            imagecopyresampled($to, $from, 0, 0, 0, 0, $nw, $nh, $w, $h);

            $file = self::place($folder, 'jpg');
            if (! imagejpeg($to, self::path($file), 84)) {
                return null;
            }

            return ['file' => $file, 'w' => $nw, 'h' => $nh];
        }

        $file = self::place($folder, $ext);

        return copy($upload->getRealPath(), self::path($file)) ? ['file' => $file, 'w' => $w, 'h' => $h] : null;
    }

    public static function voice(UploadedFile $upload, int $chatId): ?string
    {
        $mime = (string) $upload->getMimeType();
        $ext  = str_contains($mime, 'webm') || str_contains($mime, 'matroska') ? 'webm' : (str_contains($mime, 'ogg') ? 'ogg' : (preg_match('~mp4|m4a|aac~', $mime) ? 'm4a' : null));
        if (! $ext) {
            return null;
        }
        $file = self::place($chatId, $ext);

        return copy($upload->getRealPath(), self::path($file)) ? $file : null;
    }

    /** Sends the file. Works with the partial requests that phones make for sound. */
    public static function send(?string $file)
    {
        $ext  = pathinfo((string) $file, PATHINFO_EXTENSION);
        $path = self::path((string) $file);
        abort_unless($file && isset(self::TYPES[$ext]) && is_file($path), 404);

        return response()->file($path, [
            'Content-Type'           => self::TYPES[$ext],
            'X-Content-Type-Options' => 'nosniff',
        ])->setPrivate()->setMaxAge(604800);          // kept by their own browser only, never by a shared cache
    }

    public static function drop(?string $file): void
    {
        if ($file && is_file(self::path($file))) {
            @unlink(self::path($file));
        }
    }

    private static function place(int|string $chatId, string $ext): string
    {
        $dir = storage_path('app/chat-media/' . $chatId);
        if (! is_dir($dir) && ! @mkdir($dir, 0755, true) && ! is_dir($dir)) {
            throw new \RuntimeException('storage/app/chat-media cannot be created. Check the folder permissions.');
        }

        return $chatId . '/' . Str::random(40) . '.' . $ext;
    }

    private static function path(string $file): string
    {
        return storage_path('app/chat-media/' . $file);
    }
}