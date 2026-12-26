<?php

namespace App\Support;

use App\Exceptions\InsufficientFunds;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Selling AI pictures, cut-outs and voices from the customer's wallet.
 *
 *   DEBIT FIRST   the wallet debit and the order row are one transaction.
 *   START ONCE    a job is never started twice for one order.
 *   REFUND ONCE   anything that does not end with a file is refunded in full.
 *
 *   new → sending → processing → done | refunded
 */
class PlayShop
{
    public const OPEN   = ['new', 'sending', 'processing'];
    public const FOLDER = 'playground';
    private const TABLE = 'play_orders';

    public const SIZES = ['square_hd', 'portrait_4_3', 'portrait_16_9', 'landscape_4_3', 'landscape_16_9'];

    /** Ready-made voices only: provider code => name we show. */
    public const VOICES = [
        'af_heart' => 'Grace', 'af_bella' => 'Bella', 'af_nova' => 'Nova', 'af_sarah' => 'Sarah',
        'am_michael' => 'Michael', 'am_adam' => 'Adam', 'am_liam' => 'Liam', 'am_onyx' => 'Dayo',
    ];

    /** Voices of the more natural model. Ready-made ones only: any other name is refused. */
    public const VOICES_HD = [
        'Sarah' => 'Sarah', 'Aria' => 'Aria', 'Laura' => 'Laura', 'Jessica' => 'Jessica',
        'George' => 'George', 'Liam' => 'Liam', 'Brian' => 'Brian', 'Will' => 'Will',
    ];
    public const FEMALE = ['Grace', 'Bella', 'Nova', 'Sarah', 'Aria', 'Laura', 'Jessica'];

    public const MAX_TEXT = 3000;

    private const TYPES = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
        'audio/x-wav' => 'wav', 'audio/wav' => 'wav', 'audio/vnd.wave' => 'wav', 'audio/mpeg' => 'mp3',
    ];

    // ═════════════════════════ Prices ═════════════════════════

    /** image, image_hd, background: one result. voice, voice_hd: 1,000 letters. */
    private static function cost(string $tool): float
    {
        return max(0, (float) PlayApi::setting('cost_' . $tool, 0));
    }

    public static function markupMode(): string
    {
        return strtolower(trim((string) PlayApi::setting('markup_mode', 'flat'))) === 'percent' ? 'percent' : 'flat';
    }

    public static function markupValue(): float
    {
        return max(0, (float) PlayApi::setting('markup_value', 50));
    }

    public static function flat(): int
    {
        return self::markupMode() === 'flat' ? (int) ceil(self::markupValue()) : 0;
    }

    /** Price of one unit (one result, or one letter) in millionths of a naira. Null: not for sale. */
    public static function micro(string $tool): ?int
    {
        $rate = (float) GrowApi::setting('numbers.currency.usd_rate', config('services.numbers.currency.usd_rate', 1600));
        $cost = self::cost($tool);

        if (! PlayApi::ready() || PlayApi::model($tool) === '' || $cost <= 0 || $rate <= 0 || Cache::has('play:down')) {
            return null;
        }

        $naira = $cost * $rate * (self::markupMode() === 'percent' ? 1 + self::markupValue() / 100 : 1);

        return (int) ceil(round($naira * 1000000 / (str_starts_with($tool, 'voice') ? 1000 : 1), 4));
    }

    public static function price(string $tool, int $units = 1): ?int
    {
        $micro = self::micro($tool);

        return $micro === null || $units < 1 ? null : intdiv($units * $micro + 999999, 1000000) + self::flat();
    }

    // ═════════════════════════ What we refuse ═════════════════════════

    /** A message when the request is not allowed. Checked before any money moves. */
    public static function refuse(string $tool, string $text): ?string
    {
        if ($tool !== 'image') {
            return null;
        }
        if (preg_match('/\b(nudes?|nudity|naked|nsfw|porn\w*|sex|sexy|sexual\w*|topless|undress\w*|hentai|xxx|genitals?|nipples?|erotic\w*)\b/i', $text)) {
            return __('Nude or sexual pictures are not allowed.');
        }
        if (preg_match('/\b((bank|debit|credit|transfer|payment)\s+(alert|receipt|slip|proof)|receipts?|bank\s+statements?|passports?|driver\W?s?\s+licen[cs]e|(id|identity|national\s+id|voter\W?s?)\s+card|nin\s+slip|che(que|ck)\s*(book|leaf)|proof\s+of\s+payment)\b/i', $text)) {
            return __('Pictures of receipts, bank alerts, IDs or passports are not allowed.');
        }

        return null;
    }

    // ═════════════════════════ Making one ═════════════════════════

    /** Debits the wallet and writes the order. Does not contact the provider. @throws InsufficientFunds */
    public static function open(int $userId, string $tool, string $label, array $input, int $total, string $requestId): object
    {
        $reference = 'AI' . strtoupper(Str::random(16));

        DB::transaction(function () use ($userId, $tool, $label, $input, $total, $requestId, $reference) {
            self::walletMove($userId, -$total, 'purchase', $reference, 'Playground: ' . $label);

            DB::table(self::TABLE)->insert([
                'user_id' => $userId, 'reference' => $reference, 'request_id' => $requestId,
                'tool' => $tool, 'label' => mb_substr($label, 0, 160), 'input' => json_encode($input, JSON_UNESCAPED_UNICODE),
                'total' => $total, 'currency' => (string) config('services.numbers.currency.code', 'NGN'),
                'status' => 'new', 'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        return self::find($reference);
    }

    /** Starts the job. Only the first caller ever gets through. $photo is a data address and is never stored. */
    public static function send(object $order, ?string $photo = null): object
    {
        $model = PlayApi::model($order->tool);

        if (DB::table(self::TABLE)->where('id', $order->id)->where('status', 'new')->update(['status' => 'sending', 'model' => $model, 'updated_at' => now()]) !== 1) {
            return self::find($order->reference);
        }

        $in  = json_decode((string) $order->input, true) ?: [];
        $res = PlayApi::start($model, match ($order->tool) {
            'background' => ['image_url' => $photo],
            'voice_hd'   => ['text' => $in['text'], 'voice' => $in['voice'], 'speed' => $in['speed'], 'enable_safety_checker' => true],
            'voice'      => ['prompt' => $in['text'], 'voice' => $in['voice'], 'speed' => $in['speed'], 'enable_safety_checker' => true],
            default      => ['prompt' => $in['text'], 'image_size' => $in['size'], 'num_images' => 1, 'output_format' => 'jpeg', 'enable_safety_checker' => true],
        });

        if (isset($res['id'])) {
            DB::table(self::TABLE)->where('id', $order->id)->where('status', 'sending')
                ->update(['status' => 'processing', 'provider_order' => $res['id'], 'updated_at' => now()]);
        } else {
            if ($res['closed'] ?? false) {
                Cache::put('play:down', 1, 300);   // stop charging people while nothing can work
            }
            self::refund($order, (string) ($res['error'] ?? 'not started'));
        }

        return self::find($order->reference);
    }

    /** Looks at a running job and saves the file when it is ready. */
    public static function check(object $order): object
    {
        if ($order->status !== 'processing' || ! $order->provider_order) {
            return $order;
        }

        $res = PlayApi::check((string) $order->model, (string) $order->provider_order);

        if ($res['state'] === 'failed') {
            self::refund($order, $res['error'] ?? 'failed');
        } elseif ($res['state'] === 'blocked') {
            self::refund($order, 'blocked');
        } elseif ($res['state'] === 'done' && ($body = PlayApi::download($res['url'])) !== null) {
            $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->buffer($body);
            $ext  = self::TYPES[$mime] ?? null;

            if (! $ext) {
                self::refund($order, 'unexpected file ' . mb_substr($mime, 0, 40));
            } elseif ($wrong = self::wrongPicture($order, $body)) {
                Log::warning('Playground: wrong picture came back, refunded', ['ref' => $order->reference, 'detail' => $wrong]);
                self::refund($order, $wrong);
            } elseif (Storage::disk('local')->put($file = self::FOLDER . '/' . $order->reference . '.' . $ext, $body)) {
                self::finish($order, $file, $mime);
            }
        }

        return self::find($order->reference);
    }

    private static function smallName(string $file): string
    {
        return preg_replace('/\.\w+$/', '', $file) . '-small.webp';
    }

    /** A light copy for the list, made once. Null when the server cannot make one. */
    public static function small(object $order): ?string
    {
        $disk = Storage::disk('local');
        $name = self::smallName($order->file);

        if ($disk->exists($name)) {
            return $name;
        }
        if (! str_starts_with((string) $order->mime, 'image/') || ! function_exists('imagewebp')) {
            return null;
        }

        try {
            $full = @imagecreatefromstring((string) $disk->get($order->file));
            if (! $full) {
                return null;
            }

            $scale = min(1, 640 / max(imagesx($full), imagesy($full)));
            $w     = max(1, (int) round(imagesx($full) * $scale));
            $h     = max(1, (int) round(imagesy($full) * $scale));
            $copy  = imagecreatetruecolor($w, $h);

            imagealphablending($copy, false);   // keep see-through parts see-through
            imagesavealpha($copy, true);
            imagecopyresampled($copy, $full, 0, 0, 0, 0, $w, $h, imagesx($full), imagesy($full));

            ob_start();
            $ok   = imagewebp($copy, null, 82);
            $body = (string) ob_get_clean();

            return $ok && $body !== '' && $disk->put($name, $body) ? $name : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** A cut-out must have the shape of the photo it came from. Returns what is wrong, or null. */
    private static function wrongPicture(object $order, string $body): ?string
    {
        if ($order->tool !== 'background') {
            return null;
        }

        [$w, $h]   = array_slice(@getimagesizefromstring($body) ?: [], 0, 2) + [0, 0];
        [$pw, $ph] = ((json_decode((string) $order->input, true) ?: [])['shape'] ?? []) + [0, 0];

        if (min($w, $h) < 32) {
            return "wrong picture: {$w}x{$h}";
        }

        return $pw && $ph && abs(($w / $h) / ($pw / $ph) - 1) > 0.05 ? "wrong picture: {$w}x{$h} for {$pw}x{$ph}" : null;
    }

    /** Run by the schedule: finishes jobs whose customer left, refunds stuck ones, removes old files. */
    public static function tidy(int $days = 30): void
    {
        foreach (DB::table(self::TABLE)->whereIn('status', ['new', 'sending'])->where('updated_at', '<', now()->subMinutes(5))->limit(50)->get() as $o) {
            self::refund($o, 'stopped before it started');
        }

        foreach (DB::table(self::TABLE)->where('status', 'processing')->orderBy('id')->limit(60)->get() as $o) {
            try {
                $o = self::check($o);
                if ($o->status === 'processing' && strtotime((string) $o->created_at) < strtotime((string) now()->subMinutes(20))) {
                    self::refund($o, 'took too long');
                }
            } catch (\Throwable $e) {
                Log::error('Playground: could not check', ['ref' => $o->reference, 'error' => $e->getMessage()]);
            }
        }

        foreach (DB::table(self::TABLE)->whereNotNull('file')->where('created_at', '<', now()->subDays($days))->limit(200)->get(['id', 'file']) as $o) {
            Storage::disk('local')->delete([$o->file, self::smallName($o->file)]);
            DB::table(self::TABLE)->where('id', $o->id)->update(['file' => null]);
        }
    }

    // ═════════════════════════ Helpers ═════════════════════════

    public static function find(string $reference): ?object
    {
        return DB::table(self::TABLE)->where('reference', $reference)->first();
    }

    private static function finish(object $order, string $file, string $mime): void
    {
        $won = DB::table(self::TABLE)->where('id', $order->id)->where('status', 'processing')
            ->update(['status' => 'done', 'file' => $file, 'mime' => $mime, 'updated_at' => now()]);

        if ($won === 1) {
            try {
                Referral::recordSpend((int) $order->user_id, (float) $order->total);
            } catch (\Throwable $e) {
                Log::error('Playground: referral not recorded', ['ref' => $order->reference, 'error' => $e->getMessage()]);
            }
        }
    }

    /** Gives all the money back, exactly once. */
    private static function refund(object $order, string $why): bool
    {
        return DB::transaction(function () use ($order, $why) {
            $row = DB::table(self::TABLE)->where('id', $order->id)->lockForUpdate()->first();

            if (! $row || ! in_array($row->status, self::OPEN, true)) {
                return false;
            }

            self::walletMove((int) $row->user_id, (float) $row->total, 'refund', 'R' . $row->reference, 'Refund: Playground, ' . $row->label);
            DB::table(self::TABLE)->where('id', $row->id)->update(['status' => 'refunded', 'last_error' => mb_substr($why, 0, 190), 'updated_at' => now()]);

            return true;
        });
    }

    /** Same ledger rules as the rest of the site. MUST run inside a transaction. */
    private static function walletMove(int $userId, float $amount, string $type, string $reference, string $note): void
    {
        $balance = (float) DB::table('users')->where('id', $userId)->lockForUpdate()->value('wallet_balance');
        $after   = round($balance + $amount, 2);

        if ($amount < 0 && $after < 0) {
            throw new InsufficientFunds($balance);
        }

        DB::table('wallet_transactions')->insert([
            'user_id' => $userId, 'reference' => $reference, 'type' => $type, 'status' => 'settled',
            'amount' => $amount, 'balance_after' => $after, 'currency' => (string) config('services.numbers.currency.code', 'NGN'),
            'note' => mb_substr($note, 0, 180), 'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('users')->where('id', $userId)->update(['wallet_balance' => $after]);
    }
}