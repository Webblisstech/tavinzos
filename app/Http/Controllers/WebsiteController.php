<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientFunds;
use App\Support\WebsiteShop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** The shop for ready-made websites, and the ones a customer bought. */
class WebsiteController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('websites.index', [
            'sites'   => DB::table('site_products')->where('active', 1)->orderByDesc('id')->get()->map(fn ($p) => $this->site($p))->filter(fn ($s) => $s['prices'] !== [])->values(),
            'orders'  => DB::table('site_orders')->where('user_id', $user->id)->orderByDesc('id')->limit(100)->get()->map(fn ($o) => $this->order($o)),
            'balance' => (float) $user->wallet_balance,
            'symbol'  => $this->symbol(),
        ]);
    }

    public function purchase(Request $request): JsonResponse
    {
        $data = $request->validate([
            'site'       => ['required', 'integer', 'min:1'],
            'kind'       => ['required', 'in:files,setup'],
            'expected'   => ['required', 'integer', 'min:1'],
            'request_id' => ['required', 'string', 'regex:/^[A-Za-z0-9-]{16,40}$/'],
        ]);
        $details = $data['kind'] === 'setup' ? $this->details($request) : [];
        $userId  = (int) $request->user()->id;

        try {
            $order = WebsiteShop::buy($userId, (int) $data['site'], $data['kind'], (int) $data['expected'], $data['request_id'], $details);
        } catch (InsufficientFunds $e) {
            return $this->fail(__('You need :gap more in your wallet.', ['gap' => $this->cash(ceil((int) $data['expected'] - $e->balance))]), 'INSUFFICIENT_FUNDS');
        }

        return match ($order) {
            'gone'     => $this->fail(__('This website is no longer on sale. You were not charged.'), 'GONE', 409),
            'sold_out' => $this->fail(__('Someone just bought the last one. You were not charged.'), 'SOLD_OUT', 409),
            'price'    => $this->fail(__('The price has just changed. Reload the page to see the new one.'), 'PRICE_CHANGED', 409),
            default    => $this->answer($userId, $order),
        };
    }

    /** Change what we need to know, until the website is online. */
    public function update(Request $request, string $ref): JsonResponse
    {
        $order   = $this->mine($request, $ref);
        $details = $this->details($request);

        if (DB::table('site_orders')->where('id', $order->id)->where('kind', 'setup')->whereIn('status', ['waiting', 'processing'])->update($details + ['updated_at' => now()]) !== 1) {
            return $this->fail(__('This order can no longer be changed.'), 'CLOSED', 409);
        }

        return $this->answer((int) $order->user_id, WebsiteShop::find($ref));
    }

    /** The customer can stop a setup until we have started on it. */
    public function cancel(Request $request, string $ref): JsonResponse
    {
        $order = $this->mine($request, $ref);

        if (! WebsiteShop::refund($ref, ['waiting']) && WebsiteShop::find($ref)->status !== 'refunded') {
            return $this->fail(__('We already started on this one, so it cannot be cancelled here. Please write to support.'), 'STARTED', 409);
        }

        return $this->answer((int) $order->user_id, WebsiteShop::find($ref));
    }

    /** The website files. Only for the customer who paid, and only while the order stands. */
    public function download(Request $request, string $ref)
    {
        $order = $this->mine($request, $ref);
        abort_unless($order->status === 'done', 403);

        $site = DB::table('site_products')->where('id', $order->product_id)->first();
        if (! $site || ! WebsiteShop::hasFile($site)) {
            Log::critical('Websites: a paid file is missing. Upload it again in Admin, Websites.', ['ref' => $ref, 'website' => $order->label]);

            return redirect()->route('websites.index')->with('error', __('This file is not here right now. Please write to support, we will send it to you.'));
        }

        DB::table('site_orders')->where('id', $order->id)->increment('downloads');
        @set_time_limit(0);

        return response()->download(WebsiteShop::path('files', $site->file), $site->slug . '.zip', ['Content-Type' => 'application/zip', 'Cache-Control' => 'no-store, private']);
    }

    /** A picture of a website for sale. */
    public function picture(string $name)
    {
        abort_unless(preg_match('/^[a-z0-9]{24}\.(jpg|png|webp)$/', $name, $m) && is_file($path = WebsiteShop::path('pictures', $name)), 404);

        return response()->file($path, [
            'Content-Type' => ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][$m[1]],
            'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'public, max-age=2592000, immutable',
        ]);
    }

    // ─────────────────────────────────────────────────────────

    private function mine(Request $request, string $ref): object
    {
        $order = DB::table('site_orders')->where('reference', $ref)->where('user_id', $request->user()->id)->first();
        abort_unless($order, 404);

        return $order;
    }

    private function details(Request $request): array
    {
        $d = $request->validate([
            'business' => ['required', 'string', 'max:80'],
            'contact'  => ['required', 'string', 'max:80'],
            'domain'   => ['nullable', 'string', 'max:120'],
            'notes'    => ['nullable', 'string', 'max:2000'],
        ], [
            'business.required' => __('Type the name for the website.'),
            'contact.required'  => __('Type a WhatsApp number or email, so we can reach you.'),
        ]);

        return ['business' => $d['business'], 'contact' => $d['contact'], 'domain' => $d['domain'] ?? null, 'notes' => $d['notes'] ?? null];
    }

    /** What the page may know about a website. Never where its file is. */
    private function site(object $p): array
    {
        $left   = WebsiteShop::left($p);
        $prices = array_filter(['files' => WebsiteShop::price($p, 'files'), 'setup' => WebsiteShop::price($p, 'setup')]);

        return [
            'id'       => (int) $p->id,
            'slug'     => $p->slug,
            'name'     => $p->name,
            'category' => $p->category,
            'short'    => (string) $p->short,
            'about'    => (string) $p->about,
            'includes' => array_values(array_filter(array_map('trim', explode("\n", (string) $p->includes)))),
            'demo'     => $p->demo_url,
            'pictures' => array_map(fn ($n) => route('websites.picture', $n), json_decode((string) $p->pictures, true) ?: []),
            'prices'   => $prices,
            'days'     => (int) $p->setup_days,
            'left'     => $left,
            'size'     => WebsiteShop::hasFile($p) ? round($p->file_size / 1048576, 1) : null,
        ];
    }

    private function order(object $o): array
    {
        $file = $o->status === 'done' && ($p = DB::table('site_products')->where('id', $o->product_id)->first()) && WebsiteShop::hasFile($p);

        return [
            'ref'      => $o->reference,
            'site'     => (int) $o->product_id,
            'name'     => $o->label,
            'kind'     => $o->kind,
            'status'   => $o->status,
            'total'    => $this->cash((float) $o->total),
            'at'       => Carbon::parse($o->created_at)->format('j M Y'),
            'days'     => (int) $o->setup_days,
            'live'     => $o->live_url,
            'reply'    => $o->reply,
            'download' => $file ? route('websites.download', $o->reference) : null,
            'details'  => $o->kind === 'setup' ? ['business' => (string) $o->business, 'domain' => (string) $o->domain, 'contact' => (string) $o->contact, 'notes' => (string) $o->notes] : null,
        ];
    }

    private function answer(int $userId, object $order): JsonResponse
    {
        $balance = (float) DB::table('users')->where('id', $userId)->value('wallet_balance');

        return response()->json(['success' => true, 'data' => ['order' => $this->order($order), 'balance' => ['amount' => $balance, 'formatted' => $this->cash($balance, 2)]]]);
    }

    private function symbol(): string
    {
        return (string) config('services.numbers.currency.symbol', '₦');
    }

    private function cash(float $amount, int $decimals = 0): string
    {
        return $this->symbol() . number_format($amount, $decimals);
    }

    private function fail(string $message, string $code, int $http = 422): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message, 'code' => $code], $http);
    }
}