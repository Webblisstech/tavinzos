<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;

/**
 * Broadcast email: one message to many customers, sent slowly by the scheduler.
 *
 * Each customer is claimed in email_broadcast_sends BEFORE the email goes out,
 * so a crash or two runs at once can never send the same broadcast twice to
 * one person. Suspended customers and people who unsubscribed are left out,
 * and this is checked again at the moment of sending.
 */
class Broadcast
{
    public const MAX_PER_HOUR = 100000;

    /** Saved as the hourly number when there is no limit: send as fast as the mail service takes them. */
    public const ALL_AT_ONCE = 0;

    /** This many failures in a row means the mail server is refusing us, so we stop and wait. */
    private const FAILS_TO_PAUSE = 5;

    private const RUN_SECONDS = 50;

    /** key => [name, what it means] */
    public static function audiences(): array
    {
        return [
            'all'      => [__('Everyone'), __('All customers')],
            'verified' => [__('Confirmed email'), __('Customers who confirmed their address')],
            'funded'   => [__('Has added money'), __('Topped up at least once')],
            'never'    => [__('Never added money'), __('Joined but never topped up')],
            'balance'  => [__('Money in wallet'), __('Balance is above zero now')],
            'new'      => [__('New customers'), __('Joined in the last 30 days')],
        ];
    }

    public static function query(string $audience): Builder
    {
        $topup = fn ($q) => $q->selectRaw('1')->from('wallet_transactions')->whereColumn('wallet_transactions.user_id', 'users.id')
            ->where('type', 'topup')->where('status', 'settled');

        $q = DB::table('users')->whereNull('suspended_at')->whereNotNull('email')->where('email', '!=', '')
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('email_unsubscribes')->whereColumn('email_unsubscribes.user_id', 'users.id'));

        return match ($audience) {
            'all'      => $q,
            'verified' => $q->whereNotNull('email_verified_at'),
            'funded'   => $q->whereExists($topup),
            'never'    => $q->whereNotExists($topup),
            'balance'  => $q->where('wallet_balance', '>', 0),
            'new'      => $q->where('users.created_at', '>=', now()->subDays(30)),
        };
    }

    /** Can people unsubscribe? Without that link no broadcast is sent. */
    public static function linkReady(): bool
    {
        return Route::has('email.off');
    }

    /** When the scheduler last ran the sender, as a unix time, or null. */
    public static function lastRun(): ?int
    {
        return ($t = Cache::get('broadcast:beat')) ? (int) $t : null;
    }

    // ═════════════════════════ Sending ═════════════════════════

    /**
     * Called by the scheduler every minute, once for each worker. Several workers
     * can share one broadcast, because each customer is claimed by only one of them.
     */
    public static function run(int $worker = 1): void
    {
        Cache::put('broadcast:beat', time(), 86400);

        $lock = Cache::lock('broadcast:run' . ($worker > 1 ? ':' . $worker : ''), 300);
        if (! $lock->get()) {
            return;
        }

        try {
            self::work(time() + self::RUN_SECONDS, $worker);
        } finally {
            $lock->release();
        }
    }

    private static function work(int $until, int $worker = 1): void
    {
        $b = DB::table('email_broadcasts')->where('status', 'sending')->orderBy('id')->first();
        if (! $b || ! self::linkReady()) {
            return;
        }

        $fast = (int) $b->per_hour === self::ALL_AT_ONCE;

        // With an hourly limit one worker does it alone, so the limit can never be passed.
        if (! $fast && $worker > 1) {
            return;
        }

        // Spread over the hour, and never more than the hourly limit across all broadcasts.
        $left  = $fast ? PHP_INT_MAX : min((int) ceil($b->per_hour / 60), $b->per_hour - DB::table('email_broadcast_sends')->where('at', '>', now()->subHour())->count());
        $fails = [];

        while ($left > 0 && time() < $until) {
            // Pause and Stop work at once, even in the middle of a run.
            if (DB::table('email_broadcasts')->where('id', $b->id)->value('status') !== 'sending') {
                return;
            }

            $user = self::claim($b);
            if ($user === null) {
                DB::table('email_broadcasts')->where('id', $b->id)->where('status', 'sending')
                    ->update(['status' => 'done', 'problem' => null, 'finished_at' => now(), 'updated_at' => now()]);

                return;
            }
            if ($user === false) {
                continue;   // someone else has this one, or it left the list
            }

            $left--;
            $error = null;

            if (! filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
                self::finish($b->id, $user->id, 'failed');
                continue;
            }

            try {
                self::mail($user->email, (int) $user->id, (string) $user->name, $b);
            } catch (\Throwable $e) {
                $error = self::clean($e->getMessage());
            }

            if ($error === null) {
                $fails = [];
                self::finish($b->id, $user->id, 'sent');
                continue;
            }

            self::finish($b->id, $user->id, 'failed');
            Log::warning('Broadcast email failed', ['broadcast' => $b->id, 'error' => $error]);
            $fails[] = $user->id;

            if (count($fails) >= self::FAILS_TO_PAUSE) {
                self::pauseForMail($b->id, $fails, $error);

                return;
            }
            if ($fast) {
                usleep(500000 * count($fails));   // the service may only want us to slow down for a moment
            }
        }

        // A short run can be all failures too (a slow limit sends only a few each minute).
        if ($fails !== [] && self::streak($b->id) >= self::FAILS_TO_PAUSE) {
            self::pauseForMail($b->id, DB::table('email_broadcast_sends')->where('broadcast_id', $b->id)->orderByDesc('id')->limit(self::FAILS_TO_PAUSE)->where('status', 'failed')->pluck('user_id')->all(), $error ?? '');
        }
    }

    /** The next customer: an object, false (skip and go on), or null when nobody is left. */
    private static function claim(object $b): object|false|null
    {
        // People to try again come first.
        $again = DB::table('email_broadcast_sends')->where('broadcast_id', $b->id)->where('status', 'again')->orderBy('id')->first();
        if ($again) {
            if (! DB::table('email_broadcast_sends')->where('id', $again->id)->where('status', 'again')->update(['status' => 'sending', 'at' => now()])) {
                return false;
            }
            $user = self::query($b->audience)->where('users.id', $again->user_id)->first(['users.id', 'name', 'email']);
            if (! $user) {
                DB::table('email_broadcast_sends')->where('id', $again->id)->update(['status' => 'skipped']);

                return false;
            }

            return $user;
        }

        $from = (int) DB::table('email_broadcasts')->where('id', $b->id)->value('last_user_id');
        $user = self::query($b->audience)->where('users.id', '>', $from)->where('users.id', '<=', $b->max_user_id)
            ->orderBy('users.id')->first(['users.id', 'name', 'email']);
        if (! $user) {
            return null;
        }

        $mine = DB::table('email_broadcast_sends')->insertOrIgnore([
            'broadcast_id' => $b->id, 'user_id' => $user->id, 'status' => 'sending', 'at' => now(),
        ]);
        DB::table('email_broadcasts')->where('id', $b->id)->where('last_user_id', '<', $user->id)->update(['last_user_id' => $user->id]);

        return $mine ? $user : false;
    }

    private static function finish(int $id, int $userId, string $status): void
    {
        DB::table('email_broadcast_sends')->where('broadcast_id', $id)->where('user_id', $userId)->update(['status' => $status]);
        DB::table('email_broadcasts')->where('id', $id)->increment($status, 1, ['updated_at' => now()]);
    }

    private static function streak(int $id): int
    {
        $last = DB::table('email_broadcast_sends')->where('broadcast_id', $id)->whereIn('status', ['sent', 'failed'])->orderByDesc('at')->orderByDesc('id')->limit(self::FAILS_TO_PAUSE)->pluck('status');

        return $last->every(fn ($s) => $s === 'failed') ? $last->count() : 0;
    }

    /** The mail server is refusing us. Wait for the admin, and try these people again afterwards. */
    private static function pauseForMail(int $id, array $userIds, string $error): void
    {
        DB::table('email_broadcasts')->where('id', $id)->where('status', 'sending')->update([
            'status' => 'paused', 'problem' => mb_substr($error ?: 'The mail server refused the emails.', 0, 250), 'updated_at' => now(),
        ]);

        // Finished or stopped in the meantime: these stay "failed", where the admin can see and retry them.
        if (DB::table('email_broadcasts')->where('id', $id)->value('status') !== 'paused') {
            return;
        }

        $n = DB::table('email_broadcast_sends')->where('broadcast_id', $id)->whereIn('user_id', $userIds)->where('status', 'failed')->update(['status' => 'again']);
        DB::table('email_broadcasts')->where('id', $id)->decrement('failed', $n);
    }

    /** Sends one email. $b needs subject, body, button_text and button_url. */
    public static function mail(string $to, int $userId, string $name, object $b): void
    {
        $off     = self::offUrl($userId);
        $subject = self::subject($b->subject, $name);

        Mail::send(['html' => 'emails.broadcast', 'raw' => self::text($b, $name, $off)], self::parts($b, $name, $off), function ($m) use ($to, $subject, $off) {
            $m->to($to)->subject($subject);
            // Gmail and others show their own Unsubscribe button with these.
            $m->getHeaders()->addTextHeader('List-Unsubscribe', '<' . $off . '>');
            $m->getHeaders()->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
        });
    }

    // ═══════════════════════ The message ═══════════════════════

    /** What the email design needs. */
    public static function parts(object $b, string $name, string $off): array
    {
        return [
            'subject' => self::subject($b->subject, $name),
            'html'    => self::html($b->body, $name),
            'button'  => $b->button_text && self::link($b->button_url) ? ['text' => $b->button_text, 'url' => $b->button_url] : null,
            'off'     => $off,
            'app'     => config('app.name', 'Tavinzos'),
            'home'    => url('/'),
        ];
    }

    public static function subject(string $subject, string $name): string
    {
        return trim(preg_replace('/\s+/', ' ', str_replace('{name}', self::firstName($name), $subject)));
    }

    /** Only http and https addresses are ever put in an email. */
    public static function link(?string $url): bool
    {
        return is_string($url) && preg_match('~^https?://[^\s<>"\']+$~i', $url) === 1 && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    /** Plain words to safe HTML: empty line = new paragraph, "- " = list, **bold**, and links. */
    public static function html(string $body, string $name): string
    {
        $words = function (string $s) use ($name) {
            $s = e($s);
            $s = preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $s);
            $s = preg_replace_callback('~https?://(?:(?!&quot;|&\#0?39;|&lt;|&gt;)[^\s<])+~i', function ($m) {
                $end = preg_match('/[.,!?;:)]+$/', $m[0], $t) ? $t[0] : '';
                $url = $end === '' ? $m[0] : substr($m[0], 0, -strlen($end));

                return '<a href="' . $url . '" style="color:#d24417;font-weight:600">' . $url . '</a>' . $end;
            }, $s);

            return str_replace('{name}', e(self::firstName($name)), $s);
        };

        $out = '';
        foreach (preg_split('/\R{2,}/', trim(str_replace("\r\n", "\n", $body))) as $block) {
            $lines = explode("\n", trim($block));
            $list  = array_filter($lines, fn ($l) => str_starts_with(ltrim($l), '- '));

            $out .= count($list) === count($lines)
                ? '<ul style="margin:0 0 16px;padding:0 0 0 20px">' . implode('', array_map(fn ($l) => '<li style="margin:0 0 6px">' . $words(substr(ltrim($l), 2)) . '</li>', $lines)) . '</ul>'
                : '<p style="margin:0 0 16px">' . implode('<br>', array_map($words, $lines)) . '</p>';
        }

        return $out;
    }

    private static function text(object $b, string $name, string $off): string
    {
        $button = $b->button_text && self::link($b->button_url) ? "\n\n" . $b->button_text . ': ' . $b->button_url : '';

        return str_replace(['**', '{name}'], ['', self::firstName($name)], $b->body) . $button
            . "\n\n--\n" . __('You get this because you have an account with us.') . "\n" . __('Stop these emails:') . ' ' . $off;
    }

    /** Customers type their own name, so a link or strange text in it never reaches an email. */
    public static function firstName(string $name): string
    {
        $first = preg_split('/\s+/', trim($name))[0] ?? '';

        return preg_match('/^[\p{L}\p{M}\'’-]{2,20}$/u', $first) ? mb_convert_case($first, MB_CASE_TITLE) : __('there');
    }

    // ═══════════════════════ Unsubscribe ═══════════════════════

    public static function offUrl(int $userId): string
    {
        return self::linkReady() ? route('email.off', [$userId, self::token($userId)]) : url('/');
    }

    public static function token(int $userId): string
    {
        return substr(hash_hmac('sha256', 'email-off|' . $userId, (string) config('app.key')), 0, 32);
    }

    /** Error words for the admin, without anyone's address in them. */
    private static function clean(string $error): string
    {
        return mb_substr(trim(preg_replace(['/[^\s<>"]+@[^\s<>"]+/', '/\s+/'], ['(email)', ' '], $error)), 0, 250);
    }
}