<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientFunds;
use App\Support\GrowApi;
use App\Support\GrowCheck;
use App\Support\GrowShop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class FollowersController extends Controller
{
    public function index(Request $request)
    {
        return view('followers.index', [
            'menu'    => $this->menu(),
            'cats'    => $this->categories(),
            'balance' => (float) $request->user()->wallet_balance,
            'symbol'  => (string) config('services.numbers.currency.symbol', '₦'),
            'orders'  => DB::table('follower_orders')->where('user_id', $request->user()->id)
                ->orderByDesc('id')->limit(20)->get()->map(fn ($o) => $this->present($o)),
        ]);
    }

    /** Packages in one category, or a search through all of them. Cheapest first. */
    public function services(Request $request): JsonResponse
    {
        $data = $request->validate([
            'cat'      => ['nullable', 'string', 'regex:/^[a-f0-9]{12}$/'],
            'platform' => ['nullable', 'string', 'in:' . implode(',', array_keys(GrowApi::PLATFORMS))],
            'q'        => ['nullable', 'string', 'max:60'],
            'refill'   => ['nullable', 'in:0,1'],
        ]);

        return response()->json(['success' => true, 'data' => ['flat' => GrowShop::flat()]
            + $this->packages((string) ($data['cat'] ?? ''), (string) ($data['platform'] ?? ''), trim((string) ($data['q'] ?? '')), (bool) ($data['refill'] ?? false))]);
    }

    /** Shown under the link box before paying. It helps the customer; it never blocks an order. */
    public function check(Request $request): JsonResponse
    {
        $data = $request->validate([
            'platform' => ['required', 'string', 'in:' . implode(',', array_keys(GrowApi::PLATFORMS))],
            'goal'     => ['required', 'string', 'in:' . implode(',', array_keys(GrowApi::GOALS))],
            'link'     => ['required', 'string', 'max:300'],
        ]);

        $link = $this->link($data['link'], $data['platform'], $data['goal']);
        if (! $link) {
            return $this->fail($this->badLink($data['platform'], $data['goal']), 'BAD_LINK');
        }

        return response()->json(['success' => true, 'data' => ['link' => $link] + GrowCheck::look($data['platform'], $data['goal'], $link)]);
    }

    public function purchase(Request $request): JsonResponse
    {
        $data = $request->validate([
            'service'    => ['required', 'string', 'regex:/^[a-f0-9]{12}$/'],
            'link'       => ['required', 'string', 'max:300'],
            'quantity'   => ['required', 'integer', 'min:1', 'max:1000000'],
            'expected'   => ['required', 'integer', 'min:1'],
            'request_id' => ['required', 'string', 'regex:/^[A-Za-z0-9-]{16,40}$/'],
        ]);

        $userId = (int) $request->user()->id;
        $lock   = Cache::lock('grow:buy:' . $userId, 120);

        if (! $lock->get()) {
            return $this->fail(__('An order is already being placed. Please wait a moment.'), 'IN_PROGRESS', 429);
        }

        try {
            // The same tap sent twice (bad network, double click) returns the first order.
            $first = DB::table('follower_orders')->where('user_id', $userId)->where('request_id', $data['request_id'])->first();
            if ($first) {
                return $this->answer($userId, $first);
            }

            $service = GrowApi::services()[$data['service']] ?? null;
            if (! $service) {
                return $this->fail(__('That package is not available right now. Please choose another.'), 'UNAVAILABLE');
            }

            $link = $this->link($data['link'], $service['platform'], $service['goal']);
            if (! $link) {
                return $this->fail($this->badLink($service['platform'], $service['goal']), 'BAD_LINK');
            }

            $quantity = (int) $data['quantity'];
            if ($quantity < $service['min'] || $quantity > $service['max']) {
                return $this->fail(__('Choose between :min and :max for this package.', ['min' => number_format($service['min']), 'max' => number_format($service['max'])]), 'BAD_QUANTITY');
            }

            $total = GrowShop::price($service, $quantity);
            if ($total === null) {
                return $this->fail(__('That package is not available right now. Please choose another.'), 'UNAVAILABLE');
            }

            // Never charge a different amount from the one the customer agreed to.
            if ($total !== (int) $data['expected']) {
                return $this->fail(__('The price has just changed to :p. Please check it and try again.', ['p' => $this->cash($total)]), 'PRICE_CHANGED', 409, [
                    'flat' => GrowShop::flat(),
                    'micro' => GrowShop::micro($service, (float) GrowShop::rate()),
                ]);
            }

            // Two orders of one kind on one link spoil each other's count at the provider.
            // This also stops a second charge after a page reload or from another tab.
            if (DB::table('follower_orders')->where('service', $service['id'])->where('link', $link)->whereIn('status', GrowShop::OPEN)->exists()) {
                return $this->fail(__('There is already an order running for this link. Wait for it to finish, then order again.'), 'RUNNING', 409);
            }

            $balance = (float) DB::table('users')->where('id', $userId)->value('wallet_balance');
            if ($balance < $total) {
                return $this->short($total, $balance);
            }

            try {
                $order = GrowShop::open($userId, $service, $link, $quantity, $total, $data['request_id']);
            } catch (InsufficientFunds $e) {
                return $this->short($total, (float) $e->balance);
            }

            return $this->answer($userId, GrowShop::send($order));
        } finally {
            $lock->release();
        }
    }

    /** Fresh status for the customer's own order. */
    public function status(Request $request, string $ref): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $order  = DB::table('follower_orders')->where('reference', $ref)->where('user_id', $userId)->first();
        abort_unless($order, 404);

        // One provider call a minute per customer, and it covers all their running orders.
        if ($order->status === 'processing' && Cache::add('grow:poll:' . $userId, 1, 60)) {
            GrowShop::sync(DB::table('follower_orders')->where('user_id', $userId)->where('status', 'processing')->orderBy('updated_at')->limit(100)->get());
            $order = GrowShop::find($ref);
        }

        return $this->answer($userId, $order);
    }

    // ─────────────────────────────────────────────────────────

    /** Platforms that have something to sell, and what can be bought for each. */
    private function menu(): array
    {
        $services = GrowShop::rate() ? GrowApi::services() : [];
        $menu     = [];

        foreach (GrowApi::PLATFORMS as $key => [$label, , $hosts]) {
            $goals = array_values(array_intersect(array_keys(GrowApi::GOALS), array_column(array_filter($services, fn ($s) => $s['platform'] === $key), 'goal')));

            if ($goals) {
                $menu[] = ['key' => $key, 'label' => $label, 'hosts' => $hosts, 'goals' => $goals];
            }
        }

        return $menu;
    }

    /** Categories in the provider's order: [code, name, platform, is Nigerian, how many packages]. */
    private function categories(): array
    {
        $cats = [];

        foreach (GrowShop::rate() ? GrowApi::services() : [] as $s) {
            $cats[$s['cat_code']] ??= ['code' => $s['cat_code'], 'name' => $s['cat'], 'platform' => $s['platform'], 'ng' => false, 'n' => 0];
            $cats[$s['cat_code']]['n']++;
            $cats[$s['cat_code']]['ng'] = $cats[$s['cat_code']]['ng'] || $s['ng'];
        }

        return array_values($cats);
    }

    /** @return array{services: array, total: int} The first ones, and how many there are in all. */
    private function packages(string $cat, string $platform, string $q = '', bool $refill = false): array
    {
        $rate  = GrowShop::rate();
        $words = array_slice(array_values(array_filter(preg_split('/\s+/', strtolower($q)), 'strlen')), 0, 6);

        if (! $rate || (! $words && $cat === '')) {
            return ['services' => [], 'total' => 0];
        }

        $list = array_filter(GrowApi::services(), fn ($s) => ($words ? $this->matches($s, $words) : $s['cat_code'] === $cat)
            && (! $refill || $this->hasRefill($s)));

        // In a search, the platform the customer is on comes first.
        usort($list, fn ($a, $b) => [$a['platform'] !== $platform, $a['rate']] <=> [$b['platform'] !== $platform, $b['rate']]);

        return ['total' => count($list), 'services' => array_map(fn ($s) => [
            'code' => $s['code'], 'name' => $s['name'], 'platform' => $s['platform'], 'goal' => $s['goal'], 'cat' => $s['cat_code'],
            'min' => $s['min'], 'max' => $s['max'], 'micro' => GrowShop::micro($s, $rate), 'refill' => $this->hasRefill($s),
        ] + GrowApi::about($s), array_slice($list, 0, $words ? 60 : 200))];
    }

    /** Every word must start a word in the name, the category, the platform or the goal: "tik lik" finds TikTok Likes. */
    private function matches(array $s, array $words): bool
    {
        $also = ['instagram' => 'ig insta', 'facebook' => 'fb', 'youtube' => 'yt', 'twitter' => 'twitter', 'telegram' => 'tg'][$s['platform']] ?? '';
        $goal = $s['goal'] === 'followers' ? (['youtube' => 'subscribers', 'telegram' => 'members'][$s['platform']] ?? 'followers') : $s['goal'];
        $text = strtolower($s['name'] . ' ' . $s['cat'] . ' ' . GrowApi::PLATFORMS[$s['platform']][0] . ' ' . $also . ' ' . $goal);

        foreach ($words as $word) {
            if (! preg_match('/(?<![a-z0-9])' . preg_quote($word, '/') . '/', $text)) {
                return false;
            }
        }

        return true;
    }

    /** A clear "no refill" in the name wins. Otherwise the name or the provider's own yes/no decides. */
    private function hasRefill(array $s): bool
    {
        if (preg_match('/\b(no|non|not|without|0)\b[\s\-:]*refill|refill\s*[:\-]?\s*(no\b|❌)/iu', $s['name'])) {
            return false;
        }

        return ! empty($s['refill']) || preg_match('/refill/i', $s['name']);
    }

    /** A full link on the right website. For followers, "@name" works too on some platforms. */
    private function link(string $value, string $platform, string $goal): ?string
    {
        $value = trim($value);

        if ($goal === 'followers' && preg_match('/^@?([A-Za-z0-9._]{2,30})$/', $value, $m) && ! preg_match('/\.(com|net|me|be|tv|watch)$/i', $value)) {
            $base = ['instagram' => 'https://www.instagram.com/', 'tiktok' => 'https://www.tiktok.com/@', 'twitter' => 'https://x.com/', 'telegram' => 'https://t.me/', 'threads' => 'https://www.threads.net/@'][$platform] ?? null;

            return $base ? $base . $m[1] : null;
        }

        if (! preg_match('~^https?://~i', $value)) {
            $value = 'https://' . $value;
        }

        $host = strtolower((string) parse_url($value, PHP_URL_HOST));
        $path = trim((string) parse_url($value, PHP_URL_PATH), '/');

        if (! filter_var($value, FILTER_VALIDATE_URL) || $path === '' || str_contains($value, '@' . $host)) {
            return null;
        }

        foreach (GrowApi::PLATFORMS[$platform][2] as $allowed) {
            if ($host === $allowed || str_ends_with($host, '.' . $allowed)) {
                return $goal === 'followers' && $platform === 'instagram' ? $this->instagramProfile($value, $path) : $value;
            }
        }

        return null;
    }

    /** Followers go to a profile, not a post. Also drops the "?igsh=..." that the app adds when sharing. */
    private function instagramProfile(string $value, string $path): ?string
    {
        $first = explode('/', $path)[0];

        return match (true) {
            strtolower($first) === 'share'                                                                          => $value,
            in_array(strtolower($first), ['p', 'reel', 'reels', 'tv', 'stories', 'explore', 'accounts', 'direct'], true) => null,
            (bool) preg_match('/^[A-Za-z0-9._]{1,30}$/', $first)                                                    => 'https://www.instagram.com/' . $first,
            default                                                                                                 => null,
        };
    }

    private function badLink(string $platform, string $goal): string
    {
        $name = GrowApi::PLATFORMS[$platform][0];

        return $platform === 'instagram' && $goal === 'followers'
            ? __('Paste the Instagram profile link or @username, not a post.')
            : __('Paste a full :name link.', ['name' => $name]);
    }

    private function answer(int $userId, object $order): JsonResponse
    {
        $balance = (float) DB::table('users')->where('id', $userId)->value('wallet_balance');

        return response()->json(['success' => true, 'data' => [
            'order'   => $this->present($order),
            'message' => $order->status === 'refunded' ? $this->why((string) $order->last_error) : null,
            'balance' => ['amount' => $balance, 'formatted' => $this->cash($balance, 2)],
        ]]);
    }

    private function present(object $o): array
    {
        $done = $o->remains === null ? null : max(0, (int) $o->quantity - (int) $o->remains);

        return [
            'ref'      => $o->reference,
            'name'     => $o->product_name,
            'platform' => $o->platform,
            'goal'     => $o->goal,
            'link'     => (string) preg_replace('~^https?://(www\.)?~i', '', $o->link),
            'quantity' => (int) $o->quantity,
            'percent'  => $o->status === 'delivered' ? 100 : ($done === null ? 0 : (int) floor($done / max(1, (int) $o->quantity) * 100)),
            'total'    => $this->cash((float) $o->total),
            'refunded' => (float) $o->refunded > 0 ? $this->cash((float) $o->refunded) : null,
            'status'   => $o->status,
            'open'     => in_array($o->status, ['new', 'sending', 'processing'], true),
            'at'       => \Illuminate\Support\Carbon::parse($o->created_at)->diffForHumans(),
        ];
    }

    /** Our own words only: the provider's message stays in the database for you. */
    private function why(string $error): string
    {
        return match (true) {
            (bool) preg_match('/active order|already|in progress/i', $error) => __('There is already an order running for this link.'),
            (bool) preg_match('/link|url|private|not found/i', $error)       => __('The link was not accepted. Make sure it is right and the account is public.'),
            default                                                          => __('We could not complete this order. Please try another package.'),
        };
    }

    private function short(float $total, float $have): JsonResponse
    {
        return $this->fail(__('You need :gap more in your wallet.', ['gap' => $this->cash(ceil($total - $have))]), 'INSUFFICIENT_FUNDS');
    }

    private function cash(float $amount, int $decimals = 0): string
    {
        return config('services.numbers.currency.symbol', '₦') . number_format($amount, $decimals);
    }

    private function fail(string $message, string $code, int $http = 422, array $data = []): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message, 'code' => $code, 'data' => $data], $http);
    }
}