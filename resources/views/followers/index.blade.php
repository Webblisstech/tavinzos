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
    $logos  = is_file($file = resource_path('brand-logos.php')) ? require $file : [];
    $search = '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.500 4.500"/>';
@endphp

<style>
    /* ── Grow followers: one short order form, with every package behind the search ── */
    .gr { position:relative; display:grid; grid-template-columns:minmax(0,1fr); gap:20px; color:var(--ink); }
    .gr, .gr *, .grd, .grd *, .grs, .grs * { box-sizing:border-box; }
    .gr [hidden], .grd [hidden], .grs [hidden] { display:none !important; }
    .gr p, .gr h2, .grd p, .grd h2, .grs p, .grs h2 { margin:0; }
    .gr a { text-decoration:none; }
    .gr button, .grs button, .grd button { font-family:inherit; -webkit-tap-highlight-color:transparent; touch-action:manipulation; cursor:pointer; }
    .gr-num { font-variant-numeric:tabular-nums; letter-spacing:-.02em; }
    .gr-form { display:grid; grid-template-columns:minmax(0,1fr); gap:12px; min-width:0; }
    .gr-form > *, .gr-side { animation:gr-rise .5s var(--ease) backwards; }
    .gr-form > *:nth-child(2) { animation-delay:.05s; }
    .gr-form > *:nth-child(3) { animation-delay:.1s; }
    .gr-form > *:nth-child(4) { animation-delay:.15s; }
    .gr-side { animation-delay:.2s; }
    @media (max-width:1023px) { .app-wa { display:none; } }   /* would cover the pay button; still in More */

    /* History sits on the page title's line on phones */
    .gr-hist { position:absolute; top:-41px; right:0; display:inline-flex; align-items:center; gap:5px; height:32px; font-size:12.5px; font-weight:600; color:var(--accent); }
    @media (min-width:640px) { .gr { max-width:560px; margin:0 auto; } }
    @media (min-width:1024px) {
        .gr { grid-template-columns:minmax(0,1fr) 340px; gap:28px; align-items:start; max-width:960px; margin:0; }
        .gr-hist { display:none; }
    }

    /* Search */
    .gr-find { display:flex; align-items:center; gap:9px; width:100%; height:46px; padding:0 15px; border:1px solid var(--line); border-radius:23px; background:var(--surface); color:var(--muted); font-size:13px; font-weight:500; text-align:left; transition:border-color .2s, transform .15s; }
    .gr-find:hover { border-color:var(--blue); }
    .gr-find:active { transform:scale(.985); }
    .gr-find svg { color:var(--accent); }

    /* Platforms: round, like stories */
    .gr-plats { display:flex; gap:4px; margin:0 -14px; padding:2px 10px; overflow-x:auto; scrollbar-width:none; scroll-padding:10px; }
    .gr-plats::-webkit-scrollbar { display:none; }
    @media (max-width:374px) { .gr-plats { margin:0 -10px; padding:2px 6px; } }   /* matches the layout's side space */
    @media (min-width:640px) { .gr-plats { flex-wrap:wrap; margin:0; padding:0; } }
    .gr-plat { flex:0 0 68px; min-width:0; padding:3px 0 2px; border:0; background:transparent; color:var(--muted); font-size:11px; font-weight:600; text-align:center; }
    .gr-plat > span { position:relative; display:grid; place-items:center; width:52px; height:52px; margin:0 auto 5px; border-radius:50%; background:var(--surface); box-shadow:inset 0 0 0 1px var(--line); transition:transform .3s var(--ease); }
    .gr-plat > span::after { content:""; position:absolute; inset:-3.5px; border:2.5px solid var(--blue); border-radius:50%; opacity:0; transform:scale(.8); transition:opacity .2s, transform .35s var(--ease); }
    .gr-plat:active > span { transform:scale(.92); }
    .gr-plat[aria-pressed="true"] { color:var(--ink); font-weight:700; }
    .gr-plat[aria-pressed="true"] > span { transform:scale(.94); }
    .gr-plat[aria-pressed="true"] > span::after { opacity:1; transform:none; }
    .gr-plat > span.has-logo, .grs-ico.has-logo { box-shadow:inset 0 0 0 1px rgba(255,255,255,.16); }
    .gr-plat > span svg, .gr-plat > span img { width:24px !important; height:24px !important; }

    /* The order card */
    .gr-card { min-width:0; border:1px solid var(--line); border-radius:22px; background:var(--surface); }
    .gr-goals { display:flex; padding:0 6px; border-bottom:1px solid var(--line); }
    .gr-goals button { position:relative; flex:1; min-width:0; height:44px; padding:0 2px; border:0; background:transparent; color:var(--muted); font-size:12.5px; font-weight:600; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; transition:color .2s; }
    .gr-goals button::after { content:""; position:absolute; left:22%; right:22%; bottom:0; height:3px; border-radius:3px 3px 0 0; background:var(--blue); transform:scaleX(0); transition:transform .3s var(--ease); }
    .gr-goals button[aria-pressed="true"] { color:var(--ink); font-weight:700; }
    .gr-goals button[aria-pressed="true"]::after { transform:none; }
    .gr-body { display:grid; grid-template-columns:minmax(0,1fr); gap:10px; padding:12px; }

    /* Chosen package */
    .gr-pack { display:block; width:100%; min-width:0; min-height:84px; padding:11px 13px; border:1.5px solid var(--blue); border-radius:16px; background:linear-gradient(var(--blue-t), var(--blue-t)), var(--surface); color:var(--ink); text-align:left; transition:transform .15s; }
    .gr-pack:active { transform:scale(.985); }
    .gr-pack.is-off { border-color:var(--line); background:var(--bg); }
    .gr-pack-top { display:flex; align-items:center; justify-content:space-between; gap:10px; font-size:11.5px; font-weight:600; color:var(--muted); }
    .gr-pack-top em { display:inline-flex; align-items:center; gap:3px; font-style:normal; font-weight:700; color:var(--accent); }
    .gr-pack-in { display:flex; align-items:flex-end; gap:12px; margin-top:4px; }
    .gr-pack-in > span:first-child { flex:1; min-width:0; }
    .gr-pack.is-new .gr-pack-in { animation:gr-in .35s var(--ease); }
    .gr-name { display:block; font-size:13px; font-weight:700; line-height:1.4; overflow-wrap:anywhere; }
    .gr-info { display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; margin-top:1px; font-size:11.5px; line-height:1.45; color:var(--muted); overflow-wrap:anywhere; }
    .gr-pack .gr-info { -webkit-line-clamp:4; }
    .gr-price { flex-shrink:0; text-align:right; font-size:14px; font-weight:800; line-height:1.3; }
    .gr-price small { display:block; font-size:10.5px; font-weight:500; letter-spacing:0; color:var(--muted); }
    .gr-wait { height:14px; margin-top:9px; border-radius:7px; background:linear-gradient(100deg, var(--line) 35%, var(--surface) 50%, var(--line) 65%) 0 0 / 260% 100%; animation:gr-load 1.2s linear infinite !important; }

    /* Fields: the label lives inside the box. 16px typed text, so iPhones do not zoom */
    .gr-field { display:flex; align-items:center; gap:8px; min-height:56px; padding:0 8px 0 14px; border:1.5px solid transparent; border-radius:16px; background:var(--bg); cursor:text; transition:border-color .2s, box-shadow .2s; }
    .gr-field:focus-within { border-color:var(--blue); box-shadow:0 0 0 4px var(--blue-t); }
    .gr-field.is-bad { border-color:var(--blue); animation:gr-shake .4s ease; }
    .gr-field > span { flex:1; min-width:0; padding:7px 0 5px; }
    .gr .gr-field label { display:flex; justify-content:space-between; gap:8px; margin:0; font-size:11px; font-weight:600; letter-spacing:0; line-height:1.4; color:var(--muted); }
    .gr-field label small { font-size:11px; font-weight:500; padding-right:6px; }
    .gr .gr-field input { display:block; width:100%; height:24px; margin:0; padding:0; border:0; outline:0; background:transparent; box-shadow:none; color:var(--ink); font-size:16px; font-weight:600; }
    .gr .gr-field input::placeholder { color:var(--muted); opacity:.75; font-size:14px; font-weight:400; }
    .gr-paste { flex-shrink:0; height:36px; padding:0 13px; border:0; border-radius:18px; background:var(--surface); color:var(--ink); font-size:12px; font-weight:700; }
    .gr-paste:active { transform:scale(.95); }
    .gr-hint, .gr-bad { margin:6px 3px 0 !important; font-size:11.5px; line-height:1.45; color:var(--muted); }
    .gr-bad { font-weight:600; color:var(--accent); }

    /* Is this account real? */
    .gr-seen { display:flex; align-items:center; gap:10px; margin-top:6px; padding:7px 7px 7px 13px; border-radius:14px; background:var(--bg); animation:gr-in .3s var(--ease) both; }
    .gr-seen::before { content:""; width:9px; height:9px; flex-shrink:0; border-radius:50%; background:var(--muted); }
    .gr-seen[data-s="found"] { background:var(--mint-t); }
    .gr-seen[data-s="found"]::before { background:var(--mint); }
    .gr-seen[data-s="unsure"]::before { background:#e79a1f; }
    .gr-seen[data-s="wait"]::before { animation:gr-blink .8s ease-in-out infinite alternate !important; }
    .gr-seen span { flex:1; min-width:0; }
    .gr-seen b { display:block; overflow:hidden; font-size:12.5px; font-weight:700; line-height:1.4; text-overflow:ellipsis; white-space:nowrap; }
    .gr-seen small { display:block; font-size:11.5px; line-height:1.4; color:var(--muted); }
    .gr .gr-seen a { flex-shrink:0; display:grid; place-items:center; height:36px; padding:0 13px; border-radius:18px; background:var(--surface); color:var(--ink); font-size:12px; font-weight:700; }

    /* Quick amounts */
    .gr-quick { display:grid; grid-template-columns:repeat(4, minmax(0,1fr)); gap:6px; margin-top:7px; }
    .gr-quick button { min-width:0; height:36px; padding:0 4px; border:1px solid var(--line); border-radius:18px; background:transparent; color:var(--ink); font-size:12px; font-weight:600; transition:background .2s, color .2s, transform .15s; }
    .gr-quick button:active { transform:scale(.95); }
    .gr-quick button[aria-pressed="true"] { border-color:var(--blue); background:var(--blue); color:#fff; font-weight:700; }

    /* One big pay button that carries the total. It floats above the bottom nav once there is something to pay */
    .gr-pay { z-index:5; }
    .gr-pay.is-on { position:sticky; bottom:calc(var(--tabbar) + env(safe-area-inset-bottom, 0px) + 9px); }
    @media (min-width:1024px) { .gr-pay.is-on { position:static; } }
    @media (max-height:500px) and (max-width:1023px) { .gr-pay.is-on { position:static; } }
    .gr .gr-go { display:flex; align-items:center; justify-content:space-between; gap:12px; width:100%; min-height:58px; padding:8px 8px 8px 20px; border:0; border-radius:29px; background:var(--blue); color:#fff; text-align:left; box-shadow:0 12px 26px -12px var(--blue); transition:background .25s, transform .15s; }
    .gr .gr-go:hover { background:var(--blue-2); }
    .gr .gr-go:active { transform:scale(.98); }
    .gr .gr-go:disabled { background:var(--surface); color:var(--muted); box-shadow:inset 0 0 0 1px var(--line); cursor:not-allowed; transform:none; }
    .gr-go > span:first-child { min-width:0; }
    .gr-go b { display:block; font-size:17px; font-weight:800; line-height:1.25; }
    .gr-go small { display:block; font-size:11.5px; font-weight:500; line-height:1.35; }
    .gr-go > span:last-child { display:inline-flex; align-items:center; gap:5px; flex-shrink:0; height:42px; padding:0 17px; border-radius:21px; background:rgba(255,255,255,.18); font-size:13.5px; font-weight:700; }
    .gr-go:disabled > span:last-child { background:var(--bg); }

    /* Orders */
    .gr-side { min-width:0; scroll-margin-top:12px; }
    .gr .gr-h { margin:0 0 8px; font-size:13.5px; font-weight:700; letter-spacing:-.01em; }
    .gr-list { overflow:hidden; border:1px solid var(--line); border-radius:20px; background:var(--surface); }
    .gr-row { display:flex; align-items:center; gap:11px; padding:10px 13px; }
    .gr-row + .gr-row { border-top:1px solid var(--line); }
    .gr-row-ico { display:grid; place-items:center; width:36px; height:36px; flex-shrink:0; border-radius:50%; background:var(--bg); color:var(--accent); }
    .gr-row-main { flex:1; min-width:0; }
    .gr-row-main b, .gr-row-main small { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .gr-row-main b { font-size:12.5px; font-weight:600; }
    .gr-row-main small { margin-top:1px; font-size:11.5px; color:var(--muted); }
    .gr-row-end { flex-shrink:0; text-align:right; font-size:12.5px; font-weight:700; }
    .gr-line { display:block; height:4px; margin-top:6px; border-radius:4px; background:var(--bg); overflow:hidden; }
    .gr-line i { display:block; height:100%; border-radius:inherit; background:var(--mint); transition:width .5s var(--ease); }
    .gr-state { display:block; margin-top:1px; font-size:11.5px; font-weight:600; color:var(--muted); }
    .gr-state[data-s="delivered"] { color:var(--mint); }
    .gr-state[data-s="new"], .gr-state[data-s="sending"], .gr-state[data-s="processing"], .gr-state[data-s="review"], .gr-state[data-s="partial"] { color:#a4650b; }
    .dark .gr-state[data-s="new"], .dark .gr-state[data-s="sending"], .dark .gr-state[data-s="processing"], .dark .gr-state[data-s="review"], .dark .gr-state[data-s="partial"] { color:#fbbf24; }
    .gr-none { padding:24px 18px; text-align:center; font-size:12.5px; line-height:1.5; color:var(--muted); }
    .gr-none b { display:block; margin-bottom:2px; font-size:14px; color:var(--ink); }
    .gr-more { display:block; width:100%; height:42px; border:0; background:transparent; color:var(--accent); font-size:12.5px; font-weight:700; }
    .gr-list > .gr-more { border-top:1px solid var(--line); }

    /* Search sheet: tall on phones, a window on computers */
    .grs { position:fixed; inset:auto 0 0; width:100%; max-width:none; height:calc(100vh - 34px); height:calc(100dvh - 34px); max-height:none; margin:0; padding:0; border:0; border-radius:26px 26px 0 0; overflow:hidden; background:var(--bg); color:var(--ink); }
    .grs[open] { display:flex; flex-direction:column; animation:gr-up .38s var(--ease); }
    .grs::backdrop, .grd::backdrop { background:rgba(8,12,28,.55); animation:gr-fade .25s ease; }
    @media (min-width:640px) { .grs { inset:0; width:540px; height:min(680px, 88vh); margin:auto; border-radius:26px; } .grs[open] { animation-name:gr-rise; } }
    .grs-head { padding:14px 14px 10px; border-bottom:1px solid var(--line); background:var(--surface); }
    .grs-title { display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:9px; }
    .grs h2 { font-size:15px; font-weight:800; letter-spacing:-.02em; outline:0; }
    .grs-x { display:grid; place-items:center; width:36px; height:36px; margin:-4px -4px -4px 0; border:0; border-radius:50%; background:var(--bg); color:var(--ink); }
    .grs-in { display:flex; align-items:center; gap:9px; height:46px; padding:0 6px 0 15px; border:1.5px solid transparent; border-radius:23px; background:var(--bg); color:var(--muted); transition:border-color .2s; }
    .grs-in:focus-within { border-color:var(--blue); }
    .grs .grs-in input { flex:1; min-width:0; height:100%; margin:0; padding:0; border:0; outline:0; background:transparent; box-shadow:none; color:var(--ink); font-size:16px; font-weight:500; -webkit-appearance:none; appearance:none; }
    .grs .grs-in input::-webkit-search-cancel-button { display:none; }
    .grs .grs-in input::placeholder { color:var(--muted); opacity:.85; font-size:13.5px; font-weight:400; }
    .grs-clear { flex-shrink:0; height:34px; padding:0 12px; border:0; border-radius:17px; background:var(--surface); color:var(--ink); font-size:12px; font-weight:700; }
    .grs-tools { display:flex; align-items:center; gap:7px; margin-top:9px; }
    .grs-tools button { height:34px; padding:0 13px; border:1px solid var(--line); border-radius:17px; background:transparent; color:var(--muted); font-size:12px; font-weight:600; }
    .grs-tools button[aria-pressed="true"] { border-color:var(--blue); background:var(--blue-t); color:var(--accent); font-weight:700; }
    .grs-tools small { flex:1; min-width:0; text-align:right; font-size:11.5px; color:var(--muted); }
    .grs-body { flex:1; min-height:0; padding:10px 14px calc(18px + env(safe-area-inset-bottom, 0px)); overflow-y:auto; overscroll-behavior:contain; -webkit-overflow-scrolling:touch; }
    .grs-row { display:flex; align-items:center; gap:11px; width:100%; min-width:0; margin-bottom:7px; padding:10px 13px 10px 11px; border:1.5px solid transparent; border-radius:17px; background:var(--surface); color:var(--ink); text-align:left; animation:gr-in .3s var(--ease) backwards; animation-delay:calc(var(--i, 0) * 22ms); transition:transform .15s, border-color .2s; }
    .grs-row:active { transform:scale(.985); }
    .grs-row[aria-pressed="true"] { border-color:var(--blue); }
    .grs-ico { display:grid; place-items:center; width:36px; height:36px; flex-shrink:0; border-radius:50%; background:var(--bg); }
    .grs-ico svg, .grs-ico img { width:18px !important; height:18px !important; }
    .grs-main { flex:1; min-width:0; }
    .grs-row .gr-name { font-size:12.5px; }
    .grs-foot { display:flex; flex-wrap:wrap; align-items:center; gap:2px 8px; margin-top:3px; font-size:11px; color:var(--muted); }
    .grs-foot i { padding:0 7px; border-radius:8px; background:var(--mint-t); color:var(--mint); font-style:normal; font-weight:700; line-height:1.55; }
    .grs-ghost { height:66px; margin-bottom:7px; border-radius:17px; background:linear-gradient(100deg, var(--surface) 35%, var(--line) 50%, var(--surface) 65%) 0 0 / 260% 100%; animation:gr-load 1.2s linear infinite !important; }

    /* Confirm sheet */
    .grd { position:fixed; inset:auto 0 0; width:100%; max-width:none; max-height:90vh; max-height:90dvh; margin:0; padding:10px 18px calc(16px + env(safe-area-inset-bottom, 0px)); border:0; border-radius:26px 26px 0 0; overflow-y:auto; overscroll-behavior:contain; background:var(--surface); color:var(--ink); }
    .grd::before { content:""; display:block; width:44px; height:5px; margin:0 auto 14px; border-radius:5px; background:var(--line); }
    .grd[open] { animation:gr-up .36s var(--ease); }
    @media (min-width:640px) { .grd { inset:0; width:380px; height:max-content; margin:auto; padding:22px 20px 16px; border-radius:24px; } .grd::before { display:none; } .grd[open] { animation-name:gr-rise; } }
    .grd-ico { display:grid; place-items:center; width:58px; height:58px; margin:0 auto 10px; border-radius:50%; background:var(--blue-t); color:var(--accent); }
    .grd-ico.is-ok { background:var(--mint); color:#fff; animation:gr-pop .45s var(--ease), gr-ring 1s ease-out .25s; }
    .grd-spin { width:30px; height:30px; border-radius:50%; border:3.5px solid var(--surface); border-top-color:var(--blue); animation:gr-spin .75s linear infinite; }
    .grd h2 { text-align:center; font-size:16.5px; font-weight:800; letter-spacing:-.025em; }
    .grd-text { margin-top:4px !important; text-align:center; font-size:12.5px; line-height:1.5; color:var(--muted); }
    .grd dl { margin:13px 0 0; padding:2px 14px; border-radius:16px; background:var(--bg); font-size:12.5px; }
    .grd dl div { display:flex; justify-content:space-between; gap:16px; padding:9px 0; }
    .grd dl div + div { border-top:1px solid var(--line); }
    .grd dt { flex-shrink:0; color:var(--muted); }
    .grd dd { min-width:0; margin:0; font-weight:700; text-align:right; overflow-wrap:anywhere; }
    #grd-pack { font-size:11.5px; font-weight:600; line-height:1.45; }
    .grd-btn { width:100%; height:50px; margin-top:14px; border:0; border-radius:25px; background:var(--blue); color:#fff; font-size:14px; font-weight:700; transition:background .2s, transform .15s; }
    .grd-btn:hover { background:var(--blue-2); }
    .grd-btn:active { transform:scale(.98); }
    .grd-alt { display:block; width:100%; height:44px; margin-top:3px; border:0; background:transparent; color:var(--muted); font-size:13px; font-weight:700; }

    .gr button:focus-visible, .gr a:focus-visible, .grd button:focus-visible, .grs button:focus-visible { outline:3px solid var(--accent); outline-offset:2px; }
    @media (max-width:359px) { .gr-body { padding:9px; } .gr-plat { flex-basis:62px; } .gr .gr-go { padding-left:16px; } .gr-go > span:last-child { padding:0 13px; } .gr-goals button { font-size:12px; } }

    @keyframes gr-rise  { from { opacity:0; transform:translateY(12px); } }
    @keyframes gr-in    { from { opacity:0; transform:translateY(-4px); } }
    @keyframes gr-up    { from { transform:translateY(100%); } }
    @keyframes gr-fade  { from { opacity:0; } }
    @keyframes gr-blink { to { opacity:.25; } }
    @keyframes gr-load  { from { background-position:100% 0; } to { background-position:-60% 0; } }
    @keyframes gr-pop   { from { transform:scale(.6); } 60% { transform:scale(1.18); } }
    @keyframes gr-ring  { from { box-shadow:0 0 0 0 var(--mint); } to { box-shadow:0 0 0 22px transparent; } }
    @keyframes gr-spin  { to { transform:rotate(360deg); } }
    @keyframes gr-shake { 25% { transform:translateX(-6px); } 50% { transform:translateX(5px); } 75% { transform:translateX(-3px); } }
    @media (prefers-reduced-motion: reduce) { .gr *, .grd, .grd *, .grs, .grs * { animation:none !important; transition:none !important; } .grd .grd-spin { animation:gr-spin 1.6s linear infinite !important; } }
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
            <button type="button" class="gr-find" id="gr-find">{!! $line($search, 18) !!}{{ __('Search all packages') }}</button>

            <div class="gr-plats" role="group" aria-label="{{ __('Platform') }}">
                @foreach ($menu as $p)
                    <button type="button" class="gr-plat" data-plat="{{ $p['key'] }}" aria-pressed="false">
                        @if ($logo = $logos[$p['key']] ?? null)
                            <span class="has-logo" style="background:{{ $logo[0] }};color:{{ $logo[1] }}"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="{{ $logo[2] }}"/></svg></span>
                        @else
                            <span>@include('partials.brand-icon', ['icon' => \App\Support\PlatformIcon::forText($p['label'] === 'X' ? 'Twitter' : $p['label']), 'class' => 'h-6 w-6'])</span>
                        @endif
                        {{ $p['label'] }}
                    </button>
                @endforeach
            </div>

            <div class="gr-card">
                <div class="gr-goals" id="gr-goals" role="group" aria-label="{{ __('What to grow') }}"></div>
                <div class="gr-body">
                    {{-- Package --}}
                    <button type="button" class="gr-pack is-off" id="gr-pack">
                        <span class="gr-pack-top"><span id="gr-pack-label">{{ __('Package') }}</span><em><span id="gr-pack-act"></span>{!! $line('<path d="m9 6 6 6-6 6"/>', 13) !!}</em></span>
                        <span class="gr-pack-in" id="gr-pack-in"></span>
                    </button>

                    {{-- Link --}}
                    <div>
                        <div class="gr-field" id="gr-link-box">
                            <span>
                                <label for="gr-link">{{ __('Link') }} <small>{{ __('No password needed') }}</small></label>
                                <input id="gr-link" type="url" inputmode="url" autocomplete="off" autocapitalize="none" autocorrect="off" spellcheck="false" enterkeyhint="done" maxlength="300" aria-describedby="gr-hint gr-bad">
                            </span>
                            <button type="button" class="gr-paste" id="gr-paste" hidden>{{ __('Paste') }}</button>
                        </div>
                        <p class="gr-bad" id="gr-bad" role="alert" hidden></p>
                        <div class="gr-seen" id="gr-seen" aria-live="polite" hidden>
                            <span><b id="gr-seen-name"></b><small id="gr-seen-sub"></small></span>
                            <a id="gr-seen-open" target="_blank" rel="noopener noreferrer nofollow">{{ __('Open') }}</a>
                        </div>
                        <p class="gr-hint" id="gr-hint"></p>
                    </div>

                    {{-- How many --}}
                    <div>
                        <div class="gr-field">
                            <span>
                                <label for="gr-qty">{{ __('How many?') }} <small class="gr-num" id="gr-range"></small></label>
                                <input id="gr-qty" type="text" inputmode="numeric" autocomplete="off" enterkeyhint="done" maxlength="7" placeholder="{{ __('Type an amount') }}">
                            </span>
                        </div>
                        <div class="gr-quick" id="gr-quick"></div>
                    </div>
                </div>
            </div>

            {{-- Pay --}}
            <div class="gr-pay" id="gr-bar">
                <button type="submit" class="gr-go" id="gr-next" disabled>
                    <span><b class="gr-num gr-total"></b><small class="gr-note" aria-live="polite"></small></span>
                    <span>{{ __('Continue') }}{!! $line('<path d="m9 6 6 6-6 6"/>', 15) !!}</span>
                </button>
                <a href="{{ route('wallet.index') }}" class="gr-go" id="gr-fund" hidden>
                    <span><b class="gr-num gr-total"></b><small class="gr-note"></small></span>
                    <span>{{ __('Add funds') }}</span>
                </a>
            </div>
        </form>
    @endif

    <section class="gr-side" id="gr-history">
        <h2 class="gr-h">{{ __('Your orders') }}</h2>
        <div class="gr-list">
            @forelse ($orders as $o)
                <div class="gr-row" @if ($o['open']) data-open="{{ $o['ref'] }}" @endif @if ($loop->index > 4) hidden @endif>
                    <span class="gr-row-ico">{!! $line($goalIcons[$o['goal']] ?? $goalIcons['views'], 17) !!}</span>
                    <span class="gr-row-main">
                        <b>{{ number_format($o['quantity']) }} {{ __(ucfirst($o['goal'])) }}</b><small>{{ $o['link'] }} · {{ $o['at'] }}</small>
                        @if ($o['open'])<span class="gr-line"><i style="width:{{ max(3, $o['percent']) }}%"></i></span>@endif
                    </span>
                    <span class="gr-row-end gr-num">{{ $o['total'] }}<span class="gr-state" data-s="{{ $o['status'] }}"></span></span>
                </div>
            @empty
                <p class="gr-none">{{ __('Nothing here yet. Your orders will show up here.') }}</p>
            @endforelse
            @if (count($orders) > 5)
                <button type="button" class="gr-more" id="gr-all">{{ __('Show all') }}</button>
            @endif
        </div>
    </section>
</div>

{{-- Every package --}}
<dialog class="grs" id="grs" aria-labelledby="grs-title">
    <div class="grs-head">
        <div class="grs-title">
            <h2 id="grs-title" tabindex="-1" autofocus></h2>
            <button type="button" class="grs-x" id="grs-x" aria-label="{{ __('Close') }}">{!! $line('<path d="M6 6l12 12M18 6 6 18"/>', 16) !!}</button>
        </div>
        <div class="grs-in">
            {!! $line($search, 18) !!}
            <input id="grs-q" type="search" autocomplete="off" autocapitalize="none" autocorrect="off" spellcheck="false" enterkeyhint="search" maxlength="60" aria-label="{{ __('Search all packages') }}" placeholder="{{ __('Try: tiktok likes') }}">
            <button type="button" class="grs-clear" id="grs-clear" hidden>{{ __('Clear') }}</button>
        </div>
        <div class="grs-tools">
            <button type="button" data-refill="0" aria-pressed="true">{{ __('All') }}</button>
            <button type="button" data-refill="1" aria-pressed="false">{{ __('With refill') }}</button>
            <small class="gr-num" id="grs-count" aria-live="polite"></small>
        </div>
    </div>
    <div class="grs-body" id="grs-body"></div>
</dialog>

<dialog class="grd" id="grd" aria-labelledby="grd-title">
    <div class="grd-ico" id="grd-ico"></div>
    <h2 id="grd-title"></h2>
    <p class="grd-text" id="grd-text" aria-live="polite"></p>
    <dl id="grd-list">
        <div><dt>{{ __('Order') }}</dt><dd id="grd-item"></dd></div>
        <div><dt>{{ __('Package') }}</dt><dd id="grd-pack"></dd></div>
        <div><dt>{{ __('Link') }}</dt><dd id="grd-to"></dd></div>
        <div><dt>{{ __('Total') }}</dt><dd class="gr-num" id="grd-total"></dd></div>
    </dl>
    <button type="button" class="grd-btn" id="grd-go"></button>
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
            'pickPack' => __('Choose a package'), 'pack' => __('Package'), 'low' => __('Lowest price'), 'change' => __('Change'), 'choose' => __('Choose'),
            'all' => __('All packages'), 'found' => __(':n found'), 'some' => __(':s of :n'), 'none' => __('No package matches ":q". Try fewer words.'), 'refill' => __('Refill'), 'more' => __('Show more'),
            'pickQty' => __('Type how many'), 'outOf' => __('This package allows :min to :max'),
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
    var form = $('gr-form'), dlg = $('grd'), sheet = $('grs');
    document.body.append(dlg, sheet);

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


    if ($('gr-all')) $('gr-all').addEventListener('click', function () { document.querySelectorAll('.gr-row[hidden]').forEach(function (r) { r.hidden = false; }); $('gr-all').remove(); });
    if (!form) return;

    /* ── Choosing ── */
    var plat = null, goal = null, flat = 0, picked = null, lowest = false, qty = null, loads = 0, saved = {}, failed = false;
    var link = $('gr-link'), input = $('gr-qty'), box = $('gr-link-box'), bad = $('gr-bad'), hint = $('gr-hint');

    function platOf(key) { return cfg.menu.filter(function (p) { return p.key === key; })[0]; }
    function goalName(g, p) { p = p || plat; return g !== 'followers' ? t.goal[g] : p.key === 'youtube' ? t.subs : p.key === 'telegram' ? t.members : t.goal.followers; }
    function price(s, q) { return s && q >= s.min && q <= s.max ? Math.floor((q * s.micro + 999999) / 1000000) + flat : null; }   // same whole-number sum as the server
    function range(s) { return fill(t.range, { min: num(s.min), max: num(s.max) }); }
    function linkError(msg) { bad.textContent = msg || ''; bad.hidden = !msg; hint.hidden = !!msg; if (!msg) box.classList.remove('is-bad'); }
    function badLink(msg) { linkError(msg); void box.offsetWidth; box.classList.add('is-bad'); link.focus({ preventScroll: true }); box.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
    function say(msg) { form.querySelectorAll('.gr-note').forEach(function (n) { n.textContent = msg || ''; }); }

    // "Instagram Followers | Real | Speed 20K" reads better as a name with its details under it.
    function parts(name) {
        var a = name.split(/\s*[|\[\]•~]+\s*/).filter(Boolean), head = a.shift() || name;
        if (head.length < 12 && a.length) head += ' ' + a.shift();
        return [head, a.join(' · ')];
    }
    function priceTag(s) { var p = el('span', 'gr-price gr-num', cash(Math.floor((1000 * s.micro + 999999) / 1000000) + flat)); p.append(el('small', null, t.per)); return p; }

    /* Lists are asked for once and remembered */
    function get(q, refill) {
        var key = [plat.key, goal, refill ? 1 : 0, q.toLowerCase()].join('/');
        if (saved[key]) return Promise.resolve(saved[key]);
        return call(cfg.urls.services + '?' + new URLSearchParams({ platform: plat.key, goal: goal, q: q, refill: refill ? 1 : 0 })).then(function (r) {
            if (!r.ok) throw new Error(r.http === 429 ? t.slow : t.loadFail);
            if (r.json.data.services.length) saved[key] = r.json.data;
            return r.json.data;
        });
    }

    function drawPack(state) {   // wait, fail, empty, or the chosen package
        var card = $('gr-pack'), wrap = $('gr-pack-in');
        card.classList.toggle('is-off', !picked); card.classList.remove('is-new');
        $('gr-pack-label').textContent = picked && lowest ? t.pack + ' · ' + t.low : t.pack;
        $('gr-pack-act').textContent = state === 'fail' ? t.retry : picked ? t.change : t.choose;
        failed = state === 'fail';
        var main = el('span');
        if (picked) {
            var p = parts(picked.name);
            main.append(el('span', 'gr-name', p[0])); if (p[1]) main.append(el('span', 'gr-info', p[1]));
            wrap.replaceChildren(main, priceTag(picked)); void card.offsetWidth; card.classList.add('is-new');
        } else if (state === 'wait') { main.append(el('span', 'gr-wait'), el('span', 'gr-wait')); main.lastChild.style.width = '60%'; main.childNodes.forEach(function (n) { n.style.display = 'block'; }); wrap.replaceChildren(main); }
        else { main.append(el('span', 'gr-name', state === 'fail' ? t.loadFail : state === 'empty' ? t.empty : t.pickPack)); wrap.replaceChildren(main); }
    }
    function pick(s, isLowest) { picked = s; lowest = !!isLowest; drawPack(); draw(); }
    function load() {
        var mine = ++loads;
        picked = null; drawPack('wait'); draw();
        get('', false).then(function (d) {
            if (mine !== loads) return;   // they already moved on
            flat = d.flat;
            if (d.services.length) pick(d.services[0], true); else drawPack('empty');
        }).catch(function () { if (mine === loads) drawPack('fail'); });
    }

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

    function setGoal(g, chosen) {
        goal = g;
        $('gr-goals').querySelectorAll('button').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.goal === g ? 'true' : 'false'); });
        hint.textContent = g === 'followers' ? t.hintPage : t.hintPost;
        link.placeholder = plat.hosts[0] + '/…';
        linkError(''); lookUp();
        if (chosen) { ++loads; pick(chosen); } else load();
    }
    function setPlat(key, g, chosen) {
        plat = platOf(key);
        document.querySelectorAll('[data-plat]').forEach(function (b) {
            var on = b.dataset.plat === key, row = b.parentNode;
            b.setAttribute('aria-pressed', on ? 'true' : 'false');
            if (on && row.scrollWidth > row.clientWidth) row.scrollTo({ left: b.offsetLeft - row.offsetLeft - (row.clientWidth - b.offsetWidth) / 2, behavior: 'smooth' });
        });
        var goals = $('gr-goals');
        goals.replaceChildren.apply(goals, plat.goals.map(function (g) {
            var b = el('button', null, goalName(g)); b.type = 'button'; b.dataset.goal = g; b.addEventListener('click', function () { if (goal !== g) setGoal(g); });
            return b;
        }));
        setGoal(g || (plat.goals.indexOf(goal) > -1 ? goal : plat.goals[0]), chosen);
    }
    function draw() {
        var s = picked, total = price(s, qty), short = total !== null && total > balance, quick = $('gr-quick');
        $('gr-range').textContent = s ? range(s) : '';
        var min = s ? s.min : 100, max = s ? s.max : 1000000;
        var sizes = [min].concat([100, 250, 500, 1000, 2500, 5000, 10000, 50000, 100000]).filter(function (n, i, a) { return n >= min && n <= max && a.indexOf(n) === i; }).slice(0, 4);
        quick.replaceChildren.apply(quick, sizes.map(function (n) {
            var b = el('button', 'gr-num', num(n)); b.type = 'button'; b.setAttribute('aria-pressed', n === qty ? 'true' : 'false');
            b.addEventListener('click', function () { qty = n; input.value = n; draw(); });
            return b;
        }));
        form.querySelectorAll('.gr-total').forEach(function (n) { n.textContent = cash(total || 0); });
        $('gr-bar').classList.toggle('is-on', total !== null);
        $('gr-next').disabled = total === null; $('gr-next').hidden = short; $('gr-fund').hidden = !short;
        if (short) say(fill(t.short, { gap: cash(Math.ceil(total - balance)) }));
        else if (total !== null) say(fill(t.wallet, { p: cash(Math.floor(balance)) }));
        else if (s && qty) say(fill(t.outOf, { min: num(s.min), max: num(s.max) }));
        else say(s ? t.pickQty : t.pickPack);
    }
    document.querySelectorAll('[data-plat]').forEach(function (b) { b.addEventListener('click', function () { if (plat.key !== b.dataset.plat) setPlat(b.dataset.plat); }); });
    form.querySelectorAll('.gr-field').forEach(function (f) { f.addEventListener('click', function (e) { if (e.target === f || e.target.parentNode === f && e.target.tagName === 'SPAN') f.querySelector('input').focus(); }); });

    /* ── Search sheet ── */
    var q = $('grs-q'), body = $('grs-body'), refill = false, finds = 0, wait = null;
    function rowFor(s, i) {
        var p = platOf(s.platform), n = parts(s.name), b = el('button', 'grs-row'), ico = el('span', 'grs-ico'), main = el('span', 'grs-main'), foot = el('span', 'grs-foot gr-num');
        b.type = 'button'; b.style.setProperty('--i', Math.min(i, 9)); b.setAttribute('aria-pressed', picked && picked.code === s.code ? 'true' : 'false');
        var art = document.querySelector('[data-plat="' + s.platform + '"] > span').firstElementChild;
        if (art) ico.append(art.cloneNode(true));
        if (art && art.parentNode.classList.contains('has-logo')) { ico.classList.add('has-logo'); ico.style.background = art.parentNode.style.background; ico.style.color = art.parentNode.style.color; }
        main.append(el('span', 'gr-name', n[0])); if (n[1]) main.append(el('span', 'gr-info', n[1]));
        if (s.refill) foot.append(el('i', null, t.refill));
        foot.append(el('span', null, (q.value.trim() ? goalName(s.goal, p) + ' · ' : '') + range(s)));
        main.append(foot); b.append(ico, main, priceTag(s));
        b.addEventListener('click', function () {
            if (s.platform !== plat.key) setPlat(s.platform, s.goal, s); else if (s.goal !== goal) setGoal(s.goal, s); else { ++loads; pick(s); }
            if (link.value.trim() && !goodLink()) { link.value = ''; $('gr-paste').hidden = !canPaste; linkError(''); drawSeen(null); }   // a link from another website
            sheet.close();
        });
        return b;
    }
    function fillSheet(d, from) {
        flat = d.flat;
        if (!from) body.replaceChildren();
        body.append.apply(body, d.services.slice(from, from + 20).map(function (s, i) { return rowFor(s, i); }));
        if (d.services.length > from + 20) {
            var more = el('button', 'gr-more', t.more); more.type = 'button';
            more.addEventListener('click', function () { more.remove(); fillSheet(d, from + 20); }); body.append(more);
        }
        if (!d.services.length) body.append(el('p', 'gr-none', q.value.trim() ? fill(t.none, { q: q.value.trim() }) : t.empty));
        $('grs-count').textContent = !d.total ? '' : d.total > d.services.length ? fill(t.some, { s: d.services.length, n: num(d.total) }) : fill(t.found, { n: num(d.total) });
    }
    function find() {
        clearTimeout(wait);
        var mine = ++finds, v = q.value.trim();
        $('grs-title').textContent = v ? t.all : plat.label + ' ' + goalName(goal).toLowerCase();
        $('grs-clear').hidden = !q.value; $('grs-count').textContent = '';
        var slow = setTimeout(function () { if (mine === finds) { body.replaceChildren.apply(body, [0, 1, 2, 3, 4].map(function () { return el('div', 'grs-ghost'); })); } }, 120);
        get(v, refill).then(function (d) { clearTimeout(slow); if (mine === finds) { body.scrollTop = 0; fillSheet(d, 0); } }).catch(function (e) {
            clearTimeout(slow); if (mine !== finds) return;
            var no = el('div', 'gr-none', e.message === t.slow ? t.slow : t.loadFail), again = el('button', 'gr-more', t.retry);
            again.type = 'button'; again.addEventListener('click', find); no.append(again); body.replaceChildren(no);
        });
    }
    function openSheet(typing) { q.value = ''; setRefill(false); sheet.showModal(); find(); if (typing) q.focus(); }
    function setRefill(on) { refill = on; sheet.querySelectorAll('[data-refill]').forEach(function (b) { b.setAttribute('aria-pressed', (b.dataset.refill === '1') === on ? 'true' : 'false'); }); }
    $('gr-find').addEventListener('click', function () { openSheet(true); });
    $('gr-pack').addEventListener('click', function () { if (failed) load(); else openSheet(false); });
    $('grs-x').addEventListener('click', function () { sheet.close(); });
    $('grs-clear').addEventListener('click', function () { q.value = ''; q.focus(); find(); });
    q.addEventListener('input', function () { ++finds; $('grs-clear').hidden = !q.value; clearTimeout(wait); wait = setTimeout(find, 300); });
    q.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); find(); q.blur(); } });
    sheet.querySelectorAll('[data-refill]').forEach(function (b) { b.addEventListener('click', function () { setRefill(b.dataset.refill === '1'); find(); }); });
    sheet.addEventListener('click', function (e) { if (e.target === sheet) sheet.close(); });
    sheet.addEventListener('close', function () { ++finds; clearTimeout(wait); });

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
        order = { service: picked.code, quantity: qty, link: to, expected: total, name: num(qty) + ' ' + goalName(goal) };
        // The last try had no answer and this is the same order: use its id, so it can never be paid twice.
        order.id = unsure && unsure.service === order.service && unsure.quantity === qty && unsure.link === to ? unsure.id : id();
        finished = false;
        $('grd-item').textContent = plat.label + ' · ' + order.name; $('grd-pack').textContent = parts(picked.name).filter(Boolean).join(' · '); $('grd-to').textContent = to.replace(/^https?:\/\/(www\.)?/i, ''); $('grd-total').textContent = cash(total);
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
            if (j.code === 'PRICE_CHANGED') { saved = {}; flat = j.data.flat; if (picked && picked.code === order.service) { picked.micro = j.data.micro; drawPack(); draw(); } }   // same package, new price
            if (j.code === 'BAD_LINK' || j.code === 'RUNNING') badLink(msg); else say(msg);
        }).catch(function () {
            busy = false; unsure = order;
            show({ icon: 'gr-i-no', title: t.oops, text: t.net, list: true, go: t.retry, onGo: pay });
        });
    }
    function result(d) {
        var o = d.order, shut = function () { dlg.close(); }; finished = true; setBalance(d.balance);
        if (o.status === 'refunded') show({ icon: 'gr-i-no', title: t.no, text: (d.message ? d.message + ' ' : '') + fill(t.back, { p: o.refunded }), go: t.close, onGo: shut });
        else if (o.status === 'review') show({ icon: 'gr-i-no', title: t.review, text: t.reviewText, go: t.close, onGo: shut });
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