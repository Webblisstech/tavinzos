<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Admin view of every wallet movement: what came in, what was spent, what went
 * back. Read-only: adjusting a wallet and refunding happen on their own pages,
 * so the money logic lives in one place.
 */
class AdminTransactionController extends Controller
{
    private const PER_PAGE = 30;

    /** Every shop's order table, to link a movement to its order. */
    private const ORDERS = ['verifications', 'log_orders', 'telegram_orders', 'follower_orders', 'play_orders', 'proxy_orders'];

    private ?array $columns = null;

    public function index(Request $request)
    {
        $asked  = fn (string $key) => is_string($v = $request->query($key)) ? $v : '';
        $q      = trim(mb_substr($asked('q'), 0, 100));
        $status = $this->has('status') && in_array($asked('status'), ['settled', 'pending', 'failed'], true) ? $asked('status') : '';

        $totals = $this->totals();
        $types  = array_values(array_unique([...array_intersect(['topup', 'purchase', 'refund', 'adjustment', 'reversal'], array_keys($totals['types'])), ...array_keys($totals['types'])]));
        $type   = in_array($asked('type'), $types, true) ? $asked('type') : 'all';

        // How many of each type, with the same search and status.
        $found  = $this->matching($status, $q)->selectRaw('type, COUNT(*) AS n')->groupBy('type')->pluck('n', 'type');
        $counts = ['all' => (int) $found->sum()];
        foreach ($types as $t) {
            $counts[$t] = (int) ($found[$t] ?? 0);
        }

        $total = $counts[$type];
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page  = min($pages, max(1, (int) $asked('page')));

        $rows = $this->matching($status, $q)
            ->when($type !== 'all', fn ($x) => $x->where('type', $type))
            ->orderByDesc('id')->forPage($page, self::PER_PAGE)->get();
        $people = DB::table('users')->whereIn('id', $rows->pluck('user_id')->unique()->all())->get(['id', 'name', 'email'])->keyBy('id');

        return view('admin.transactions.index', [
            'rows'    => $rows->map(function ($t) use ($people) {
                $at = Carbon::parse($t->created_at);

                return [
                    'user'  => ($people[$t->user_id] ?? null)?->name ?: __('No name'),
                    'email' => ($people[$t->user_id] ?? null)?->email ?: '—',
                    'day'   => $this->day($at),
                    'time'  => $at->format('H:i'),
                ] + $this->shape($t);
            }),
            'week'    => $this->week(),
            'stats'   => $totals['stats'],
            'types'   => array_combine($types, array_map(fn ($t) => $this->name($t, true), $types)),
            'counts'  => $counts,
            'filters' => ['type' => $type, 'status' => $status, 'q' => $q],
            'found'   => $total,
            'page'    => $page,
            'pages'   => $pages,
            'from'    => $total ? ($page - 1) * self::PER_PAGE + 1 : 0,
        ]);
    }

    /** One movement, with the wallet before and after, and the order it belongs to. */
    public function show(Request $request, string $ref)
    {
        $t = DB::table('wallet_transactions')->where('reference', $ref)->first();
        abort_unless($t, 404);

        $user = DB::table('users')->where('id', $t->user_id)->first(['id', 'name', 'email', 'wallet_balance', 'suspended_at']);

        return view('admin.transactions.show', [
            'tx' => [
                'payment' => $t->gateway_ref ?? null,
                'when'    => Carbon::parse($t->created_at)->format('j M Y, H:i:s'),
                'order'   => $this->order($t),
                'user'    => $user ? [
                    'id' => $user->id, 'name' => $user->name ?: __('No name'), 'email' => $user->email,
                    'suspended' => (bool) $user->suspended_at, 'balance' => $this->money((float) $user->wallet_balance)['formatted'],
                ] : null,
            ] + $this->shape($t),
        ]);
    }

    // ═════════════════════════ The list ═════════════════════════

    private function matching(string $status, string $q)
    {
        return DB::table('wallet_transactions')
            ->when($status !== '', fn ($x) => $x->where('status', $status))
            ->when($q !== '', function ($x) use ($q) {
                // % and _ typed in the search box are ordinary letters, not wildcards.
                $like = '%' . addcslashes($q, '%_\\') . '%';
                $x->where(function ($w) use ($like) {
                    $w->where('reference', 'like', $like)->orWhere('note', 'like', $like)
                        ->when($this->has('gateway_ref'), fn ($g) => $g->orWhere('gateway_ref', 'like', $like))
                        ->orWhereIn('user_id', fn ($u) => $u->select('id')->from('users')->where('email', 'like', $like)->orWhere('name', 'like', $like));
                });
            });
    }

    private function shape(object $t): array
    {
        $amount  = (float) $t->amount;
        $status  = strtolower((string) ($t->status ?? 'settled')) ?: 'settled';
        $settled = $status === 'settled';

        return [
            'ref'     => $t->reference,
            'type'    => (string) $t->type,
            'title'   => $t->type === 'adjustment' ? ($amount >= 0 ? __('Added by admin') : __('Removed by admin')) : $this->name((string) $t->type),
            'note'    => (string) $t->note,
            'amount'  => ($amount >= 0 ? '+' : '−') . $this->money(abs($amount))['formatted'],
            'in'      => $amount >= 0,
            'settled' => $settled,
            'tone'    => $settled ? 'ok' : ($status === 'pending' ? 'wait' : 'off'),
            'status'  => match ($status) { 'settled' => __('Done'), 'pending' => __('Waiting'), 'failed' => __('Failed'), default => ucfirst($status) },
            // Only a finished movement changed the wallet.
            'before'  => $settled && $t->balance_after !== null ? $this->money(round((float) $t->balance_after - $amount, 2))['formatted'] : null,
            'after'   => $settled && $t->balance_after !== null ? $this->money((float) $t->balance_after)['formatted'] : null,
        ];
    }

    private function name(string $type, bool $many = false): string
    {
        return match ($type) {
            'topup'      => $many ? __('Top-ups') : __('Money added'),
            'purchase'   => $many ? __('Purchases') : __('Purchase'),
            'refund'     => $many ? __('Refunds') : __('Refund'),
            'reversal'   => $many ? __('Reversals') : __('Reversal'),
            'adjustment' => $many ? __('By admin') : __('Changed by admin'),
            default      => ucfirst(str_replace('_', ' ', $type)),
        };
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
     * Totals for the whole ledger in one query. Only finished movements count.
     * "Added" is real money in: refunds are money coming back, not new money.
     * "Spent" is what customers paid and did not get back.
     */
    private function totals(): array
    {
        $has  = $this->has('status');
        $rows = DB::table('wallet_transactions')
            ->selectRaw('type, ' . ($has ? 'status' : "'settled' AS status") . ', COUNT(*) AS n, SUM(amount) AS t')
            ->groupBy(...($has ? ['type', 'status'] : ['type']))->get();

        $sum   = fn (string $type) => (float) $rows->where('type', $type)->where('status', 'settled')->sum('t');
        $types = [];
        foreach ($rows as $r) {
            $types[(string) $r->type] = ($types[(string) $r->type] ?? 0) + (int) $r->n;
        }

        return ['types' => $types, 'stats' => [
            'added'   => $this->money($sum('topup')),
            'spent'   => $this->money(max(0, abs($sum('purchase')) - $sum('refund') - $sum('reversal'))),
            'back'    => $this->money($sum('refund')),
            'pending' => (int) $rows->where('status', 'pending')->sum('n'),
            'held'    => $this->money((float) DB::table('users')->sum('wallet_balance')),
        ]];
    }

    /** Money added and money spent (less refunds) on each of the last 7 days, oldest first. */
    private function week(): array
    {
        $from = today()->copy()->subDays(6);
        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $d = $from->copy()->addDays($i);
            $days[$d->format('Y-m-d')] = ['name' => $i === 6 ? __('Today') : $d->format('D'), 'added' => 0.0, 'spent' => 0.0];
        }

        DB::table('wallet_transactions')->where('created_at', '>=', $from)
            ->when($this->has('status'), fn ($x) => $x->where('status', 'settled'))
            ->whereIn('type', ['topup', 'purchase', 'refund', 'reversal'])
            ->selectRaw('DATE(created_at) AS day, type, SUM(amount) AS t')->groupByRaw('DATE(created_at), type')->get()
            ->each(function ($r) use (&$days) {
                if (isset($days[$r->day])) {
                    $r->type === 'topup'
                        ? $days[$r->day]['added'] += (float) $r->t
                        : $days[$r->day]['spent'] += $r->type === 'purchase' ? abs((float) $r->t) : -(float) $r->t;
                }
            });

        $top = max(1, max(array_column($days, 'added')), max(array_column($days, 'spent')));

        return array_values(array_map(function ($d) use ($top) {
            $spent = max(0, $d['spent']);

            return ['name' => $d['name'], 'added' => $this->money($d['added']), 'spent' => $this->money($spent),
                'h_added' => round(max(0, $d['added']) / $top * 100, 1), 'h_spent' => round($spent / $top * 100, 1)];
        }, $days));
    }

    // ═════════════════════════ Its order ═════════════════════════

    /** The customer's order this movement paid for or refunded, or null. */
    private function order(object $t): ?string
    {
        if ($t->type === 'topup') {
            return null;
        }
        if (! empty($t->verification_id)) {
            return DB::table('verifications')->where('id', $t->verification_id)->where('user_id', $t->user_id)->value('reference');
        }

        // A refund uses the order's reference with an R in front. Admin refunds name the order in the note.
        preg_match_all('/[A-Z0-9][A-Z0-9_-]{3,}/', (string) $t->note, $m);
        $try = array_slice(array_values(array_unique(array_filter([$t->reference, str_starts_with($t->reference, 'R') ? substr($t->reference, 1) : null, ...$m[0]]))), 0, 12);

        foreach (self::ORDERS as $table) {
            if (DB::getSchemaBuilder()->hasTable($table)
                && ($ref = DB::table($table)->where('user_id', $t->user_id)->whereIn('reference', $try)->value('reference'))) {
                return $ref;
            }
        }

        return null;
    }

    // ═════════════════════════ Helpers ═════════════════════════

    private function has(string $column): bool
    {
        return in_array($column, $this->columns ??= DB::getSchemaBuilder()->getColumnListing('wallet_transactions'), true);
    }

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