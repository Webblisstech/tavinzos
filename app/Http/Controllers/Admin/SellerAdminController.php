<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SellerController;
use App\Support\SellerMoney;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Admin: applications, products and stock to check, buyer reports, payouts, rules.
 * Every decision changes a row only while it is still waiting, so a double click
 * or two admins at once can never approve, refund or pay the same thing twice.
 */
class SellerAdminController extends Controller
{
    private const TABS = ['check', 'reports', 'payouts', 'sellers', 'rules'];

    public function index(Request $request)
    {
        $tab     = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'check';
        $waiting = fn () => DB::table('seller_uploads')->where('seller_uploads.status', 'pending')
            ->join('log_products', 'log_products.id', '=', 'seller_uploads.log_product_id')
            ->join('sellers', 'sellers.id', '=', 'seller_uploads.seller_id');
        $products = fn () => DB::table('log_products')->join('sellers', 'sellers.id', '=', 'log_products.seller_id')->where('review_status', 'pending');

        $data = ['tab' => $tab, 'rules' => SellerMoney::rules(), 'reasons' => SellerController::REASONS, 'counts' => [
            'check'   => DB::table('sellers')->where('status', 'pending')->count() + $products()->count() + $waiting()->where('review_status', 'approved')->count(),
            'reports' => DB::table('seller_reports')->where('status', 'open')->count(),
            'payouts' => DB::table('seller_withdrawals')->where('status', 'pending')->count(),
        ]];

        $data += match ($tab) {
            'check' => [
                'applications' => DB::table('sellers')->where('status', 'pending')->orderBy('updated_at')->limit(50)->get(),
                'products'     => $products()->orderBy('log_products.updated_at')->limit(50)->get(['log_products.*', 'sellers.shop_name']),
                'uploads'      => $waiting()->orderBy('seller_uploads.id')->limit(200)
                    ->get(['seller_uploads.id', 'seller_uploads.log_product_id', 'seller_uploads.quantity', 'seller_uploads.created_at', 'log_products.name', 'log_products.review_status', 'sellers.shop_name']),
            ],
            'reports' => ['reports' => DB::table('seller_reports')
                ->join('log_orders', 'log_orders.id', '=', 'seller_reports.log_order_id')
                ->join('sellers', 'sellers.id', '=', 'seller_reports.seller_id')
                ->leftJoin('users', 'users.id', '=', 'seller_reports.user_id')
                ->orderByRaw("seller_reports.status = 'open' DESC")->orderByDesc('seller_reports.id')->limit(100)
                ->get(['seller_reports.*', 'log_orders.product_name', 'log_orders.quantity', 'log_orders.total', 'log_orders.reference', 'sellers.shop_name', 'users.email'])],
            'payouts' => ['payouts' => DB::table('seller_withdrawals')->join('sellers', 'sellers.id', '=', 'seller_withdrawals.seller_id')
                ->orderByRaw("seller_withdrawals.status = 'pending' DESC")->orderByDesc('seller_withdrawals.id')->limit(100)
                ->get(['seller_withdrawals.*', 'sellers.shop_name', 'sellers.full_name'])],
            'sellers' => ['sellers' => DB::table('sellers')->leftJoin('users', 'users.id', '=', 'sellers.user_id')->whereNot('sellers.status', 'pending')
                ->orderBy('shop_name')->limit(300)->get(['sellers.*', 'users.email'])
                ->each(function ($s) {
                    $s->money   = SellerMoney::balance($s->id);
                    $s->sales   = DB::table('seller_earnings')->where('seller_id', $s->id)->count();
                    $s->reports = DB::table('seller_reports')->where('seller_id', $s->id)->count();
                })],
            default => [],
        };

        return view('admin.sellers.index', $data);
    }

    public function seller(Request $request, int $seller)
    {
        $data = $this->decision($request, ['approve', 'refuse', 'stop', 'restore']);
        [$from, $to] = ['approve' => ['pending', 'approved'], 'refuse' => ['pending', 'refused'], 'stop' => ['approved', 'stopped'], 'restore' => ['stopped', 'approved']][$data['do']];

        return $this->done(DB::table('sellers')->where('id', $seller)->where('status', $from)
            ->update(['status' => $to, 'note' => $data['note'], 'updated_at' => now()]) === 1,
            ['approve' => 'Seller approved.', 'refuse' => 'Application refused.', 'stop' => 'Seller stopped. Their products are off sale.', 'restore' => 'Seller can sell again.'][$data['do']]);
    }

    public function product(Request $request, int $product)
    {
        $data = $this->decision($request, ['approve', 'refuse']);
        $ok   = $data['do'] === 'approve';

        $sold = DB::transaction(function () use ($product, $ok, $data) {
            $changed = DB::table('log_products')->where('id', $product)->whereNotNull('seller_id')->where('review_status', 'pending')
                ->update(['review_status' => $ok ? 'approved' : 'refused', 'review_note' => $data['note'], 'updated_at' => now()]);
            if ($changed !== 1) {
                return null;
            }

            // The stock that came with the product was checked together with it.
            return $ok ? DB::table('seller_uploads')->where('log_product_id', $product)->where('status', 'pending')->pluck('id')->sum(fn ($id) => $this->release($id)) : 0;
        });

        return $this->done($sold !== null, $ok ? "Product approved with {$sold} in stock." : 'Product refused.');
    }

    public function stock(Request $request, int $upload)
    {
        $data = $this->decision($request, ['approve', 'refuse']);

        if ($data['do'] === 'refuse') {
            // Refused logins are wiped, not kept.
            return $this->done(DB::table('seller_uploads')->where('id', $upload)->where('status', 'pending')
                ->update(['status' => 'refused', 'note' => $data['note'], 'items' => null, 'updated_at' => now()]) === 1, 'Stock refused.');
        }

        $added = DB::transaction(fn () => $this->release($upload));

        return $this->done($added !== null, "{$added} added to stock.");
    }

    /** The waiting stock, for checking before it is approved. */
    public function viewStock(int $upload)
    {
        $row = DB::table('seller_uploads')->where('id', $upload)->where('status', 'pending')->first();
        abort_unless($row, 404);
        $items = collect(json_decode(Crypt::decryptString($row->items), true));

        return response()->json([
            'known' => SellerController::known($items->pluck('content')->all()),
            'items' => $items->take(200)->map(fn ($i) => ['content' => $i['content'], 'preview' => $i['preview_url']])->values(),
            'total' => $items->count(),
        ])->header('Cache-Control', 'no-store');
    }

    public function report(Request $request, int $report)
    {
        $data = $this->decision($request, ['refund', 'pay']);

        $ok = DB::transaction(function () use ($report, $data) {
            $row = DB::table('seller_reports')->where('id', $report)->where('status', 'open')->lockForUpdate()->first();
            if (! $row) {
                return false;
            }

            $moved = $data['do'] === 'refund'
                ? SellerMoney::refund($row->log_order_id)
                : DB::table('seller_earnings')->where('log_order_id', $row->log_order_id)->where('status', 'disputed')->update(['status' => 'held', 'updated_at' => now()]) === 1;

            return $moved && DB::table('seller_reports')->where('id', $report)
                ->update(['status' => $data['do'] === 'refund' ? 'refunded' : 'closed', 'note' => $data['note'], 'updated_at' => now()]) === 1;
        });

        return $this->done($ok, $data['do'] === 'refund' ? 'Buyer refunded to their wallet.' : 'Closed. The seller keeps the money.');
    }

    public function payout(Request $request, int $payout)
    {
        $data = $this->decision($request, ['paid', 'refuse']);

        return $this->done(DB::table('seller_withdrawals')->where('id', $payout)->where('status', 'pending')
            ->update(['status' => $data['do'] === 'paid' ? 'paid' : 'refused', 'note' => $data['note'], 'updated_at' => now()]) === 1,
            $data['do'] === 'paid' ? 'Marked as paid.' : 'Withdrawal refused. The money is back in the seller\'s balance.');
    }

    public function rules(Request $request)
    {
        $data = $request->validate([
            'fee_percent'    => ['required', 'numeric', 'min:0', 'max:90'],
            'hold_days'      => ['required', 'integer', 'min:1', 'max:60'],
            'min_withdrawal' => ['required', 'numeric', 'min:1', 'max:10000000'],
        ]);
        DB::table('seller_rules')->updateOrInsert(['id' => 1], $data);

        return back()->with('status', 'Rules saved. They apply to new sales.');
    }

    // ────────────────────────── Internals ───────────────────────

    /** Moves one waiting upload into the real stock. Null when it was already decided. */
    private function release(int $upload): ?int
    {
        $row = DB::table('seller_uploads')->where('id', $upload)->where('status', 'pending')->lockForUpdate()->first();
        if (! $row) {
            return null;
        }

        $added = 0;
        foreach (collect(json_decode(Crypt::decryptString($row->items), true))->chunk(500) as $chunk) {
            // Something may have been sold or sent by someone else while this waited.
            $known = DB::table('log_items')->whereIn('content', $chunk->pluck('content')->all())->pluck('content')->flip();
            $rows  = $chunk->reject(fn ($i) => isset($known[$i['content']]))->map(fn ($i) => $i + [
                'log_product_id' => $row->log_product_id, 'token' => Str::random(20), 'status' => 'available', 'created_at' => now(), 'updated_at' => now(),
            ])->values()->all();
            DB::table('log_items')->insert($rows);
            $added += count($rows);
        }

        DB::table('seller_uploads')->where('id', $upload)->update(['status' => 'approved', 'items' => null, 'updated_at' => now()]);

        return $added;
    }

    /** A "no" always needs a reason, because the seller or buyer reads it. */
    private function decision(Request $request, array $allowed): array
    {
        return $request->validate([
            'do'   => ['required', Rule::in($allowed)],
            'note' => [Rule::requiredIf(in_array($request->input('do'), ['refuse', 'stop'], true)), 'nullable', 'string', 'max:500'],
        ], ['note.required' => 'Write a short reason first. The seller will read it.']) + ['note' => null];
    }

    private function done(bool $ok, string $message)
    {
        return $ok ? back()->with('status', $message) : back()->withErrors(['do' => 'Nothing changed. Someone already decided this one.']);
    }
}