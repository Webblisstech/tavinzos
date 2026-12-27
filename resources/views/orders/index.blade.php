@extends('layouts.app')

@section('title', __('Orders'))

@section('content')
@php
    $logos = is_file($file = resource_path('brand-logos.php')) ? require $file : [];

    // Sizes are set inline so site-wide icon rules cannot shrink them.
    $line = fn (string $d, int $n = 16) => '<svg viewBox="0 0 24 24" width="' . $n . '" height="' . $n . '" style="display:block;flex-shrink:0;width:' . $n . 'px !important;height:' . $n . 'px !important;max-width:none !important" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
    $copy = $line('<rect x="9" y="9" width="11" height="11" rx="2.500"/><path d="M5 15h-.500A1.500 1.500 0 0 1 3 13.500v-9A1.500 1.500 0 0 1 4.500 3h9A1.500 1.500 0 0 1 15 4.500V5"/>', 15);

    $kinds = ['all' => __('All'), 'numbers' => __('Numbers'), 'accounts' => __('Accounts'), 'telegram' => __('Telegram'), 'followers' => __('Followers'), 'playground' => __('Playground'), 'proxies' => __('Proxies')];
    $pages = ['numbers' => 'numbers.index', 'accounts' => 'logs.index', 'telegram' => 'telegram.index', 'followers' => 'followers.index', 'playground' => 'playground.index', 'proxies' => 'proxies.index'];
    $pages = array_map(fn ($r) => route($r), array_filter($pages, fn ($r) => \Illuminate\Support\Facades\Route::has($r)));

    // Orders bought from other sellers. Empty until selling is switched on.
    $sellers = \Illuminate\Support\Facades\Route::has('chats.order')
        ? rescue(fn () => \App\Support\SellerMoney::forBuyer((int) auth()->id()), [], false) : [];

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
    /* ── Orders: what is still on its way first, then everything else by day.
       Colours come from layouts/app.blade.php. ── */
    .or, .or *, .ors, .ors * { box-sizing:border-box; }
    .or { display:grid; grid-template-columns:minmax(0,1fr); gap:14px; color:var(--ink); font-size:13.5px; line-height:1.45; }
    .or > * { min-width:0; }
    .or [hidden], .ors [hidden], .or-toast[hidden] { display:none !important; }
    .or :is(p,h2,h3), .ors :is(p,h2,h3) { margin:0; }
    .or a, .ors a { text-decoration:none; }
    .or button, .ors button { font-family:inherit; cursor:pointer; -webkit-tap-highlight-color:transparent; touch-action:manipulation; }
    .or-num { font-variant-numeric:tabular-nums; letter-spacing:-.02em; }
    .or-in { flex:1; min-width:0; } .or-in b, .or-in small { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }

    /* Still on its way */
    .or-rail { min-width:0; padding:16px 0 16px 16px; border-radius:22px; background:var(--night); color:#fff; overflow:hidden; }
    .or-rail h2 { margin-bottom:11px; font-size:15px; font-weight:800; letter-spacing:-.025em; }
    .or-rail > div { display:flex; gap:9px; padding:2px 16px 2px 2px; margin:-2px; overflow-x:auto; scrollbar-width:none; scroll-snap-type:x proximity; } .or-rail > div::-webkit-scrollbar { display:none; }
    .or-live { display:grid; align-content:start; gap:11px; flex:0 0 min(252px, 78%); min-width:0; padding:13px; border:0; border-radius:16px; background:rgba(255,255,255,.1); color:#fff; text-align:left; scroll-snap-align:start; transition:background .2s; }
    .or-live:hover { background:rgba(255,255,255,.16); }
    .or-live-top { display:flex; align-items:center; gap:10px; min-width:0; } .or-live b { font-size:13.5px; font-weight:700; } .or-live small { color:rgba(255,255,255,.78); font-size:12px; }
    .or-live-bar { display:block; height:6px; border-radius:9px; background:rgba(255,255,255,.18); overflow:hidden; } .or-live-bar i { display:block; height:100%; border-radius:inherit; background:#f08a63; }
    .or-live-say { overflow:hidden; font-size:13.5px; font-weight:700; text-overflow:ellipsis; white-space:nowrap; }

    /* Find */
    .or-tools { display:flex; gap:9px; }
    .or-find { position:relative; flex:1; min-width:0; } .or-find > svg { position:absolute; left:16px; top:15px; color:var(--muted); pointer-events:none; }
    .or .or-find input { width:100%; height:48px; margin:0; padding:0 70px 0 44px; border:1px solid var(--line); border-radius:24px; background:var(--surface); color:var(--ink); font-size:16px; font-weight:500; box-shadow:none; -webkit-appearance:none; appearance:none; }
    .or .or-find input:focus { border-color:var(--accent); outline:0; } .or-find input::placeholder { color:var(--muted); opacity:1; font-size:14px; font-weight:400; } .or-find input::-webkit-search-cancel-button { display:none; }
    .or-clear { position:absolute; right:6px; top:6px; height:36px; padding:0 13px; border:0; border-radius:18px; background:var(--bg); color:var(--ink); font-size:12.5px; font-weight:700; }
    .or-filter { display:flex; align-items:center; gap:8px; height:48px; flex:none; padding:0 18px; border:1px solid var(--line); border-radius:24px; background:var(--surface); color:var(--ink); font-size:13.5px; font-weight:700; }
    .or-filter:hover { border-color:var(--accent); } .or-filter.is-on { border-color:var(--accent); background:var(--blue-t); color:var(--accent); }
    .or-tabs { display:flex; gap:22px; border-bottom:1px solid var(--line); overflow-x:auto; scrollbar-width:none; } .or-tabs::-webkit-scrollbar { display:none; }
    .or-tab { display:flex; align-items:center; gap:7px; flex:none; min-height:44px; margin-bottom:-1px; padding:0; border:0; border-bottom:3px solid transparent; background:none; color:var(--muted); font-size:14px; font-weight:600; }
    .or-tab small { font-size:12.5px; font-weight:600; } .or-tab[aria-selected="true"] { border-color:var(--accent); color:var(--ink); font-weight:700; }
    .or-chips { display:flex; flex-wrap:wrap; gap:7px; } .or-chip { display:inline-flex; align-items:center; gap:7px; min-height:36px; padding:0 11px 0 14px; border:0; border-radius:18px; background:var(--blue-t); color:var(--accent); font-size:12.5px; font-weight:700; }

    /* List */
    .or-day { margin:18px 2px 8px !important; font-size:13px; font-weight:700; color:var(--muted); } .or-day:first-child { margin-top:2px !important; }
    .or-group { border:1px solid var(--line); border-radius:20px; background:var(--surface); overflow:hidden; }
    .or-row { display:flex; align-items:center; gap:12px; width:100%; min-width:0; min-height:68px; padding:11px 15px 11px 13px; border:0; background:transparent; color:var(--ink); text-align:left; transition:background .15s; }
    .or-row + .or-row { border-top:1px solid var(--line); } .or-row:active { background:var(--bg); } @media (hover:hover) { .or-row:hover { background:var(--bg); } } .or-row[aria-current] { background:var(--blue-t); }
    .or-row .or-in b { font-size:14px; font-weight:700; letter-spacing:-.01em; } .or-row .or-in small { margin-top:1px; font-size:12.5px; color:var(--muted); }
    .or-end { display:grid; justify-items:end; gap:2px; flex-shrink:0; } .or-end b { font-size:14px; font-weight:700; }
    .or-face { position:relative; display:grid; place-items:center; width:42px; height:42px; flex-shrink:0; border-radius:14px; background:var(--peach); color:var(--brown); font-size:14px; font-weight:800; }
    .or-face > img { display:block; width:100%; height:100%; max-width:none; border-radius:14px; object-fit:cover; } .or-face > img.is-ico { width:20px; height:20px; border-radius:0; object-fit:contain; }
    .or-face > img.is-flag { position:absolute; right:-4px; bottom:-3px; width:18px; height:18px; border:2px solid var(--surface); border-radius:50%; }
    .or-pill { font-size:12px; font-weight:600; color:var(--muted); white-space:nowrap; } .or-pill.done { color:var(--mint); } .or-pill.active { color:#92560a; } .dark .or-pill.active { color:#fbbf24; }
    .or-more { width:100%; min-height:46px; margin-top:12px; border:1px solid var(--line); border-radius:23px; background:var(--surface); color:var(--ink); font-size:13.5px; font-weight:700; }
    .or-none { display:grid; justify-items:center; gap:4px; padding:48px 20px; border:1px dashed var(--line); border-radius:20px; text-align:center; color:var(--muted); } .or-none b { color:var(--ink); font-size:16px; font-weight:800; letter-spacing:-.02em; } .or-none .or-go { width:auto; margin-top:12px; }
    .or-go { display:flex; align-items:center; justify-content:center; gap:8px; width:100%; min-height:46px; padding:0 18px; border:0; border-radius:23px; background:var(--blue); color:#fff !important; font-size:13.5px; font-weight:700; text-align:center; transition:background .2s, transform .15s; }
    .or-go:hover { background:var(--blue-2); } .or-go:active { transform:scale(.98); } .or-go.is-soft { border:1px solid var(--line); background:var(--surface); color:var(--ink) !important; } .or-go.is-soft:hover { border-color:var(--accent); } .or-go:disabled { background:var(--bg); color:var(--muted) !important; cursor:default; transform:none; }

    /* One order: a pane on computers, a sheet on phones */
    .or-pane { display:none; }
    .ors { position:fixed; inset:auto 0 0; width:100%; max-width:none; max-height:90vh; max-height:90dvh; margin:0; padding:16px 18px calc(18px + env(safe-area-inset-bottom, 0px)); border:0; border-radius:24px 24px 0 0; overflow-y:auto; overscroll-behavior:contain; background:var(--surface); color:var(--ink); font-size:13.5px; line-height:1.45; }
    .ors[open] { animation:or-up .3s var(--ease); } .ors::backdrop { background:rgba(8,8,12,.55); }
    @media (min-width:640px) { .ors { inset:0; width:440px; height:max-content; margin:auto; border-radius:24px; } .ors[open] { animation-name:or-rise; } }
    .ors-top { display:flex; align-items:center; gap:12px; margin-bottom:15px; } .ors-top h2 { flex:1; min-width:0; outline:0; font-size:17px; font-weight:800; letter-spacing:-.03em; line-height:1.3; overflow-wrap:anywhere; }
    .ors-x { display:grid; place-items:center; width:42px; height:42px; flex-shrink:0; padding:0; border:0; border-radius:50%; background:var(--bg); color:var(--ink); }
    .ors-h { margin:4px 0 8px !important; font-size:13.5px; font-weight:700; } .ors-grid { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:8px; margin-bottom:18px; }
    .ors-pick { display:flex; align-items:center; justify-content:space-between; gap:8px; min-height:48px; padding:6px 14px; border:1px solid var(--line); border-radius:14px; background:transparent; color:var(--ink); font-size:13px; font-weight:600; line-height:1.3; text-align:left; } .ors-pick small { font-size:12.5px; color:var(--muted); } .ors-pick[aria-pressed="true"] { border-color:var(--accent); background:var(--blue-t); color:var(--accent); font-weight:700; }
    .ors-dates { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:8px; margin:-8px 0 12px; } .ors-dates label { display:block; min-width:0; font-size:12.5px; font-weight:600; color:var(--muted); } .ors .ors-dates input { display:block; width:100%; min-width:0; height:46px; margin:5px 0 0; padding:0 12px; border:1px solid var(--line); border-radius:14px; background:var(--surface); box-shadow:none; color:var(--ink); font-family:inherit; font-size:16px; }
    .ors-code { display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:12px; padding:13px 12px 13px 17px; border-radius:18px; background:var(--mint-t); color:var(--mint); } .ors-code small { display:block; font-size:12.5px; font-weight:600; } .ors-code b { display:block; font-size:28px; font-weight:800; letter-spacing:.08em; line-height:1.2; overflow-wrap:anywhere; }
    .ors-far { margin-bottom:12px; padding:15px 16px; border-radius:18px; background:var(--peach); color:var(--brown); } .ors-far p { display:flex; align-items:baseline; justify-content:space-between; gap:10px; font-size:14px; font-weight:800; } .ors-far p b { font-size:22px; font-weight:800; letter-spacing:-.03em; } .ors-far small { display:block; font-size:13px; font-weight:600; }
    .ors-bar { height:8px; margin:9px 0; border-radius:9px; background:color-mix(in srgb, currentColor 16%, transparent); overflow:hidden; } .ors-bar i { display:block; height:100%; border-radius:inherit; background:var(--blue); transition:width .7s var(--ease); }
    .ors-way { display:flex; gap:22px; margin:0 2px 14px; } .ors-way small { display:block; font-size:12.5px; color:var(--muted); } .ors-way b { display:block; font-size:15px; font-weight:800; }
    .ors-wait, .ors-rule, .ors-bad { margin-bottom:12px !important; padding:12px 15px; border-radius:16px; font-size:13px; font-weight:600; } .ors-wait { background:rgba(245,165,36,.14); color:#92560a; } .dark .ors-wait { color:#fbbf24; } .ors-bad { background:var(--blue-t); color:var(--accent); }
    .ors-rule { display:grid; gap:2px; background:var(--peach); color:var(--brown); font-weight:500; } .ors-rule b { font-weight:800; }
    .ors-seller { margin-bottom:12px; padding:15px 16px; border:1px solid var(--line); border-radius:18px; } .ors-seller small { color:var(--muted); font-size:12.5px; } .ors-seller b { display:block; font-size:15px; font-weight:800; letter-spacing:-.02em; overflow-wrap:anywhere; } .ors-seller p { margin-top:4px; }
    .ors-seller.is-refunded { border-color:transparent; background:var(--mint-t); } .ors-seller.is-checking { border-color:transparent; background:rgba(245,165,36,.14); }
    .ors-pair { display:flex; gap:8px; margin-top:12px; } .ors-pair .or-go { min-height:42px; padding:0 10px; font-size:13px; }
    .ors-list, .or-pane dl, .ors dl { margin:0 0 14px; } .or-pane dl div, .ors dl div { display:flex; align-items:center; justify-content:space-between; gap:16px; min-height:44px; padding:4px 0; } .or-pane dl div + div, .ors dl div + div { border-top:1px solid var(--line); }
    :is(.or-pane, .ors) dt { flex-shrink:0; color:var(--muted); } :is(.or-pane, .ors) dd { display:flex; align-items:center; gap:7px; min-width:0; margin:0; font-weight:700; text-align:right; } :is(.or-pane, .ors) dd > span:first-child { min-width:0; overflow-wrap:anywhere; } :is(.or-pane, .ors) dd .or-pill { font-size:13.5px; font-weight:700; }
    .or-copy { display:grid; place-items:center; width:40px; height:40px; flex-shrink:0; padding:0; border:0; border-radius:50%; background:var(--bg); color:var(--accent); } .ors-code .or-copy { background:var(--surface); }
    .ors-acts { display:grid; gap:8px; }

    @media (min-width:1024px) {
        .or { grid-template-columns:minmax(0,1fr) minmax(340px,400px); gap:16px 24px; align-items:start; } .or-rail, .or-tools, .or-tabs, .or-chips { grid-column:1 / -1; } .or-find { max-width:460px; } .or .or-find input { font-size:14px; } .or-live { flex-basis:252px; }
        .or-pane { display:block; position:sticky; top:0; max-height:calc(100dvh - 118px); padding:20px; border:1px solid var(--line); border-radius:22px; background:var(--surface); overflow-y:auto; } .or-pane-none { padding:60px 10px; text-align:center; color:var(--muted); }
    }
    .or-toast { position:fixed; left:50%; bottom:calc(var(--tabbar) + env(safe-area-inset-bottom, 0px) + 14px); z-index:210; width:max-content; max-width:calc(100% - 32px); margin:0; padding:12px 18px; border-radius:22px; background:#241712; color:#fff; font-size:13px; font-weight:600; text-align:center; transform:translateX(-50%); }
    .or :is(button,a):focus-visible, .ors :is(button,a):focus-visible { outline:2px solid var(--accent); outline-offset:-2px; } .or-live:focus-visible { outline-color:#fff !important; }
    @keyframes or-up { from { transform:translateY(60px); opacity:0; } } @keyframes or-rise { from { opacity:0; transform:translateY(12px); } }
    @media (prefers-reduced-motion: reduce) { .or *, .ors, .ors * { animation:none !important; transition:none !important; } }
</style>

<div class="or">
    <section class="or-rail" id="or-rail" aria-label="{{ __('Still on its way') }}" hidden><h2>{{ __('Still on its way') }}</h2><div></div></section>

    <div class="or-tools">
        <div class="or-find">
            {!! $line('<circle cx="11" cy="11" r="6.500"/><path d="m16 16 4.500 4.500"/>', 18) !!}
            <input id="or-q" type="search" autocomplete="off" autocapitalize="none" autocorrect="off" spellcheck="false" enterkeyhint="search" placeholder="{{ __('Search your orders') }}" aria-label="{{ __('Search by name, number, seller or reference') }}">
            <button type="button" class="or-clear" id="or-q-clear" hidden>{{ __('Clear') }}</button>
        </div>
        <button type="button" class="or-filter" id="or-filter" aria-haspopup="dialog">{!! $line('<path d="M4 7h16M7 12h10M10 17h4"/>', 17) !!}{{ __('Filter') }}</button>
    </div>

    <div class="or-tabs" role="tablist" aria-label="{{ __('Kind of order') }}">
        @foreach ($kinds as $key => $label)
            @if (in_array($key, ['all', 'numbers', 'accounts', $tab], true) || ($counts[$key] ?? 0) > 0)
                <button type="button" role="tab" class="or-tab" data-kind="{{ $key }}" aria-selected="false">{{ $label }}<small class="or-num">{{ number_format($counts[$key] ?? 0) }}</small></button>
            @endif
        @endforeach
    </div>
    <div class="or-chips" id="or-chips" hidden></div>

    <div id="or-list"></div>
    <aside class="or-pane" id="or-pane" aria-label="{{ __('Order details') }}"></aside>
</div>

<dialog class="ors" id="or-sheet" aria-labelledby="or-title">
    <div class="ors-top"><span id="or-face" hidden></span><h2 id="or-title" tabindex="-1" autofocus></h2><button type="button" class="ors-x" id="or-x" aria-label="{{ __('Close') }}">{!! $line('<path d="M6 6l12 12M18 6 6 18"/>', 16) !!}</button></div>
    <div id="or-body"></div>
</dialog>

<div id="or-toast" class="or-toast" role="status" aria-live="polite" hidden></div>
<template id="or-copy-ico">{!! $copy !!}</template>
<template id="or-x-ico">{!! $line('<path d="M6 6l12 12M18 6 6 18"/>', 13) !!}</template>
@foreach ($icons as $key => $path)<template data-icon="{{ $key }}">{!! $line($path, 20) !!}</template>@endforeach
@endsection

@push('scripts')
@php
    $orData = ['tab' => $tab, 'orders' => $orders, 'sellers' => (object) $sellers, 'today' => $today, 'logos' => $logos, 'pages' => $pages, 'order' => url('/numbers/order'), 'grow' => url('/followers/orders')];
@endphp
<script>window.ORDERS = {{ \Illuminate\Support\Js::from($orData) }};</script>
@verbatim
<script>
(function () {
    const cfg = window.ORDERS, $ = (id) => document.getElementById(id);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const list = $('or-list'), rail = $('or-rail'), pane = $('or-pane'), wide = matchMedia('(min-width:1024px)'), sheet = $('or-sheet'), body = $('or-body'), q = $('or-q'), STEP = 40;
    document.body.append(sheet, $('or-toast'));   // above the bottom nav on iPhones

    const orders = cfg.orders || [];
    // Orders from other sellers: who sold it, and whether it was reported or refunded.
    orders.forEach((o) => {
        const s = o.kind === 'accounts' && cfg.sellers[o.ref]; if (!s) return;
        o.seller = s;
        if (s.state === 'refunded') Object.assign(o, { bucket: 'closed', status: 'Refunded', returned: s.amount });
        if (s.state === 'checking') Object.assign(o, { bucket: 'active', status: 'We are checking' });
    });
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

    function daysAgo(days) { const d = new Date(cfg.today + 'T12:00:00Z'); d.setUTCDate(d.getUTCDate() - days); return d.toISOString().slice(0, 10); }
    function dayName(day) {
        if (day === cfg.today) return 'Today';
        if (day === daysAgo(1)) return 'Yesterday';
        const d = new Date(day + 'T12:00:00Z'), year = day.slice(0, 4) !== cfg.today.slice(0, 4);
        return d.toLocaleDateString('en-GB', Object.assign({ day: 'numeric', month: 'long', timeZone: 'UTC' }, year ? { year: 'numeric' } : {}));
    }
    function dateWords() { return from && to ? short(from) + ' to ' + short(to) : from ? 'From ' + short(from) : to ? 'Until ' + short(to) : DATES[range]; }
    function short(day) { return new Date(day + 'T12:00:00Z').toLocaleDateString('en-GB', { day: 'numeric', month: 'short', timeZone: 'UTC' }); }

    function matching() {
        const words = q.value.trim().toLowerCase(), bare = words.replace(/[\s+()-]/g, '').replace(/^0(?=\d)/, '');
        const lo = from || (range === 'all' || to ? '' : range === 'today' ? cfg.today : daysAgo(Number(range) - 1));
        return orders.filter((o) => {
            if (kind !== 'all' && o.kind !== kind) return false;
            if (status !== 'all' && o.bucket !== status) return false;
            if ((lo && o.day < lo) || (to && o.day > to)) return false;
            if (!words) return true;
            const text = [o.title, o.sub, o.country, o.ref, o.code, o.seller && o.seller.shop].filter(Boolean).join(' ').toLowerCase();
            return text.includes(words) || (/^\d{3,}$/.test(bare) && [o.number, o.code].some((v) => String(v || '').replace(/\D/g, '').includes(bare)));
        });
    }

    // The short line under the name: the most useful thing to know about this order now.
    function note(o) {
        if (o.code) return 'Code ' + o.code;
        if (o.far && o.far.done !== null && o.bucket !== 'closed' && o.far.left > 0) return num(o.far.done) + ' of ' + num(o.far.quantity) + ' delivered';
        return [o.time, o.sub, o.seller && 'from ' + o.seller.shop].filter(Boolean).join(', ');
    }
    function row(o) {
        const b = button('or-row', null, () => openOrder(o)), text = el('span', 'or-in'), end = el('span', 'or-end');
        if (wide.matches && shown === o) b.setAttribute('aria-current', 'true');
        text.append(el('b', null, o.title), el('small', null, note(o)));
        end.append(el('b', 'or-num', o.amount), pill(o));
        b.append(face(o), text, end);
        return b;
    }
    // Orders still being delivered, at the top, whatever is filtered below.
    function drawRail() {
        const now = orders.filter((o) => o.bucket === 'active').slice(0, 12);
        rail.hidden = !now.length || !!q.value.trim();
        rail.querySelector('div').replaceChildren(...now.map((o) => {
            const c = button('or-live', null, () => openOrder(o)), top = el('span', 'or-live-top'), name = el('span', 'or-in');
            name.append(el('b', null, o.title), el('small', null, o.status)); top.append(face(o), name); c.append(top);
            if (o.far && o.far.done !== null) {
                const bar = el('span', 'or-live-bar'), i = el('i'); i.style.width = Math.max(3, o.far.percent) + '%'; bar.append(i);
                c.append(bar, el('span', 'or-live-say or-num', num(o.far.done) + ' of ' + num(o.far.quantity)));
            } else c.append(el('span', 'or-live-say or-num', o.kind === 'numbers' ? o.number || 'Waiting for the number' : o.seller ? 'Reported to our team' : o.sub || 'On its way'));
            return c;
        }));
    }

    function draw(keep) {
        if (!keep) limit = STEP;
        document.querySelectorAll('.or-tab').forEach((t) => t.setAttribute('aria-selected', t.dataset.kind === kind ? 'true' : 'false'));
        const dated = range !== 'all' || !!from || !!to, chips = [];
        const chip = (t, off) => { const c = button('or-chip', t, () => { off(); draw(); }); c.append(tpl($('or-x-ico'))); c.setAttribute('aria-label', 'Remove ' + t); chips.push(c); };
        if (status !== 'all') chip(STATUS[status], () => { status = 'all'; });
        if (dated) chip(dateWords(), () => { range = 'all'; from = to = ''; });
        $('or-chips').replaceChildren(...chips); $('or-chips').hidden = !chips.length;
        $('or-filter').classList.toggle('is-on', !!chips.length);
        $('or-q-clear').hidden = !q.value;
        drawRail();

        const rows = matching(), out = [];
        let day = null, group = null;
        rows.slice(0, limit).forEach((o) => {
            if (o.day !== day) { day = o.day; group = el('div', 'or-group'); out.push(el('h2', 'or-day', dayName(day)), group); }
            group.append(row(o));
        });
        if (rows.length > limit) out.push(button('or-more', 'Show more', () => { limit += STEP; draw(true); }));

        if (!rows.length) {
            const box = el('div', 'or-none'), any = orders.some((o) => kind === 'all' || o.kind === kind), e = EMPTY[kind];
            if (any) box.append(el('b', null, 'Nothing found'), el('span', null, 'Try another word, status or date.'), button('or-go is-soft', 'Clear filters', clearAll));
            else { box.append(el('b', null, e[0]), el('span', null, e[1])); if (cfg.pages[e[2]]) box.append(link('or-go', e[3], cfg.pages[e[2]])); }
            out.push(box);
        }
        list.replaceChildren(...out);
        if (wide.matches && !keep) openOrder(rows.includes(shown) ? shown : rows[0] || null, true);
    }
    function clearAll() { q.value = ''; status = range = 'all'; from = to = ''; draw(); }

    /* ── Slide-up card ── */

    let shown = null, poll = null, host = body;
    function stop() { shown = null; clearInterval(poll); poll = null; }
    function openSheet(title, pic) {
        $('or-title').textContent = title;
        const f = pic || el('span'); f.id = 'or-face'; f.hidden = !pic; $('or-face').replaceWith(f);
        body.replaceChildren();
        if (!sheet.open) sheet.showModal(); sheet.scrollTop = 0;
    }
    sheet.addEventListener('close', () => { if (host === body) stop(); });
    sheet.addEventListener('click', (e) => { if (e.target === sheet) sheet.close(); });
    $('or-x').addEventListener('click', () => sheet.close());

    function pick(label, on, act, count) {
        const b = button('ors-pick', label, () => { act(); sheet.close(); draw(); });
        b.setAttribute('aria-pressed', on ? 'true' : 'false'); if (count != null) b.append(el('small', 'or-num', String(count)));
        return b;
    }
    $('or-filter').addEventListener('click', () => {
        if (host === body) stop();
        openSheet('Filter orders');
        const mine = orders.filter((o) => kind === 'all' || o.kind === kind), grid = (...n) => { const d = el('div', 'ors-grid'); d.append(...n); return d; };
        body.append(el('h3', 'ors-h', 'Status'), grid(...Object.keys(STATUS).map((k) => pick(STATUS[k], status === k, () => { status = k; }, mine.filter((o) => k === 'all' || o.bucket === k).length))));
        body.append(el('h3', 'ors-h', 'Date'), grid(...['all', 'today', '7', '30'].map((k) => pick(DATES[k], !from && !to && range === k, () => { range = k; from = to = ''; }))));
        const two = el('div', 'ors-dates'), a = el('input'), b = el('input');
        [[a, 'From', from], [b, 'To', to]].forEach(([input, name, value]) => { const l = el('label', null, name); input.type = 'date'; input.max = cfg.today; input.value = value; l.append(input); two.append(l); });
        body.append(two, button('or-go', 'Use these dates', () => {
            if (!a.value && !b.value) return toast('Choose a date first');
            [from, to] = a.value && b.value && a.value > b.value ? [b.value, a.value] : [a.value, b.value];
            range = 'all'; sheet.close(); draw();
        }));
    });

    function markRow(o) { const i = matching().slice(0, limit).indexOf(o), r = list.querySelectorAll('.or-row')[i]; if (r) r.setAttribute('aria-current', 'true'); }
    function openOrder(o, quiet) {
        clearInterval(poll); poll = null; shown = o;
        if (wide.matches) {
            host = $('or-pane-body') || host;
            if (!o) return pane.replaceChildren(el('p', 'or-pane-none', 'Pick an order to see it here.'));
            const top = el('div', 'ors-top'); host = el('div'); host.id = 'or-pane-body';
            top.append(face(o), el('h2', null, o.title)); pane.replaceChildren(top, host); pane.scrollTop = 0;
            list.querySelectorAll('[aria-current]').forEach((r) => r.removeAttribute('aria-current')); if (!quiet) draw(true); else markRow(o);
        } else { host = body; openSheet(o.title, face(o)); }
        paint();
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
        if (o.seller) {
            const s = o.seller, box = el('div', 'ors-seller is-' + s.state), t = el('div');
            t.append(el('small', null, 'Sold by'), el('b', null, s.shop));
            t.append(el('p', null, s.state === 'refunded' ? s.amount + ' is back in your wallet.' : s.state === 'checking' ? 'You reported this order. We will decide soon.' : s.state === 'closed' ? s.answer || 'We checked your report. There was no refund.' : s.until ? 'Check it now. You can report a problem until ' + s.until + '.' : 'The time to report a problem has passed.'));
            box.append(t); const a = el('div', 'ors-pair'); a.append(link('or-go is-soft', 'Message seller', s.chat)); if (s.report) a.append(link('or-go is-soft', 'Report a problem', s.report));
            box.append(a); out.push(box);
        }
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
        if (o.url) acts.append(link('or-go', o.kind === 'accounts' ? 'Open my accounts' : 'View order', o.url));
        else if (!o.cancellable && cfg.pages[o.kind]) acts.append(link('or-go', AGAIN[o.kind], cfg.pages[o.kind]));
        if (acts.childNodes.length) out.push(acts); host.replaceChildren(...out); tick();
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
    q.addEventListener('input', () => draw());
    q.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); q.blur(); } });
    $('or-q-clear').addEventListener('click', () => { q.value = ''; q.focus(); draw(); });
    wide.addEventListener('change', () => { host = body; stop(); if (sheet.open) sheet.close(); draw(); });
    draw();
})();
</script>
@endverbatim
@endpush