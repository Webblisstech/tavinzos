<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Admin view of every order from every shop: numbers, accounts, Telegram,
 * followers, Playground and proxies. Numbers and accounts can be refunded here,
 * and followers orders that wait for a check. The other shops return money by
 * themselves when an order fails.
 *
 * Delivered logins and proxies are never read or shown on these pages.
 */
class AdminOrderController extends Controller
{
    /**
     * Every shop.
     *   name, one   the words on the page
     *   money       column with the price
     *   sold        statuses that count as received
     *   back        SQL for money that went back, and when
     *   find        columns the search looks in
     */
    private const SHOPS = [
        'numbers' => [
            'table' => 'verifications', 'name' => 'Numbers', 'one' => 'Number', 'money' => 'price', 'sold' => ['completed'], 'part' => null,
            'back' => ['COALESCE(refund_amount, price)', 'refunded_at', null],
            'find' => ['reference', 'service', 'phone_number'],
        ],
        'accounts' => [
            'table' => 'log_orders', 'name' => 'Accounts', 'one' => 'Account', 'money' => 'total', 'sold' => ['delivered'], 'part' => null,
            'back' => ['total', 'updated_at', 'refunded'],
            'find' => ['reference', 'product_name'],
        ],
        'telegram' => [
            'table' => 'telegram_orders', 'name' => 'Telegram', 'one' => 'Telegram', 'money' => 'total', 'sold' => ['delivered', 'partial'], 'part' => 'refunded',
            'back' => ['refunded', 'updated_at', null],
            'find' => ['reference', 'product_name', 'recipient'],
        ],
        'followers' => [
            'table' => 'follower_orders', 'name' => 'Followers', 'one' => 'Followers', 'money' => 'total', 'sold' => ['delivered', 'partial'], 'part' => 'refunded',
            'back' => ['refunded', 'updated_at', null],
            'find' => ['reference', 'link', 'platform'],
        ],
        'playground' => [
            'table' => 'play_orders', 'name' => 'Playground', 'one' => 'Playground', 'money' => 'total', 'sold' => ['done'], 'part' => null,
            'back' => ['total', 'updated_at', 'refunded'],
            'find' => ['reference', 'label'],
        ],
        'proxies' => [
            'table' => 'proxy_orders', 'name' => 'Proxies', 'one' => 'Proxy', 'money' => 'total', 'sold' => ['done'], 'part' => null,
            'back' => ['total', 'updated_at', 'refunded'],
            'find' => ['reference', 'label'],
        ],
    ];

    /** The status tabs. */
    private const GROUPS = [
        'open'   => ['waiting', 'new', 'pending', 'sending', 'processing'],
        'check'  => ['review'],
        'done'   => ['completed', 'delivered', 'partial', 'done'],
        'closed' => ['cancelled', 'canceled', 'refunded'],
    ];

    private const PER_PAGE = 30;

    private ?array $open = null;

    public function index(Request $request)
    {
        $asked = fn (string $key) => is_string($v = $request->query($key)) ? $v : '';
        $shops = $this->shops();
        $type  = array_key_exists($asked('type'), $shops) ? $asked('type') : 'all';
        $q     = trim(mb_substr($asked('q'), 0, 100));

        // Older links use the raw status, such as ?status=waiting.
        $status = strtolower($asked('status'));
        foreach (self::GROUPS as $group => $raw) {
            if (in_array($status, $raw, true)) {
                $status = $group;
            }
        }
        $status = array_key_exists($status, self::GROUPS) ? $status : '';

        // How many in each shop, with the same search and status.
        $counts = array_fill_keys(array_keys($shops), 0);
        foreach ($shops as $key => $shop) {
            $counts[$key] = $this->matching($shop, $status, $q)->count();
        }

        $found = $type === 'all' ? array_sum($counts) : $counts[$type];
        $pages = max(1, (int) ceil($found / self::PER_PAGE));
        $page  = min($pages, max(1, (int) $asked('page')));

        return view('admin.orders.index', [
            'rows'    => $found ? $this->page($type === 'all' ? $shops : [$type => $shops[$type]], $status, $q, $page) : collect(),
            'week'    => $this->week($shops),
            'stats'   => $this->stats($shops),
            'shops'   => array_map(fn ($s) => __($s['name']), $shops),
            'counts'  => ['all' => array_sum($counts)] + $counts,
            'filters' => ['type' => $type, 'status' => $status, 'q' => $q],
            'found'   => $found,
            'page'    => $page,
            'pages'   => $pages,
            'from'    => $found ? ($page - 1) * self::PER_PAGE + 1 : 0,
            'symbol'  => (string) $this->setting('numbers.currency.symbol'),
        ]);
    }

    /** One order in detail, from any shop. */
    public function show(Request $request, string $ref)
    {
        $order = $this->findOrder($ref);
        abort_unless($order, 404);

        return view('admin.orders.show', ['order' => $order]);
    }

    // ═════════════════════════ The list ═════════════════════════

    /** Only the shops whose table is there. */
    private function shops(): array
    {
        return $this->open ??= array_filter(self::SHOPS, fn ($s) => DB::getSchemaBuilder()->hasTable($s['table']));
    }

    /** One shop's orders for this status and search. */
    private function matching(array $shop, string $status, string $q)
    {
        $t = $shop['table'];

        return DB::table($t)
            ->when($status !== '', fn ($x) => $x->whereIn("$t.status", self::GROUPS[$status]))
            ->when($q !== '', function ($x) use ($shop, $t, $q) {
                // % and _ typed in the search box are ordinary letters, not wildcards.
                $like = '%' . addcslashes($q, '%_\\') . '%';
                // "+1 205-555" finds 1205555...
                $phone = preg_match('/^\+?[\d\s().-]{5,}$/', $q) ? '%' . preg_replace('/\D+/', '', $q) . '%' : null;

                $x->where(function ($w) use ($shop, $t, $like, $phone) {
                    foreach ($shop['find'] as $column) {
                        $w->orWhere("$t.$column", 'like', $like);
                        if ($phone && $column === 'phone_number') {
                            $w->orWhere("$t.$column", 'like', $phone);
                        }
                    }
                    $w->orWhereIn("$t.user_id", fn ($u) => $u->select('id')->from('users')->where('email', 'like', $like)->orWhere('name', 'like', $like));
                });
            });
    }

    /**
     * One page of orders from all the chosen shops together, newest first. The
     * database sorts only ids and dates; the details are read for this page alone.
     */
    private function page(array $shops, string $status, string $q, int $page)
    {
        $all = null;
        foreach ($shops as $key => $shop) {
            $t    = $shop['table'];
            $part = $this->matching($shop, $status, $q)->selectRaw("'$key' AS shop, $t.id AS id, $t.created_at AS placed");
            $all  = $all ? $all->unionAll($part) : $part;
        }

        $picked = DB::query()->fromSub($all, 'o')->orderByDesc('placed')->orderByDesc('id')->forPage($page, self::PER_PAGE)->get();

        $found = [];
        foreach ($picked->groupBy('shop') as $key => $ids) {
            DB::table($shops[$key]['table'])->whereIn('id', $ids->pluck('id')->all())->get($this->columns($shops[$key]['table']))
                ->each(function ($o) use (&$found, $key) { $found[$key . $o->id] = $o; });
        }
        $people = DB::table('users')->whereIn('id', collect($found)->pluck('user_id')->unique()->all())->get(['id', 'name', 'email'])->keyBy('id');

        return $picked->filter(fn ($p) => isset($found[$p->shop . $p->id]))->map(function ($p) use ($found, $people, $shops) {
            $o  = $found[$p->shop . $p->id];
            $at = Carbon::parse($o->created_at);

            return [
                'shop'   => $p->shop,
                'ref'    => $o->reference,
                'title'  => $this->title($p->shop, $o),
                'sub'    => $this->sub($p->shop, $o),
                'brand'  => $this->brand($p->shop, $o),
                'code'   => $p->shop === 'numbers' ? $o->code : null,
                'user'   => ($people[$o->user_id] ?? null)?->name ?: __('No name'),
                'email'  => ($people[$o->user_id] ?? null)?->email ?: '—',
                'amount' => $this->money((float) $o->{$shops[$p->shop]['money']})['formatted'],
                'owed'   => $this->owed($p->shop, $o),
                'day'    => $this->day($at),
                'time'   => $at->format('H:i'),
            ] + $this->state((string) $o->status);
        })->values();
    }

    /** All columns except delivered logins, proxies and what was sent to a service. */
    private function columns(string $table): array
    {
        $out = [];
        foreach (DB::getSchemaBuilder()->getColumnListing($table) as $c) {
            if (! in_array($c, ['proxies', 'body', 'input', 'meta', 'payload', 'credentials', 'items', 'delivered', 'provider_order', 'model', 'gateway', 'last_error'], true)) {
                $out[] = $c;
            }
        }

        return $out;
    }

    private function day($at): string
    {
        return match ($at->format('Y-m-d')) {
            today()->format('Y-m-d')                      => __('Today'),
            today()->copy()->subDays(1)->format('Y-m-d') => __('Yesterday'),
            default                                       => $at->format('l, j M Y'),
        };
    }

    // ═════════════════════════ The top card ═════════════════════════

    /**
     * Sales on each of the last 7 days, oldest first. Same rule as the dashboard:
     * only orders customers received, less part refunds.
     */
    private function week(array $shops): array
    {
        $from = today()->copy()->subDays(6);
        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $d = $from->copy()->addDays($i);
            $days[$d->format('Y-m-d')] = ['name' => $i === 6 ? __('Today') : $d->format('D'), 'sales' => 0.0, 'orders' => 0];
        }

        foreach ($shops as $s) {
            $sum = $s['money'] . ($s['part'] ? " - COALESCE({$s['part']}, 0)" : '');
            DB::table($s['table'])->whereIn('status', $s['sold'])->where('created_at', '>=', $from)
                ->selectRaw("DATE(created_at) AS day, COUNT(*) AS n, SUM($sum) AS t")->groupByRaw('DATE(created_at)')->get()
                ->each(function ($r) use (&$days) {
                    if (isset($days[$r->day])) {
                        $days[$r->day]['sales']  += (float) $r->t;
                        $days[$r->day]['orders'] += (int) $r->n;
                    }
                });
        }

        $top = max(1, max(array_column($days, 'sales')));

        return array_values(array_map(fn ($d) => [
            'name' => $d['name'], 'orders' => $d['orders'], 'sales' => $this->money($d['sales']), 'height' => round($d['sales'] / $top * 100, 1),
        ], $days));
    }

    private function stats(array $shops): array
    {
        $open = $check = $today = 0;
        $back = 0.0;

        foreach ($shops as $s) {
            $open  += DB::table($s['table'])->whereIn('status', self::GROUPS['open'])->count();
            $check += DB::table($s['table'])->whereIn('status', self::GROUPS['check'])->count();
            $today += DB::table($s['table'])->where('created_at', '>=', today())->count();

            [$sum, $when, $status] = $s['back'];
            $back += (float) (DB::table($s['table'])->where($when, '>=', today()->copy()->subDays(6))
                ->when($status, fn ($x) => $x->where('status', $status))->selectRaw("SUM($sum) AS t")->first()->t ?? 0);
        }

        return ['open' => $open, 'check' => $check, 'today' => $today, 'back' => $this->money($back)];
    }

    // ═════════════════════════ One order ═════════════════════════

    private function findOrder(string $ref): ?array
    {
        foreach ($this->shops() as $key => $shop) {
            $o = DB::table($shop['table'])->where('reference', $ref)->first($this->columns($shop['table']));
            if ($o) {
                return $this->detail($key, $shop, $o);
            }
        }

        return null;
    }

    private function detail(string $key, array $shop, object $o): array
    {
        $paid = (float) $o->{$shop['money']};
        $back = match ($key) {
            'numbers'               => $o->refunded_at ? (float) ($o->refund_amount ?? $paid) : 0.0,
            'telegram', 'followers' => (float) ($o->refunded ?? 0),
            default                 => $o->status === 'refunded' ? $paid : 0.0,
        };
        $user  = DB::table('users')->where('id', $o->user_id)->first(['id', 'name', 'email', 'wallet_balance', 'suspended_at']);
        $state = $this->state((string) $o->status);

        return [
            'shop'     => $key,
            'shop_name'=> __($shop['one']),
            // What the refund form sends. Empty: this shop refunds by itself.
            'kind'     => match (true) {
                $key === 'numbers'  => 'number',
                $key === 'accounts' => 'account',
                $key === 'followers' && $state['group'] === 'check' && method_exists(\App\Support\GrowShop::class, 'refundReview') => 'followers',
                default             => '',
            },
            'ref'      => $o->reference,
            'title'    => $this->title($key, $o),
            'brand'    => $this->brand($key, $o),
            'code'     => $key === 'numbers' ? $o->code : null,
            'facts'    => array_values(array_filter($this->facts($key, $o), fn ($f) => $f[1] !== null && $f[1] !== '')),
            'amount'   => $this->money($paid),
            'back'     => $back > 0 ? $this->money($back) : null,
            'refunded' => $key === 'numbers' ? (bool) $o->refunded_at : $o->status === 'refunded',
            'owed'     => $this->owed($key, $o),
            'steps'    => $this->steps($key, $o, $state),
            'user'     => $user ? [
                'id' => $user->id, 'name' => $user->name ?: __('No name'), 'email' => $user->email, 'suspended' => (bool) $user->suspended_at,
                'balance' => $this->money((float) $user->wallet_balance), 'after' => $this->money(round((float) $user->wallet_balance + $paid, 2)),
            ] : null,
        ] + $state;
    }

    /** [label, value, can be copied] */
    private function facts(string $key, object $o): array
    {
        $date  = fn ($d) => $d ? Carbon::parse($d)->format('j M Y, H:i') : null;
        $facts = match ($key) {
            'numbers'    => [[__('Number'), $o->phone_number, true], [__('Country'), $o->country, false]],
            'accounts'   => [[__('How many'), number_format((int) $o->quantity), false], [__('Price for one'), $this->money((float) $o->unit_price)['formatted'], false]],
            'telegram'   => [[__('Sent to'), $o->recipient, true]],
            'followers'  => [[__('Link'), $o->link, true], [__('How many'), number_format((int) $o->quantity), false], [__('Delivered'), $this->delivered($o), false]],
            'playground' => [[__('Request'), $o->label, false]],
            'proxies'    => [[__('Plan'), $o->plan, false], [__('How many'), number_format((int) $o->quantity), false], [__('Country'), strtoupper((string) $o->country), false], [__('Ends'), $date($o->ends_at), false]],
        };

        return [...$facts, [__('Bought'), $date($o->created_at), false], [__('Reference'), $o->reference, true]];
    }

    private function delivered(object $o): ?string
    {
        $far = method_exists(\App\Support\GrowShop::class, 'progress') ? \App\Support\GrowShop::progress($o) : null;

        return isset($far['done']) ? number_format((int) $far['done']) : null;
    }

    /** The order's story: [title, small text, done|now|bad|next]. */
    private function steps(string $key, object $o, array $state): array
    {
        $date  = fn ($d) => $d ? Carbon::parse($d)->format('j M, H:i') : '';
        $steps = [[__('Paid'), $date($o->created_at), 'done']];

        if ($state['group'] === 'open') {
            $steps[] = $key === 'numbers' ? [__('Waiting for the code'), __('The customer can see this too'), 'now'] : [__('In progress'), __('It updates by itself'), 'now'];
            $steps[] = [$key === 'numbers' ? __('Code received') : __('Delivered'), '', 'next'];
        } elseif ($state['group'] === 'check') {
            $steps[] = [__('Needs a check'), __('It is not clear if this order went through'), 'now'];
            $steps[] = [__('Delivered or refunded'), '', 'next'];
        } elseif ($state['group'] === 'done') {
            $steps[] = [$key === 'numbers' ? __('Code received') : $state['status'], '', 'done'];
            if ($key === 'numbers' && $o->refunded_at) {
                $steps[] = [__('Refunded'), $date($o->refunded_at), 'bad'];
            }
        } else {
            if ($key === 'numbers' && $o->code) {
                $steps[] = [__('Code received'), '', 'done'];
            }
            $steps[] = match (true) {
                $this->owed($key, $o)                      => [__('Cancelled'), __('The money has not gone back yet'), 'bad'],
                $key === 'numbers' && (bool) $o->refunded_at => [__('Refunded'), $date($o->refunded_at), 'bad'],
                $o->status === 'refunded'                  => [__('Refunded'), $date($o->updated_at ?? null), 'bad'],
                default                                    => [$state['status'], '', 'bad'],
            };
        }

        return $steps;
    }

    /** A cancelled number whose money was never returned. */
    private function owed(string $key, object $o): bool
    {
        return $key === 'numbers' && in_array(strtolower((string) $o->status), ['cancelled', 'canceled'], true) && ! $o->refunded_at && (float) $o->price > 0;
    }

    // ═════════════════════════ Words ═════════════════════════

    private function title(string $key, object $o): string
    {
        $many = isset($o->quantity) && (int) $o->quantity > 1 ? $o->quantity . ' × ' : '';

        return match ($key) {
            'numbers'    => $o->service ?: __('Number'),
            'accounts'   => $many . $o->product_name,
            'telegram'   => (string) $o->product_name,
            'followers'  => number_format((int) $o->quantity) . ' ' . (['tiktok' => 'TikTok', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'twitter' => 'X'][$o->platform] ?? ucfirst((string) $o->platform)) . ' ' . $o->goal,
            'playground' => match (str_replace('_hd', '', (string) $o->tool)) {
                'image' => __('Picture'), 'video' => __('Video'), 'background' => __('Background removed'), 'voice' => __('Voice'), default => __('Playground'),
            },
            'proxies'    => $many . $o->label,
        };
    }

    private function sub(string $key, object $o): string
    {
        return (string) match ($key) {
            'numbers'    => $o->phone_number ?: $o->country,
            'telegram'   => $o->recipient,
            'followers'  => preg_replace('~^https?://(www\.)?~i', '', (string) $o->link),
            'playground' => $o->label,
            'proxies'    => $o->plan,
            default      => '',
        };
    }

    /** The words used to look for a logo. */
    private function brand(string $key, object $o): string
    {
        return strtolower((string) match ($key) {
            'numbers'   => $o->service,
            'accounts'  => $o->product_name,
            'telegram'  => 'telegram',
            'followers' => $o->platform,
            default     => '',
        });
    }

    /** The same status words customers see. "tone" is ok, wait, warn or off. */
    private function state(string $status): array
    {
        [$tone, $label, $group] = match (strtolower($status)) {
            'completed'                               => ['ok', __('Completed'), 'done'],
            'delivered'                               => ['ok', __('Delivered'), 'done'],
            'done'                                    => ['ok', __('Ready'), 'done'],
            'partial'                                 => ['ok', __('Partly delivered'), 'done'],
            'waiting'                                 => ['wait', __('Waiting'), 'open'],
            'new', 'pending', 'sending', 'processing' => ['wait', __('In progress'), 'open'],
            'review'                                  => ['warn', __('To check'), 'check'],
            'cancelled', 'canceled'                   => ['off', __('Cancelled'), 'closed'],
            'refunded'                                => ['off', __('Refunded'), 'closed'],
            default                                   => ['off', ucfirst($status), 'closed'],
        };

        return ['tone' => $tone, 'status' => $label, 'group' => $group];
    }

    // ═════════════════════════ Refund ═════════════════════════

    /**
     * Return the money of a number or an account order. The order is locked and
     * marked in the same step that pays the wallet, so it can only happen once.
     */
    public function refund(Request $request, string $ref)
    {
        $data = $request->validate([
            'kind'   => ['required', 'in:number,account,followers'],
            'reason' => ['nullable', 'string', 'max:150'],
        ]);

        try {
            $result = match ($data['kind']) {
                'number'  => $this->refundNumber($ref, $data['reason'] ?? null),
                'account' => $this->refundAccount($ref, $data['reason'] ?? null),
                default   => $this->refundFollowers($ref),
            };
        } catch (\Throwable $e) {
            Log::error('Admin refund failed, nothing was changed', ['ref' => $ref, 'error' => $e->getMessage()]);
            $result = ['ok' => false, 'message' => __('Something went wrong and nothing was changed. Please try again.')];
        }

        return redirect()
            ->route('admin.orders.show', $ref)
            ->with($result['ok'] ? 'status' : 'error', $result['message']);
    }

    private function refundNumber(string $ref, ?string $reason): array
    {
        return DB::transaction(function () use ($ref, $reason) {
            $order = DB::table('verifications')->where('reference', $ref)->lockForUpdate()->first();
            if (! $order) {
                return ['ok' => false, 'message' => __('Order not found.')];
            }
            if ($order->refunded_at) {
                return ['ok' => false, 'message' => __('This order was already refunded.')];
            }

            $amount = (float) $order->price;
            if ($stop = $this->pay($order, $amount, $order->id, $reason)) {
                return $stop;
            }

            DB::table('verifications')->where('id', $order->id)->update([
                'status'        => 'cancelled',
                'refund_amount' => $amount,
                'refunded_at'   => now(),
                'updated_at'    => now(),
            ]);

            return $this->paid($amount);
        }, 3);
    }

    private function refundAccount(string $ref, ?string $reason): array
    {
        return DB::transaction(function () use ($ref, $reason) {
            $order = DB::table('log_orders')->where('reference', $ref)->lockForUpdate()->first();
            if (! $order) {
                return ['ok' => false, 'message' => __('Order not found.')];
            }
            if ($order->status === 'refunded') {
                return ['ok' => false, 'message' => __('This order was already refunded.')];
            }

            $amount = (float) $order->total;
            if ($stop = $this->pay($order, $amount, null, $reason)) {
                return $stop;
            }

            DB::table('log_orders')->where('id', $order->id)->update(['status' => 'refunded', 'updated_at' => now()]);

            return $this->paid($amount);
        }, 3);
    }

    /** Only an order that waits for a check. The shop locks it, pays it back once and writes the ledger itself. */
    private function refundFollowers(string $ref): array
    {
        $order = DB::table('follower_orders')->where('reference', $ref)->first();
        if (! $order) {
            return ['ok' => false, 'message' => __('Order not found.')];
        }

        return \App\Support\GrowShop::refundReview($order)
            ? $this->paid((float) $order->total)
            : ['ok' => false, 'message' => __('Nothing was changed. This order is no longer waiting for a check.')];
    }

    private function paid(float $amount): array
    {
        return ['ok' => true, 'message' => __(':amt is back in the customer\'s wallet.', ['amt' => $this->money($amount)['formatted']])];
    }

    /** Pay the wallet and write it in the ledger. Returns a message when it cannot be done, with nothing changed. */
    private function pay(object $order, float $amount, ?int $verificationId, ?string $reason): ?array
    {
        if ($amount <= 0) {
            return ['ok' => false, 'message' => __('This order was free, so there is nothing to return.')];
        }

        $user = DB::table('users')->where('id', $order->user_id)->lockForUpdate()->first(['id', 'wallet_balance']);
        if (! $user) {
            return ['ok' => false, 'message' => __('Nothing was changed. This customer\'s account no longer exists.')];
        }

        $after = round((float) $user->wallet_balance + $amount, 2);
        DB::table('users')->where('id', $user->id)->update(['wallet_balance' => $after]);

        DB::table('wallet_transactions')->insert([
            'user_id'         => $user->id,
            'verification_id' => $verificationId,
            'reference'       => 'RFND' . strtoupper(Str::random(8)),
            'type'            => 'refund',
            'status'          => 'settled',
            'amount'          => $amount,
            'balance_after'   => $after,
            'currency'        => (string) $this->setting('numbers.currency.code', 'NGN'),
            'note'            => mb_substr('Admin refund · ' . $order->reference . ($reason ? ' · ' . $reason : ''), 0, 190),
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);

        return null;
    }

    // ═════════════════════════ Money ═════════════════════════

    private ?array $settingsCache = null;

    private function setting(string $key, mixed $default = null): mixed
    {
        $this->settingsCache ??= Cache::remember('settings', 300, function () {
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

        return $this->settingsCache[$key] ?? $default ?? config('services.' . $key);
    }

    private function money(float $a): array
    {
        return ['amount' => $a, 'formatted' => $this->setting('numbers.currency.symbol')
            . number_format($a, (int) $this->setting('numbers.currency.decimals'))];
    }
}