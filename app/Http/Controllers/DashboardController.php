<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Everything on the dashboard is counted from the customer's real orders and
 * wallet. Nothing is estimated: if a figure has no data behind it yet, the view
 * shows an empty state rather than a plausible-looking number.
 */
class DashboardController extends Controller
{
    /** Every shop: money column, statuses that count as received, refund column. */
    private const SHOPS = [
        'verifications'   => ['price', ['completed'], null],
        'log_orders'      => ['total', ['delivered'], null],
        'telegram_orders' => ['total', ['delivered', 'partial'], 'refunded'],
        'follower_orders' => ['total', ['delivered', 'partial'], 'refunded'],
        'play_orders'     => ['total', ['done'], null],
        'proxy_orders'    => ['total', ['done'], null],
    ];

    public function __invoke(Request $request)
    {
        $userId = $request->user()->id;
        $weekAgo = now()->subDays(7);
        $dayAgo  = now()->subDay();

        // ── The week's totals, from every shop ───────────────────────
        // "Spend" counts only value the customer actually received. Cancelled,
        // refunded and unfinished orders don't count, and part refunds come off.
        [$spend, $orders] = $this->week($userId, $weekAgo);

        // ── Delivery in the last 24h ─────────────────────────────────
        $day = DB::table('verifications')
            ->where('user_id', $userId)
            ->where('created_at', '>=', $dayAgo)
            ->selectRaw("SUM(status = 'completed') AS done")
            ->selectRaw("SUM(status = 'cancelled') AS failed")
            ->first();

        $done     = (int) ($day->done ?? 0);
        $failed   = (int) ($day->failed ?? 0);
        $settled  = $done + $failed;

        // ── Live counts ──────────────────────────────────────────────
        $active = (int) DB::table('verifications')
            ->where('user_id', $userId)
            ->where('status', 'waiting')
            ->count();

        // Account (log) purchases this week, if that feature is migrated.
        $accountsBought = $this->has('log_orders')
            ? (int) DB::table('log_orders')
                ->where('user_id', $userId)
                ->where('created_at', '>=', $weekAgo)
                ->where('status', 'delivered')
                ->sum('quantity')
            : 0;

        // Money added this week (settled top-ups).
        $deposited = (float) DB::table('wallet_transactions')
            ->where('user_id', $userId)
            ->where('type', 'topup')
            ->when(
                DB::getSchemaBuilder()->hasColumn('wallet_transactions', 'status'),
                fn ($q) => $q->where('status', 'settled')
            )
            ->where('created_at', '>=', $weekAgo)
            ->sum('amount');

        return view('dashboard', [
            'banners'  => $this->has('banners')
                ? DB::table('banners')->where('active', true)->orderBy('sort')->orderByDesc('id')->get()
                : collect(),
            'balance'  => $this->money((float) $request->user()->wallet_balance),
            'active'   => $active,
            'ceiling'  => (int) $this->setting('numbers.max_active_per_user', 10),

            // null, not 0 — "no orders yet" and "0% delivered" are different
            // things and the view says so.
            'rate'     => $settled ? round($done / $settled * 100, 1) : null,
            'trend'    => $this->trend($userId),

            'spend'     => $this->money($spend),
            'orders'    => $orders,
            'average'   => $this->money($orders ? $spend / $orders : 0),
            'accounts'  => $accountsBought,
            'deposited' => $this->money($deposited),

            'live'     => $this->live($userId),
            'top'      => $this->topServices($userId, $weekAgo),
            'ledger'   => $this->ledger($userId),
            'recentOrders' => $this->recentOrders($userId),
            'name'     => $request->user()->name,
            'rank'     => $this->rank($userId),
        ]);
    }

    private array $tables = [];

    private function has(string $table): bool
    {
        return $this->tables[$table] ??= DB::getSchemaBuilder()->hasTable($table);
    }

    /** @return array{0: float, 1: int} money spent and orders received */
    private function week(int $userId, $since): array
    {
        $spend = 0.0;
        $orders = 0;

        foreach (self::SHOPS as $table => [$money, $statuses, $back]) {
            if (! $this->has($table)) {
                continue;
            }
            $row = DB::table($table)
                ->where('user_id', $userId)
                ->where('created_at', '>=', $since)
                ->whereIn('status', $statuses)
                ->selectRaw('COUNT(*) AS n')
                ->selectRaw('COALESCE(SUM(' . $money . ($back ? " - COALESCE($back, 0)" : '') . '), 0) AS spent')
                ->first();

            $spend  += (float) $row->spent;
            $orders += (int) $row->n;
        }

        return [$spend, $orders];
    }

    /**
     * Deposit leaderboard: the customer's own place and the top 3, by total
     * settled top-ups. The place is null when they have not deposited yet.
     */
    private function rank(int $userId): array
    {
        $hasStatus = DB::getSchemaBuilder()->hasColumn('wallet_transactions', 'status');

        $totals = fn () => DB::table('wallet_transactions')
            ->where('type', 'topup')
            ->when($hasStatus, fn ($q) => $q->where('status', 'settled'))
            ->select('user_id')
            ->selectRaw('SUM(amount) AS deposited')
            ->groupBy('user_id');

        $mine  = (float) ($totals()->where('user_id', $userId)->first()->deposited ?? 0);
        $first = $totals()->orderByDesc('deposited')->orderBy('user_id')->limit(3)->get();
        $names = DB::table('users')->whereIn('id', $first->pluck('user_id')->all())->pluck('name', 'id');

        // Same order as the top 3: more money first, then the older account.
        $position = $mine > 0
            ? 1 + DB::query()->fromSub($totals(), 't')
                ->where(fn ($q) => $q->where('deposited', '>', $mine)
                    ->orWhere(fn ($w) => $w->where('deposited', $mine)->where('user_id', '<', $userId)))
                ->count()
            : null;

        return [
            'position'  => $position,
            'deposited' => $this->money($mine),
            'podium'    => $first->values()->map(fn ($r, $i) => [
                'position'  => $i + 1,
                'name'      => $this->hideName($names[$r->user_id] ?? null),
                'deposited' => $this->money((float) $r->deposited),
                'is_you'    => (int) $r->user_id === $userId,
            ]),
        ];
    }

    /** Other customers must not see who somebody is: "Tunde Bello" becomes "Tun***". */
    private function hideName(?string $name): string
    {
        $first = preg_split('/[\s@]+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY)[0] ?? '';

        return $first === '' ? __('Customer') : mb_substr($first, 0, mb_strlen($first) > 3 ? 3 : 1) . '***';
    }

    /** Daily delivery rate for the last 7 days, oldest first, as 0–100. */
    private function trend(int $userId): array
    {
        // The rate is aliased in the SELECT: pluck() reads a column name off
        // each row, so it cannot take a raw expression.
        $rows = DB::table('verifications')
            ->where('user_id', $userId)
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->whereIn('status', ['completed', 'cancelled'])
            ->selectRaw('DATE(created_at) AS day')
            ->selectRaw("ROUND(SUM(status = 'completed') / COUNT(*) * 100) AS rate")
            ->groupBy('day')
            ->pluck('rate', 'day')
            ->all();

        $out = [];

        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i)->toDateString();
            $out[] = (int) ($rows[$day] ?? 0);
        }

        return $out;
    }

    /** Numbers still waiting, newest first. */
    private function live(int $userId)
    {
        return DB::table('verifications')
            ->where('user_id', $userId)
            ->whereIn('status', ['waiting', 'completed'])
            ->where('created_at', '>=', now()->subDay())
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn ($r) => [
                'ref'     => $r->reference,
                'number'  => $r->phone_number,
                'service' => $r->service,
                'country' => $r->country,
                'status'  => ucfirst($r->status),
                'code'    => $r->code,
                'since'   => $r->purchased_at ?? $r->created_at,
            ]);
    }

    /** What this customer buys most this week, from every service. Refunded orders don't count. */
    private function topServices(int $userId, $since)
    {
        $all = collect();
        $add = function (string $table, string $columns, callable $name, string $money, array $groups) use ($userId, $since, $all) {
            if (! $this->has($table)) {
                return;
            }
            DB::table($table)
                ->where('user_id', $userId)
                ->where('created_at', '>=', $since)
                ->whereIn('status', self::SHOPS[$table][1])
                ->selectRaw("$columns, COUNT(*) AS n, COALESCE(SUM($money), 0) AS spend")
                ->groupBy(...$groups)
                ->get()
                ->each(fn ($r) => $all->push(['service' => $name($r), 'n' => (int) $r->n, 'spend' => (float) $r->spend]));
        };

        $add('verifications', 'service', fn ($r) => $r->service ?: __('Number'), 'price', ['service']);
        $add('follower_orders', 'platform, goal', fn ($r) => $this->platform((string) $r->platform) . ' ' . $r->goal, 'total - COALESCE(refunded, 0)', ['platform', 'goal']);
        $add('telegram_orders', 'product_name', fn ($r) => str_contains((string) $r->product_name, 'Premium') ? 'Telegram Premium' : 'Telegram Stars', 'total - COALESCE(refunded, 0)', ['product_name']);
        $add('play_orders', 'tool', fn ($r) => $this->tool((string) $r->tool), 'total', ['tool']);

        $add('proxy_orders', 'user_id', fn () => __('Proxies'), 'total', ['user_id']);

        return $all->groupBy('service')
            ->map(fn ($rows, $service) => [
                'service' => (string) $service,
                'count'   => $rows->sum('n'),
                'spend'   => $this->money((float) $rows->sum('spend')),
            ])
            ->sortByDesc(fn ($r) => [$r['count'], $r['spend']['amount']])
            ->take(5)
            ->values();
    }

    /** The last few orders from every shop, newest first. Never reads delivered logins. */
    private function recentOrders(int $userId)
    {
        $rows = collect();
        $add  = function (string $table, array $columns, callable $shape) use ($userId, $rows) {
            if (! $this->has($table)) {
                return;
            }
            DB::table($table)->where('user_id', $userId)->orderByDesc('id')->limit(5)
                ->get([...$columns, 'status', 'created_at', self::SHOPS[$table][0] . ' as paid'])
                ->each(fn ($o) => $rows->push($shape($o) + $this->state((string) $o->status) + [
                    'amount' => $this->format((float) $o->paid),
                    'at'     => $o->created_at,
                ]));
        };

        $add('verifications', ['service', 'phone_number', 'country'], fn ($o) => [
            'tab' => 'numbers', 'title' => $o->service ?: __('Number'), 'sub' => $o->phone_number ?: $o->country, 'logo' => $o->service, 'icon' => 'phone',
        ]);
        $add('log_orders', ['product_name', 'quantity'], fn ($o) => [
            'tab' => 'accounts', 'title' => $o->product_name, 'sub' => $o->quantity . '×', 'logo' => $o->product_name, 'icon' => 'bag',
        ]);
        $add('telegram_orders', ['product_name', 'recipient'], fn ($o) => [
            'tab' => 'telegram', 'title' => $o->product_name, 'sub' => $o->recipient, 'logo' => 'telegram', 'icon' => 'box',
        ]);
        $add('follower_orders', ['platform', 'goal', 'quantity'], fn ($o) => [
            'tab' => 'followers', 'title' => number_format((int) $o->quantity) . ' ' . $this->platform((string) $o->platform) . ' ' . $o->goal, 'sub' => null, 'logo' => $o->platform, 'icon' => 'box',
        ]);
        $add('play_orders', ['tool'], fn ($o) => [
            'tab' => 'playground', 'title' => $this->tool((string) $o->tool), 'sub' => __('Playground'), 'logo' => null, 'icon' => 'spark',
        ]);

        $add('proxy_orders', ['label', 'plan', 'quantity'], fn ($o) => [
            'tab' => 'proxies', 'title' => ((int) $o->quantity > 1 ? $o->quantity . ' × ' : '') . $o->label, 'sub' => $o->plan, 'logo' => null, 'icon' => 'server',
        ]);

        return $rows->sortByDesc('at')->take(5)->values();
    }

    private function platform(string $key): string
    {
        return ['tiktok' => 'TikTok', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'twitter' => 'X'][$key] ?? ucfirst($key);
    }

    private function tool(string $tool): string
    {
        return match (str_replace('_hd', '', $tool)) {
            'image'      => __('Picture'),
            'video'      => __('Video'),
            'background' => __('Background removed'),
            'voice'      => __('Voice'),
            default      => __('Playground'),
        };
    }

    /** The same status words as the Orders page. "tone" is ok, wait or off. */
    private function state(string $status): array
    {
        [$tone, $label] = match (strtolower($status)) {
            'completed'             => ['ok', __('Completed')],
            'delivered'             => ['ok', __('Delivered')],
            'done'                  => ['ok', __('Ready')],
            'partial'               => ['ok', __('Partly delivered')],
            'waiting'               => ['wait', __('Waiting')],
            'review'                => ['wait', __('Checking')],
            'new', 'pending', 'sending',
            'processing'            => ['wait', __('In progress')],
            'cancelled', 'canceled' => ['off', __('Cancelled')],
            'refunded'              => ['off', __('Refunded')],
            default                 => ['off', ucfirst($status)],
        };

        return ['tone' => $tone, 'status' => $label];
    }

    private function ledger(int $userId)
    {
        return DB::table('wallet_transactions')
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn ($r) => [
                'reference' => $r->reference,
                'type'      => $r->type,
                'note'      => $r->note ?? null,
                'settled'   => strtolower($r->status ?? 'settled') === 'settled',
                'status'    => ucfirst($r->status ?? 'settled'),
                'amount'    => (float) $r->amount,
                'formatted' => ($r->amount < 0 ? '−' : '+') . $this->format(abs((float) $r->amount)),
                'at'        => $r->created_at,
            ]);
    }

    // ── Shared with NumberController ─────────────────────────────────
    // Deliberately duplicated rather than extracted: two small readers are
    // easier to follow than an abstraction that exists for eight lines.

    private ?array $settingsCache = null;

    private function setting(string $key, mixed $default = null): mixed
    {
        if ($this->settingsCache === null) {
            $this->settingsCache = Cache::remember('settings', 300, function () {
                try {
                    return DB::table('settings')
                        ->get(['key', 'value', 'type'])
                        ->mapWithKeys(fn ($row) => [$row->key => match ($row->type) {
                            'int'   => (int) $row->value,
                            'float' => (float) $row->value,
                            'bool'  => filter_var($row->value, FILTER_VALIDATE_BOOL),
                            default => $row->value,
                        }])
                        ->all();
                } catch (\Throwable) {
                    return [];
                }
            });
        }

        return $this->settingsCache[$key] ?? $default ?? config('services.' . $key);
    }

    private function format(float $amount): string
    {
        return $this->setting('numbers.currency.symbol')
            . number_format($amount, (int) $this->setting('numbers.currency.decimals'));
    }

    private function money(float $amount): array
    {
        return ['amount' => $amount, 'formatted' => $this->format($amount)];
    }
}