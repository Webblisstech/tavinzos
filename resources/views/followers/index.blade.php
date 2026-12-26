@extends('layouts.app')

@section('title', __('Grow followers'))

@section('content')
@php
    // Sizes are set inline so site-wide icon rules cannot shrink them.
    $line = fn (string $d, int $n = 16) => '<svg viewBox="0 0 24 24" width="' . $n . '" height="' . $n . '" style="display:block;flex-shrink:0;width:' . $n . 'px !important;height:' . $n . 'px !important;max-width:none !important" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
    $goalIcons = [
        'followers' => '<circle cx="9" cy="8" r="3.4"/><path d="M3 20a6 6 0 0 1 12 0M18 8v6M21 11h-6"/>',
        'likes'     => '<path d="M12 20S4 15.2 4 9.500A4.300 4.300 0 0 1 12 7.300 4.300 4.300 0 0 1 20 9.500C20 15.200 12 20 12 20z"/>',
        'views'     => '<path d="M2.500 12S6 5.500 12 5.500 21.500 12 21.500 12 18 18.500 12 18.500 2.500 12 2.500 12z"/><circle cx="12" cy="12" r="2.800"/>',
        'shares'    => '<path d="M14 5l6 6-6 6M20 11h-9a7 7 0 0 0-7 7v1"/>',
    ];
@endphp

<style>
    /* ── Followers: phone first, self-contained, colours come from the layout ── */
    .gr { --tone:var(--blue); --tone-t:var(--blue-t); position:relative; display:grid; grid-template-columns:minmax(0,1fr); gap:20px; color:var(--ink); }
    .gr, .gr *, .grd, .grd * { box-sizing:border-box; }
    .gr [hidden], .grd [hidden] { display:none !important; }
    .gr p, .gr h2, .grd p, .grd h2 { margin:0; }
    .gr a { text-decoration:none; }
    .gr button { font-family:inherit; -webkit-tap-highlight-color:transparent; touch-action:manipulation; }
    .gr-num { font-variant-numeric:tabular-nums; letter-spacing:-.02em; }
    .gr-form { display:grid; grid-template-columns:minmax(0,1fr); gap:16px; min-width:0; }
    .gr-form > *, .gr-side { animation:gr-rise .45s var(--ease) backwards; }
    .gr-form > *:nth-child(2) { animation-delay:.05s; }
    .gr-form > *:nth-child(3), .gr-side { animation-delay:.1s; }
    @media (max-width:1023px) { .app-wa { display:none; } }   /* would cover the pay bar; still in More */

    /* History sits on the page title's line on phones */
    .gr-hist { position:absolute; top:-41px; right:0; display:inline-flex; align-items:center; gap:5px; height:32px; font-size:12.5px; font-weight:600; color:var(--accent); animation:none !important; }

    @media (min-width:640px) { .gr { max-width:600px; margin:0 auto; } }
    @media (min-width:1024px) {
        .gr { grid-template-columns:minmax(0,1fr) 340px; gap:28px; align-items:start; max-width:1000px; margin:0; }
        .gr-hist { display:none; }
    }

    /* Platforms: swipe sideways on phones */
    .gr-plats { display:flex; gap:8px; margin:0 -14px; padding:2px 14px 4px; overflow-x:auto; scrollbar-width:none; scroll-snap-type:x proximity; scroll-padding:14px; }
    .gr-plats::-webkit-scrollbar { display:none; }
    @media (max-width:374px) { .gr-plats { margin:0 -10px; padding:2px 10px 4px; } }   /* matches the layout's side space */
    @media (min-width:640px) { .gr-plats { flex-wrap:wrap; margin:0; padding:0; } }
    .gr-plat { display:inline-flex; align-items:center; gap:8px; flex-shrink:0; height:44px; padding:0 15px 0 7px; scroll-snap-align:start; border:1.5px solid var(--line); border-radius:14px; background:var(--surface); color:var(--ink); font-size:13px; font-weight:600; cursor:pointer; transition:border-color .2s, background .2s, transform .15s; }
    .gr-plat:active { transform:scale(.96); }
    .gr-plat > span { display:grid; place-items:center; width:30px; height:30px; border-radius:10px; background:var(--bg); overflow:hidden; }
    .gr-plat > span svg, .gr-plat > span img { width:18px !important; height:18px !important; }
    .gr-plat[aria-pressed="true"] { border-color:var(--tone); background:linear-gradient(var(--tone-t), var(--tone-t)), var(--surface); }
    .gr-plat[aria-pressed="true"] > span { background:var(--surface); }

    /* Followers, likes, views, shares */
    .gr-goals { display:grid; grid-auto-flow:column; grid-auto-columns:minmax(0,1fr); gap:4px; padding:4px; border-radius:15px; border:1px solid var(--line); background:var(--surface); }
    .gr-goals button { min-width:0; height:40px; padding:0 4px; border:0; border-radius:11px; background:transparent; color:var(--muted); font-size:13px; font-weight:700; cursor:pointer; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; transition:background .2s, color .2s; }
    .gr-goals button[aria-pressed="true"] { background:var(--blue); color:#fff; }

    /* Packages */
    .gr-svcs { display:grid; gap:7px; }
    .gr-svc { position:relative; display:flex; align-items:center; gap:11px; width:100%; min-width:0; padding:11px 13px 11px 12px; border:1.5px solid var(--line); border-radius:16px; background:var(--surface); color:var(--ink); text-align:left; cursor:pointer; transition:border-color .2s, background .2s, transform .15s; }
    .gr-svc:active { transform:scale(.985); }
    .gr-svc::before { content:""; box-sizing:border-box; width:20px; height:20px; flex-shrink:0; border:2px solid var(--line); border-radius:50%; background:var(--surface); transition:border-width .2s var(--ease), border-color .2s; }
    .gr-svc[aria-checked="true"] { border-color:var(--tone); background:linear-gradient(var(--tone-t), var(--tone-t)), var(--surface); }
    .gr-svc[aria-checked="true"]::before { border:6px solid var(--blue); }
    .gr-svc-main { flex:1; min-width:0; }
    .gr-svc-main b { display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; font-size:12.5px; font-weight:600; line-height:1.4; overflow-wrap:anywhere; }
    .gr-svc[aria-checked="true"] .gr-svc-main b { -webkit-line-clamp:6; }
    .gr-svc-main small { display:block; margin-top:2px; font-size:11.5px; color:var(--muted); }
    .gr-svc-price { flex-shrink:0; text-align:right; font-size:13.5px; font-weight:800; }
    .gr-svc-price small { display:block; font-size:10.5px; font-weight:500; color:var(--muted); }
    .gr-more { width:100%; height:40px; margin-top:4px; border:0; border-radius:13px; background:transparent; color:var(--accent); font-size:12.5px; font-weight:700; cursor:pointer; }
    .gr-wait { height:62px; border-radius:16px; background:linear-gradient(100deg, var(--surface) 35%, var(--line) 50%, var(--surface) 65%) 0 0 / 260% 100%; animation:gr-load 1.2s linear infinite !important; }

    .gr .gr-label { display:flex; align-items:baseline; justify-content:space-between; gap:10px; margin:0 0 8px; font-size:13px; font-weight:700; letter-spacing:-.01em; color:var(--ink); }
    .gr-label small { font-size:11.5px; font-weight:500; letter-spacing:0; color:var(--muted); }

    /* Inputs: 16px typed text, so iPhones do not zoom */
    .gr-in { display:flex; align-items:center; height:50px; padding:0 6px 0 14px; border:1.5px solid var(--line); border-radius:16px; background:var(--surface); color:var(--muted); transition:border-color .2s, box-shadow .2s; }
    .gr-in:focus-within { border-color:var(--tone); box-shadow:0 0 0 4px var(--tone-t); }
    .gr-in.is-bad { border-color:var(--blue); animation:gr-shake .4s ease; }
    .gr-at { font-size:16px; font-weight:700; }
    .gr .gr-in input { flex:1; min-width:0; height:100%; margin:0; padding:0 8px 0 7px; border:0; outline:0; background:transparent; box-shadow:none; color:var(--ink); font-size:16px; font-weight:600; }
    .gr .gr-in input::placeholder { color:var(--muted); opacity:.8; font-size:14px; font-weight:400; }
    .gr-paste { flex-shrink:0; height:36px; padding:0 14px; border:0; border-radius:11px; background:var(--bg); color:var(--ink); font-size:12px; font-weight:700; cursor:pointer; }
    .gr-paste:active { transform:scale(.95); }
    .gr-worth { flex-shrink:0; padding-right:9px; font-size:13px; font-weight:700; color:var(--mint); }
    .gr-hint { margin-top:7px !important; font-size:11.5px; line-height:1.45; color:var(--muted); }
    .gr-bad { margin-top:7px !important; font-size:12px; font-weight:600; line-height:1.4; color:var(--accent); }
    /* Is this account real? */
    .gr-seen { display:flex; align-items:center; gap:10px; margin-top:8px; padding:9px 8px 9px 12px; border:1.5px solid var(--line); border-radius:14px; background:var(--surface); animation:gr-in .3s var(--ease) both; }
    .gr-seen[hidden] { display:none; }
    .gr-seen::before { content:""; width:9px; height:9px; flex-shrink:0; border-radius:50%; background:var(--muted); }
    .gr-seen[data-s="found"] { border-color:var(--mint); background:linear-gradient(var(--mint-t), var(--mint-t)), var(--surface); }
    .gr-seen[data-s="found"]::before { background:var(--mint); }
    .gr-seen[data-s="unsure"]::before { background:#e79a1f; }
    .gr-seen[data-s="wait"]::before { animation:gr-blink .8s ease-in-out infinite alternate !important; }
    .gr-seen span { flex:1; min-width:0; }
    .gr-seen b { display:block; overflow:hidden; font-size:12.5px; font-weight:700; line-height:1.4; color:var(--ink); text-overflow:ellipsis; white-space:nowrap; }
    .gr-seen small { display:block; font-size:11.5px; line-height:1.4; color:var(--muted); }
    .gr .gr-seen a { flex-shrink:0; display:grid; place-items:center; height:36px; padding:0 13px; border-radius:11px; background:var(--bg); color:var(--ink); font-size:12px; font-weight:700; text-decoration:none; }
    .gr .gr-seen a[hidden] { display:none; }
    @keyframes gr-blink { to { opacity:.25; } }
    @keyframes gr-in { from { opacity:0; transform:translateY(-4px); } }

    /* Quick amounts */
    .gr-quick { display:grid; grid-template-columns:repeat(4, minmax(0,1fr)); gap:7px; margin-top:8px; }
    .gr-quick button { min-width:0; height:40px; padding:0 4px; border:1.5px solid var(--line); border-radius:12px; background:var(--surface); color:var(--ink); font-size:12.5px; font-weight:700; cursor:pointer; transition:border-color .2s, background .2s, transform .15s; }
    .gr-quick button:active { transform:scale(.95); }
    .gr-quick button[aria-pressed="true"] { border-color:var(--tone); background:linear-gradient(var(--tone-t), var(--tone-t)), var(--surface); }

    /* Pay bar: stays above the bottom nav on phones */
    .gr-bar { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:9px 9px 9px 16px; border:1px solid var(--line); border-radius:20px; background:var(--surface);
        box-shadow:0 14px 30px -14px rgba(15,23,42,.35); }
    .dark .gr-bar { box-shadow:0 14px 30px -10px rgba(0,0,0,.8); }
    /* It only floats once something is chosen, so it never hides the choices */
    .gr-bar.is-on { position:sticky; z-index:5; bottom:calc(var(--tabbar) + env(safe-area-inset-bottom, 0px) + 9px); }
    @media (min-width:1024px) { .gr-bar, .gr-bar.is-on { position:static; box-shadow:none; } }
    .gr-bar > div { min-width:0; }
    .gr-bar b { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:18px; font-weight:800; line-height:1.25; }
    .gr-bar small { display:block; font-size:11.5px; line-height:1.35; color:var(--muted); }
    .gr-bar small.is-bad { font-weight:600; color:var(--accent); }
    .gr-btn { display:inline-flex; align-items:center; justify-content:center; gap:7px; flex-shrink:0; height:48px; padding:0 24px; border:0; border-radius:15px; background:var(--blue); color:#fff !important; font-size:14px; font-weight:700; cursor:pointer; transition:background .2s, transform .15s, opacity .2s; }
    .gr-btn:hover { background:var(--blue-2); }
    .gr-btn:active { transform:scale(.96); }
    .gr-btn:disabled { opacity:.4; cursor:not-allowed; transform:none; }

    /* Orders */
    .gr-side { min-width:0; scroll-margin-top:12px; }
    .gr-list { overflow:hidden; border:1px solid var(--line); border-radius:18px; background:var(--surface); }
    .gr-row { display:flex; align-items:center; gap:11px; padding:10px 13px; }
    .gr-row + .gr-row { border-top:1px solid var(--line); }
    .gr-row-ico { display:grid; place-items:center; width:36px; height:36px; flex-shrink:0; border-radius:12px; background:var(--bg); }
    .gr-row-main { flex:1; min-width:0; }
    .gr-row-main b, .gr-row-main small { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .gr-row-main b { font-size:13px; font-weight:600; }
    .gr-row-main small { margin-top:1px; font-size:11.5px; color:var(--muted); }
    .gr-row-end { flex-shrink:0; text-align:right; font-size:13px; font-weight:700; }
    .gr-line { height:4px; margin-top:6px; border-radius:4px; background:var(--bg); overflow:hidden; }
    .gr-line i { display:block; height:100%; border-radius:inherit; background:var(--mint); transition:width .5s var(--ease); }
    .gr-state { display:block; margin-top:1px; font-size:11.5px; font-weight:600; color:var(--muted); }
    .gr-state[data-s="delivered"] { color:var(--mint); }
    .gr-state[data-s="new"], .gr-state[data-s="sending"], .gr-state[data-s="processing"], .gr-state[data-s="review"], .gr-state[data-s="partial"] { color:#a4650b; }
    .dark .gr-state[data-s="new"], .dark .gr-state[data-s="sending"], .dark .gr-state[data-s="processing"], .dark .gr-state[data-s="review"], .dark .gr-state[data-s="partial"] { color:#fbbf24; }
    .gr-none { padding:24px 18px; text-align:center; font-size:12.5px; line-height:1.5; color:var(--muted); }
    .gr-none b { display:block; margin-bottom:2px; font-size:14px; color:var(--ink); }

    /* Confirm sheet */
    .grd { position:fixed; inset:auto 0 0; width:100%; max-width:none; max-height:90vh; max-height:90dvh; margin:0; padding:10px 18px calc(16px + env(safe-area-inset-bottom, 0px)); border:0; border-radius:26px 26px 0 0; overflow-y:auto; overscroll-behavior:contain; background:var(--surface); color:var(--ink); }
    .grd::before { content:""; display:block; width:44px; height:5px; margin:0 auto 14px; border-radius:5px; background:var(--line); }
    .grd[open] { animation:gr-up .36s var(--ease); }
    .grd::backdrop { background:rgba(8,12,28,.55); }
    @media (min-width:640px) { .grd { inset:0; width:380px; height:max-content; margin:auto; padding:22px 20px 16px; border-radius:24px; } .grd::before { display:none; } .grd[open] { animation-name:gr-rise; } }
    .grd-ico { display:grid; place-items:center; width:62px; height:62px; margin:0 auto 11px; border-radius:21px; background:var(--bg); }
    .grd-ico.is-ok { background:var(--mint); color:#fff; border-radius:50%; animation:gr-pop .45s var(--ease), gr-ring 1s ease-out .25s; }
    .grd-ico.is-no { background:var(--blue-t); color:var(--accent); border-radius:50%; }
    .grd-spin { width:30px; height:30px; border-radius:50%; border:3.5px solid var(--blue-t); border-top-color:var(--blue); animation:gr-spin .75s linear infinite; }
    .grd h2 { text-align:center; font-size:17px; font-weight:800; letter-spacing:-.025em; }
    .grd-text { margin-top:5px !important; text-align:center; font-size:13px; line-height:1.5; color:var(--muted); }
    .grd dl { margin:14px 0 0; padding:3px 14px; border-radius:16px; background:var(--bg); font-size:13px; }
    .grd dl div { display:flex; justify-content:space-between; gap:14px; padding:10px 0; }
    .grd dl div + div { border-top:1px solid var(--line); }
    .grd dt { color:var(--muted); }
    .grd dd { min-width:0; margin:0; font-weight:700; text-align:right; overflow-wrap:anywhere; }
    .grd .gr-btn { width:100%; height:50px; margin-top:14px; }
    .grd-alt { display:block; width:100%; height:44px; margin-top:4px; border:0; border-radius:15px; background:transparent; color:var(--muted); font-size:13px; font-weight:700; cursor:pointer; }

    .gr button:focus-visible, .gr a:focus-visible, .grd button:focus-visible { outline:3px solid var(--accent); outline-offset:2px; }

    /* Very small phones */
    @media (max-width:359px) {
        .gr-goals button { font-size:12px; } .gr-svc { padding:10px; gap:9px; } .gr-svc-price { font-size:12.5px; }
        .gr-bar { padding-left:13px; } .gr-bar b { font-size:16px; } .gr-btn { padding:0 18px; }
    }
    /* Phones on their side: give the bar's space back */
    @media (max-height:500px) and (max-width:1023px) { .gr-bar.is-on { position:static; } }

    @keyframes gr-rise  { from { opacity:0; transform:translateY(12px); } }
    @keyframes gr-up    { from { transform:translateY(100%); } }
    @keyframes gr-load  { from { background-position:100% 0; } to { background-position:-60% 0; } }
    @keyframes gr-pop   { from { transform:scale(.6); } 60% { transform:scale(1.18); } }
    @keyframes gr-ring  { from { box-shadow:0 0 0 0 var(--mint); } to { box-shadow:0 0 0 22px transparent; } }
    @keyframes gr-spin  { to { transform:rotate(360deg); } }
    @keyframes gr-shake { 25% { transform:translateX(-6px); } 50% { transform:translateX(5px); } 75% { transform:translateX(-3px); } }
    @media (prefers-reduced-motion: reduce) { .gr *, .grd, .grd * { animation:none !important; transition:none !important; } .grd .grd-spin { animation:gr-spin 1.6s linear infinite !important; } }
</style>

<div class="gr">
    <a href="#gr-history" class="gr-hist">{!! $line('<circle cx="12" cy="12" r="9"/><path d="M12 7.5V12l3 2"/>', 15) !!}{{ __('History') }}</a>

    @if (! $menu)
        <div class="gr-list gr-none">
            <b>{{ __('Not available right now') }}</b>
            {{ __('This service will be back soon. Please check again in a few minutes.') }}
        </div>
    @else
        <form class="gr-form" id="gr-form" novalidate>
            {{-- 1. Where and what --}}
            <div>
                <div class="gr-plats" role="group" aria-label="{{ __('Platform') }}">
                    @foreach ($menu as $p)
                        <button type="button" class="gr-plat" data-plat="{{ $p['key'] }}" aria-pressed="false">
                            <span>@include('partials.brand-icon', ['icon' => \App\Support\PlatformIcon::forText($p['label'] === 'X' ? 'Twitter' : $p['label']), 'class' => 'h-4 w-4'])</span>{{ $p['label'] }}
                        </button>
                    @endforeach
                </div>
                <div class="gr-goals" id="gr-goals" role="group" aria-label="{{ __('What to grow') }}" style="margin-top:10px"></div>
            </div>

            {{-- 2. Package --}}
            <div>
                <p class="gr-label" id="gr-l1">{{ __('Choose a package') }} <small id="gr-count"></small></p>
                <div class="gr-svcs" id="gr-svcs" role="radiogroup" aria-labelledby="gr-l1"></div>
                <button type="button" class="gr-more" id="gr-more" hidden>{{ __('Show more packages') }}</button>
            </div>

            {{-- 3. Link --}}
            <div>
                <label class="gr-label" for="gr-link">{{ __('Link') }} <small>{{ __('No password needed') }}</small></label>
                <div class="gr-in" id="gr-link-box">
                    <span class="gr-at" aria-hidden="true">{!! $line('<path d="M10 14a4 4 0 0 0 5.700 0l3-3A4 4 0 0 0 13 5.300l-1 1M14 10a4 4 0 0 0-5.700 0l-3 3A4 4 0 0 0 11 18.700l1-1"/>', 17) !!}</span>
                    <input id="gr-link" type="url" inputmode="url" autocomplete="off" autocapitalize="none" autocorrect="off" spellcheck="false" enterkeyhint="done" maxlength="300" aria-describedby="gr-hint gr-bad">
                    <button type="button" class="gr-paste" id="gr-paste" hidden>{{ __('Paste') }}</button>
                </div>
                <p class="gr-bad" id="gr-bad" role="alert" hidden></p>
                <div class="gr-seen" id="gr-seen" aria-live="polite" hidden>
                    <span><b id="gr-seen-name"></b><small id="gr-seen-sub"></small></span>
                    <a id="gr-seen-open" target="_blank" rel="noopener noreferrer nofollow">{{ __('Open') }}</a>
                </div>
                <p class="gr-hint" id="gr-hint"></p>
            </div>

            {{-- 4. How many --}}
            <div>
                <label class="gr-label" for="gr-qty">{{ __('How many?') }} <small id="gr-range"></small></label>
                <div class="gr-in"><input id="gr-qty" type="text" inputmode="numeric" autocomplete="off" enterkeyhint="done" maxlength="7" placeholder="{{ __('Type an amount') }}" style="padding-left:0"></div>
                <div class="gr-quick" id="gr-quick"></div>
            </div>

            {{-- 5. Pay --}}
            <div class="gr-bar" id="gr-bar">
                <div><b class="gr-num" id="gr-total"></b><small id="gr-note" aria-live="polite"></small></div>
                <button type="submit" class="gr-btn" id="gr-next" disabled>{{ __('Continue') }}</button>
                <a href="{{ route('wallet.index') }}" class="gr-btn" id="gr-fund" hidden>{{ __('Add funds') }}</a>
            </div>
        </form>
    @endif

    <section class="gr-side" id="gr-history">
        <h2 class="gr-label">{{ __('Your orders') }}</h2>
        <div class="gr-list">
            @forelse ($orders as $o)
                <div class="gr-row" @if ($o['open']) data-open="{{ $o['ref'] }}" @endif>
                    <span class="gr-row-ico" style="color:var(--accent)">{!! $line($goalIcons[$o['goal']] ?? $goalIcons['views'], 18) !!}</span>
                    <span class="gr-row-main">
                        <b>{{ number_format($o['quantity']) }} {{ __(ucfirst($o['goal'])) }}</b><small>{{ $o['link'] }} · {{ $o['at'] }}</small>
                        @if ($o['open'])<span class="gr-line" style="display:block"><i style="width:{{ max(3, $o['percent']) }}%"></i></span>@endif
                    </span>
                    <span class="gr-row-end gr-num">{{ $o['total'] }}<span class="gr-state" data-s="{{ $o['status'] }}"></span></span>
                </div>
            @empty
                <p class="gr-none">{{ __('Nothing here yet. Your orders will show up here.') }}</p>
            @endforelse
        </div>
    </section>
</div>

<dialog class="grd" id="grd" aria-labelledby="grd-title">
    <div class="grd-ico" id="grd-ico"></div>
    <h2 id="grd-title"></h2>
    <p class="grd-text" id="grd-text" aria-live="polite"></p>
    <dl id="grd-list">
        <div><dt>{{ __('Order') }}</dt><dd id="grd-item"></dd></div>
        <div><dt>{{ __('Link') }}</dt><dd id="grd-to"></dd></div>
        <div><dt>{{ __('Total') }}</dt><dd class="gr-num" id="grd-total"></dd></div>
    </dl>
    <button type="button" class="gr-btn" id="grd-go"></button>
    <button type="button" class="grd-alt" id="grd-alt"></button>
</dialog>

@foreach ($goalIcons as $key => $d)
    <template id="gr-i-{{ $key }}">{!! $line($d, 28) !!}</template>
@endforeach
<template id="gr-i-ok">{!! $line('<path d="m5 12.5 4.5 4.5L19 7.5"/>', 30) !!}</template>
<template id="gr-i-no">{!! $line('<path d="M12 7v6M12 16.8v.2"/>', 30) !!}</template>
@endsection

@push('scripts')
@php
    $grData = [
        'menu' => $menu, 'balance' => $balance, 'symbol' => $symbol,
        'urls' => ['services' => route('followers.services'), 'buy' => route('followers.purchase'), 'check' => route('followers.check'), 'status' => url('/followers/orders')],
        't' => [
            'goal' => ['followers' => __('Followers'), 'likes' => __('Likes'), 'views' => __('Views'), 'shares' => __('Shares')],
            'subs' => __('Subscribers'), 'members' => __('Members'),
            'per' => __('for 1,000'), 'range' => __(':min to :max'), 'count' => __(':n available'), 'empty' => __('Nothing to show here right now. Try another option.'),
            'loadFail' => __('Could not load the packages.'), 'retry' => __('Try again'), 'wallet' => __('Wallet: :p'), 'short' => __('You need :gap more in your wallet.'),
            'pickPack' => __('Choose a package'), 'pickQty' => __('Type how many'), 'outOf' => __('This package allows :min to :max'),
            'hintPage' => __('Link to the page or channel. It must be public.'), 'hintPost' => __('Link to the post or video. It must be public.'),
            'badLink' => __('Paste a full :name link.'),
            'seenWait' => __('Checking…'), 'seenOk' => __('Found on :name'), 'seenFans' => __(':n followers'),
            'seenUnsure' => __('We could not confirm this one. Open it and check the spelling.'), 'seenOpen' => __('Open it to make sure it is the right one.'),
            'confirmUnsure' => __('We could not confirm this link. Pay only if you opened it and it is right.'),
            'confirm' => __('Check before you pay'), 'confirmText' => __('Keep the account public until it is done, and do not change the username or link.'),
            'pay' => __('Pay :p'), 'edit' => __('Go back'), 'busy' => __('Sending your order'), 'busyText' => __('Please keep this page open.'),
            'sent' => __('Order received'), 'sentText' => __('It is in progress. Speed depends on the package, and you can follow it under Your orders.'),
            'done' => __('Delivered'), 'doneText' => __('Your order is complete.'), 'no' => __('Order not completed'), 'back' => __('Your :p is back in your wallet.'),
            'review' => __('We are checking this order'), 'reviewText' => __('We did not get a clear answer yet, so our team is checking it. Please do not order it again.'),
            'net' => __('No connection. Tap to try again; you will not be charged twice.'), 'close' => __('Close'), 'again' => __('Done'),
            'expired' => __('Your session expired. Reload the page and try again.'), 'slow' => __('Too many tries. Please wait a minute.'), 'oops' => __('Something went wrong. Please try again.'),
            'st' => ['new' => __('Starting'), 'sending' => __('Starting'), 'processing' => __('In progress'), 'delivered' => __('Delivered'), 'partial' => __('Partly delivered'), 'refunded' => __('Refunded'), 'review' => __('Being checked')],
        ],
    ];
@endphp
<script>window.GROW = {{ \Illuminate\Support\Js::from($grData) }};</script>
@verbatim
<script>
(function () {
    var cfg = window.GROW, t = cfg.t, balance = cfg.balance;
    var $ = function (id) { return document.getElementById(id); };
    var form = $('gr-form'), dlg = $('grd');
    document.body.appendChild(dlg);

    function num(n) { return Number(n).toLocaleString('en-US'); }
    function cash(n) { return cfg.symbol + num(n); }
    function fill(s, map) { return s.replace(/:(\w+)/g, function (m, k) { return k in map ? map[k] : m; }); }
    function icon(id) { return document.importNode($(id).content, true); }
    function el(tag, cls, text) { var n = document.createElement(tag); if (cls) n.className = cls; if (text != null) n.textContent = text; return n; }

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

    /* ── Your orders: running ones refresh by themselves ── */
    document.querySelectorAll('.gr-state').forEach(function (n) { n.textContent = t.st[n.dataset.s] || n.dataset.s; });
    var rounds = 0;
    function refreshRows() {
        var rows = document.querySelectorAll('.gr-row[data-open]');
        if (!rows.length || rounds++ > 20) return;
        if (document.hidden) { setTimeout(refreshRows, 30000); return; }
        Promise.all(Array.prototype.slice.call(rows, 0, 5).map(function (row) {
            return call(cfg.urls.status + '/' + encodeURIComponent(row.dataset.open)).then(function (r) {
                if (!r.ok) return;
                var o = r.json.data.order, s = row.querySelector('.gr-state'), bar = row.querySelector('.gr-line i');
                s.dataset.s = o.status; s.textContent = t.st[o.status] || o.status;
                if (bar) bar.style.width = Math.max(3, o.percent) + '%';
                if (!o.open) { row.removeAttribute('data-open'); setBalance(r.json.data.balance); }
            }).catch(function () {});
        })).then(function () { setTimeout(refreshRows, 60000); });
    }
    setTimeout(refreshRows, 2000);

    if (!form) return;

    /* ── Choosing ── */
    var plat = null, goal = null, list = [], flat = 0, picked = null, shown = 6, qty = null, loads = 0, saved = {};
    var link = $('gr-link'), input = $('gr-qty'), box = $('gr-link-box'), bad = $('gr-bad'), hint = $('gr-hint');

    function goalName(g) { return g !== 'followers' ? t.goal[g] : plat.key === 'youtube' ? t.subs : plat.key === 'telegram' ? t.members : t.goal.followers; }
    function price(s, q) { return s && q >= s.min && q <= s.max ? Math.floor((q * s.micro + 999999) / 1000000) + flat : null; }   // same whole-number sum as the server
    function linkError(msg) { bad.textContent = msg || ''; bad.hidden = !msg; hint.hidden = !!msg; if (!msg) box.classList.remove('is-bad'); }
    function badLink(msg) { linkError(msg); void box.offsetWidth; box.classList.add('is-bad'); link.focus({ preventScroll: true }); box.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
    function say(msg, isBad) { $('gr-note').textContent = msg || ''; $('gr-note').classList.toggle('is-bad', !!isBad); }

    /* Is it real? Looks it up after typing stops, and never blocks paying. */
    var asking = false, seen = null, looks = 0, timer = null, known = {};
    function drawSeen(state, d) {
        var card = $('gr-seen'), a = $('gr-seen-open');
        seen = state === 'found' || state === 'unsure' || state === 'open' ? state : null;
        card.hidden = !state; card.dataset.s = state || ''; hint.hidden = !!state || !bad.hidden;
        if (dlg.open && asking) $('grd-text').textContent = seen === 'unsure' ? t.confirmUnsure : t.confirmText;   // the answer came while they were reading
        if (!state) return;
        var short = d.link.replace(/^https?:\/\/(www\.)?/i, '');
        $('gr-seen-name').textContent = d.name || short;
        $('gr-seen-sub').textContent = state === 'wait' ? t.seenWait : state === 'unsure' ? t.seenUnsure : state === 'open' ? t.seenOpen
            : (d.name ? short + ' · ' : '') + (d.followers !== null ? fill(t.seenFans, { n: num(d.followers) }) : fill(t.seenOk, { name: plat.label }));
        a.hidden = state === 'wait'; if (state !== 'wait') a.href = d.link;
    }
    function lookUp() {
        clearTimeout(timer);
        var v = goodLink(), mine = ++looks;
        if (!v) return drawSeen(null);
        var key = plat.key + '|' + goal + '|' + v;
        if (known[key]) return drawSeen(known[key].state, known[key]);
        drawSeen('wait', { link: v, name: null });
        call(cfg.urls.check + '?' + new URLSearchParams({ platform: plat.key, goal: goal, link: v })).then(function (r) {
            if (mine !== looks) return;   // the link was changed meanwhile
            if (r.ok) { known[key] = r.json.data; drawSeen(r.json.data.state, r.json.data); return; }
            drawSeen(null);
            if (r.json.code === 'BAD_LINK') { linkError(r.json.message); box.classList.add('is-bad'); }
        }).catch(function () { if (mine === looks) drawSeen(null); });
    }

    // A quick check here; the server checks again.
    function goodLink() {
        var v = link.value.trim();
        if (!v) return null;
        if (goal === 'followers' && /^@?[A-Za-z0-9._]{2,30}$/.test(v) && !/\.(com|net|me|be|tv|watch)$/i.test(v)) return ['instagram', 'tiktok', 'twitter', 'telegram', 'threads'].indexOf(plat.key) > -1 ? v : null;
        try {
            var u = new URL(/^https?:\/\//i.test(v) ? v : 'https://' + v), h = u.hostname.toLowerCase();
            return u.pathname.replace(/\//g, '') && plat.hosts.some(function (x) { return h === x || h.slice(-x.length - 1) === '.' + x; }) ? v : null;
        } catch (e) { return null; }
    }

    function drawList() {
        var wrap = $('gr-svcs');
        wrap.replaceChildren.apply(wrap, list.slice(0, shown).map(function (s) {
            var b = el('button', 'gr-svc'), main = el('span', 'gr-svc-main'), p = el('span', 'gr-svc-price gr-num', cash(Math.floor((1000 * s.micro + 999999) / 1000000) + flat));
            b.type = 'button'; b.setAttribute('role', 'radio'); b.setAttribute('aria-checked', picked === s ? 'true' : 'false');
            main.append(el('b', null, s.name), el('small', 'gr-num', fill(t.range, { min: num(s.min), max: num(s.max) })));
            p.append(el('small', null, t.per)); b.append(main, p);
            b.addEventListener('click', function () { picked = s; wrap.querySelectorAll('.gr-svc').forEach(function (o) { o.setAttribute('aria-checked', o === b ? 'true' : 'false'); }); draw(); });
            return b;
        }));
        if (!list.length) wrap.append(el('p', 'gr-list gr-none', t.empty));
        $('gr-more').hidden = list.length <= shown;
        $('gr-count').textContent = list.length ? fill(t.count, { n: list.length }) : '';
    }
    function use(data) { list = data.services; flat = data.flat; picked = null; shown = 6; drawList(); draw(); }
    function load() {
        var key = plat.key + '/' + goal, mine = ++loads, wrap = $('gr-svcs');
        picked = null; list = []; draw();
        if (saved[key]) return use(saved[key]);
        $('gr-more').hidden = true; $('gr-count').textContent = '';
        wrap.replaceChildren(el('div', 'gr-wait'), el('div', 'gr-wait'), el('div', 'gr-wait'));
        call(cfg.urls.services + '?platform=' + plat.key + '&goal=' + goal).then(function (r) {
            if (mine !== loads) return;   // they already moved to another tab
            if (!r.ok) throw new Error('load');
            if (r.json.data.services.length) saved[key] = r.json.data;
            use(r.json.data);
        }).catch(function () {
            if (mine !== loads) return;
            var box = el('div', 'gr-list gr-none', t.loadFail), again = el('button', 'gr-more', t.retry);
            again.type = 'button'; again.addEventListener('click', load); box.append(again); wrap.replaceChildren(box);
        });
    }
    function setGoal(g) {
        goal = g;
        $('gr-goals').querySelectorAll('button').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.goal === g ? 'true' : 'false'); });
        hint.textContent = g === 'followers' ? t.hintPage : t.hintPost;
        link.placeholder = plat.hosts[0] + '/…';
        linkError(''); lookUp(); load();
    }
    function setPlat(key) {
        plat = cfg.menu.filter(function (p) { return p.key === key; })[0];
        document.querySelectorAll('[data-plat]').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.plat === key ? 'true' : 'false'); });
        var goals = $('gr-goals');
        goals.replaceChildren.apply(goals, plat.goals.map(function (g) {
            var b = el('button', null, goalName(g)); b.type = 'button'; b.dataset.goal = g; b.addEventListener('click', function () { if (goal !== g) setGoal(g); });
            return b;
        }));
        setGoal(plat.goals.indexOf(goal) > -1 ? goal : plat.goals[0]);
    }
    function draw() {
        var s = picked, total = price(s, qty), short = total !== null && total > balance, quick = $('gr-quick');
        $('gr-range').textContent = s ? fill(t.range, { min: num(s.min), max: num(s.max) }) : '';
        var min = s ? s.min : 100, max = s ? s.max : 1000000;
        var sizes = [min].concat([100, 250, 500, 1000, 2500, 5000, 10000, 50000, 100000]).filter(function (n, i, a) { return n >= min && n <= max && a.indexOf(n) === i; }).slice(0, 4);
        quick.replaceChildren.apply(quick, sizes.map(function (n) {
            var b = el('button', 'gr-num', num(n)); b.type = 'button'; b.setAttribute('aria-pressed', n === qty ? 'true' : 'false');
            b.addEventListener('click', function () { qty = n; input.value = n; draw(); });
            return b;
        }));
        $('gr-total').textContent = cash(total || 0);
        $('gr-bar').classList.toggle('is-on', total !== null);
        $('gr-next').disabled = total === null; $('gr-next').hidden = short; $('gr-fund').hidden = !short;
        if (short) say(fill(t.short, { gap: cash(Math.ceil(total - balance)) }), true);
        else if (total !== null) say(fill(t.wallet, { p: cash(Math.floor(balance)) }));
        else if (s && qty) say(fill(t.outOf, { min: num(s.min), max: num(s.max) }), true);
        else say(s ? t.pickQty : t.pickPack);
    }
    document.querySelectorAll('[data-plat]').forEach(function (b) { b.addEventListener('click', function () { if (plat.key !== b.dataset.plat) setPlat(b.dataset.plat); }); });
    $('gr-more').addEventListener('click', function () { shown += 12; drawList(); });
    input.addEventListener('input', function () { input.value = input.value.replace(/\D/g, ''); qty = input.value ? Number(input.value) : null; draw(); });
    link.addEventListener('input', function () { linkError(''); ++looks; drawSeen(null); clearTimeout(timer); timer = setTimeout(lookUp, 900); $('gr-paste').hidden = !canPaste || !!link.value; });
    link.addEventListener('blur', function () { if (link.value.trim() && !goodLink()) { linkError(fill(t.badLink, { name: plat.label })); box.classList.add('is-bad'); } else if ($('gr-seen').hidden && bad.hidden) { clearTimeout(timer); timer = setTimeout(lookUp, 300); } });   // the wait keeps Continue still while it is being tapped
    var canPaste = !!(navigator.clipboard && navigator.clipboard.readText);
    $('gr-paste').hidden = !canPaste;
    $('gr-paste').addEventListener('click', function () {
        navigator.clipboard.readText().then(function (v) { link.value = v.trim().slice(0, 300); link.dispatchEvent(new Event('input')); link.dispatchEvent(new Event('blur')); }).catch(function () { link.focus(); });
    });
    // Enter only closes the keyboard; paying always takes a tap on Continue.
    [link, input].forEach(function (n) { n.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); n.blur(); } }); });
    setPlat(cfg.menu[0].key);

    /* ── Paying ── */
    var order = null, busy = false, finished = false, unsure = null;
    function id() {
        var a = new Uint8Array(16); crypto.getRandomValues(a);
        return Array.prototype.map.call(a, function (x) { return ('0' + x.toString(16)).slice(-2); }).join('');
    }
    function show(o) {
        var i = $('grd-ico');
        i.className = 'grd-ico' + (o.cls ? ' ' + o.cls : '');
        i.replaceChildren(o.spin ? el('div', 'grd-spin') : icon(o.icon));
        $('grd-title').textContent = o.title; $('grd-text').textContent = o.text || '';
        $('grd-list').hidden = !o.list;
        $('grd-go').hidden = !o.go; $('grd-go').textContent = o.go || ''; $('grd-go').onclick = o.onGo || null;
        $('grd-alt').hidden = !o.alt; $('grd-alt').textContent = o.alt || ''; $('grd-alt').onclick = function () { dlg.close(); };
    }
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var total = price(picked, qty), to = goodLink();
        if (total === null || busy) return;
        if (total > balance) return draw();
        if (!to) return badLink(fill(t.badLink, { name: plat.label }));
        linkError('');
        order = { service: picked.code, quantity: qty, link: to, expected: total, name: num(qty) + ' ' + goalName(goal), goal: goal };
        // The last try had no answer and this is the same order: use its id, so it can never be paid twice.
        order.id = unsure && unsure.service === order.service && unsure.quantity === qty && unsure.link === to ? unsure.id : id();
        finished = false;
        $('grd-item').textContent = plat.label + ' · ' + order.name; $('grd-to').textContent = to; $('grd-total').textContent = cash(total);
        show({ icon: 'gr-i-' + goal, title: t.confirm, text: seen === 'unsure' ? t.confirmUnsure : t.confirmText, list: true, go: fill(t.pay, { p: cash(total) }), onGo: pay, alt: t.edit });
        asking = true;
        dlg.showModal();
    });
    function pay() {
        if (busy) return;
        busy = true; asking = false;
        show({ spin: true, title: t.busy, text: t.busyText });
        call(cfg.urls.buy, { service: order.service, quantity: order.quantity, link: order.link, expected: order.expected, request_id: order.id }).then(function (r) {
            busy = false;
            if (r.http >= 500) throw new Error('server');   // unknown outcome: offer a safe retry
            unsure = r.json.code === 'IN_PROGRESS' ? order : null;   // the first tap is still running: keep its id
            if (r.ok) { result(r.json.data); return; }
            dlg.close();
            var j = r.json, msg = r.http === 419 || r.http === 401 ? t.expired : r.http === 429 && !j.code ? t.slow : j.message || t.oops;
            if (j.code === 'PRICE_CHANGED') { var code = order.service; saved = {}; use(j.data); picked = list.filter(function (s) { return s.code === code; })[0] || null; if (list.indexOf(picked) >= shown) shown = list.indexOf(picked) + 1; drawList(); draw(); }
            if (j.code === 'BAD_LINK' || j.code === 'RUNNING') badLink(msg); else say(msg, true);
        }).catch(function () {
            busy = false; unsure = order;
            show({ icon: 'gr-i-no', cls: 'is-no', title: t.oops, text: t.net, list: true, go: t.retry, onGo: pay });
        });
    }
    function result(d) {
        var o = d.order, shut = function () { dlg.close(); }; finished = true; setBalance(d.balance);
        if (o.status === 'refunded') show({ icon: 'gr-i-no', cls: 'is-no', title: t.no, text: (d.message ? d.message + ' ' : '') + fill(t.back, { p: o.refunded }), go: t.close, onGo: shut });
        else if (o.status === 'review') show({ icon: 'gr-i-no', cls: 'is-no', title: t.review, text: t.reviewText, go: t.close, onGo: shut });
        else if (o.status === 'delivered') show({ icon: 'gr-i-ok', cls: 'is-ok', title: t.done, text: t.doneText, go: t.again, onGo: shut });
        else show({ icon: 'gr-i-ok', cls: 'is-ok', title: t.sent, text: t.sentText, list: true, go: t.again, onGo: shut });
    }
    dlg.addEventListener('cancel', function (e) { if (busy) e.preventDefault(); });
    dlg.addEventListener('click', function (e) { if (e.target === dlg && !busy && !finished) dlg.close(); });
    dlg.addEventListener('close', function () { asking = false; if (finished) window.location.reload(); });   // show the order in the list
})();
</script>
@endverbatim
@endpush