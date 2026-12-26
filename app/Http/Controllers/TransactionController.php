<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The customer's own wallet history: every credit and debit, with the balance
 * after each one. Search, type and date are all done here, over the whole
 * history, not only the rows on the screen.
 */
class TransactionController extends Controller
{
    private const TYPES = ['all', 'in', 'out', 'topup', 'purchase', 'refund'];
    private const DATES = ['all', 'today', '7', '30', 'month'];

    public function index(Request $request)
    {
        $userId = (int) $request->user()->id;
        $type   = $this->pick($request->query('type'), self::TYPES);
        $date   = $this->pick($request->query('date'), self::DATES);
        $search = is_string($q = $request->query('q')) ? mb_substr(trim($q), 0, 60) : '';

        $query = DB::table('wallet_transactions')->where('user_id', $userId);

        match ($type) {
            'in'       => $query->where('amount', '>=', 0),
            'out'      => $query->where('amount', '<', 0),
            'topup'    => $query->where('type', 'topup'),
            'purchase' => $query->where('type', 'purchase'),
            'refund'   => $query->whereIn('type', ['refund', 'reversal']),
            default    => null,
        };

        $since = match ($date) {
            'today' => now()->startOfDay(),
            '7'     => now()->subDays(6)->startOfDay(),
            '30'    => now()->subDays(29)->startOfDay(),
            'month' => now()->startOfMonth(),
            default => null,
        };
        if ($since) {
            $query->where('created_at', '>=', $since);
        }

        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where(fn ($w) => $w->where('reference', 'like', $like)->orWhere('note', 'like', $like));
        }

        $rows = $query->orderByDesc('id')->paginate(20)->withQueryString();

        return view('transactions.index', [
            'tx'        => collect($rows->items())->map(fn ($t) => $this->present($t)),
            'paginator' => $rows,
            'type'      => $type,
            'date'      => $date,
            'search'    => $search,
            'balance'   => $this->format((float) $request->user()->wallet_balance),
            'in'        => $this->format($this->added($userId)),
            'out'       => $this->format($this->spent($userId)),
        ]);
    }

    /** One allowed value, or the first one ("all") for anything else in the address. */
    private function pick(mixed $value, array $allowed): string
    {
        return is_string($value) && in_array($value, $allowed, true) ? $value : $allowed[0];
    }

    private function present(object $t): array
    {
        $at     = \Illuminate\Support\Carbon::parse($t->created_at);
        $amount = (float) $t->amount;
        $status = strtolower($t->status ?? 'settled');

        return [
            'ref'     => $t->reference,
            'type'    => $t->type,
            'credit'  => $amount >= 0,
            'amount'  => ($amount >= 0 ? '+' : '−') . $this->format(abs($amount)),
            'balance' => $t->balance_after === null ? null : $this->format((float) $t->balance_after),
            'note'    => $t->note,
            'settled' => $status === 'settled',
            'status'  => $status === 'settled' ? __('Completed') : ucfirst($status),
            'day'     => $at->isToday() ? __('Today') : ($at->isYesterday() ? __('Yesterday') : $at->translatedFormat($at->isCurrentYear() ? 'j F' : 'j F Y')),
            'time'    => $at->format('H:i'),
            'when'    => $at->format('j M Y, H:i'),
        ];
    }

    /**
     * Money the customer put in: top-ups only. A refund is their own money
     * coming back, so it does not count.
     */
    private function added(int $userId): float
    {
        return (float) DB::table('wallet_transactions')
            ->where('user_id', $userId)
            ->where('type', 'topup')
            ->when(
                DB::getSchemaBuilder()->hasColumn('wallet_transactions', 'status'),
                fn ($q) => $q->where('status', 'settled')
            )
            ->sum('amount');
    }

    /**
     * Money spent on what was really delivered, across every shop. A number
     * that never got a code is not counted, and part refunds are taken off.
     */
    private function spent(int $userId): float
    {
        // table => [money column, statuses that count, refund column]
        $shops = [
            'verifications'   => ['price', ['completed'], null],
            'log_orders'      => ['total', ['delivered'], null],
            'telegram_orders' => ['total', ['delivered', 'partial'], 'refunded'],
            'follower_orders' => ['total', ['delivered', 'partial'], 'refunded'],
            'play_orders'     => ['total', ['done'], null],
            'proxy_orders'    => ['total', ['done'], null],
        ];

        $sum = 0.0;
        foreach ($shops as $table => [$money, $statuses, $back]) {
            if (! DB::getSchemaBuilder()->hasTable($table)) {
                continue;
            }
            $orders = DB::table($table)->where('user_id', $userId)->whereIn('status', $statuses);
            $sum   += (float) (clone $orders)->sum($money) - ($back ? (float) (clone $orders)->sum($back) : 0.0);
        }

        return $sum;
    }

    private function format(float $a): string
    {
        return $this->setting('numbers.currency.symbol', '₦') . number_format($a, (int) $this->setting('numbers.currency.decimals', 0));
    }

    private ?array $settingsCache = null;
    private function setting(string $key, mixed $default = null): mixed
    {
        if ($this->settingsCache === null) {
            $this->settingsCache = Cache::remember('settings', 300, function () {
                try {
                    return DB::table('settings')->get(['key', 'value', 'type'])
                        ->mapWithKeys(fn ($r) => [$r->key => match ($r->type) {
                            'int' => (int) $r->value, 'float' => (float) $r->value,
                            'bool' => filter_var($r->value, FILTER_VALIDATE_BOOL), default => $r->value,
                        }])->all();
                } catch (\Throwable) { return []; }
            });
        }
        return $this->settingsCache[$key] ?? $default;
    }
}