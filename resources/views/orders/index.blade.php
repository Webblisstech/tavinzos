@extends('layouts.app')

@section('title', __('Orders'))

@section('content')
@php
    $logos = is_file($file = resource_path('brand-logos.php')) ? require $file : [];

    // Sizes are set inline so site-wide icon rules cannot shrink them.
    $line = fn (string $d, int $n = 16) => '<svg viewBox="0 0 24 24" width="' . $n . '" height="' . $n . '" style="display:block;flex-shrink:0;width:' . $n . 'px !important;height:' . $n . 'px !important;max-width:none !important" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
    $down = $line('<path d="m6 9 6 6 6-6"/>', 16);
    $copy = $line('<rect x="9" y="9" width="11" height="11" rx="2.500"/><path d="M5 15h-.500A1.500 1.500 0 0 1 3 13.500v-9A1.500 1.500 0 0 1 4.500 3h9A1.500 1.500 0 0 1 15 4.500V5"/>', 15);

    $kinds = ['all' => __('All'), 'numbers' => __('Numbers'), 'accounts' => __('Accounts'), 'telegram' => __('Telegram'), 'followers' => __('Followers'), 'playground' => __('Playground'), 'proxies' => __('Proxies')];
    $pages = ['numbers' => 'numbers.index', 'accounts' => 'logs.index', 'telegram' => 'telegram.index', 'followers' => 'followers.index', 'playground' => 'playground.index', 'proxies' => 'proxies.index'];
    $pages = array_map(fn ($r) => route($r), array_filter($pages, fn ($r) => \Illuminate\Support\Facades\Route::has($r)));

    $icons = [
        'bag'        => '<path d="M6.500 8h11l1.200 10.400A2.300 2.300 0 0 1 16.400 21H7.600a2.300 2.300 0 0 1-2.300-2.600z"/><path d="M9 10.500V7a3 3 0 0 1 6 0v3.500"/>',
        'image'      => '<rect x="3" y="4.500" width="18" height="15" rx="3.500"/><circle cx="8.500" cy="9.800" r="1.500"/><path d="m4 17 4.800-4.300 3.200 2.800 3.500-3.500 4.700 4.500"/>',
        'video'      => '<rect x="3" y="6" width="12.500" height="12" rx="3"/><path d="m15.500 10.500 5.500-3v9l-5.500-3z"/>',
        'background' => '<circle cx="6" cy="6.500" r="2.800"/><circle cx="6" cy="17.500" r="2.800"/><path d="M20 5 8.300 15.900M20 19 8.300 8.100"/>',
        'server'     => '<rect x="3.500" y="4" width="17" height="7" rx="2.500"/><rect x="3.500" y="13" width="17" height="7" rx="2.500"/><path d="M7.500 7.500h.1M7.500 16.500h.1"/>',
        'voice'      => '<path d="M4 10v4M8 7v10M12 4v16M16 8v8M20 10.500v3"/>',
    ];
@endphp

<style>
    /* ── Orders: phone first, colours come from the layout ── */
    .or { display:grid; grid-template-columns:minmax(0,1fr); gap:12px; color:var(--ink); }
    .or, .or *, .ors, .ors * { box-sizing:border-box; }
    .or [hidden], .ors [hidden], .or-toast[hidden] { display:none !important; }
    .or p, .or h2, .ors p, .ors h2 { margin:0; }
    .or a, .ors a { text-decoration:none; }
    .or button, .ors button { font-family:inherit; cursor:pointer; -webkit-tap-highlight-color:transparent; touch-action:manipulation; }
    .or-num { font-variant-numeric:tabular-nums; letter-spacing:-.02em; }
    @media (min-width:640px) { .or { max-width:640px; margin:0 auto; } }

    /* Kinds */
    .or-tabs { display:flex; gap:7px; margin:0 -10px; padding:2px 10px; overflow-x:auto; scrollbar-width:none; }
    .or-tabs::-webkit-scrollbar { display:none; }
    .or-tab { display:inline-flex; align-items:center; gap:7px; flex-shrink:0; height:38px; padding:0 14px; border:1px solid var(--line); border-radius:19px; background:var(--surface); color:var(--muted); font-size:12.5px; font-weight:600; transition:background .2s, color .2s, border-color .2s; }
    .or-tab small { font-size:11px; font-weight:700; opacity:.75; }
    .or-tab[aria-selected="true"] { border-color:transparent; background:var(--peach); color:var(--accent); font-weight:700; }

    /* Search and the two selection boxes */
    .or-find { display:flex; align-items:center; gap:9px; height:46px; padding:0 6px 0 15px; border:1.5px solid var(--line); border-radius:23px; background:var(--surface); color:var(--muted); transition:border-color .2s, box-shadow .2s; }
    .or-find:focus-within { border-color:var(--blue); box-shadow:0 0 0 4px var(--blue-t); }
    .or .or-find input { flex:1; min-width:0; height:100%; margin:0; padding:0; border:0; outline:0; background:transparent; box-shadow:none; color:var(--ink); font-size:16px; font-weight:500; -webkit-appearance:none; appearance:none; }
    .or .or-find input::placeholder { color:var(--muted); opacity:.85; font-size:13.5px; font-weight:400; }
    .or .or-find input::-webkit-search-cancel-button { display:none; }
    .tc .or-find { margin-top:14px; border-color:transparent; }
    .dark .tc .or-find { background:var(--page); }
    .or-clear { height:34px; padding:0 12px; border:0; border-radius:17px; background:var(--bg); color:var(--ink); font-size:12px; font-weight:700; }
    .or-two { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:9px; }
    .or-box { display:flex; align-items:center; gap:8px; width:100%; min-width:0; height:50px; padding:0 12px 0 14px; border:1.5px solid var(--line); border-radius:16px; background:var(--surface); color:var(--ink); text-align:left; transition:border-color .2s, transform .15s; }
    .or-box:active { transform:scale(.98); }
    .or-box.is-on { border-color:var(--blue); }
    .or-box > svg { color:var(--muted); }
    .or-box span { flex:1; min-width:0; }
    .or-box small { display:block; font-size:11px; line-height:1.3; color:var(--muted); }
    .or-box b { display:block; overflow:hidden; font-size:13px; font-weight:600; line-height:1.35; text-overflow:ellipsis; white-space:nowrap; }

    /* List */
    .or-day { display:flex; align-items:baseline; justify-content:space-between; margin:6px 2px 7px !important; font-size:12.5px; font-weight:700; }
    .or-day:first-child { margin-top:2px !important; }
    .or-group { border:1px solid var(--line); border-radius:22px; background:var(--surface); overflow:hidden; }
    .or-row { display:flex; align-items:center; gap:11px; width:100%; min-width:0; min-height:62px; padding:10px 13px 10px 12px; border:0; background:transparent; color:var(--ink); text-align:left; animation:or-in .32s var(--ease) backwards; animation-delay:calc(var(--i, 0) * 22ms); transition:background .2s; }
    .or-row + .or-row { border-top:1px solid var(--line); }
    .or-row:active { background:var(--bg); }
    @media (hover:hover) { .or-row:hover { background:var(--bg); } }
    .or-face { position:relative; display:grid; place-items:center; width:38px; height:38px; flex-shrink:0; border-radius:50%; background:var(--peach); color:var(--accent); font-size:13.5px; font-weight:800; }
    .or-face.has-logo { box-shadow:inset 0 0 0 1px rgba(255,255,255,.16); }
    .or-face > img { display:block; width:100%; height:100%; border-radius:50%; object-fit:cover; background:none !important; }
    .or-face > img.is-ico { width:19px; height:19px; border-radius:0; object-fit:contain; }
    .or-face > img.is-flag { position:absolute; right:-3px; bottom:-2px; width:17px; height:17px; border:2px solid var(--surface); }
    .or-in { flex:1; min-width:0; }
    .or-in b { display:block; overflow:hidden; font-size:13px; font-weight:600; line-height:1.4; text-overflow:ellipsis; white-space:nowrap; }
    .or-in small { display:block; overflow:hidden; margin-top:1px; font-size:11.5px; line-height:1.4; color:var(--muted); text-overflow:ellipsis; white-space:nowrap; }
    .or-end { display:grid; justify-items:end; gap:3px; flex-shrink:0; }
    .or-end b { font-size:13px; font-weight:700; }
    .or-pill { display:inline-flex; align-items:center; gap:5px; padding:1px 8px; border-radius:10px; background:var(--bg); color:var(--muted); font-size:10.5px; font-weight:700; line-height:1.65; white-space:nowrap; }
    .or-pill.done { background:var(--mint-t); color:var(--mint); }
    .or-pill.active { background:rgba(245,165,36,.16); color:#92560a; }
    .dark .or-pill.active { color:#fbbf24; }
    .or-pill.active::before { content:""; width:5px; height:5px; border-radius:50%; background:currentColor; animation:or-pulse 1.4s infinite; }
    .or-row .or-pill.closed { background:transparent; padding-right:0; }
    .or-more { width:100%; height:44px; border:1px solid var(--line); border-radius:22px; background:var(--surface); color:var(--accent); font-size:12.5px; font-weight:700; }

    .or-none { display:grid; justify-items:center; gap:5px; padding:38px 20px; border:1px solid var(--line); border-radius:22px; background:var(--surface); text-align:center; font-size:12.5px; line-height:1.5; color:var(--muted); }
    .or-none .or-face { width:52px; height:52px; margin-bottom:5px; }
    .or-none b { font-size:14px; font-weight:700; color:var(--ink); }

    .or-go { display:flex; align-items:center; justify-content:center; gap:8px; width:100%; height:48px; padding:0 20px; border:0; border-radius:24px; background:var(--blue); color:#fff !important; font-size:13.5px; font-weight:700; transition:background .25s, transform .15s; }
    .or-go:hover { background:var(--blue-2); }
    .or-go:active { transform:scale(.98); }
    .or-go.is-soft { background:var(--bg); color:var(--ink) !important; }
    .or-go:disabled { background:var(--bg); color:var(--muted) !important; cursor:default; transform:none; }
    .or-none .or-go { width:auto; height:42px; margin-top:9px; font-size:12.5px; }

    /* Slide-up card */
    .ors { position:fixed; inset:auto 0 0; width:100%; max-width:none; max-height:88vh; max-height:88dvh; margin:0; padding:9px 16px calc(18px + env(safe-area-inset-bottom, 0px)); border:0; border-radius:26px 26px 0 0; overflow-y:auto; overscroll-behavior:contain; background:var(--surface); color:var(--ink); }
    .ors::before { content:""; display:block; width:44px; height:5px; margin:0 auto 10px; border-radius:5px; background:var(--line); }
    .ors[open] { animation:or-up .36s var(--ease); }
    .ors::backdrop { background:rgba(8,8,12,.55); animation:or-fade .25s ease; }
    @media (min-width:640px) { .ors { inset:0; width:400px; height:max-content; margin:auto; padding-top:16px; border-radius:26px; } .ors::before { display:none; } .ors[open] { animation-name:or-rise; } }
    .ors-top { display:flex; align-items:center; gap:11px; margin-bottom:13px; }
    .ors-top h2 { flex:1; min-width:0; outline:0; font-size:15px; font-weight:800; letter-spacing:-.02em; line-height:1.35; overflow-wrap:anywhere; }
    .ors-x { display:grid; place-items:center; width:36px; height:36px; flex-shrink:0; border:0; border-radius:50%; background:var(--bg); color:var(--ink); }
    .ors-pick { display:flex; align-items:center; justify-content:space-between; width:100%; min-height:50px; margin-bottom:7px; padding:0 15px; border:1.5px solid var(--line); border-radius:16px; background:transparent; color:var(--ink); font-size:13px; font-weight:600; text-align:left; }
    .ors-pick small { font-size:11.5px; font-weight:600; color:var(--muted); }
    .ors-pick[aria-pressed="true"] { border-color:var(--blue); background:var(--blue-t); }
    .ors .ors-dates { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:9px; margin:9px 0 12px; }
    .ors .ors-dates label { display:block; min-width:0; margin:0; font-size:12px; font-weight:700; line-height:1.4; color:var(--ink); }
    .ors .ors-dates input { display:block; width:100%; min-width:0; height:46px; margin:5px 0 0; padding:0 11px; border:1.5px solid var(--line); border-radius:15px; outline:0; background:var(--surface); box-shadow:none; color:var(--ink); font-family:inherit; font-size:16px; -webkit-appearance:none; appearance:none; }
    .ors .ors-dates input:focus { border-color:var(--blue); }

    .ors-code { display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:9px; padding:9px 9px 9px 15px; border-radius:16px; background:var(--mint-t); color:var(--mint); animation:or-pop .4s var(--ease); }
    .ors-code small { display:block; font-size:11.5px; font-weight:600; }
    .ors-code b { display:block; font-size:23px; font-weight:800; letter-spacing:.1em; line-height:1.25; overflow-wrap:anywhere; }
    .ors-far { margin-bottom:9px; padding:13px 15px; border-radius:16px; background:var(--peach); color:var(--brown); }
    .ors-far p { display:flex; align-items:baseline; justify-content:space-between; gap:10px; font-size:14px; font-weight:800; }
    .ors-far p b { font-size:20px; font-weight:800; letter-spacing:-.02em; }
    .ors-bar { height:9px; margin:8px 0 9px; border-radius:9px; background:rgba(120,60,30,.16); overflow:hidden; }
    .dark .ors-bar { background:rgba(255,255,255,.12); }
    .ors-bar i { display:block; height:100%; border-radius:inherit; background:var(--mint); transition:width .7s var(--ease); }
    .ors-way { display:flex; margin-bottom:9px; border:1px solid var(--line); border-radius:15px; }
    .ors-way div { position:relative; flex:1; min-width:0; padding:9px 11px; }
    .ors-way div + div { border-left:1px solid var(--line); }
    .ors-way div + div::before { content:""; position:absolute; left:-4px; top:50%; width:7px; height:7px; margin-top:-4px; border:solid var(--accent); border-width:2px 2px 0 0; background:var(--surface); transform:rotate(45deg); }
    .ors-way small { display:block; font-size:11.5px; line-height:1.35; color:var(--muted); }
    .ors-way b { display:block; overflow:hidden; font-size:14.5px; font-weight:800; line-height:1.4; text-overflow:ellipsis; white-space:nowrap; }
    .ors-far small { display:block; font-size:12.5px; font-weight:600; line-height:1.4; }
    .ors-wait { margin-bottom:9px !important; padding:11px 14px; border-radius:15px; background:rgba(245,165,36,.14); color:#92560a; font-size:12.5px; font-weight:600; line-height:1.45; }
    .dark .ors-wait { color:#fbbf24; }
    .ors dl { margin:0 0 13px; padding:2px 6px 2px 14px; border-radius:16px; background:var(--bg); font-size:12.5px; }
    .ors dl div { display:flex; align-items:center; justify-content:space-between; gap:14px; min-height:42px; padding:4px 0; }
    .ors dl div + div { border-top:1px solid var(--line); }
    .ors dt { flex-shrink:0; color:var(--muted); }
    .ors dd { display:flex; align-items:center; gap:7px; min-width:0; margin:0; padding-right:8px; font-weight:700; text-align:right; }
    .ors dd > span:first-child { min-width:0; overflow-wrap:anywhere; }
    .ors dd.has-copy { padding-right:0; }
    .or-copy { display:grid; place-items:center; width:34px; height:34px; flex-shrink:0; border:0; border-radius:50%; background:var(--surface); color:var(--accent); }
    .or-copy:active { transform:scale(.9); }
    .ors-acts { display:grid; gap:8px; }
    .ors-rule { display:grid; gap:3px; margin-bottom:9px; padding:11px 14px; border-radius:15px; background:var(--peach); color:var(--brown); font-size:12px; line-height:1.5; }
    .ors-rule b { font-size:12.5px; font-weight:800; }
    .ors-bad { margin-bottom:9px !important; padding:10px 14px; border-radius:15px; background:var(--blue-t); color:var(--accent); font-size:12.5px; font-weight:600; line-height:1.45; }

    .or-toast { position:fixed; left:50%; bottom:calc(var(--tabbar) + env(safe-area-inset-bottom, 0px) + 14px); z-index:210; width:max-content; max-width:calc(100% - 32px); margin:0; padding:12px 18px; border:0; border-radius:22px; background:#18181b; color:#fff; font-size:12.5px; font-weight:600; text-align:center; transform:translateX(-50%); box-shadow:0 0 0 1px rgba(255,255,255,.1), 0 18px 40px -12px rgba(0,0,0,.5); animation:or-toast .3s var(--ease); }

    .or button:focus-visible, .or a:focus-visible, .ors button:focus-visible, .ors a:focus-visible { outline:3px solid var(--accent); outline-offset:-3px; }

    @keyframes or-in    { from { opacity:0; transform:translateY(6px); } }
    @keyframes or-rise  { from { opacity:0; transform:translateY(12px); } }
    @keyframes or-up    { from { transform:translateY(100%); } }
    @keyframes or-fade  { from { opacity:0; } }
    @keyframes or-pop   { from { opacity:0; transform:scale(.94); } }
    @keyframes or-toast { from { opacity:0; transform:translate(-50%, 12px); } }
    @keyframes or-pulse { 50% { opacity:.3; } }
    @media (prefers-reduced-motion: reduce) { .or *, .ors, .ors *, .or-toast { animation:none !important; transition:none !important; } }

    /* Top card: same brown card and bars as the wallet */
    .tc { position:relative; isolation:isolate; grid-column:1 / -1; min-width:0; overflow:hidden; padding:17px 16px 16px; border-radius:22px; background:var(--night); color:#fff; }
    .tc .tc-t { max-width:17em; margin:0; padding-right:52px; color:#fff; font-size:17px; font-weight:800; line-height:1.3; letter-spacing:-.03em; text-wrap:balance; }
    .tc .tc-s { max-width:26em; margin:6px 0 0; padding-right:84px; color:rgba(255,255,255,.76); font-size:12.5px; line-height:1.5; }
    .tc .app-bars { right:-14px; bottom:-6px; width:118px !important; height:98px !important; max-width:none !important; }
    .tc .tc-f { display:flex; align-items:center; gap:9px; width:100%; height:46px; margin:14px 0 0; padding:0 16px; border:0; border-radius:23px; background:var(--surface); color:var(--muted); box-shadow:none; font-size:13px; font-weight:500; white-space:nowrap; text-align:left; cursor:pointer; }
    .tc .tc-f svg { color:var(--accent); }
    .dark .tc .tc-f { background:var(--page); box-shadow:0 0 0 1px var(--line); }
    @media (min-width:640px) { .tc { padding:23px 24px; border-radius:26px; } .tc .tc-t { font-size:20px; } .tc .tc-f { max-width:440px; } .tc .app-bars { right:18px; bottom:-26px; width:180px !important; height:150px !important; } }
</style>

<div class="or">

    <section class="tc">
        <svg class="app-bars" viewBox="0 0 120 100" aria-hidden="true"><rect x="0" y="58" width="24" height="60" rx="12"/><rect x="32" y="36" width="24" height="80" rx="12"/><rect x="64" y="10" width="24" height="110" rx="12"/><circle class="app-bars-dot" cx="108" cy="8" r="17"/></svg>
        <p class="tc-t">{{ __('Everything you bought, in one place.') }}</p>
    <div class="or-find tc-in">
        {!! $line('<circle cx="11" cy="11" r="6.500"/><path d="m16 16 4.500 4.500"/>', 18) !!}
        <input id="or-q" type="search" autocomplete="off" autocapitalize="none" autocorrect="off" spellcheck="false" enterkeyhint="search" placeholder="{{ __('Search name, number or reference') }}" aria-label="{{ __('Search orders') }}">
        <button type="button" class="or-clear" id="or-q-clear" hidden>{{ __('Clear') }}</button>
    </div>
    </section>
    <div class="or-tabs" role="tablist" aria-label="{{ __('Kind of order') }}">
        @foreach ($kinds as $key => $label)
            @if (in_array($key, ['all', 'numbers', 'accounts', $tab], true) || ($counts[$key] ?? 0) > 0)
                <button type="button" role="tab" class="or-tab" data-kind="{{ $key }}" aria-selected="false">{{ $label }}<small class="or-num">{{ $counts[$key] ?? 0 }}</small></button>
            @endif
        @endforeach
    </div>

    <div class="or-two">
        <button type="button" class="or-box" id="or-status" aria-haspopup="dialog"><span><small>{{ __('Status') }}</small><b></b></span>{!! $down !!}</button>
        <button type="button" class="or-box" id="or-date" aria-haspopup="dialog"><span><small>{{ __('Date') }}</small><b></b></span>{!! $down !!}</button>
    </div>

    <div id="or-list"></div>
</div>

<dialog class="ors" id="or-sheet" aria-labelledby="or-title">
    <div class="ors-top"><span id="or-face" hidden></span><h2 id="or-title" tabindex="-1" autofocus></h2><button type="button" class="ors-x" id="or-x" aria-label="{{ __('Close') }}">{!! $line('<path d="M6 6l12 12M18 6 6 18"/>', 16) !!}</button></div>
    <div id="or-body"></div>
</dialog>

<div id="or-toast" class="or-toast" role="status" aria-live="polite" hidden></div>
<template id="or-copy-ico">{!! $copy !!}</template>
@foreach ($icons as $key => $path)<template data-icon="{{ $key }}">{!! $line($path, 18) !!}</template>@endforeach
@endsection

@push('scripts')
@php
    $orData = ['tab' => $tab, 'orders' => $orders, 'today' => $today, 'logos' => $logos, 'pages' => $pages, 'order' => url('/numbers/order'), 'grow' => url('/followers/orders')];
@endphp
<script>window.ORDERS = {{ \Illuminate\Support\Js::from($orData) }};</script>
@verbatim
<script>
(function () {
    const cfg = window.ORDERS, $ = (id) => document.getElementById(id);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const list = $('or-list'), sheet = $('or-sheet'), body = $('or-body'), q = $('or-q'), STEP = 40;
    document.body.append(sheet, $('or-toast'));   // above the bottom nav on iPhones

    const orders = cfg.orders || [];
    const STATUS = { all: 'Any status', active: 'In progress', done: 'Completed', closed: 'Cancelled or refunded' };
    const DATES  = { all: 'Any time', today: 'Today', '7': 'Last 7 days', '30': 'Last 30 days' };
    const EMPTY  = { all: ['No orders yet', 'What you buy will show up here.', 'numbers', 'Buy a number'], numbers: ['No numbers yet', 'Buy a number and it will show up here.', 'numbers', 'Buy a number'], accounts: ['No accounts yet', 'What you buy will show up here.', 'accounts', 'Open store'], telegram: ['Nothing here yet', 'Your Telegram orders will show up here.', 'telegram', 'Open Telegram'], followers: ['Nothing here yet', 'Your followers orders will show up here.', 'followers', 'Grow an account'], playground: ['Nothing here yet', 'What you make will show up here.', 'playground', 'Open Playground'], proxies: ['No proxies yet', 'The proxies you buy will show up here.', 'proxies', 'Buy a proxy'] };
    const AGAIN  = { numbers: 'Buy another number', telegram: 'Open Telegram', followers: 'Open followers', playground: 'Open Playground', proxies: 'Open my proxies' };
    let kind = cfg.tab, status = 'all', range = 'all', from = '', to = '', limit = STEP;

    function el(tag, cls, text) { const n = document.createElement(tag); if (cls) n.className = cls; if (text != null) n.textContent = text; return n; }
    function button(cls, text, act) { const b = el('button', cls, text); b.type = 'button'; b.addEventListener('click', act); return b; }
    const num = (v) => Number(v).toLocaleString('en-US');
    function link(cls, text, url) { const a = el('a', cls, text); a.href = url; return a; }
    function tpl(node) { return document.importNode(node.content, true); }

    let toastTimer;
    function toast(text) {
        const t = $('or-toast'); t.textContent = text; t.hidden = false;
        if (sheet.open) sheet.append(t); else document.body.append(t);
        clearTimeout(toastTimer); toastTimer = setTimeout(() => { t.hidden = true; }, 2600);
    }
    async function copyText(text) { try { await navigator.clipboard.writeText(text); toast('Copied'); } catch (e) { toast('Could not copy'); } }
    function copyButton(text, label) { const b = button('or-copy', null, () => copyText(text)); b.setAttribute('aria-label', label); b.append(tpl($('or-copy-ico'))); return b; }

    /* ── Pictures ── */

    const noIcon = {};
    function face(o) {
        const box = el('span', 'or-face'), letter = (o.title || '?').slice(0, 1).toUpperCase();
        const words = (o.logo || o.title || '').toLowerCase().split(/[^a-z0-9]+/).filter(Boolean);
        const own = (w) => Object.prototype.hasOwnProperty.call(cfg.logos, w), key = words[0] === 'x' ? 'twitter' : words.find(own);
        const icon = document.querySelector('template[data-icon="' + (o.tool || (o.kind === 'accounts' ? 'bag' : '')) + '"]');

        if (o.image) {
            const img = el('img'); img.alt = ''; img.loading = 'lazy'; img.src = o.image;
            img.onerror = () => img.replaceWith(icon ? tpl(icon) : letter); box.append(img);
        } else if (o.tool) {
            if (icon) box.append(tpl(icon)); else box.textContent = letter;
        } else if (key && own(key)) {
            const [back, front, path] = cfg.logos[key], ns = 'http://www.w3.org/2000/svg', svg = document.createElementNS(ns, 'svg'), p = document.createElementNS(ns, 'path');
            svg.setAttribute('viewBox', '0 0 24 24'); svg.setAttribute('aria-hidden', 'true'); svg.setAttribute('fill', 'currentColor');
            ['width', 'height'].forEach((d) => svg.style.setProperty(d, '20px', 'important'));
            p.setAttribute('d', path); svg.append(p); box.append(svg);
            box.classList.add('has-logo'); box.style.background = back; box.style.color = front;
        } else if (o.kind === 'accounts') {
            if (icon) box.append(tpl(icon));
        } else if ((words[0] || '').length > 1 && !noIcon[words[0]]) {
            const img = el('img', 'is-ico'); img.alt = ''; img.loading = 'lazy'; img.src = 'https://cdn.simpleicons.org/' + words[0];
            img.onerror = () => { noIcon[words[0]] = true; img.replaceWith(letter); }; box.append(img);
        } else box.textContent = letter;

        if (o.flag) {
            const f = el('img', 'is-flag'); f.alt = ''; f.loading = 'lazy'; f.src = 'https://flagcdn.com/w40/' + String(o.flag).toLowerCase() + '.png';
            f.onerror = () => f.remove(); box.append(f);
        }
        return box;
    }
    const pill = (o) => el('span', 'or-pill ' + o.bucket, o.status);

    /* ── The list ── */

    function back(days) { const d = new Date(cfg.today + 'T12:00:00Z'); d.setUTCDate(d.getUTCDate() - days); return d.toISOString().slice(0, 10); }
    function dayName(day) {
        if (day === cfg.today) return 'Today';
        if (day === back(1)) return 'Yesterday';
        const d = new Date(day + 'T12:00:00Z'), year = day.slice(0, 4) !== cfg.today.slice(0, 4);
        return d.toLocaleDateString('en-GB', Object.assign({ day: 'numeric', month: 'long', timeZone: 'UTC' }, year ? { year: 'numeric' } : {}));
    }
    function dateWords() { return from && to ? short(from) + ' to ' + short(to) : from ? 'From ' + short(from) : to ? 'Until ' + short(to) : DATES[range]; }
    function short(day) { return new Date(day + 'T12:00:00Z').toLocaleDateString('en-GB', { day: 'numeric', month: 'short', timeZone: 'UTC' }); }

    function matching() {
        const words = q.value.trim().toLowerCase(), bare = words.replace(/[\s+()-]/g, '').replace(/^0(?=\d)/, '');
        const lo = from || (range === 'all' || to ? '' : range === 'today' ? cfg.today : back(Number(range) - 1));
        return orders.filter((o) => {
            if (kind !== 'all' && o.kind !== kind) return false;
            if (status !== 'all' && o.bucket !== status) return false;
            if ((lo && o.day < lo) || (to && o.day > to)) return false;
            if (!words) return true;
            const text = [o.title, o.sub, o.country, o.ref, o.code].filter(Boolean).join(' ').toLowerCase();
            return text.includes(words) || (/^\d{3,}$/.test(bare) && [o.number, o.code].some((v) => String(v || '').replace(/\D/g, '').includes(bare)));
        });
    }

    function row(o, i) {
        const b = button('or-row', null, () => openOrder(o)), text = el('span', 'or-in'), end = el('span', 'or-end');
        b.style.setProperty('--i', Math.min(i, 12));
        text.append(el('b', null, o.title), el('small', null, o.code ? 'Code ' + o.code : o.far && o.far.done !== null && o.bucket !== 'closed' && o.far.left > 0 ? num(o.far.done) + ' delivered · ' + num(o.far.left) + ' left' : [o.time, o.sub].filter(Boolean).join(' · ')));
        end.append(el('b', 'or-num', o.amount), pill(o));
        b.append(face(o), text, end);
        return b;
    }

    function draw(keep) {
        if (!keep) limit = STEP;
        document.querySelectorAll('.or-tab').forEach((t) => t.setAttribute('aria-selected', t.dataset.kind === kind ? 'true' : 'false'));
        const s = $('or-status'), d = $('or-date'), dated = range !== 'all' || !!from || !!to;
        s.querySelector('b').textContent = STATUS[status]; s.classList.toggle('is-on', status !== 'all');
        d.querySelector('b').textContent = dateWords(); d.classList.toggle('is-on', dated);
        $('or-q-clear').hidden = !q.value;

        const rows = matching(), out = [];
        let day = null, group = null;
        rows.slice(0, limit).forEach((o, i) => {
            if (o.day !== day) { day = o.day; group = el('div', 'or-group'); out.push(el('p', 'or-day', dayName(day)), group); }
            const r = row(o, i); if (keep) r.style.animation = 'none'; group.append(r);
        });
        if (rows.length > limit) { const m = button('or-more', 'Show more', () => { limit += STEP; draw(true); }); m.style.marginTop = '12px'; out.push(m); }

        if (!rows.length) {
            const box = el('div', 'or-none'), any = orders.some((o) => kind === 'all' || o.kind === kind), e = EMPTY[kind], ico = el('span', 'or-face');
            ico.append(tpl(document.querySelector('template[data-icon="bag"]')));
            if (any) box.append(ico, el('b', null, 'Nothing found'), 'Try another word, status or date.', button('or-go', 'Clear filters', clearAll));
            else { box.append(ico, el('b', null, e[0]), e[1]); if (cfg.pages[e[2]]) box.append(link('or-go', e[3], cfg.pages[e[2]])); }
            out.push(box);
        }
        list.replaceChildren(...out);
    }
    function clearAll() { q.value = ''; status = range = 'all'; from = to = ''; draw(); }

    /* ── Slide-up card ── */

    let shown = null, poll = null;
    function openSheet(title, pic) {
        $('or-title').textContent = title;
        const f = pic || el('span'); f.id = 'or-face'; f.hidden = !pic; $('or-face').replaceWith(f);
        body.replaceChildren();
        if (!sheet.open) sheet.showModal(); sheet.scrollTop = 0;
    }
    sheet.addEventListener('close', () => { shown = null; clearInterval(poll); poll = null; });
    sheet.addEventListener('click', (e) => { if (e.target === sheet) sheet.close(); });
    $('or-x').addEventListener('click', () => sheet.close());

    function pick(label, on, act, count) {
        const b = button('ors-pick', label, () => { act(); sheet.close(); draw(); });
        b.setAttribute('aria-pressed', on ? 'true' : 'false'); if (count != null) b.append(el('small', 'or-num', String(count)));
        return b;
    }
    $('or-status').addEventListener('click', () => {
        openSheet('Status');
        const mine = orders.filter((o) => kind === 'all' || o.kind === kind);
        Object.keys(STATUS).forEach((k) => body.append(pick(STATUS[k], status === k, () => { status = k; }, mine.filter((o) => k === 'all' || o.bucket === k).length)));
    });
    $('or-date').addEventListener('click', () => {
        openSheet('Date');
        Object.keys(DATES).sort((a, b) => ['all', 'today', '7', '30'].indexOf(a) - ['all', 'today', '7', '30'].indexOf(b))
            .forEach((k) => body.append(pick(DATES[k], !from && !to && range === k, () => { range = k; from = to = ''; })));
        const two = el('div', 'ors-dates'), a = el('input'), b = el('input');
        [[a, 'From', from], [b, 'To', to]].forEach(([input, name, value]) => { const l = el('label', null, name); input.type = 'date'; input.max = cfg.today; input.value = value; l.append(input); two.append(l); });
        body.append(two, button('or-go', 'Use these dates', () => {
            if (!a.value && !b.value) return toast('Choose a date first');
            [from, to] = a.value && b.value && a.value > b.value ? [b.value, a.value] : [a.value, b.value];
            range = 'all'; sheet.close(); draw();
        }));
    });

    function openOrder(o) {
        shown = o; openSheet(o.title, face(o)); paint();
        if (o.kind === 'numbers' && o.bucket === 'active') { clearInterval(poll); poll = setInterval(check, 5000); check(); }
        if (o.kind === 'followers' && o.bucket === 'active') { clearInterval(poll); poll = setInterval(checkGrow, 60000); checkGrow(); }
    }

    function line(name, value, canCopy) {
        const d = el('div'), dd = el('dd'); dd.append(value instanceof Node ? value : el('span', null, value));
        if (canCopy) { dd.classList.add('has-copy'); dd.append(copyButton(value, 'Copy ' + name.toLowerCase())); }
        d.append(el('dt', null, name), dd); return d;
    }

    // The rule that matters now for this order, or nothing
    function rule(o) {
        const say = (a, b) => { const d = el('div', 'ors-rule'); d.append(el('b', null, a), el('span', null, b)); return d; };
        if (o.kind === 'numbers' && o.code) return Date.now() / 1000 - Number(o.bought_at) < 3600 ? say('Type the code and log in now', 'Then set your own PIN and email in the app, and do not log out. This number will not get another code.') : null;
        if (o.bucket !== 'active') return null;
        if (o.kind === 'numbers') return say('Log in now, do not wait', 'Type this number in the app and ask for the code. It works for a short time only.');
        if (o.kind === 'followers') return say('Until this is done', 'Keep the account public. Do not change the username, delete the post or buy for the same link again.');
        if (o.kind === 'telegram') return say('Until it arrives', 'Do not change the Telegram username, and do not order it again.');
        return null;
    }

    function paint() {
        const o = shown; if (!o) return;
        const dl = el('dl'), acts = el('div', 'ors-acts'), out = [];
        if (o.code) {
            const c = el('div', 'ors-code'), t = el('div'); t.append(el('small', null, 'Your code'), el('b', 'or-num', o.code));
            c.append(t, copyButton(o.code, 'Copy code')); out.push(c);
        } else if (o.kind === 'numbers' && o.bucket === 'active') out.push(el('p', 'ors-wait', 'Waiting for the code. It will show here by itself.'));
        if (o.far && o.bucket !== 'closed') {
            const f = o.far, known = f.done !== null, box = el('div', 'ors-far'), p = el('p'), bar = el('div', 'ors-bar'), i = el('i');
            p.append(el('b', 'or-num', (known ? num(f.done) : '–') + ' / ' + num(f.quantity)), el('span', 'or-num', known ? f.percent + '%' : ''));
            i.style.width = (known && f.done > 0 ? Math.max(2, f.percent) : 0) + '%'; bar.append(i);
            box.append(p, bar, el('small', 'or-num', !known ? 'Waiting for the first update from the service.' : f.left ? num(f.done) + ' delivered, ' + num(f.left) + ' left' : 'All ' + num(f.quantity) + ' delivered'));
            out.push(box);
            // The account itself, worked out from the count it started with.
            if (f.start !== null) {
                const way = el('div', 'ors-way'), open = o.bucket === 'active', add = (name, n) => { const c = el('div'); c.append(el('small', null, name), el('b', 'or-num', num(n))); way.append(c); };
                add('Started at', f.start);
                if (known) add(open ? 'Now, about' : 'Reached, about', f.start + f.done);
                if (open) add('Will reach', f.start + f.quantity);
                out.push(way);
            }
        }
        const now = rule(o); if (now) out.push(now);
        if (o.error) out.push(el('p', 'ors-bad', o.error));

        dl.append(line('Status', pill(o)));
        if (o.number) dl.append(line('Number', o.number, true));
        if (o.kind === 'numbers' && o.country) dl.append(line('Country', o.country));
        if (o.kind !== 'numbers' && o.sub) dl.append(line({ followers: 'Link', telegram: 'Sent to', accounts: 'Quantity', playground: 'Details', proxies: 'Plan' }[o.kind], o.sub));
        if (o.far && o.far.start === null && o.bucket === 'active') dl.append(line('Started at', 'Not sent yet'));
        dl.append(line('Paid', o.amount));
        if (o.returned) dl.append(line('Returned', o.returned));
        dl.append(line('Date', o.when), line('Reference', o.ref, true));
        out.push(dl);

        if (o.cancellable) { const b = button('or-go is-soft', '', () => cancel(o)); b.id = 'or-cancel'; acts.append(b); }
        if (o.url) acts.append(link('or-go', 'View order', o.url));
        else if (!o.cancellable && cfg.pages[o.kind]) acts.append(link('or-go', AGAIN[o.kind], cfg.pages[o.kind]));
        out.push(acts); body.replaceChildren(...out); tick();
    }

    /* ── A number that is still waiting ── */

    function tick() {
        const b = $('or-cancel'), o = shown; if (!b || !o) return;
        const left = Number(o.bought_at) + Number(o.lock) - Math.floor(Date.now() / 1000);
        const gone = o.bucket === 'closed';   // the network cancelled it: the refund is ready now
        b.disabled = !!o.busy || (left > 0 && !gone);
        b.textContent = o.busy ? 'Please wait…' : gone ? 'Claim refund' : left > 0 ? 'You can cancel in ' + left + 's' : 'Cancel and refund';
    }
    setInterval(tick, 1000);

    async function call(url, options) {
        const res = await fetch(url, Object.assign({ headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' } }, options));
        const data = await res.json().catch(() => ({}));
        return { ok: res.ok && data.success !== false, message: data.message, data: data.data || {} };
    }
    function gotCode(o, code) { Object.assign(o, { code: code || o.code, bucket: 'done', status: 'Completed', cancellable: false }); }
    function refresh(o) { if (shown === o) paint(); if (o.bucket !== 'active') { if (shown === o) { clearInterval(poll); poll = null; } } draw(true); }

    let checking = false;
    async function check() {
        const o = shown; if (!o || o.busy || checking || o.bucket !== 'active' || document.hidden) return;
        checking = true;
        try {
            const r = await call(cfg.order + '/' + encodeURIComponent(o.ref));
            if (!r.ok || o.busy || o.bucket !== 'active') return;
            if (r.data.code) { gotCode(o, r.data.code); refresh(o); toast('Your code is here'); }
            else if (r.data.status === 'Cancelled') {
                Object.assign(o, { bucket: 'closed', status: 'Cancelled', cancellable: !r.data.refunded, returned: r.data.refunded ? o.amount : null });
                refresh(o);
            }
        } catch (e) { /* no network: the next check tries again */ } finally { checking = false; }
    }

    // Followers: the server asks the service at most once a minute.
    const GROW = { new: ['active', 'In progress'], sending: ['active', 'In progress'], processing: ['active', 'In progress'], review: ['active', 'Checking'], delivered: ['done', 'Delivered'], partial: ['done', 'Partly delivered'], refunded: ['closed', 'Refunded'] };
    async function checkGrow() {
        const o = shown; if (!o || checking || o.kind !== 'followers' || o.bucket !== 'active' || document.hidden) return;
        checking = true;
        try {
            const r = await call(cfg.grow + '/' + encodeURIComponent(o.ref)), n = r.ok && r.data.order;
            if (!n || !GROW[n.status] || n.quantity === undefined) return;
            o.far = { quantity: n.quantity, done: n.done, left: n.left, start: n.start, percent: n.percent };
            [o.bucket, o.status] = GROW[n.status]; if (n.refunded) o.returned = n.refunded;
            refresh(o);
        } catch (e) { /* no network: the next check tries again */ } finally { checking = false; }
    }

    async function cancel(o) {
        if (o.busy || !o.cancellable) return;   // one request at a time, whatever gets tapped
        o.busy = true; o.error = null; if (shown === o) paint();
        let r = null;
        try { r = await call(cfg.order + '/' + encodeURIComponent(o.ref) + '/cancel', { method: 'POST' }); } catch (e) { console.error('cancel', e); }
        o.busy = false;
        if (!r || !r.ok) { o.error = r ? r.message || 'Could not cancel. Please try again.' : 'Could not reach the server. Check your connection.'; if (shown === o) paint(); return; }
        if (r.data.outcome === 'code_received') { gotCode(o, r.data.code); refresh(o); return toast('Your code is here'); }
        Object.assign(o, { bucket: 'closed', status: 'Cancelled', cancellable: false, returned: r.data.refund ? r.data.refund.formatted : o.amount });
        if (r.data.balance) document.querySelectorAll('#wallet-balance, [data-wallet-balance]').forEach((n) => { n.textContent = r.data.balance.formatted; });
        refresh(o); toast('Money returned to your wallet');
    }

    /* ── Controls ── */

    document.querySelectorAll('.or-tab').forEach((t) => t.addEventListener('click', () => {
        kind = t.dataset.kind; t.scrollIntoView({ inline: 'center', block: 'nearest', behavior: 'smooth' }); draw();
        const url = new URL(location); url.searchParams.set('tab', kind); history.replaceState({}, '', url);
    }));
    q.addEventListener('input', () => { draw(); list.querySelectorAll('.or-row').forEach((r) => { r.style.animation = 'none'; }); });
    q.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); q.blur(); } });
    $('or-q-clear').addEventListener('click', () => { q.value = ''; q.focus(); draw(); });
    draw();
})();
</script>
@endverbatim
@endpush