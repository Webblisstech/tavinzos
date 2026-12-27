<?php

namespace App\Http\Controllers;

use App\Support\BulkPrice;
use App\Support\ContactGuard;
use App\Support\SellerMoney;
use App\Support\StockText;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Selling for users: apply, list products, send stock, see earnings, withdraw.
 * A seller can only ever reach their own rows; every lookup is tied to their id.
 */
class SellerController extends Controller
{
    private const MAX_PER_UPLOAD  = 2000;
    private const BANK_WAIT_HOURS = 24;

    public const REASONS = [
        'not_working' => 'It does not work',
        'different'   => 'It is not what was described',
        'used'        => 'It was already used or sold',
        'stolen'      => 'It belongs to someone else',
    ];

    public function index(Request $request)
    {
        $seller = $this->seller($request);
        $data   = ['seller' => $seller, 'rules' => SellerMoney::rules(), 'categories' => $this->categories()];

        if (! $seller || $seller->status !== 'approved') {
            return view('seller.apply', $data);
        }

        $count = fn (string $status) => DB::table('log_items')->selectRaw('COUNT(*)')
            ->whereColumn('log_items.log_product_id', 'log_products.id')->where('log_items.status', $status);

        return view('seller.index', $data + [
            'balance'  => SellerMoney::balance($seller->id),
            'products' => DB::table('log_products')->where('seller_id', $seller->id)
                ->select('log_products.*')->selectSub($count('available'), 'stock')->selectSub($count('sold'), 'sold')
                ->orderByDesc('id')->get(),
            'uploads'  => DB::table('seller_uploads')->where('seller_id', $seller->id)->whereIn('status', ['pending', 'refused'])
                ->orderByDesc('id')->limit(100)->get(['id', 'log_product_id', 'quantity', 'status', 'note', 'created_at'])->groupBy('log_product_id'),
            'sales'    => DB::table('seller_earnings')->join('log_orders', 'log_orders.id', '=', 'seller_earnings.log_order_id')
                ->where('seller_earnings.seller_id', $seller->id)->orderByDesc('seller_earnings.id')->limit(30)
                ->get(['seller_earnings.*', 'log_orders.product_name', 'log_orders.quantity']),
            'payouts'  => DB::table('seller_withdrawals')->where('seller_id', $seller->id)->orderByDesc('id')->limit(10)->get(),
            'bankWait' => $this->bankWait($seller),
        ]);
    }

    public function apply(Request $request)
    {
        $seller = $this->seller($request);
        abort_if($seller && $seller->status !== 'refused', 403);

        $data = $request->validate([
            'shop_name' => ['required', 'string', 'min:3', 'max:60', Rule::unique('sellers', 'shop_name')->ignore($seller?->id)],
            'full_name' => ['required', 'string', 'min:5', 'max:120'],
            'phone'     => ['required', 'string', 'regex:/^\+?[0-9 ()-]{7,25}$/'],
            'about'     => ['required', 'string', 'min:20', 'max:1000'],
            'agree'     => ['accepted'],
        ]);
        unset($data['agree']);
        $this->noContacts('shop_name', $data['shop_name']);

        DB::table('sellers')->updateOrInsert(['user_id' => $request->user()->id], $data + [
            'status'     => 'pending',
            'note'       => null,
            'agreed_at'  => now(),
            'chat_rules_at' => now(),            // the box they ticked includes the chat rule
            'agreed_ip'  => $request->ip(),
            'created_at' => $seller->created_at ?? now(),
            'updated_at' => now(),
        ]);

        return back()->with('status', __('Your application was sent. We will check it soon.'));
    }

    // ───────────────────────── Products ─────────────────────────

    public function store(Request $request)
    {
        $seller = $this->approved($request);
        $data   = $this->product($request);
        $items  = $this->stock($request);

        DB::transaction(function () use ($seller, $data, $items, $request) {
            $id = DB::table('log_products')->insertGetId($data + [
                'seller_id'     => $seller->id,
                'slug'          => (Str::slug($data['name']) ?: 'product') . '-' . Str::lower(Str::random(6)),
                'review_status' => 'pending',
                'is_active'     => true,
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);
            $this->queue($seller->id, $id, $items, $request);
        });

        return back()->with('status', __('Product sent. It goes on sale after we check it.'));
    }

    public function update(Request $request, int $product)
    {
        $seller = $this->approved($request);
        $row    = $this->mine($seller, $product);
        $data   = $this->product($request);

        // Prices can change at once. Anything that says what the product IS is checked again.
        $again = $row->review_status === 'refused' || isset($data['image']);
        foreach (['name', 'log_category_id', 'kind', 'country', 'instructions'] as $key) {
            $again = $again || (string) ($row->$key ?? '') !== (string) ($data[$key] ?? '');
        }

        DB::table('log_products')->where('id', $row->id)->where('seller_id', $seller->id)->update($data
            + ($again ? ['review_status' => 'pending', 'review_note' => null] : [])
            + ['updated_at' => now()]);

        return back()->with('status', $again ? __('Saved. We will check the changes before it is on sale again.') : __('Saved.'));
    }

    public function addStock(Request $request, int $product)
    {
        $seller = $this->approved($request);
        $row    = $this->mine($seller, $product);
        $items  = $this->stock($request);

        $this->queue($seller->id, $row->id, $items, $request);

        return back()->with('status', count($items) . ' ' . __('sent. They go on sale after we check them.'));
    }

    public function pause(Request $request, int $product)
    {
        $seller = $this->approved($request);
        $row    = $this->mine($seller, $product);

        DB::table('log_products')->where('id', $row->id)->update(['seller_paused' => ! $row->seller_paused, 'updated_at' => now()]);

        return back()->with('status', $row->seller_paused ? __('Back on sale.') : __('Paused. Buyers cannot see it.'));
    }

    // ─────────────────────────── Money ──────────────────────────

    public function bank(Request $request)
    {
        $seller = $this->approved($request);
        $data   = $request->validate([
            'bank_name'      => ['required', 'string', 'max:80'],
            'account_number' => ['required', 'digits_between:6,20'],
            'account_name'   => ['required', 'string', 'max:120'],
        ]);

        $same = $seller->account_number === $data['account_number'] && $seller->bank_name === $data['bank_name'];

        // The wait applies to a change, not to the first time details are added.
        DB::table('sellers')->where('id', $seller->id)->update($data + [
            'bank_changed_at' => $same || ! $seller->account_number ? $seller->bank_changed_at : now(),
            'updated_at'      => now(),
        ]);

        return back()->with('status', __('Bank details saved.'));
    }

    public function withdraw(Request $request)
    {
        $seller = $this->approved($request);
        $min    = (float) SellerMoney::rules()->min_withdrawal;
        $data   = $request->validate(['amount' => ['required', 'numeric', 'min:' . $min, 'decimal:0,2']]);
        $amount = round((float) $data['amount'], 2);

        if (! $seller->account_number) {
            throw ValidationException::withMessages(['amount' => __('Add your bank details first.')]);
        }
        if ($until = $this->bankWait($seller)) {
            throw ValidationException::withMessages(['amount' => __('Your bank details changed. To keep your money safe you can withdraw after :t.', ['t' => $until->format('j M, H:i')])]);
        }

        $due = DB::transaction(function () use ($seller, $amount) {
            // Locking the seller means two requests at once are counted one after the other.
            DB::table('sellers')->where('id', $seller->id)->lockForUpdate()->first();

            if (DB::table('seller_withdrawals')->where('seller_id', $seller->id)->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages(['amount' => __('You already have a withdrawal waiting.')]);
            }
            if ($amount > SellerMoney::balance($seller->id)['ready']) {
                throw ValidationException::withMessages(['amount' => __('That is more than you can withdraw now.')]);
            }

            DB::table('seller_withdrawals')->insert([
                'seller_id'      => $seller->id,
                'amount'         => $amount,
                'bank_name'      => $seller->bank_name,
                'account_number' => $seller->account_number,
                'account_name'   => $seller->account_name,
                'status'         => 'pending',
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);

            return SellerMoney::settle($seller->id);
        });

        // Referral rewards wait until a sale is final, so a refunded order never earns one.
        foreach ($due as $sale) {
            try {
                \App\Support\Referral::recordSpend((int) $sale->user_id, (float) $sale->fee);
            } catch (\Throwable $e) {
                Log::error('Seller sale: referral not recorded', ['earning' => $sale->id, 'error' => $e->getMessage()]);
            }
        }

        return back()->with('status', __('Withdrawal requested. We will pay it to your bank.'));
    }

    // ───────────────────── A buyer has a problem ─────────────────

    public function reports(Request $request)
    {
        return view('seller.reports', [
            'reasons' => self::REASONS,
            'orders'  => DB::table('seller_earnings')
                ->join('log_orders', 'log_orders.id', '=', 'seller_earnings.log_order_id')
                ->join('sellers', 'sellers.id', '=', 'seller_earnings.seller_id')
                ->leftJoin('seller_reports', 'seller_reports.log_order_id', '=', 'log_orders.id')
                ->where('log_orders.user_id', $request->user()->id)
                ->where(fn ($q) => $q->whereNotNull('seller_reports.id')
                    ->orWhere(fn ($q) => $q->where('seller_earnings.status', 'held')->where('seller_earnings.release_at', '>', now())))
                ->orderByDesc('log_orders.id')->limit(50)
                ->get(['log_orders.id', 'log_orders.reference', 'log_orders.product_name', 'log_orders.quantity', 'log_orders.total', 'log_orders.created_at',
                    'seller_earnings.release_at', 'sellers.shop_name', 'seller_reports.status as report', 'seller_reports.note as answer']),
        ]);
    }

    public function report(Request $request, int $order)
    {
        $data = $request->validate([
            'reason'  => ['required', Rule::in(array_keys(self::REASONS))],
            'details' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $row = DB::table('log_orders')->where('id', $order)->where('user_id', $request->user()->id)->first();
        abort_unless($row, 404);

        $done = DB::transaction(function () use ($row, $data) {
            // One report for each order, and once decided it stays decided.
            if (DB::table('seller_reports')->where('log_order_id', $row->id)->exists()) {
                return false;
            }

            // Freezes the seller's money, only while it is still being held.
            $frozen = DB::table('seller_earnings')->where('log_order_id', $row->id)->where('status', 'held')
                ->where('release_at', '>', now())->update(['status' => 'disputed', 'updated_at' => now()]);

            if ($frozen !== 1) {
                return false;
            }

            DB::table('seller_reports')->insert($data + [
                'seller_id'    => DB::table('seller_earnings')->where('log_order_id', $row->id)->value('seller_id'),
                'log_order_id' => $row->id,
                'user_id'      => $row->user_id,
                'status'       => 'open',
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);

            return true;
        });

        return $done
            ? back()->with('status', __('Report sent. The seller is not paid until we decide.'))
            : back()->withErrors(['reason' => __('This order can no longer be reported here. Please contact support.')]);
    }

    // ────────────────────────── Internals ───────────────────────

    private function seller(Request $request): ?object
    {
        return DB::table('sellers')->where('user_id', $request->user()->id)->first();
    }

    private function approved(Request $request): object
    {
        $seller = $this->seller($request);
        abort_unless($seller && $seller->status === 'approved', 403);

        return $seller;
    }

    private function mine(object $seller, int $product): object
    {
        $row = DB::table('log_products')->where('id', $product)->where('seller_id', $seller->id)->first();
        abort_unless($row, 404);

        return $row;
    }

    private function categories()
    {
        return DB::table('log_categories')->where('is_active', true)->orderBy('sort')->orderBy('name')->get(['id', 'name']);
    }

    private function bankWait(object $seller): ?\Illuminate\Support\Carbon
    {
        $until = $seller->bank_changed_at ? \Illuminate\Support\Carbon::parse($seller->bank_changed_at)->addHours(self::BANK_WAIT_HOURS) : null;

        return $until && $until->isFuture() ? $until : null;
    }

    private function product(Request $request): array
    {
        $data = $request->validate([
            'name'            => ['required', 'string', 'min:4', 'max:191'],
            'kind'            => ['required', Rule::in(['account', 'code'])],
            'log_category_id' => ['required', 'integer', Rule::exists('log_categories', 'id')->where('is_active', true)],
            'country'         => ['nullable', 'string', 'max:60'],
            'image'           => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'instructions'    => ['required', 'string', 'min:10', 'max:4000'],
            'price'           => ['required', 'numeric', 'min:1', 'max:10000000', 'decimal:0,2'],
            'max_per_order'   => ['required', 'integer', 'min:1', 'max:500'],
            'bulk'            => ['nullable', 'array'],
        ]);

        $this->noContacts('name', $data['name']);
        $this->noContacts('instructions', $data['instructions']);

        [$levels, $wrong] = BulkPrice::check($data['bulk'] ?? null, (float) $data['price'], (int) $data['max_per_order']);
        if ($wrong) {
            throw ValidationException::withMessages(['bulk' => $wrong]);
        }
        unset($data['bulk'], $data['image']);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        return $data + [
            'bulk_prices' => $levels ? json_encode($levels) : null,
            'previewable' => false,
            'category'    => DB::table('log_categories')->where('id', $data['log_category_id'])->value('name'),
        ];
    }

    /** Contact details cannot be hidden in a shop name or a product either. */
    private function noContacts(string $field, string $text): void
    {
        if (ContactGuard::check($text, true)) {
            throw ValidationException::withMessages([$field => __('Take out phone numbers, emails and other apps like WhatsApp. Buyers can message you here on the site.')]);
        }
    }

    /** Reads the stock a seller sent and refuses anything already on the site. */
    private function stock(Request $request): array
    {
        $request->validate([
            'paste'     => ['nullable', 'string', 'max:2000000'],
            'file'      => ['nullable', 'file', 'mimes:txt,csv', 'max:2048'],
            'delimiter' => ['required', Rule::in(['line', 'blank', 'comma'])],
            'own'       => ['accepted'],
        ], ['own.accepted' => __('Confirm that these are yours to sell.')]);

        $raw   = ($request->hasFile('file') ? $request->file('file')->get() . "\n\n" : '') . $request->input('paste', '');
        $raw   = mb_check_encoding($raw, 'UTF-8') ? $raw : mb_convert_encoding($raw, 'UTF-8', 'ISO-8859-1');
        $items = collect(StockText::split($raw, $request->input('delimiter')));

        $wrong = match (true) {
            $items->isEmpty() => __('Paste at least one, or choose a file.'),
            $items->count() > self::MAX_PER_UPLOAD => __('Send up to :n at a time.', ['n' => number_format(self::MAX_PER_UPLOAD)]),
            $items->unique('content')->count() < $items->count() => __('The same one is in your list more than once. Remove the extra and send again.'),
            self::known($items->pluck('content')->all()) > 0 => __('Some of these are already on the site, so they cannot be sold again.'),
            default => null,
        };
        if ($wrong) {
            throw ValidationException::withMessages(['paste' => $wrong]);
        }

        return $items->all();
    }

    /** How many of these are already in stock or already sold. */
    public static function known(array $contents): int
    {
        return collect($contents)->chunk(500)->sum(fn ($c) => DB::table('log_items')->whereIn('content', $c->values()->all())->count());
    }

    private function queue(int $sellerId, int $productId, array $items, Request $request): void
    {
        DB::table('seller_uploads')->insert([
            'seller_id'      => $sellerId,
            'log_product_id' => $productId,
            'items'          => Crypt::encryptString(json_encode($items)),
            'quantity'       => count($items),
            'status'         => 'pending',
            'agreed_ip'      => $request->ip(),
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);
    }
}