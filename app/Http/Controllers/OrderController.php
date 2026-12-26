<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Everything a customer has bought, newest first, on one page: numbers,
 * accounts, Telegram, followers and Playground. Read-only: the real actions
 * (cancel a number, download a file) live on their own endpoints.
 */
class OrderController extends Controller
{
    private const KINDS = ['numbers', 'accounts', 'telegram', 'followers', 'playground', 'proxies'];

    /** How many of each kind the page loads. */
    private const LIMIT = 200;

    public function index(Request $request)
    {
        $userId = (int) $request->user()->id;

        // The newer shops are optional: if a table is not there yet, the page still opens.
        $orders = collect()
            ->concat($this->numbers($userId))
            ->concat($this->accounts($userId))
            ->concat($this->optional(fn () => $this->telegram($userId)))
            ->concat($this->optional(fn () => $this->followers($userId)))
            ->concat($this->optional(fn () => $this->playground($userId)))
            ->concat($this->optional(fn () => $this->proxies($userId)))
            ->sortByDesc('at')
            ->map(fn (array $o) => $this->dated($o))
            ->values();

        $tab = $request->query('tab');

        return view('orders.index', [
            'tab'    => in_array($tab, self::KINDS, true) ? $tab : 'all',
            'orders' => $orders,
            'counts' => ['all' => $orders->count()] + collect(self::KINDS)
                ->mapWithKeys(fn ($k) => [$k => $orders->where('kind', $k)->count()])->all(),
            'today'  => now()->format('Y-m-d'),
        ]);
    }

    private function optional(callable $rows)
    {
        try {
            return $rows();
        } catch (\Illuminate\Database\QueryException) {
            return collect();
        }
    }

    /** Split the time into what the page needs: the day to group by and the words to show. */
    private function dated(array $o): array
    {
        $at = \Illuminate\Support\Carbon::parse($o['at']);

        return ['day' => $at->format('Y-m-d'), 'time' => $at->format('H:i'), 'when' => $at->format('j M Y, H:i')] + $o;
    }

    /** Telegram Stars and Premium. */
    private function telegram(int $userId)
    {
        return $this->mine('telegram_orders', $userId)->map(fn ($o) => [
            'kind'     => 'telegram',
            'ref'      => $o->reference,
            'title'    => $o->product_name,
            'sub'      => $o->recipient,
            'logo'     => 'telegram',
            'amount'   => $this->money((float) $o->total)['formatted'],
            'returned' => (float) $o->refunded > 0 ? $this->money((float) $o->refunded)['formatted'] : null,
            'at'       => $o->created_at,
        ] + $this->state($o->status));
    }

    /** Followers, likes and views. */
    private function followers(int $userId)
    {
        return $this->mine('follower_orders', $userId)->map(fn ($o) => [
            'kind'     => 'followers',
            'ref'      => $o->reference,
            'title'    => number_format((int) $o->quantity) . ' ' . $this->platform((string) $o->platform) . ' ' . $o->goal,
            'sub'      => (string) preg_replace('~^https?://(www\.)?~i', '', (string) $o->link),
            'logo'     => $o->platform,
            'amount'   => $this->money((float) $o->total)['formatted'],
            'returned' => (float) $o->refunded > 0 ? $this->money((float) $o->refunded)['formatted'] : null,
            'at'       => $o->created_at,
            'far'      => method_exists(\App\Support\GrowShop::class, 'progress') ? \App\Support\GrowShop::progress($o) : null,
        ] + $this->state($o->status));
    }

    private function platform(string $key): string
    {
        return ['tiktok' => 'TikTok', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'twitter' => 'X'][$key] ?? ucfirst($key);
    }

    /** Pictures, videos and voices made in the Playground. */
    private function playground(int $userId)
    {
        return $this->mine('play_orders', $userId)->map(function ($o) {
            $tool = str_replace('_hd', '', (string) $o->tool);

            return [
                'kind'     => 'playground',
                'ref'      => $o->reference,
                'title'    => match ($tool) {
                    'image'      => __('Picture'),
                    'video'      => __('Video'),
                    'background' => __('Background removed'),
                    'voice'      => __('Voice'),
                    default      => __('Playground'),
                },
                'sub'      => $tool === 'background' ? '' : $o->label,
                'tool'     => $tool,
                'amount'   => $this->money((float) $o->total)['formatted'],
                'returned' => $o->status === 'refunded' ? $this->money((float) $o->total)['formatted'] : null,
                'at'       => $o->created_at,
            ] + $this->state($o->status);
        });
    }

    /** Proxies. The proxies themselves are shown only on their own page. */
    private function proxies(int $userId)
    {
        return $this->mine('proxy_orders', $userId)->map(fn ($o) => [
            'kind'     => 'proxies',
            'ref'      => $o->reference,
            'title'    => ((int) $o->quantity > 1 ? $o->quantity . ' × ' : '') . $o->label,
            'sub'      => $o->plan,
            'tool'     => 'server',
            'flag'     => $o->country,
            'amount'   => $this->money((float) $o->total)['formatted'],
            'returned' => $o->status === 'refunded' ? $this->money((float) $o->total)['formatted'] : null,
            'at'       => $o->created_at,
        ] + $this->state((string) $o->status));
    }

    private function mine(string $table, int $userId)
    {
        return DB::table($table)->where('user_id', $userId)->orderByDesc('id')->limit(self::LIMIT)->get();
    }

    /** Our own status words, the same on every kind of order. */
    private function state(string $status): array
    {
        [$bucket, $label] = match (strtolower($status)) {
            'waiting'                      => ['active', __('Waiting')],
            'review'                       => ['active', __('Checking')],
            'completed'                    => ['done', __('Completed')],
            'delivered'                    => ['done', __('Delivered')],
            'done'                         => ['done', __('Ready')],
            'partial'                      => ['done', __('Partly delivered')],
            'cancelled', 'canceled'        => ['closed', __('Cancelled')],
            'refunded'                     => ['closed', __('Refunded')],
            'new', 'pending', 'sending',
            'processing'                   => ['active', __('In progress')],
            default                        => ['closed', ucfirst($status)],
        };

        return ['bucket' => $bucket, 'status' => $label];
    }

    /** Virtual-number rentals, normalised to the shared shape. */
    private function numbers(int $userId)
    {
        return DB::table('verifications')
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn ($v) => [
                'kind'        => 'numbers',
                'ref'         => $v->reference,
                'title'       => $v->service ?: 'Number',
                'sub'         => $v->phone_number ?: (string) $v->country,
                'country'     => $v->country,
                'number'      => $v->phone_number,
                'code'        => $v->code,
                'amount'      => $this->money((float) $v->price)['formatted'],
                'returned'    => $v->refunded_at ? $this->money((float) $v->price)['formatted'] : null,
                'at'          => $v->created_at,
                // Cancel eligibility, mirroring the numbers page: only a
                // still-waiting order past its lock window can be cancelled.
                'cancellable' => $v->status === 'waiting' && ! $v->refunded_at,
                'bought_at'   => \Illuminate\Support\Carbon::parse($v->created_at)->timestamp,
                'lock'        => (int) $this->setting('numbers.cancel_lock', 180),
                'flag'        => $this->isoFor($v->country),
            ] + $this->state((string) $v->status));
    }

    /** Account-log purchases. */
    private function accounts(int $userId)
    {
        return DB::table('log_orders')
            ->where('log_orders.user_id', $userId)
            ->leftJoin('log_products', 'log_products.id', '=', 'log_orders.log_product_id')
            ->leftJoin('log_categories', 'log_categories.id', '=', 'log_products.log_category_id')
            ->orderByDesc('log_orders.id')
            ->limit(self::LIMIT)
            ->select('log_orders.*')
            ->selectRaw('log_products.image AS p_image')
            ->selectRaw('log_products.flag AS p_flag')
            ->selectRaw('log_categories.icon AS p_icon')
            ->get()
            ->map(fn ($o) => [
                'kind'      => 'accounts',
                'ref'       => $o->reference,
                'title'     => $o->product_name,
                'sub'       => $o->quantity . ' × ' . $this->money((float) $o->unit_price)['formatted'],
                'quantity'  => $o->quantity,
                'amount'    => $this->money((float) $o->total)['formatted'],
                'url'       => route('orders.show', $o->reference),
                'at'        => $o->created_at,
                // Product artwork, so the row shows the real image/logo. The
                // product may be gone (nullOnDelete) — all three can be null.
                'image'     => $o->p_image ? route('media.show', $o->p_image) : null,
                'flag'      => $o->p_flag,
                'icon'      => $o->p_icon,
            ] + $this->state((string) $o->status));
    }

    /** Country name → ISO2 for the flag. Null if unknown. */
    private function isoFor(?string $country): ?string
    {
        static $map = [
            'USA' => 'us', 'United States' => 'us', 'United Kingdom' => 'gb', 'UK' => 'gb',
            'Canada' => 'ca', 'Spain' => 'es', 'Germany' => 'de', 'France' => 'fr',
            'Italy' => 'it', 'Netherlands' => 'nl', 'Poland' => 'pl', 'Portugal' => 'pt',
            'Indonesia' => 'id', 'India' => 'in', 'Philippines' => 'ph', 'Nigeria' => 'ng',
            'Brazil' => 'br', 'Mexico' => 'mx', 'Russia' => 'ru', 'Ukraine' => 'ua',
        ];
        return $country ? ($map[trim($country)] ?? null) : null;
    }

    /** One order's delivered accounts — the receipt view. */
    public function show(Request $request, string $ref)
    {
        $order = DB::table('log_orders')
            ->where('reference', $ref)
            ->where('user_id', $request->user()->id)
            ->first();

        abort_unless($order, 404);

        $items = DB::table('log_items')
            ->where('log_order_id', $order->id)
            ->orderBy('id')
            ->get(['content', 'label', 'preview_url']);

        // External (pass-through) orders have no log_items — their delivered
        // credentials live in the order meta. Present them in the same shape.
        if ($items->isEmpty() && $order->meta) {
            $meta = json_decode($order->meta, true) ?: [];

            // Accounts saved at purchase time.
            $accounts = (! empty($meta['accounts']) && is_array($meta['accounts']))
                ? $meta['accounts']
                : [];

            // Older orders (bought before we saved accounts) have only the
            // provider trans_id — recover the credentials from the provider once
            // and backfill, so they show and never need fetching again.
            if (empty($accounts) && ($meta['s'] ?? null) === 'x' && ! empty($meta['t'])) {
                $recovered = \App\Support\ShopVia::recoverAccounts((string) $meta['t']);
                if (! empty($recovered)) {
                    $accounts = $recovered;
                    $meta['accounts'] = $recovered;
                    DB::table('log_orders')->where('id', $order->id)
                        ->update(['meta' => json_encode($meta), 'updated_at' => now()]);
                }
            }

            if (! empty($accounts)) {
                $items = collect($accounts)->map(fn ($line, $i) => (object) [
                    'content'     => (string) $line,
                    'label'       => 'Account ' . ($i + 1),
                    'preview_url' => null,
                ])->values();
            }
        }

        return view('orders.show', [
            'order' => $order,
            'items' => $items,
            'total' => $this->money((float) $order->total),
        ]);
    }

    // ── Shared money helpers ─────────────────────────────────────────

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
        return [
            'amount'    => $amount,
            'formatted' => $this->setting('numbers.currency.symbol')
                . number_format($amount, (int) $this->setting('numbers.currency.decimals')),
        ];
    }
}