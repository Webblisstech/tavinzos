<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Broadcast;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Write one email and send it to many customers. The sending itself is in App\Support\Broadcast. */
class BroadcastController extends Controller
{
    public function index()
    {
        $groups = [];
        foreach (Broadcast::audiences() as $key => [$name, $about]) {
            $groups[] = ['key' => $key, 'name' => $name, 'about' => $about, 'count' => Broadcast::query($key)->count()];
        }

        return view('admin.broadcasts.index', [
            'groups'  => $groups,
            'items'   => DB::table('email_broadcasts')->orderByDesc('id')->limit(30)->get()->map(fn ($b) => $this->present($b)),
            'perHour' => (int) (DB::table('email_broadcasts')->orderByDesc('id')->value('per_hour') ?? Broadcast::ALL_AT_ONCE),
            'maxHour' => Broadcast::MAX_PER_HOUR,
            'offs'    => DB::table('email_unsubscribes')->count(),
            'linkOk'  => Broadcast::linkReady(),
            'lastRun' => Broadcast::lastRun(),
            'me'      => (string) (auth('admin')->user()->email ?? ''),
        ]);
    }

    /** JSON: how the broadcasts are doing now. */
    public function progress()
    {
        return response()->json(['items' => DB::table('email_broadcasts')->orderByDesc('id')->limit(30)->get()->map(fn ($b) => $this->present($b))->values()]);
    }

    /** JSON: the email as customers will see it. */
    public function preview(Request $request)
    {
        $b = $this->message($request, false);

        return response()->json([
            'subject' => Broadcast::subject($b->subject, 'Ada Okafor'),
            'html'    => view('emails.broadcast', Broadcast::parts($b, 'Ada Okafor', '#'))->render(),
        ]);
    }

    /** JSON: send it to one address first. */
    public function test(Request $request)
    {
        $to = $request->validate(['to' => ['required', 'email', 'max:190']])['to'];
        $b  = $this->message($request);

        $key = 'broadcast:tests:' . auth('admin')->id();
        Cache::add($key, 0, 3600);
        if (Cache::increment($key) > 20) {
            return response()->json(['ok' => false, 'message' => __('That is 20 tests in an hour. Try again later.')], 429);
        }

        try {
            // User 0 is nobody, so the unsubscribe link in a test changes no customer.
            Broadcast::mail($to, 0, (string) (auth('admin')->user()->name ?? ''), $b);
        } catch (\Throwable $e) {
            Log::warning('Broadcast test failed', ['error' => $e->getMessage()]);

            return response()->json(['ok' => false, 'message' => __('The mail server refused it. Open System logs to see why.')], 502);
        }

        return response()->json(['ok' => true, 'message' => __('Test sent to :to. Check the spam folder too.', ['to' => $to])]);
    }

    /** JSON: start sending. The page's uid makes a double tap start it once. */
    public function store(Request $request)
    {
        $b    = $this->message($request);
        $data = $request->validate([
            'uid'      => ['required', 'string', 'regex:/^[a-z0-9-]{10,40}$/'],
            'audience' => ['required', 'in:' . implode(',', array_keys(Broadcast::audiences()))],
            'per_hour' => ['required', 'integer', 'min:0', 'max:' . Broadcast::MAX_PER_HOUR],
        ]);

        if (! Broadcast::linkReady()) {
            return response()->json(['ok' => false, 'message' => __('The unsubscribe link is missing. Add the line for routes/api.php first.')], 422);
        }

        $total = Broadcast::query($data['audience'])->count();
        if ($total === 0) {
            return response()->json(['ok' => false, 'message' => __('Nobody is in that group.')], 422);
        }

        try {
            DB::table('email_broadcasts')->insert([
                'uid'         => $data['uid'],
                'subject'     => $b->subject,
                'body'        => $b->body,
                'button_text' => $b->button_text,
                'button_url'  => $b->button_url,
                'audience'    => $data['audience'],
                'status'      => 'sending',
                'per_hour'    => $data['per_hour'],
                'total'       => $total,
                'max_user_id' => (int) Broadcast::query($data['audience'])->max('users.id'),
                'created_by'  => mb_substr((string) (auth('admin')->user()->name ?? ''), 0, 100),
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            // The same tap arrived twice: it has already started.
        }

        return response()->json(['ok' => true]);
    }

    /** Pause, go on, stop, or try the failed ones again. */
    public function state(Request $request, int $id)
    {
        $to = $request->validate(['to' => ['required', 'in:pause,resume,stop,retry']])['to'];
        $b  = fn () => DB::table('email_broadcasts')->where('id', $id);

        $done = match ($to) {
            'pause'  => $b()->where('status', 'sending')->update(['status' => 'paused', 'updated_at' => now()]),
            'resume' => $b()->where('status', 'paused')->update(['status' => 'sending', 'problem' => null, 'updated_at' => now()]),
            'stop'   => $b()->whereIn('status', ['sending', 'paused'])->update(['status' => 'stopped', 'problem' => null, 'finished_at' => now(), 'updated_at' => now()]),
            'retry'  => DB::transaction(function () use ($b, $id) {
                $row = $b()->lockForUpdate()->first();
                if (! $row || $row->status !== 'done') {
                    return 0;
                }
                $n = DB::table('email_broadcast_sends')->where('broadcast_id', $id)->where('status', 'failed')->update(['status' => 'again']);

                return $n ? $b()->update(['status' => 'sending', 'failed' => max(0, $row->failed - $n), 'finished_at' => null, 'updated_at' => now()]) : 0;
            }),
        };

        return back()->with($done ? 'status' : 'error', $done
            ? ['pause' => __('Paused. Nothing more goes out until you press Go on.'), 'resume' => __('Sending again.'), 'stop' => __('Stopped for good.'), 'retry' => __('Trying the failed ones again.')][$to]
            : __('That could not be changed. Reload the page to see how it is now.'));
    }

    /** The words of the email, checked. A preview takes it half written. */
    private function message(Request $request, bool $full = true): object
    {
        $must = $full ? 'required' : 'nullable';
        $data = $request->validate([
            'subject'     => [$must, 'string', 'max:150'],
            'body'        => [$must, 'string', 'max:20000'],
            'button_text' => ['nullable', 'string', 'max:40'],
            'button_url'  => ['nullable', 'string', 'max:500'],
        ]);

        $text = trim((string) ($data['button_text'] ?? ''));
        $url  = trim((string) ($data['button_url'] ?? ''));
        if ($url !== '' && ! preg_match('~^[a-z][a-z0-9+.-]*:~i', $url)) {
            $url = 'https://' . ltrim($url, '/');
        }
        if ($full && ($text !== '' || $url !== '') && ($text === '' || ! Broadcast::link($url))) {
            throw \Illuminate\Validation\ValidationException::withMessages(['button_url' => __('The button needs both words and a link that starts with https://')]);
        }

        return (object) [
            'subject'     => trim(preg_replace('/\s+/', ' ', (string) ($data['subject'] ?? ''))),
            'body'        => trim((string) ($data['body'] ?? '')),
            'button_text' => $text !== '' ? $text : null,
            'button_url'  => Broadcast::link($url) ? $url : null,
        ];
    }

    /** Minutes left. All at once has no fixed speed, so it goes by how many went out in the last 2 minutes. */
    private function minutes(object $b, int $left): ?int
    {
        if ((int) $b->per_hour !== Broadcast::ALL_AT_ONCE) {
            return (int) ceil($left / $b->per_hour * 60);
        }

        $two = DB::table('email_broadcast_sends')->where('broadcast_id', $b->id)->where('at', '>', now()->subMinutes(2))->count();

        return $two ? (int) ceil($left / $two * 2) : null;
    }

    private function present(object $b): array
    {
        $over = in_array($b->status, ['done', 'stopped'], true);
        $did  = $b->sent + $b->failed;
        $left = $over ? 0 : max(0, $b->total - $did);

        return [
            'id' => $b->id, 'subject' => $b->subject, 'status' => $b->status,
            'group' => Broadcast::audiences()[$b->audience][0] ?? $b->audience,
            'total' => (int) $b->total, 'sent' => (int) $b->sent, 'failed' => (int) $b->failed,
            'percent' => $b->status === 'done' ? 100 : ($b->total ? min(100, (int) floor($did / $b->total * 100)) : 0),
            'minutes' => $b->status === 'sending' ? $this->minutes($b, $left) : null,
            'problem' => $b->problem, 'by' => $b->created_by,
            'when' => \Illuminate\Support\Carbon::parse($b->created_at)->format('j M Y, g:i A'),
        ];
    }
}