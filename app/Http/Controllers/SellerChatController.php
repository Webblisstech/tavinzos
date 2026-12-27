<?php

namespace App\Http\Controllers;

use App\Support\ChatMedia;
use App\Support\ContactGuard;
use App\Support\SellerMoney;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Chat between a buyer and a seller, kept on the site.
 *
 *   Buyers start chats, from a product or an order. A seller can write first only
 *   to somebody who bought from them.
 *   Every message goes through ContactGuard before it is saved. A stopped message
 *   is never shown to the other person; the admin can see that it was tried.
 */
class SellerChatController extends Controller
{
    private const PAGE = 60;
    private const FILES_PER_DAY = 100;     // from one person in one chat
    private const VOICE_SECONDS = 120;

    public const REPORTS = [
        'outside' => 'Asked me to chat or pay somewhere else',
        'scam'    => 'I think this is a scam',
        'rude'    => 'Rude or threatening',
        'other'   => 'Something else',
    ];

    public function index(Request $request)
    {
        return view('chats.index', ['chats' => $this->list($request), 'chat' => null]);
    }

    /** From a product: opens the chat with its seller. */
    public function product(Request $request, string $slug)
    {
        $row = DB::table('log_products')->join('sellers', 'sellers.id', '=', 'log_products.seller_id')
            ->where('log_products.slug', $slug)->where('sellers.status', 'approved')
            ->first(['log_products.id', 'sellers.id as seller_id', 'sellers.user_id']);
        abort_unless($row, 404);
        abort_if((int) $row->user_id === (int) $request->user()->id, 403);

        return redirect()->route('chats.show', $this->open($row->seller_id, $request->user()->id, $row->id));
    }

    /** From an order: works for the buyer and for the seller of that order. */
    public function order(Request $request, int $order)
    {
        $me  = (int) $request->user()->id;
        $row = DB::table('seller_earnings')->join('log_orders', 'log_orders.id', '=', 'seller_earnings.log_order_id')
            ->join('sellers', 'sellers.id', '=', 'seller_earnings.seller_id')->where('log_orders.id', $order)
            ->first(['log_orders.user_id as buyer', 'log_orders.log_product_id', 'sellers.id as seller_id', 'sellers.user_id as owner']);
        abort_unless($row && in_array($me, [(int) $row->buyer, (int) $row->owner], true), 404);

        return redirect()->route('chats.show', $this->open($row->seller_id, $row->buyer, $row->log_product_id));
    }

    public function show(Request $request, int $chat)
    {
        $row = $this->find($request, $chat);
        $this->seen($row);

        return view('chats.index', [
            'chats'    => $this->list($request),
            'chat'     => $row,
            'messages' => $this->messages($row->id),
            'reasons'  => self::REPORTS,
            'refunds'  => $row->side === 'seller' ? SellerMoney::refundable($row->seller_id, $row->user_id)->limit(30)
                ->get(['log_orders.id', 'log_orders.reference', 'log_orders.product_name', 'log_orders.quantity', 'log_orders.created_at', 'seller_earnings.gross', 'seller_earnings.net', 'seller_earnings.fee', 'seller_earnings.status']) : collect(),
            'orders'   => DB::table('log_orders')->join('seller_earnings', 'seller_earnings.log_order_id', '=', 'log_orders.id')
                ->where('seller_earnings.seller_id', $row->seller_id)->where('log_orders.user_id', $row->user_id)->count(),
        ]);
    }

    /** New messages since the last one on screen, or earlier ones when "before" is given. */
    public function messagesJson(Request $request, int $chat): JsonResponse
    {
        $row  = $this->find($request, $chat);
        $data = $request->validate(['after' => ['nullable', 'integer', 'min:0'], 'before' => ['nullable', 'integer', 'min:1']]);

        if (! empty($data['before'])) {
            return response()->json(['messages' => $this->messages($row->id, before: (int) $data['before'])]);
        }
        $this->seen($row);

        return response()->json(['messages' => $this->messages($row->id, after: (int) ($data['after'] ?? 0)), 'seen' => $this->otherSeen($row), 'typing' => $this->otherTyping($row), 'open' => $row->status === 'open']);
    }

    public function send(Request $request, int $chat): JsonResponse
    {
        $row  = $this->find($request, $chat);
        $data = $request->validate(['body' => ['required', 'string', 'max:1000'], 'nonce' => ['required', 'string', 'regex:/^[a-z0-9]{12,40}$/'], 'reply_to' => ['nullable', 'integer']]);
        $body = trim($data['body']);

        if ($why = $this->cannotWrite($row)) {
            return response()->json(['message' => $why], 403);
        }

        // Sent already: the answer was lost on the way, so the page asked again.
        if ($old = DB::table('seller_messages')->where('chat_id', $row->id)->where('nonce', $data['nonce'])->first()) {
            return response()->json(['message_sent' => $this->present($old)]);
        }

        if ($reason = ContactGuard::check($body) ?? $this->numberInPieces($row, $body)) {
            DB::table('seller_messages')->insert(['chat_id' => $row->id, 'sender' => $row->side, 'body' => $body, 'status' => 'blocked', 'reason' => $reason, 'created_at' => now()]);

            return response()->json(['message' => ContactGuard::explain($reason), 'blocked' => true], 422);
        }

        return response()->json(['message_sent' => $this->present(self::write($row->id, $row->side, $body, $data['nonce'], ['reply_to' => $this->replyTo($row, $data['reply_to'] ?? null)]))], 201);
    }

    /** A photo, with or without words, or a voice note. */
    public function media(Request $request, int $chat): JsonResponse
    {
        $row  = $this->find($request, $chat);
        $data = $request->validate([
            'type'     => ['required', Rule::in(['photo', 'voice'])],
            'file'     => $request->input('type') === 'voice' ? ['required', 'file', 'max:4096'] : ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'body'     => ['nullable', 'string', 'max:1000'],
            'nonce'    => ['required', 'string', 'regex:/^[a-z0-9]{12,40}$/'],
            'reply_to' => ['nullable', 'integer'],
            'seconds'  => ['required_if:type,voice', 'nullable', 'integer', 'min:1', 'max:' . self::VOICE_SECONDS],
            'wave'     => ['nullable', 'string', 'regex:/^[0-9]{1,48}$/'],
        ]);
        $body = trim((string) ($data['body'] ?? ''));

        if ($why = $this->cannotWrite($row)) {
            return response()->json(['message' => $why], 403);
        }
        if ($old = DB::table('seller_messages')->where('chat_id', $row->id)->where('nonce', $data['nonce'])->first()) {
            return response()->json(['message_sent' => $this->present($old)]);
        }
        if ($body !== '' && $reason = ContactGuard::check($body) ?? $this->numberInPieces($row, $body)) {
            DB::table('seller_messages')->insert(['chat_id' => $row->id, 'sender' => $row->side, 'body' => $body, 'status' => 'blocked', 'reason' => $reason, 'created_at' => now()]);

            return response()->json(['message' => ContactGuard::explain($reason), 'blocked' => true], 422);
        }
        if (DB::table('seller_messages')->where('chat_id', $row->id)->where('sender', $row->side)->whereNotNull('file')->where('created_at', '>=', now()->subDay())->count() >= self::FILES_PER_DAY) {
            return response()->json(['message' => __('You sent a lot of files today. Try again tomorrow.')], 429);
        }

        if ($data['type'] === 'photo') {
            $photo = ChatMedia::photo($request->file('file'), $row->id);
            $file  = $photo['file'] ?? null;
            $meta  = $photo ? ['w' => $photo['w'], 'h' => $photo['h']] : [];
        } else {
            $file = ChatMedia::voice($request->file('file'), $row->id);
            $meta = ['s' => (int) $data['seconds'], 'wave' => $data['wave'] ?? ''];
        }
        if (! $file) {
            return response()->json(['message' => $data['type'] === 'photo' ? __('This picture could not be opened. Try another one.') : __('This recording could not be used. Record it again.')], 422);
        }

        try {
            $sent = self::write($row->id, $row->side, $body, $data['nonce'], ['type' => $data['type'], 'file' => $file, 'meta' => json_encode($meta), 'reply_to' => $this->replyTo($row, $data['reply_to'] ?? null)]);
        } catch (\Throwable $e) {
            ChatMedia::drop($file);          // nothing points to it, so do not keep it
            throw $e;
        }

        return response()->json(['message_sent' => $this->present($sent)], 201);
    }

    /** Opens a photo or voice note: only for the two people in the chat. */
    public function file(Request $request, int $chat, int $message)
    {
        $row = $this->find($request, $chat);

        return ChatMedia::send(DB::table('seller_messages')->where('chat_id', $row->id)->where('id', $message)->where('status', 'sent')->value('file'));
    }

    public function typing(Request $request, int $chat): JsonResponse
    {
        $row = $this->find($request, $chat);
        if (! $this->cannotWrite($row)) {
            DB::table('seller_chats')->where('id', $row->id)->update([$row->side . '_typing_at' => now()]);
        }

        return response()->json(['ok' => true]);
    }

    public function report(Request $request, int $chat)
    {
        $row  = $this->find($request, $chat);
        $data = $request->validate(['reason' => ['required', Rule::in(array_keys(self::REPORTS))], 'note' => ['nullable', 'string', 'max:500']]);

        DB::table('seller_chats')->where('id', $row->id)->update(['reported_at' => now(), 'reported_by' => $row->side, 'report_reason' => $data['reason'], 'report_note' => $data['note'] ?? null]);

        return back()->with('status', __('Thank you. Our team will read this chat.'));
    }

    /** The seller returns the money of one order to the buyer in this chat. */
    public function refund(Request $request, int $chat)
    {
        $row = $this->find($request, $chat);
        abort_unless($row->side === 'seller', 403);
        $data = $request->validate(['order' => ['required', 'integer'], 'sure' => ['accepted']]);

        $sale = SellerMoney::refundBySeller($row->seller_id, $row->user_id, (int) $data['order']);
        if (! $sale) {
            return back()->withErrors(['order' => __('This order can no longer be refunded here. It was already refunded, or you already withdrew the money. Contact support.')]);
        }

        // Both sides see it in the chat, written by the site and not by the seller.
        self::write($row->id, 'system', __(':shop refunded order :ref. :amount is back in the buyer\'s wallet.', ['shop' => $row->shop_name, 'ref' => $sale->reference, 'amount' => SellerMoney::format((float) $sale->gross)]));

        return back()->with('status', __('Refund done. The buyer has the money.'));
    }

    /** A seller accepts the chat rule before their first message. */
    public function acceptRules(Request $request)
    {
        DB::table('sellers')->where('user_id', $request->user()->id)->whereNull('chat_rules_at')->update(['chat_rules_at' => now(), 'updated_at' => now()]);

        return back();
    }

    public function unread(Request $request): JsonResponse
    {
        return response()->json(['count' => self::unreadFor((int) $request->user()->id)]);
    }

    /** How many chats have something new for this user, as a buyer or as a seller. */
    public static function unreadFor(int $userId): int
    {
        return DB::table('seller_chats')->where('user_id', $userId)->whereColumn('last_message_id', '>', 'buyer_seen_id')->count()
            + DB::table('seller_chats')->join('sellers', 'sellers.id', '=', 'seller_chats.seller_id')->where('sellers.user_id', $userId)->whereColumn('last_message_id', '>', 'seller_seen_id')->count();
    }

    /** Saves a message and moves the chat to the top. Also used by the admin. */
    public static function write(int $chatId, string $sender, string $body, ?string $nonce = null, array $more = []): object
    {
        return DB::transaction(function () use ($chatId, $sender, $body, $nonce, $more) {
            // Locked so that messages in one chat get their numbers in order.
            DB::table('seller_chats')->where('id', $chatId)->lockForUpdate()->first();
            $id = DB::table('seller_messages')->insertGetId(['chat_id' => $chatId, 'sender' => $sender, 'body' => $body, 'nonce' => $nonce, 'created_at' => now()] + $more);
            $short = $body !== '' ? $body : (['photo' => __('Photo'), 'voice' => __('Voice note')][$more['type'] ?? ''] ?? '');

            DB::table('seller_chats')->where('id', $chatId)->update([
                'last_message_id' => $id, 'last_text' => Str::limit(preg_replace('/\s+/u', ' ', $short), 150), 'last_sender' => $sender, 'last_at' => now(),
            ] + match ($sender) { 'admin' => [], 'system' => ['seller_seen_id' => $id], default => [$sender . '_seen_id' => $id, $sender . '_typing_at' => null] });

            return DB::table('seller_messages')->where('id', $id)->first();
        });
    }

    // ────────────────────────── Internals ───────────────────────

    private function open(int $sellerId, int $userId, ?int $productId): int
    {
        DB::table('seller_chats')->insertOrIgnore(['seller_id' => $sellerId, 'user_id' => $userId, 'created_at' => now()]);
        $chat = DB::table('seller_chats')->where('seller_id', $sellerId)->where('user_id', $userId)->first();
        if ($productId) {
            DB::table('seller_chats')->where('id', $chat->id)->update(['log_product_id' => $productId]);
        }

        return (int) $chat->id;
    }

    /** The chat, only for the two people in it, with which side this user is on. */
    private function find(Request $request, int $chat): object
    {
        $row = $this->base()->where('seller_chats.id', $chat)->first();
        $me  = (int) $request->user()->id;
        abort_unless($row && in_array($me, [(int) $row->user_id, (int) $row->owner], true), 404);

        return $this->side($row, $me);
    }

    private function list(Request $request)
    {
        $me = (int) $request->user()->id;

        return $this->base()->where(fn ($q) => $q->where('seller_chats.user_id', $me)->orWhere('sellers.user_id', $me))
            ->whereNotNull('seller_chats.last_at')->orderByDesc('seller_chats.last_at')->limit(100)->get()->map(fn ($c) => $this->side($c, $me));
    }

    private function base()
    {
        return DB::table('seller_chats')->join('sellers', 'sellers.id', '=', 'seller_chats.seller_id')
            ->leftJoin('users', 'users.id', '=', 'seller_chats.user_id')->leftJoin('log_products', 'log_products.id', '=', 'seller_chats.log_product_id')
            ->select('seller_chats.*', 'sellers.user_id as owner', 'sellers.shop_name', 'sellers.status as seller_status', 'sellers.chat_rules_at', 'users.name as buyer_name', 'log_products.name as product_name', 'log_products.price as product_price');
    }

    private function side(object $c, int $me): object
    {
        $c->side   = (int) $c->owner === $me ? 'seller' : 'buyer';
        // Sellers see a first name only, never a buyer's full name, email or phone.
        $c->with   = $c->side === 'buyer' ? $c->shop_name : (Str::before(trim((string) $c->buyer_name), ' ') ?: __('Buyer'));
        $c->unread = $c->last_message_id > ($c->side === 'buyer' ? $c->buyer_seen_id : $c->seller_seen_id);
        $c->closed = $this->cannotWrite($c);

        return $c;
    }

    private function cannotWrite(object $c): ?string
    {
        return match (true) {
            $c->status !== 'open'               => __('Our team closed this chat.'),
            $c->seller_status !== 'approved'    => $c->side === 'seller' ? __('Your selling is stopped, so you cannot send messages.') : __('This seller is no longer active.'),
            $c->side === 'seller' && ! $c->chat_rules_at => __('Accept the chat rule first.'),
            default                             => null,
        };
    }

    private function seen(object $row): void
    {
        DB::table('seller_chats')->where('id', $row->id)->where($row->side . '_seen_id', '<', $row->last_message_id)->update([$row->side . '_seen_id' => $row->last_message_id]);
    }

    private function otherSeen(object $row): int
    {
        return (int) ($row->side === 'buyer' ? $row->seller_seen_id : $row->buyer_seen_id);
    }

    private function otherTyping(object $row): bool
    {
        $at = $row->side === 'buyer' ? $row->seller_typing_at : $row->buyer_typing_at;

        return $at && Carbon::parse($at)->gt(now()->subSeconds(7));
    }

    /** Only a message of this same chat can be answered. */
    private function replyTo(object $row, ?int $id): ?int
    {
        return $id && DB::table('seller_messages')->where('chat_id', $row->id)->where('id', $id)->where('status', 'sent')->exists() ? $id : null;
    }

    /** A phone number sent as two or three short messages: 0803 then 555 then 1234. */
    private function numberInPieces(object $row, string $body): ?string
    {
        $bare = fn (string $t) => preg_match('/\d{2}/', $t) && ! preg_match('/[a-z]{3}/i', $t);
        if (! $bare($body)) {
            return null;
        }
        $before = DB::table('seller_messages')->where('chat_id', $row->id)->where('sender', $row->side)->where('status', 'sent')
            ->where('created_at', '>=', now()->subMinutes(10))->orderByDesc('id')->limit(3)->pluck('body')->takeWhile($bare)->reverse();

        return $before->isNotEmpty() && ContactGuard::check($before->push($body)->implode(' ')) === 'number' ? 'number' : null;
    }

    private function messages(int $chatId, ?int $after = null, ?int $before = null): array
    {
        $q = DB::table('seller_messages')->where('chat_id', $chatId)->where('status', 'sent');

        $rows = $after !== null
            ? $q->where('id', '>', $after)->orderBy('id')->limit(200)->get()
            : $q->when($before, fn ($q) => $q->where('id', '<', $before))->orderByDesc('id')->limit(self::PAGE)->get()->reverse();
        $answered = DB::table('seller_messages')->whereIn('id', $rows->pluck('reply_to')->filter()->unique())->get()->keyBy('id');

        return $rows->map(fn ($m) => $this->present($m, $answered))->values()->all();
    }

    private function present(object $m, $answered = null): array
    {
        $at   = Carbon::parse($m->created_at);
        $meta = json_decode($m->meta ?? '', true) ?: [];
        $to   = $m->reply_to ? ($answered[$m->reply_to] ?? DB::table('seller_messages')->where('id', $m->reply_to)->first()) : null;

        return ['id' => (int) $m->id, 'from' => $m->sender, 'type' => $m->type, 'body' => $m->body, 'time' => $at->format('H:i'),
            'day'   => $at->isToday() ? __('Today') : ($at->isYesterday() ? __('Yesterday') : $at->format('j M Y')),
            'url'   => $m->file ? route('chats.file', ['chat' => $m->chat_id, 'message' => $m->id]) : null,
            'w'     => $meta['w'] ?? null, 'h' => $meta['h'] ?? null, 's' => $meta['s'] ?? null, 'wave' => $meta['wave'] ?? null,
            'nonce' => $m->nonce,
            'reply' => $to ? ['id' => (int) $to->id, 'from' => $to->sender, 'type' => $to->type, 'body' => Str::limit($to->body, 90)] : null];
    }
}