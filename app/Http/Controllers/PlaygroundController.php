<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientFunds;
use App\Support\PlayShop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PlaygroundController extends Controller
{
    public function index(Request $request)
    {
        return view('playground.index', [
            'prices'  => $this->prices(),
            'voices'  => ['voice' => PlayShop::VOICES, 'voice_hd' => PlayShop::VOICES_HD],
            'female'  => PlayShop::FEMALE,
            'maxText' => PlayShop::MAX_TEXT,
            'balance' => (float) $request->user()->wallet_balance,
            'symbol'  => (string) config('services.numbers.currency.symbol', '₦'),
            'made'    => DB::table('play_orders')->where('user_id', $request->user()->id)
                ->orderByDesc('id')->limit(24)->get()->map(fn ($o) => $this->present($o))->all(),
        ]);
    }

    public function make(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tool'       => ['required', 'string', 'in:image,image_hd,background,voice,voice_hd'],
            'text'       => ['required_unless:tool,background', 'nullable', 'string', 'max:' . PlayShop::MAX_TEXT],
            'size'       => ['nullable', 'string', 'in:' . implode(',', PlayShop::SIZES)],
            'voice'      => ['nullable', 'string', 'in:' . implode(',', array_keys($request->input('tool') === 'voice_hd' ? PlayShop::VOICES_HD : PlayShop::VOICES))],
            'speed'      => ['nullable', 'numeric', 'between:0.7,1.3'],
            'photo'      => ['required_if:tool,background', 'nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:8192', 'dimensions:min_width=64,min_height=64,max_width=6000,max_height=6000'],
            'expected'   => ['required', 'integer', 'min:1'],
            'request_id' => ['required', 'string', 'regex:/^[A-Za-z0-9-]{16,40}$/'],
        ]);

        $userId = (int) $request->user()->id;
        $lock   = Cache::lock('play:make:' . $userId, 120);

        if (! $lock->get()) {
            return $this->fail(__('One is already starting. Please wait a moment.'), 'IN_PROGRESS', 429);
        }

        try {
            // The same tap sent twice (bad network, double click) returns the first one.
            $first = DB::table('play_orders')->where('user_id', $userId)->where('request_id', $data['request_id'])->first();
            if ($first) {
                return $this->answer($userId, $first);
            }

            $tool = $data['tool'];
            $text = trim((string) ($data['text'] ?? ''));

            if ($tool !== 'background' && mb_strlen($text) < 2) {
                return $this->fail(__('Please type something first.'), 'BAD_TEXT');
            }
            if ($why = PlayShop::refuse(str_starts_with($tool, 'image') ? 'image' : $tool, $text)) {
                return $this->fail($why, 'NOT_ALLOWED');
            }

            $total = PlayShop::price($tool, str_starts_with($tool, 'voice') ? mb_strlen($text) : 1);
            if ($total === null) {
                return $this->fail(__('This tool is not available right now. You were not charged.'), 'UNAVAILABLE', 503);
            }

            // Never charge more than the price the customer saw.
            if ($total > (int) $data['expected']) {
                return $this->fail(__('The price has just changed. Please check it and try again.'), 'PRICE_CHANGED', 409, ['prices' => $this->prices()]);
            }

            if (DB::table('play_orders')->where('user_id', $userId)->whereIn('status', PlayShop::OPEN)->count() >= 3) {
                return $this->fail(__('You have 3 running already. Please wait for one to finish.'), 'BUSY', 409);
            }

            $photo = null;
            $shape = [];
            if ($tool === 'background') {
                $file  = $request->file('photo');
                $shape = array_slice(getimagesize($file->getRealPath()) ?: [], 0, 2);
                $photo = 'data:' . $file->getMimeType() . ';base64,' . base64_encode((string) file_get_contents($file->getRealPath()));
            }

            $input = match ($tool) {
                'background' => ['shape' => $shape],   // the finished picture must have the same shape
                'voice', 'voice_hd' => ['text' => $text, 'voice' => $data['voice'] ?? array_key_first($tool === 'voice' ? PlayShop::VOICES : PlayShop::VOICES_HD), 'speed' => round((float) ($data['speed'] ?? 1), 1)],
                default      => ['text' => $text, 'size' => $data['size'] ?? 'square_hd'],
            };

            try {
                $order = PlayShop::open($userId, $tool, $tool === 'background' ? __('Remove background') : mb_substr((string) preg_replace('/\s+/', ' ', $text), 0, 120), $input, $total, $data['request_id']);
            } catch (InsufficientFunds $e) {
                return $this->fail(__('You need :gap more in your wallet.', ['gap' => $this->cash(ceil($total - $e->balance))]), 'INSUFFICIENT_FUNDS');
            }

            return $this->answer($userId, PlayShop::send($order, $photo));
        } finally {
            $lock->release();
        }
    }

    public function status(Request $request, string $ref): JsonResponse
    {
        $order = $this->mine($request, $ref);

        // One look at a time, however many tabs are open.
        if ($order->status === 'processing' && Cache::add('play:look:' . $ref, 1, 2)) {
            $order = PlayShop::check($order);
        }

        return $this->answer((int) $request->user()->id, $order);
    }

    /** The finished file. Only its owner can open it. */
    public function file(Request $request, string $ref)
    {
        $order = $this->mine($request, $ref);
        abort_unless($order->status === 'done' && $order->file && Storage::disk('local')->exists($order->file), 404);

        $name    = 'tavinzos-' . strtolower(substr($order->reference, 2, 8)) . '.' . pathinfo($order->file, PATHINFO_EXTENSION);
        $headers = ['Content-Type' => $order->mime, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age=86400'];
        $path    = Storage::disk('local')->path($order->file);

        // The list shows a light copy, so it opens fast on a weak network.
        if ($request->boolean('small') && ($small = PlayShop::small($order))) {
            return response()->file(Storage::disk('local')->path($small), ['Content-Type' => 'image/webp'] + $headers);
        }

        return $request->boolean('save') ? response()->download($path, $name, $headers) : response()->file($path, $headers);
    }

    // ─────────────────────────────────────────────────────────

    private function mine(Request $request, string $ref): object
    {
        $order = DB::table('play_orders')->where('reference', $ref)->where('user_id', $request->user()->id)->first();
        abort_unless($order, 404);

        return $order;
    }

    /** micro: one result or one letter, in millionths of a naira. Null when a tool is off. */
    private function prices(): array
    {
        $out = ['flat' => PlayShop::flat()];

        foreach (['image', 'image_hd', 'background', 'voice', 'voice_hd'] as $tool) {
            $out[$tool] = PlayShop::micro($tool);
        }

        return $out;
    }

    private function answer(int $userId, object $order): JsonResponse
    {
        $balance = (float) DB::table('users')->where('id', $userId)->value('wallet_balance');

        return response()->json(['success' => true, 'data' => [
            'item'    => $this->present($order),
            'balance' => ['amount' => $balance, 'formatted' => $this->cash($balance, 2)],
        ]]);
    }

    private function present(object $o): array
    {
        return [
            'ref'    => $o->reference,
            'tool'   => str_replace('_hd', '', $o->tool),
            'label'  => $o->label,
            'total'  => $this->cash((float) $o->total),
            'status' => $o->status === 'done' ? ($o->file ? 'done' : 'expired') : ($o->status === 'refunded' ? 'refunded' : 'making'),
            'url'    => $o->status === 'done' && $o->file ? route('playground.file', $o->reference) : null,
            'why'    => $o->status !== 'refunded' ? null : ($o->last_error === 'blocked'
                ? __('This picture is not allowed, so it was not made.')
                : __('It could not be made this time.')),
            'at'     => \Illuminate\Support\Carbon::parse($o->created_at)->diffForHumans(),
        ];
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