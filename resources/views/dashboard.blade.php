@extends('layouts.app')

@section('title', __('Dashboard'))

@section('content')
@php
    $firstName = \Illuminate\Support\Str::of($name ?? '')->explode(' ')->first() ?: __('there');
    $days      = collect(range(6, 0))->map(fn ($i) => now()->subDays($i)->format('D'))->all();
    $trendMax  = max(1, max($trend ?: [0]));
    $palette   = ['var(--d-pink)', 'var(--d-green)', 'var(--d-blue)', 'var(--d-coral)', 'var(--d-violet)'];
@endphp

<style>
    /* ── Dashboard: self-contained, no Tailwind rebuild needed ─────────── */
    .dash { --d-pink:#ea6fb4; --d-green:#57c25c; --d-blue:#3b78f0; --d-night:#121a2e; --d-coral:#ec5c3d; --d-violet:#8b5cf6;
            --d-ink:#0f172a; --d-muted:#64748b; --d-line:#e6e8ef; --d-card:#fff; --d-soft:#f4f6fb;
            --d-ease:cubic-bezier(.2,.7,.2,1); }
    .dark .dash { --d-ink:#e8eaf2; --d-muted:#9aa3b8; --d-line:#262c40; --d-card:#11182b; --d-soft:#161e33; }
    .dash, .dash * { box-sizing:border-box; }
    .dash { display:grid; gap:14px; color:var(--d-ink); }
    .dash a { text-decoration:none; color:inherit; }
    .dash a.dash-tile { color:#fff; }
    .dash [hidden] { display:none !important; }
    .dash-num { font-variant-numeric:tabular-nums; letter-spacing:-.02em; }

    /* Wallet — compact, one row */
    .dash-wallet {
        position:relative; overflow:hidden; display:flex; align-items:center; justify-content:space-between; gap:12px;
        padding:16px 16px 16px 18px; border-radius:22px; color:#fff;
        background:linear-gradient(120deg, #3b78f0 0%, #2f5fd8 60%, #2a4fc0 100%);
        box-shadow:0 18px 34px -18px rgba(59,120,240,.85);
    }
    .dash-wallet::before, .dash-wallet::after { content:""; position:absolute; border-radius:999px; pointer-events:none; }
    .dash-wallet::before { width:170px; height:170px; right:-50px; top:-80px; background:rgba(255,255,255,.12); animation:dash-float 9s ease-in-out infinite; }
    .dash-wallet::after  { width:110px; height:110px; right:90px; bottom:-70px; background:rgba(255,255,255,.07); animation:dash-float 11s ease-in-out infinite reverse; }
    .dash-wallet > * { position:relative; z-index:1; }
    .dash-wallet small { display:block; font-size:10px; font-weight:700; letter-spacing:.14em; text-transform:uppercase; opacity:.75; }
    .dash-wallet .dash-bal { margin-top:4px; font-size:24px; font-weight:800; line-height:1.1; }
    @media (min-width:640px) { .dash-wallet .dash-bal { font-size:28px; } }
    .dash-wallet p { margin:3px 0 0; font-size:11px; opacity:.75; }
    .dash-add {
        display:inline-flex; align-items:center; gap:6px; flex-shrink:0; height:40px; padding:0 14px; border-radius:999px;
        background:#fff; color:#2f5fd8 !important; font-size:12px; font-weight:800;
        box-shadow:0 8px 18px -8px rgba(0,0,0,.35); transition:transform .2s var(--d-ease);
    }
    .dash-add:hover { transform:translateY(-1px); }
    .dash-add:active { transform:scale(.96); }

    /* Quick actions */
    .dash-actions { display:grid; grid-template-columns:repeat(4, minmax(0,1fr)); gap:8px; }
    .dash-action {
        display:flex; flex-direction:column; align-items:center; gap:6px; padding:12px 4px 10px; border-radius:18px;
        background:var(--d-card); border:1px solid var(--d-line); font-size:10.5px; font-weight:700; text-align:center;
        transition:transform .2s var(--d-ease), box-shadow .2s;
        animation:dash-rise .45s var(--d-ease) backwards; animation-delay:calc(var(--i) * 50ms + 80ms);
    }
    .dash-action:hover { transform:translateY(-2px); box-shadow:0 12px 22px -14px rgba(15,23,42,.35); }
    .dash-action:active { transform:scale(.96); }
    .dash-action span { display:grid; place-items:center; width:38px; height:38px; border-radius:13px; color:#fff; background:var(--c); }
    .dash-action svg { width:19px; height:19px; }

    /* Section heads */
    .dash-head { display:flex; align-items:flex-end; justify-content:space-between; gap:12px; margin-top:6px; }
    .dash-head h3 { margin:0; font-size:15px; font-weight:800; letter-spacing:-.02em; }
    .dash-head p { margin:2px 0 0; font-size:11.5px; color:var(--d-muted); }
    .dash-head a { flex-shrink:0; display:inline-flex; align-items:center; gap:4px; font-size:12px; font-weight:700; color:var(--d-blue) !important; }

    /* Coloured stat tiles */
    .dash-tiles { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:10px; }
    @media (min-width:1024px) { .dash-tiles { grid-template-columns:repeat(4, minmax(0,1fr)); } }
    .dash-tile {
        position:relative; overflow:hidden; display:flex; flex-direction:column; min-height:116px; padding:14px; border-radius:20px;
        background:var(--c); color:#fff; box-shadow:0 14px 26px -18px var(--c);
        transition:transform .25s var(--d-ease);
        animation:dash-rise .5s var(--d-ease) backwards; animation-delay:calc(var(--i) * 60ms + 120ms);
    }
    .dash-tile:hover { transform:translateY(-3px); }
    .dash-tile::after {   /* soft sheen */
        content:""; position:absolute; width:120px; height:120px; right:-40px; bottom:-60px; border-radius:999px;
        background:rgba(255,255,255,.1); pointer-events:none;
    }
    .dash-tile-top { display:flex; align-items:flex-start; justify-content:space-between; gap:8px; }
    .dash-tile-top b { font-size:12px; font-weight:700; opacity:.95; }
    .dash-tile-ico { display:grid; place-items:center; width:30px; height:30px; flex-shrink:0; border-radius:999px; background:rgba(255,255,255,.2); }
    .dash-tile-ico svg { width:15px; height:15px; }
    .dash-tile-val { margin-top:auto; padding-top:10px; font-size:22px; font-weight:800; line-height:1.1;
                     overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .dash-tile-sub { margin-top:3px; font-size:11px; opacity:.85; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .dash-tile.is-wide { grid-column:1 / -1; min-height:0; flex-direction:row; align-items:center; gap:14px; }
    .dash-tile.is-wide .dash-tile-val { margin:0; padding:0; }
    .dash-tile.is-wide .dash-wide-text { flex:1; min-width:0; }
    .dark .dash-tile[style*="--d-night"] { box-shadow:inset 0 0 0 1px rgba(255,255,255,.1); }
    .dash-meter { height:6px; margin-top:8px; border-radius:999px; background:rgba(255,255,255,.25); overflow:hidden; }
    .dash-meter i { display:block; height:100%; border-radius:inherit; background:#fff; transform-origin:left; animation:dash-grow-x .9s var(--d-ease) .4s backwards; }

    /* Cards */
    .dash-grid { display:grid; gap:14px; grid-template-columns:minmax(0,1fr); }
    @media (min-width:1024px) { .dash-grid { grid-template-columns:minmax(0,3fr) minmax(0,2fr); align-items:start; } }
    .dash-side { display:grid; gap:14px; }
    .dash-card { padding:16px; border-radius:22px; background:var(--d-card); border:1px solid var(--d-line); }
    @media (min-width:640px) { .dash-card { padding:20px; } }
    .dash-card .dash-head { margin:0 0 12px; }

    /* Delivery chart */
    .dash-chart { display:grid; grid-template-columns:repeat(7, 1fr); align-items:end; gap:8px; height:120px; padding-top:8px; }
    .dash-bar { display:flex; flex-direction:column; align-items:center; justify-content:flex-end; gap:6px; height:100%; }
    .dash-bar i {
        display:block; width:100%; max-width:30px; min-height:4px; border-radius:8px 8px 4px 4px; background:var(--c, var(--d-soft));
        transform-origin:bottom; animation:dash-grow-y .8s var(--d-ease) backwards; animation-delay:calc(var(--i) * 70ms + 300ms);
    }
    .dash-bar span { font-size:10px; font-weight:700; color:var(--d-muted); }
    .dash-bar em { font-style:normal; font-size:9.5px; font-weight:700; color:var(--d-muted); }

    /* Lists */
    .dash-list { display:grid; gap:4px; }
    .dash-row { display:flex; align-items:center; gap:11px; padding:9px 6px; border-radius:14px; transition:background .2s; }
    .dash-row:hover { background:var(--d-soft); }
    .dash-dot { display:grid; place-items:center; width:36px; height:36px; flex-shrink:0; border-radius:12px; color:#fff; background:var(--c); }
    .dash-dot svg { width:16px; height:16px; }
    .dash-row-main { flex:1; min-width:0; }
    .dash-row-main b { display:block; font-size:12.5px; font-weight:700; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .dash-row-main small { display:block; margin-top:1px; font-size:11px; color:var(--d-muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .dash-amt { flex-shrink:0; font-size:12.5px; font-weight:800; }
    .dash-amt.in { color:#16a34a; }
    .dark .dash-amt.in { color:#4ade80; }
    .dash-pill { flex-shrink:0; padding:3px 9px; border-radius:999px; font-size:10.5px; font-weight:800; }
    .dash-pill.wait { background:#fef3c7; color:#92400e; }
    .dash-pill.done { background:#d1fae5; color:#065f46; }
    .dash-code { font-variant-numeric:tabular-nums; letter-spacing:.12em; color:var(--d-blue); font-weight:800; }

    .dash-empty { padding:26px 10px; text-align:center; }
    .dash-empty b { display:block; font-size:13px; }
    .dash-empty p { margin:4px 0 14px; font-size:12px; color:var(--d-muted); }
    .dash-btn { display:inline-flex; align-items:center; height:38px; padding:0 16px; border-radius:999px; background:var(--d-blue); color:#fff !important; font-size:12px; font-weight:800; }

    /* Top services */
    .dash-top { display:grid; gap:12px; }
    .dash-top-row { display:flex; justify-content:space-between; gap:8px; font-size:12.5px; font-weight:700; }
    .dash-top-row span:first-child { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .dash-top-row span:last-child { color:var(--d-muted); }
    .dash-track { height:8px; margin-top:6px; border-radius:999px; background:var(--d-soft); overflow:hidden; }
    .dash-track i { display:block; height:100%; border-radius:inherit; background:var(--c); transform-origin:left;
                    animation:dash-grow-x .9s var(--d-ease) backwards; animation-delay:calc(var(--i) * 90ms + 300ms); }

    /* Rank */
    .dash-rank-me { display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:12px; padding:12px 14px;
                    border-radius:16px; background:linear-gradient(120deg, var(--d-night), #24305a); color:#fff; }
    .dash-rank-me small { font-size:11px; opacity:.75; }
    .dash-rank-me b { font-size:22px; font-weight:800; }
    .dash-medal { display:grid; place-items:center; width:28px; height:28px; flex-shrink:0; border-radius:999px; color:#fff; font-size:11.5px; font-weight:800; }

    @keyframes dash-rise   { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:none; } }
    @keyframes dash-grow-x { from { transform:scaleX(0); } to { transform:scaleX(1); } }
    @keyframes dash-grow-y { from { transform:scaleY(0); } to { transform:scaleY(1); } }
    @keyframes dash-float  { 0%,100% { transform:translate(0,0); } 50% { transform:translate(-14px,10px); } }
    @media (prefers-reduced-motion: reduce) { .dash *, .dash *::before, .dash *::after { animation:none !important; } }

    /* ═════ Responsive tuning ═════ */
    .dash { min-width:0; }
    .dash-wallet .dash-bal { font-size:clamp(20px, 6.2vw, 30px); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .dash-tile-val { font-size:clamp(17px, 5.2vw, 24px); }
    @media (max-width:374px) {
        .dash-wallet { padding:14px; gap:8px; }
        .dash-wallet p { display:none; }
        .dash-add { height:36px; padding:0 12px; font-size:11px; }
        .dash-actions { gap:6px; }
        .dash-action { padding:10px 2px 8px; font-size:9.5px; border-radius:16px; }
        .dash-action span { width:34px; height:34px; border-radius:12px; }
        .dash-tiles { gap:8px; }
        .dash-tile { padding:12px; min-height:104px; border-radius:18px; }
        .dash-tile-top b { font-size:11px; }
        .dash-tile-ico { width:26px; height:26px; }
        .dash-card { padding:14px; }
        .dash-chart { gap:5px; height:104px; }
    }
    /* Tablets: four tiles across, cards side by side */
    @media (min-width:768px) {
        .dash-tiles { grid-template-columns:repeat(4, minmax(0,1fr)); }
        .dash-actions { grid-template-columns:repeat(4, minmax(0,1fr)); gap:10px; }
        .dash-action { flex-direction:row; justify-content:center; gap:10px; padding:12px; font-size:12px; }
    }
    @media (min-width:768px) and (max-width:1023px) {
        .dash-grid { grid-template-columns:repeat(2, minmax(0,1fr)); align-items:start; }
    }
    @media (min-width:1024px) {
        .dash-tile-val { font-size:clamp(20px, 1.9vw, 26px); }
        .dash-chart { height:150px; }
    }

    /* ═════ Overflow guard ═════ */
    .dash, .dash-side, .dash-list, .dash-top { grid-template-columns:minmax(0, 1fr); }
    .dash > *, .dash-card, .dash-row, .dash-tile, .dash-wallet { min-width:0; max-width:100%; }
    .dash-head h3, .dash-row-main b { color:var(--d-ink); }
    .dash-tile b, .dash-tile .dash-tile-val, .dash-wallet .dash-bal { color:#fff; }
</style>

<div class="dash">

    {{-- ═══════════ Wallet (compact) ═══════════ --}}
    <section class="dash-wallet">
        <div style="min-width:0">
            <small>{{ __('Wallet balance') }}</small>
            <div class="dash-bal dash-num" data-wallet-balance data-count-up>{{ $balance['formatted'] }}</div>
            <p>{{ __('Spend it on numbers and accounts.') }}</p>
        </div>
        <a href="{{ route('wallet.index') }}" class="dash-add">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            {{ __('Add funds') }}
        </a>
    </section>

    {{-- ═══════════ Quick actions ═══════════ --}}
    <nav class="dash-actions" aria-label="{{ __('Quick actions') }}">
        @foreach ([
            ['label' => __('Buy number'), 'route' => 'numbers.index', 'c' => 'var(--d-blue)',  'svg' => '<path d="M4 9h16M4 15h16M10 3 8 21M16 3l-2 18"/>'],
            ['label' => __('Buy logs'),   'route' => 'logs.index',    'c' => 'var(--d-pink)',  'svg' => '<path d="M6.5 8h11l1.2 10.4A2.3 2.3 0 0 1 16.4 21H7.6a2.3 2.3 0 0 1-2.3-2.6z"/><path d="M9.5 11a2.5 2.5 0 0 0 5 0"/>'],
            ['label' => __('Orders'),     'route' => 'orders.index',  'c' => 'var(--d-green)', 'svg' => '<path d="m12 3 8 4.5v9L12 21l-8-4.5v-9z"/><path d="m4 7.5 8 4.5 8-4.5M12 12v9"/>'],
            ['label' => __('Support'),    'route' => 'support.index', 'c' => 'var(--d-coral)', 'svg' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 0 1 4.5 1.5c0 1.5-2 2-2 3M12 17h.01"/>'],
        ] as $i => $a)
            <a href="{{ Route::has($a['route']) ? route($a['route']) : '#' }}" class="dash-action" style="--i: {{ $i }}">
                <span style="--c: {{ $a['c'] }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $a['svg'] !!}</svg></span>
                {{ $a['label'] }}
            </a>
        @endforeach
    </nav>

    {{-- ═══════════ Banners ═══════════ --}}
    @include('partials.banners', ['class' => ''])

    {{-- ═══════════ This week ═══════════ --}}
    <div class="dash-head">
        <div>
            <h3>{{ __('Your week') }}</h3>
            <p>{{ __('Spending, delivery and deposits — last 7 days') }}</p>
        </div>
        <a href="{{ route('orders.index') }}">{{ __('Orders') }}
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </a>
    </div>

    @php
        $tiles = [
            ['label' => __('Total spent'), 'value' => $spend['formatted'], 'sub' => $orders . ' ' . trans_choice('order|orders', $orders) . ' · ' . __('avg') . ' ' . $average['formatted'], 'c' => 'var(--d-pink)',
             'svg' => '<path d="M6 8h12l-1 12H7L6 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>'],
            ['label' => __('Delivered'), 'value' => $rate === null ? '—' : rtrim(rtrim(number_format($rate, 1), '0'), '.') . '%', 'sub' => $rate === null ? __('No numbers in 24h') : __('Codes received · 24h'), 'c' => 'var(--d-green)',
             'svg' => '<circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.8 2.8L16.5 9.5"/>'],
            ['label' => __('Accounts'), 'value' => number_format($accounts), 'sub' => __('bought this week'), 'c' => 'var(--d-blue)',
             'svg' => '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 13 9 5 9-5"/>'],
            ['label' => __('Deposited'), 'value' => $deposited['formatted'], 'sub' => __('funds added'), 'c' => 'var(--d-night)',
             'svg' => '<rect x="2.5" y="5.5" width="19" height="13" rx="2.5"/><path d="M2.5 10h19"/>'],
        ];
        $activePct = $ceiling > 0 ? min(100, round($active / $ceiling * 100)) : 0;
    @endphp

    <div class="dash-tiles">
        @foreach ($tiles as $i => $t)
            <div class="dash-tile" style="--c: {{ $t['c'] }}; --i: {{ $i }}">
                <div class="dash-tile-top">
                    <b>{{ $t['label'] }}</b>
                    <span class="dash-tile-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $t['svg'] !!}</svg></span>
                </div>
                <div class="dash-tile-val dash-num">{{ $t['value'] }}</div>
                <div class="dash-tile-sub">{{ $t['sub'] }}</div>
            </div>
        @endforeach

        <a href="{{ route('numbers.index') }}" class="dash-tile is-wide" style="--c: var(--d-coral); --i: 4">
            <span class="dash-tile-ico" style="width:42px;height:42px">
                <svg style="width:20px;height:20px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7.5V12l3 2"/></svg>
            </span>
            <div class="dash-wide-text">
                <b style="font-size:12px">{{ __('Waiting for a code') }}</b>
                <div class="dash-tile-sub" style="margin-top:2px">
                    {{ $active ? __(':n of :max numbers open', ['n' => $active, 'max' => $ceiling ?: '∞']) : __('No numbers waiting — buy one') }}
                </div>
                @if ($ceiling > 0)
                    <div class="dash-meter"><i style="width: {{ $activePct }}%"></i></div>
                @endif
            </div>
            <div class="dash-tile-val dash-num" style="font-size:26px">{{ $active }}</div>
        </a>
    </div>

    {{-- ═══════════ Main grid ═══════════ --}}
    <div class="dash-grid">
        <div class="dash-side">

            {{-- Live numbers --}}
            @if ($live->isNotEmpty())
                <section class="dash-card">
                    <div class="dash-head">
                        <div><h3>{{ __('Your numbers today') }}</h3><p>{{ __('Waiting and delivered in the last 24h') }}</p></div>
                        <a href="{{ route('numbers.index') }}">{{ __('Open') }}</a>
                    </div>
                    <div class="dash-list">
                        @foreach ($live as $n)
                            @php $done = $n['status'] === 'Completed'; @endphp
                            <a href="{{ route('numbers.index') }}" class="dash-row">
                                <span class="dash-dot" style="--c: {{ $done ? 'var(--d-green)' : 'var(--d-blue)' }}">
                                    @if ($done)
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
                                    @else
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7.5V12l3 2"/></svg>
                                    @endif
                                </span>
                                <div class="dash-row-main">
                                    <b>{{ $n['service'] ?? __('Number') }}</b>
                                    <small class="dash-num">{{ $n['number'] ?? '—' }}</small>
                                </div>
                                @if ($done && $n['code'])
                                    <span class="dash-code">{{ $n['code'] }}</span>
                                @else
                                    <span class="dash-pill {{ $done ? 'done' : 'wait' }}">{{ $done ? __('Done') : __('Waiting') }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Delivery chart --}}
            <section class="dash-card">
                <div class="dash-head">
                    <div><h3>{{ __('Delivery rate') }}</h3><p>{{ __('Share of numbers that received a code, per day') }}</p></div>
                </div>
                <div class="dash-chart" role="img" aria-label="{{ __('Delivery rate for the last 7 days') }}">
                    @foreach ($trend as $i => $v)
                        @php $c = $v >= 70 ? 'var(--d-green)' : ($v >= 40 ? '#f5a524' : ($v > 0 ? 'var(--d-coral)' : 'var(--d-soft)')); @endphp
                        <div class="dash-bar">
                            <em>{{ $v ? $v . '%' : '' }}</em>
                            <i style="height: {{ max(4, round($v / $trendMax * 100)) }}%; --c: {{ $c }}; --i: {{ $i }}"></i>
                            <span>{{ $days[$i] }}</span>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Recent activity --}}
            <section class="dash-card">
                <div class="dash-head">
                    <div><h3>{{ __('Recent activity') }}</h3><p>{{ __('Your latest wallet movements') }}</p></div>
                    <a href="{{ Route::has('transactions.index') ? route('transactions.index') : route('wallet.index') }}">{{ __('See all') }}</a>
                </div>
                <div class="dash-list">
                    @forelse ($ledger as $t)
                        @php
                            $credit = $t['amount'] >= 0;
                            [$label, $c, $icon] = match ($t['type']) {
                                'topup'    => [__('Wallet funded'), 'var(--d-green)',  '<path d="M12 5v14M5 12h14"/>'],
                                'purchase' => [__('Purchase'),      'var(--d-pink)',   '<path d="M6 8h12l-1 12H7L6 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>'],
                                'refund'   => [__('Refund'),        'var(--d-blue)',   '<path d="M3 7v6h6"/><path d="M3 13a9 9 0 1 0 3-7.7L3 8"/>'],
                                'reversal' => [__('Reversal'),      'var(--d-violet)', '<path d="M3 7v6h6"/><path d="M3 13a9 9 0 1 0 3-7.7L3 8"/>'],
                                default    => [__('Adjustment'),    'var(--d-coral)',  '<circle cx="12" cy="12" r="2.5"/>'],
                            };
                        @endphp
                        <div class="dash-row">
                            <span class="dash-dot" style="--c: {{ $c }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg></span>
                            <div class="dash-row-main">
                                <b>{{ $label }}</b>
                                <small>{{ \Illuminate\Support\Carbon::parse($t['at'])->diffForHumans() }}</small>
                            </div>
                            <span class="dash-amt dash-num {{ $credit ? 'in' : '' }}">{{ $t['formatted'] }}</span>
                        </div>
                    @empty
                        <div class="dash-empty">
                            <b>{{ __('Nothing here yet') }}</b>
                            <p>{{ __('Add funds to get started.') }}</p>
                            <a href="{{ route('wallet.index') }}" class="dash-btn">{{ __('Add funds') }}</a>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>

        <div class="dash-side">
            {{-- Top services --}}
            <section class="dash-card">
                <div class="dash-head">
                    <div><h3>{{ __('Your top services') }}</h3><p>{{ __('This past week') }}</p></div>
                </div>
                @php $ttop = max(1, $top->max('count') ?? 1); @endphp
                <div class="dash-top">
                    @forelse ($top as $i => $s)
                        <div>
                            <div class="dash-top-row">
                                <span>{{ $s['service'] ?? __('Service') }}</span>
                                <span class="dash-num">{{ $s['count'] }}× · {{ $s['spend']['formatted'] }}</span>
                            </div>
                            <div class="dash-track"><i style="width: {{ round($s['count'] / $ttop * 100) }}%; --c: {{ $palette[$i % count($palette)] }}; --i: {{ $i }}"></i></div>
                        </div>
                    @empty
                        <div class="dash-empty">
                            <b>{{ __('No favourites yet') }}</b>
                            <p>{{ __('Buy a number to see your top services here.') }}</p>
                            <a href="{{ route('numbers.index') }}" class="dash-btn">{{ __('Buy a number') }}</a>
                        </div>
                    @endforelse
                </div>
            </section>

            {{-- Depositor rank --}}
            @if ($rank['podium']->isNotEmpty())
                <section class="dash-card">
                    <div class="dash-head">
                        <div><h3>{{ __('Depositor rank') }}</h3><p>{{ __('Top depositors of all time') }}</p></div>
                    </div>

                    <div class="dash-rank-me">
                        <div>
                            <small>{{ $rank['position'] ? __('Your position') : __('Not ranked yet') }}</small>
                            <div class="dash-num" style="font-size:12px;opacity:.85;margin-top:2px">
                                {{ $rank['position'] ? __(':amt deposited', ['amt' => $rank['deposited']['formatted']]) : __('Deposit to join the board') }}
                            </div>
                        </div>
                        <b class="dash-num">{{ $rank['position'] ? '#' . $rank['position'] : '—' }}</b>
                    </div>

                    <div class="dash-list">
                        @foreach ($rank['podium'] as $r)
                            <div class="dash-row">
                                <span class="dash-medal" style="background: {{ $r['position'] === 1 ? '#f5a524' : ($r['position'] === 2 ? '#94a3b8' : '#c2410c') }}">{{ $r['position'] }}</span>
                                <div class="dash-row-main">
                                    <b style="{{ $r['is_you'] ? 'color:var(--d-blue)' : '' }}">{{ $r['is_you'] ? __('You') : $r['name'] }}</b>
                                </div>
                                <span class="dash-amt dash-num">{{ $r['deposited']['formatted'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </div>
</div>
@endsection