@extends('layouts.app')

@section('title', __('Stars & Premium'))

@section('content')
@php
    $stars   = $catalog['stars'];
    $premium = $catalog['premium'];
    $packs   = $stars ? array_values(array_filter([50, 100, 250, 500, 1000, 2500, 5000, 10000], fn ($q) => $q >= $stars['min'] && $q <= $stars['max'])) : [];
    $tab     = $stars ? 'stars' : 'premium';

    // Sizes are set inline so site-wide icon rules cannot shrink them.
    $lock  = fn (int $n) => 'width="' . $n . '" height="' . $n . '" style="display:block;flex-shrink:0;width:' . $n . 'px !important;height:' . $n . 'px !important;max-width:none !important"';
    $star  = fn (int $n) => '<svg viewBox="0 0 24 24" ' . $lock($n) . ' aria-hidden="true"><path d="M12 2.6l2.8 5.8 6.300.9-4.600 4.400 1.100 6.300L12 17l-5.600 3 1.100-6.300L2.900 9.300l6.300-.9z" fill="url(#tg-gold)" stroke="url(#tg-gold)" stroke-width="1.600" stroke-linejoin="round"/></svg>';
    $crown = fn (int $n) => '<svg viewBox="0 0 24 24" ' . $lock($n) . ' aria-hidden="true"><path d="M3.500 7.500l4.300 3.800L12 5l4.200 6.300 4.300-3.800-1.700 9.700H5.200z" fill="url(#tg-plum)" stroke="url(#tg-plum)" stroke-width="1.600" stroke-linejoin="round"/><path d="M6 20.200h12" stroke="#7443e0" stroke-width="2" stroke-linecap="round"/></svg>';
    $line  = fn (string $d, int $n = 16) => '<svg viewBox="0 0 24 24" ' . $lock($n) . ' fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
@endphp

<style>
    /* ── Telegram: self-contained, colours come from the layout ──────────── */
    .tg { display:grid; grid-template-columns:minmax(0,1fr); gap:12px; max-width:760px; color:var(--ink); }
    .tg, .tg *, .tgd, .tgd * { box-sizing:border-box; }
    .tg [hidden], .tgd [hidden] { display:none !important; }
    .tg p, .tg h2, .tgd p, .tgd h2 { margin:0; }
    .tg a { text-decoration:none; }
    .tg > * { min-width:0; animation:tg-rise .45s var(--ease) backwards; }
    .tg > *:nth-child(2) { animation-delay:.06s; }
    .tg > *:nth-child(3) { animation-delay:.12s; }
    @media (max-width:1023px) { .app-wa { display:none; } }   /* would cover the pay button; still in More */
    .tg-num { font-variant-numeric:tabular-nums; letter-spacing:-.02em; }

    .tg-top { display:flex; align-items:center; justify-content:space-between; gap:14px; margin-top:-8px; }
    @media (min-width:1024px) { .tg-top { margin-top:0; } }
    .tg-top p { font-size:12.5px; line-height:1.45; color:var(--muted); }
    .tg-top a { display:inline-flex; align-items:center; gap:5px; flex-shrink:0; padding:6px 0; font-size:12.5px; font-weight:600; color:var(--accent); }

    .tg-card { padding:12px; border:1px solid var(--line); border-radius:20px; background:var(--surface); }
    @media (min-width:640px) { .tg-card { padding:16px; } }

    /* Tabs */
    .tg-tabs { position:relative; display:grid; grid-template-columns:1fr 1fr; padding:4px; border-radius:14px; background:var(--bg); }
    .tg-tabs::before { content:""; position:absolute; top:4px; bottom:4px; left:4px; width:calc(50% - 4px); border-radius:11px; background:var(--blue); transition:transform .32s var(--ease); }
    .tg-tabs[data-on="premium"]::before { transform:translateX(100%); }
    .tg-tabs button { position:relative; display:flex; align-items:center; justify-content:center; gap:7px; height:38px; padding:0; border:0; border-radius:11px; background:transparent; color:var(--muted); font-size:13px; font-weight:700; cursor:pointer; transition:color .25s; }
    .tg-tabs button[aria-selected="true"] { color:#fff; }

    .tg .tg-label { display:flex; align-items:baseline; justify-content:space-between; gap:8px; margin:14px 0 7px; font-size:12.5px; font-weight:600; color:var(--ink); }
    .tg-label small { font-size:11px; font-weight:500; color:var(--muted); }

    /* Packages */
    .tg-grid { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:7px; }
    @media (min-width:640px) { .tg-grid { grid-template-columns:repeat(4, minmax(0,1fr)); } .tg-grid.is-plans { grid-template-columns:repeat(3, minmax(0,1fr)); } }
    .tg-grid.is-plans { grid-template-columns:minmax(0,1fr); }
    .tg-pack { position:relative; display:flex; align-items:center; gap:9px; min-width:0; min-height:54px; padding:8px 10px; border:1.5px solid var(--line); border-radius:15px; background:var(--surface); color:var(--ink); text-align:left; cursor:pointer;
        transition:border-color .2s, background .2s, transform .15s; -webkit-tap-highlight-color:transparent; }
    .tg-pack:hover { border-color:color-mix(in srgb, var(--accent) 45%, var(--line)); }
    .tg-pack:active { transform:scale(.97); }
    .tg-pack[aria-checked="true"] { border-color:var(--blue); background:var(--blue-t); }
    .tg-pack[aria-checked="true"] svg { animation:tg-pop .4s var(--ease); }
    .tg-pack > span { flex:1; min-width:0; }
    .tg-pack b { display:block; font-size:13px; font-weight:700; line-height:1.3; }
    .tg-pack em { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:12.5px; font-style:normal; font-weight:700; color:var(--mint); }
    .tg-pack small { font-size:11px; font-weight:500; color:var(--muted); }
    .tg-save { flex-shrink:0; padding:2px 8px; border-radius:999px; background:var(--mint-t); color:var(--mint); font-size:10.5px; font-weight:700; }
    @media (min-width:640px) { .is-plans .tg-save { position:absolute; top:8px; right:8px; } }

    /* Inputs: 16px on phones so iPhones do not zoom */
    .tg-in { position:relative; display:flex; align-items:center; height:46px; border:1.5px solid var(--line); border-radius:14px; background:var(--bg); color:var(--muted); transition:border-color .2s, box-shadow .2s, background .2s; }
    .tg-in:focus-within { border-color:var(--blue); background:var(--surface); box-shadow:0 0 0 4px var(--blue-t); }
    .tg-in.is-bad { border-color:var(--blue); animation:tg-shake .4s ease; }
    .tg-in > span { padding-left:13px; font-size:15px; font-weight:700; }
    .tg .tg-in input { flex:1; min-width:0; height:100%; margin:0; padding:0 13px 0 8px; border:0; outline:0; background:transparent; box-shadow:none; color:var(--ink); font-size:16px; font-weight:600; }
    .tg .tg-in input::placeholder { color:var(--muted); opacity:.75; font-size:13.5px; font-weight:400; }
    .tg-hint { margin-top:6px !important; font-size:11.5px; line-height:1.4; color:var(--muted); }
    .tg-bad { margin-top:6px !important; font-size:12px; font-weight:600; line-height:1.4; color:var(--accent); }
    .tg-bad a { color:inherit; text-decoration:underline; text-underline-offset:2px; }

    .tg-pay { display:flex; align-items:center; justify-content:space-between; gap:14px; margin-top:14px; padding-top:12px; border-top:1px solid var(--line); }
    .tg-pay small { display:block; font-size:11.5px; color:var(--muted); }
    .tg-pay b { display:block; font-size:19px; font-weight:800; line-height:1.25; }
    .tg-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; height:46px; padding:0 24px; border:0; border-radius:999px; background:var(--blue); color:#fff; font-size:13.5px; font-weight:700; cursor:pointer; transition:background .2s, transform .15s, opacity .2s; }
    .tg-btn:hover { background:var(--blue-2); }
    .tg-btn:active { transform:scale(.97); }
    .tg-btn:disabled { opacity:.45; cursor:not-allowed; transform:none; }

    /* Orders */
    .tg-h { margin:4px 0 7px !important; font-size:14px; font-weight:700; letter-spacing:-.02em; }
    .tg-list { padding:0; overflow:hidden; }
    .tg-row { display:flex; align-items:center; gap:10px; padding:9px 12px; }
    .tg-row + .tg-row { border-top:1px solid var(--line); }
    .tg-row-ico { display:grid; place-items:center; width:34px; height:34px; flex-shrink:0; border-radius:11px; background:var(--bg); }
    .tg-row-main { flex:1; min-width:0; }
    .tg-row-main b, .tg-row-main small { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .tg-row-main b { font-size:12.5px; font-weight:600; }
    .tg-row-main small { margin-top:1px; font-size:11px; color:var(--muted); }
    .tg-row-end { flex-shrink:0; text-align:right; font-size:12.5px; font-weight:700; }
    .tg-state { display:block; margin-top:1px; font-size:11px; font-weight:600; color:var(--muted); }
    .tg-state[data-s="delivered"] { color:var(--mint); }
    .tg-state[data-s="pending"], .tg-state[data-s="processing"], .tg-state[data-s="review"] { color:#a4650b; }
    .dark .tg-state[data-s="pending"], .dark .tg-state[data-s="processing"], .dark .tg-state[data-s="review"] { color:#fbbf24; }
    .tg-none { padding:22px 16px; text-align:center; font-size:12.5px; line-height:1.5; color:var(--muted); }
    .tg-none b { display:block; margin-bottom:2px; font-size:13.5px; color:var(--ink); }

    /* Confirm sheet */
    .tgd { position:fixed; inset:auto 0 0; width:100%; max-width:none; max-height:88vh; max-height:88dvh; margin:0; padding:20px 18px calc(18px + env(safe-area-inset-bottom, 0px)); border:0; border-radius:26px 26px 0 0; overflow-y:auto; background:var(--surface); color:var(--ink); }
    .tgd[open] { animation:tg-up .34s var(--ease); }
    .tgd::backdrop { background:rgba(8,12,28,.55); }
    @media (min-width:640px) { .tgd { inset:0; width:380px; height:max-content; margin:auto; padding:22px 20px 18px; border-radius:24px; } .tgd[open] { animation-name:tg-rise; } }
    .tgd-ico { display:grid; place-items:center; width:60px; height:60px; margin:0 auto 10px; border-radius:20px; background:var(--bg); }
    .tgd-ico.is-ok { background:var(--mint); color:#fff; border-radius:50%; animation:tg-pop .45s var(--ease); }
    .tgd-ico.is-no { background:var(--blue-t); color:var(--accent); border-radius:50%; }
    .tgd-spin { width:30px; height:30px; border-radius:50%; border:3.500px solid var(--blue-t); border-top-color:var(--blue); animation:tg-spin .75s linear infinite; }
    .tgd h2 { text-align:center; font-size:17px; font-weight:800; letter-spacing:-.025em; }
    .tgd-text { margin-top:5px !important; text-align:center; font-size:13px; line-height:1.5; color:var(--muted); }
    .tgd dl { margin:14px 0 0; padding:3px 13px; border-radius:15px; background:var(--bg); font-size:13px; }
    .tgd dl div { display:flex; justify-content:space-between; gap:14px; padding:9px 0; }
    .tgd dl div + div { border-top:1px solid var(--line); }
    .tgd dt { color:var(--muted); }
    .tgd dd { min-width:0; margin:0; font-weight:700; text-align:right; overflow-wrap:anywhere; }
    .tgd .tg-btn { width:100%; margin-top:14px; }
    .tgd-alt { display:block; width:100%; height:42px; margin-top:4px; border:0; border-radius:999px; background:transparent; color:var(--muted); font-size:13px; font-weight:700; cursor:pointer; }

    .tg button:focus-visible, .tg a:focus-visible, .tgd button:focus-visible { outline:3px solid var(--accent); outline-offset:2px; }

    @keyframes tg-rise  { from { opacity:0; transform:translateY(12px); } }
    @keyframes tg-up    { from { transform:translateY(100%); } }
    @keyframes tg-pop   { from { transform:scale(.6); } 60% { transform:scale(1.15); } }
    @keyframes tg-spin  { to { transform:rotate(360deg); } }
    @keyframes tg-shake { 25% { transform:translateX(-6px); } 50% { transform:translateX(5px); } 75% { transform:translateX(-3px); } }
    @media (prefers-reduced-motion: reduce) { .tg *, .tg > *, .tgd, .tgd * { animation:none !important; transition:none !important; } .tgd .tgd-spin { animation:tg-spin 1.6s linear infinite !important; } }
</style>

<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
    <linearGradient id="tg-gold" x1="0" y1="0" x2=".4" y2="1"><stop stop-color="#ffd166"/><stop offset="1" stop-color="#f0900f"/></linearGradient>
    <linearGradient id="tg-plum" x1="0" y1="0" x2=".4" y2="1"><stop stop-color="#b493ff"/><stop offset="1" stop-color="#7443e0"/></linearGradient>
</defs></svg>

<div class="tg">
    <div class="tg-top">
        <p>{{ __('Sent straight to any Telegram username. No login or password needed.') }}</p>
        <a href="#tg-history">{!! $line('<circle cx="12" cy="12" r="9"/><path d="M12 7.500V12l3 2"/>') !!}{{ __('History') }}</a>
    </div>

    @if (! $stars && ! $premium)
        <div class="tg-card tg-none">
            <b>{{ __('Not available right now') }}</b>
            {{ __('Stars and Premium will be back soon. Please check again in a few minutes.') }}
        </div>
    @else
        <form class="tg-card" id="tg-form" novalidate>
            <div class="tg-tabs" role="tablist" data-on="{{ $tab }}" id="tg-tabs">
                <button type="button" role="tab" id="tg-tab-stars" aria-controls="tg-stars" data-tab="stars" aria-selected="{{ $tab === 'stars' ? 'true' : 'false' }}">{!! $line('<path d="M12 3.200l2.700 5.600 6.100.8-4.500 4.300 1.100 6.100L12 17l-5.400 3 1.100-6.100-4.500-4.300 6.100-.8z"/>') !!}{{ __('Stars') }}</button>
                <button type="button" role="tab" id="tg-tab-premium" aria-controls="tg-premium" data-tab="premium" aria-selected="{{ $tab === 'premium' ? 'true' : 'false' }}">{!! $line('<path d="M3.500 7.500l4.300 3.800L12 5l4.200 6.300 4.300-3.800-1.700 9.700H5.200zM6 20.500h12"/>') !!}{{ __('Premium') }}</button>
            </div>

            <div id="tg-stars" role="tabpanel" aria-labelledby="tg-tab-stars" @if ($tab !== 'stars') hidden @endif>
                @if ($stars)
                    <p class="tg-label" id="tg-l1">{{ __('Choose a package') }}</p>
                    <div class="tg-grid" role="radiogroup" aria-labelledby="tg-l1">
                        @foreach ($packs as $q)
                            <button type="button" class="tg-pack" role="radio" aria-checked="false" data-qty="{{ $q }}">
                                {!! $star(24) !!}
                                <span><b class="tg-num">{{ number_format($q) }}</b><em class="tg-num" data-price></em></span>
                            </button>
                        @endforeach
                    </div>
                    <label class="tg-label" for="tg-qty">{{ __('Or type an amount') }} <small>{{ __(':min to :max', ['min' => number_format($stars['min']), 'max' => number_format($stars['max'])]) }}</small></label>
                    <div class="tg-in"><input id="tg-qty" type="text" inputmode="numeric" autocomplete="off" maxlength="9" placeholder="{{ __('Number of Stars') }}"></div>
                @else
                    <p class="tg-none">{{ __('Stars are not available right now.') }}</p>
                @endif
            </div>

            <div id="tg-premium" role="tabpanel" aria-labelledby="tg-tab-premium" @if ($tab !== 'premium') hidden @endif>
                @if ($premium)
                    <p class="tg-label" id="tg-l2">{{ __('Choose a plan') }}</p>
                    <div class="tg-grid is-plans" role="radiogroup" aria-labelledby="tg-l2" id="tg-plans"></div>
                @else
                    <p class="tg-none">{{ __('Premium is not available right now.') }}</p>
                @endif
            </div>

            <label class="tg-label" for="tg-to">{{ __('Telegram username') }}</label>
            <div class="tg-in" id="tg-to-box"><span aria-hidden="true">@</span><input id="tg-to" type="text" autocomplete="off" autocapitalize="none" autocorrect="off" spellcheck="false" maxlength="80" placeholder="{{ __('username') }}" aria-describedby="tg-hint"></div>
            <p class="tg-hint" id="tg-hint"></p>
            <p class="tg-bad" id="tg-bad" role="alert" hidden></p>

            <div class="tg-pay">
                <div><small>{{ __('Total') }}</small><b class="tg-num" id="tg-total">—</b></div>
                <button type="submit" class="tg-btn" id="tg-next" disabled>{{ __('Continue') }}</button>
            </div>
        </form>
    @endif

    <section id="tg-history" style="scroll-margin-top:12px">
        <h2 class="tg-h">{{ __('Your Telegram orders') }}</h2>
        <div class="tg-card tg-list">
            @forelse ($orders as $o)
                <div class="tg-row" @if ($o['open']) data-open="{{ $o['ref'] }}" @endif>
                    <span class="tg-row-ico">{!! $o['stars'] ? $star(19) : $crown(19) !!}</span>
                    <span class="tg-row-main"><b>{{ $o['name'] }}</b><small>{{ $o['recipient'] }} · {{ $o['at'] }}</small></span>
                    <span class="tg-row-end tg-num">{{ $o['total'] }}<span class="tg-state" data-s="{{ $o['status'] }}"></span></span>
                </div>
            @empty
                <p class="tg-none">{{ __('Nothing here yet. Your orders will show up here.') }}</p>
            @endforelse
        </div>
    </section>
</div>

<dialog class="tgd" id="tgd" aria-labelledby="tgd-title">
    <div class="tgd-ico" id="tgd-ico"></div>
    <h2 id="tgd-title"></h2>
    <p class="tgd-text" id="tgd-text" aria-live="polite"></p>
    <dl id="tgd-list">
        <div><dt>{{ __('Item') }}</dt><dd id="tgd-item"></dd></div>
        <div><dt>{{ __('Send to') }}</dt><dd id="tgd-to"></dd></div>
        <div><dt>{{ __('Total') }}</dt><dd class="tg-num" id="tgd-total"></dd></div>
    </dl>
    <button type="button" class="tg-btn" id="tgd-go"></button>
    <button type="button" class="tgd-alt" id="tgd-alt"></button>
</dialog>

<template id="tg-i-star">{!! $star(32) !!}</template>
<template id="tg-i-crown">{!! $crown(32) !!}</template>
<template id="tg-i-crown-s">{!! $crown(24) !!}</template>
<template id="tg-i-ok">{!! $line('<path d="m5 12.500 4.500 4.500L19 7.500"/>', 30) !!}</template>
<template id="tg-i-no">{!! $line('<path d="M12 7v6M12 16.800v.2"/>', 30) !!}</template>
@endsection

@push('scripts')
@php
    $tgData = [
        'catalog' => $catalog, 'balance' => $balance, 'symbol' => $symbol,
        'urls' => ['buy' => route('telegram.purchase'), 'status' => url('/telegram/orders'), 'wallet' => route('wallet.index')],
        't' => [
            'months' => __(':n months'), 'perMonth' => __(':p a month'), 'save' => __('Save :n%'),
            'hintStars' => __('A person or a channel. Example: @name'), 'hintPremium' => __('A person only, not a channel or bot. Example: @name'),
            'badUser' => __('Enter a valid Telegram username, like @name.'), 'short' => __('You need :gap more in your wallet.'), 'fund' => __('Add funds'),
            'confirm' => __('Check before you pay'), 'confirmText' => __('Make sure the username is right. Telegram gifts cannot be taken back once sent.'),
            'pay' => __('Pay :p'), 'edit' => __('Go back'), 'busy' => __('Sending your order'), 'busyText' => __('Please keep this page open.'),
            'sent' => __('Order received'), 'sentText' => __('It is on its way and usually takes a few minutes. You can close this; we will keep working on it.'),
            'done' => __('Delivered'), 'doneText' => __(':item sent to :to.'), 'no' => __('Order not completed'), 'back' => __('Your :p is back in your wallet.'),
            'partial' => __('Partly delivered'), 'partialText' => __('Not all Stars could be sent. :p is back in your wallet.'),
            'review' => __('We are checking this order'), 'reviewText' => __('Our team is looking into it. Contact support if you need help.'),
            'net' => __('No connection. Tap to try again; you will not be charged twice.'), 'retry' => __('Try again'), 'close' => __('Close'), 'again' => __('Done'),
            'expired' => __('Your session expired. Reload the page and try again.'), 'slow' => __('Too many tries. Please wait a minute.'), 'oops' => __('Something went wrong. Please try again.'),
            'st' => ['pending' => __('Processing'), 'processing' => __('Processing'), 'delivered' => __('Delivered'), 'partial' => __('Partly delivered'), 'refunded' => __('Refunded'), 'review' => __('Being checked')],
        ],
    ];
@endphp
<script>window.TG = {{ \Illuminate\Support\Js::from($tgData) }};</script>
@verbatim
<script>
(function () {
    var cfg = window.TG, t = cfg.t, cat = cfg.catalog, balance = cfg.balance;
    var $ = function (id) { return document.getElementById(id); };
    var form = $('tg-form'), dlg = $('tgd');
    document.body.appendChild(dlg);

    function cash(n) { return cfg.symbol + Number(n).toLocaleString('en-US'); }
    function fill(s, map) { return s.replace(/:(\w+)/g, function (m, k) { return k in map ? map[k] : m; }); }
    function icon(id) { return document.importNode($(id).content, true); }

    /* ── Order rows ── */
    document.querySelectorAll('.tg-state').forEach(function (n) { n.textContent = t.st[n.dataset.s] || n.dataset.s; });

    function call(url, body) {
        return fetch(url, {
            method: body ? 'POST' : 'GET', credentials: 'same-origin', body: body ? JSON.stringify(body) : undefined,
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest',
                       'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
        }).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (json) { return { http: res.status, ok: res.ok && json.success, json: json }; });
        });
    }
    function setBalance(b) {
        if (!b) return;
        balance = b.amount;
        document.querySelectorAll('[data-wallet-balance]').forEach(function (n) { n.textContent = b.formatted; });
    }

    // Keep open orders on the page moving, for up to 5 minutes.
    var rounds = 0;
    function refreshRows() {
        var rows = document.querySelectorAll('.tg-row[data-open]');
        if (!rows.length || rounds++ > 30) return;
        if (document.hidden) { setTimeout(refreshRows, 10000); return; }
        Promise.all(Array.prototype.slice.call(rows, 0, 3).map(function (row) {
            return call(cfg.urls.status + '/' + encodeURIComponent(row.dataset.open)).then(function (r) {
                if (!r.ok) return;
                var o = r.json.data.order, s = row.querySelector('.tg-state');
                s.dataset.s = o.status; s.textContent = t.st[o.status] || o.status;
                if (!o.open) { row.removeAttribute('data-open'); setBalance(r.json.data.balance); }
            }).catch(function () {});
        })).then(function () { setTimeout(refreshRows, 10000); });
    }
    setTimeout(refreshRows, 1500);

    if (!form) return;

    /* ── Choosing ── */
    var tab = $('tg-tabs').dataset.on, qty = null, plan = null;
    var packs = document.querySelectorAll('.tg-pack[data-qty]'), input = $('tg-qty'), to = $('tg-to'), bad = $('tg-bad');

    function starPrice(q) {   // same whole-number sum as the server
        if (!cat.stars || !q || q < cat.stars.min || q > cat.stars.max) return null;
        return Math.floor((q * cat.stars.micro + 999999) / 1000000) + (cat.stars.flat || 0);
    }
    function user() {
        var v = to.value.trim().replace(/^(https?:\/\/)?(www\.)?(t\.me|telegram\.me)\//i, '').replace(/^@+/, '').replace(/\/+$/, '');
        return /^[A-Za-z][A-Za-z0-9_]{3,31}$/.test(v) ? '@' + v : null;
    }
    function pick() {
        if (tab === 'stars') { var p = starPrice(qty); return p ? { service: cat.stars.service, quantity: qty, total: p, name: qty.toLocaleString('en-US') + ' Stars', stars: true } : null; }
        var x = cat.premium.filter(function (c) { return c.service === plan; })[0];
        return x ? { service: x.service, quantity: 1, total: x.total, name: 'Premium, ' + fill(t.months, { n: x.months }), stars: false } : null;
    }
    function error(msg, link) {
        bad.textContent = msg || '';
        if (link) { var a = document.createElement('a'); a.href = cfg.urls.wallet; a.textContent = t.fund; bad.append(' ', a); }
        bad.hidden = !msg;
    }
    function drawPlans() {
        var box = $('tg-plans');
        if (!box) return;
        var base = cat.premium[0];
        box.replaceChildren.apply(box, cat.premium.map(function (c) {
            var b = document.createElement('button'), s = document.createElement('span');
            b.type = 'button'; b.className = 'tg-pack'; b.dataset.plan = c.service;
            b.setAttribute('role', 'radio'); b.setAttribute('aria-checked', c.service === plan ? 'true' : 'false');
            var n = document.createElement('b'); n.textContent = fill(t.months, { n: c.months });
            var p = document.createElement('em'); p.className = 'tg-num'; p.textContent = cash(c.total);
            var m = document.createElement('small'); m.textContent = fill(t.perMonth, { p: cash(Math.round(c.total / c.months)) });
            s.append(n, p, m); b.append(icon('tg-i-crown-s'), s);
            var save = Math.floor((1 - (c.total / c.months) / (base.total / base.months)) * 100);
            if (save > 0) { var tag = document.createElement('i'); tag.className = 'tg-save'; tag.style.fontStyle = 'normal'; tag.textContent = fill(t.save, { n: save }); b.append(tag); }
            b.addEventListener('click', function () { plan = c.service; draw(); });
            return b;
        }));
    }
    function draw() {
        packs.forEach(function (b) {
            b.setAttribute('aria-checked', Number(b.dataset.qty) === qty ? 'true' : 'false');
            var p = starPrice(Number(b.dataset.qty));
            b.querySelector('[data-price]').textContent = p ? cash(p) : '—';
        });
        document.querySelectorAll('[data-plan]').forEach(function (b) { b.setAttribute('aria-checked', Number(b.dataset.plan) === plan ? 'true' : 'false'); });
        $('tg-hint').textContent = tab === 'stars' ? t.hintStars : t.hintPremium;
        var x = pick();
        $('tg-total').textContent = x ? cash(x.total) : '—';
        $('tg-next').disabled = !x;
        error(x && x.total > balance ? fill(t.short, { gap: cash(Math.ceil(x.total - balance)) }) : '', true);
    }
    packs.forEach(function (b) { b.addEventListener('click', function () { qty = Number(b.dataset.qty); input.value = ''; draw(); }); });
    if (input) input.addEventListener('input', function () { input.value = input.value.replace(/\D/g, ''); qty = input.value ? Number(input.value) : null; draw(); });
    to.addEventListener('input', function () { $('tg-to-box').classList.remove('is-bad'); });
    document.querySelectorAll('[data-tab]').forEach(function (b) {
        b.addEventListener('click', function () {
            tab = b.dataset.tab; $('tg-tabs').dataset.on = tab;
            document.querySelectorAll('[data-tab]').forEach(function (o) { o.setAttribute('aria-selected', o === b ? 'true' : 'false'); });
            $('tg-stars').hidden = tab !== 'stars'; $('tg-premium').hidden = tab !== 'premium';
            draw();
        });
    });
    drawPlans(); draw();

    /* ── Paying ── */
    var order = null, busy = false, finished = false;
    function id() {
        var a = new Uint8Array(16); crypto.getRandomValues(a);
        return Array.prototype.map.call(a, function (x) { return ('0' + x.toString(16)).slice(-2); }).join('');
    }
    function badUser(msg) {
        error(msg); $('tg-to-box').classList.remove('is-bad'); void $('tg-to-box').offsetWidth; $('tg-to-box').classList.add('is-bad'); to.focus();
    }
    function show(o) {
        var i = $('tgd-ico');
        i.className = 'tgd-ico' + (o.cls ? ' ' + o.cls : '');
        if (o.spin) { var s = document.createElement('div'); s.className = 'tgd-spin'; i.replaceChildren(s); } else i.replaceChildren(icon(o.icon));
        $('tgd-title').textContent = o.title; $('tgd-text').textContent = o.text || '';
        $('tgd-list').hidden = !o.list;
        $('tgd-go').hidden = !o.go; $('tgd-go').textContent = o.go || ''; $('tgd-go').onclick = o.onGo || null;
        $('tgd-alt').hidden = !o.alt; $('tgd-alt').textContent = o.alt || ''; $('tgd-alt').onclick = function () { dlg.close(); };
    }
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var x = pick(), name = user();
        if (!x || busy) return;
        if (!name) return badUser(t.badUser);
        if (x.total > balance) return draw();
        error('');
        x.to = name; x.id = id(); order = x; finished = false;   // one id per order: a repeat never charges twice
        $('tgd-item').textContent = x.name; $('tgd-to').textContent = name; $('tgd-total').textContent = cash(x.total);
        show({ icon: x.stars ? 'tg-i-star' : 'tg-i-crown', title: t.confirm, text: t.confirmText, list: true, go: fill(t.pay, { p: cash(x.total) }), onGo: pay, alt: t.edit });
        dlg.showModal();
    });
    function pay() {
        if (busy) return;
        busy = true;
        show({ spin: true, title: t.busy, text: t.busyText });
        call(cfg.urls.buy, { service: order.service, quantity: order.quantity, recipient: order.to, expected: order.total, request_id: order.id }).then(function (r) {
            busy = false;
            if (r.ok) { result(r.json.data); return; }
            if (r.http >= 500) throw new Error('server');   // unknown outcome: offer a safe retry
            dlg.close();
            var j = r.json, msg = r.http === 419 || r.http === 401 ? t.expired : r.http === 429 && !j.code ? t.slow : j.message || t.oops;
            if (j.code === 'PRICE_CHANGED' && j.data && j.data.catalog) { cat = j.data.catalog; drawPlans(); draw(); }
            if (j.code === 'BAD_USERNAME') badUser(msg); else error(msg, j.code === 'INSUFFICIENT_FUNDS');
        }).catch(function () {
            busy = false;
            show({ icon: 'tg-i-no', cls: 'is-no', title: t.oops, text: t.net, list: true, go: t.retry, onGo: pay });
        });
    }
    function result(d) {
        var o = d.order; finished = true; setBalance(d.balance);
        if (o.status === 'delivered') show({ icon: 'tg-i-ok', cls: 'is-ok', title: t.done, text: fill(t.doneText, { item: order.name, to: o.recipient }), go: t.again, onGo: function () { dlg.close(); } });
        else if (o.status === 'refunded') show({ icon: 'tg-i-no', cls: 'is-no', title: t.no, text: (d.message ? d.message + ' ' : '') + fill(t.back, { p: o.refunded }), go: t.close, onGo: function () { dlg.close(); } });
        else if (o.status === 'partial') show({ icon: 'tg-i-no', cls: 'is-no', title: t.partial, text: fill(t.partialText, { p: o.refunded }), go: t.close, onGo: function () { dlg.close(); } });
        else if (o.status === 'review') show({ icon: 'tg-i-no', cls: 'is-no', title: t.review, text: t.reviewText, go: t.close, onGo: function () { dlg.close(); } });
        else { show({ icon: order.stars ? 'tg-i-star' : 'tg-i-crown', title: t.sent, text: t.sentText, list: true, go: t.close, onGo: function () { dlg.close(); } }); watch(o.ref, 0); }
    }
    function watch(ref, n) {
        if (n > 40 || !dlg.open) return;
        setTimeout(function () {
            if (!dlg.open) return;
            call(cfg.urls.status + '/' + encodeURIComponent(ref)).then(function (r) {
                if (r.ok && !r.json.data.order.open) result(r.json.data); else watch(ref, n + 1);
            }).catch(function () { watch(ref, n + 1); });
        }, 5000);
    }
    dlg.addEventListener('cancel', function (e) { if (busy) e.preventDefault(); });
    dlg.addEventListener('click', function (e) { if (e.target === dlg && !busy && !finished) dlg.close(); });
    dlg.addEventListener('close', function () { if (finished) window.location.reload(); });   // show the order in the list
})();
</script>
@endverbatim
@endpush