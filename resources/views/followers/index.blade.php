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
    .gr-form, .gr-side { animation:gr-rise .5s var(--ease) backwards; }
    .gr-side { animation-delay:.2s; }
    @media (max-width:1023px) { .app-wa { display:none; } }   /* would cover the pay button; still in More */

    /* History sits on the page title's line on phones */
    .gr-hist { position:absolute; top:-41px; right:0; display:inline-flex; align-items:center; gap:5px; height:32px; font-size:12.5px; font-weight:600; color:var(--accent); }
    @media (min-width:640px) { .gr { max-width:560px; margin:0 auto; } }
    @media (min-width:1024px) {
        .gr { grid-template-columns:minmax(0,1fr) 340px; gap:28px; align-items:start; max-width:960px; margin:0; }
        .gr-hist { display:none; }
    }

    /* Tabs: all, Nigerian, then each platform. Swipe sideways on phones */
    .gr-card { min-width:0; padding:13px 13px 15px; border:1px solid var(--line); border-radius:24px; background:var(--surface); }
    .gr-tabs { display:flex; gap:7px; margin:0 -13px 11px; padding:0 13px; overflow-x:auto; scrollbar-width:none; }
    .gr-tabs::-webkit-scrollbar { display:none; }
    @media (min-width:640px) { .gr-tabs { flex-wrap:wrap; margin:0 0 11px; padding:0; } }
    .gr-tab { display:inline-flex; align-items:center; gap:7px; flex-shrink:0; height:38px; padding:0 14px 0 8px; border:1px solid var(--line); border-radius:19px; background:transparent; color:var(--muted); font-size:12.5px; font-weight:600; white-space:nowrap; transition:background .2s, color .2s, border-color .2s, transform .15s; }
    .gr-tab:active { transform:scale(.96); }
    .gr-tab[aria-pressed="true"] { border-color:transparent; background:var(--peach, var(--blue-t)); color:var(--accent); font-weight:700; }
    .gr-logo { display:grid; place-items:center; width:24px; height:24px; flex-shrink:0; border-radius:50%; overflow:hidden; }
    .gr-logo svg, .gr-logo img { width:14px !important; height:14px !important; }
    .gr-logo.is-line { color:var(--accent); }
    .gr-logo.is-line svg { width:17px !important; height:17px !important; }
    .gr-logo.is-flag { background:linear-gradient(90deg, #2f9155 33%, #fff 33% 67%, #2f9155 67%); box-shadow:inset 0 0 0 1px rgba(0,0,0,.08); }
    .gr-logo.has-logo { box-shadow:inset 0 0 0 1px rgba(255,255,255,.16); }

    /* Fields */
    .gr-body { display:grid; grid-template-columns:minmax(0,1fr); gap:11px; }
    .gr .gr-label { display:flex; align-items:baseline; justify-content:space-between; gap:8px; margin:0 0 5px 2px; font-size:12.5px; font-weight:700; letter-spacing:-.01em; line-height:1.4; color:var(--ink); }
    .gr-label small { font-size:11.5px; font-weight:500; letter-spacing:0; color:var(--muted); }
    .gr-field, .gr-pickbox { display:flex; align-items:center; gap:9px; width:100%; min-width:0; min-height:46px; padding:0 8px 0 13px; border:1.5px solid var(--line); border-radius:15px; background:var(--surface); color:var(--ink); text-align:left; transition:border-color .2s, box-shadow .2s, transform .15s; }
    .gr-field:focus-within { border-color:var(--blue); box-shadow:0 0 0 4px var(--blue-t); }
    .gr-field.is-bad { border-color:var(--blue); animation:gr-shake .4s ease; }
    /* 16px typed text, so iPhones do not zoom */
    .gr .gr-field input { flex:1; min-width:0; width:100%; height:43px; margin:0; padding:0; border:0; outline:0; background:transparent; box-shadow:none; color:var(--ink); font-size:16px; font-weight:600; }
    .gr .gr-field input::placeholder { color:var(--muted); opacity:.8; font-size:13px; font-weight:400; }
    .gr-find { color:var(--muted); font-size:13px; font-weight:500; }
    .gr-find > svg { color:var(--accent); }
    .gr-pickbox { padding:7px 11px 7px 13px; }
    .gr-pickbox:active { transform:scale(.99); }
    .gr-pickbox > svg { color:var(--muted); }
    .gr-pickbox > .gr-in { flex:1; min-width:0; }
    .gr-pickbox.is-new > .gr-in, .gr-pickbox.is-new > .gr-price { animation:gr-in .35s var(--ease); }
    .gr-name { display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; font-size:12.5px; font-weight:600; line-height:1.4; overflow-wrap:anywhere; }
    .gr-info { display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; margin-top:1px; font-size:11.5px; line-height:1.45; color:var(--muted); overflow-wrap:anywhere; }
    .gr-price { flex-shrink:0; text-align:right; font-size:13px; font-weight:800; line-height:1.3; }
    .gr-price small { display:block; font-size:10.5px; font-weight:500; letter-spacing:0; color:var(--muted); }
    .gr-wait { display:block; width:70%; height:13px; border-radius:7px; background:linear-gradient(100deg, var(--line) 35%, var(--surface) 50%, var(--line) 65%) 0 0 / 260% 100%; animation:gr-load 1.2s linear infinite !important; }
    .gr-paste { flex-shrink:0; height:34px; padding:0 13px; border:0; border-radius:17px; background:var(--peach, var(--blue-t)); color:var(--accent); font-size:12px; font-weight:700; }
    .gr-paste:active { transform:scale(.95); }
    .gr-hint, .gr-bad { margin:5px 2px 0 !important; font-size:11.5px; line-height:1.45; color:var(--muted); }
    .gr-bad { font-weight:600; color:var(--accent); }

    /* Description */
    .gr-desc { padding:10px 13px; border-radius:15px; background:var(--bg); font-size:12px; line-height:1.55; color:var(--ink); overflow-wrap:anywhere; }
    .gr-desc-text { overflow:hidden; white-space:pre-line; }
    .gr-desc-text.is-cut { display:-webkit-box; -webkit-line-clamp:5; -webkit-box-orient:vertical; }
    .gr-desc button { height:34px; padding:0; border:0; background:transparent; color:var(--accent); font-size:12px; font-weight:700; }
    .gr-desc p + p { margin-top:4px; }
    .gr-desc p span { color:var(--muted); }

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

    /* Charge */
    .gr-charge { display:flex; align-items:center; justify-content:space-between; gap:12px; min-height:54px; padding:8px 14px; border-radius:15px; background:var(--peach, var(--blue-t)); color:var(--brown, var(--ink)); }
    .gr-charge b { flex-shrink:0; font-size:19px; font-weight:800; }
    .gr-charge small { min-width:0; text-align:right; font-size:11.5px; font-weight:500; line-height:1.4; }
    .gr .gr-go { display:flex; align-items:center; justify-content:center; width:100%; height:50px; padding:0 20px; border:0; border-radius:25px; background:var(--blue); color:#fff; font-size:14px; font-weight:700; transition:background .25s, color .25s, transform .15s; }
    .gr .gr-go:hover { background:var(--blue-2); }
    .gr .gr-go:active { transform:scale(.98); }
    .gr .gr-go:disabled { background:var(--bg); color:var(--muted); box-shadow:inset 0 0 0 1px var(--line); cursor:not-allowed; transform:none; }

    /* Orders */
    .gr-side { min-width:0; scroll-margin-top:12px; }
    .gr .gr-h { margin:0 0 8px; font-size:13.5px; font-weight:700; letter-spacing:-.01em; }
    .gr-list { overflow:hidden; border:1px solid var(--line); border-radius:20px; background:var(--surface); }
    .gr-row { display:flex; align-items:center; gap:11px; width:100%; min-width:0; padding:11px 13px; border:0; background:transparent; color:var(--ink); font-family:inherit; text-align:left; cursor:pointer; -webkit-tap-highlight-color:transparent; transition:background .2s; }
    .gr-row:active { background:var(--bg); }
    .gr-row + .gr-row { border-top:1px solid var(--line); }
    .gr-row-ico { display:grid; place-items:center; width:36px; height:36px; flex-shrink:0; border-radius:50%; background:var(--bg); color:var(--accent); }
    .gr-row-main { flex:1; min-width:0; }
    .gr-row-main b, .gr-row-main small { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .gr-row-main b { font-size:12.5px; font-weight:600; }
    .gr-row-main small { margin-top:1px; font-size:11.5px; color:var(--muted); }
    .gr-row-end { flex-shrink:0; text-align:right; font-size:12.5px; font-weight:700; }
    .gr-line { display:block; height:4px; margin-top:6px; border-radius:4px; background:var(--bg); overflow:hidden; }
    .gr-row-main .gr-far { margin-top:4px; font-weight:600; color:var(--ink); }
    .gr-far:empty { display:none !important; }

    /* One order */
    .gro { position:fixed; inset:auto 0 0; width:100%; max-width:none; max-height:90vh; max-height:90dvh; margin:0; padding:9px 16px calc(16px + env(safe-area-inset-bottom, 0px)); border:0; border-radius:26px 26px 0 0; overflow-y:auto; overscroll-behavior:contain; background:var(--surface); color:var(--ink); }
    .gro, .gro * { box-sizing:border-box; }
    .gro [hidden] { display:none !important; }
    .gro::before { content:""; display:block; width:44px; height:5px; margin:0 auto 10px; border-radius:5px; background:var(--line); }
    .gro::backdrop { background:rgba(8,8,12,.55); }
    .gro[open] { animation:gro-up .36s var(--ease); }
    @keyframes gro-up { from { transform:translateY(100%); } }
    @keyframes gro-in { from { opacity:0; transform:translateY(12px); } }
    @media (min-width:640px) { .gro { inset:0; width:400px; height:max-content; margin:auto; padding-top:16px; border-radius:26px; } .gro::before { display:none; } .gro[open] { animation-name:gro-in; } }
    @media (prefers-reduced-motion: reduce) { .gro, .gro * { animation:none !important; transition:none !important; } }
    .gro button { font-family:inherit; cursor:pointer; -webkit-tap-highlight-color:transparent; }
    .gro-top { display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:11px; }
    .gro h2 { min-width:0; margin:0; outline:0; font-size:15px; font-weight:800; letter-spacing:-.02em; line-height:1.35; }
    .gro-x, .gro-copy { display:grid; place-items:center; width:36px; height:36px; flex-shrink:0; border:0; border-radius:50%; background:var(--bg); color:var(--ink); }
    .gro-copy { width:34px; height:34px; background:var(--surface); color:var(--accent); }
    .gro-big { padding:14px 15px; border-radius:18px; background:var(--peach); color:var(--brown); }
    .gro-big p { display:flex; align-items:baseline; justify-content:space-between; gap:10px; margin:0; font-size:12.5px; font-weight:600; }
    .gro-big p b { font-size:21px; font-weight:800; letter-spacing:-.02em; }
    .gro-big p span { font-size:14px; font-weight:800; }
    .gro-bar { height:9px; margin-top:9px; border-radius:9px; background:rgba(120,60,30,.16); overflow:hidden; }
    .dark .gro-bar { background:rgba(255,255,255,.12); }
    .gro-bar i { display:block; height:100%; border-radius:inherit; background:var(--mint); transition:width .7s var(--ease); }
    .gro-three { display:grid; grid-template-columns:repeat(3, minmax(0,1fr)); gap:8px; margin:8px 0; }
    .gro-three div { min-width:0; padding:10px 11px; border-radius:15px; background:var(--bg); }
    .gro-three b { display:block; overflow:hidden; font-size:15px; font-weight:800; line-height:1.35; text-overflow:ellipsis; white-space:nowrap; }
    .gro-three small { display:block; font-size:11.5px; line-height:1.35; color:var(--muted); }
    .gro-way { display:flex; margin:0 0 8px; border:1px solid var(--line); border-radius:15px; }
    .gro-way div { position:relative; flex:1; min-width:0; padding:9px 11px; }
    .gro-way div + div { border-left:1px solid var(--line); }
    .gro-way div + div::before { content:""; position:absolute; left:-4px; top:50%; width:7px; height:7px; margin-top:-4px; border:solid var(--accent); border-width:2px 2px 0 0; background:var(--surface); transform:rotate(45deg); }
    .gro-way small { display:block; font-size:11.5px; line-height:1.35; color:var(--muted); }
    .gro-way b { display:block; overflow:hidden; font-size:14.5px; font-weight:800; line-height:1.4; text-overflow:ellipsis; white-space:nowrap; }
    .gro-note { margin:0 0 8px; padding:10px 14px; border-radius:15px; background:rgba(245,165,36,.14); color:#92560a; font-size:12.5px; font-weight:600; line-height:1.45; }
    .dark .gro-note { color:#fbbf24; }
    .gro dl { margin:0; padding:2px 6px 2px 14px; border-radius:16px; background:var(--bg); font-size:12.5px; }
    .gro dl div { display:flex; align-items:center; justify-content:space-between; gap:14px; min-height:41px; padding:5px 0; }
    .gro dl div + div { border-top:1px solid var(--line); }
    .gro dt { flex-shrink:0; color:var(--muted); }
    .gro dd { display:flex; align-items:center; gap:7px; min-width:0; margin:0; padding-right:8px; font-weight:700; text-align:right; }
    .gro dd > :first-child { min-width:0; overflow-wrap:anywhere; }
    .gro dd a { color:var(--accent); }
    .gro dd .gr-state { margin:0; font-size:12.5px; font-weight:700; }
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
    .grs::backdrop, .grd::backdrop { background:rgba(8,8,12,.55); animation:gr-fade .25s ease; }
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
    .grd-rules { display:grid; gap:9px; margin:14px 0 0; padding:0; list-style:none; counter-reset:n; text-align:left; }
    .grd-rules li { display:flex; gap:10px; font-size:12.5px; line-height:1.5; color:var(--muted); counter-increment:n; }
    .grd-rules li::before { content:counter(n); display:grid; place-items:center; width:21px; height:21px; flex-shrink:0; border-radius:50%; background:var(--peach); color:var(--accent); font-size:11px; font-weight:800; }
    .grd-rules b { color:var(--ink); font-weight:700; }
    .grd-btn { width:100%; height:50px; margin-top:14px; border:0; border-radius:25px; background:var(--blue); color:#fff; font-size:14px; font-weight:700; transition:background .2s, transform .15s; }
    .grd-btn:hover { background:var(--blue-2); }
    .grd-btn:active { transform:scale(.98); }
    .grd-alt { display:block; width:100%; height:44px; margin-top:3px; border:0; background:transparent; color:var(--muted); font-size:13px; font-weight:700; }

    .gr button:focus-visible, .gr a:focus-visible, .grd button:focus-visible, .grs button:focus-visible { outline:3px solid var(--accent); outline-offset:2px; }
    @media (max-width:359px) { .gr-card { padding:11px 10px 12px; } .gr-tabs { margin:0 -10px 10px; padding:0 10px; } }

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

<div class="gr">
    <a href="#gr-history" class="gr-hist">{!! $line('<circle cx="12" cy="12" r="9"/><path d="M12 7.5V12l3 2"/>', 15) !!}{{ __('History') }}</a>

    <section class="tc">
        <svg class="app-bars" viewBox="0 0 120 100" aria-hidden="true"><rect x="0" y="58" width="24" height="60" rx="12"/><rect x="32" y="36" width="24" height="80" rx="12"/><rect x="64" y="10" width="24" height="110" rx="12"/><circle class="app-bars-dot" cx="108" cy="8" r="17"/></svg>
        <p class="tc-t">{{ __('Grow your page. Pick a service and paste your link.') }}</p>
        @if ($menu)<button type="button" class="tc-f" id="gr-find" aria-haspopup="dialog">{!! $line($search, 18) !!}{{ __('Search all services') }}</button>@endif
    </section>

    @if (! $menu)
        <div class="gr-list gr-none">
            <b>{{ __('Not available right now') }}</b>
            {{ __('This service will be back soon. Please check again in a few minutes.') }}
        </div>
    @else
        @php
            $chevron = $line('<path d="m6 9 6 6 6-6"/>', 16);
            $logoOf  = fn (string $key) => $logos[$key] ?? null;
        @endphp
        <form class="gr-form gr-card" id="gr-form" novalidate>
            <div>
                <div class="gr-tabs" id="gr-tabs" role="group" aria-label="{{ __('Platform') }}">
                    <button type="button" class="gr-tab" data-tab="all" aria-pressed="true"><span class="gr-logo is-line">{!! $line('<rect x="4" y="4" width="6.500" height="6.500" rx="1.500"/><rect x="13.500" y="4" width="6.500" height="6.500" rx="1.500"/><rect x="4" y="13.500" width="6.500" height="6.500" rx="1.500"/><rect x="13.500" y="13.500" width="6.500" height="6.500" rx="1.500"/>', 17) !!}</span>{{ __('All services') }}</button>
                    @if (in_array(true, array_column($cats, 'ng'), true))
                        <button type="button" class="gr-tab" data-tab="ng" aria-pressed="false"><span class="gr-logo is-flag"></span>{{ __('Nigerian services') }}</button>
                    @endif
                    @foreach ($menu as $p)
                        <button type="button" class="gr-tab" data-tab="{{ $p['key'] }}" aria-pressed="false">
                            @if ($logo = $logoOf($p['key']))
                                <span class="gr-logo has-logo" data-logo="{{ $p['key'] }}" style="background:{{ $logo[0] }};color:{{ $logo[1] }}"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="{{ $logo[2] }}"/></svg></span>
                            @else
                                <span class="gr-logo" data-logo="{{ $p['key'] }}">@include('partials.brand-icon', ['icon' => \App\Support\PlatformIcon::forText($p['label'] === 'X' ? 'Twitter' : $p['label']), 'class' => 'h-4 w-4'])</span>
                            @endif
                            {{ $p['label'] }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="gr-body">
                <div>
                    <p class="gr-label" id="gr-l-cat">{{ __('Category') }}</p>
                    <button type="button" class="gr-pickbox" id="gr-cat" aria-labelledby="gr-l-cat gr-cat-in" aria-haspopup="dialog"><span id="gr-cat-logo" style="display:contents"></span><span class="gr-in" id="gr-cat-in"></span>{!! $chevron !!}</button>
                </div>
                <div>
                    <p class="gr-label" id="gr-l-svc">{{ __('Service') }} <small id="gr-low" hidden>{{ __('Lowest price') }}</small></p>
                    <button type="button" class="gr-pickbox" id="gr-pack" aria-labelledby="gr-l-svc gr-pack-in" aria-haspopup="dialog"><span class="gr-in" id="gr-pack-in"></span><span class="gr-price gr-num" id="gr-pack-price"></span>{!! $chevron !!}</button>
                </div>
                <div id="gr-about" hidden>
                    <p class="gr-label">{{ __('Description') }}</p>
                    <div class="gr-desc">
                        <p class="gr-desc-text is-cut" id="gr-desc"></p>
                        <button type="button" id="gr-desc-more" hidden>{{ __('Read more') }}</button>
                        <p><span>{{ __('Link example:') }}</span> <b id="gr-eg" style="font-weight:600"></b></p>
                        <p><span>{{ __('Refill:') }}</span> <b id="gr-refill" style="font-weight:600"></b></p>
                        <p id="gr-time" hidden><span>{{ __('Average time:') }}</span> <b id="gr-time-v" style="font-weight:600"></b></p>
                    </div>
                </div>
                <div>
                    <label class="gr-label" for="gr-link">{{ __('Link') }} <small>{{ __('No password needed') }}</small></label>
                    <div class="gr-field" id="gr-link-box">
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
                <div>
                    <label class="gr-label" for="gr-qty">{{ __('Quantity') }} <small class="gr-num" id="gr-range"></small></label>
                    <div class="gr-field"><input id="gr-qty" type="text" inputmode="numeric" autocomplete="off" enterkeyhint="done" maxlength="7" placeholder="{{ __('Type an amount') }}"></div>
                    <div class="gr-quick" id="gr-quick"></div>
                </div>
                <div>
                    <p class="gr-label">{{ __('Charge') }}</p>
                    <div class="gr-charge"><b class="gr-num gr-total"></b><small class="gr-note" aria-live="polite"></small></div>
                </div>
                <button type="submit" class="gr-go" id="gr-next" disabled>{{ __('Place order') }}</button>
                <a href="{{ route('wallet.index') }}" class="gr-go" id="gr-fund" hidden>{{ __('Add funds') }}</a>
            </div>
        </form>
    @endif

    <section class="gr-side" id="gr-history">
        <h2 class="gr-h">{{ __('Your orders') }}</h2>
        <div class="gr-list">
            @forelse ($orders as $o)
                <button type="button" class="gr-row" data-ref="{{ $o['ref'] }}" aria-haspopup="dialog" @if ($o['open']) data-open="{{ $o['ref'] }}" @endif @if ($loop->index > 4) hidden @endif>
                    <span class="gr-row-ico">{!! $line($goalIcons[$o['goal']] ?? $goalIcons['views'], 17) !!}</span>
                    <span class="gr-row-main">
                        <b>{{ number_format($o['quantity']) }} {{ __(ucfirst($o['goal'])) }}</b><small>{{ $o['link'] }} · {{ $o['at'] }}</small>
                        @if ($o['open'])<span class="gr-line"><i style="width:{{ max(3, $o['percent']) }}%"></i></span>@endif
                        <small class="gr-far gr-num"></small>
                    </span>
                    <span class="gr-row-end gr-num">{{ $o['total'] }}<span class="gr-state" data-s="{{ $o['status'] }}"></span></span>
                </button>
            @empty
                <p class="gr-none">{{ __('Nothing here yet. Your orders will show up here.') }}</p>
            @endforelse
            @if (count($orders) > 5)
                <button type="button" class="gr-more" id="gr-all">{{ __('Show all') }}</button>
            @endif
        </div>
    </section>
</div>

{{-- One order: how many are delivered and how many are left --}}
<dialog class="gro" id="gro" aria-labelledby="gro-title">
    <div class="gro-top"><h2 id="gro-title" tabindex="-1" autofocus></h2><button type="button" class="gro-x" id="gro-x" aria-label="{{ __('Close') }}">{!! $line('<path d="M6 6l12 12M18 6 6 18"/>', 16) !!}</button></div>
    <div id="gro-body"></div>
</dialog>
<template id="gro-copy">{!! $line('<rect x="9" y="9" width="11" height="11" rx="2.500"/><path d="M5 15h-.500A1.500 1.500 0 0 1 3 13.500v-9A1.500 1.500 0 0 1 4.500 3h9A1.500 1.500 0 0 1 15 4.500V5"/>', 15) !!}</template>

{{-- Every package --}}
<dialog class="grs" id="grs" aria-labelledby="grs-title">
    <div class="grs-head">
        <div class="grs-title">
            <h2 id="grs-title" tabindex="-1" autofocus></h2>
            <button type="button" class="grs-x" id="grs-x" aria-label="{{ __('Close') }}">{!! $line('<path d="M6 6l12 12M18 6 6 18"/>', 16) !!}</button>
        </div>
        <div class="grs-in">
            {!! $line($search, 18) !!}
            <input id="grs-q" type="search" autocomplete="off" autocapitalize="none" autocorrect="off" spellcheck="false" enterkeyhint="search" maxlength="60" aria-label="{{ __('Search') }}">
            <button type="button" class="grs-clear" id="grs-clear" hidden>{{ __('Clear') }}</button>
        </div>
        <div class="grs-tools" id="grs-tools">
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
        <div><dt>{{ __('Service') }}</dt><dd id="grd-pack"></dd></div>
        <div><dt>{{ __('Link') }}</dt><dd id="grd-to"></dd></div>
        <div><dt>{{ __('Total') }}</dt><dd class="gr-num" id="grd-total"></dd></div>
    </dl>
    <ol class="grd-rules" id="grd-rules" hidden></ol>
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
        'menu' => $menu, 'cats' => $cats, 'balance' => $balance, 'symbol' => $symbol,
        'orders' => $orders,
        'urls' => ['services' => route('followers.services'), 'buy' => route('followers.purchase'), 'check' => route('followers.check'), 'status' => url('/followers/orders')],
        't' => [
            'goal' => ['followers' => __('Followers'), 'likes' => __('Likes'), 'views' => __('Views'), 'shares' => __('Shares')],
            'subs' => __('Subscribers'), 'members' => __('Members'),
            'per' => __('for 1,000'), 'range' => __(':min to :max'), 'count' => __(':n available'), 'empty' => __('Nothing to show here right now. Try another option.'),
            'loadFail' => __('Could not load the services.'), 'retry' => __('Try again'), 'wallet' => __('Wallet: :p'), 'short' => __('You need :gap more in your wallet.'),
            'pickPack' => __('Choose a service'), 'pack' => __('Package'), 'low' => __('Lowest price'), 'change' => __('Change'), 'choose' => __('Choose'),
            'all' => __('Search all services'), 'cats' => __('Category'), 'svcs' => __('Service'), 'phCat' => __('Search categories'), 'phSvc' => __('Search this category'), 'phAll' => __('Try: tiktok likes'),
            'type' => __('Type a word to search every platform, like "tiktok likes" or "nigerian".'), 'inAll' => __('Search all services'), 'packs' => __(':n services'), 'pack1' => __('1 service'), 'seeMore' => __('Read more'), 'seeLess' => __('Read less'), 'found' => __(':n found'), 'some' => __(':s of :n'), 'none' => __('Nothing matches ":q". Try fewer words.'), 'refill' => __('Refill'), 'yes' => __('Yes'), 'no2' => __('No'), 'more' => __('Show more'),
            'pickQty' => __('Type how many'), 'outOf' => __('This service allows :min to :max'),
            'hintPage' => __('Link to the page or channel. It must be public.'), 'hintPost' => __('Link to the post or video. It must be public.'),
            'badLink' => __('Paste a full :name link.'),
            'seenWait' => __('Checking…'), 'seenOk' => __('Found on :name'), 'seenFans' => __(':n followers'),
            'seenUnsure' => __('We could not confirm this one. Open it and check the spelling.'), 'seenOpen' => __('Open it to make sure it is the right one.'),
            'confirmUnsure' => __('We could not confirm this link. Pay only if you opened it and it is right.'),
            'confirm' => __('Check before you pay'), 'confirmText' => __('Keep the account public until it is done, and do not change the username or link.'),
            'pay' => __('Pay :p'), 'edit' => __('Go back'), 'busy' => __('Sending your order'), 'busyText' => __('Please keep this page open.'),
            'sent' => __('Order received'), 'sentText' => __('It is in progress. Speed depends on the service, and you can follow it under Your orders.'),
            'rules' => [
                [__('Keep the account public.'), __('A private account cannot receive anything.')],
                [__('Do not change the username, and do not delete the post.'), __('The order goes to the exact link you gave.')],
                [__('Do not buy for the same link again until this one is done.'), __('That includes other sites. The count gets mixed up.')],
                [__('Some may drop later.'), __('Only a service that says Refill can replace them.')],
                [__('Keep your password to yourself.'), __('We never need it.')],
            ],
            'done' => __('Delivered'), 'doneText' => __('Your order is complete.'), 'no' => __('Order not completed'), 'back' => __('Your :p is back in your wallet.'),
            'review' => __('We are checking this order'), 'reviewText' => __('We did not get a clear answer yet, so our team is checking it. Please do not order it again.'),
            'net' => __('No connection. Tap to try again; you will not be charged twice.'), 'close' => __('Close'), 'again' => __('Done'),
            'expired' => __('Your session expired. Reload the page and try again.'), 'slow' => __('Too many tries. Please wait a minute.'), 'oops' => __('Something went wrong. Please try again.'),
            'far' => __(':d delivered · :l left'), 'farDone' => __('All :q delivered'), 'farWait' => __('Waiting for the first update'),
            'd' => ['delivered' => __('Delivered'), 'left' => __('Left'), 'ordered' => __('Ordered'), 'status' => __('Status'), 'service' => __('Service'), 'link' => __('Link'), 'start' => __('Started at'), 'now' => __('Now, about'), 'goal' => __('Will reach'), 'end' => __('Reached, about'), 'noStart' => __('Not sent yet'), 'paid' => __('Paid'), 'back' => __('Money back'), 'date' => __('Date'), 'checked' => __('Last checked'), 'ref' => __('Reference'), 'copied' => __('Copied')],
            'waitNote' => __('Your order is in. The count will show here when the service starts sending updates.'),
            'partNote' => __('The service could not deliver the rest. Your money for the :l that are left was returned.'),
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
    /* How many are delivered and how many are left */
    var orders = {}, shown = null, one = $('gro');
    (cfg.orders || []).forEach(function (o) { orders[o.ref] = o; });
    function far(row, o) {
        row.querySelector('.gr-far').textContent = o.status === 'delivered' ? fill(t.farDone, { q: num(o.quantity) })
            : o.status === 'refunded' ? '' : o.done === null ? (o.open ? t.farWait : '') : fill(t.far, { d: num(o.done), l: num(o.left) });
    }
    function paintOrder(o) {
        var known = o.done !== null, out = [], dl = el('dl');
        $('gro-title').textContent = num(o.quantity) + ' ' + (t.goal[o.goal] || o.goal);

        var big = el('div', 'gro-big'), p = el('p'), bar = el('div', 'gro-bar'), fillUp = el('i');
        p.append(el('b', 'gr-num', known ? num(o.done) + ' / ' + num(o.quantity) : '– / ' + num(o.quantity)), el('span', 'gr-num', known ? o.percent + '%' : ''));
        fillUp.style.width = (known && o.done > 0 ? Math.max(2, o.percent) : 0) + '%'; bar.append(fillUp); big.append(p, bar); out.push(big);

        var three = el('div', 'gro-three');
        [[t.d.delivered, o.done], [t.d.left, o.left], [t.d.ordered, o.quantity]].forEach(function (x) { var c = el('div'); c.append(el('b', 'gr-num', x[1] === null ? '–' : num(x[1])), el('small', null, x[0])); three.append(c); });
        out.push(three);

        /* The account itself: started at, now, will reach. Worked out from the start count. */
        if (o.start !== null && o.status !== 'refunded') {
            var way = el('div', 'gro-way'), add = function (name, n) { var c = el('div'); c.append(el('small', null, name), el('b', 'gr-num', num(n))); way.append(c); };
            add(t.d.start, o.start);
            if (known) add(o.open ? t.d.now : t.d.end, o.start + o.done);
            if (o.open) add(t.d.goal, o.start + o.quantity);
            out.push(way);
        }
        if (o.open && !known) out.push(el('p', 'gro-note', t.waitNote));
        if (o.status === 'partial' && known) out.push(el('p', 'gro-note', fill(t.partNote, { l: num(o.left) })));

        function line(name, value, copy) {
            var d = el('div'), dd = el('dd'); dd.append(value instanceof Node ? value : el('span', null, value));
            if (copy) {
                var b = el('button', 'gro-copy'); b.type = 'button'; b.setAttribute('aria-label', name + ': copy'); b.append(icon('gro-copy'));
                b.addEventListener('click', function () { if (navigator.clipboard) navigator.clipboard.writeText(copy).then(function () { dd.firstChild.textContent = t.d.copied; setTimeout(function () { dd.firstChild.textContent = copy; }, 1300); }).catch(function () {}); });
                dd.style.paddingRight = 0; dd.append(b);
            }
            d.append(el('dt', null, name), dd); dl.append(d);
        }
        var st = el('span', 'gr-state', t.st[o.status] || o.status); st.dataset.s = o.status; line(t.d.status, st);
        if (o.start === null && o.open) line(t.d.start, t.d.noStart);
        line(t.d.service, o.name);
        if (/^https:\/\//i.test(o.url || '')) { var a = el('a', null, o.link); a.href = o.url; a.target = '_blank'; a.rel = 'noopener noreferrer'; line(t.d.link, a); } else line(t.d.link, o.link);
        line(t.d.paid, o.total);
        if (o.refunded) line(t.d.back, o.refunded);
        line(t.d.date, o.when);
        if (o.open) line(t.d.checked, o.checked);
        line(t.d.ref, o.ref, o.ref);
        out.push(dl); $('gro-body').replaceChildren.apply($('gro-body'), out);
    }
    document.body.append(one);
    $('gro-x').addEventListener('click', function () { one.close(); });
    one.addEventListener('click', function (e) { if (e.target === one) one.close(); });
    one.addEventListener('close', function () { shown = null; });
    document.querySelectorAll('.gr-row[data-ref]').forEach(function (row) {
        far(row, orders[row.dataset.ref]);
        row.addEventListener('click', function () { shown = row.dataset.ref; paintOrder(orders[shown]); one.showModal(); one.scrollTop = 0; });
    });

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
                orders[o.ref] = o; far(row, o); if (shown === o.ref) paintOrder(o);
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
    function get(ask) {
        var key = JSON.stringify(ask);
        if (saved[key]) return Promise.resolve(saved[key]);
        return call(cfg.urls.services + '?' + new URLSearchParams(ask)).then(function (r) {
            if (!r.ok) throw new Error(r.http === 429 ? t.slow : t.loadFail);
            if (r.json.data.services.length) saved[key] = r.json.data;
            return r.json.data;
        });
    }
    function logo(key) {
        var from = document.querySelector('[data-logo="' + key + '"]'); if (!from) return el('span');
        var n = from.cloneNode(true); n.removeAttribute('data-logo'); return n;
    }
    function redo(node) { node.classList.remove('is-new'); void node.offsetWidth; node.classList.add('is-new'); }

    var examples = {
        instagram: ['instagram.com/username', 'instagram.com/p/post-id'], tiktok: ['tiktok.com/@username', 'tiktok.com/@username/video/123'], facebook: ['facebook.com/pagename', 'facebook.com/pagename/posts/123'],
        youtube: ['youtube.com/@channel', 'youtube.com/watch?v=video-id'], twitter: ['x.com/username', 'x.com/username/status/123'], telegram: ['t.me/channel', 't.me/channel/123'],
        threads: ['threads.net/@username', 'threads.net/@username/post/123'], spotify: ['open.spotify.com/artist/id', 'open.spotify.com/track/id'], snapchat: ['snapchat.com/add/username', 'snapchat.com/spotlight/id'],
        linkedin: ['linkedin.com/company/name', 'linkedin.com/posts/id'], twitch: ['twitch.tv/channel', 'twitch.tv/videos/123'],
    };
    function drawPack(state) {   // wait, fail, empty, or the chosen service
        var wrap = $('gr-pack-in'), s = picked;
        failed = state === 'fail';
        $('gr-low').hidden = !(s && lowest); $('gr-pack-price').replaceChildren(); $('gr-about').hidden = !s;
        if (!s) { wrap.replaceChildren(state === 'wait' ? el('span', 'gr-wait') : el('span', 'gr-name', state === 'fail' ? t.loadFail + ' ' + t.retry + '.' : state === 'empty' ? t.empty : t.pickPack)); return; }
        wrap.replaceChildren(el('span', 'gr-name', s.name)); $('gr-pack-price').append.apply($('gr-pack-price'), priceTag(s).childNodes);
        redo($('gr-pack'));
        var text = $('gr-desc'), more = $('gr-desc-more'), about = s.desc || parts(s.name)[1].split(' · ').filter(Boolean).join('\n');
        text.textContent = about; text.hidden = !about; text.classList.add('is-cut'); more.textContent = t.seeMore; more.hidden = !(about && text.scrollHeight > text.clientHeight + 2);
        $('gr-eg').parentNode.hidden = /example|\.com\/|t\.me\//i.test(s.desc || '');
        $('gr-eg').textContent = (examples[s.platform] || [plat.hosts[0] + '/…'])[s.goal === 'followers' ? 0 : 1] || plat.hosts[0] + '/…';
        $('gr-refill').textContent = s.refill ? t.yes : t.no2;
        $('gr-time').hidden = !s.time; $('gr-time-v').textContent = s.time || '';
    }
    function pick(s, isLowest) {
        var moved = !plat || plat.key !== s.platform || goal !== s.goal;
        picked = s; lowest = !!isLowest; plat = platOf(s.platform); goal = s.goal;
        drawPack(); draw();
        if (!moved) return;
        hint.textContent = goal === 'followers' ? t.hintPage : t.hintPost;
        link.placeholder = plat.hosts[0] + '/…';
        if (link.value.trim() && !goodLink()) { link.value = ''; $('gr-paste').hidden = !canPaste; }   // a link for something else
        linkError(''); lookUp();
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
        if (!v || !plat) return null;
        if (goal === 'followers' && /^@?[A-Za-z0-9._]{2,30}$/.test(v) && !/\.(com|net|me|be|tv|watch)$/i.test(v)) return ['instagram', 'tiktok', 'twitter', 'telegram', 'threads'].indexOf(plat.key) > -1 ? v : null;
        try {
            var u = new URL(/^https?:\/\//i.test(v) ? v : 'https://' + v), h = u.hostname.toLowerCase();
            return u.pathname.replace(/\//g, '') && plat.hosts.some(function (x) { return h === x || h.slice(-x.length - 1) === '.' + x; }) ? v : null;
        } catch (e) { return null; }
    }

    /* Tab → category → service */
    var tab = 'all', cat = null;
    function inTab(c, k) { return k === 'all' || (k === 'ng' ? c.ng : c.platform === k); }
    function setTab(k, chosen, service) {
        tab = k;
        var row = $('gr-tabs');
        row.querySelectorAll('.gr-tab').forEach(function (b) {
            var on = b.dataset.tab === k; b.setAttribute('aria-pressed', on ? 'true' : 'false');
            if (on && row.scrollWidth > row.clientWidth) row.scrollTo({ left: b.offsetLeft - row.offsetLeft - (row.clientWidth - b.offsetWidth) / 2, behavior: 'smooth' });
        });
        setCat(chosen || cfg.cats.filter(function (c) { return inTab(c, k); })[0], service);
    }
    function setCat(c, service) {
        cat = c;
        $('gr-cat-logo').replaceChildren(logo(c.platform)); $('gr-cat-in').replaceChildren(el('span', 'gr-name', c.name)); redo($('gr-cat'));
        if (service) { ++loads; pick(service); } else load();
    }
    function load() {
        var mine = ++loads;
        picked = null; drawPack('wait'); draw();
        get({ cat: cat.code }).then(function (d) {
            if (mine !== loads) return;   // they already moved on
            flat = d.flat;
            if (d.services.length) pick(d.services[0], d.services.length > 1); else drawPack('empty');
        }).catch(function () { if (mine === loads) drawPack('fail'); });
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
        $('gr-next').disabled = total === null; $('gr-next').hidden = short; $('gr-fund').hidden = !short;
        if (short) say(fill(t.short, { gap: cash(Math.ceil(total - balance)) }));
        else if (total !== null) say(fill(t.wallet, { p: cash(Math.floor(balance)) }));
        else if (s && qty) say(fill(t.outOf, { min: num(s.min), max: num(s.max) }));
        else say(s ? t.pickQty : t.pickPack);
    }
    $('gr-tabs').addEventListener('click', function (e) { var b = e.target.closest('.gr-tab'); if (b && b.dataset.tab !== tab) setTab(b.dataset.tab); });
    $('gr-desc-more').addEventListener('click', function () { var cut = $('gr-desc').classList.toggle('is-cut'); this.textContent = cut ? t.seeMore : t.seeLess; });

    /* ── One sheet, three jobs: categories (cat), services in a category (svc), search everything (all) ── */
    var q = $('grs-q'), body = $('grs-body'), mode = 'svc', refill = false, finds = 0, wait = null;
    function words() { return q.value.trim().toLowerCase().split(/\s+/).filter(Boolean); }
    function has(text, list) { text = ' ' + text.toLowerCase().replace(/[^a-z0-9]+/g, ' '); return list.every(function (w) { return text.indexOf(' ' + w.replace(/[^a-z0-9]+/g, '')) > -1; }); }
    function rowBase(i, on, platform) {
        var b = el('button', 'grs-row'), ico = logo(platform);
        ico.classList.add('grs-ico'); b.type = 'button'; b.style.setProperty('--i', Math.min(i, 9)); b.setAttribute('aria-pressed', on ? 'true' : 'false'); b.append(ico);
        return b;
    }
    function catRow(c, i) {
        var b = rowBase(i, cat === c, c.platform), main = el('span', 'grs-main');
        main.append(el('span', 'gr-name', c.name), el('span', 'grs-foot gr-num', c.n === 1 ? t.pack1 : fill(t.packs, { n: num(c.n) }))); b.append(main);
        b.addEventListener('click', function () { sheet.close(); setCat(c); });
        return b;
    }
    function svcRow(s, i) {
        var n = parts(s.name), b = rowBase(i, picked && picked.code === s.code, s.platform), main = el('span', 'grs-main'), foot = el('span', 'grs-foot gr-num');
        main.append(el('span', 'gr-name', n[0])); if (n[1]) main.append(el('span', 'gr-info', n[1]));
        if (s.refill) foot.append(el('i', null, t.refill));
        foot.append(el('span', null, range(s))); main.append(foot); b.append(main, priceTag(s));
        b.addEventListener('click', function () {
            sheet.close();
            var c = cfg.cats.filter(function (x) { return x.code === s.cat; })[0] || cat;
            if (c === cat) { ++loads; pick(s); } else setTab(inTab(c, tab) ? tab : 'all', c, s);
        });
        return b;
    }
    function fillSheet(rows, make, total, from) {
        if (!from) { body.replaceChildren(); body.scrollTop = 0; }
        body.append.apply(body, rows.slice(from, from + 25).map(make));
        if (rows.length > from + 25) {
            var more = el('button', 'gr-more', t.more); more.type = 'button';
            more.addEventListener('click', function () { more.remove(); fillSheet(rows, make, total, from + 25); }); body.append(more);
        }
        if (!rows.length) {
            var no = el('div', 'gr-none', q.value.trim() ? fill(t.none, { q: q.value.trim() }) : t.empty); body.append(no);
            if (mode === 'svc' && q.value.trim()) { var wide = el('button', 'gr-more', t.inAll); wide.type = 'button'; wide.addEventListener('click', function () { setMode('all'); find(); }); no.append(wide); }
        }
        $('grs-count').textContent = !total ? '' : total > rows.length ? fill(t.some, { s: rows.length, n: num(total) }) : fill(t.found, { n: num(total) });
    }
    function find() {
        clearTimeout(wait);
        var mine = ++finds, w = words(), ask;
        $('grs-clear').hidden = !q.value; $('grs-count').textContent = '';
        if (mode === 'cat') {
            var cats = cfg.cats.filter(function (c) { return inTab(c, tab) && has(c.name + ' ' + platOf(c.platform).label, w); });
            return fillSheet(cats, catRow, cats.length, 0);
        }
        if (mode === 'all' && !w.length) return body.replaceChildren(el('p', 'gr-none', t.type));
        ask = mode === 'all' ? { q: q.value.trim(), platform: plat ? plat.key : '', refill: refill ? 1 : 0 } : { cat: cat.code };
        var slow = setTimeout(function () { if (mine === finds) body.replaceChildren.apply(body, [0, 1, 2, 3, 4].map(function () { return el('div', 'grs-ghost'); })); }, 120);
        get(ask).then(function (d) {
            clearTimeout(slow); if (mine !== finds) return;
            flat = d.flat;
            var rows = mode === 'all' ? d.services : d.services.filter(function (s) { return (!refill || s.refill) && has(s.name, w); });
            fillSheet(rows, svcRow, mode === 'all' || (!refill && !w.length) ? d.total : rows.length, 0);
        }).catch(function (e) {
            clearTimeout(slow); if (mine !== finds) return;
            var no = el('div', 'gr-none', e.message === t.slow ? t.slow : t.loadFail), again = el('button', 'gr-more', t.retry);
            again.type = 'button'; again.addEventListener('click', find); no.append(again); body.replaceChildren(no);
        });
    }
    function setMode(m) {
        mode = m;
        $('grs-title').textContent = m === 'cat' ? t.cats : m === 'svc' ? cat.name : t.all;
        q.placeholder = m === 'cat' ? t.phCat : m === 'svc' ? t.phSvc : t.phAll;
        sheet.querySelectorAll('[data-refill]').forEach(function (b) { b.hidden = m === 'cat'; });
    }
    function setRefill(on) { refill = on; sheet.querySelectorAll('[data-refill]').forEach(function (b) { b.setAttribute('aria-pressed', (b.dataset.refill === '1') === on ? 'true' : 'false'); }); }
    function openSheet(m) { q.value = ''; setRefill(false); setMode(m); sheet.showModal(); find(); if (m === 'all') q.focus(); }
    $('gr-find').addEventListener('click', function () { openSheet('all'); });
    $('gr-cat').addEventListener('click', function () { openSheet('cat'); });
    $('gr-pack').addEventListener('click', function () { if (failed) load(); else openSheet('svc'); });
    $('grs-x').addEventListener('click', function () { sheet.close(); });
    $('grs-clear').addEventListener('click', function () { q.value = ''; q.focus(); find(); });
    q.addEventListener('input', function () { ++finds; $('grs-clear').hidden = !q.value; clearTimeout(wait); wait = setTimeout(find, mode === 'all' ? 300 : 80); });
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
    setTab('all');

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
        $('grd-rules').hidden = !o.rules;
        $('grd-rules').replaceChildren.apply($('grd-rules'), (o.rules || []).map(function (r) {
            var li = document.createElement('li'), s = document.createElement('span'), b = document.createElement('b');
            b.textContent = r[0]; s.append(b, ' ' + r[1]); li.append(s); return li;
        }));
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
        else show({ icon: 'gr-i-ok', cls: 'is-ok', title: t.sent, text: t.sentText, rules: t.rules, go: t.again, onGo: shut });
    }
    dlg.addEventListener('cancel', function (e) { if (busy) e.preventDefault(); });
    dlg.addEventListener('click', function (e) { if (e.target === dlg && !busy && !finished) dlg.close(); });
    dlg.addEventListener('close', function () { asking = false; if (finished) window.location.reload(); });   // show the order in the list
})();
</script>
@endverbatim
@endpush