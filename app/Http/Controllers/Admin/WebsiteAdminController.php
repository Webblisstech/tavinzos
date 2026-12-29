<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\WebsiteShop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** Add websites to sell, and look after the orders. */
class WebsiteAdminController extends Controller
{
    private const MAX_FILE = 2147483648;   // 2 GB

    public function index()
    {
        $sold = DB::table('site_orders')->where('status', '!=', 'refunded')->selectRaw('product_id, COUNT(*) AS n, SUM(total) AS t')->groupBy('product_id')->get()->keyBy('product_id');

        return view('admin.websites.index', [
            'sites'  => DB::table('site_products')->orderByDesc('id')->get()->map(fn ($p) => $this->site($p, $sold[$p->id] ?? null)),
            'orders' => DB::table('site_orders as o')->leftJoin('users as u', 'u.id', '=', 'o.user_id')
                ->orderByRaw("CASE o.status WHEN 'waiting' THEN 0 WHEN 'processing' THEN 1 ELSE 2 END")->orderByDesc('o.id')->limit(200)
                ->get(['o.*', 'u.name as user_name', 'u.email as user_email'])->map(fn ($o) => $this->line($o)),
            'stats'  => [
                'open'  => DB::table('site_orders')->whereIn('status', ['waiting', 'processing'])->count(),
                'sold'  => (int) $sold->sum('n'),
                'money' => $this->cash((float) $sold->sum('t')),
            ],
            'symbol' => $this->symbol(),
            // Files go up in small pieces, so your hosting's upload limit does not matter.
            'piece'  => (int) max(65536, min(4194304, UploadedFile::getMaxFilesize() * 0.8)),
        ]);
    }

    /** Add a website or change one. */
    public function save(Request $request): JsonResponse
    {
        $d = $request->validate([
            'id'          => ['nullable', 'integer', 'min:1'],
            'name'        => ['required', 'string', 'max:80'],
            'category'    => ['required', 'string', 'max:40'],
            'short'       => ['nullable', 'string', 'max:140'],
            'about'       => ['nullable', 'string', 'max:5000'],
            'includes'    => ['nullable', 'string', 'max:3000'],
            'demo_url'    => ['nullable', 'string', 'max:300', 'url:https'],
            'pictures'    => ['present', 'array', 'max:6'],
            'pictures.*'  => ['string', 'distinct', 'regex:/^[a-z0-9]{24}\.(jpg|png|webp)$/'],
            'file_price'  => ['nullable', 'integer', 'between:1,100000000'],
            'setup_price' => ['nullable', 'integer', 'between:1,100000000'],
            'setup_days'  => ['nullable', 'integer', 'between:1,90'],
            'stock'       => ['nullable', 'integer', 'between:1,100000'],
            'file'        => ['nullable', 'string', 'regex:/^[a-z0-9]{24}\.zip$/'],
            'file_name'   => ['nullable', 'string', 'max:150'],
            'active'      => ['required', 'boolean'],
        ], [
            'demo_url.url' => __('The demo address must start with https://'),
        ]);

        $old = empty($d['id']) ? null : DB::table('site_products')->where('id', $d['id'])->first();
        abort_if(! empty($d['id']) && ! $old, 404);

        foreach ($d['pictures'] as $name) {
            if (! is_file(WebsiteShop::path('pictures', $name))) {
                return $this->no(__('A picture is missing. Please add it again.'));
            }
        }
        if (! empty($d['file']) && ! is_file(WebsiteShop::path('files', $d['file']))) {
            return $this->no(__('The website file is missing. Please upload it again.'));
        }

        // Not on sale until it has all that a customer needs.
        if ($d['active']) {
            $why = match (true) {
                $d['pictures'] === []                                    => __('Add at least one picture before you put it on sale.'),
                empty($d['file_price']) && empty($d['setup_price'])      => __('Type a price before you put it on sale.'),
                ! empty($d['file_price']) && empty($d['file'])           => __('Upload the website file, or leave the price for the files empty.'),
                default                                                  => null,
            };
            if ($why) {
                return $this->no($why);
            }
        }

        // Customers who paid must always be able to download.
        if ($old && $old->file && empty($d['file']) && DB::table('site_orders')->where('product_id', $old->id)->where('status', '!=', 'refunded')->exists()) {
            return $this->no(__('Customers already bought this one, so it needs its file. Upload a new one to replace it.'));
        }

        $row = [
            'name' => $d['name'], 'category' => $d['category'], 'short' => $d['short'] ?? null, 'about' => $d['about'] ?? null, 'includes' => $d['includes'] ?? null,
            'demo_url' => $d['demo_url'] ?? null, 'pictures' => json_encode(array_values($d['pictures'])), 'file_price' => $d['file_price'] ?? null,
            'setup_price' => $d['setup_price'] ?? null, 'setup_days' => $d['setup_days'] ?? 3, 'stock' => $d['stock'] ?? null,
            'file' => $d['file'] ?? null, 'file_name' => empty($d['file']) ? null : ($d['file_name'] ?? 'website.zip'),
            'file_size' => empty($d['file']) ? 0 : filesize(WebsiteShop::path('files', $d['file'])), 'active' => $d['active'], 'updated_at' => now(),
        ];

        if ($old) {
            DB::table('site_products')->where('id', $old->id)->update($row);
        } else {
            $base = Str::limit(Str::slug($d['name']) ?: 'website', 80, '');
            for ($slug = $base, $n = 2; DB::table('site_products')->where('slug', $slug)->exists(); $n++) {
                $slug = "$base-$n";
            }
            DB::table('site_products')->insert($row + ['slug' => $slug, 'created_at' => now()]);
        }
        $this->sweep();

        return response()->json(['ok' => true]);
    }

    /** On sale or hidden. */
    public function toggle(int $id): JsonResponse
    {
        $p = DB::table('site_products')->where('id', $id)->first();
        abort_unless($p, 404);

        if (! $p->active && (WebsiteShop::price($p, 'files') === null && WebsiteShop::price($p, 'setup') === null || ! json_decode((string) $p->pictures, true))) {
            return $this->no(__('Open it and add a picture, a price and its file first.'));
        }
        DB::table('site_products')->where('id', $id)->update(['active' => ! $p->active, 'updated_at' => now()]);

        return response()->json(['ok' => true, 'active' => ! $p->active]);
    }

    /** Removes a website nobody has bought. Sold ones can only be hidden. */
    public function remove(int $id): JsonResponse
    {
        $gone = DB::transaction(function () use ($id) {
            DB::table('site_products')->where('id', $id)->lockForUpdate()->first();

            return ! DB::table('site_orders')->where('product_id', $id)->exists() && DB::table('site_products')->where('id', $id)->delete();
        });

        return $gone ? response()->json(['ok' => true]) : $this->no(__('Customers bought this one, so it cannot be deleted. Hide it instead.'));
    }

    // ═════════════════════════ Files ═════════════════════════

    public function picture(Request $request): JsonResponse
    {
        $file = $request->validate(['picture' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192']])['picture'];
        $name = Str::lower(Str::random(24)) . '.' . ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$file->getMimeType()];
        $file->move(WebsiteShop::path('pictures'), $name);

        return response()->json(['ok' => true, 'name' => $name, 'url' => route('websites.picture', $name)]);
    }

    /** One piece of a website file. The answer says how much has arrived, so a cut connection can go on from there. */
    public function upload(Request $request): JsonResponse
    {
        $d = $request->validate([
            'uid'   => ['required', 'regex:/^[a-z0-9]{24}$/'],
            'at'    => ['required', 'integer', 'min:0'],
            'total' => ['required', 'integer', 'between:22,' . self::MAX_FILE],
            'piece' => ['required', 'file'],
        ]);
        $part = WebsiteShop::path('parts', $d['uid']);
        $out  = @fopen($part, 'c+b');
        if (! $out || ! flock($out, LOCK_EX)) {
            return $this->no(__('Your server could not save the file. Check that the storage folder can be written to and has space.'), 500);
        }

        $have = fstat($out)['size'];
        if ($have === (int) $d['at'] && $have + $d['piece']->getSize() <= (int) $d['total']) {
            fseek($out, 0, SEEK_END);
            $in    = fopen($d['piece']->getRealPath(), 'rb');
            $wrote = stream_copy_to_stream($in, $out);
            fclose($in);
            if ($wrote !== $d['piece']->getSize()) {
                ftruncate($out, $have);
                fclose($out);

                return $this->no(__('Your server ran out of space. Free some space and try again.'), 507);
            }
            $have += $wrote;
        }
        rewind($out);
        $start = fread($out, 4);
        fclose($out);

        if ($start !== "PK\x03\x04") {
            @unlink($part);

            return $this->no(__('That is not a .zip file. Put the website in a zip and try again.'));
        }
        if ($have < (int) $d['total']) {
            return response()->json(['ok' => true, 'at' => $have]);
        }

        $name = $d['uid'] . '.zip';
        rename($part, WebsiteShop::path('files', $name));

        return response()->json(['ok' => true, 'at' => $have, 'file' => $name]);
    }

    /** Deletes uploads that no website uses, a day after they came. */
    private function sweep(): void
    {
        $rows = DB::table('site_products')->get(['file', 'pictures']);
        $used = array_flip([...$rows->pluck('file')->filter()->all(), ...$rows->flatMap(fn ($p) => json_decode((string) $p->pictures, true) ?: [])->all()]);

        foreach (['files', 'pictures', 'parts'] as $folder) {
            foreach (glob(WebsiteShop::path($folder) . '/*') ?: [] as $f) {
                if (! isset($used[basename($f)]) && filemtime($f) < time() - 86400) {
                    @unlink($f);
                }
            }
        }
    }

    // ═════════════════════════ Orders ═════════════════════════

    public function order(Request $request, string $ref): JsonResponse
    {
        $d = $request->validate([
            'to'    => ['required', 'in:start,finish,refund,reply'],
            'live'  => ['required_if:to,finish', 'nullable', 'string', 'max:300', 'url:http,https'],
            'reply' => ['nullable', 'string', 'max:1000'],
        ], ['live.required_if' => __('Type the address of the finished website.'), 'live.url' => __('The address must start with https://')]);

        $o = WebsiteShop::find($ref);
        abort_unless($o, 404);
        $reply = $d['reply'] ?? null;

        $done = match ($d['to']) {
            'start'  => DB::table('site_orders')->where('id', $o->id)->where('status', 'waiting')->update(['status' => 'processing', 'reply' => $reply, 'updated_at' => now()]) === 1,
            'reply'  => DB::table('site_orders')->where('id', $o->id)->update(['reply' => $reply, 'updated_at' => now()]) === 1,
            'finish' => WebsiteShop::finish($o, $d['live'], $reply),
            'refund' => WebsiteShop::refund($ref, ['waiting', 'processing', 'done'], $reply),
        };
        if (! $done) {
            return $this->no(__('That order has changed. Reload the page to see how it is now.'), 409);
        }

        $told = $d['to'] === 'finish' ? $this->tell($o, $d['live']) : true;

        return response()->json(['ok' => true, 'told' => $told]);
    }

    /** Emails the customer that the website is online. The order is finished even when the email fails. */
    private function tell(object $o, string $live): bool
    {
        try {
            $user = DB::table('users')->where('id', $o->user_id)->first(['name', 'email']);
            Mail::raw(__("Hi :name,\n\nYour website is online: :url\n\nOpen My websites to see your order: :page\n\n:app", [
                'name' => Str::before((string) $user->name, ' ') ?: __('there'), 'url' => $live, 'page' => route('websites.index'), 'app' => config('app.name'),
            ]), fn ($m) => $m->to($user->email)->subject(__('Your website is online')));

            return true;
        } catch (\Throwable $e) {
            Log::warning('Websites: the "online" email was not sent', ['ref' => $o->reference, 'error' => $e->getMessage()]);

            return false;
        }
    }

    // ─────────────────────────────────────────────────────────

    private function site(object $p, ?object $sold): array
    {
        $pictures = json_decode((string) $p->pictures, true) ?: [];

        return [
            'id' => (int) $p->id, 'name' => $p->name, 'category' => $p->category, 'short' => (string) $p->short, 'about' => (string) $p->about, 'includes' => (string) $p->includes,
            'demo_url' => (string) $p->demo_url, 'pictures' => array_map(fn ($n) => ['name' => $n, 'url' => route('websites.picture', $n)], $pictures),
            'file_price' => $p->file_price, 'setup_price' => $p->setup_price, 'setup_days' => (int) $p->setup_days, 'stock' => $p->stock,
            'file' => $p->file, 'file_name' => $p->file_name, 'file_size' => (int) $p->file_size, 'lost' => $p->file && ! WebsiteShop::hasFile($p),
            'active' => (bool) $p->active, 'sold' => (int) ($sold->n ?? 0), 'money' => $this->cash((float) ($sold->t ?? 0)),
        ];
    }

    private function line(object $o): array
    {
        return [
            'ref' => $o->reference, 'name' => $o->label, 'kind' => $o->kind, 'status' => $o->status, 'total' => $this->cash((float) $o->total),
            'user' => $o->user_name ?: __('No name'), 'email' => (string) $o->user_email, 'at' => Carbon::parse($o->created_at)->format('j M, H:i'),
            'business' => (string) $o->business, 'domain' => (string) $o->domain, 'contact' => (string) $o->contact, 'notes' => (string) $o->notes,
            'reply' => (string) $o->reply, 'live' => (string) $o->live_url, 'downloads' => (int) $o->downloads,
            'late' => in_array($o->status, ['waiting', 'processing'], true) && Carbon::parse($o->created_at)->addDays((int) $o->setup_days)->isPast(),
        ];
    }

    private function cash(float $amount): string
    {
        return $this->symbol() . number_format($amount);
    }

    private function symbol(): string
    {
        return (string) config('services.numbers.currency.symbol', '₦');
    }

    private function no(string $message, int $http = 422): JsonResponse
    {
        return response()->json(['ok' => false, 'message' => $message], $http);
    }
}