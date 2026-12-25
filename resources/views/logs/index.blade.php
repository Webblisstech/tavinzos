@extends('layouts.app')

@section('title', __('Buy Logs'))

@section('content')
@php
    $tones = ['#3b78f0', '#ea6fb4', '#57c25c', '#ec5c3d', '#8b5cf6', '#f5a524'];
    $mset = \Illuminate\Support\Facades\Cache::get('settings') ?: [];
    $mGroupUrl = trim((string) ($mset['support.group'] ?? ''));
    $mGroupLabel = trim((string) ($mset['support.group_label'] ?? '')) ?: __('Join our group');
    $productCount = collect($groups)->sum(fn ($g) => count($g['products']));
@endphp

<style>
    /* ── Logs store: self-contained, no Tailwind rebuild needed ───────── */
    .lg { --blue:#3b78f0; --blue-2:#2f62d8; --green:#57c25c; --amber:#f5a524; --coral:#ec5c3d;
          --ink:#0f172a; --muted:#64748b; --line:#e6e8ef; --card:#fff; --soft:#f4f6fb;
          --ease:cubic-bezier(.2,.7,.2,1); color:var(--ink); }
    .dark .lg { --ink:#e8eaf2; --muted:#9aa3b8; --line:#262c40; --card:#11182b; --soft:#161e33; }
    .lg, .lg * { box-sizing:border-box; }
    .lg[hidden], .lg [hidden] { display:none !important; }
    .lg-num { font-variant-numeric:tabular-nums; letter-spacing:-.02em; }

    /* Search */
    .lg-search { display:flex; align-items:center; gap:10px; height:50px; padding:0 16px; margin-bottom:12px;
                 border:1px solid var(--line); border-radius:18px; background:var(--card);
                 transition:border-color .2s, box-shadow .2s; }
    .lg-search:focus-within { border-color:var(--blue); box-shadow:0 0 0 4px rgba(59,120,240,.1); }
    .lg-search svg { color:var(--muted); flex-shrink:0; }
    .lg-search input { flex:1; min-width:0; height:100%; border:0; outline:0; background:transparent; padding:0;
                       font-size:16px; font-weight:500; color:var(--ink); box-shadow:none !important; }
    .lg-search input::placeholder { color:#a0a7b8; font-weight:400; }
    .lg-search small { flex-shrink:0; font-size:11px; font-weight:700; color:var(--muted); }

    /* Category chips: one swipeable row */
    .lg-cats { display:flex; gap:8px; overflow-x:auto; margin:0 -12px 16px; padding:2px 12px 4px; scrollbar-width:none; scroll-snap-type:x proximity; }
    .lg-cats::-webkit-scrollbar { display:none; }
    @media (min-width:640px) { .lg-cats { flex-wrap:wrap; overflow:visible; margin:0 0 16px; padding:0; } }
    .lg-cat { display:inline-flex; align-items:center; gap:8px; flex-shrink:0; height:38px; padding:0 14px 0 5px; scroll-snap-align:start;
              border:1px solid var(--line); border-radius:999px; background:var(--card); color:var(--ink);
              font-size:12px; font-weight:700; text-decoration:none; transition:transform .15s, border-color .2s; }
    .lg-cat:hover { border-color:var(--c); }
    .lg-cat:active { transform:scale(.96); }
    .lg-cat-ico { display:grid; place-items:center; width:28px; height:28px; border-radius:999px; background:var(--c); color:#fff; overflow:hidden; }
    .lg-cat-ico svg, .lg-cat-ico img { width:15px; height:15px; }

    /* Sections */
    .lg-list { display:grid; gap:20px; }
    .lg-section { scroll-margin-top:16px; }
    .lg-banner {
        position:relative; overflow:hidden; display:flex; align-items:center; gap:12px; margin-bottom:10px; padding:13px 14px;
        border-radius:18px; background:var(--c); color:#fff; box-shadow:0 14px 26px -18px var(--c);
    }
    .lg-banner::after { content:""; position:absolute; width:120px; height:120px; right:-30px; top:-60px; border-radius:999px; background:rgba(255,255,255,.14); }
    .lg-banner > * { position:relative; z-index:1; }
    .lg-banner-ico { display:grid; place-items:center; width:36px; height:36px; flex-shrink:0; border-radius:12px; background:rgba(255,255,255,.2); }
    .lg-banner-ico svg, .lg-banner-ico img { width:19px; height:19px; }
    .lg-banner h3 { flex:1; min-width:0; margin:0; font-size:14px; font-weight:800; letter-spacing:-.02em; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .lg-banner span.lg-count { padding:3px 10px; border-radius:999px; background:rgba(255,255,255,.22); font-size:11px; font-weight:800; }

    /* Product cards */
    .lg-products { display:grid; gap:8px; }
    @media (min-width:768px)  { .lg-products { grid-template-columns:repeat(2, minmax(0,1fr)); } }
    @media (min-width:1536px) { .lg-products { grid-template-columns:repeat(3, minmax(0,1fr)); } }
    .lg-card {
        display:flex; align-items:center; gap:12px; padding:12px; border-radius:18px; background:var(--card); border:1px solid var(--line);
        transition:transform .2s var(--ease), box-shadow .2s, border-color .2s;
        animation:lg-rise .4s var(--ease) backwards;
    }
    .lg-card:hover { transform:translateY(-1px); box-shadow:0 12px 24px -16px rgba(15,23,42,.3); border-color:color-mix(in srgb, var(--c) 40%, var(--line)); }
    .lg-thumb { position:relative; width:46px; height:46px; flex-shrink:0; }
    .lg-thumb > img:first-child, .lg-thumb > .lg-thumb-ico { width:100%; height:100%; border-radius:14px; object-fit:cover; }
    .lg-thumb-ico { display:grid; place-items:center; background:color-mix(in srgb, var(--c) 14%, transparent); color:var(--c); }
    .lg-thumb-ico svg, .lg-thumb-ico img { width:22px; height:22px; }
    .lg-flag { position:absolute; right:-4px; bottom:-4px; width:20px; height:15px; border-radius:3px; object-fit:cover; box-shadow:0 0 0 2px var(--card); }
    .lg-info { flex:1; min-width:0; }
    .lg-name { margin:0; font-size:13px; font-weight:700; line-height:1.3; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
    .lg-meta { display:flex; align-items:center; flex-wrap:wrap; gap:6px; margin-top:5px; }
    .lg-pill { display:inline-flex; align-items:center; gap:5px; padding:2px 8px; border-radius:999px; font-size:10.5px; font-weight:800; }
    .lg-pill i { width:6px; height:6px; border-radius:999px; background:currentColor; }
    .lg-pill.in   { background:rgba(87,194,92,.14); color:#15803d; }
    .lg-pill.pre  { background:rgba(245,165,36,.16); color:#b45309; }
    .lg-pill.out  { background:var(--soft); color:var(--muted); }
    .dark .lg-pill.in  { color:#4ade80; }
    .dark .lg-pill.pre { color:#fbbf24; }
    .lg-country { font-size:10.5px; color:var(--muted); }
    .lg-side { display:flex; flex-direction:column; align-items:flex-end; gap:6px; flex-shrink:0; }
    .lg-price { font-size:14px; font-weight:800; }
    .lg-buy {
        height:32px; padding:0 16px; border:0; border-radius:999px; background:var(--blue); color:#fff;
        font-size:11.5px; font-weight:800; cursor:pointer; box-shadow:0 8px 16px -8px rgba(59,120,240,.8);
        transition:background .2s, transform .15s;
    }
    .lg-buy:hover:not(:disabled) { background:var(--blue-2); }
    .lg-buy:active:not(:disabled) { transform:scale(.94); }
    .lg-buy.is-pre { background:var(--amber); box-shadow:0 8px 16px -8px rgba(245,165,36,.8); }
    .lg-buy:disabled { background:#b6bccb; box-shadow:none; cursor:not-allowed; }
    .dark .lg-buy:disabled { background:#2a3047; color:#8a92a8; }

    .lg-empty { padding:48px 20px; text-align:center; border-radius:20px; background:var(--card); border:1px dashed var(--line); }
    .lg-empty b { display:block; font-size:13.5px; }
    .lg-empty p { margin:4px 0 0; font-size:12px; color:var(--muted); }

    /* ── Modals (moved into <body> by the script) ── */
    .lg-modal { position:fixed; inset:0; z-index:200; display:flex; align-items:center; justify-content:center; padding:16px; }
    .lg-scrim { position:absolute; inset:0; background:rgba(10,14,30,.55); backdrop-filter:blur(4px); animation:lg-fade .2s ease-out; }
    .lg-sheet {
        position:relative; display:flex; flex-direction:column; width:100%; max-width:440px; max-height:calc(100dvh - 32px);
        border-radius:26px; background:var(--card); box-shadow:0 30px 70px -20px rgba(0,0,0,.45); overflow:hidden;
        animation:lg-pop .32s cubic-bezier(.2,.9,.3,1.2);
    }
    .lg-sheet-head { display:flex; align-items:flex-start; gap:12px; padding:18px 18px 14px; border-bottom:1px solid var(--line); }
    .lg-sheet-ico { display:grid; place-items:center; width:44px; height:44px; flex-shrink:0; border-radius:14px; overflow:hidden; background:var(--soft); color:var(--muted); font-size:12px; font-weight:800; }
    .lg-sheet-ico img { width:100%; height:100%; object-fit:cover; }
    .lg-sheet-head h3 { margin:0; font-size:15px; font-weight:800; line-height:1.3; word-break:break-word; }
    .lg-sheet-head p { display:flex; flex-wrap:wrap; align-items:center; gap:6px; margin:5px 0 0; }
    .lg-chip-price { padding:2px 9px; border-radius:999px; background:rgba(59,120,240,.12); color:var(--blue); font-size:11.5px; font-weight:800; }
    .lg-close { display:grid; place-items:center; width:34px; height:34px; flex-shrink:0; border:1px solid var(--line); border-radius:999px; background:var(--card); color:var(--muted); cursor:pointer; }
    .lg-close:hover { background:var(--soft); }
    .lg-sheet-body { flex:1; overflow-y:auto; padding:16px 18px; }
    .lg-sheet-foot { padding:14px 18px 18px; border-top:1px solid var(--line); }

    .lg-note { margin:0 0 14px; padding:12px; border-radius:14px; background:var(--soft); font-size:12px; line-height:1.55; color:var(--muted); white-space:pre-line; word-break:break-word; }
    .lg-label { display:flex; align-items:center; justify-content:space-between; margin:0 0 8px; font-size:11px; font-weight:800; letter-spacing:.1em; text-transform:uppercase; color:var(--muted); }
    .lg-label span { letter-spacing:0; text-transform:none; font-weight:600; }

    .lg-seg { display:grid; grid-template-columns:1fr 1fr; gap:4px; padding:4px; margin-bottom:14px; border-radius:14px; background:var(--soft); }
    .lg-seg button { height:36px; border:0; border-radius:11px; background:transparent; color:var(--muted); font-size:12px; font-weight:700; cursor:pointer; transition:background .2s, color .2s, box-shadow .2s; }
    .lg-seg button.is-on { background:var(--card); color:var(--ink); box-shadow:0 4px 12px -6px rgba(15,23,42,.25); }

    .lg-stepper { display:flex; align-items:center; gap:8px; }
    .lg-stepper button { display:grid; place-items:center; width:48px; height:48px; flex-shrink:0; border:1px solid var(--line); border-radius:16px;
                         background:var(--card); color:var(--ink); font-size:20px; font-weight:700; cursor:pointer; transition:background .2s, transform .15s; }
    .lg-stepper button:hover { background:var(--soft); }
    .lg-stepper button:active { transform:scale(.92); }
    .lg-stepper input { flex:1; min-width:0; height:48px; border:1px solid var(--line); border-radius:16px; background:var(--card); color:var(--ink);
                        text-align:center; font-size:18px; font-weight:800; font-variant-numeric:tabular-nums; outline:0; box-shadow:none !important; }
    .lg-stepper input:focus { border-color:var(--blue); }

    .lg-deliv { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-top:16px; }
    .lg-deliv label { position:relative; cursor:pointer; }
    .lg-deliv input { position:absolute; opacity:0; pointer-events:none; }
    .lg-deliv span { display:flex; align-items:center; justify-content:center; gap:7px; height:46px; border:1.5px solid var(--line); border-radius:14px;
                     font-size:12px; font-weight:700; transition:border-color .2s, background .2s, color .2s; }
    .lg-deliv svg { width:16px; height:16px; }
    .lg-deliv input:checked + span { border-color:var(--blue); background:rgba(59,120,240,.08); color:var(--blue); }

    .lg-rows { display:grid; gap:6px; max-height:280px; overflow-y:auto; padding-right:2px; }
    .lg-row { display:flex; align-items:center; gap:10px; min-width:0; padding:10px; border:1.5px solid var(--line); border-radius:14px; cursor:pointer;
              transition:border-color .2s, background .2s; }
    .lg-row.is-on { border-color:var(--blue); background:rgba(59,120,240,.07); }
    .lg-row.is-off { opacity:.45; }
    .lg-row input { position:absolute; opacity:0; pointer-events:none; }
    .lg-check { display:grid; place-items:center; width:22px; height:22px; flex-shrink:0; border-radius:7px; border:2px solid #c9cee0; background:var(--card); transition:background .2s, border-color .2s; }
    .lg-check svg { width:12px; height:12px; color:#fff; opacity:0; transform:scale(.4); transition:opacity .2s, transform .25s cubic-bezier(.3,1.6,.5,1); }
    .lg-row.is-on .lg-check { background:var(--blue); border-color:var(--blue); }
    .lg-row.is-on .lg-check svg { opacity:1; transform:none; }
    .lg-row-text { flex:1; min-width:0; }
    .lg-row-text b { display:block; font-size:12.5px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .lg-row-text small { display:block; font-size:11px; color:var(--muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .lg-peek { flex-shrink:0; padding:6px 10px; border:1px solid var(--line); border-radius:999px; font-size:11px; font-weight:700; color:var(--ink); text-decoration:none; }
    .lg-peek:hover { background:var(--soft); }
    .lg-info-msg { padding:24px 8px; text-align:center; font-size:12px; color:var(--muted); }
    .lg-info-msg.bad { color:var(--coral); }

    .lg-error { margin-top:14px; padding:11px 12px; border-radius:14px; background:rgba(236,92,61,.1); color:#c2410c; font-size:12px; font-weight:600; text-align:center; }
    .dark .lg-error { color:#fdba74; }
    .lg-total { display:flex; align-items:baseline; justify-content:space-between; margin-bottom:12px; }
    .lg-total span { font-size:12.5px; font-weight:700; color:var(--muted); }
    .lg-total b { font-size:20px; font-weight:800; }
    .lg-cta { display:flex; align-items:center; justify-content:center; gap:8px; width:100%; height:50px; border:0; border-radius:999px;
              background:var(--blue); color:#fff; font-size:14px; font-weight:800; cursor:pointer;
              box-shadow:0 14px 28px -14px rgba(59,120,240,.85); transition:background .2s, transform .15s; }
    .lg-cta:hover:not(:disabled) { background:var(--blue-2); }
    .lg-cta:active:not(:disabled) { transform:scale(.98); }
    .lg-cta:disabled { background:#b6bccb; box-shadow:none; cursor:not-allowed; }
    .dark .lg-cta:disabled { background:#2a3047; color:#8a92a8; }
    .lg-cta.is-busy::before { content:""; width:16px; height:16px; border-radius:999px; border:2.5px solid rgba(255,255,255,.4); border-top-color:#fff; animation:lg-spin .7s linear infinite; }
    .lg-ghost { display:flex; align-items:center; justify-content:center; gap:6px; flex:1; height:46px; border:1px solid var(--line); border-radius:999px;
                background:var(--card); color:var(--ink); font-size:12.5px; font-weight:700; cursor:pointer; text-decoration:none; }
    .lg-ghost:hover { background:var(--soft); }
    .lg-primary { display:flex; align-items:center; justify-content:center; gap:6px; flex:1; height:46px; border-radius:999px; background:var(--blue); color:#fff !important;
                  font-size:12.5px; font-weight:800; text-decoration:none; }
    .lg-green { display:flex; align-items:center; justify-content:center; gap:8px; width:100%; height:46px; margin-top:8px; border-radius:999px; background:#22c55e;
                color:#fff !important; font-size:12.5px; font-weight:800; text-decoration:none; }

    /* Receipt */
    .lg-success { display:grid; place-items:center; width:44px; height:44px; flex-shrink:0; border-radius:999px; background:var(--green); color:#fff;
                  box-shadow:0 10px 20px -10px rgba(87,194,92,.9); animation:lg-pop .45s cubic-bezier(.3,1.6,.5,1); }
    .lg-acc { border:1px solid var(--line); border-radius:16px; overflow:hidden; }
    .lg-acc + .lg-acc { margin-top:8px; }
    .lg-acc-head { display:flex; align-items:center; justify-content:space-between; padding:8px 12px; background:var(--soft); }
    .lg-acc-head span { font-size:10.5px; font-weight:800; letter-spacing:.1em; color:var(--muted); }
    .lg-acc-head button { padding:4px 10px; border:0; border-radius:999px; background:rgba(59,120,240,.12); color:var(--blue); font-size:11px; font-weight:800; cursor:pointer; }
    .lg-acc pre { margin:0; max-height:160px; overflow:auto; padding:10px 12px; font-family:ui-monospace,SFMono-Regular,Menlo,monospace; font-size:12px; line-height:1.55;
                  white-space:pre-wrap; word-break:break-all; color:var(--ink); }
    .lg-file { padding:22px 16px; border-radius:18px; background:var(--soft); text-align:center; }
    .lg-file b { display:block; font-size:13.5px; }
    .lg-file p { margin:4px 0 14px; font-size:12px; color:var(--muted); }

    .lg-toast { position:fixed; left:50%; bottom:110px; z-index:210; transform:translateX(-50%); max-width:calc(100% - 32px); padding:11px 16px; border-radius:16px;
                background:#0f172a; color:#fff; font-size:12.5px; font-weight:700; box-shadow:0 18px 40px -12px rgba(0,0,0,.4); animation:lg-pop .25s ease-out; }
    .lg-toast.is-error { background:var(--coral); }

    @keyframes lg-rise { from { opacity:0; transform:translateY(10px); } to { opacity:1; transform:none; } }
    @keyframes lg-fade { from { opacity:0; } }
    @keyframes lg-pop  { from { opacity:0; transform:translateY(10px) scale(.94); } }
    @keyframes lg-spin { to { transform:rotate(360deg); } }
    @media (prefers-reduced-motion: reduce) { .lg *, .lg-modal * { animation:none !important; } }

    /* ═════ Responsive tuning ═════ */
    .lg { min-width:0; }
    .lg-info { overflow:hidden; }
    @media (max-width:374px) {
        .lg-card { gap:10px; padding:10px; border-radius:16px; }
        .lg-thumb { width:40px; height:40px; }
        .lg-name { font-size:12px; }
        .lg-price { font-size:12.5px; }
        .lg-buy { height:30px; padding:0 12px; font-size:11px; }
        .lg-banner { padding:11px 12px; }
        .lg-banner h3 { font-size:13px; }
        .lg-cats { margin:0 -10px 14px; padding:2px 10px 4px; }
        .lg-sheet-head, .lg-sheet-body, .lg-sheet-foot { padding-left:14px; padding-right:14px; }
        .lg-deliv span { font-size:11px; gap:5px; }
        .lg-stepper button { width:44px; height:44px; }
    }
    /* Tablets and up: cards get a little more air */
    @media (min-width:768px) { .lg-card { padding:14px; } .lg-list { gap:26px; } }
    /* Short screens (landscape phones): pop-ups use the full height */
    @media (max-height:560px) { .lg-modal { padding:8px; } .lg-sheet { max-height:calc(100dvh - 16px); border-radius:20px; } }

    /* ═════ Overflow guard: grids never grow wider than the screen ═════ */
    .lg-list, .lg-products { grid-template-columns:minmax(0, 1fr); }
    @media (min-width:768px)  { .lg-products { grid-template-columns:repeat(2, minmax(0,1fr)); } }
    @media (min-width:1536px) { .lg-products { grid-template-columns:repeat(3, minmax(0,1fr)); } }
    .lg-section, .lg-card, .lg-banner, .lg-info, .lg-search { min-width:0; max-width:100%; }
    .lg-banner h3, .lg-banner .lg-count, .lg-banner-ico { color:#fff !important; }
    .lg-name { color:var(--ink); word-break:break-word; }
    .lg-cat { max-width:80vw; }
    .lg-cat { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
</style>

<div class="lg">
    @include('partials.banners', ['class' => 'mb-4'])

    {{-- Search --}}
    <label for="product-search" class="sr-only">{{ __('Search products') }}</label>
    <div class="lg-search">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/></svg>
        <input id="product-search" type="search" autocomplete="off" placeholder="{{ __('Search :n products…', ['n' => number_format($productCount)]) }}">
    </div>

    {{-- Category jump chips --}}
    @if (count($groups) > 1)
        <nav class="lg-cats" aria-label="{{ __('Categories') }}">
            @foreach ($groups as $g)
                <a href="#cat-{{ Str::slug($g['name']) }}" class="lg-cat" style="--c: {{ $tones[$loop->index % count($tones)] }}">
                    <span class="lg-cat-ico">@include('partials.brand-icon', ['icon' => $g['icon'] ?? '', 'class' => 'h-4 w-4'])</span>
                    {{ $g['name'] }}
                </a>
            @endforeach
        </nav>
    @endif

    {{-- Sections --}}
    <div id="product-list" class="lg-list">
        @forelse ($groups as $g)
            @php $tone = $tones[$loop->index % count($tones)]; @endphp
            <section data-group id="cat-{{ Str::slug($g['name']) }}" class="lg-section" style="--c: {{ $tone }}">
                <div class="lg-banner">
                    <span class="lg-banner-ico">@include('partials.brand-icon', ['icon' => $g['icon'] ?? '', 'class' => 'h-[18px] w-[18px]'])</span>
                    <h3>{{ $g['name'] }}</h3>
                    <span class="lg-count">{{ count($g['products']) }}</span>
                </div>

                <div class="lg-products">
                    @foreach ($g['products'] as $p)
                        @php
                            $pre  = $p['pre_order'] && $p['stock'] === 0;
                            $out  = ! $p['pre_order'] && $p['stock'] === 0;
                        @endphp
                        <article class="lg-card" data-name="{{ Str::lower($p['name']) }}"
                                 style="animation-delay: {{ min($loop->index * 30, 300) }}ms">
                            <span class="lg-thumb">
                                @if (! empty($p['image']))
                                    <img src="{{ $p['image'] }}" alt="" loading="lazy">
                                @else
                                    <span class="lg-thumb-ico">@include('partials.brand-icon', ['icon' => $p['icon'] ?? '', 'class' => 'h-6 w-6'])</span>
                                @endif
                                @if ($p['flag'])
                                    <img class="lg-flag" src="https://flagcdn.com/w40/{{ $p['flag'] }}.png" alt="" loading="lazy">
                                @endif
                            </span>

                            <div class="lg-info">
                                <p class="lg-name">{{ $p['name'] }}</p>
                                <div class="lg-meta">
                                    @if ($pre)
                                        <span class="lg-pill pre"><i></i>{{ __('Pre-order') }}</span>
                                    @elseif ($out)
                                        <span class="lg-pill out">{{ __('Sold out') }}</span>
                                    @else
                                        <span class="lg-pill in"><i></i>{{ number_format($p['stock']) }} {{ __('in stock') }}</span>
                                    @endif
                                    @if ($p['country'])
                                        <span class="lg-country">{{ $p['country'] }}</span>
                                    @endif
                                </div>
                            </div>

                            <div class="lg-side">
                                <span class="lg-price lg-num">{{ $p['price']['formatted'] }}</span>
                                <button type="button" class="lg-buy {{ $pre ? 'is-pre' : '' }}" data-buy="{{ $p['slug'] }}" @disabled($out)>
                                    {{ $pre ? __('Pre-order') : ($out ? __('Sold out') : __('Buy')) }}
                                </button>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @empty
            <div class="lg-empty">
                <b>{{ __('Nothing listed yet') }}</b>
                <p>{{ __('Check back soon — stock is added regularly.') }}</p>
            </div>
        @endforelse

        <div id="no-match" class="lg-empty" hidden>
            <b>{{ __('No products match your search') }}</b>
            <p>{{ __('Try a shorter word, like the platform name.') }}</p>
        </div>
    </div>
</div>

{{-- ═══════════════ Buy modal ═══════════════ --}}
<div id="modal" class="lg lg-modal" hidden>
    <div class="lg-scrim" id="modal-scrim"></div>
    <div class="lg-sheet" role="dialog" aria-modal="true" aria-labelledby="m-name">
        <div class="lg-sheet-head">
            <span id="m-flag" class="lg-sheet-ico"></span>
            <div style="min-width:0;flex:1">
                <h3 id="m-name"></h3>
                <p><span id="m-price" class="lg-chip-price lg-num"></span><span id="m-stock" class="lg-pill in"></span></p>
            </div>
            <button type="button" id="m-close" class="lg-close" aria-label="{{ __('Close') }}">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <div class="lg-sheet-body">
            <p id="m-instructions" class="lg-note" hidden></p>

            <div id="m-mode" class="lg-seg" hidden>
                <button type="button" data-mode="select" class="mode-btn">{{ __('Pick accounts') }}</button>
                <button type="button" data-mode="quantity" class="mode-btn">{{ __('Just a quantity') }}</button>
            </div>

            <div id="m-previews" hidden>
                <p class="lg-label">{{ __('Choose accounts') }} <span id="m-preview-hint"></span></p>
                <div id="m-preview-list" class="lg-rows"></div>
            </div>

            <div id="m-qty-block">
                <p class="lg-label">{{ __('Quantity') }} <span id="m-max"></span></p>
                <div class="lg-stepper">
                    <button type="button" id="m-minus" aria-label="{{ __('Less') }}">−</button>
                    <input id="m-qty" type="number" min="1" value="1" inputmode="numeric">
                    <button type="button" id="m-plus" aria-label="{{ __('More') }}">+</button>
                </div>
            </div>

            <div class="lg-deliv">
                <label>
                    <input type="radio" name="m-delivery" value="screen" checked>
                    <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6.5" y="2.5" width="11" height="19" rx="2.5"/><path d="M10.5 18.5h3"/></svg>{{ __('Show on screen') }}</span>
                </label>
                <label>
                    <input type="radio" name="m-delivery" value="file">
                    <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4M5 21h14"/></svg>{{ __('Download file') }}</span>
                </label>
            </div>

            <p id="m-error" class="lg-error" hidden></p>
        </div>

        <div class="lg-sheet-foot">
            <div class="lg-total"><span>{{ __('Total') }}</span><b id="m-total" class="lg-num"></b></div>
            <button type="button" id="m-buy" class="lg-cta"></button>
        </div>
    </div>
</div>

{{-- ═══════════════ Preview picker ═══════════════ --}}
<div id="picker" class="lg lg-modal" hidden>
    <div class="lg-scrim" id="picker-scrim"></div>
    <div class="lg-sheet" role="dialog" aria-modal="true" aria-labelledby="pk-name">
        <div class="lg-sheet-head">
            <div style="min-width:0;flex:1">
                <h3 id="pk-name"></h3>
                <p style="font-size:11.5px;color:var(--muted)">{{ __('Open a profile to preview it, then tick the ones you want.') }}</p>
            </div>
            <button type="button" id="pk-close" class="lg-close" aria-label="{{ __('Close') }}">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <div class="lg-sheet-body">
            <div id="pk-list" class="lg-rows" style="max-height:none"></div>
        </div>

        <div class="lg-sheet-foot">
            <div class="lg-total"><span><b id="pk-count" style="font-size:13px;color:var(--ink)">0</b> {{ __('selected') }} <span id="pk-max"></span></span><b id="pk-total" class="lg-num"></b></div>
            <div class="lg-deliv" style="margin:0 0 12px">
                <label>
                    <input type="radio" name="pk-delivery" value="screen" checked>
                    <span>{{ __('On screen') }}</span>
                </label>
                <label>
                    <input type="radio" name="pk-delivery" value="file">
                    <span>{{ __('Download') }}</span>
                </label>
            </div>
            <p id="pk-error" class="lg-error" style="margin:0 0 12px" hidden></p>
            <button type="button" id="pk-buy" class="lg-cta" disabled>{{ __('Select accounts') }}</button>
        </div>
    </div>
</div>

{{-- ═══════════════ Receipt ═══════════════ --}}
<div id="receipt" class="lg lg-modal" hidden>
    <div class="lg-scrim" id="receipt-scrim"></div>
    <div class="lg-sheet" role="dialog" aria-modal="true" aria-labelledby="r-title" style="max-width:500px">
        <div class="lg-sheet-head" style="align-items:center">
            <span class="lg-success">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
            </span>
            <div style="min-width:0;flex:1">
                <h3 id="r-title">{{ __('Order delivered') }}</h3>
                <p id="r-sub" style="font-size:12px;color:var(--muted)"></p>
            </div>
            <button type="button" id="r-close" class="lg-close" aria-label="{{ __('Close') }}">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <div class="lg-sheet-body">
            <div id="r-items"></div>
            <div id="r-file" class="lg-file" hidden>
                <b>{{ __('Your accounts are ready') }}</b>
                <p>{{ __('Kept in your orders — download again anytime.') }}</p>
                <div style="display:flex;gap:8px">
                    <a id="r-download" href="#" class="lg-ghost">{{ __('.txt file') }}</a>
                    <a id="r-download-pdf" href="#" class="lg-primary">{{ __('PDF') }}</a>
                </div>
            </div>
        </div>

        <div class="lg-sheet-foot">
            <div style="display:flex;gap:8px">
                <button type="button" id="r-copy-all" class="lg-ghost">{{ __('Copy all') }}</button>
                <a id="r-orders" href="{{ Route::has('orders.index') ? route('orders.index', ['tab' => 'accounts']) : '#' }}" class="lg-primary">{{ __('My orders') }}</a>
            </div>
            @if ($mGroupUrl !== '')
                <a href="{{ $mGroupUrl }}" target="_blank" rel="noopener" class="lg-green">{{ $mGroupLabel }}</a>
            @endif
        </div>
    </div>
</div>

<div id="toast" class="lg lg-toast" role="status" aria-live="polite" hidden></div>
@endsection

@push('scripts')
<script>
    window.LOGS = {
        products: @json(collect($groups)->flatMap(fn ($g) => $g['products'])->values()),
        routes: {
            show:     @json(url('/services/item')),
            items:    @json(url('/services/item')),
            purchase: @json(route('logs.store')),
            download: @json(url('/services/download')),
        },
    };
</script>
@verbatim
<script>
(function () {
    const cfg  = window.LOGS;
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const $    = (id) => document.getElementById(id);
    const show = (node, on) => { if (node) node.hidden = !on; };
    const CHECK = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>';

    // Overlays live in <body>: inside the scrolling page iOS would trap them
    // under the bottom nav.
    ['modal', 'picker', 'receipt', 'toast'].forEach((id) => { const n = $(id); if (n) document.body.appendChild(n); });

    function el(tag, cls, text) {
        const node = document.createElement(tag);
        if (cls) node.className = cls;
        if (text != null) node.textContent = text;
        return node;
    }

    const bySlug = new Map((cfg.products || []).map((p) => [p.slug, p]));
    const money  = (p, n) => p.price.formatted.replace(/[\d.,]+/, (p.price.amount * n).toLocaleString());
    const ceilingOf = (p) => (p.pre_order && p.stock === 0 ? p.max : Math.min(p.max, p.stock));

    async function api(url, options = {}) {
        const res = await fetch(url, {
            headers: {
                'Accept': 'application/json', 'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest',
            },
            ...options,
        });
        let body = {};
        try { body = await res.json(); } catch (e) {}
        if (!(res.ok && body.success !== false) && !body.message) {
            body.message = res.status === 419 ? 'Your session expired. Reload and try again.'
                : res.status === 429 ? 'A purchase is already being processed. Please wait a moment.'
                : 'Request failed. Try again.';
        }
        return { ok: res.ok && body.success !== false, status: res.status, body };
    }

    /* One id per order. It is kept only while we do not know what happened
       (no connection, server error), so trying again can never buy twice. */
    let attempt = null;
    async function buyOnce(payload) {
        const same = JSON.stringify(payload);
        if (!attempt || attempt.same !== same) {
            const a = crypto.getRandomValues(new Uint8Array(16));
            attempt = { same, id: Array.from(a, (x) => x.toString(16).padStart(2, '0')).join(''), again: false };
        }
        const mine = attempt;
        const res = await api(cfg.routes.purchase, { method: 'POST', body: JSON.stringify({ ...payload, request_id: mine.id, again: mine.again }) });
        if (res.status >= 500) { res.body.message = 'We could not confirm this order. Tap Buy to check again; you will not be charged twice.'; return res; }
        if (res.body.code === 'IN_PROGRESS' || res.body.code === 'CHECKING') return res;   // the first tap is still running: keep its id
        attempt = null;
        // Bought the same thing a moment ago: the next tap means "yes, another one".
        if (res.body.code === 'DUPLICATE') buyOnceAgain(same);
        return res;
    }
    function buyOnceAgain(same) {
        const a = crypto.getRandomValues(new Uint8Array(16));
        attempt = { same, id: Array.from(a, (x) => x.toString(16).padStart(2, '0')).join(''), again: true };
    }
    const priceOf = (p, n) => Math.round(p.price.amount * n * 100) / 100;

    let toastTimer;
    function toast(msg, tone = 'ok') {
        const t = $('toast');
        t.textContent = msg;
        t.className = 'lg lg-toast' + (tone === 'error' ? ' is-error' : '');
        show(t, true);
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => show(t, false), 3600);
    }

    function setBalance(m) {
        if (!m) return;
        document.querySelectorAll('#wallet-balance, [data-wallet-balance]').forEach((n) => { n.textContent = m.formatted; });
    }

    function lockScroll(on) { document.body.style.overflow = on ? 'hidden' : ''; }

    /* ── Search ─────────────────────────────────────────────────── */
    const search = $('product-search');
    if (search) {
        search.addEventListener('input', () => {
            const q = search.value.trim().toLowerCase();
            let total = 0;
            document.querySelectorAll('#product-list [data-group]').forEach((section) => {
                let shown = 0;
                section.querySelectorAll('article[data-name]').forEach((card) => {
                    const on = !q || card.dataset.name.includes(q);
                    card.style.display = on ? '' : 'none';
                    if (on) {
                        card.style.animation = 'none'; void card.offsetWidth; card.style.animation = '';
                        card.style.animationDelay = Math.min(shown * 25, 250) + 'ms';
                        shown++;
                    }
                });
                section.style.display = shown ? '' : 'none';
                total += shown;
            });
            show($('no-match'), total === 0);
        });
    }

    /* ── Selectable account rows (shared by modal + picker) ─────── */
    function renderRows(box, items, selected, max, onChange) {
        box.replaceChildren();
        const rows = [];
        items.forEach((it) => {
            const row = el('label', 'lg-row');
            const cb = document.createElement('input');
            cb.type = 'checkbox';
            const tick = el('span', 'lg-check'); tick.innerHTML = CHECK;
            const text = el('span', 'lg-row-text');
            text.append(el('b', null, it.label || 'Account'));
            if (it.preview) text.append(el('small', null, it.preview.replace(/^https?:\/\//, '')));
            row.append(cb, tick, text);

            if (it.preview) {
                const a = el('a', 'lg-peek', 'Preview ↗');
                a.href = it.preview; a.target = '_blank'; a.rel = 'noopener noreferrer';
                a.addEventListener('click', (e) => e.stopPropagation());
                row.append(a);
            }

            cb.addEventListener('change', () => {
                if (cb.checked && selected.size >= max) {
                    cb.checked = false;
                    toast('You can pick up to ' + max + ' per order', 'error');
                    return;
                }
                cb.checked ? selected.add(it.token) : selected.delete(it.token);
                row.classList.toggle('is-on', cb.checked);
                // At the cap, fade the rest so the limit is obvious.
                rows.forEach((r) => r.row.classList.toggle('is-off', selected.size >= max && !r.cb.checked));
                onChange();
            });
            rows.push({ row, cb });
            box.append(row);
        });
    }

    async function loadRows(box, product, selected, onChange, hintEl) {
        box.innerHTML = '<p class="lg-info-msg">Loading accounts…</p>';
        if (hintEl) hintEl.textContent = '';
        let res;
        try { res = await api(cfg.routes.items + '/' + encodeURIComponent(product.slug) + '/list'); }
        catch (e) { box.innerHTML = '<p class="lg-info-msg bad">Could not load accounts.</p>'; return; }
        if (!res.ok) { box.replaceChildren(el('p', 'lg-info-msg bad', res.body.message || 'Unavailable')); return; }

        const items = res.body.data.items || [];
        if (!items.length) { box.innerHTML = '<p class="lg-info-msg">No accounts available right now.</p>'; return; }

        const max = Math.max(1, Number(res.body.data.max || product.max || items.length));
        if (hintEl) hintEl.textContent = items.length + ' available · up to ' + max;
        renderRows(box, items, selected, max, onChange);
    }

    /* ── Buy modal ──────────────────────────────────────────────── */
    let current = null;
    const modalTokens = new Set();
    let buyMode = 'quantity';
    let buying = false;

    function setMode(mode) {
        buyMode = mode;
        document.querySelectorAll('#modal .mode-btn').forEach((b) => b.classList.toggle('is-on', b.dataset.mode === mode));
        show($('m-previews'), mode === 'select');
        show($('m-qty-block'), mode === 'quantity');
        if (mode === 'quantity' && current) {
            const c = ceilingOf(current);
            $('m-qty').max = c;
            if ((parseInt($('m-qty').value, 10) || 1) > c) $('m-qty').value = c;
            $('m-max').textContent = 'Max ' + c;
        }
        recalc();
    }
    document.querySelectorAll('#modal .mode-btn').forEach((b) => b.addEventListener('click', () => setMode(b.dataset.mode)));

    function openModal(slug) {
        const p = bySlug.get(slug);
        if (!p) return;
        current = p;
        modalTokens.clear();

        $('m-name').textContent = p.name;
        $('m-price').textContent = p.price.formatted + ' each';

        const st = $('m-stock');
        if (p.pre_order && p.stock === 0) { st.textContent = 'Pre-order'; st.className = 'lg-pill pre'; }
        else { st.textContent = p.stock.toLocaleString() + ' in stock'; st.className = 'lg-pill in'; }

        const fs = $('m-flag');
        fs.replaceChildren();
        if (p.image || p.flag) {
            const img = document.createElement('img');
            img.src = p.image || ('https://flagcdn.com/w80/' + p.flag + '.png');
            img.alt = '';
            fs.append(img);
        } else {
            fs.textContent = (p.category || p.name || '?').slice(0, 2).toUpperCase();
        }

        $('m-instructions').textContent = p.instructions || '';
        show($('m-instructions'), !!p.instructions);

        const c = ceilingOf(p);
        $('m-qty').max = c;
        $('m-qty').value = 1;
        $('m-max').textContent = 'Max ' + c;
        show($('m-error'), false);

        if (p.has_previews) {
            show($('m-mode'), true);
            setMode('select');
            loadRows($('m-preview-list'), p, modalTokens, recalc, $('m-preview-hint'));
        } else {
            show($('m-mode'), false);
            show($('m-previews'), false);
            show($('m-qty-block'), true);
            buyMode = 'quantity';
        }

        recalc();
        show($('modal'), true);
        lockScroll(true);
    }

    function closeModal() { if (buying) return; show($('modal'), false); lockScroll(false); }

    function recalc() {
        if (!current) return;
        const btn = $('m-buy');
        let q;
        if (buyMode === 'select') {
            q = modalTokens.size;
            btn.disabled = q === 0 || buying;
            btn.textContent = q === 0 ? 'Select accounts' : 'Buy ' + q + (q > 1 ? ' accounts' : ' account');
        } else {
            const c = ceilingOf(current);
            q = parseInt($('m-qty').value, 10);
            if (isNaN(q) || q < 1) q = 1;
            if (q > c) q = c;
            $('m-qty').value = q;
            btn.disabled = buying || c < 1;
            btn.textContent = current.pre_order && current.stock === 0 ? 'Pre-order ' + q : 'Buy ' + q + (q > 1 ? ' accounts' : ' account');
        }
        if (buying) btn.textContent = 'Processing…';
        $('m-total').textContent = money(current, q);
    }

    document.querySelectorAll('[data-buy]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const p = bySlug.get(btn.dataset.buy);
            if (p && p.previewable) openPicker(p);
            else openModal(btn.dataset.buy);
        });
    });
    $('m-close').addEventListener('click', closeModal);
    $('modal-scrim').addEventListener('click', closeModal);
    $('m-minus').addEventListener('click', () => { $('m-qty').value = Math.max(1, (parseInt($('m-qty').value, 10) || 1) - 1); recalc(); });
    $('m-plus').addEventListener('click',  () => { $('m-qty').value = (parseInt($('m-qty').value, 10) || 1) + 1; recalc(); });
    $('m-qty').addEventListener('input', recalc);

    $('m-buy').addEventListener('click', async () => {
        // One purchase at a time from this page, however fast the taps.
        if (!current || buying) return;
        if (buyMode === 'select' && modalTokens.size === 0) {
            $('m-error').textContent = 'Select at least one account, or switch to Just a quantity.';
            return show($('m-error'), true);
        }

        const delivery = document.querySelector('input[name="m-delivery"]:checked').value;
        const payload = buyMode === 'select'
            ? { slug: current.slug, tokens: [...modalTokens], delivery, expected: priceOf(current, modalTokens.size) }
            : { slug: current.slug, quantity: parseInt($('m-qty').value, 10) || 1, delivery, expected: priceOf(current, parseInt($('m-qty').value, 10) || 1) };

        buying = true;
        $('m-buy').classList.add('is-busy');
        show($('m-error'), false);
        recalc();

        let res = null;
        try { res = await buyOnce(payload); }
        catch (e) { /* handled below */ }
        finally { buying = false; $('m-buy').classList.remove('is-busy'); recalc(); }

        if (!res) { $('m-error').textContent = 'No connection. Tap Buy to try again; you will not be charged twice.'; return show($('m-error'), true); }
        if (!res.ok) { $('m-error').textContent = res.body.message || 'Purchase failed.'; return show($('m-error'), true); }

        setBalance(res.body.data.balance);
        show($('modal'), false);
        openReceipt(res.body.data, delivery);
    });

    /* ── Preview picker ─────────────────────────────────────────── */
    let pkProduct = null;
    const pkSelected = new Set();
    let pkBuying = false;

    function refreshPicker() {
        const n = pkSelected.size;
        $('pk-count').textContent = n;
        $('pk-total').textContent = pkProduct ? money(pkProduct, n) : '';
        $('pk-buy').disabled = n === 0 || pkBuying;
        $('pk-buy').textContent = pkBuying ? 'Processing…' : (n === 0 ? 'Select accounts' : 'Buy ' + n + (n > 1 ? ' accounts' : ' account'));
    }

    function openPicker(product) {
        pkProduct = product;
        pkSelected.clear();
        $('pk-name').textContent = product.name;
        $('pk-max').textContent = product.max ? '· max ' + product.max : '';
        show($('pk-error'), false);
        refreshPicker();
        show($('picker'), true);
        lockScroll(true);
        loadRows($('pk-list'), product, pkSelected, refreshPicker, null);
    }
    function closePicker() { if (pkBuying) return; show($('picker'), false); lockScroll(false); }
    $('pk-close').addEventListener('click', closePicker);
    $('picker-scrim').addEventListener('click', closePicker);

    $('pk-buy').addEventListener('click', async () => {
        if (!pkProduct || pkSelected.size === 0 || pkBuying) return;
        const delivery = document.querySelector('input[name="pk-delivery"]:checked').value;

        pkBuying = true;
        $('pk-buy').classList.add('is-busy');
        show($('pk-error'), false);
        refreshPicker();

        let res = null;
        try { res = await buyOnce({ slug: pkProduct.slug, tokens: [...pkSelected], delivery, expected: priceOf(pkProduct, pkSelected.size) }); }
        catch (e) { /* handled below */ }
        finally { pkBuying = false; $('pk-buy').classList.remove('is-busy'); refreshPicker(); }

        if (!res) { $('pk-error').textContent = 'No connection. Tap Buy to try again; you will not be charged twice.'; return show($('pk-error'), true); }
        if (!res.ok) { $('pk-error').textContent = res.body.message || 'Purchase failed.'; return show($('pk-error'), true); }

        setBalance(res.body.data.balance);
        show($('picker'), false);
        openReceipt(res.body.data, delivery);
    });

    /* ── Receipt ────────────────────────────────────────────────── */
    let receiptItems = [];

    function openReceipt(data, delivery) {
        receiptItems = data.items || [];
        $('r-sub').textContent = data.quantity + ' × ' + (data.product || 'Accounts') + ' · ' + data.total.formatted;
        const list = $('r-items');
        list.replaceChildren();

        if (delivery === 'file') {
            show(list, false);
            show($('r-file'), true);
            const dl = cfg.routes.download + '/' + encodeURIComponent(data.ref);
            $('r-download').href = dl;
            $('r-download-pdf').href = dl + '?format=pdf';
        } else {
            show($('r-file'), false);
            show(list, true);
            receiptItems.forEach((content, i) => {
                const box = el('div', 'lg-acc');
                const head = el('div', 'lg-acc-head');
                const copy = el('button', null, 'Copy');
                copy.type = 'button';
                copy.addEventListener('click', async () => {
                    try { await navigator.clipboard.writeText(content); toast('Copied'); copy.textContent = 'Copied ✓'; }
                    catch (e) { toast('Could not copy', 'error'); }
                });
                head.append(el('span', null, 'ACCOUNT ' + (i + 1)), copy);
                box.append(head, el('pre', null, content));
                list.append(box);
            });
        }
        show($('receipt'), true);
        lockScroll(true);
    }

    function closeReceipt() {
        show($('receipt'), false);
        lockScroll(false);
        setTimeout(() => window.location.reload(), 150);   // stock changed — keep counts honest
    }
    $('r-close').addEventListener('click', closeReceipt);
    $('receipt-scrim').addEventListener('click', closeReceipt);
    $('r-copy-all').addEventListener('click', async () => {
        if (!receiptItems.length) return;
        try { await navigator.clipboard.writeText(receiptItems.join('\n\n' + '─'.repeat(40) + '\n\n')); toast('All copied'); }
        catch (e) { toast('Could not copy', 'error'); }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        if (!$('receipt').hidden) return closeReceipt();
        closeModal();
        closePicker();
    });
})();
</script>
@endverbatim
@endpush