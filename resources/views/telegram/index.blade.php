@extends('layouts.app')

@section('title', __('Stars & Premium'))

@section('content')
@php
    $stars   = $catalog['stars'];
    $premium = $catalog['premium'];
    $packs   = $stars ? array_values(array_filter([50, 100, 250, 500, 1000, 2500, 5000, 10000, 25000], fn ($q) => $q >= $stars['min'] && $q <= $stars['max'])) : [];
    $tab     = $stars ? 'stars' : 'premium';
    $recent  = $orders->pluck('recipient')->unique()->take(3)->values();   // one tap to send again

    // Sizes are set inline so site-wide icon rules cannot shrink them.
    $lock  = fn (int $n) => 'width="' . $n . '" height="' . $n . '" style="display:block;flex-shrink:0;width:' . $n . 'px !important;height:' . $n . 'px !important;max-width:none !important"';
    $star  = fn (int $n) => '<svg viewBox="0 0 24 24" ' . $lock($n) . ' aria-hidden="true"><path d="M12 2.6l2.8 5.8 6.300.9-4.600 4.400 1.100 6.300L12 17l-5.600 3 1.100-6.300L2.900 9.300l6.300-.9z" fill="url(#tg-gold)" stroke="url(#tg-gold)" stroke-width="1.600" stroke-linejoin="round"/></svg>';
    $crown = fn (int $n) => '<svg viewBox="0 0 24 24" ' . $lock($n) . ' aria-hidden="true"><path d="M3.500 7.500l4.300 3.800L12 5l4.200 6.300 4.300-3.800-1.700 9.700H5.200z" fill="url(#tg-plum)" stroke="url(#tg-plum)" stroke-width="1.600" stroke-linejoin="round"/><path d="M6 20.200h12" stroke="#7443e0" stroke-width="2" stroke-linecap="round"/></svg>';
    $line  = fn (string $d, int $n = 16) => '<svg viewBox="0 0 24 24" ' . $lock($n) . ' fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
@endphp

<style>
    /* ── Telegram: phone first, self-contained, colours come from the layout ── */
    .tg { --tone:#f0900f; --tone-t:rgba(240,144,15,.12); position:relative; display:grid; grid-template-columns:minmax(0,1fr); gap:20px; color:var(--ink); }
    .tg[data-on="premium"] { --tone:#8257e6; --tone-t:rgba(130,87,230,.12); }
    .dark .tg[data-on="premium"] { --tone:#a98bf5; --tone-t:rgba(169,139,245,.16); }
    .tg, .tg *, .tgd, .tgd * { box-sizing:border-box; }
    .tg [hidden], .tgd [hidden] { display:none !important; }
    .tg p, .tg h2, .tgd p, .tgd h2 { margin:0; }
    .tg a { text-decoration:none; }
    .tg button { font-family:inherit; -webkit-tap-highlight-color:transparent; touch-action:manipulation; }
    .tg-num { font-variant-numeric:tabular-nums; letter-spacing:-.02em; }
    .tg-form { display:grid; grid-template-columns:minmax(0,1fr); gap:16px; min-width:0; }
    .tg-form > *, .tg-side { animation:tg-rise .45s var(--ease) backwards; }
    .tg-form > *:nth-child(2) { animation-delay:.05s; }
    .tg-form > *:nth-child(3), .tg-side { animation-delay:.1s; }
    @media (max-width:1023px) { .app-wa { display:none; } }   /* would cover the pay bar; still in More */

    /* History sits on the page title's line on phones */
    .tg-hist { position:absolute; top:-41px; right:0; display:inline-flex; align-items:center; gap:5px; height:32px; font-size:12.5px; font-weight:600; color:var(--accent); animation:none !important; }

    @media (min-width:640px) { .tg { max-width:600px; margin:0 auto; } }
    @media (min-width:1024px) {
        .tg { grid-template-columns:minmax(0,1fr) 340px; gap:28px; align-items:start; max-width:1000px; margin:0; }
        .tg-hist { display:none; }
    }

    /* Stars or Premium */
    .tg-kinds { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:9px; }
    .tg-kind { position:relative; display:flex; align-items:center; gap:10px; min-width:0; padding:11px 12px; border:1.5px solid var(--line); border-radius:18px; background:var(--surface); color:var(--ink); text-align:left; cursor:pointer;
        transition:border-color .25s, background .25s, transform .15s; }
    .tg-kind:active { transform:scale(.97); }
    .tg-kind-ico { display:grid; place-items:center; width:42px; height:42px; flex-shrink:0; border-radius:14px; background:var(--bg); transition:background .25s, transform .35s var(--ease); }
    .tg-kind > span:last-child { min-width:0; }
    .tg-kind b { display:block; font-size:14px; font-weight:700; letter-spacing:-.02em; line-height:1.3; }
    .tg-kind small { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:11.5px; color:var(--muted); }
    .tg-kind[aria-selected="true"] { border-color:var(--tone); background:linear-gradient(135deg, var(--tone-t), transparent 85%), var(--surface); }
    .tg-kind[aria-selected="true"] .tg-kind-ico { background:var(--tone-t); transform:rotate(-7deg) scale(1.05); }

    .tg .tg-label { display:flex; align-items:baseline; justify-content:space-between; gap:10px; margin:0 0 8px; font-size:13px; font-weight:700; letter-spacing:-.01em; color:var(--ink); }
    .tg-label small { font-size:11.5px; font-weight:500; letter-spacing:0; color:var(--muted); }

    /* Inputs: 16px typed text, so iPhones do not zoom */
    .tg-in { display:flex; align-items:center; height:50px; padding:0 6px 0 14px; border:1.5px solid var(--line); border-radius:16px; background:var(--surface); color:var(--muted); transition:border-color .2s, box-shadow .2s; }
    .tg-in:focus-within { border-color:var(--tone); box-shadow:0 0 0 4px var(--tone-t); }
    .tg-in.is-bad { border-color:var(--blue); animation:tg-shake .4s ease; }
    .tg-at { font-size:16px; font-weight:700; }
    .tg .tg-in input { flex:1; min-width:0; height:100%; margin:0; padding:0 8px 0 7px; border:0; outline:0; background:transparent; box-shadow:none; color:var(--ink); font-size:16px; font-weight:600; }
    .tg .tg-in input::placeholder { color:var(--muted); opacity:.8; font-size:14px; font-weight:400; }
    .tg-paste { flex-shrink:0; height:36px; padding:0 14px; border:0; border-radius:11px; background:var(--bg); color:var(--ink); font-size:12px; font-weight:700; cursor:pointer; }
    .tg-paste:active { transform:scale(.95); }
    /* Username check: spinner, tick or cross inside the box */
    .tg-seen { display:none; place-items:center; width:26px; height:26px; margin-right:6px; flex-shrink:0; border-radius:50%; }
    .tg-seen svg { display:none !important; }
    .tg-in[data-v="checking"] .tg-seen, .tg-in[data-v="ok"] .tg-seen, .tg-in[data-v="unsure"] .tg-seen, .tg-in[data-v="bad"] .tg-seen { display:grid; }
    .tg-in[data-v="checking"] .tg-seen { width:20px; height:20px; margin-right:9px; border:2.5px solid var(--tone-t); border-top-color:var(--tone); animation:tg-spin .7s linear infinite; }
    .tg-in[data-v="ok"] { border-color:var(--mint); }
    .tg-in[data-v="ok"] .tg-seen { background:var(--mint-t); color:var(--mint); animation:tg-pop .4s var(--ease); }
    .tg-in[data-v="ok"] .tg-seen .is-ok { display:block !important; }
    .tg-in[data-v="unsure"] .tg-seen { background:rgba(245,165,36,.16); color:#a4650b; }
    .dark .tg-in[data-v="unsure"] .tg-seen { color:#fbbf24; }
    .tg-in[data-v="bad"] { border-color:var(--blue); }
    .tg-in[data-v="bad"] .tg-seen { background:var(--blue-t); color:var(--accent); }
    .tg-in[data-v="unsure"] .tg-seen .is-no, .tg-in[data-v="bad"] .tg-seen .is-no { display:block !important; }
    .tg-hint.is-ok { font-weight:600; color:var(--mint); }
    .tg-hint.is-unsure { font-weight:600; color:#a4650b; }
    .dark .tg-hint.is-unsure { color:#fbbf24; }
    .tg-worth { flex-shrink:0; padding-right:9px; font-size:13px; font-weight:700; color:var(--mint); }
    .tg-hint { margin-top:7px !important; font-size:11.5px; line-height:1.45; color:var(--muted); }
    .tg-bad { margin-top:7px !important; font-size:12px; font-weight:600; line-height:1.4; color:var(--accent); }
    .tg-again { display:flex; gap:7px; margin-top:8px; overflow-x:auto; scrollbar-width:none; }
    .tg-again::-webkit-scrollbar { display:none; }
    .tg-again button { flex-shrink:0; height:34px; padding:0 13px; border:1px solid var(--line); border-radius:999px; background:var(--surface); color:var(--ink); font-size:12px; font-weight:600; cursor:pointer; }
    .tg-again button:active { transform:scale(.95); }

    /* Amounts and plans */
    .tg-grid { display:grid; grid-template-columns:repeat(3, minmax(0,1fr)); gap:8px; }
    .tg-pack { position:relative; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:3px; min-width:0; min-height:62px; padding:9px 4px; border:1.5px solid var(--line); border-radius:16px; background:var(--surface); color:var(--ink); text-align:center; cursor:pointer;
        transition:border-color .2s, background .2s, transform .15s; }
    .tg-pack:active { transform:scale(.95); }
    @media (hover:hover) { .tg-pack:hover, .tg-kind:hover { border-color:color-mix(in srgb, var(--tone) 55%, var(--line)); } }
    .tg-pack b { display:flex; align-items:center; gap:4px; font-size:14.5px; font-weight:800; line-height:1.25; }
    .tg-pack em { max-width:100%; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:12px; font-style:normal; font-weight:600; color:var(--muted); }
    .tg-pack[aria-checked="true"] { border-color:var(--tone); background:linear-gradient(var(--tone-t), var(--tone-t)), var(--surface); }
    .tg-pack[aria-checked="true"] em { color:var(--ink); }
    .tg-pack[aria-checked="true"] svg { animation:tg-pop .45s var(--ease); }
    /* small tick on the chosen one */
    .tg-pack::after { content:""; position:absolute; top:-6px; right:-5px; width:18px; height:18px; border-radius:50%; border:2px solid var(--bg); transform:scale(0); transition:transform .25s var(--ease);
        background:var(--tone) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23fff' stroke-width='4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m5 12.5 4.5 4.500L19 7.500'/%3E%3C/svg%3E") center / 11px no-repeat; }
    .tg-pack[aria-checked="true"]::after { transform:none; }
    .tg-or { margin-top:10px; }
    .is-plans .tg-pack { min-height:132px; gap:4px; padding:14px 4px 11px; border-radius:18px; }
    .is-plans .tg-pack b { flex-direction:column; gap:0; margin-top:4px; font-size:20px; line-height:1.1; }
    .is-plans .tg-pack b small { font-size:11.5px; font-weight:600; color:var(--muted); letter-spacing:0; }
    .is-plans .tg-pack em { font-size:13px; font-weight:700; color:var(--ink); }
    .is-plans .tg-pack > small { font-size:10.5px; color:var(--muted); }
    .tg-save { padding:2px 7px; border-radius:999px; background:var(--mint-t); color:var(--mint); font-size:10.5px; font-weight:700; font-style:normal; white-space:nowrap; }

    /* Pay bar: stays above the bottom nav on phones */
    .tg-bar { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:9px 9px 9px 16px; border:1px solid var(--line); border-radius:20px; background:var(--surface);
        box-shadow:0 14px 30px -14px rgba(15,23,42,.35); }
    .dark .tg-bar { box-shadow:0 14px 30px -10px rgba(0,0,0,.8); }
    /* It only floats once something is chosen, so it never hides the choices */
    .tg-bar.is-on { position:sticky; z-index:5; bottom:calc(var(--tabbar) + env(safe-area-inset-bottom, 0px) + 9px); }
    @media (min-width:1024px) { .tg-bar, .tg-bar.is-on { position:static; box-shadow:none; } }
    .tg-bar > div { min-width:0; }
    .tg-bar b { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:18px; font-weight:800; line-height:1.25; }
    .tg-bar small { display:block; font-size:11.5px; line-height:1.35; color:var(--muted); }
    .tg-bar small.is-bad { font-weight:600; color:var(--accent); }
    .tg-btn { display:inline-flex; align-items:center; justify-content:center; gap:7px; flex-shrink:0; height:48px; padding:0 24px; border:0; border-radius:15px; background:var(--blue); color:#fff !important; font-size:14px; font-weight:700; cursor:pointer; transition:background .2s, transform .15s, opacity .2s; }
    .tg-btn:hover { background:var(--blue-2); }
    .tg-btn:active { transform:scale(.96); }
    .tg-btn:disabled { opacity:.4; cursor:not-allowed; transform:none; }

    /* Orders */
    .tg-side { min-width:0; scroll-margin-top:12px; }
    .tg-list { overflow:hidden; border:1px solid var(--line); border-radius:18px; background:var(--surface); }
    .tg-row { display:flex; align-items:center; gap:11px; padding:10px 13px; }
    .tg-row + .tg-row { border-top:1px solid var(--line); }
    .tg-row-ico { display:grid; place-items:center; width:36px; height:36px; flex-shrink:0; border-radius:12px; background:var(--bg); }
    .tg-row-main { flex:1; min-width:0; }
    .tg-row-main b, .tg-row-main small { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .tg-row-main b { font-size:13px; font-weight:600; }
    .tg-row-main small { margin-top:1px; font-size:11.5px; color:var(--muted); }
    .tg-row-end { flex-shrink:0; text-align:right; font-size:13px; font-weight:700; }
    .tg-state { display:block; margin-top:1px; font-size:11.5px; font-weight:600; color:var(--muted); }
    .tg-state[data-s="delivered"] { color:var(--mint); }
    .tg-state[data-s="pending"], .tg-state[data-s="processing"], .tg-state[data-s="review"] { color:#a4650b; }
    .dark .tg-state[data-s="pending"], .dark .tg-state[data-s="processing"], .dark .tg-state[data-s="review"] { color:#fbbf24; }
    .tg-none { padding:24px 18px; text-align:center; font-size:12.5px; line-height:1.5; color:var(--muted); }
    .tg-none b { display:block; margin-bottom:2px; font-size:14px; color:var(--ink); }

    /* Confirm sheet */
    .tgd { position:fixed; inset:auto 0 0; width:100%; max-width:none; max-height:90vh; max-height:90dvh; margin:0; padding:10px 18px calc(16px + env(safe-area-inset-bottom, 0px)); border:0; border-radius:26px 26px 0 0; overflow-y:auto; overscroll-behavior:contain; background:var(--surface); color:var(--ink); }
    .tgd::before { content:""; display:block; width:44px; height:5px; margin:0 auto 14px; border-radius:5px; background:var(--line); }
    .tgd[open] { animation:tg-up .36s var(--ease); }
    .tgd::backdrop { background:rgba(8,12,28,.55); }
    @media (min-width:640px) { .tgd { inset:0; width:380px; height:max-content; margin:auto; padding:22px 20px 16px; border-radius:24px; } .tgd::before { display:none; } .tgd[open] { animation-name:tg-rise; } }
    .tgd-ico { display:grid; place-items:center; width:62px; height:62px; margin:0 auto 11px; border-radius:21px; background:var(--bg); }
    .tgd-ico.is-ok { background:var(--mint); color:#fff; border-radius:50%; animation:tg-pop .45s var(--ease), tg-ring 1s ease-out .25s; }
    .tgd-ico.is-no { background:var(--blue-t); color:var(--accent); border-radius:50%; }
    .tgd-spin { width:30px; height:30px; border-radius:50%; border:3.5px solid var(--blue-t); border-top-color:var(--blue); animation:tg-spin .75s linear infinite; }
    .tgd h2 { text-align:center; font-size:17px; font-weight:800; letter-spacing:-.025em; }
    .tgd-text { margin-top:5px !important; text-align:center; font-size:13px; line-height:1.5; color:var(--muted); }
    .tgd dl { margin:14px 0 0; padding:3px 14px; border-radius:16px; background:var(--bg); font-size:13px; }
    .tgd dl div { display:flex; justify-content:space-between; gap:14px; padding:10px 0; }
    .tgd dl div + div { border-top:1px solid var(--line); }
    .tgd dt { color:var(--muted); }
    .tgd dd { min-width:0; margin:0; font-weight:700; text-align:right; overflow-wrap:anywhere; }
    .tgd-rules { display:grid; gap:9px; margin:14px 0 0; padding:0; list-style:none; counter-reset:n; text-align:left; }
    .tgd-rules li { display:flex; gap:10px; font-size:12.5px; line-height:1.5; color:var(--muted); counter-increment:n; }
    .tgd-rules li::before { content:counter(n); display:grid; place-items:center; width:21px; height:21px; flex-shrink:0; border-radius:50%; background:var(--peach); color:var(--accent); font-size:11px; font-weight:800; }
    .tgd-rules b { color:var(--ink); font-weight:700; }
    .tgd .tg-btn { width:100%; height:50px; margin-top:14px; }
    .tgd-alt { display:block; width:100%; height:44px; margin-top:4px; border:0; border-radius:15px; background:transparent; color:var(--muted); font-size:13px; font-weight:700; cursor:pointer; }

    .tg button:focus-visible, .tg a:focus-visible, .tgd button:focus-visible { outline:3px solid var(--accent); outline-offset:2px; }

    /* Very small phones */
    @media (max-width:359px) {
        .tg-kind { gap:8px; padding:9px; } .tg-kind-ico { width:36px; height:36px; border-radius:12px; }
        .tg-pack b { font-size:13px; } .tg-pack em { font-size:11px; }
        .is-plans .tg-pack em { font-size:12px; }
        .tg-bar { padding-left:13px; } .tg-bar b { font-size:16px; } .tg-btn { padding:0 18px; }
    }
    /* Phones on their side: give the bar's space back */
    @media (max-height:500px) and (max-width:1023px) { .tg-bar.is-on { position:static; } }

    @keyframes tg-rise  { from { opacity:0; transform:translateY(12px); } }
    @keyframes tg-up    { from { transform:translateY(100%); } }
    @keyframes tg-pop   { from { transform:scale(.6); } 60% { transform:scale(1.18); } }
    @keyframes tg-ring  { from { box-shadow:0 0 0 0 var(--mint); } to { box-shadow:0 0 0 22px transparent; } }
    @keyframes tg-spin  { to { transform:rotate(360deg); } }
    @keyframes tg-shake { 25% { transform:translateX(-6px); } 50% { transform:translateX(5px); } 75% { transform:translateX(-3px); } }
    @media (prefers-reduced-motion: reduce) { .tg *, .tgd, .tgd * { animation:none !important; transition:none !important; } .tgd .tgd-spin { animation:tg-spin 1.6s linear infinite !important; } }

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

<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
    <linearGradient id="tg-gold" x1="0" y1="0" x2=".4" y2="1"><stop stop-color="#ffd166"/><stop offset="1" stop-color="#f0900f"/></linearGradient>
    <linearGradient id="tg-plum" x1="0" y1="0" x2=".4" y2="1"><stop stop-color="#b493ff"/><stop offset="1" stop-color="#7443e0"/></linearGradient>
</defs></svg>

<div class="tg" id="tg" data-on="{{ $tab }}">
    <a href="#tg-history" class="tg-hist">{!! $line('<circle cx="12" cy="12" r="9"/><path d="M12 7.5V12l3 2"/>', 15) !!}{{ __('History') }}</a>

    <section class="tc">
        <svg class="app-bars" viewBox="0 0 120 100" aria-hidden="true"><rect x="0" y="58" width="24" height="60" rx="12"/><rect x="32" y="36" width="24" height="80" rx="12"/><rect x="64" y="10" width="24" height="110" rx="12"/><circle class="app-bars-dot" cx="108" cy="8" r="17"/></svg>
        <p class="tc-t">{{ __('Send Telegram Stars or Premium.') }}</p>
        <p class="tc-s">{{ __('To yourself or a friend. All you need is the username.') }}</p>
    </section>

    @if (! $stars && ! $premium)
        <div class="tg-list tg-none">
            <b>{{ __('Not available right now') }}</b>
            {{ __('Stars and Premium will be back soon. Please check again in a few minutes.') }}
        </div>
    @else
        <form class="tg-form" id="tg-form" novalidate>
            {{-- 1. What --}}
            <div class="tg-kinds" role="tablist" aria-label="{{ __('What to send') }}">
                <button type="button" class="tg-kind" role="tab" id="tg-tab-stars" aria-controls="tg-stars" data-tab="stars" aria-selected="{{ $tab === 'stars' ? 'true' : 'false' }}">
                    <span class="tg-kind-ico">{!! $star(26) !!}</span>
                    <span><b>{{ __('Stars') }}</b><small class="tg-num" id="tg-from-stars">{{ __('Sold out') }}</small></span>
                </button>
                <button type="button" class="tg-kind" role="tab" id="tg-tab-premium" aria-controls="tg-premium" data-tab="premium" aria-selected="{{ $tab === 'premium' ? 'true' : 'false' }}">
                    <span class="tg-kind-ico">{!! $crown(26) !!}</span>
                    <span><b>{{ __('Premium') }}</b><small class="tg-num" id="tg-from-premium">{{ __('Sold out') }}</small></span>
                </button>
            </div>

            {{-- 2. Who --}}
            <div>
                <label class="tg-label" for="tg-to">{{ __('Send to') }} <small>{{ __('No login needed') }}</small></label>
                <div class="tg-in" id="tg-to-box">
                    <span class="tg-at" aria-hidden="true">@</span>
                    <input id="tg-to" type="text" autocomplete="off" autocapitalize="none" autocorrect="off" spellcheck="false" enterkeyhint="done" maxlength="80" placeholder="{{ __('Telegram username') }}" aria-describedby="tg-hint tg-bad">
                    <span class="tg-seen" aria-hidden="true">
                        <svg class="is-ok" viewBox="0 0 24 24" width="14" height="14" style="width:14px !important;height:14px !important" fill="none" stroke="currentColor" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
                        <svg class="is-no" viewBox="0 0 24 24" width="14" height="14" style="width:14px !important;height:14px !important" fill="none" stroke="currentColor" stroke-width="3.4" stroke-linecap="round"><path d="M12 5v8M12 18.500v.1"/></svg>
                    </span>
                    <button type="button" class="tg-paste" id="tg-paste" hidden>{{ __('Paste') }}</button>
                </div>
                <p class="tg-bad" id="tg-bad" role="alert" hidden></p>
                <p class="tg-hint" id="tg-hint" aria-live="polite"></p>
                @if ($recent->isNotEmpty())
                    <div class="tg-again" aria-label="{{ __('Sent before') }}">
                        @foreach ($recent as $name)
                            <button type="button" data-name="{{ $name }}">{{ $name }}</button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- 3. How much --}}
            <div>
                <div id="tg-stars" role="tabpanel" aria-labelledby="tg-tab-stars" @if ($tab !== 'stars') hidden @endif>
                    @if ($stars)
                        <p class="tg-label" id="tg-l1">{{ __('How many Stars?') }}</p>
                        <div class="tg-grid" role="radiogroup" aria-labelledby="tg-l1">
                            @foreach ($packs as $q)
                                <button type="button" class="tg-pack" role="radio" aria-checked="false" data-qty="{{ $q }}">
                                    <b class="tg-num">{!! $star(15) !!}{{ number_format($q) }}</b><em class="tg-num" data-price></em>
                                </button>
                            @endforeach
                        </div>
                        <div class="tg-in tg-or">
                            {!! $star(18) !!}
                            <input id="tg-qty" type="text" inputmode="numeric" autocomplete="off" enterkeyhint="done" maxlength="9" placeholder="{{ __('Or type an amount') }}" aria-label="{{ __('Number of Stars') }}" aria-describedby="tg-range">
                            <span class="tg-worth tg-num" id="tg-worth"></span>
                        </div>
                        <p class="tg-hint" id="tg-range">{{ __('From :min to :max Stars', ['min' => number_format($stars['min']), 'max' => number_format($stars['max'])]) }}</p>
                    @else
                        <p class="tg-list tg-none">{{ __('Stars are not available right now.') }}</p>
                    @endif
                </div>

                <div id="tg-premium" role="tabpanel" aria-labelledby="tg-tab-premium" @if ($tab !== 'premium') hidden @endif>
                    @if ($premium)
                        <p class="tg-label" id="tg-l2">{{ __('How long?') }}</p>
                        <div class="tg-grid is-plans" role="radiogroup" aria-labelledby="tg-l2" id="tg-plans"></div>
                    @else
                        <p class="tg-list tg-none">{{ __('Premium is not available right now.') }}</p>
                    @endif
                </div>
            </div>

            {{-- 4. Pay --}}
            <div class="tg-bar" id="tg-bar">
                <div><b class="tg-num" id="tg-total"></b><small id="tg-note" aria-live="polite"></small></div>
                <button type="submit" class="tg-btn" id="tg-next" disabled>{{ __('Continue') }}</button>
                <a href="{{ route('wallet.index') }}" class="tg-btn" id="tg-fund" hidden>{{ __('Add funds') }}</a>
            </div>
        </form>
    @endif

    <section class="tg-side" id="tg-history">
        <h2 class="tg-label">{{ __('Your orders') }}</h2>
        <div class="tg-list">
            @forelse ($orders as $o)
                <div class="tg-row" @if ($o['open']) data-open="{{ $o['ref'] }}" @endif>
                    <span class="tg-row-ico">{!! $o['stars'] ? $star(20) : $crown(20) !!}</span>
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
    <ol class="tgd-rules" id="tgd-rules" hidden></ol>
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
        'urls' => ['check' => route('telegram.check'), 'buy' => route('telegram.purchase'), 'status' => url('/telegram/orders'), 'wallet' => route('wallet.index')],
        't' => [
            'months' => __(':n months'), 'mo' => __('months'), 'from' => __('From :p'), 'wallet' => __('Wallet: :p'), 'pickStars' => __('Choose how many Stars'), 'pickPlan' => __('Choose a plan'), 'perMonth' => __(':p/month'), 'save' => __('Save :n%'),
            'hintStars' => __('A person or a channel. Example: @name'), 'hintPremium' => __('A person only, not a channel or bot. Example: @name'),
            'badUser' => __('Enter a valid Telegram username, like @name.'), 'short' => __('You need :gap more in your wallet.'),
            'checking' => __('Checking the username…'), 'okUser' => __(':n found on Telegram'), 'okChat' => __(':n found. This is a channel or group.'), 'okBot' => __(':n found. This is a bot.'),
            'unsure' => __('We could not confirm this username. Check the spelling before you pay.'), 'unsurePay' => __('We could not confirm this username, so check it letter by letter. Telegram gifts cannot be taken back once sent.'),
            'twice' => __('Send it again?'), 'twiceGo' => __('Yes, pay :p again'), 'twiceNo' => __('No, go back'),
            'confirm' => __('Check before you pay'), 'confirmText' => __('Make sure the username is right. Telegram gifts cannot be taken back once sent.'),
            'pay' => __('Pay :p'), 'edit' => __('Go back'), 'busy' => __('Sending your order'), 'busyText' => __('Please keep this page open.'),
            'sent' => __('Order received'), 'sentText' => __('It is on its way and usually takes a few minutes. You can close this; we will keep working on it.'),
            'rulesSent' => [
                [__('Do not change the username until it arrives.'), __('The gift goes to the name you typed.')],
                [__('Do not order it again.'), __('Check this order first. We keep working on it even if you close the page.')],
                [__('Keep your password and login code to yourself.'), __('Nobody from our team will ever ask for them.')],
            ],
            'rulesDone' => [
                [__('Open Telegram now and check it.'), __('If it is not there, contact support with your order reference.')],
                [__('It cannot be taken back.'), __('Telegram does not reverse a gift that has been sent.')],
                [__('Keep your password and login code to yourself.'), __('Nobody from our team will ever ask for them.')],
            ],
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
    var tab = $('tg').dataset.on, qty = null, plan = null;
    var packs = document.querySelectorAll('.tg-pack[data-qty]'), input = $('tg-qty'), to = $('tg-to'), bad = $('tg-bad'), note = $('tg-note');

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
    function userError(msg) { bad.textContent = msg || ''; bad.hidden = !msg; $('tg-hint').hidden = !!msg; }
    function say(msg, isBad) { note.textContent = msg || ''; note.classList.toggle('is-bad', !!isBad); }
    function drawPlans() {
        var box = $('tg-plans');
        if (!box) return;
        var base = cat.premium[0];
        box.replaceChildren.apply(box, cat.premium.map(function (c) {
            var b = document.createElement('button');
            b.type = 'button'; b.className = 'tg-pack'; b.dataset.plan = c.service;
            b.setAttribute('role', 'radio'); b.setAttribute('aria-checked', c.service === plan ? 'true' : 'false');
            b.setAttribute('aria-label', fill(t.months, { n: c.months }) + ', ' + cash(c.total));
            var n = document.createElement('b'), u = document.createElement('small'); u.textContent = t.mo; n.append(String(c.months), u);
            var p = document.createElement('em'); p.className = 'tg-num'; p.textContent = cash(c.total);
            var save = Math.floor((1 - (c.total / c.months) / (base.total / base.months)) * 100), last;
            if (save > 0) { last = document.createElement('i'); last.className = 'tg-save'; last.textContent = fill(t.save, { n: save }); }
            else { last = document.createElement('small'); last.className = 'tg-num'; last.textContent = fill(t.perMonth, { p: cash(Math.round(c.total / c.months)) }); }
            b.append(icon('tg-i-crown-s'), n, p, last);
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
        if (cat.stars) $('tg-from-stars').textContent = fill(t.from, { p: cash(starPrice(cat.stars.min)) });
        if (cat.premium.length) $('tg-from-premium').textContent = fill(t.from, { p: cash(cat.premium[0].total) });
        if ($('tg-worth')) $('tg-worth').textContent = input.value && starPrice(qty) ? cash(starPrice(qty)) : '';
        var x = pick(), short = !!x && x.total > balance;
        $('tg-total').textContent = cash(x ? x.total : 0);
        $('tg-bar').classList.toggle('is-on', !!x);
        $('tg-next').disabled = !x; $('tg-next').hidden = short; $('tg-fund').hidden = !short;
        if (short) say(fill(t.short, { gap: cash(Math.ceil(x.total - balance)) }), true);
        else say(x ? fill(t.wallet, { p: cash(Math.floor(balance)) }) : tab === 'stars' ? t.pickStars : t.pickPlan);
    }
    packs.forEach(function (b) { b.addEventListener('click', function () { qty = Number(b.dataset.qty); input.value = ''; draw(); }); });
    if (input) input.addEventListener('input', function () { input.value = input.value.replace(/\D/g, ''); qty = input.value ? Number(input.value) : null; draw(); });
    to.addEventListener('input', function () { $('tg-to-box').classList.remove('is-bad'); lookup(650); });
    document.querySelectorAll('[data-name]').forEach(function (b) {
        b.addEventListener('click', function () { to.value = b.dataset.name.replace('@', ''); to.dispatchEvent(new Event('input')); });
    });
    if (navigator.clipboard && navigator.clipboard.readText) {
        $('tg-paste').hidden = false;
        $('tg-paste').addEventListener('click', function () {
            navigator.clipboard.readText().then(function (v) { to.value = v.trim().slice(0, 80); to.dispatchEvent(new Event('input')); }).catch(function () { to.focus(); });
        });
    }
    // Enter only closes the keyboard; paying always takes a tap on Continue.
    [to, input].forEach(function (n) { if (n) n.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); n.blur(); } }); });
    document.querySelectorAll('[data-tab]').forEach(function (b) {
        b.addEventListener('click', function () {
            tab = b.dataset.tab; $('tg').dataset.on = tab;
            document.querySelectorAll('[data-tab]').forEach(function (o) { o.setAttribute('aria-selected', o === b ? 'true' : 'false'); });
            $('tg-stars').hidden = tab !== 'stars'; $('tg-premium').hidden = tab !== 'premium';
            draw(); lookup(0);   // Premium has its own rule: people only
        });
    });

    /* ── Checking the username ── */
    var box = $('tg-to-box'), hint = $('tg-hint'), known = {}, seen = { state: '' }, timer = null, waiting = false;
    var canPaste = !$('tg-paste').hidden, nextLabel = $('tg-next').textContent;

    function mark(state, msg) {
        seen = { state: state };
        if (state) box.dataset.v = state; else delete box.dataset.v;
        $('tg-paste').hidden = !canPaste || !!to.value;
        userError(state === 'bad' ? msg : '');
        hint.className = 'tg-hint' + (state === 'ok' ? ' is-ok' : state === 'unsure' ? ' is-unsure' : '');
        hint.textContent = state === 'bad' ? '' : msg || (tab === 'stars' ? t.hintStars : t.hintPremium);
        if (!waiting || state === 'checking') return;
        waiting = false; $('tg-next').textContent = nextLabel; $('tg-next').disabled = !pick();
        if (state === 'ok' || state === 'unsure') confirmOrder(); else badUser(msg || t.badUser);
    }
    function settle(d, name) {
        if (!d.valid) return mark('bad', d.message);
        if (!d.sure) return mark('unsure', t.unsure);
        mark('ok', fill(d.type === 'chat' ? t.okChat : d.type === 'bot' ? t.okBot : t.okUser, { n: name }));
    }
    function lookup(delay) {
        clearTimeout(timer);
        var name = user(), kind = tab, key = name && kind + name.toLowerCase();
        if (!name) return mark('');
        if (known[key]) return settle(known[key], name);
        mark('checking', t.checking);
        timer = setTimeout(function () {
            var still = function () { var n = user(); return n && tab + n.toLowerCase() === key; };   // ignore late answers
            call(cfg.urls.check, { kind: kind, recipient: name }).then(function (r) {
                if (r.ok) { if (r.json.data.sure) known[key] = r.json.data; if (still()) settle(r.json.data, name); }
                else if (still()) mark('unsure', t.unsure);
            }).catch(function () { if (still()) mark('unsure', t.unsure); });
        }, delay);
    }
    to.addEventListener('blur', function () { if (to.value.trim() && !user()) mark('bad', t.badUser); });

    drawPlans(); draw(); lookup(0);

    /* ── Paying ── */
    var order = null, busy = false, finished = false, unsure = null;
    function id() {
        var a = new Uint8Array(16); crypto.getRandomValues(a);
        return Array.prototype.map.call(a, function (x) { return ('0' + x.toString(16)).slice(-2); }).join('');
    }
    function badUser(msg) {
        waiting = false; mark('bad', msg); $('tg-to-box').classList.remove('is-bad'); void $('tg-to-box').offsetWidth; $('tg-to-box').classList.add('is-bad');
        to.focus({ preventScroll: true }); $('tg-to-box').scrollIntoView({ block: 'center', behavior: 'smooth' });
    }
    function show(o) {
        var i = $('tgd-ico');
        i.className = 'tgd-ico' + (o.cls ? ' ' + o.cls : '');
        if (o.spin) { var s = document.createElement('div'); s.className = 'tgd-spin'; i.replaceChildren(s); } else i.replaceChildren(icon(o.icon));
        $('tgd-title').textContent = o.title; $('tgd-text').textContent = o.text || '';
        $('tgd-list').hidden = !o.list;
        $('tgd-rules').hidden = !o.rules;
        $('tgd-rules').replaceChildren.apply($('tgd-rules'), (o.rules || []).map(function (r) {
            var li = document.createElement('li'), s = document.createElement('span'), b = document.createElement('b');
            b.textContent = r[0]; s.append(b, ' ' + r[1]); li.append(s); return li;
        }));
        $('tgd-go').hidden = !o.go; $('tgd-go').textContent = o.go || ''; $('tgd-go').onclick = o.onGo || null;
        $('tgd-alt').hidden = !o.alt; $('tgd-alt').textContent = o.alt || ''; $('tgd-alt').onclick = function () { dlg.close(); };
    }
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var x = pick(), name = user();
        if (!x || busy) return;
        if (x.total > balance) return draw();
        if (!name) return badUser(t.badUser);
        if (seen.state === 'bad') return badUser(bad.textContent);
        // Still checking: wait for the answer, then carry on by itself.
        if (seen.state === 'checking') { waiting = true; $('tg-next').textContent = t.checking.replace(/ .*/, '…'); $('tg-next').disabled = true; return; }
        confirmOrder();
    });
    function confirmOrder() {
        var x = pick(), name = user();
        if (!x || !name || busy || dlg.open || x.total > balance) return;
        x.to = name;
        // The last try had no answer and this is the same gift: use its id, so it can never be paid twice.
        x.id = unsure && unsure.service === x.service && unsure.quantity === x.quantity && unsure.to === name ? unsure.id : id();
        order = x; finished = false;   // one id per order: a repeat never charges twice
        $('tgd-item').textContent = x.name; $('tgd-to').textContent = name; $('tgd-total').textContent = cash(x.total);
        show({ icon: x.stars ? 'tg-i-star' : 'tg-i-crown', title: t.confirm, text: seen.state === 'unsure' ? t.unsurePay : t.confirmText, list: true, go: fill(t.pay, { p: cash(x.total) }), onGo: pay, alt: t.edit });
        dlg.showModal();
    }
    function pay() {
        if (busy) return;
        busy = true;
        show({ spin: true, title: t.busy, text: t.busyText });
        call(cfg.urls.buy, { service: order.service, quantity: order.quantity, recipient: order.to, expected: order.total, request_id: order.id, again: !!order.again }).then(function (r) {
            busy = false;
            if (r.http >= 500) throw new Error('server');   // unknown outcome: offer a safe retry
            unsure = r.json.code === 'IN_PROGRESS' ? order : null;   // the first tap is still running: keep its id
            if (r.ok) { result(r.json.data); return; }
            if (r.json.code === 'DUPLICATE') {
                order.again = true; order.id = id();
                show({ icon: 'tg-i-no', cls: 'is-no', title: t.twice, text: r.json.message, list: true, go: fill(t.twiceGo, { p: cash(order.total) }), onGo: pay, alt: t.twiceNo });
                return;
            }
            dlg.close();
            var j = r.json, msg = r.http === 419 || r.http === 401 ? t.expired : r.http === 429 && !j.code ? t.slow : j.message || t.oops;
            if (j.code === 'PRICE_CHANGED' && j.data && j.data.catalog) { cat = j.data.catalog; drawPlans(); draw(); }
            if (j.code === 'BAD_USERNAME') badUser(msg); else say(msg, true);
        }).catch(function () {
            busy = false; unsure = order;
            show({ icon: 'tg-i-no', cls: 'is-no', title: t.oops, text: t.net, list: true, go: t.retry, onGo: pay });
        });
    }
    function result(d) {
        var o = d.order; finished = true; setBalance(d.balance);
        if (o.status === 'delivered') show({ icon: 'tg-i-ok', cls: 'is-ok', title: t.done, text: fill(t.doneText, { item: order.name, to: o.recipient }), rules: t.rulesDone, go: t.again, onGo: function () { dlg.close(); } });
        else if (o.status === 'refunded') show({ icon: 'tg-i-no', cls: 'is-no', title: t.no, text: (d.message ? d.message + ' ' : '') + fill(t.back, { p: o.refunded }), go: t.close, onGo: function () { dlg.close(); } });
        else if (o.status === 'partial') show({ icon: 'tg-i-no', cls: 'is-no', title: t.partial, text: fill(t.partialText, { p: o.refunded }), go: t.close, onGo: function () { dlg.close(); } });
        else if (o.status === 'review') show({ icon: 'tg-i-no', cls: 'is-no', title: t.review, text: t.reviewText, go: t.close, onGo: function () { dlg.close(); } });
        else { show({ icon: order.stars ? 'tg-i-star' : 'tg-i-crown', title: t.sent, text: t.sentText, rules: t.rulesSent, go: t.close, onGo: function () { dlg.close(); } }); watch(o.ref, 0); }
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