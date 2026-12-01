@extends('layouts.app')

@section('title', __('Add funds'))

@section('content')
@php
    $presets  = collect([1000, 2000, 5000, 10000, 20000, 50000])->filter(fn ($p) => $p >= $min && $p <= $max)->values();
    $current  = (float) (auth()->user()->wallet_balance ?? 0);
    $pendingN = collect($ledger)->where('status', 'pending')->count();
@endphp

<style>
    /* ── Add funds: self-contained, no Tailwind rebuild needed ───────── */
    .wl { --blue:#3b78f0; --blue-2:#2f62d8; --green:#57c25c; --amber:#f5a524; --coral:#ec5c3d; --pink:#ea6fb4; --violet:#8b5cf6; --night:#121a2e;
          --ink:#0f172a; --muted:#64748b; --line:#e6e8ef; --card:#fff; --soft:#f4f6fb; --ease:cubic-bezier(.2,.7,.2,1);
          color:var(--ink); display:grid; gap:14px; grid-template-columns:minmax(0,1fr); min-width:0; }
    .dark .wl, .dark .wl-modal { --ink:#e8eaf2; --muted:#9aa3b8; --line:#262c40; --card:#11182b; --soft:#161e33; }
    .wl *, .wl-modal * { box-sizing:border-box; }
    .wl[hidden], .wl [hidden], .wl-modal[hidden], .wl-modal [hidden] { display:none !important; }
    .wl > * { min-width:0; max-width:100%; }
    .wl-num { font-variant-numeric:tabular-nums; letter-spacing:-.02em; }
    .wl h3 { color:var(--ink); }

    /* Balance strip */
    .wl-hero {
        position:relative; overflow:hidden; display:flex; align-items:center; justify-content:space-between; gap:12px;
        padding:14px 16px; border-radius:20px; color:#fff; background:linear-gradient(120deg, #3b78f0, #2a4fc0);
        box-shadow:0 18px 34px -18px rgba(59,120,240,.85);
    }
    .wl-hero::before { content:""; position:absolute; width:170px; height:170px; right:-50px; top:-90px; border-radius:999px; background:rgba(255,255,255,.12); animation:wl-float 9s ease-in-out infinite; }
    .wl-hero > * { position:relative; min-width:0; }
    .wl-hero small { display:block; font-size:9.5px; font-weight:700; letter-spacing:.14em; text-transform:uppercase; opacity:.78; }
    .wl-hero b { display:block; margin-top:4px; font-size:clamp(18px, 5.4vw, 24px); font-weight:800; color:#fff; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .wl-hero-badge { display:inline-flex; align-items:center; gap:6px; flex-shrink:0; padding:7px 12px; border-radius:999px; background:rgba(255,255,255,.18); font-size:9.5px; font-weight:800; }
    .wl-hero-badge i { width:7px; height:7px; border-radius:999px; background:#fde68a; animation:wl-pulse 1.6s infinite; }

    /* Grid */
    .wl-grid { display:grid; gap:14px; grid-template-columns:minmax(0,1fr); }
    @media (min-width:1024px) { .wl-grid { grid-template-columns:minmax(0,7fr) minmax(0,5fr); align-items:start; } }
    .wl-col { display:grid; gap:14px; grid-template-columns:minmax(0,1fr); min-width:0; }
    /* Phones/tablets: one column in the order people need — pay, bank account, history, help */
    @media (max-width:1023px) {
        .wl-col { display:contents; }
        .wl-o1 { order:1; } .wl-o2 { order:2; } .wl-o3 { order:3; } .wl-o4 { order:4; }
    }
    .wl-card { min-width:0; padding:18px; border-radius:22px; background:var(--card); border:1px solid var(--line); }
    @media (min-width:640px) { .wl-card { padding:22px; } }
    @media (max-width:374px) { .wl-card { padding:14px; border-radius:18px; } }
    .wl-head { display:flex; align-items:center; gap:12px; margin-bottom:16px; }
    .wl-head-ico { display:grid; place-items:center; width:34px; height:34px; flex-shrink:0; border-radius:12px; color:#fff; background:var(--c); box-shadow:0 10px 18px -10px var(--c); }
    .wl-head-ico svg { width:19px; height:19px; }
    .wl-head h3 { margin:0; font-size:13px; font-weight:800; letter-spacing:-.02em; }
    .wl-head p { margin:2px 0 0; font-size:10px; color:var(--muted); }

    .wl-alert { margin-bottom:14px; padding:11px 13px; border-radius:14px; background:rgba(236,92,61,.1); color:#c2410c; font-size:11px; font-weight:600; text-align:center; }
    .dark .wl-alert { color:#fdba74; }

    .wl-label { display:block; margin:0 0 8px; font-size:9.5px; font-weight:800; letter-spacing:.1em; text-transform:uppercase; color:var(--muted); }

    /* Gateway */
    .wl-gateway { display:flex; align-items:center; gap:10px; padding:11px 12px; margin-bottom:18px; border:1.5px solid var(--blue); border-radius:16px; background:rgba(59,120,240,.06); }
    .wl-gateway span.ico { display:grid; place-items:center; width:32px; height:32px; flex-shrink:0; border-radius:10px; background:var(--blue); color:#fff; }
    .wl-gateway b { display:block; font-size:11.5px; }
    .wl-gateway small { display:block; font-size:9.5px; color:var(--muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .wl-gateway > div { flex:1; min-width:0; }
    .wl-tick { display:grid; place-items:center; width:22px; height:22px; flex-shrink:0; border-radius:999px; background:var(--blue); color:#fff; }

    /* Presets */
    .wl-presets { display:grid; grid-template-columns:repeat(3, minmax(0,1fr)); gap:8px; margin-bottom:12px; }
    @media (min-width:640px) { .wl-presets { grid-template-columns:repeat(6, minmax(0,1fr)); } }
    @media (min-width:1024px) { .wl-presets { grid-template-columns:repeat(3, minmax(0,1fr)); } }
    @media (min-width:1280px) { .wl-presets { grid-template-columns:repeat(6, minmax(0,1fr)); } }
    .wl-preset {
        height:38px; border:1.5px solid var(--line); border-radius:12px; background:var(--card); color:var(--ink);
        font-size:11px; font-weight:800; cursor:pointer; transition:border-color .2s, background .2s, color .2s, transform .15s;
    }
    .wl-preset:hover { border-color:var(--blue); }
    .wl-preset:active { transform:scale(.95); }
    .wl-preset.is-on { border-color:var(--blue); background:var(--blue); color:#fff; box-shadow:0 8px 16px -10px rgba(59,120,240,.9); }

    /* Amount */
    .wl-amount { display:flex; align-items:center; gap:6px; height:54px; padding:0 14px; border:1.5px solid var(--line); border-radius:16px; background:var(--card);
                 transition:border-color .2s, box-shadow .2s; }
    .wl-amount:focus-within { border-color:var(--blue); box-shadow:0 0 0 4px rgba(59,120,240,.1); }
    .wl-amount span { font-size:17.5px; font-weight:800; color:var(--muted); }
    .wl-amount input { flex:1; min-width:0; height:100%; border:0; outline:0; background:transparent; padding:0; color:var(--ink);
                       font-size:19px; font-weight:800; font-variant-numeric:tabular-nums; box-shadow:none !important; -moz-appearance:textfield; }
    .wl-amount input::-webkit-outer-spin-button, .wl-amount input::-webkit-inner-spin-button { -webkit-appearance:none; margin:0; }
    .wl-amount input::placeholder { font-size:13px; font-weight:500; color:#a0a7b8; }
    .wl-hint { display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap; margin-top:7px; font-size:9.5px; color:var(--muted); }
    .wl-hint.bad { color:var(--coral); font-weight:700; }

    .wl-cta { display:flex; align-items:center; justify-content:center; gap:8px; width:100%; height:48px; margin-top:14px; border:0; border-radius:999px;
              background:var(--blue); color:#fff; font-size:13px; font-weight:800; cursor:pointer;
              box-shadow:0 14px 28px -14px rgba(59,120,240,.85); transition:background .2s, transform .15s; }
    .wl-cta:hover:not(:disabled) { background:var(--blue-2); }
    .wl-cta:active:not(:disabled) { transform:scale(.98); }
    .wl-cta:disabled { opacity:.7; cursor:progress; }
    .wl-cta.is-busy::before { content:""; width:16px; height:16px; border-radius:999px; border:2.5px solid rgba(255,255,255,.4); border-top-color:#fff; animation:wl-spin .7s linear infinite; }
    .wl-secure { display:flex; align-items:center; justify-content:center; gap:6px; margin-top:12px; font-size:9.5px; color:var(--muted); text-align:center; }
    .wl-note { margin-top:10px; font-size:10px; color:var(--muted); text-align:center; }

    /* Bank account card */
    .wl-bank {
        position:relative; overflow:hidden; padding:18px; border-radius:20px; color:#fff;
        background:linear-gradient(135deg, var(--night) 0%, #24305a 100%);
        box-shadow:0 18px 34px -18px rgba(18,26,46,.8);
    }
    .wl-bank::before { content:""; position:absolute; width:180px; height:180px; right:-70px; top:-80px; border-radius:999px; background:radial-gradient(circle, rgba(59,120,240,.55), transparent 70%); }
    .wl-bank::after  { content:""; position:absolute; width:140px; height:140px; left:-60px; bottom:-80px; border-radius:999px; background:radial-gradient(circle, rgba(234,111,180,.35), transparent 70%); }
    .wl-bank > * { position:relative; z-index:1; }
    .wl-bank-top { display:flex; align-items:center; justify-content:space-between; gap:10px; }
    .wl-bank-top small { font-size:9.5px; font-weight:700; letter-spacing:.14em; text-transform:uppercase; opacity:.7; }
    .wl-bank-top b { font-size:11.5px; font-weight:800; color:#fff; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .wl-acct { display:flex; align-items:center; justify-content:space-between; gap:10px; margin-top:14px; }
    .wl-acct span { font-size:clamp(18px, 6.2vw, 24px); font-weight:800; letter-spacing:.06em; color:#fff; font-variant-numeric:tabular-nums; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .wl-copy { flex-shrink:0; height:34px; padding:0 14px; border:0; border-radius:999px; background:#fff; color:var(--night); font-size:10px; font-weight:800; cursor:pointer; transition:transform .15s; }
    .wl-copy:active { transform:scale(.94); }
    .wl-copy.is-done { background:var(--green); color:#fff; }
    .wl-acct-name { margin-top:6px; font-size:10.5px; opacity:.8; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .wl-bank p.wl-bank-note { margin:14px 0 0; padding-top:12px; border-top:1px solid rgba(255,255,255,.12); font-size:9.5px; line-height:1.5; opacity:.75; }
    .wl-gen { display:flex; align-items:center; justify-content:center; gap:8px; width:100%; height:44px; border:1.5px dashed var(--line); border-radius:16px;
              background:var(--soft); color:var(--ink); font-size:11.5px; font-weight:800; cursor:pointer; transition:border-color .2s, background .2s; }
    .wl-gen:hover:not(:disabled) { border-color:var(--blue); background:rgba(59,120,240,.06); }
    .wl-gen:disabled { opacity:.7; cursor:progress; }
    .wl-gen.is-busy::before { content:""; width:15px; height:15px; border-radius:999px; border:2.5px solid rgba(59,120,240,.25); border-top-color:var(--blue); animation:wl-spin .7s linear infinite; }
    .wl-err { margin-top:8px; font-size:10.5px; font-weight:600; color:var(--coral); text-align:center; }

    /* How-to */
    .wl-video { margin:0 -18px 16px; aspect-ratio:16/9; background:var(--soft); }
    @media (min-width:640px) { .wl-video { margin:0 -22px 16px; } }
    @media (max-width:374px) { .wl-video { margin:0 -14px 14px; } }
    .wl-video iframe { width:100%; height:100%; border:0; display:block; }
    .wl-steps { margin:0; padding:0; list-style:none; display:grid; gap:10px; }
    .wl-steps li { display:flex; align-items:flex-start; gap:10px; font-size:11px; color:var(--muted); }
    .wl-steps li span:first-child { display:grid; place-items:center; width:24px; height:24px; flex-shrink:0; border-radius:999px; background:var(--c); color:#fff; font-size:9.5px; font-weight:800; }
    .wl-steps li span:last-child { padding-top:3px; }

    /* History */
    .wl-list { display:grid; gap:4px; grid-template-columns:minmax(0,1fr); }
    .wl-row { display:flex; align-items:center; gap:11px; min-width:0; padding:10px 6px; border-radius:14px; transition:background .2s; animation:wl-rise .4s var(--ease) backwards; }
    .wl-row:hover { background:var(--soft); }
    .wl-dot { display:grid; place-items:center; width:34px; height:34px; flex-shrink:0; border-radius:11px; color:#fff; background:var(--c); }
    .wl-dot svg { width:17px; height:17px; }
    .wl-row-main { flex:1; min-width:0; }
    .wl-row-main b { display:flex; align-items:center; gap:6px; font-size:11.5px; font-weight:700; color:var(--ink); }
    .wl-row-main small { display:block; margin-top:1px; font-size:9.5px; color:var(--muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .wl-amt { flex-shrink:0; font-size:12px; font-weight:800; color:#16a34a; }
    .dark .wl-amt { color:#4ade80; }
    .wl-row.is-pending .wl-amt { color:var(--muted); }
    .wl-pend { display:inline-flex; align-items:center; gap:5px; padding:2px 8px; border-radius:999px; background:rgba(245,165,36,.16); color:#b45309; font-size:9.5px; font-weight:800; }
    .dark .wl-pend { color:#fbbf24; }
    .wl-pend i { width:6px; height:6px; border-radius:999px; background:currentColor; animation:wl-pulse 1.4s infinite; }
    .wl-check { flex-shrink:0; padding:6px 11px; border:1px solid var(--line); border-radius:999px; font-size:9.5px; font-weight:700; color:var(--ink); text-decoration:none; }
    .wl-check:hover { border-color:var(--blue); color:var(--blue); }
    @media (max-width:420px) {
        .wl-row { flex-wrap:wrap; }
        .wl-row .wl-check { order:3; margin-left:49px; }
    }
    .wl-empty { padding:34px 12px; text-align:center; }
    .wl-empty b { display:block; font-size:12px; color:var(--ink); }
    .wl-empty p { margin:4px 0 0; font-size:10.5px; color:var(--muted); }

    /* Paused */
    .wl-paused { padding:30px 10px; text-align:center; }
    .wl-paused span { display:grid; place-items:center; width:56px; height:56px; margin:0 auto; border-radius:18px; background:rgba(245,165,36,.16); color:#b45309; }
    .wl-paused h3 { margin:16px 0 0; font-size:15px; font-weight:800; }
    .wl-paused p { max-width:300px; margin:8px auto 0; font-size:11.5px; line-height:1.55; color:var(--muted); }
    .wl-ghost { display:inline-flex; align-items:center; justify-content:center; height:44px; margin-top:18px; padding:0 22px; border:1px solid var(--line); border-radius:999px; color:var(--ink); font-size:11.5px; font-weight:700; text-decoration:none; }

    /* Phone modal (moved into <body> by the script) */
    .wl-modal { position:fixed; inset:0; z-index:200; display:flex; align-items:center; justify-content:center; padding:16px; color:var(--ink);
                --ink:#0f172a; --muted:#64748b; --line:#e6e8ef; --card:#fff; --soft:#f4f6fb; --blue:#3b78f0; --blue-2:#2f62d8; --coral:#ec5c3d; }
    .wl-scrim { position:absolute; inset:0; background:rgba(10,14,30,.55); backdrop-filter:blur(4px); animation:wl-fade .2s ease-out; }
    .wl-sheet { position:relative; width:100%; max-width:380px; padding:22px; border-radius:26px; background:var(--card); box-shadow:0 30px 70px -20px rgba(0,0,0,.45);
                animation:wl-pop .32s cubic-bezier(.2,.9,.3,1.2); }
    .wl-sheet h3 { margin:0; font-size:14px; font-weight:800; color:var(--ink); }
    .wl-sheet p { margin:4px 0 0; font-size:11px; color:var(--muted); }
    .wl-x { position:absolute; top:16px; right:16px; display:grid; place-items:center; width:34px; height:34px; border:1px solid var(--line); border-radius:999px; background:var(--card); color:var(--muted); cursor:pointer; }
    .wl-phone { width:100%; height:54px; margin-top:18px; border:1.5px solid var(--line); border-radius:16px; background:var(--card); color:var(--ink);
                text-align:center; font-size:16px; font-weight:800; letter-spacing:.14em; font-variant-numeric:tabular-nums; outline:0; box-shadow:none !important; }
    .wl-phone:focus { border-color:var(--blue); box-shadow:0 0 0 4px rgba(59,120,240,.1) !important; }

    @keyframes wl-rise  { from { opacity:0; transform:translateY(10px); } to { opacity:1; transform:none; } }
    @keyframes wl-fade  { from { opacity:0; } }
    @keyframes wl-pop   { from { opacity:0; transform:translateY(10px) scale(.94); } }
    @keyframes wl-spin  { to { transform:rotate(360deg); } }
    @keyframes wl-pulse { 0%,100% { opacity:1; } 50% { opacity:.35; } }
    @keyframes wl-float { 0%,100% { transform:translate(0,0); } 50% { transform:translate(-14px,10px); } }
    @media (prefers-reduced-motion: reduce) { .wl *, .wl-modal * { animation:none !important; } .wl-cta.is-busy::before, .wl-gen.is-busy::before { animation:wl-spin 1.4s linear infinite !important; } }
</style>

<div class="wl">

    {{-- ═══════════ Balance strip ═══════════ --}}
    <section class="wl-hero">
        <div>
            <small>{{ __('Current balance') }}</small>
            <b class="wl-num" data-wallet-balance>{{ $symbol }}{{ number_format($current, 2) }}</b>
        </div>
        @if ($pendingN)
            <span class="wl-hero-badge"><i></i>{{ trans_choice(':n confirming|:n confirming', $pendingN, ['n' => $pendingN]) }}</span>
        @endif
    </section>

    <div class="wl-grid">
        <div class="wl-col">
            {{-- ═══════════ Pay online ═══════════ --}}
            <section class="wl-card wl-o1">
                <div class="wl-head">
                    <span class="wl-head-ico" style="--c: var(--blue)">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="5" width="19" height="14" rx="3"/><path d="M2.5 10h19M7 15h3"/></svg>
                    </span>
                    <div><h3>{{ __('Add funds') }}</h3><p>{{ __('Pay online — card, transfer, USSD or QR') }}</p></div>
                </div>

                @if (session('error'))
                    <p class="wl-alert">{{ session('error') }}</p>
                @endif

                @unless ($deposits)
                    <div class="wl-paused">
                        <span><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2.5"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg></span>
                        <h3>{{ __('Deposits are paused') }}</h3>
                        <p>{{ __('Adding funds is temporarily unavailable. Please check back shortly — your balance is safe.') }}</p>
                        <a href="{{ route('dashboard') }}" class="wl-ghost">{{ __('Back to dashboard') }}</a>
                    </div>
                @else
                    <form method="POST" action="{{ route('wallet.deposit') }}" id="deposit-form" novalidate>
                        @csrf

                        @error('amount')
                            <p class="wl-alert">{{ $message }}</p>
                        @enderror

                        <span class="wl-label">{{ __('Payment method') }}</span>
                        <div class="wl-gateway">
                            <span class="ico"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 3 8v1h18V8l-9-5Z"/><path d="M5 10v7M9.5 10v7M14.5 10v7M19 10v7M3 20h18"/></svg></span>
                            <div><b>{{ $gateway }}</b><small>{{ __('Transfer, card, USSD or QR') }}</small></div>
                            <span class="wl-tick"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg></span>
                        </div>

                        <label class="wl-label" for="amount">{{ __('Amount') }}</label>
                        @if ($presets->isNotEmpty())
                            <div class="wl-presets">
                                @foreach ($presets as $preset)
                                    <button type="button" class="wl-preset wl-num" data-preset="{{ $preset }}">{{ $symbol }}{{ number_format($preset) }}</button>
                                @endforeach
                            </div>
                        @endif

                        <div class="wl-amount">
                            <span>{{ $symbol }}</span>
                            <input id="amount" name="amount" type="number" inputmode="numeric" autocomplete="off"
                                   min="{{ (int) $min }}" max="{{ (int) $max }}" step="1" required
                                   value="{{ old('amount') }}" placeholder="{{ __('Enter amount') }}">
                        </div>
                        <p class="wl-hint" id="amount-hint">
                            <span>{{ __('Min') }} {{ $symbol }}{{ number_format($min) }}</span>
                            <span>{{ __('Max') }} {{ $symbol }}{{ number_format($max) }}</span>
                        </p>

                        <button type="submit" class="wl-cta" id="deposit-btn">{{ __('Make payment') }}</button>

                        @if ($note)
                            <p class="wl-note">{{ $note }}</p>
                        @endif
                        <p class="wl-secure">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2.5"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                            {{ __('Secured by :gateway', ['gateway' => $gateway]) }}
                        </p>
                    </form>
                @endunless
            </section>

            {{-- ═══════════ History ═══════════ --}}
            <section class="wl-card wl-o3">
                <div class="wl-head" style="margin-bottom:10px">
                    <span class="wl-head-ico" style="--c: var(--green)">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/></svg>
                    </span>
                    <div><h3>{{ __('Deposit history') }}</h3><p>{{ __('Your recent top-ups') }}</p></div>
                </div>

                <div class="wl-list">
                    @forelse ($ledger as $t)
                        @php $pending = ($t['status'] ?? 'settled') === 'pending'; @endphp
                        <div class="wl-row {{ $pending ? 'is-pending' : '' }}" style="animation-delay: {{ min($loop->index * 40, 320) }}ms">
                            <span class="wl-dot" style="--c: {{ $pending ? 'var(--amber)' : 'var(--green)' }}">
                                @if ($pending)
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7.5V12l3 2"/></svg>
                                @else
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M6 11l6-6 6 6"/></svg>
                                @endif
                            </span>
                            <div class="wl-row-main">
                                <b>{{ __('Wallet top-up') }} @if ($pending)<span class="wl-pend" data-pending-ref="{{ $t['ref'] }}"><i></i>{{ __('Confirming') }}</span>@endif</b>
                                <small>{{ \Illuminate\Support\Carbon::parse($t['at'])->format('j M Y, H:i') }}</small>
                            </div>
                            @if ($pending)
                                <a href="{{ route('wallet.recheck', $t['ref']) }}" class="wl-check">{{ __('Check status') }}</a>
                            @endif
                            <span class="wl-amt wl-num">+{{ $t['money']['formatted'] }}</span>
                        </div>
                    @empty
                        <div class="wl-empty">
                            <b>{{ __('No deposits yet') }}</b>
                            <p>{{ __('Your top-ups will appear here.') }}</p>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>

        <div class="wl-col">
            {{-- ═══════════ Bank transfer ═══════════ --}}
            @if ($deposits)
                <section class="wl-card wl-o2">
                    <div class="wl-head">
                        <span class="wl-head-ico" style="--c: var(--violet)">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 3 8v1h18V8l-9-5Z"/><path d="M5 10v7M9.5 10v7M14.5 10v7M19 10v7M3 20h18"/></svg>
                        </span>
                        <div><h3>{{ __('Bank transfer') }}</h3><p>{{ __('Your own account — credited automatically') }}</p></div>
                    </div>

                    <div id="va-box" class="wl-bank" @unless ($va) hidden @endunless>
                        <div class="wl-bank-top">
                            <small>{{ __('Bank') }}</small>
                            <b id="va-bank">{{ $va['bank'] ?? '' }}</b>
                        </div>
                        <div class="wl-acct">
                            <span id="va-number">{{ $va['number'] ?? '' }}</span>
                            <button type="button" id="va-copy" class="wl-copy">{{ __('Copy') }}</button>
                        </div>
                        <div class="wl-acct-name" id="va-name">{{ $va['name'] ?? '' }}</div>
                        <p class="wl-bank-note">{{ __('Transfer any amount to this account. Your wallet is credited automatically once the transfer is received.') }}</p>
                    </div>

                    <button type="button" id="va-generate" class="wl-gen" @if ($va) hidden @endif>
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2.5"/><path d="M3 10h18M7 15h4"/></svg>
                        <span>{{ __('Get my bank account number') }}</span>
                    </button>
                    <p id="va-error" class="wl-err" hidden></p>
                </section>
            @endif

            {{-- ═══════════ How to deposit ═══════════ --}}
            <section class="wl-card wl-o4">
                <div class="wl-head">
                    <span class="wl-head-ico" style="--c: var(--pink)">
                        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13l11-6.5z"/></svg>
                    </span>
                    <div><h3>{{ __('How to deposit') }}</h3><p>{{ __('Takes less than a minute') }}</p></div>
                </div>
                @if ($tutorial)
                    <div class="wl-video">
                        <iframe src="{{ $tutorial }}" title="{{ __('How to make deposits') }}" loading="lazy"
                                referrerpolicy="strict-origin-when-cross-origin"
                                allow="accelerometer; clipboard-write; encrypted-media; picture-in-picture" allowfullscreen></iframe>
                    </div>
                @endif
                <ol class="wl-steps">
                    @foreach ([
                        [__('Enter the amount you want to add, or tap a preset.'), 'var(--blue)'],
                        [__('Press Make payment and choose card, transfer, USSD or QR.'), 'var(--pink)'],
                        [__('Complete the payment on the secure page.'), 'var(--green)'],
                        [__('Your balance updates by itself once it clears.'), 'var(--coral)'],
                    ] as $i => [$step, $c])
                        <li style="--c: {{ $c }}"><span>{{ $i + 1 }}</span><span>{{ $step }}</span></li>
                    @endforeach
                </ol>
            </section>
        </div>
    </div>
</div>

{{-- Phone modal — shown when the bank-account API needs a valid 11-digit number --}}
<div id="phone-modal" class="wl-modal" hidden>
    <div class="wl-scrim" data-phone-close></div>
    <div class="wl-sheet" role="dialog" aria-modal="true" aria-labelledby="phone-title">
        <button type="button" class="wl-x" data-phone-close aria-label="{{ __('Close') }}">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
        </button>
        <h3 id="phone-title">{{ __('Enter your phone number') }}</h3>
        <p style="padding-right:36px">{{ __('We need a valid 11-digit number to create your account.') }}</p>
        <input id="phone-input" class="wl-phone" type="tel" inputmode="numeric" maxlength="11" placeholder="08012345678" autocomplete="tel">
        <p id="phone-err" class="wl-err" hidden></p>
        <button type="button" id="phone-submit" class="wl-cta">{{ __('Create account') }}</button>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const $ = (id) => document.getElementById(id);
    const T = {
        generating: @json(__('Generating…')),
        creating:   @json(__('Creating…')),
        paying:     @json(__('Opening payment…')),
        copied:     @json(__('Copied ✓')),
        failGen:    @json(__('Could not generate an account.')),
        failCreate: @json(__('Could not create the account.')),
        network:    @json(__('Network error. Please try again.')),
        digits:     @json(__('Please enter exactly 11 digits.')),
        range:      @json(__('Enter between :min and :max', ['min' => $symbol . number_format($min), 'max' => $symbol . number_format($max)])),
    };
    const MIN = {{ (int) $min }}, MAX = {{ (int) $max }};
    const csrf = document.querySelector('meta[name=csrf-token]')?.content || '';

    // The modal lives in <body> so nothing in the page can sit on top of it.
    const modal = $('phone-modal');
    if (modal) document.body.appendChild(modal);

    /* ── Amount: presets, live validation, single submit ───────── */
    const input = $('amount'), form = $('deposit-form'), btn = $('deposit-btn'), hint = $('amount-hint');
    const presets = document.querySelectorAll('[data-preset]');
    function markPreset() { presets.forEach((b) => b.classList.toggle('is-on', b.dataset.preset === String(parseInt(input.value, 10)))); }
    function valid() { const v = parseInt(input.value, 10); return !isNaN(v) && v >= MIN && v <= MAX; }
    presets.forEach((b) => b.addEventListener('click', () => { input.value = b.dataset.preset; markPreset(); hint && hint.classList.remove('bad'); }));
    if (input) {
        input.addEventListener('input', () => { markPreset(); hint && hint.classList.remove('bad'); });
        markPreset();
    }
    if (form) {
        let sent = false;
        form.addEventListener('submit', (e) => {
            if (!valid()) {
                e.preventDefault();
                hint.classList.add('bad');
                hint.innerHTML = '<span>' + T.range + '</span>';
                input.focus();
                return;
            }
            if (sent) { e.preventDefault(); return; }   // no double payment pages
            sent = true;
            btn.disabled = true;
            btn.classList.add('is-busy');
            btn.textContent = T.paying;
        });
        // Coming back from the payment page with the back button: re-enable.
        window.addEventListener('pageshow', () => { sent = false; if (btn) { btn.disabled = false; btn.classList.remove('is-busy'); btn.textContent = @json(__('Make payment')); } });
    }

    /* ── Bank account: generate (phone fallback) + copy ─────────── */
    const genBtn = $('va-generate'), box = $('va-box'), errEl = $('va-error');
    const pInput = $('phone-input'), pErr = $('phone-err'), pBtn = $('phone-submit');
    const url = @json(route('wallet.virtual-account'));

    function showAccount(acc) {
        $('va-bank').textContent = acc.bank || '';
        $('va-number').textContent = acc.number || '';
        $('va-name').textContent = acc.name || '';
        box.hidden = false;
        if (genBtn) genBtn.hidden = true;
    }
    function openModal()  { modal.hidden = false; document.body.style.overflow = 'hidden'; setTimeout(() => pInput.focus(), 50); }
    function closeModal() { modal.hidden = true; document.body.style.overflow = ''; }

    async function generate(phone) {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: phone ? JSON.stringify({ phone }) : null,
        });
        let data = {};
        try { data = await res.json(); } catch (e) {}
        return { ok: res.ok, data };
    }

    if (genBtn) {
        const label = genBtn.querySelector('span');
        const orig = label.textContent;
        function reset() { genBtn.disabled = false; genBtn.classList.remove('is-busy'); label.textContent = orig; }
        genBtn.addEventListener('click', async () => {
            if (genBtn.disabled) return;
            errEl.hidden = true;
            genBtn.disabled = true; genBtn.classList.add('is-busy'); label.textContent = T.generating;
            try {
                const { data } = await generate(null);
                if (data.success && data.account) showAccount(data.account);
                else if (data.need_phone) { reset(); openModal(); }
                else { reset(); errEl.textContent = data.message || T.failGen; errEl.hidden = false; }
            } catch (e) {
                reset(); errEl.textContent = T.network; errEl.hidden = false;
            }
        });
    }

    if (pBtn) {
        const orig = pBtn.textContent;
        pInput.addEventListener('input', () => { pInput.value = pInput.value.replace(/\D+/g, '').slice(0, 11); pErr.hidden = true; });
        pBtn.addEventListener('click', async () => {
            if (pBtn.disabled) return;
            const phone = (pInput.value || '').replace(/\D+/g, '');
            pErr.hidden = true;
            if (phone.length !== 11) { pErr.textContent = T.digits; pErr.hidden = false; return; }
            pBtn.disabled = true; pBtn.classList.add('is-busy'); pBtn.textContent = T.creating;
            try {
                const { data } = await generate(phone);
                if (data.success && data.account) { closeModal(); showAccount(data.account); }
                else { pErr.textContent = data.message || T.failCreate; pErr.hidden = false; }
            } catch (e) {
                pErr.textContent = T.network; pErr.hidden = false;
            } finally {
                pBtn.disabled = false; pBtn.classList.remove('is-busy'); pBtn.textContent = orig;
            }
        });
        pInput.addEventListener('keydown', (e) => { if (e.key === 'Enter') pBtn.click(); });
    }
    document.querySelectorAll('[data-phone-close]').forEach((n) => n.addEventListener('click', closeModal));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && modal && !modal.hidden) closeModal(); });

    const copyBtn = $('va-copy');
    if (copyBtn) {
        const orig = copyBtn.textContent;
        copyBtn.addEventListener('click', async () => {
            const num = $('va-number').textContent.trim();
            try { await navigator.clipboard.writeText(num); } catch (e) {}
            copyBtn.textContent = T.copied; copyBtn.classList.add('is-done');
            setTimeout(() => { copyBtn.textContent = orig; copyBtn.classList.remove('is-done'); }, 1600);
        });
    }

    /* ── Pending top-ups confirm themselves ─────────────────────── */
    const pending = document.querySelectorAll('[data-pending-ref]');
    if (pending.length) {
        const statusBase = @json(url('wallet/status'));
        let tries = 0;
        const maxTries = 40;   // ~2 minutes at 3s
        function poll() {
            tries++;
            let still = false;
            pending.forEach((el) => {
                const ref = el.dataset.pendingRef;
                if (!ref || el.dataset.done === '1') return;
                still = true;
                fetch(statusBase + '/' + encodeURIComponent(ref), { headers: { 'Accept': 'application/json' } })
                    .then((r) => r.json())
                    .then((d) => { if (d && d.settled) { el.dataset.done = '1'; location.reload(); } })
                    .catch(() => {});
            });
            if (still && tries < maxTries) setTimeout(poll, 3000);
        }
        setTimeout(poll, 1500);
    }
})();
</script>
@endpush
@endsection