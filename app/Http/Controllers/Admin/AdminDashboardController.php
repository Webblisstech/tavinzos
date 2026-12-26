<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Admin dashboard: sales from every shop, customers, wallet money, what needs
 * attention and the latest activity.
 *
 * "Sales" is money for things customers really received. Cancelled, refunded and
 * unfinished orders do not count, and part refunds come off.
 */
class AdminDashboardController extends Controller
{
    /** Every shop: name, money column, statuses that count as received, refund column. */
    private const SHOPS = [
        'verifications'   => ['Numbers', 'price', ['completed'], null],
        'log_orders'      => ['Accounts', 'total', ['delivered'], null],
        'follower_orders' => ['Followers', 'total', ['delivered', 'partial'], 'refunded'],
        'telegram_orders' => ['Telegram', 'total', ['delivered', 'partial'], 'refunded'],
        'play_orders'     => ['Playground', 'total', ['done'], null],
        'proxy_orders'    => ['Proxies', 'total', ['done'], null],
    ];

    /** How many days the chart can show. */
    private const DAYS = 30;

    public function __invoke(Request $request)
    {
        $today     = today();
        $yesterday = $today->copy()->subDay();
        $month     = $today->copy()->startOfMonth();

        [$days, $sold] = $this->sales($today);

        $topups = fn ($from, $to = null) => (float) DB::table('wallet_transactions')
            ->where('type', 'topup')
            ->when($this->column('wallet_transactions', 'status'), fn ($q) => $q->where('status', 'settled'))
            ->where('created_at', '>=', $from)
            ->when($to, fn ($q) => $q->where('created_at', '<', $to))
            ->sum('amount');

        $placed = $this->placed($yesterday, $today);

        return view('admin.dashboard', [
            'stats' => [
                'sales_today'     => $this->money($days[self::DAYS - 1]['total']),
                'sales_yesterday' => $this->money($days[self::DAYS - 2]['total']),
                'sales_month'     => $this->money($sold['month']),
                'sales_all'       => $this->money($sold['all']),
                'orders_today'    => $placed['today'],
                'orders_yesterday'=> $placed['yesterday'],
                'topups_today'    => $this->money($topups($today)),
                'topups_yesterday'=> $this->money($topups($yesterday, $today)),
                'held'            => $this->money((float) DB::table('users')->sum('wallet_balance')),
                'customers'       => DB::table('users')->count(),
                'customers_new'   => DB::table('users')->where('created_at', '>=', $today)->count(),
            ],
            'days'      => $days,
            'shops'     => array_values(array_map(fn ($s) => __($s[0]), array_filter(self::SHOPS, fn ($t) => $this->has($t), ARRAY_FILTER_USE_KEY))),
            'symbol'    => (string) $this->setting('numbers.currency.symbol'),
            'attention' => $this->attention(),
            'top'       => $this->top($month),
            'orders'    => $this->recentOrders(),
            'people'    => DB::table('users')->orderByDesc('id')->limit(5)->get(['id', 'name', 'created_at', 'suspended_at']),
        ]);
    }

    /**
     * One row for each of the last 30 days, oldest first, with each shop's money
     * and number of orders. Also this month's and the all-time total.
     */
    private function sales($today): array
    {
        $from  = $today->copy()->subDays(self::DAYS - 1);
        $month = $today->copy()->startOfMonth();
        $days  = [];

        for ($i = 0; $i < self::DAYS; $i++) {
            $d = $from->copy()->addDays($i);
            $days[$d->format('Y-m-d')] = ['label' => $d->format('D j M'), 'short' => $d->format('j M'), 'total' => 0.0, 'orders' => 0, 'shops' => []];
        }

        $sold = ['month' => 0.0, 'all' => 0.0];

        foreach (self::SHOPS as $table => [$name, $money, $statuses, $back]) {
            if (! $this->has($table)) {
                continue;
            }

            $sum  = $money . ($back ? " - COALESCE($back, 0)" : '');
            $done = fn () => DB::table($table)->whereIn('status', $statuses);

            $sold['all']   += (float) ($done()->selectRaw("SUM($sum) AS t")->first()->t ?? 0);
            $sold['month'] += (float) ($done()->where('created_at', '>=', $month)->selectRaw("SUM($sum) AS t")->first()->t ?? 0);

            $rows = $done()->where('created_at', '>=', $from)
                ->selectRaw("DATE(created_at) AS day, COUNT(*) AS n, SUM($sum) AS t")
                ->groupByRaw('DATE(created_at)')->get()->keyBy('day');

            foreach ($days as $key => $_) {
                $t = round((float) ($rows[$key]->t ?? 0), 2);
                $n = (int) ($rows[$key]->n ?? 0);
                $days[$key]['total']  += $t;
                $days[$key]['orders'] += $n;
                $days[$key]['shops'][] = [$t, $n];
            }
        }

        return [array_values($days), $sold];
    }

    /** Every order customers placed, whatever happened to it after. */
    private function placed($yesterday, $today): array
    {
        $out = ['today' => 0, 'yesterday' => 0];

        foreach (array_keys(self::SHOPS) as $table) {
            if ($this->has($table)) {
                $out['today']     += DB::table($table)->where('created_at', '>=', $today)->count();
                $out['yesterday'] += DB::table($table)->where('created_at', '>=', $yesterday)->where('created_at', '<', $today)->count();
            }
        }

        return $out;
    }

    /** Things an admin should look at. Empty when all is well. */
    private function attention(): array
    {
        $list = [];

        // Orders the shop could not finish by itself.
        $stuck = collect();
        foreach (['follower_orders', 'telegram_orders', 'play_orders', 'proxy_orders'] as $table) {
            if (! $this->has($table)) {
                continue;
            }
            $q = DB::table($table)->where(fn ($w) => $w->where('status', 'review')
                ->orWhere(fn ($o) => $o->whereIn('status', ['new', 'sending'])->where('created_at', '<', now()->subHour())));
            if ($n = (clone $q)->count()) {
                $stuck->push(['n' => $n, 'text' => __(self::SHOPS[$table][0]) . ': ' . $q->orderByDesc('id')->limit(2)->pluck('reference')->implode(', ') . ($n > 2 ? '…' : '')]);
            }
        }
        if ($stuck->isNotEmpty()) {
            $list[] = ['kind' => 'stuck', 'n' => $stuck->sum('n'), 'title' => __('Orders to check'), 'text' => $stuck->pluck('text')->implode(' · '), 'route' => null];
        }

        if ($n = DB::table('verifications')->where('status', 'waiting')->count()) {
            $list[] = ['kind' => 'wait', 'n' => $n, 'title' => __('Numbers waiting for a code'), 'text' => __('Open to see them'), 'route' => ['admin.orders.index', ['type' => 'numbers', 'status' => 'waiting']]];
        }

        $low = DB::table('log_products')
            ->leftJoin('log_items', fn ($j) => $j->on('log_items.log_product_id', '=', 'log_products.id')->where('log_items.status', 'available'))
            ->where('log_products.is_active', 1)
            ->select('log_products.name', DB::raw('COUNT(log_items.id) as stock'))
            ->groupBy('log_products.id', 'log_products.name')
            ->havingRaw('COUNT(log_items.id) <= 3')
            ->orderBy('stock')->get();
        if ($low->isNotEmpty()) {
            $list[] = ['kind' => 'stock', 'n' => $low->count(), 'title' => __('Accounts low on stock'), 'text' => $low->take(2)->map(fn ($p) => $p->name . ' (' . $p->stock . ')')->implode(', ') . ($low->count() > 2 ? '…' : ''), 'route' => ['admin.logs.index', []]];
        }

        if ($n = DB::table('users')->whereNotNull('suspended_at')->count()) {
            $list[] = ['kind' => 'ban', 'n' => $n, 'title' => __('Suspended customers'), 'text' => __('Open to see them'), 'route' => ['admin.customers.index', ['status' => 'suspended']]];
        }

        return $list;
    }

    /** Best sellers this month, from every shop. */
    private function top($month)
    {
        $all = collect();
        $add = function (string $table, array $columns, callable $name) use ($month, $all) {
            if (! $this->has($table)) {
                return;
            }
            [, $money, $statuses, $back] = self::SHOPS[$table];
            DB::table($table)->whereIn('status', $statuses)->where('created_at', '>=', $month)
                ->select($columns)
                ->selectRaw('COUNT(*) AS n, SUM(' . $money . ($back ? " - COALESCE($back, 0)" : '') . ') AS t')
                ->groupBy($columns)->get()
                ->each(fn ($r) => $all->push(['name' => $name($r), 'n' => (int) $r->n, 't' => (float) $r->t]));
        };

        $add('verifications', ['service'], fn ($r) => $r->service ?: __('Number'));
        $add('log_orders', ['product_name'], fn ($r) => $r->product_name);
        $add('follower_orders', ['platform', 'goal'], fn ($r) => $this->platform((string) $r->platform) . ' ' . $r->goal);
        $add('telegram_orders', ['product_name'], fn ($r) => str_contains((string) $r->product_name, 'Premium') ? 'Telegram Premium' : 'Telegram Stars');
        $add('play_orders', ['tool'], fn ($r) => $this->tool((string) $r->tool));
        $add('proxy_orders', ['label'], fn ($r) => $r->label);

        return $all->groupBy('name')
            ->map(fn ($rows, $name) => ['name' => (string) $name, 'n' => $rows->sum('n'), 'total' => $this->money((float) $rows->sum('t'))])
            ->sortByDesc(fn ($r) => $r['total']['amount'])->take(5)->values();
    }

    /** The newest orders from every shop. Never reads delivered logins or proxies. */
    private function recentOrders()
    {
        $rows = collect();
        $add  = function (string $table, array $columns, string $icon, callable $title) use ($rows) {
            if (! $this->has($table)) {
                return;
            }
            DB::table($table)->leftJoin('users', 'users.id', '=', "$table.user_id")
                ->orderByDesc("$table.id")->limit(8)
                ->get([...array_map(fn ($c) => "$table.$c", [...$columns, 'reference', 'user_id', 'status', 'created_at']), "$table." . self::SHOPS[$table][1] . ' as paid', 'users.name as customer'])
                ->each(fn ($o) => $rows->push([
                    'icon'   => $icon,
                    'title'  => $title($o),
                    'who'    => $o->customer ?: '—',
                    'amount' => $this->money((float) $o->paid)['formatted'],
                    'at'     => $o->created_at,
                    // Only numbers and accounts have an order page in admin. The others open the customer.
                    'route'  => in_array($table, ['verifications', 'log_orders'], true)
                        ? ['admin.orders.show', $o->reference]
                        : ($o->customer ? ['admin.customers.show', $o->user_id] : null),
                ] + $this->state((string) $o->status)));
        };

        $add('verifications', ['service'], 'hash', fn ($o) => $o->service ?: __('Number'));
        $add('log_orders', ['product_name', 'quantity'], 'layers', fn ($o) => ((int) $o->quantity > 1 ? $o->quantity . ' × ' : '') . $o->product_name);
        $add('follower_orders', ['platform', 'goal', 'quantity'], 'users', fn ($o) => number_format((int) $o->quantity) . ' ' . $this->platform((string) $o->platform) . ' ' . $o->goal);
        $add('telegram_orders', ['product_name'], 'star', fn ($o) => $o->product_name);
        $add('play_orders', ['tool'], 'image', fn ($o) => $this->tool((string) $o->tool));
        $add('proxy_orders', ['label', 'plan', 'quantity'], 'globe', fn ($o) => ((int) $o->quantity > 1 ? $o->quantity . ' × ' : '') . $o->label . ', ' . $o->plan);

        return $rows->sortByDesc('at')->take(8)->values();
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

    /** The same status words customers see. "tone" is ok, wait or off. */
    private function state(string $status): array
    {
        [$tone, $label] = match (strtolower($status)) {
            'completed'                                => ['ok', __('Completed')],
            'delivered'                                => ['ok', __('Delivered')],
            'done'                                     => ['ok', __('Ready')],
            'partial'                                  => ['ok', __('Partly delivered')],
            'waiting'                                  => ['wait', __('Waiting')],
            'review'                                   => ['wait', __('To check')],
            'new', 'pending', 'sending', 'processing'  => ['wait', __('In progress')],
            'cancelled', 'canceled'                    => ['off', __('Cancelled')],
            'refunded'                                 => ['off', __('Refunded')],
            default                                    => ['off', ucfirst($status)],
        };

        return ['tone' => $tone, 'status' => $label];
    }

    // ── Helpers ──────────────────────────────────────────────────────

    private array $known = [];

    /** The newer shops are optional: the page still opens without their tables. */
    private function has(string $table): bool
    {
        return $this->known[$table] ??= DB::getSchemaBuilder()->hasTable($table);
    }

    private function column(string $table, string $column): bool
    {
        return $this->known["$table.$column"] ??= DB::getSchemaBuilder()->hasColumn($table, $column);
    }

    private ?array $settingsCache = null;

    private function setting(string $key, mixed $default = null): mixed
    {
        if ($this->settingsCache === null) {
            $this->settingsCache = Cache::remember('settings', 300, function () {
                try {
                    return DB::table('settings')->get(['key', 'value', 'type'])
                        ->mapWithKeys(fn ($r) => [$r->key => match ($r->type) {
                            'int'   => (int) $r->value,
                            'float' => (float) $r->value,
                            'bool'  => filter_var($r->value, FILTER_VALIDATE_BOOL),
                            default => $r->value,
                        }])->all();
                } catch (\Throwable) {
                    return [];
                }
            });
        }

        return $this->settingsCache[$key] ?? $default ?? config('services.' . $key);
    }

    private function money(float $amount): array
    {
        return ['amount' => $amount, 'formatted' => $this->setting('numbers.currency.symbol')
            . number_format($amount, (int) $this->setting('numbers.currency.decimals'))];
    }
}