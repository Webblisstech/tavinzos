@extends('layouts.app')

@section('title', __('Add funds'))

@section('content')
@php
    $presets   = collect([1000, 2000, 5000, 10000, 20000, 50000])->filter(fn ($p) => $p >= $min && $p <= $max)->values();
    $current   = (float) (auth()->user()->wallet_balance ?? 0);
    $providers = $providers ?? [];
    $popup     = $popup ?? null;
    $canMakeVa = $canMakeVa ?? true;
    $payOpen   = $deposits && $providers !== [];
    $hasBank   = $va || ($deposits && $canMakeVa);
    $picked    = isset($providers[old('provider')]) ? old('provider') : array_key_first($providers);
    $symbolN   = fn ($n) => $symbol . number_format($n);

    // Sizes are set inline so site-wide icon rules cannot shrink them.
    $line = fn (string $d, int $n = 18, $w = 2) => '<svg viewBox="0 0 24 24" width="' . $n . '" height="' . $n . '" style="display:block;flex-shrink:0;width:' . $n . 'px !important;height:' . $n . 'px !important;max-width:none !important" fill="none" stroke="currentColor" stroke-width="' . $w . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
    $card = '<rect x="3" y="5.500" width="18" height="13" rx="3"/><path d="M3 10h18M7 14.500h3"/>';
    $bank = '<path d="M12 3.500 4 8v1.500h16V8z"/><path d="M6 10v6.500M10 10v6.500M14 10v6.500M18 10v6.500M4 20h16"/>';
    $down = '<path d="m6 9 6 6 6-6"/>';
    $tick = '<path d="m5 12.500 4.500 4.500L19 7.500"/>';

    // A new top-up is checked by itself. One nobody paid after a day is only shown as not paid.
    $auto = 0;
    $rows = collect($ledger)->map(function ($t) use (&$auto) {
        $when = \Illuminate\Support\Carbon::parse($t['at']);
        $age  = now()->getTimestamp() - $when->getTimestamp();
        $state = match (true) {
            ($t['status'] ?? 'settled') === 'settled' => 'done',
            ($t['status'] ?? '') === 'pending'        => $age > 86400 ? 'old' : 'wait',
            default                                   => 'off',
        };

        return $t + ['state' => $state, 'auto' => $state === 'wait' && $age < 3600 && $auto++ < 3, 'when' => $when->format('j M Y, g:i A')];
    });
@endphp

<style>
    /* ── Add funds: phone first, colours come from the layout ── */
    .wa { display:grid; grid-template-columns:minmax(0,1fr); gap:14px; color:var(--ink); }
    .wa, .wa *, .wad, .wad * { box-sizing:border-box; }
    .wa [hidden], .wad [hidden] { display:none !important; }
    .wa p, .wa h2, .wad p, .wad h2 { margin:0; }
    .wa a, .wad a { text-decoration:none; }
    .wa button, .wad button { font-family:inherit; cursor:pointer; -webkit-tap-highlight-color:transparent; touch-action:manipulation; }
    .wa :is(a,button,summary):focus-visible, .wad button:focus-visible, .wa-way input:focus-visible + span { outline:2px solid var(--blue); outline-offset:2px; }
    .wa-num { font-variant-numeric:tabular-nums; letter-spacing:-.02em; }
    @media (min-width:640px) { .wa { max-width:560px; margin:0 auto; } }
    @media (min-width:1024px) { .wa { grid-template-columns:minmax(0,1fr) 370px; gap:20px 28px; align-items:start; max-width:990px; margin:0; } .wa-top { grid-column:1 / -1; } }
    .wa-col { display:grid; grid-template-columns:minmax(0,1fr); gap:14px; min-width:0; }

    /* Balance: same brown card and bars as the other pages */
    .wa-top { position:relative; isolation:isolate; overflow:hidden; padding:18px 17px 20px; border-radius:22px; background:var(--night); color:#fff; }
    .wa-top small { display:block; font-size:12.5px; color:rgba(255,255,255,.76); }
    .wa-top b { display:block; margin-top:2px; padding-right:96px; font-size:clamp(24px, 7.8vw, 32px); font-weight:800; line-height:1.3; letter-spacing:-.04em; overflow-wrap:anywhere; }
    .wa-top .app-bars { right:-14px; bottom:-6px; width:118px !important; height:98px !important; max-width:none !important; }
    .wa-top .app-bars rect { transform-box:fill-box; transform-origin:bottom; animation:wa-grow .7s var(--ease) backwards; }
    .wa-top .app-bars rect:nth-child(2) { animation-delay:.08s; }
    .wa-top .app-bars rect:nth-child(3) { animation-delay:.16s; }
    @media (min-width:640px) { .wa-top { padding:24px; border-radius:26px; } .wa-top .app-bars { right:18px; bottom:-26px; width:170px !important; height:142px !important; } }

    .wa-card { min-width:0; padding:14px 14px 16px; border:1px solid var(--line); border-radius:24px; background:var(--surface); }
    .wa-ico { display:grid; place-items:center; flex:0 0 36px; width:36px; height:36px; border-radius:50%; background:var(--peach); color:var(--accent); }

    /* Two ways to pay */
    .wa-ways { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:9px; margin-bottom:16px; }
    .wa-tab { display:flex; flex-direction:column; align-items:flex-start; gap:9px; min-width:0; padding:12px; border:1.5px solid var(--line); border-radius:18px; background:var(--surface); color:var(--ink); text-align:left; transition:border-color .2s, background .2s, transform .15s; }
    .wa-tab:active { transform:scale(.98); }
    .wa-tab[aria-selected="true"] { border-color:var(--blue); background:var(--blue-t); }
    .wa-tab[aria-selected="true"] .wa-ico { background:var(--blue); color:#fff; }
    .wa-tab .wa-ico { transition:background .2s, color .2s; }
    .wa-tab b { display:block; font-size:13.5px; font-weight:700; line-height:1.35; letter-spacing:-.02em; }
    .wa-tab small { display:block; font-size:11.5px; line-height:1.4; color:var(--muted); }
    .wa-panel { animation:wa-in .3s var(--ease); }

    .wa-label { display:block; margin:0 0 6px 2px; font-size:12.5px; font-weight:700; letter-spacing:-.01em; }
    .wa-amount { display:flex; align-items:center; gap:7px; height:60px; padding:0 16px; border:1.5px solid var(--line); border-radius:18px; background:var(--surface); transition:border-color .2s, box-shadow .2s; }
    .wa-amount:focus-within { border-color:var(--blue); box-shadow:0 0 0 4px var(--blue-t); }
    .wa-amount.is-bad { border-color:var(--coral); }
    .wa-amount span { font-size:21px; font-weight:800; color:var(--muted); }
    .wa .wa-amount input { flex:1; min-width:0; width:100%; height:100%; margin:0; padding:0; border:0; outline:0; background:transparent; box-shadow:none; color:var(--ink); font-family:inherit; font-size:23px; font-weight:800; letter-spacing:-.03em; font-variant-numeric:tabular-nums; }
    .wa .wa-amount input::placeholder { color:var(--muted); opacity:.45; }
    .wa-hint { margin:7px 2px 0 !important; font-size:12px; line-height:1.45; color:var(--muted); }
    .wa-hint.is-bad { color:var(--accent); font-weight:600; }
    .wa-pre { display:grid; grid-template-columns:repeat(3, minmax(0,1fr)); gap:8px; margin:12px 0 16px; }
    .wa-pre button { height:40px; padding:0 4px; border:1.5px solid var(--line); border-radius:20px; background:var(--surface); color:var(--ink); font-size:12.5px; font-weight:600; transition:background .2s, border-color .2s, color .2s, transform .15s; }
    .wa-pre button:active { transform:scale(.95); }
    .wa-pre button[aria-pressed="true"] { border-color:var(--blue); background:var(--blue); color:#fff; }

    /* Which company takes the payment */
    .wa-pays { display:grid; gap:8px; margin-bottom:16px; }
    .wa-way { position:relative; display:block; margin:0 !important; cursor:pointer; }
    .wa-way input { position:absolute; opacity:0; width:1px; height:1px; }
    .wa-way > span { display:flex; align-items:center; gap:11px; min-height:58px; padding:9px 13px 9px 11px; border:1.5px solid var(--line); border-radius:18px; background:var(--surface); transition:border-color .2s, background .2s; }
    .wa-way input:checked + span { border-color:var(--blue); background:var(--blue-t); }
    .wa-way div { flex:1; min-width:0; }
    .wa-way b { display:block; font-size:13.5px; font-weight:700; line-height:1.35; letter-spacing:-.02em; overflow-wrap:anywhere; }
    .wa-way small { display:block; font-size:11.5px; line-height:1.4; color:var(--muted); }
    .wa-way i { display:grid; place-items:center; flex:0 0 22px; width:22px; height:22px; border:1.5px solid var(--line); border-radius:50%; color:transparent; transition:background .2s, border-color .2s; }
    .wa-way input:checked + span i { border-color:var(--blue); background:var(--blue); color:#fff; }

    .wa-go { display:flex; align-items:center; justify-content:center; gap:9px; width:100%; min-height:50px; padding:8px 16px; border:0; border-radius:25px; background:var(--blue); color:#fff !important; font-size:14px; font-weight:700; transition:background .2s, transform .15s, opacity .2s; }
    .wa-go:hover:not(:disabled) { background:var(--blue-2); }
    .wa-go:active:not(:disabled) { transform:scale(.985); }
    .wa-go:disabled { opacity:.75; cursor:progress; }
    .is-busy::before { content:""; flex:none; width:16px; height:16px; border:2.5px solid currentColor; border-right-color:transparent; border-radius:50%; animation:wa-spin .7s linear infinite; }
    .wa-under { margin-top:11px !important; font-size:12px; line-height:1.5; text-align:center; color:var(--muted); }
    .wa .wa-under a, .wad .wa-under a { color:var(--accent); font-weight:700; }
    .wa-bad { margin-bottom:14px !important; padding:11px 14px; border-radius:15px; background:var(--blue-t); color:var(--accent); font-size:12.5px; font-weight:600; line-height:1.5; }

    /* The customer's own account number */
    .wa-acct { padding:15px 16px; border-radius:20px; background:var(--peach); color:var(--brown); }
    .dark .wa-acct { background:var(--bg); color:var(--ink); }
    .wa-acct > small { display:block; font-size:12.5px; font-weight:600; }
    .wa-acct div { display:flex; align-items:center; justify-content:space-between; gap:10px; margin:3px 0 4px; }
    .wa-acct b { min-width:0; font-size:clamp(21px, 6.8vw, 27px); font-weight:800; line-height:1.35; letter-spacing:.02em; font-variant-numeric:tabular-nums; overflow-wrap:anywhere; }
    .wa-acct p { font-size:12px; line-height:1.45; opacity:.85; overflow-wrap:anywhere; }
    .wa-copy { flex:none; min-width:74px; height:36px; padding:0 14px; border:0; border-radius:18px; background:var(--blue); color:#fff; font-size:12.5px; font-weight:700; transition:background .2s, transform .15s; }
    .wa-copy:active { transform:scale(.95); }
    .wa-copy.is-done { background:var(--mint); }
    .dark .wa-copy.is-done { color:#0f0f11; }
    .wa-say { margin:0 2px 13px !important; font-size:12.5px; line-height:1.55; color:var(--muted); }

    /* Top-ups */
    .wa-h { display:flex; align-items:baseline; justify-content:space-between; gap:10px; margin:0 2px 4px; }
    .wa .wa-h h2 { font-size:14.5px; font-weight:800; letter-spacing:-.02em; color:var(--ink); }
    .wa .wa-h a { padding:6px 0; font-size:12.5px; font-weight:600; color:var(--accent); }
    .wa-row { display:flex; align-items:center; gap:11px; min-height:60px; padding:9px 2px; border-top:1px solid var(--line); }
    .wa-row:first-child { border-top:0; }
    .wa-row > div { flex:1; min-width:0; }
    .wa-row b { display:block; font-size:13.5px; font-weight:700; line-height:1.4; }
    .wa-row small { display:block; font-size:11.5px; line-height:1.45; color:var(--muted); }
    .wa-row.is-done .wa-ico { background:var(--mint-t); color:var(--mint); }
    .wa-row:is(.is-old,.is-off) { color:var(--muted); }
    .wa-row:is(.is-old,.is-off) .wa-ico { background:var(--bg); color:var(--muted); }
    .wa-tag { flex:none; font-size:11.5px; font-weight:700; color:var(--mint); }
    .wa-row:is(.is-old,.is-off) .wa-tag { color:var(--muted); }
    .wa .wa-check { flex:none; display:inline-flex; align-items:center; height:32px; padding:0 13px; border-radius:16px; background:var(--blue-t); color:var(--accent); font-size:12px; font-weight:700; }
    .wa-dots::after { content:""; display:inline-block; width:1.1em; text-align:left; animation:wa-dots 1.5s steps(1) infinite; }
    .wa-more { width:100%; height:42px; margin-top:6px; border:0; border-radius:21px; background:var(--bg); color:var(--ink); font-size:12.5px; font-weight:600; }
    .wa-none { display:flex; align-items:center; gap:11px; padding:8px 2px 2px; font-size:12.5px; line-height:1.5; color:var(--muted); }

    .wa-how { padding:0; border:1px solid var(--line); border-radius:20px; background:var(--surface); overflow:hidden; }
    .wa-how summary { display:flex; align-items:center; gap:11px; min-height:56px; padding:9px 14px 9px 12px; font-size:13.5px; font-weight:700; list-style:none; cursor:pointer; }
    .wa-how summary::-webkit-details-marker { display:none; }
    .wa-how summary > span:nth-child(2) { flex:1; }
    .wa-how summary > svg { color:var(--muted); transition:transform .25s; }
    .wa-how[open] summary > svg { transform:rotate(180deg); }
    .wa-how iframe { display:block; width:100%; aspect-ratio:16/9; border:0; background:var(--bg); }
    .wa-how ol { display:grid; gap:8px; margin:0; padding:6px 18px 17px 36px; font-size:12.5px; line-height:1.5; color:var(--muted); list-style:decimal; }

    .wa-shut { padding:22px 10px 12px; text-align:center; }
    .wa-shut .wa-ico { margin:0 auto 12px; width:52px; height:52px; }
    .wa .wa-shut h2 { font-size:16px; font-weight:800; color:var(--ink); }
    .wa-shut p { max-width:300px; margin:6px auto 0; font-size:12.5px; line-height:1.55; color:var(--muted); }

    /* Small windows */
    .wad { width:min(380px, calc(100vw - 28px)); max-width:none; max-height:calc(100dvh - 28px); margin:auto; padding:24px 20px 20px; overflow:auto; border:0; border-radius:26px; background:var(--surface); color:var(--ink); text-align:center; }
    .wad[open] { animation:wa-pop .3s var(--ease); }
    .wad::backdrop { background:rgba(20,10,6,.55); animation:wa-fade .2s; }
    .wad h2 { font-size:18px; font-weight:800; letter-spacing:-.03em; line-height:1.35; color:var(--ink); }
    .wad h2 + p { margin-top:6px; font-size:13px; line-height:1.55; color:var(--muted); }
    .wad .wa-go { margin-top:18px; }
    .wad-back { width:100%; min-height:42px; margin-top:6px; border:0; background:transparent; color:var(--muted); font-size:13px; font-weight:600; }
    .wad input { width:100%; height:54px; margin-top:16px; padding:0 12px; border:1.5px solid var(--line); border-radius:17px; outline:0; background:var(--surface); box-shadow:none; color:var(--ink); font-family:inherit; font-size:18px; font-weight:700; letter-spacing:.08em; text-align:center; font-variant-numeric:tabular-nums; }
    .wad input:focus { border-color:var(--blue); box-shadow:0 0 0 4px var(--blue-t); }
    .wad-err { margin-top:9px !important; font-size:12.5px; font-weight:600; line-height:1.5; color:var(--accent); }
    .wad-face { display:grid; place-items:center; width:64px; height:64px; margin:0 auto 14px; border-radius:50%; background:var(--peach); color:var(--accent); }
    .wad-face.is-busy > * { display:none !important; }
    .wad-face.is-busy::before { width:26px; height:26px; border-width:3px; }
    .is-paid .wad-face { background:var(--mint-t); color:var(--mint); animation:wa-bump .5s var(--ease); }
    .is-paid .wad-face path { stroke-dasharray:24; animation:wa-draw .5s .12s var(--ease) backwards; }
    .wad-new { margin-top:14px !important; padding:11px; border-radius:15px; background:var(--bg); font-size:12.5px; color:var(--muted); }
    .wad-new b { color:var(--ink); font-size:14px; }

    @keyframes wa-in   { from { opacity:0; transform:translateY(8px); } }
    @keyframes wa-grow { from { transform:scaleY(.15); } }
    @keyframes wa-pop  { from { opacity:0; transform:translateY(16px) scale(.96); } }
    @keyframes wa-bump { from { transform:scale(.5); } 60% { transform:scale(1.1); } }
    @keyframes wa-draw { from { stroke-dashoffset:24; } }
    @keyframes wa-fade { from { opacity:0; } }
    @keyframes wa-spin { to { transform:rotate(1turn); } }
    @keyframes wa-dots { 0% { content:""; } 25% { content:"."; } 50% { content:".."; } 75% { content:"..."; } }
    @media (prefers-reduced-motion:reduce) { .wa *, .wad, .wad * { animation:none !important; transition:none !important; } .is-busy::before { animation:wa-spin 1.6s linear infinite !important; } }
    @media (max-width:339px) { .wa-card { padding:12px 11px 14px; } .wa-tab { padding:10px; } }
</style>

<div class="wa">
    <section class="wa-top">
        <svg class="app-bars" viewBox="0 0 120 100" aria-hidden="true"><rect x="0" y="58" width="24" height="60" rx="12"/><rect x="32" y="36" width="24" height="80" rx="12"/><rect x="64" y="10" width="24" height="110" rx="12"/><circle class="app-bars-dot" cx="108" cy="8" r="17"/></svg>
        <small>{{ __('Wallet balance') }}</small>
        <b class="wa-num" data-wallet-balance>{{ $symbol }}{{ number_format($current, 2) }}</b>
    </section>

    <div class="wa-col">
        <section class="wa-card">
            @if (session('error'))<p class="wa-bad" role="alert">{{ session('error') }}</p>@endif
            @if ($errors->has('amount'))<p class="wa-bad" role="alert">{{ $errors->first('amount') }}</p>@endif

            @if ($payOpen && $hasBank)
                <div class="wa-ways" role="tablist" aria-label="{{ __('How do you want to pay?') }}">
                    <button type="button" class="wa-tab" role="tab" id="t-pay" data-way="pay" aria-controls="p-pay" aria-selected="true"><span class="wa-ico">{!! $line($card) !!}</span><span><b>{{ __('Pay now') }}</b><small>{{ __('Card, transfer or USSD') }}</small></span></button>
                    <button type="button" class="wa-tab" role="tab" id="t-bank" data-way="bank" aria-controls="p-bank" aria-selected="false" tabindex="-1"><span class="wa-ico">{!! $line($bank) !!}</span><span><b>{{ __('My bank account') }}</b><small>{{ __('Send from any bank app') }}</small></span></button>
                </div>
            @endif

            @if ($payOpen)
                <form class="wa-panel" id="p-pay" method="POST" action="{{ route('wallet.deposit') }}" novalidate autocomplete="off">
                    @csrf
                    <label class="wa-label" for="amount">{{ __('How much?') }}</label>
                    <div class="wa-amount" id="amount-box"><span>{{ $symbol }}</span><input id="amount" name="amount" type="text" inputmode="numeric" maxlength="13" value="{{ old('amount') }}" placeholder="0" aria-describedby="amount-hint"></div>
                    <p class="wa-hint" id="amount-hint" aria-live="polite"></p>

                    @if ($presets->isNotEmpty())
                        <div class="wa-pre" role="group" aria-label="{{ __('Quick amounts') }}">
                            @foreach ($presets as $preset)<button type="button" class="wa-num" data-preset="{{ $preset }}" aria-pressed="false">{{ $symbolN($preset) }}</button>@endforeach
                        </div>
                    @endif

                    @if (count($providers) > 1)
                        <span class="wa-label" id="l-with">{{ __('Pay with') }}</span>
                        <div class="wa-pays" role="radiogroup" aria-labelledby="l-with">
                            @foreach ($providers as $key => $p)
                                <label class="wa-way"><input type="radio" name="provider" value="{{ $key }}" @checked($key === $picked)><span><span class="wa-ico">{!! $line($key === 'swiftkash' ? '<path d="M13 3 5.500 13.500H12L11 21l7.500-10.500H12z"/>' : $card) !!}</span><div><b>{{ $p['name'] }}</b><small>{{ $key === 'swiftkash' ? __('Opens on this page') : __('Opens a secure payment page') }}</small></div><i>{!! $line($tick, 12, 3.2) !!}</i></span></label>
                            @endforeach
                        </div>
                    @else
                        <input type="hidden" name="provider" value="{{ $picked }}">
                    @endif

                    <p class="wa-bad" id="pay-error" role="alert" hidden></p>
                    <button type="submit" class="wa-go" id="pay"><span id="pay-label">{{ __('Pay') }}</span></button>
                    <p class="wa-under" id="pay-open" hidden>{{ __('Payment did not open?') }} <a href="#" id="pay-link">{{ __('Open it here') }}</a></p>
                    @if ($note)<p class="wa-under">{{ $note }}</p>@endif
                    @if (count($providers) === 1)<p class="wa-under">{{ __('Paid safely through :name', ['name' => $providers[$picked]['name']]) }}</p>@endif
                </form>
            @elseif (! $va)
                <div class="wa-shut">
                    <span class="wa-ico">{!! $line('<rect x="5" y="10.500" width="14" height="10" rx="3"/><path d="M8 10.500V8a4 4 0 0 1 8 0v2.500"/>', 24) !!}</span>
                    <h2>{{ __('Deposits are paused') }}</h2>
                    <p>{{ __('You cannot add money right now. Please check back shortly. Your balance is safe.') }}</p>
                </div>
            @endif

            @if ($hasBank)
                <div class="wa-panel" id="p-bank" @if ($payOpen) role="tabpanel" aria-labelledby="t-bank" hidden @endif>
                    <div id="va-box" @unless ($va) hidden @endunless>
                        <p class="wa-say">{{ __('Send any amount to this account. It goes to your wallet by itself.') }}</p>
                        <div class="wa-acct">
                            <small id="va-bank">{{ $va['bank'] ?? '' }}</small>
                            <div><b id="va-number">{{ $va['number'] ?? '' }}</b><button type="button" class="wa-copy" id="va-copy">{{ __('Copy') }}</button></div>
                            <p id="va-name">{{ $va['name'] ?? '' }}</p>
                        </div>
                        <p class="wa-hint">{{ __('This account is yours only. The bank fee may be taken from what you send.') }}</p>
                    </div>
                    @unless ($va)
                        <div id="va-new">
                            <p class="wa-say">{{ __('Get your own account number. Send money to it any time from your bank app, and it goes to your wallet by itself.') }}</p>
                            <button type="button" class="wa-go" id="va-make"><span>{{ __('Get my account number') }}</span></button>
                            <p class="wad-err wa-under" id="va-error" role="alert" hidden></p>
                        </div>
                    @endunless
                </div>
            @endif
        </section>
    </div>

    <div class="wa-col">
        <section class="wa-card">
            <div class="wa-h"><h2>{{ __('Your top-ups') }}</h2>@if ($rows->isNotEmpty() && Route::has('transactions.index'))<a href="{{ route('transactions.index') }}">{{ __('All transactions') }}</a>@endif</div>
            <div id="tops">
                @forelse ($rows as $t)
                    <div class="wa-row is-{{ $t['state'] }}" @if ($loop->index > 4) hidden @endif>
                        <span class="wa-ico">{!! $line(match ($t['state']) { 'done' => '<path d="M12 5v14M6 13l6 6 6-6"/>', 'wait' => '<circle cx="12" cy="12" r="8.500"/><path d="M12 7.500V12l3 2"/>', default => '<path d="M7 7l10 10M17 7 7 17"/>' }, 17) !!}</span>
                        <div><b class="wa-num">{{ $t['money']['formatted'] }}</b><small>{{ $t['when'] }}</small></div>
                        @if ($t['auto'])
                            <span class="wa-tag wa-dots" style="color:var(--accent)" data-pending="{{ $t['ref'] }}" data-again="{{ route('wallet.recheck', $t['ref']) }}">{{ __('Checking') }}</span>
                        @elseif ($t['state'] === 'wait')
                            <a class="wa-check" href="{{ route('wallet.recheck', $t['ref']) }}">{{ __('Check') }}</a>
                        @else
                            <span class="wa-tag">{{ ['done' => __('Added'), 'old' => __('Not paid')][$t['state']] ?? __('Failed') }}</span>
                        @endif
                    </div>
                @empty
                    <div class="wa-none"><span class="wa-ico">{!! $line('<path d="M12 5v14M6 13l6 6 6-6"/>', 17) !!}</span>{{ __('Money you add will show here.') }}</div>
                @endforelse
            </div>
            @if ($rows->count() > 5)<button type="button" class="wa-more" id="tops-more">{{ __('Show more') }}</button>@endif
        </section>

        <details class="wa-how">
            <summary><span class="wa-ico">?</span><span>{{ __('How it works') }}</span>{!! $line($down, 16) !!}</summary>
            @if ($tutorial)<iframe src="{{ $tutorial }}" title="{{ __('How to add money') }}" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; clipboard-write; encrypted-media; picture-in-picture" allowfullscreen></iframe>@endif
            <ol>
                <li>{{ __('Type how much you want to add.') }}</li>
                <li>{{ __('Tap Pay, then choose card, transfer or USSD.') }}</li>
                <li>{{ __('Finish the payment. Your balance changes by itself.') }}</li>
                <li>{{ __('Paid but nothing changed? Tap Check next to the top-up.') }}</li>
            </ol>
        </details>
    </div>
</div>

<dialog class="wad" id="result" aria-labelledby="r-title">
    <div class="wad-face is-busy" id="r-face">{!! $line($tick, 32, 2.6) !!}</div>
    <h2 id="r-title" tabindex="-1" autofocus></h2>
    <p id="r-text" aria-live="polite"></p>
    <p class="wad-new" id="r-new" hidden>{{ __('New balance') }} <b class="wa-num" id="r-balance"></b></p>
    <button type="button" class="wa-go" id="r-ok"></button>
</dialog>

<dialog class="wad" id="phone" aria-labelledby="ph-title">
    <h2 id="ph-title">{{ __('Your phone number') }}</h2>
    <p>{{ __('The bank needs it to make your account number.') }}</p>
    <input id="ph-in" type="tel" inputmode="numeric" maxlength="11" placeholder="08012345678" autocomplete="tel" aria-label="{{ __('Phone number') }}">
    <p class="wad-err" id="ph-err" role="alert" hidden></p>
    <button type="button" class="wa-go" id="ph-ok"><span>{{ __('Get my account number') }}</span></button>
    <button type="button" class="wad-back" id="ph-x">{{ __('Not now') }}</button>
</dialog>
@endsection

@push('scripts')
@php
    $waData = [
        'min' => (float) $min, 'max' => (float) $max, 'symbol' => $symbol, 'mins' => array_map(fn ($p) => $p['min'], $providers),
        'status' => url('/wallet/status'), 'va' => route('wallet.virtual-account'), 'csrf' => csrf_token(),
    ];
@endphp
@if ($payOpen && $popup)<script src="{{ $popup }}" async></script>@endif
<script>window.WA = {{ \Illuminate\Support\Js::from($waData) }};</script>
@verbatim
<script>
(() => {
    const cfg = window.WA, $ = (id) => document.getElementById(id), show = (n, on) => { if (n) n.hidden = !on; };
    const money = (n) => cfg.symbol + Number(n).toLocaleString('en-US');
    const wait = (ms) => new Promise((r) => setTimeout(r, ms));
    async function api(url, body) {
        const headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': cfg.csrf };
        if (body) headers['Content-Type'] = 'application/json';
        const res = await fetch(url, { method: body ? 'POST' : 'GET', credentials: 'same-origin', headers, body: body ? JSON.stringify(body) : undefined });
        return { ok: res.ok, status: res.status, body: await res.json().catch(() => ({})) };
    }
    const setBalance = (b) => { if (b) document.querySelectorAll('#wallet-balance, [data-wallet-balance]').forEach((n) => { n.textContent = b.formatted; }); };
    const signedOut = 'You were signed out. Reload the page and log in.';

    /* ── Pay now, or my bank account ── */
    const tabs = [...document.querySelectorAll('.wa-tab')];
    function way(name, keep) {
        tabs.forEach((t) => { const on = t.dataset.way === name; t.setAttribute('aria-selected', on); t.tabIndex = on ? 0 : -1; show($('p-' + t.dataset.way), on); });
        if (keep) try { sessionStorage.setItem('wa-way', name); } catch (e) {}
    }
    tabs.forEach((t, i) => {
        t.addEventListener('click', () => way(t.dataset.way, true));
        t.addEventListener('keydown', (e) => { if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') { const o = tabs[1 - i]; o.click(); o.focus(); } });
    });
    if (tabs.length) { let last = null; try { last = sessionStorage.getItem('wa-way'); } catch (e) {} way(last === 'bank' && !document.querySelector('.wa-bad:not([hidden])') ? 'bank' : 'pay'); }

    /* ── Amount ── */
    const form = $('p-pay'), input = $('amount');
    const provider = () => { const r = form.querySelector('[name=provider]:checked') || form.querySelector('[name=provider][type=hidden]'); return r ? r.value : ''; };
    const least = () => Math.max(cfg.min, cfg.mins[provider()] || 0);
    const typed = () => parseInt(input.value.replace(/\D/g, ''), 10) || 0;
    let busy = false;
    function hint(bad) {
        const v = typed(), low = least(), h = $('amount-hint');
        h.textContent = bad && v && v < low ? 'The smallest amount is ' + money(low) : bad && v > cfg.max ? 'The biggest amount is ' + money(cfg.max) : bad && !v ? 'Type how much you want to add' : 'From ' + money(low) + ' to ' + money(cfg.max);
        h.classList.toggle('is-bad', !!bad); $('amount-box').classList.toggle('is-bad', !!bad);
    }
    function draw() {
        const v = typed();
        document.querySelectorAll('[data-preset]').forEach((b) => b.setAttribute('aria-pressed', Number(b.dataset.preset) === v));
        $('pay').disabled = busy; $('pay').classList.toggle('is-busy', busy);
        $('pay-label').textContent = busy ? 'Opening payment…' : v ? 'Pay ' + money(v) : 'Pay';
    }
    function format() {
        const tail = input.value.slice(input.selectionStart).replace(/\D/g, '').length, v = input.value.replace(/\D/g, '').replace(/^0+/, '').slice(0, 9);
        input.value = v ? Number(v).toLocaleString('en-US') : '';
        let at = input.value.length; for (let n = tail; n > 0 && at > 0; at--) if (/\d/.test(input.value[at - 1])) n--;
        if (document.activeElement === input) input.setSelectionRange(at, at);
    }
    const payError = (text) => { $('pay-error').textContent = text || ''; show($('pay-error'), !!text); };

    if (form) {
        input.value = input.value.replace(/\.\d*$/, '');
        input.addEventListener('input', () => { format(); hint(); payError(); draw(); });
        input.addEventListener('blur', () => { if (typed() && (typed() < least() || typed() > cfg.max)) hint(true); });
        document.querySelectorAll('[data-preset]').forEach((b) => b.addEventListener('click', () => { if (busy) return; input.value = Number(b.dataset.preset).toLocaleString('en-US'); hint(); payError(); draw(); }));
        form.querySelectorAll('[type=radio]').forEach((r) => r.addEventListener('change', () => { hint(typed() > 0 && typed() < least()); payError(); }));
        form.addEventListener('submit', (e) => {
            if (busy) return e.preventDefault();   // one payment for one tap
            if (typed() < least() || typed() > cfg.max) { e.preventDefault(); hint(true); return input.focus(); }
            if (provider() === 'swiftkash') { e.preventDefault(); input.blur(); return payHere(); }
            busy = true; draw();                   // the other one opens its own page
        });
        // Back from the payment page with the back button
        window.addEventListener('pageshow', (e) => { if (e.persisted) { busy = false; draw(); } });
        format(); hint(); draw();
    }

    /* ── Pay in a popup on this page ── */
    async function payHere() {
        busy = true; payError(); show($('pay-open'), false); draw();
        let r = null;
        try { r = await api(form.action, { amount: String(typed()), provider: 'swiftkash' }); } catch (e) { console.error('deposit', e); }
        const d = r ? r.body : {};
        if (!r || !r.ok || !d.success || !d.url) {
            busy = false; draw();
            return payError(!r ? 'Could not reach the server. Check your connection.' : r.status === 419 || r.status === 401 ? signedOut : d.message || 'Could not start the payment. Please try again.');
        }

        const leave = () => { window.location.href = d.url; };
        for (let i = 0; i < 16 && typeof window.SwiftKashPop === 'undefined'; i++) await wait(250);   // slow network
        if (typeof window.SwiftKashPop === 'undefined' || !d.code) return leave();

        // Only what our server hears counts. The popup just tells us when to ask.
        let over = false;
        const end = (paid) => { if (over) return; over = true; clearTimeout(late); show($('pay-open'), false); busy = false; draw(); confirmPaid(d.reference, paid); };
        const late = setTimeout(() => { $('pay-link').href = d.url; show($('pay-open'), true); }, 6000);
        try {
            new window.SwiftKashPop().resumeTransaction(d.code, {
                onLoad: () => { clearTimeout(late); show($('pay-open'), false); },
                onSuccess: () => end(true),
                onCancel: () => end(false),
                onError: (e) => { console.error('popup', e); if (!over) { over = true; clearTimeout(late); leave(); } },
            });
        } catch (e) { console.error('popup', e); clearTimeout(late); leave(); }
    }

    /* ── Ask our server until the money is in ── */
    const box = $('result'); let run = 0;
    async function ask(ref) { try { const r = await api(cfg.status + '/' + encodeURIComponent(ref)); return r.ok ? r.body : {}; } catch (e) { return {}; } }
    function result(state, title, text, button) {
        box.classList.toggle('is-paid', state === 'paid'); $('r-face').classList.toggle('is-busy', state === 'busy');
        $('r-title').textContent = title; $('r-text').textContent = text; $('r-ok').textContent = button; show($('r-ok'), !!button); show($('r-new'), false);
        if (!box.open) box.showModal();
    }
    function added(d) {
        setBalance(d.balance); result('paid', 'Money added', d.message || '', 'Done');
        if (d.balance) { $('r-balance').textContent = d.balance.formatted; show($('r-new'), true); }
        box.dataset.paid = 1;
    }
    async function confirmPaid(ref, paid) {
        const mine = ++run; delete box.dataset.paid;
        if (paid) result('busy', 'Confirming your payment', 'This takes a few seconds. Please keep this page open.', '');
        // Closed without paying? They may still have sent a transfer, so keep asking quietly for a while.
        for (let i = 0; i < (paid ? 24 : 40) && mine === run; i++) {
            const d = await ask(ref);
            if (mine !== run) return;
            if (d.settled) return added(d);
            if (d.state === 'mismatch') return result('wait', 'Please contact support', d.message, 'OK');
            if (!paid && i === 0) payError('Payment closed. If you already sent the money, it will be added by itself.');
            await wait(paid ? 2500 : 5000);
        }
        if (paid && mine === run) result('wait', 'Still waiting for your bank', 'Your money is safe. It will be added by itself as soon as it is confirmed. You can close this page.', 'OK');
    }
    $('r-ok').addEventListener('click', () => box.close());
    box.addEventListener('cancel', (e) => { if ($('r-ok').hidden) e.preventDefault(); });
    box.addEventListener('close', () => { if (box.dataset.paid) window.location.reload(); });

    /* ── New top-ups still waiting check themselves ── */
    document.querySelectorAll('[data-pending]').forEach(async (tag, i) => {
        await wait(1200 + i * 900);
        for (let n = 0; n < 24; n++) {
            if (document.hidden) { await wait(3000); continue; }
            const d = await ask(tag.dataset.pending);
            if (d.settled) { if (box.open) return; return added(d); }
            if (d.state === 'closed' || d.state === 'mismatch') break;
            await wait(5000);
        }
        const a = document.createElement('a'); a.className = 'wa-check'; a.href = tag.dataset.again; a.textContent = 'Check'; tag.replaceWith(a);
    });
    if ($('tops-more')) $('tops-more').addEventListener('click', () => { document.querySelectorAll('#tops > [hidden]').forEach((r) => { r.hidden = false; }); $('tops-more').remove(); });

    /* ── My account number ── */
    const make = $('va-make'), phone = $('phone');
    async function getAccount(button, error, number) {
        if (button.disabled) return;
        const label = button.querySelector('span'), text = label.textContent;
        button.disabled = true; button.classList.add('is-busy'); label.textContent = 'Please wait…'; show(error, false);
        let r = null; try { r = await api(cfg.va, number ? { phone: number } : { get: 1 }); } catch (e) { console.error('account', e); }
        button.disabled = false; button.classList.remove('is-busy'); label.textContent = text;
        const d = r ? r.body : {};
        if (d.success && d.account) {
            $('va-bank').textContent = d.account.bank || ''; $('va-number').textContent = d.account.number; $('va-name').textContent = d.account.name || '';
            show($('va-new'), false); show($('va-box'), true); if (phone.open) phone.close(); return;
        }
        if (d.need_phone && !number) { show($('ph-err'), false); phone.showModal(); return $('ph-in').focus(); }
        error.textContent = !r ? 'Could not reach the server. Check your connection.' : r.status === 419 || r.status === 401 ? signedOut : d.message || 'Could not make your account number. Please try again.'; show(error, true);
    }
    if (make) make.addEventListener('click', () => getAccount(make, $('va-error')));
    $('ph-in').addEventListener('input', (e) => { e.target.value = e.target.value.replace(/\D/g, '').slice(0, 11); show($('ph-err'), false); });
    $('ph-in').addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); $('ph-ok').click(); } });
    $('ph-ok').addEventListener('click', () => {
        const v = $('ph-in').value;
        if (v.length !== 11) { $('ph-err').textContent = 'Type all 11 digits, like 08012345678.'; return show($('ph-err'), true); }
        getAccount($('ph-ok'), $('ph-err'), v);
    });
    $('ph-x').addEventListener('click', () => phone.close());

    if ($('va-copy')) $('va-copy').addEventListener('click', async () => {
        const b = $('va-copy'), node = $('va-number'); let ok = false;
        try { await navigator.clipboard.writeText(node.textContent.trim()); ok = true; }
        catch (e) { const s = getSelection(), range = document.createRange(); range.selectNodeContents(node); s.removeAllRanges(); s.addRange(range); try { ok = document.execCommand('copy'); } catch (x) {} if (ok) s.removeAllRanges(); }
        b.textContent = ok ? 'Copied' : 'Hold to copy'; b.classList.toggle('is-done', ok);
        setTimeout(() => { b.textContent = 'Copy'; b.classList.remove('is-done'); }, 1800);
    });
})();
</script>
@endverbatim
@endpush