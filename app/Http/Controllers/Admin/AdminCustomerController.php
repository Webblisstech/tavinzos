<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Admin customer management: browse users, see everything about one, adjust
 * their wallet (fund/debit — locked and ledgered), and suspend/unsuspend.
 */
class AdminCustomerController extends Controller
{
    /** Every shop: name, money column, columns for the title. */
    private const SHOPS = [
        'verifications'   => ['Numbers', 'price', ['service']],
        'log_orders'      => ['Accounts', 'total', ['product_name', 'quantity']],
        'follower_orders' => ['Followers', 'total', ['platform', 'goal', 'quantity']],
        'telegram_orders' => ['Telegram', 'total', ['product_name']],
        'play_orders'     => ['Playground', 'total', ['tool']],
        'proxy_orders'    => ['Proxies', 'total', ['label', 'plan', 'quantity']],
    ];

    private const SORTS = ['balance' => 'wallet_balance', 'spent' => 'total_spent', 'new' => 'id'];

    private const PER_PAGE = 25;

    public function index(Request $request)
    {
        $q      = trim(mb_substr((string) $request->query('q'), 0, 100));
        $status = in_array($request->query('status'), ['active', 'suspended'], true) ? $request->query('status') : '';
        $sort   = array_key_exists((string) $request->query('sort'), self::SORTS) ? (string) $request->query('sort') : 'balance';

        // % and _ typed in the search box are ordinary letters, not wildcards.
        $like  = '%' . addcslashes($q, '%_\\') . '%';
        $found = fn () => DB::table('users')
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w
                ->where('name', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('ref_code', 'like', $like)))
            ->when($status === 'active', fn ($x) => $x->whereNull('suspended_at'))
            ->when($status === 'suspended', fn ($x) => $x->whereNotNull('suspended_at'));

        $total = $found()->count();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page  = min($pages, max(1, (int) $request->query('page', 1)));

        $rows = $found()
            ->orderByDesc(self::SORTS[$sort])
            ->when($sort !== 'new', fn ($x) => $x->orderByDesc('id'))
            ->forPage($page, self::PER_PAGE)
            ->get(['id', 'name', 'email', 'phone', 'wallet_balance', 'total_spent', 'suspended_at', 'created_at'])
            ->map(fn ($u) => [
                'id'        => $u->id,
                'name'      => $u->name,
                'email'     => $u->email,
                'phone'     => $u->phone,
                'balance'   => $this->money((float) $u->wallet_balance),
                'spent'     => $this->money((float) $u->total_spent),
                'suspended' => (bool) $u->suspended_at,
                'joined'    => $u->created_at,
            ]);

        return view('admin.customers.index', [
            'rows'    => $rows,
            'stats'   => [
                'total'     => DB::table('users')->count(),
                'suspended' => DB::table('users')->whereNotNull('suspended_at')->count(),
                'new'       => DB::table('users')->where('created_at', '>=', now()->subDays(7))->count(),
                'held'      => $this->money((float) DB::table('users')->sum('wallet_balance')),
            ],
            'filters' => ['q' => $q, 'status' => $status, 'sort' => $sort],
            'found'   => $total,
            'page'    => $page,
            'pages'   => $pages,
            'from'    => $total ? ($page - 1) * self::PER_PAGE + 1 : 0,
        ]);
    }

    public function show(Request $request, int $id)
    {
        $u = DB::table('users')->where('id', $id)->first();
        abort_unless($u, 404);

        $ledger = DB::table('wallet_transactions')
            ->where('user_id', $id)->orderByDesc('id')->limit(20)->get()
            ->map(fn ($t) => [
                'type'    => match ($t->type) {
                    'topup'      => __('Money added'),
                    'purchase'   => __('Purchase'),
                    'refund'     => __('Refund'),
                    'adjustment' => (float) $t->amount >= 0 ? __('Added by admin') : __('Removed by admin'),
                    default      => ucfirst(str_replace('_', ' ', (string) $t->type)),
                },
                'amount'  => ((float) $t->amount >= 0 ? '+' : '−') . $this->money(abs((float) $t->amount))['formatted'],
                'credit'  => (float) $t->amount >= 0,
                'settled' => strtolower((string) ($t->status ?? 'settled')) === 'settled',
                'status'  => ucfirst((string) ($t->status ?? '')),
                'note'    => $t->note,
                'at'      => $t->created_at,
            ]);

        $added = (float) DB::table('wallet_transactions')->where('user_id', $id)
            ->where('type', 'topup')->where('status', 'settled')->sum('amount');

        [$orders, $counts] = $this->orders($id);

        return view('admin.customers.show', [
            'u' => [
                'id'         => $u->id,
                'name'       => $u->name,
                'email'      => $u->email,
                'phone'      => $u->phone,
                'balance'    => $this->money((float) $u->wallet_balance),
                'spent'      => $this->money((float) $u->total_spent),
                'added'      => $this->money($added),
                'earned'     => $this->money((float) ($u->affiliate_earned ?? 0)),
                'ref_code'   => $u->ref_code,
                'referrer'   => $u->referred_by ? DB::table('users')->where('id', $u->referred_by)->first(['id', 'name']) : null,
                'referred'   => DB::table('users')->where('referred_by', $id)->count(),
                'suspended'  => $u->suspended_at,
                'suspended_reason' => $u->suspended_reason ?? null,
                'verified'   => (bool) $u->email_verified_at,
                'joined'     => $u->created_at,
                'raw_spent'     => (float) $u->total_spent,
                'raw_earned'    => (float) ($u->affiliate_earned ?? 0),
                'referred_by'   => $u->referred_by,
                'referral_paid' => (bool) ($u->referral_paid ?? false),
                'va_number'     => $u->va_account_number,
                'va_name'       => $u->va_account_name,
                'va_bank'       => $u->va_bank_name,
            ],
            'ledger'   => $ledger,
            'orders'   => $orders,
            'counts'   => $counts,
            'symbol'   => (string) $this->setting('numbers.currency.symbol'),
            'decimals' => (int) $this->setting('numbers.currency.decimals'),
            // One money form can be used once, however many times it is sent.
            'once'     => Str::lower(Str::random(24)),
        ]);
    }

    /** The newest orders from every shop, and how many in each. Never reads delivered logins or proxies. */
    private function orders(int $id): array
    {
        $rows   = collect();
        $counts = [];

        foreach (self::SHOPS as $table => [$shop, $money, $columns]) {
            if (! DB::getSchemaBuilder()->hasTable($table)) {
                continue;
            }
            $counts[__($shop)] = DB::table($table)->where('user_id', $id)->count();

            DB::table($table)->where('user_id', $id)->orderByDesc('id')->limit(12)
                ->get([...$columns, 'reference', 'status', 'created_at', "$money as paid"])
                ->each(fn ($o) => $rows->push([
                    'shop'   => $table,
                    'title'  => $this->title($table, $o),
                    'amount' => $this->money((float) $o->paid)['formatted'],
                    'at'     => $o->created_at,
                    // Only numbers and accounts have an order page in admin.
                    'url'    => in_array($table, ['verifications', 'log_orders'], true) ? route('admin.orders.show', $o->reference) : null,
                ] + $this->state((string) $o->status)));
        }

        return [$rows->sortByDesc('at')->take(12)->values(), $counts];
    }

    private function title(string $table, object $o): string
    {
        $many = isset($o->quantity) && (int) $o->quantity > 1 ? $o->quantity . ' × ' : '';

        return match ($table) {
            'verifications'   => $o->service ?: __('Number'),
            'log_orders'      => $many . $o->product_name,
            'follower_orders' => number_format((int) $o->quantity) . ' ' . (['tiktok' => 'TikTok', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'twitter' => 'X'][$o->platform] ?? ucfirst((string) $o->platform)) . ' ' . $o->goal,
            'telegram_orders' => (string) $o->product_name,
            'play_orders'     => match (str_replace('_hd', '', (string) $o->tool)) {
                'image' => __('Picture'), 'video' => __('Video'), 'background' => __('Background removed'), 'voice' => __('Voice'), default => __('Playground'),
            },
            default           => $many . $o->label . ', ' . $o->plan,
        };
    }

    /** The same status words customers see. "tone" is ok, wait or off. */
    private function state(string $status): array
    {
        [$tone, $label] = match (strtolower($status)) {
            'completed'                               => ['ok', __('Completed')],
            'delivered'                               => ['ok', __('Delivered')],
            'done'                                    => ['ok', __('Ready')],
            'partial'                                 => ['ok', __('Partly delivered')],
            'waiting'                                 => ['wait', __('Waiting')],
            'review'                                  => ['wait', __('To check')],
            'new', 'pending', 'sending', 'processing' => ['wait', __('In progress')],
            'cancelled', 'canceled'                   => ['off', __('Cancelled')],
            'refunded'                                => ['off', __('Refunded')],
            default                                   => ['off', ucfirst($status)],
        };

        return ['tone' => $tone, 'status' => $label];
    }

    /** Add or remove wallet money. Locked, written in the ledger, and applied once however many times the form is sent. */
    public function adjust(Request $request, int $id)
    {
        $data = $request->validate([
            'direction' => ['required', 'in:credit,debit'],
            'amount'    => ['required', 'numeric', 'min:0.01', 'max:100000000'],
            'note'      => ['nullable', 'string', 'max:200'],
            'once'      => ['required', 'string', 'regex:/^[a-z0-9]{24}$/'],
        ]);

        // The same form always gives the same reference, so a second send is noticed.
        $reference = 'ADJ' . strtoupper(substr(hash('sha256', $id . '|' . $data['once']), 0, 9));

        $result = DB::transaction(function () use ($id, $data, $reference) {
            $user = DB::table('users')->where('id', $id)->lockForUpdate()->first();
            if (! $user) {
                return ['ok' => false, 'msg' => __('Customer not found.')];
            }

            $amount  = round((float) $data['amount'], 2);
            $signed  = $data['direction'] === 'credit' ? $amount : -$amount;
            $balance = (float) $user->wallet_balance;

            $before = DB::table('wallet_transactions')->where('reference', $reference)->first();
            if ($before) {
                return abs((float) $before->amount - $signed) < 0.01
                    ? ['ok' => true, 'msg' => __('Already done. It was applied once only.')]
                    : ['ok' => false, 'msg' => __('Nothing was changed. That form was already used, please try again.')];
            }

            if ($signed < 0 && $balance + $signed < 0) {
                return ['ok' => false, 'msg' => __('Nothing was changed. That is more than the customer has.')];
            }

            $after = round($balance + $signed, 2);
            DB::table('users')->where('id', $id)->update(['wallet_balance' => $after]);

            DB::table('wallet_transactions')->insert([
                'user_id'       => $id,
                'reference'     => $reference,
                'type'          => 'adjustment',
                'status'        => 'settled',
                'amount'        => $signed,
                'balance_after' => $after,
                'currency'      => (string) $this->setting('numbers.currency.code', 'NGN'),
                'note'          => 'Admin ' . $data['direction'] . (! empty($data['note']) ? ' · ' . $data['note'] : ''),
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);

            return ['ok' => true, 'msg' => __($signed > 0 ? ':amt added. New balance :new.' : ':amt removed. New balance :new.', [
                'amt' => $this->money($amount)['formatted'],
                'new' => $this->money($after)['formatted'],
            ])];
        });

        return back()->with($result['ok'] ? 'status' : 'error', $result['msg']);
    }

    /** Suspend or unsuspend an account. */
    public function suspend(Request $request, int $id)
    {
        $data = $request->validate([
            'action' => ['required', 'in:suspend,unsuspend'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $user = DB::table('users')->where('id', $id)->first();
        abort_unless($user, 404);

        if ($data['action'] === 'suspend') {
            DB::table('users')->where('id', $id)->update([
                'suspended_at'     => now(),
                'suspended_reason' => $data['reason'] ?? null,
                'updated_at'       => now(),
            ]);
            $msg = __('Account suspended.');
        } else {
            DB::table('users')->where('id', $id)->update([
                'suspended_at'     => null,
                'suspended_reason' => null,
                'updated_at'       => now(),
            ]);
            $msg = __('Account reinstated.');
        }

        return back()->with('status', $msg);
    }

    /**
     * Edit the customer's details. The wallet balance is not here on purpose: this
     * form may sit open while the customer is buying, and saving it would put an old
     * balance back. Money is only changed by adjust().
     */
    public function updateProfile(Request $request, int $id)
    {
        abort_unless(DB::table('users')->where('id', $id)->exists(), 404);

        $data = $request->validate([
            'name'              => ['required', 'string', 'max:255'],
            'email'             => ['required', 'email', 'max:255', 'unique:users,email,' . $id],
            'phone'             => ['nullable', 'string', 'max:32'],
            'verified'          => ['nullable', 'boolean'],
            'ref_code'          => ['nullable', 'string', 'max:12', 'unique:users,ref_code,' . $id],
            'referred_by'       => ['nullable', 'integer', 'exists:users,id'],
            'total_spent'       => ['nullable', 'numeric', 'min:0'],
            'was_spent'         => ['nullable', 'numeric'],
            'affiliate_earned'  => ['nullable', 'numeric', 'min:0'],
            'was_earned'        => ['nullable', 'numeric'],
            'referral_paid'     => ['nullable', 'boolean'],
            'va_account_number' => ['nullable', 'string', 'max:20'],
            'va_account_name'   => ['nullable', 'string', 'max:255'],
            'va_bank_name'      => ['nullable', 'string', 'max:60'],
        ]);

        // A customer can't be their own referrer.
        $referredBy = $data['referred_by'] ?? null;
        if ((int) $referredBy === $id) {
            $referredBy = null;
        }

        DB::transaction(function () use ($id, $data, $request, $referredBy) {
            $user = DB::table('users')->where('id', $id)->lockForUpdate()->first();

            $values = [
                'name'              => $data['name'],
                'email'             => $data['email'],
                'phone'             => $data['phone'] ?? null,
                'email_verified_at' => $request->boolean('verified')
                    ? ($user->email_verified_at ?? now()) : null,
                'ref_code'          => $data['ref_code'] ?? $user->ref_code,
                'referred_by'       => $referredBy,
                'referral_paid'     => $request->boolean('referral_paid'),
                'va_account_number' => $data['va_account_number'] ?? null,
                'va_account_name'   => $data['va_account_name'] ?? null,
                'va_bank_name'      => $data['va_bank_name'] ?? null,
                'updated_at'        => now(),
            ];

            // These two also move by themselves, so write them only if the admin typed a new number.
            foreach (['total_spent' => 'was_spent', 'affiliate_earned' => 'was_earned'] as $field => $was) {
                if (isset($data[$field], $data[$was]) && abs((float) $data[$field] - (float) $data[$was]) >= 0.01) {
                    $values[$field] = round((float) $data[$field], 2);
                }
            }

            DB::table('users')->where('id', $id)->update($values);
        });

        return back()->with('status', __('Customer updated.'));
    }

    /** Sign in as this customer (impersonation). Admin can return afterwards. */
    public function loginAs(Request $request, int $id)
    {
        $target = \App\Models\User::find($id);
        abort_unless($target, 404);

        if ($target->suspended_at !== null) {
            return back()->with('error', __('Cannot sign in as a suspended customer. Reinstate them first.'));
        }

        // Remember who we really are so we can switch back.
        $request->session()->put('impersonator_admin_id', auth('admin')->id());

        // Log in on the web guard as the customer.
        auth('web')->loginUsingId($id);

        return redirect(route('dashboard'))->with('status', __('You are now viewing as :name.', ['name' => $target->name]));
    }

    /** Set a new password for the customer (admin-initiated reset). */
    public function resetPassword(Request $request, int $id)
    {
        abort_unless(DB::table('users')->where('id', $id)->exists(), 404);

        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        DB::table('users')->where('id', $id)->update([
            'password'   => \Illuminate\Support\Facades\Hash::make($data['password']),
            'updated_at' => now(),
        ]);

        return back()->with('status', __('Password reset. Share the new password with the customer securely.'));
    }

    // ── money helpers ────────────────────────────────────────────────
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
        return $this->settingsCache[$key] ?? $default ?? config('services.' . $key);
    }
    private function money(float $a): array
    {
        return ['amount' => $a, 'formatted' => $this->setting('numbers.currency.symbol')
            . number_format($a, (int) $this->setting('numbers.currency.decimals'))];
    }
}