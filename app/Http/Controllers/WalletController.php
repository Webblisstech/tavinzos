<?php

namespace App\Http\Controllers;

use App\Support\Gateway;
use App\Support\SwiftKash;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Wallet: shows the balance and top-ups, and adds money to it.
 *
 * The money rule: a PENDING top-up is saved before the customer pays, and the
 * wallet is only credited after our server asks the payment company and hears
 * "paid" for the same amount. What the browser or a link says is never trusted.
 *
 * Which company takes the payment is chosen in admin Settings (payment.provider).
 */
class WalletController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        $ledger = DB::table('wallet_transactions')
            ->where('user_id', $userId)
            ->where('type', 'topup')          // deposits only — not purchases/refunds
            ->orderByDesc('id')
            ->limit(30)
            ->get()
            ->map(fn ($t) => [
                'type'    => $t->type,
                'status'  => $t->status ?? 'settled',
                'amount'  => (float) $t->amount,
                'money'   => $this->money((float) $t->amount),
                'note'    => $t->note,
                'at'      => $t->created_at,
                'ref'     => $t->gateway_ref ?? $t->reference,
            ]);

        $providers = $this->providers();

        return view('wallet.index', [
            'balance'  => $this->money((float) $request->user()->wallet_balance),
            'ledger'   => $ledger,
            'min'      => (float) $this->setting('wallet.min_topup', 500),
            'max'      => (float) $this->setting('wallet.max_topup', 500000),
            'symbol'   => (string) $this->setting('numbers.currency.symbol', '₦'),
            'tutorial' => (string) $this->setting('site.deposit_tutorial_url', $this->setting('site.tutorial_url', '')),
            'deposits' => (bool) $this->setting('payment.deposits_enabled', true),
            'providers' => $providers,
            'popup'    => isset($providers['swiftkash']) ? SwiftKash::script() : null,
            'canMakeVa' => Gateway::webblissSecret() !== '',
            'note'     => (string) $this->setting('payment.min_topup_note', ''),
            'va'       => $request->user()->va_account_number ? [
                'number' => $request->user()->va_account_number,
                'name'   => $request->user()->va_account_name,
                'bank'   => $request->user()->va_bank_name,
            ] : null,
        ]);
    }

    /**
     * The payment companies customers can use now: key => [name, smallest amount].
     * One without a key is left out, so nobody is sent to a payment that cannot open.
     */
    private function providers(): array
    {
        $all = array_filter([
            'webbliss'  => (string) Gateway::webblissSecret() !== '' ? ['name' => (string) $this->setting('payment.gateway_name', '') ?: 'WebBlissPay', 'min' => 0] : null,
            'swiftkash' => SwiftKash::ready() ? ['name' => (string) $this->setting('payment.swiftkash_name', '') ?: 'SwiftKash', 'min' => SwiftKash::MIN] : null,
        ]);

        $choice = (string) $this->setting('payment.provider', 'webbliss');
        $chosen = $choice === 'both' ? $all : array_intersect_key($all, [$choice => 1]);

        // The chosen one has no key yet: keep the other one open instead of closing deposits.
        return $chosen ?: $all;
    }

    /**
     * Start a payment. SwiftKash opens as a popup on the page, so the page asks
     * with JSON and gets a code back. Otherwise the customer goes to the payment page.
     */
    public function deposit(Request $request)
    {
        $stop = fn (string $message, int $status = 422) => $request->expectsJson()
            ? response()->json(['success' => false, 'message' => $message], $status)
            : back()->withInput()->withErrors(['amount' => $message]);

        // Admin can switch deposits off from payment settings.
        if (! (bool) $this->setting('payment.deposits_enabled', true)) {
            return $stop(__('Deposits are temporarily unavailable. Please try again later.'));
        }

        $providers = $this->providers();
        $provider  = (string) ($request->input('provider') ?: array_key_first($providers));

        if (! isset($providers[$provider])) {
            return $stop(__('That payment option is closed. Reload the page and choose again.'));
        }

        $min = max((float) $this->setting('wallet.min_topup', 500), $providers[$provider]['min']);
        $max = (float) $this->setting('wallet.max_topup', 500000);

        $typed = $request->input('amount');
        $request->merge(['amount' => is_string($typed) ? str_replace([',', ' '], '', $typed) : $typed]);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:' . $min, 'max:' . $max],
        ]);

        $user   = $request->user();
        $amount = round((float) $data['amount'], 2);

        // A double tap opens one payment, not two.
        $lock = Cache::lock('wallet:start:' . $user->id, 60);
        if (! $lock->get()) {
            return $stop(__('Your payment is already opening. Please wait a moment.'), 429);
        }

        try {
            // Our own reference. How it starts tells settle() which company to ask.
            $reference = ($provider === 'swiftkash' ? SwiftKash::PREFIX : 'TOP-') . strtoupper(Str::random(10));

            // Saved as pending BEFORE the customer pays. If they pay and anything
            // fails after that, the payment can still be found and credited.
            DB::table('wallet_transactions')->insert([
                'user_id'       => $user->id,
                'reference'     => $reference,
                'gateway_ref'   => $reference,
                'type'          => 'topup',
                'status'        => 'pending',
                'amount'        => $amount,
                'balance_after' => (float) $user->wallet_balance,   // provisional; set on settle
                'currency'      => (string) $this->setting('numbers.currency.code', 'NGN'),
                'note'          => 'Wallet top-up',
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);

            $start = $provider === 'swiftkash'
                ? SwiftKash::start($amount, $reference, (string) $user->email, $user->name ?: 'Customer', route('wallet.callback'), (int) $user->id)
                : $this->startWebbliss($amount, $reference, $user);
        } finally {
            $lock->release();
        }

        if (! $start) {
            // The pending row stays: the payment may exist, and "Check" can still add it.
            return $stop(__('Could not start the payment. Please try again.'), 502);
        }

        return $request->expectsJson()
            ? response()->json(['success' => true, 'reference' => $reference, 'code' => $start['code'], 'url' => $start['url']])
            : redirect()->away($start['url']);
    }

    /** @return array{url: string, code: string}|null */
    private function startWebbliss(float $amount, string $reference, object $user): ?array
    {
        $payload = [
            'amount'       => $amount,
            'name'         => $user->name ?: 'Customer',
            'email'        => $user->email,
            'reference'    => $reference,
            'callback_url' => route('wallet.callback'),
            'description'  => 'Wallet top-up',
            'metadata'     => ['user_id' => $user->id],
        ];

        $base = rtrim((string) Gateway::webblissBase(), '/');
        $root = preg_replace('#/api/v\d+/?$#', '', $base);   // domain root

        // Try the saved address first. A 404 means a wrong path, so try the next one.
        $urls = array_values(array_unique([
            $base . '/checkout/initialize',
            $root . '/api/v1/checkout/initialize',
            $root . '/checkout/initialize',
        ]));

        $response = $tried = null;
        try {
            foreach ($urls as $tried) {
                $response = Http::withToken((string) Gateway::webblissSecret())->acceptJson()->connectTimeout(8)->timeout(20)->post($tried, $payload);
                if ($response->status() !== 404) {
                    break;
                }
            }
        } catch (ConnectionException) {
            Log::warning('WebBlissPay did not answer', ['ref' => $reference, 'url' => $tried]);

            return null;
        }

        $body = $response->json();
        $url  = $body['data']['checkout_url'] ?? null;

        if (! $response->successful() || ! ($body['status'] ?? false) || ! is_string($url) || $url === '') {
            Log::warning('WebBlissPay init failed', [
                'ref' => $reference, 'url' => $tried, 'http_status' => $response->status(),
                'message' => is_string($body['message'] ?? null) ? mb_substr($body['message'], 0, 200) : null,
            ]);

            return null;
        }

        return ['url' => $url, 'code' => ''];
    }

    /** The customer returns here. We verify server-side, then credit. */
    public function callback(Request $request)
    {
        // The reference may come back under any of these names.
        $reference = collect(['reference', 'merchant_reference', 'ref', 'trxref', 'transaction_reference', 'tx_ref'])
            ->map(fn ($k) => $request->input($k))->first(fn ($v) => is_string($v) && $v !== '');

        if (! $reference) {
            return redirect()->route('wallet.index')->withErrors(['amount' => __('Missing payment reference.')]);
        }

        // Customers often come back a moment before the payment is marked paid.
        // One short second try here, then the wallet page keeps checking by itself.
        $result = $this->settle($reference, $request->user()->id);
        if (! $result['ok'] && $result['state'] === 'waiting') {
            sleep(2);
            $result = $this->settle($reference, $request->user()->id);
        }

        return redirect()->route('wallet.index')->with(
            $result['ok'] ? 'status' : 'error',
            $result['ok'] || $result['state'] === 'mismatch' ? $result['message']
                : __('Payment not confirmed yet. If you were charged, your wallet will update by itself shortly.')
        );
    }

    /**
     * Manual re-check from a pending row — same verify+credit path, for when
     * a customer paid but the callback never brought them back.
     */
    public function recheck(Request $request, string $reference)
    {
        $result = $this->settle($reference, $request->user()->id);

        return redirect()->route('wallet.index')->with(
            $result['ok'] ? 'status' : 'error',
            $result['message']
        );
    }

    /** JSON: has this top-up been added? The wallet page asks while a payment is open. */
    public function status(Request $request, string $reference)
    {
        $userId = $request->user()->id;

        // Many tabs or fast asking still means one question to the payment company every 2 seconds.
        $result = Cache::add('wallet:ask:' . $userId . ':' . md5($reference), 1, 2)
            ? $this->settle($reference, $userId)
            : ['ok' => DB::table('wallet_transactions')->where('user_id', $userId)->where('type', 'topup')->where('gateway_ref', $reference)->where('status', 'settled')->exists(), 'message' => '', 'state' => 'waiting'];

        return response()->json([
            'settled' => $result['ok'],
            'message' => $result['message'],
            'state'   => $result['ok'] ? 'paid' : $result['state'],
            'balance' => $result['ok'] ? $this->money((float) DB::table('users')->where('id', $userId)->value('wallet_balance')) : null,
        ]);
    }

    /**
     * SwiftKash webhook (HMAC-SHA512 of the raw body). Even a signed message only
     * tells us which payment to ask about: settle() checks it and credits once.
     */
    public function swiftkashWebhook(Request $request)
    {
        if (! SwiftKash::signed($request->getContent(), (string) $request->header('X-SwiftKash-Signature'))) {
            Log::warning('SwiftKash webhook refused', ['secret_saved' => SwiftKash::webhookSecret() !== '', 'signed' => $request->header('X-SwiftKash-Signature') !== null]);

            return response()->json(['error' => 'invalid signature'], 401);
        }

        $reference = $request->input('data.reference');

        if ($request->input('event') === 'charge.success' && is_string($reference) && str_starts_with($reference, SwiftKash::PREFIX)) {
            $result = $this->settle($reference);

            // No clear answer yet: ask them to send it again later.
            if (! $result['ok'] && in_array($result['state'], ['unknown', 'waiting'], true)) {
                return response()->json(['received' => false], 503);
            }
        }

        return response()->json(['received' => true]);
    }

    /**
     * Gateway webhook. Signed with HMAC-SHA256 of the raw body, keyed with
     * our secret. We verify the signature, then settle by reference — the
     * settle() path re-verifies with the gateway and credits exactly once.
     */
    public function webhook(Request $request)
    {
        $payload   = $request->getContent();
        $signature = $request->header('X-Webbliss-Signature')
            ?? $request->header('x-webbliss-signature')
            ?? $request->header('Webbliss-Signature')
            ?? '';
        $secret    = (string) Gateway::webblissSecret();

        // An empty key would let anyone sign a fake payment, so it never matches.
        $match = $secret !== '' && is_string($signature) && $signature !== '' && (
            hash_equals(hash_hmac('sha256', $payload, $secret), $signature) ||
            hash_equals(base64_encode(hash_hmac('sha256', $payload, $secret, true)), $signature)
        );

        if (! $match) {
            // The right signature is never written in the log: it could be copied from there.
            Log::warning('WebBlissPay webhook: bad signature', [
                'delivery' => $request->header('X-Webbliss-Delivery'), 'signed' => $signature !== '', 'secret_set' => $secret !== '',
            ]);

            return response()->json(['error' => 'invalid signature'], 401);
        }

        $event   = $request->input('event');
        $data    = $request->input('data', []);
        $channel = $data['channel'] ?? $request->input('channel') ?? null;

        $data = is_array($data) ? $data : [];

        // The shape only. Names, emails and bank details stay out of the log.
        Log::info('WebBlissPay webhook received', ['event' => $event, 'channel' => $channel, 'keys' => array_keys($data), 'ref' => $data['merchant_reference'] ?? $data['reference'] ?? null]);

        // Both checkout and virtual-account arrive as payment.success; the
        // channel tells them apart. Be tolerant of naming.
        $isSuccess = in_array($event, ['payment.success', 'charge.success', 'transaction.success', 'success'], true)
            || ($data['status'] ?? null) === 'success'
            || ($data['paid'] ?? false) === true;

        $isVA = in_array($channel, ['virtual_account', 'virtual-account', 'va', 'bank_transfer', 'dedicated_account'], true)
            || isset($data['account']['account_number'])
            || isset($data['virtual_account']);

        $isCheckout = $channel === 'checkout' || isset($data['merchant_reference']);

        // One of our own checkouts, even when it was paid by bank transfer. It must go
        // through settle(), or the same money could be added twice.
        $own = DB::table('wallet_transactions')->where('type', 'topup')
            ->whereIn('reference', array_filter([$data['merchant_reference'] ?? null, $data['reference'] ?? null], 'is_string'))
            ->where('reference', 'like', 'TOP-%')->value('reference');

        if ($isSuccess) {
            if ($own) {
                $this->settle($own);
            } elseif ($isVA) {
                $this->creditVirtualAccount($data);
            } elseif ($isCheckout) {
                $reference = $data['merchant_reference'] ?? $data['reference'] ?? null;
                if ($reference) {
                    $this->settle($reference);
                }
            }
        }

        // 200 immediately so the gateway stops retrying (respond within 5s).
        return response()->json(['received' => true]);
    }

    /**
     * Credit a wallet from a virtual-account transfer.
     *
     * Per the docs: match the customer by account.account_number, dedupe on
     * data.reference, and credit net_amount (what actually hit our balance
     * after the provider's fee), not the gross amount the customer sent.
     */
    private function creditVirtualAccount(array $data): void
    {
        // The account number, amount and reference may sit at slightly different
        // paths depending on the payload — check the common ones.
        $accountNumber = $data['account']['account_number']
            ?? $data['virtual_account']['account_number']
            ?? $data['account_number']
            ?? $data['receiver']['account_number']
            ?? null;

        $email = $data['customer']['email'] ?? $data['email'] ?? null;

        $ref = $data['reference']
            ?? $data['transaction_reference']
            ?? $data['trans_id']
            ?? $data['id']
            ?? null;

        // Credit what our wallet received after fees. Fall back through the
        // likely amount fields.
        $credit = (float) ($data['net_amount']
            ?? $data['settlement_amount']
            ?? $data['amount_paid']
            ?? $data['amount']
            ?? 0);

        if ($credit <= 0 || ! $ref || (! $accountNumber && ! $email)) {
            Log::warning('VA webhook: incomplete payload', ['ref' => $ref, 'has_account' => (bool) $accountNumber, 'credit' => $credit]);
            return;
        }

        $funded = DB::transaction(function () use ($accountNumber, $email, $credit, $ref, $data) {
            // Find the customer by the account the money landed in; if that
            // doesn't match, fall back to their email — the payload carries both,
            // and the VA account may be stored differently (or not at all) here.
            $user = null;
            if ($accountNumber) {
                $user = DB::table('users')->where('va_account_number', $accountNumber)->lockForUpdate()->first();
            }
            if (! $user && $email) {
                $user = DB::table('users')->where('email', $email)->lockForUpdate()->first();
            }

            if (! $user) {
                Log::warning('VA webhook: no matching user', ['ref' => $ref]);
                return null;
            }

            // If we matched by email and the account number wasn't on file yet,
            // store it now so future transfers match directly.
            if ($accountNumber && ($user->va_account_number ?? null) !== $accountNumber) {
                DB::table('users')->where('id', $user->id)->update([
                    'va_account_number' => $accountNumber,
                    'va_account_name'   => $data['account']['account_name'] ?? $data['account_name'] ?? ($user->va_account_name ?? null),
                    'va_bank_name'      => $data['account']['bank_name'] ?? $data['bank_name'] ?? ($user->va_bank_name ?? null),
                ]);
            }

            // Idempotency: events are at-least-once, so dedupe on the transfer
            // reference — a retry finds it already recorded and stops.
            if (DB::table('wallet_transactions')->where('gateway_ref', $ref)->exists()) {
                return null;
            }

            $after = round((float) $user->wallet_balance + $credit, 2);
            DB::table('users')->where('id', $user->id)->update(['wallet_balance' => $after]);

            DB::table('wallet_transactions')->insert([
                'user_id'       => $user->id,
                'reference'     => 'VA' . strtoupper(Str::random(9)),
                'gateway_ref'   => $ref,
                'type'          => 'topup',
                'status'        => 'settled',
                'amount'        => $credit,
                'balance_after' => $after,
                'currency'      => (string) ($data['currency'] ?? $this->setting('numbers.currency.code', 'NGN')),
                'note'          => 'Bank transfer (virtual account)',
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);

            // Referral commission on the funded amount, same as any top-up.
            $this->creditReferralCommission($user->id, $credit);

            return [$user->id, $after];
        });

        // Email only after the money is safely saved, so a slow mail server never holds the wallet.
        if ($funded) {
            $this->sendFundedEmail($funded[0], $credit, $funded[1], __('Bank transfer'), (string) $ref);
        }
    }

    /**
     * Verify a reference with the gateway and credit the wallet exactly once.
     *
     * Idempotent: the pending row is claimed inside a locked transaction, so a
     * webhook and a browser callback arriving together can't both credit.
     */
    private function settle(string $reference, ?int $userId = null): array
    {
        $pending = DB::table('wallet_transactions')
            ->where(function ($q) use ($reference) {
                $q->where('gateway_ref', $reference)
                  ->orWhere('reference', $reference);
            })
            ->where('type', 'topup')
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->orderByDesc('id')
            ->first();

        if (! $pending) {
            return ['ok' => false, 'state' => 'missing', 'message' => __('We could not find that payment.')];
        }

        if ($pending->status === 'settled') {
            return ['ok' => true, 'state' => 'paid', 'message' => __('This payment was already added to your wallet.')];
        }

        // Ask the payment company itself, about the amount we saved.
        $reference = (string) ($pending->gateway_ref ?: $pending->reference);
        $amount    = round((float) $pending->amount, 2);
        $state     = str_starts_with($reference, SwiftKash::PREFIX) ? SwiftKash::check($reference, $amount) : $this->checkWebbliss($reference, $amount);

        if ($state !== 'paid') {
            return ['ok' => false, 'state' => $state, 'message' => match ($state) {
                'mismatch' => __('Payment amount did not match. Contact support.'),
                'closed'   => __('This payment was not completed. No money was added.'),
                default    => __('Payment not confirmed yet. If you were charged, it will reflect shortly.'),
            }];
        }

        // ── Credit once, under a row lock ────────────────────────────
        $credited = DB::transaction(function () use ($pending, $amount) {
            // Re-read the pending row locked; bail if another process settled it.
            $row = DB::table('wallet_transactions')
                ->where('id', $pending->id)
                ->lockForUpdate()
                ->first();

            if (! $row || $row->status === 'settled') {
                return false;
            }

            $balance = (float) DB::table('users')
                ->where('id', $pending->user_id)
                ->lockForUpdate()
                ->value('wallet_balance');

            $after = round($balance + $amount, 2);

            DB::table('users')->where('id', $pending->user_id)->update(['wallet_balance' => $after]);

            DB::table('wallet_transactions')->where('id', $pending->id)->update([
                'status'        => 'settled',
                'balance_after' => $after,
                'updated_at'    => now(),
            ]);

            return true;
        });

        if (! $credited) {
            return ['ok' => true, 'state' => 'paid', 'message' => __('This payment was already added to your wallet.')];
        }

        // The money is in. A problem with the commission must not show the customer an error.
        try {
            $this->creditReferralCommission($pending->user_id, $amount);
        } catch (\Throwable $e) {
            Log::error('Referral commission failed', ['ref' => $reference, 'err' => $e->getMessage()]);
        }

        // Email the customer their wallet was funded.
        $newBalance = (float) DB::table('users')->where('id', $pending->user_id)->value('wallet_balance');
        $this->sendFundedEmail($pending->user_id, $amount, $newBalance, __('Online payment'), $reference);

        return ['ok' => true, 'state' => 'paid', 'message' => __('Wallet funded with :amt.', ['amt' => $this->money($amount)['formatted']])];
    }

    /** Same answers as SwiftKash::check(). */
    private function checkWebbliss(string $reference, float $expected): string
    {
        try {
            $response = Http::withToken((string) Gateway::webblissSecret())->acceptJson()->connectTimeout(8)->timeout(20)
                ->get(rtrim((string) Gateway::webblissBase(), '/') . '/checkout/verify/' . rawurlencode($reference));
        } catch (ConnectionException) {
            return 'unknown';
        }

        $body = $response->json();
        $tx   = is_array($body['data'] ?? null) ? $body['data'] : [];

        if (! $response->successful() || ! ($body['status'] ?? false) || ! (bool) ($tx['paid'] ?? false)) {
            return 'waiting';
        }

        if (round((float) ($tx['amount'] ?? 0), 2) !== $expected) {
            Log::warning('WebBlissPay amount mismatch', ['ref' => $reference, 'expected' => $expected, 'got' => $tx['amount'] ?? null]);

            return 'mismatch';
        }

        return 'paid';
    }

    /**
     * Email the customer that their wallet was funded. Fired from every credit
     * path (checkout, virtual account, PaymentPoint). Never lets a mail failure
     * break the crediting transaction.
     */
    private function sendFundedEmail(int $userId, float $amount, float $balanceAfter, string $method, string $reference): void
    {
        try {
            $user = DB::table('users')->where('id', $userId)->first(['name', 'email']);
            if (! $user || ! $user->email) {
                return;
            }

            $symbol   = (string) $this->setting('numbers.currency.symbol', '₦');
            $decimals = (int) $this->setting('numbers.currency.decimals', 0);
            $fmt = fn ($n) => $symbol . number_format((float) $n, $decimals);

            \Illuminate\Support\Facades\Mail::send('emails.funded', [
                'name'      => $user->name ?: 'there',
                'amount'    => $fmt($amount),
                'balance'   => $fmt($balanceAfter),
                'method'    => $method,
                'reference' => $reference,
                'date'      => now()->format('j M Y, g:i A'),
            ], function ($m) use ($user) {
                $m->to($user->email)->subject(__(':app — wallet funded', ['app' => config('app.name', 'Tavinzos')]));
            });
        } catch (\Throwable $e) {
            Log::warning('Funded email failed', ['user' => $userId, 'err' => $e->getMessage()]);
        }
    }

    private function creditReferralCommission(int $userId, float $amount): void
    {
        // Only if the affiliate tables exist (feature may not be migrated).
        if (! DB::getSchemaBuilder()->hasTable('affiliate_conversions')) {
            return;
        }

        $referrer = DB::table('users')->where('id', $userId)->value('referred_by');
        if (! $referrer) {
            return;
        }

        // Flat 5% unless you wire tiers here later.
        $rate       = 5.0;
        $commission = round($amount * $rate / 100, 2);
        if ($commission <= 0) {
            return;
        }

        DB::transaction(function () use ($referrer, $userId, $amount, $commission) {
            DB::table('affiliate_conversions')->insert([
                'user_id'          => $referrer,
                'referred_user_id' => $userId,
                'type'             => 'deposit',
                'amount'           => $amount,
                'commission'       => $commission,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);

            DB::table('users')->where('id', $referrer)->increment('affiliate_earned', $commission);
        });
    }

    /**
     * Create (or return the existing) dedicated virtual bank account for the
     * signed-in customer. The customer transfers NGN to this fixed account and
     * their wallet is credited when the provider's webhook lands. Idempotent:
     * we store the account on the user, so this only calls the API once.
     */
    public function virtualAccount(Request $request)
    {
        $user = $request->user();

        // Already have one? Return it — no API call.
        if ($user->va_account_number) {
            return response()->json([
                'success' => true,
                'account' => [
                    'number' => $user->va_account_number,
                    'name'   => $user->va_account_name,
                    'bank'   => $user->va_bank_name,
                ],
            ]);
        }

        // Deposits must be on.
        if (! (bool) $this->setting('payment.deposits_enabled', true)) {
            return response()->json(['success' => false, 'message' => __('Deposits are temporarily unavailable.')], 422);
        }

        // The provider requires a valid 11-digit phone. Use the customer's, or
        // one they supply now via the modal. If neither is valid, tell the
        // client to prompt for it.
        $phone = preg_replace('/\D+/', '', (string) ($request->input('phone') ?: $user->phone));

        if (strlen($phone) !== 11) {
            return response()->json([
                'success'    => false,
                'need_phone' => true,
                'message'    => __('Please enter a valid 11-digit phone number to continue.'),
            ], 422);
        }

        // Save a newly-supplied phone so we don't ask again next time.
        if ($phone !== $user->phone) {
            DB::table('users')->where('id', $user->id)->update(['phone' => $phone, 'updated_at' => now()]);
        }

        // One account for each customer, even after a double tap.
        $lock = Cache::lock('wallet:va:' . $user->id, 60);
        if (! $lock->get()) {
            return response()->json(['success' => false, 'message' => __('Your account is already being made. Please wait a moment.')], 429);
        }

        try {
            return $this->makeVirtualAccount($user, $phone);
        } finally {
            $lock->release();
        }
    }

    private function makeVirtualAccount(object $user, string $phone)
    {
        // Another tap may have finished just before this one.
        $mine = DB::table('users')->where('id', $user->id)->first(['va_account_number', 'va_account_name', 'va_bank_name']);
        if ($mine && $mine->va_account_number) {
            return response()->json(['success' => true, 'account' => ['number' => $mine->va_account_number, 'name' => $mine->va_account_name, 'bank' => $mine->va_bank_name]]);
        }

        $base  = rtrim((string) Gateway::webblissBase(), '/');
        $token = (string) Gateway::webblissSecret();

        // The VA endpoint is POST /api/v1/virtual-accounts on the DOMAIN ROOT.
        // The base already ends in /api/v1, so strip any /api/vN suffix to get
        // the root, then append the full path — avoids api/v1/api/v1/… doubling.
        $root = preg_replace('#/api/v\d+/?$#', '', $base);
        $vaUrl = $root . '/api/v1/virtual-accounts';

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout(20)
                ->post($vaUrl, [
                    'customer_name'  => $user->name,
                    'customer_email' => $user->email,
                    'customer_phone' => $phone,
                ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => __('Could not reach the account provider. Try again shortly.')], 502);
        }

        if (! $response->successful()) {
            Log::warning('Virtual account was not made', ['user_id' => $user->id, 'status' => $response->status(), 'message' => mb_substr((string) json_encode($response->json('message')), 0, 200)]);

            return response()->json(['success' => false, 'message' => __('Could not make your account number right now. Please try again shortly.')], 422);
        }

        $data = $response->json('data') ?? [];
        $number = $data['account_number'] ?? null;

        if (! $number) {
            return response()->json(['success' => false, 'message' => __('Invalid response from the account provider.')], 502);
        }

        // Persist so we never create a duplicate.
        DB::table('users')->where('id', $user->id)->update([
            'va_account_number' => $number,
            'va_account_name'   => $data['account_name'] ?? $user->name,
            'va_bank_name'      => $data['bank_name'] ?? null,
            'updated_at'        => now(),
        ]);

        return response()->json([
            'success' => true,
            'account' => [
                'number' => $number,
                'name'   => $data['account_name'] ?? $user->name,
                'bank'   => $data['bank_name'] ?? null,
            ],
        ]);
    }

    /**
     * PaymentPoint webhook — a second virtual-account provider. Different
     * payload and header from WebBlissPay, so it gets its own handler, but it
     * credits wallets through the same idempotent path.
     */
    public function paymentPointWebhook(Request $request)
    {
        $payload = $request->getContent();
        $secret  = (string) Gateway::paymentPointSecret();

        // PaymentPoint's header casing/name can vary; check the common forms.
        $signature = $request->header('Paymentpoint-Signature')
            ?? $request->header('paymentpoint-signature')
            ?? $request->header('X-Paymentpoint-Signature')
            ?? $request->header('http_paymentpoint_signature')
            ?? '';

        // An empty key never matches, and the right signature is never logged.
        $match = $secret !== '' && is_string($signature) && $signature !== '' && (
            hash_equals(hash_hmac('sha256', $payload, $secret), $signature) ||
            hash_equals(base64_encode(hash_hmac('sha256', $payload, $secret, true)), $signature)
        );

        if (! $match) {
            Log::warning('PaymentPoint webhook: bad signature', ['secret_set' => $secret !== '', 'signed' => $signature !== '']);

            return response()->json(['error' => 'invalid signature'], 400);
        }

        $data = $request->all();

        $ok = ($data['notification_status'] ?? null) === 'payment_successful'
            || ($data['transaction_status'] ?? null) === 'success';

        if ($ok) {
            $this->creditPaymentPoint($data);
        }

        return response()->json(['received' => true]);
    }

    /**
     * Credit a wallet from a PaymentPoint transfer. Matches the customer by the
     * customer_id we set when creating their account (falling back to the
     * receiver account number, then email), credits the SETTLEMENT amount (what
     * we actually receive after fees), and dedupes on transaction_id.
     */
    private function creditPaymentPoint(array $data): void
    {
        $txId    = $data['transaction_id'] ?? null;
        $custId  = $data['customer']['customer_id'] ?? null;
        $account = $data['receiver']['account_number'] ?? null;
        $email   = $data['customer']['email'] ?? null;

        // Settlement amount is what actually lands with us; fall back to paid.
        $credit = (float) ($data['settlement_amount'] ?? $data['amount_paid'] ?? 0);

        if ($credit <= 0 || ! $txId || (! $custId && ! $account && ! $email)) {
            Log::warning('PaymentPoint webhook: incomplete payload', ['tx' => $txId]);
            return;
        }

        $funded = DB::transaction(function () use ($txId, $custId, $account, $email, $credit) {
            // Prefer our own customer_id, then the VA account, then email.
            $q = DB::table('users');
            if ($custId && ctype_digit((string) $custId)) {
                $q->where('id', (int) $custId);
            } elseif ($account) {
                $q->where('va_account_number', $account);
            } else {
                $q->where('email', $email);
            }
            $user = $q->lockForUpdate()->first();

            if (! $user) {
                Log::warning('PaymentPoint webhook: no matching user', ['tx' => $txId]);
                return null;
            }

            // Idempotency: never credit the same transaction twice.
            if (DB::table('wallet_transactions')->where('gateway_ref', $txId)->exists()) {
                return null;
            }

            $after = round((float) $user->wallet_balance + $credit, 2);
            DB::table('users')->where('id', $user->id)->update(['wallet_balance' => $after]);

            DB::table('wallet_transactions')->insert([
                'user_id'       => $user->id,
                'reference'     => 'PP' . strtoupper(Str::random(9)),
                'gateway_ref'   => $txId,
                'type'          => 'topup',
                'status'        => 'settled',
                'amount'        => $credit,
                'balance_after' => $after,
                'currency'      => (string) $this->setting('numbers.currency.code', 'NGN'),
                'note'          => 'Bank transfer',
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);

            $this->creditReferralCommission($user->id, $credit);

            return [$user->id, $after];
        });

        if ($funded) {
            $this->sendFundedEmail($funded[0], $credit, $funded[1], __('Bank transfer'), (string) $txId);
        }
    }

    // ── Shared helpers ───────────────────────────────────────────────

    private ?array $settingsCache = null;

    private function setting(string $key, mixed $default = null): mixed
    {
        if ($this->settingsCache === null) {
            $this->settingsCache = Cache::remember('settings', 300, function () {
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
        }

        return $this->settingsCache[$key] ?? $default ?? config('services.' . $key);
    }

    private function money(float $amount): array
    {
        return [
            'amount'    => $amount,
            'formatted' => $this->setting('numbers.currency.symbol')
                . number_format($amount, (int) $this->setting('numbers.currency.decimals')),
        ];
    }
}