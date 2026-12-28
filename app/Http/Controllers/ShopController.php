<?php

namespace App\Http\Controllers;

use App\Support\ChatMedia;
use App\Support\ContactGuard;
use App\Support\SellerMoney;
use App\Support\Shop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Seller store pages, ratings, and the products a buyer saved. */
class ShopController extends Controller
{
    public function index()
    {
        return view('shop.index', ['sellers' => Shop::top()]);
    }

    public function show(Request $request, string $shop)
    {
        $seller = DB::table('sellers')->where('id', (int) $shop)->where('status', 'approved')->first();
        abort_unless($seller, 404);
        $user = $request->user();          // empty for a visitor

        $reviews = DB::table('product_reviews')->where('product_reviews.seller_id', $seller->id)->where('product_reviews.hidden', false);
        $count   = (clone $reviews)->count();

        return view('shop.show', [
            'seller'   => $seller,
            'info'     => Shop::sellers([$seller->id])->first(),
            'mine'     => $user && (int) $seller->user_id === (int) $user->id,
            'products' => Shop::products((int) ($user->id ?? 0), $seller->id)->sortByDesc('sold')->values(),
            'balance'  => ['amount' => (float) ($user->wallet_balance ?? 0), 'formatted' => SellerMoney::format((float) ($user->wallet_balance ?? 0))],
            'joined'   => Carbon::parse($seller->created_at ?? $seller->agreed_at),
            'good'     => $count ? (int) round((clone $reviews)->where('stars', '>=', 4)->count() / $count * 100) : null,
            'refunded' => DB::table('seller_earnings')->where('seller_id', $seller->id)->where('status', 'refunded')->count(),
            'reviews'  => $reviews->leftJoin('users', 'users.id', '=', 'product_reviews.user_id')->leftJoin('log_products', 'log_products.id', '=', 'product_reviews.log_product_id')
                ->orderByDesc('product_reviews.id')->limit(50)
                ->get(['product_reviews.*', 'users.name as buyer', 'log_products.name as product']),
        ]);
    }

    /** Open to everyone: it only ever shows the picture of a seller you approved. */
    public function photo(int $seller)
    {
        return ChatMedia::send(DB::table('sellers')->where('id', $seller)->where('status', 'approved')->value('photo'));
    }

    /** The seller changes their own picture and short text. */
    public function profile(Request $request)
    {
        $seller = DB::table('sellers')->where('user_id', $request->user()->id)->where('status', 'approved')->first();
        abort_unless($seller, 403);

        $request->validate([
            'photo'  => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
            'bio'    => ['nullable', 'string', 'max:300'],
            'remove' => ['nullable', 'boolean'],
        ]);
        $bio = trim((string) $request->input('bio'));
        $this->noContacts('bio', $bio);

        $new = ['bio' => $bio ?: null, 'updated_at' => now()];
        if ($request->hasFile('photo')) {
            $new['photo'] = ChatMedia::photo($request->file('photo'), 'shops', 480)['file'] ?? throw ValidationException::withMessages(['photo' => __('This picture could not be opened. Try another one.')]);
        } elseif ($request->boolean('remove')) {
            $new['photo'] = null;
        }
        DB::table('sellers')->where('id', $seller->id)->update($new);
        if (array_key_exists('photo', $new)) {
            ChatMedia::drop($seller->photo);
        }

        return back()->with('status', __('Store page saved.'));
    }

    /** Only the person who paid for the order can rate it. Sending it again changes it. */
    public function review(Request $request, int $order)
    {
        $row = DB::table('log_orders')->leftJoin('seller_earnings', 'seller_earnings.log_order_id', '=', 'log_orders.id')
            ->where('log_orders.id', $order)->where('log_orders.user_id', $request->user()->id)->where('log_orders.status', 'delivered')
            ->first(['log_orders.id', 'log_orders.log_product_id', 'seller_earnings.seller_id']);
        abort_unless($row, 404);

        $data = $request->validate(['stars' => ['required', 'integer', 'between:1,5'], 'body' => ['nullable', 'string', 'max:500']]);
        $body = trim((string) ($data['body'] ?? ''));
        $this->noContacts('body', $body);

        DB::transaction(function () use ($row, $request, $data, $body) {
            $new = ['stars' => $data['stars'], 'body' => $body ?: null, 'updated_at' => now()];
            // A review hidden by the admin stays hidden when it is edited.
            DB::table('product_reviews')->insertOrIgnore($new + ['log_order_id' => $row->id, 'log_product_id' => $row->log_product_id, 'seller_id' => $row->seller_id, 'user_id' => $request->user()->id, 'created_at' => now()]);
            DB::table('product_reviews')->where('log_order_id', $row->id)->where('user_id', $request->user()->id)->update($new);
        });

        return back()->with('status', __('Thank you. Your rating was saved.'));
    }

    public function reply(Request $request, int $review)
    {
        $data = $request->validate(['reply' => ['nullable', 'string', 'max:500']]);
        $text = trim((string) ($data['reply'] ?? ''));
        $this->noContacts('reply', $text);

        $mine = DB::table('product_reviews')->join('sellers', 'sellers.id', '=', 'product_reviews.seller_id')
            ->where('product_reviews.id', $review)->where('sellers.user_id', $request->user()->id)->where('sellers.status', 'approved')->exists();
        abort_unless($mine, 404);
        DB::table('product_reviews')->where('id', $review)->update(['reply' => $text ?: null, 'updated_at' => now()]);

        return back()->with('status', __('Reply saved.'));
    }

    /** The heart. The page says on or off, so pressing twice on a bad network cannot mix it up. */
    public function save(Request $request, string $slug): JsonResponse
    {
        $data    = $request->validate(['on' => ['required', 'boolean']]);
        $product = DB::table('log_products')->where('slug', $slug)->value('id');
        abort_unless($product, 404);

        $row = ['user_id' => $request->user()->id, 'log_product_id' => $product];
        $data['on'] ? DB::table('log_favourites')->insertOrIgnore($row + ['created_at' => now()]) : DB::table('log_favourites')->where($row)->delete();

        return response()->json(['on' => (bool) $data['on']]);
    }

    private function noContacts(string $field, string $text): void
    {
        if ($text !== '' && ContactGuard::check($text, true)) {
            throw ValidationException::withMessages([$field => __('Take out phone numbers, emails and other apps like WhatsApp. Everything stays on this site.')]);
        }
    }
}