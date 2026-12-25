<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientFunds;
use App\Support\TelegramShop;
use App\Support\TelegramApi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TelegramController extends Controller
{
    public function index(Request $request)
    {
        return view('telegram.index', [
            'catalog' => TelegramShop::catalog(),
            'balance' => (float) $request->user()->wallet_balance,
            'symbol'  => (string) config('services.numbers.currency.symbol', '₦'),
            'orders'  => DB::table('telegram_orders')->where('user_id', $request->user()->id)
                ->orderByDesc('id')->limit(20)->get()->map(fn ($o) => $this->present($o)),
        ]);
    }

    /** Looks the username up while the customer is still typing. Free, and takes no money. */
    public function check(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kind'      => ['required', 'in:stars,premium'],
            'recipient' => ['required', 'string', 'max:80'],
        ]);

        $recipient = $this->username($data['recipient']);
        $found     = $recipient
            ? $this->lookup($data['kind'] === 'stars' ? TelegramApi::STARS : array_key_first(TelegramApi::PREMIUM), $recipient)
            : ['valid' => false, 'sure' => true, 'type' => null, 'code' => 'invalid_link'];

        return response()->json(['success' => true, 'data' => [
            'valid'   => $found['valid'],
            'sure'    => $found['sure'],
            'type'    => $found['type'],
            'message' => $found['valid'] ? null : $this->why($found['code']),
        ]]);
    }

    public function purchase(Request $request): JsonResponse
    {
        $data = $request->validate([
            'service'    => ['required', 'integer', 'in:' . implode(',', array_merge([TelegramApi::STARS], array_keys(TelegramApi::PREMIUM)))],
            'quantity'   => ['required', 'integer', 'min:1', 'max:1000000'],
            'recipient'  => ['required', 'string', 'max:80'],
            'expected'   => ['required', 'integer', 'min:1'],
            'request_id' => ['required', 'string', 'regex:/^[A-Za-z0-9-]{16,40}$/'],
            'again'      => ['nullable', 'boolean'],
        ]);

        $userId    = (int) $request->user()->id;
        $service   = (int) $data['service'];
        $quantity  = $service === TelegramApi::STARS ? (int) $data['quantity'] : 1;
        $recipient = $this->username($data['recipient']);

        if (! $recipient) {
            return $this->fail(__('Enter a valid Telegram username, like @name.'), 'BAD_USERNAME');
        }

        $lock = Cache::lock('tg:buy:' . $userId, 120);
        if (! $lock->get()) {
            return $this->fail(__('An order is already being placed. Please wait a moment.'), 'IN_PROGRESS', 429);
        }

        try {
            // The same tap sent twice (bad network, double click) returns the first order.
            $existing = DB::table('telegram_orders')->where('user_id', $userId)->where('request_id', $data['request_id'])->first();
            if ($existing) {
                return $this->answer($request, $existing);
            }

            // A new request for the very same gift moments later (page reloaded, two tabs): ask first.
            if (empty($data['again']) && DB::table('telegram_orders')->where('user_id', $userId)
                ->where('service', $service)->where('quantity', $quantity)->where('recipient', $recipient)
                ->where('status', '!=', 'refunded')->where('created_at', '>=', now()->subMinutes(3))->exists()) {
                return $this->fail(__('You sent this a moment ago. Do you want to send it again and pay again?'), 'DUPLICATE', 409);
            }

            $total = TelegramShop::price($service, $quantity);

            if ($total === null) {
                return $this->fail(__('That is not available right now. Try another amount or come back soon.'), 'UNAVAILABLE');
            }

            // Never charge a different amount from the one the customer agreed to.
            if ($total !== (int) $data['expected']) {
                return $this->fail(__('The price has just changed. Please check the new price and try again.'), 'PRICE_CHANGED', 409, ['catalog' => TelegramShop::catalog()]);
            }

            $balance = (float) DB::table('users')->where('id', $userId)->value('wallet_balance');
            if ($balance < $total) {
                return $this->short($total, $balance);
            }

            // Check the username before taking any money.
            $found = $this->lookup($service, $recipient);
            if (! $found['valid']) {
                return $this->fail($this->why($found['code']), 'BAD_USERNAME');
            }

            try {
                $order = TelegramShop::open($userId, $service, $quantity, $recipient, $total, $data['request_id']);
            } catch (InsufficientFunds $e) {
                return $this->short($total, (float) $e->balance);
            }

            return $this->answer($request, TelegramShop::advance($order));
        } finally {
            $lock->release();
        }
    }

    /** The page asks for this while an order is on its way. */
    public function status(Request $request, string $ref): JsonResponse
    {
        $order = DB::table('telegram_orders')->where('reference', $ref)->where('user_id', $request->user()->id)->first();
        abort_unless($order, 404);

        // At most one provider call per order every 5 seconds, however often the page asks.
        if (in_array($order->status, TelegramShop::OPEN, true) && Cache::add('tg:poll:' . $order->id, 1, 5)) {
            $order = TelegramShop::advance($order);
        }

        return $this->answer($request, $order);
    }

    // ─────────────────────────────────────────────────────────

    /**
     * Clear answers are remembered for 10 minutes, so typing and then paying
     * asks the provider once. No clear answer counts as "not sure", never as
     * "wrong": the provider checks again when the order is placed.
     */
    private function lookup(int $service, string $recipient): array
    {
        $key    = 'telegram:user:' . ($service === TelegramApi::STARS ? 's:' : 'p:') . strtolower($recipient);
        $cached = Cache::get($key);

        if (is_array($cached)) {
            return $cached;
        }

        $res   = TelegramApi::ready() ? TelegramApi::check($service, $recipient) : [];
        $valid = $res['valid'] ?? null;
        $type  = $res['recipient_type'] ?? null;

        $found = [
            'valid' => $valid !== false,
            'sure'  => $valid === false || ($valid === true && ($res['verified'] ?? false) === true),
            'type'  => in_array($type, ['user', 'bot', 'chat'], true) ? $type : null,
            'code'  => $valid === false ? ($res['error_code'] ?? 'recipient_not_found') : null,
        ];

        if ($found['sure']) {
            Cache::put($key, $found, 600);
        }

        return $found;
    }

    private function answer(Request $request, object $order): JsonResponse
    {
        $balance = (float) DB::table('users')->where('id', $request->user()->id)->value('wallet_balance');

        return response()->json(['success' => true, 'data' => [
            'order'   => $this->present($order),
            'message' => $order->status === 'refunded' ? $this->why($order->last_error) : null,
            'balance' => ['amount' => $balance, 'formatted' => $this->cash($balance, 2)],
        ]]);
    }

    private function present(object $o): array
    {
        return [
            'ref'       => $o->reference,
            'name'      => $o->product_name,
            'recipient' => $o->recipient,
            'stars'     => (int) $o->service === TelegramApi::STARS,
            'total'     => $this->cash((float) $o->total),
            'refunded'  => (float) $o->refunded > 0 ? $this->cash((float) $o->refunded) : null,
            'status'    => $o->status,
            'open'      => in_array($o->status, TelegramShop::OPEN, true),
            'at'        => \Illuminate\Support\Carbon::parse($o->created_at)->diffForHumans(),
        ];
    }

    /** "@name", "name", "t.me/name" and "https://t.me/name" all become "@name". */
    private function username(string $value): ?string
    {
        $value = preg_replace('~^(https?://)?(www\.)?(t\.me|telegram\.me)/~i', '', trim($value));
        $value = rtrim(ltrim($value, '@'), '/');

        return preg_match('/^[A-Za-z][A-Za-z0-9_]{3,31}$/', $value) ? '@' . $value : null;
    }

    private function why(?string $code): string
    {
        return match ($code) {
            'recipient_not_found'    => __('We could not find that Telegram username. Check the spelling.'),
            'recipient_not_a_person' => __('Premium can only go to a person, not a channel, group or bot.'),
            'invalid_link'           => __('Enter a valid Telegram username, like @name.'),
            'out_of_stock'           => __('That just sold out. Please try again later.'),
            default                  => __('We could not complete this order. Please try again later.'),
        };
    }

    private function short(float $total, float $have): JsonResponse
    {
        return $this->fail(__('You need :gap more in your wallet.', ['gap' => $this->cash(ceil($total - $have))]), 'INSUFFICIENT_FUNDS');
    }

    private function cash(float $amount, int $decimals = 0): string
    {
        return config('services.numbers.currency.symbol', '₦') . number_format($amount, $decimals);
    }

    private function fail(string $message, string $code, int $http = 422, array $data = []): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message, 'code' => $code, 'data' => $data], $http);
    }
}