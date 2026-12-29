@extends('layouts.app')

@section('title', __('Websites'))

@section('content')
@php
    // Sizes are set inline so site-wide icon rules cannot shrink them.
    $ico = fn (string $d, int $n = 16) => '<svg viewBox="0 0 24 24" width="' . $n . '" height="' . $n . '" style="display:block;flex-shrink:0;width:' . $n . 'px !important;height:' . $n . 'px !important;max-width:none !important" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
    $icons = [
        'site'  => '<rect x="3" y="4.500" width="18" height="15" rx="3"/><path d="M3 9.500h18M6.500 7h.1M9.500 7h.1"/>',
        'file'  => '<path d="M12 4v11m0 0-4-4m4 4 4-4M5 19.500h14"/>',
        'wand'  => '<path d="m4 20 11-11M14 4.500l.8 2.200 2.200.8-2.200.8-.8 2.200-.8-2.200-2.200-.8 2.200-.8zM19 13l.6 1.400 1.400.6-1.400.6-.6 1.400-.6-1.400-1.400-.6 1.400-.6z"/>',
        'eye'   => '<path d="M2.500 12S6 5.500 12 5.500 21.500 12 21.500 12 18 18.500 12 18.500 2.500 12 2.500 12z"/><circle cx="12" cy="12" r="3"/>',
        'tick'  => '<path d="m5 12.500 4.500 4.500L19 7.500"/>',
        'share' => '<path d="M12 15V4m0 0L8 8m4-4 4 4M5 13v5.500A1.500 1.500 0 0 0 6.500 20h11a1.500 1.500 0 0 0 1.500-1.500V13"/>',
        'out'   => '<path d="M9 5H6a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-3M13 4h7v7M20 4l-9 9"/>',
        'phone' => '<rect x="7" y="2.500" width="10" height="19" rx="2.500"/><path d="M11 18.500h2"/>',
        'pc'    => '<rect x="3" y="4" width="18" height="12.500" rx="2"/><path d="M8.500 20.500h7M12 16.500v4"/>',
        'go'    => '<path d="m9 6 6 6-6 6"/>',
        'x'     => '<path d="M6 6l12 12M18 6 6 18"/>',
    ];
    $cats = $sites->pluck('category')->unique()->values();
@endphp
<style>
    /* ── Websites: the pictures do the talking. Phone first, colours come from the layout ── */
    .ws { display:grid; grid-template-columns:minmax(0,1fr); gap:22px; color:var(--ink); }
    .ws, .ws *, .wss, .wss *, .wsd, .wsd * { box-sizing:border-box; }
    .ws [hidden], .wss [hidden], .ws-toast[hidden] { display:none !important; }
    .ws :is(p,h2,h3), .wss :is(p,h2,h3) { margin:0; }
    .ws button, .wss button, .wsd button { font-family:inherit; cursor:pointer; -webkit-tap-highlight-color:transparent; touch-action:manipulation; }

    /* Top: a wall of the real websites, moving slowly */
    .ws-top { position:relative; isolation:isolate; overflow:hidden; display:flex; align-items:flex-end; min-height:204px; padding:20px; border-radius:28px; background:var(--night); color:#fff; }
    .ws-top > div:first-child { max-width:54%; }
    .ws-top h2 { font-size:23px; font-weight:800; letter-spacing:-.04em; line-height:1.14; color:#fff; text-wrap:balance; }
    .ws .ws-top p { margin-top:8px; font-size:12.5px; line-height:1.5; color:rgba(255,255,255,.78); }
    .ws-wall { position:absolute; z-index:-1; top:-70px; right:-34px; display:flex; gap:9px; height:360px; transform:rotate(9deg); }
    .ws-wall div { display:grid; align-content:start; gap:9px; width:92px; animation:ws-drift 38s linear infinite; } .ws-wall div:last-child { margin-top:-60px; animation-duration:52s; animation-direction:reverse; }
    .ws-wall :is(img,i) { display:block; width:92px; height:76px; max-width:none; border-radius:11px; object-fit:cover; object-position:top; background:#fff; } .ws-wall i { background:#d24417; } .ws-wall i:nth-child(3n+2) { background:#f3b89f; } .ws-wall i:nth-child(3n) { background:#fae8e0; }
    .ws-top::after { content:""; position:absolute; z-index:-1; inset:0; background:linear-gradient(90deg, var(--night) 42%, transparent 78%); }
    @media (min-width:640px) { .ws-top { min-height:250px; padding:34px; border-radius:32px; } .ws-top > div:first-child { max-width:380px; } .ws-top h2 { font-size:34px; } .ws .ws-top p { font-size:14px; } .ws-wall { top:-90px; right:10px; gap:14px; height:520px; } .ws-wall div { width:190px; gap:14px; } .ws-wall :is(img,i) { width:190px; height:140px; border-radius:16px; } .ws-top::after { background:linear-gradient(90deg, var(--night) 34%, transparent 66%); } }

    /* Shop or mine */
    .ws-tabs { display:grid; grid-template-columns:1fr 1fr; gap:4px; padding:4px; border-radius:24px; background:var(--bg); } @media (min-width:640px) { .ws-tabs { width:340px; } }
    .ws-tabs button { min-height:40px; border:0; border-radius:20px; background:none; color:var(--muted); font-size:13px; font-weight:700; transition:background .2s, color .2s; } .ws-tabs button[aria-selected="true"] { background:var(--surface); color:var(--ink); box-shadow:0 1px 3px rgba(20,10,5,.12); } .dark .ws-tabs button[aria-selected="true"] { background:var(--line); }
    .ws-cats { display:flex; gap:22px; margin:-6px -14px 18px; padding:0 14px; overflow-x:auto; border-bottom:1px solid var(--line); scrollbar-width:none; } .ws-cats::-webkit-scrollbar { display:none; }
    .ws-cats button { position:relative; flex:none; min-height:44px; padding:0; border:0; background:none; color:var(--muted); font-size:13.5px; font-weight:600; transition:color .2s; } .ws-cats button::after { content:""; position:absolute; left:0; right:0; bottom:0; height:2.5px; border-radius:2px; background:var(--blue); transform:scaleX(0); transition:transform .25s var(--ease); }
    .ws-cats button[aria-pressed="true"] { color:var(--ink); font-weight:700; } .ws-cats button[aria-pressed="true"]::after { transform:none; }

    /* A website, in a browser window, on its own colour */
    .ws-grid { display:grid; grid-template-columns:minmax(0,1fr); gap:28px; } @media (min-width:600px) { .ws-grid { grid-template-columns:repeat(2, minmax(0,1fr)); gap:34px 20px; } } @media (min-width:1180px) { .ws-grid { grid-template-columns:repeat(3, minmax(0,1fr)); } }
    .ws-item { display:block; width:100%; min-width:0; padding:0; border:0; background:none; color:var(--ink); text-align:left; }
    .ws-stage { --tone:#d24417; position:relative; display:block; overflow:hidden; padding:26px 26px 0; border-radius:28px; background:color-mix(in srgb, var(--tone) 15%, var(--surface)); transition:background .5s; } .dark .ws-stage { background:color-mix(in srgb, var(--tone) 30%, var(--surface)); }
    .ws-win { display:block; overflow:hidden; border-radius:13px 13px 0 0; background:#fff; box-shadow:0 14px 34px -14px color-mix(in srgb, var(--tone) 60%, rgba(20,10,5,.6)); transition:transform .4s var(--ease); }
    .ws-dots { display:flex; gap:5px; height:21px; padding:8px 0 0 11px; background:#fff; } .ws-dots i { width:6px; height:6px; border-radius:50%; background:#dcd5d1; }
    .ws-win img { display:block; width:100%; height:auto; max-width:none; aspect-ratio:16/10.4; object-fit:cover; object-position:top; background:#f3efec; }
    @media (hover:hover) { .ws-item:hover .ws-win { transform:translateY(-7px); } } .ws-item:active .ws-win { transform:translateY(-5px); }
    .ws-few { position:absolute; left:14px; top:14px; z-index:1; padding:4px 11px; border-radius:13px; background:#2a1710; color:#fff; font-size:11px; font-weight:700; }
    .ws-name { display:flex; align-items:baseline; justify-content:space-between; gap:14px; margin:13px 4px 0; } .ws-name b { min-width:0; overflow:hidden; font-size:15.5px; font-weight:800; letter-spacing:-.025em; text-overflow:ellipsis; white-space:nowrap; } .ws-name em { flex-shrink:0; font-size:14.5px; font-style:normal; font-weight:700; letter-spacing:-.02em; } .ws-name em small { font-size:12px; font-weight:500; letter-spacing:0; color:var(--muted); }
    .ws-item > small { display:block; margin:2px 4px 0; overflow:hidden; font-size:12.5px; line-height:1.45; color:var(--muted); text-overflow:ellipsis; white-space:nowrap; }

    /* My websites */
    .ws-mine { display:grid; grid-template-columns:repeat(auto-fill, minmax(min(100%, 330px), 1fr)); gap:10px; }
    .ws-row { display:flex; align-items:center; gap:13px; width:100%; min-width:0; padding:10px 14px 10px 10px; border:1px solid var(--line); border-radius:22px; background:var(--surface); color:var(--ink); text-align:left; transition:background .2s; } .ws-row:active { background:var(--bg); }
    .ws-thumb { display:grid; place-items:center; width:86px; height:64px; flex-shrink:0; overflow:hidden; border-radius:14px; background:var(--peach); color:var(--accent); } .ws-thumb img { display:block; width:100%; height:100%; max-width:none; object-fit:cover; object-position:top; }
    .ws-in { flex:1; min-width:0; } .ws-in b, .ws-in small { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; } .ws-in b { font-size:14px; font-weight:700; letter-spacing:-.015em; line-height:1.4; } .ws-in small { font-size:12px; line-height:1.45; color:var(--muted); }
    .ws-pill { display:block; margin-top:3px; font-size:12px; font-weight:700; line-height:1.4; color:var(--muted); } .ws-pill.done { color:var(--mint); } .ws-pill:is(.waiting,.processing) { color:#92560a; } .dark .ws-pill:is(.waiting,.processing) { color:#fbbf24; }
    .ws-none { display:grid; justify-items:center; gap:5px; padding:38px 20px 44px; text-align:center; font-size:13px; line-height:1.5; color:var(--muted); } .ws-none b { font-size:16px; font-weight:800; letter-spacing:-.02em; color:var(--ink); }

    /* The window that opens */
    .wss { position:fixed; inset:auto 0 0; width:100%; max-width:none; max-height:94vh; max-height:94dvh; margin:0; padding:0; border:0; border-radius:30px 30px 0 0; overflow:hidden; background:var(--surface); color:var(--ink); }
    .wss[open] { display:flex; flex-direction:column; animation:ws-up .38s var(--ease); } .wss::backdrop { background:rgba(8,8,12,.6); }
    @media (min-width:640px) { .wss { inset:0; width:460px; height:max-content; max-height:min(90vh, 800px); margin:auto; border-radius:30px; } .wss[open] { animation-name:ws-rise; } .wss.is-site { width:min(560px, calc(100% - 32px)); } }
    .wss-top { display:flex; align-items:center; gap:8px; flex-shrink:0; padding:15px 14px 11px 20px; } .wss-top h2 { flex:1; min-width:0; outline:0; font-size:18px; font-weight:800; letter-spacing:-.03em; line-height:1.25; color:var(--ink) !important; overflow-wrap:anywhere; }
    .ws-round { display:grid; place-items:center; width:40px; height:40px; flex-shrink:0; padding:0; border:0; border-radius:50%; background:var(--bg); color:var(--ink); }
    .wss-body { flex:1; min-height:0; padding:3px 20px 22px; overflow-y:auto; overscroll-behavior:contain; font-size:13.5px; line-height:1.6; }
    .wss-foot { flex-shrink:0; padding:12px 20px calc(14px + env(safe-area-inset-bottom, 0px)); border-top:1px solid var(--line); }
    .ws-buy { display:flex; align-items:center; gap:18px; } .ws-buy > div { flex-shrink:0; } .ws-buy small { display:block; font-size:11.5px; font-weight:500; line-height:1.3; color:var(--muted); } .ws-buy strong { display:block; font-size:21px; font-weight:800; letter-spacing:-.035em; line-height:1.25; font-variant-numeric:tabular-nums; }

    .ws-show { margin-bottom:16px; } .wss .ws-stage { padding:22px 22px 0; border-radius:24px; }
    .ws-pics { display:flex; overflow-x:auto; scroll-snap-type:x mandatory; scrollbar-width:none; } .ws-pics::-webkit-scrollbar { display:none; } .ws-pics img { flex:0 0 100%; scroll-snap-align:start; }
    .ws-try { position:absolute; left:50%; bottom:16px; display:inline-flex; align-items:center; gap:8px; height:44px; padding:0 19px 0 16px; border:0; border-radius:22px; background:#fff; color:#2a1710; font-size:13.5px; font-weight:700; white-space:nowrap; transform:translateX(-50%); box-shadow:0 0 0 1px rgba(42,23,16,.08), 0 10px 26px -8px rgba(20,10,5,.5); transition:transform .15s; } .ws-try:active { transform:translateX(-50%) scale(.96); } .ws-try svg { color:#d24417; }
    .ws-mini { display:flex; gap:8px; margin-top:9px; overflow-x:auto; padding:2px; scrollbar-width:none; } .ws-mini button { flex:0 0 58px; height:42px; padding:0; overflow:hidden; border:0; border-radius:11px; background:var(--bg); opacity:.55; transition:opacity .2s, box-shadow .2s; } .ws-mini button[aria-current="true"] { opacity:1; box-shadow:0 0 0 2px var(--blue); } .ws-mini img { display:block; width:100%; height:100%; max-width:none; object-fit:cover; object-position:top; }
    .ws-lead { font-size:14px; line-height:1.55; color:var(--muted); }
    .wss h3 { margin:22px 0 10px !important; font-size:14.5px; font-weight:800; letter-spacing:-.02em; color:var(--ink); }
    .ws-text { white-space:pre-line; overflow-wrap:anywhere; }
    .ws-ticks { display:grid; gap:9px; margin:0; padding:0; list-style:none; } .ws-ticks li { display:flex; gap:10px; overflow-wrap:anywhere; } .ws-ticks svg { margin-top:3px; color:var(--mint); }
    .ws-btn { display:flex; align-items:center; justify-content:center; gap:8px; width:100%; min-height:52px; padding:0 20px; border:0; border-radius:26px; background:var(--blue); color:#fff !important; font-size:14.5px; font-weight:700; text-decoration:none; transition:transform .15s, background .2s; } .ws-btn:hover { background:var(--blue-2); } .ws-btn:active { transform:scale(.98); } .ws-btn:disabled { opacity:.6; cursor:not-allowed; }
    .ws-btn.is-soft { min-height:44px; background:none; color:var(--muted) !important; font-size:13.5px; } .ws-btn.is-soft:hover { background:var(--bg); color:var(--ink) !important; }

    .ws-pick { display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:10px; margin-top:16px; } .ws-pick label { display:flex; margin:0; cursor:pointer; } .ws-pick input { position:absolute; opacity:0; width:1px; height:1px; }
    .ws-pick label > span { position:relative; display:block; width:100%; padding:14px 15px 15px; border:1.5px solid var(--line); border-radius:22px; transition:border-color .2s, background .2s; } .ws-pick label > span > span:first-child { display:block; margin-bottom:10px; color:var(--accent); }
    .ws-pick b { display:block; font-size:13.5px; font-weight:700; letter-spacing:-.015em; line-height:1.35; } .ws-pick small { display:block; margin-top:3px; font-size:12px; line-height:1.45; color:var(--muted); } .ws-pick em { display:block; margin-top:9px; font-size:16px; font-style:normal; font-weight:800; letter-spacing:-.03em; }
    .ws-pick label > span::after { content:""; position:absolute; right:14px; top:14px; width:18px; height:18px; border:1.5px solid var(--line); border-radius:50%; background:var(--surface); transition:border .2s; } .ws-pick input:checked + span { border-color:var(--blue); background:var(--blue-t); } .ws-pick input:checked + span::after { border:5.5px solid var(--blue); background:#fff; } .ws-pick input:focus-visible + span { outline:3px solid var(--accent); outline-offset:2px; }

    .ws-f { display:block; margin:0 0 15px; } .ws-f b { display:block; margin-bottom:7px; font-size:13px; font-weight:700; } .ws-f b small { font-size:12px; font-weight:500; color:var(--muted); }
    .wss .ws-f :is(input,textarea) { display:block; width:100%; height:50px; margin:0; padding:0 16px; border:1.5px solid transparent; border-radius:17px; outline:0; background:var(--bg); box-shadow:none; color:var(--ink); font-family:inherit; font-size:16px; } .wss .ws-f textarea { height:auto; min-height:100px; padding:13px 16px; line-height:1.5; resize:vertical; } .wss .ws-f :is(input,textarea):focus { border-color:var(--blue); background:var(--surface); } .ws-f ::placeholder { font-size:14px; color:var(--muted); opacity:.85; }
    .ws-sum { margin:0 0 14px; } .ws-sum div { display:flex; align-items:baseline; justify-content:space-between; gap:20px; padding:10px 0; } .ws-sum div + div { border-top:1px solid var(--line); } .ws-sum dt { flex-shrink:0; color:var(--muted); } .ws-sum dd { min-width:0; margin:0; font-weight:600; text-align:right; overflow-wrap:anywhere; } .ws-sum dd a { color:var(--accent); }
    .ws-bad { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:11px !important; padding:11px 15px; border-radius:18px; background:var(--blue-t); color:var(--accent); font-size:13px; font-weight:600; line-height:1.45; } .ws-bad a { flex-shrink:0; padding:9px 15px; border-radius:18px; background:var(--blue); color:#fff; font-weight:700; text-decoration:none; }
    .ws-note { font-size:12.5px; line-height:1.55; color:var(--muted); overflow-wrap:anywhere; white-space:pre-line; } .ws-note.is-say { padding:13px 16px; border-radius:5px 20px 20px 20px; background:var(--peach); color:var(--brown); font-size:13.5px; }
    .ws-steps { display:grid; grid-template-columns:repeat(3, 1fr); gap:7px; margin:2px 0 20px; padding:0; list-style:none; } .ws-steps li { min-width:0; color:var(--muted); } .ws-steps li::before { content:""; display:block; height:5px; margin-bottom:9px; border-radius:3px; background:var(--line); } .ws-steps .is-on { color:var(--ink); } .ws-steps .is-on::before { background:var(--mint); } .ws-steps .is-now::before { background:linear-gradient(90deg, var(--mint) 50%, var(--line) 50%) 0 0 / 200% 100%; animation:ws-work 2.2s ease-in-out infinite alternate; } .ws-steps b { display:block; font-size:13px; font-weight:700; line-height:1.35; } .ws-steps small { display:block; margin-top:2px; font-size:11.5px; line-height:1.4; color:var(--muted); }
    .ws-ok { display:grid; justify-items:center; gap:4px; padding:10px 0 20px; text-align:center; color:var(--muted); } .ws-ok i { display:grid; place-items:center; width:66px; height:66px; margin-bottom:10px; border-radius:50%; background:var(--mint-t); color:var(--mint); animation:ws-pop .5s var(--ease); } .ws-ok b { font-size:20px; font-weight:800; letter-spacing:-.035em; line-height:1.3; color:var(--ink); }
    .ws-gap { display:grid; gap:4px; }

    /* On a computer: pictures on the left, everything else on the right */
    @media (min-width:960px) { .wss.is-site { width:min(1010px, calc(100% - 60px)); } .wss.is-site .wss-body { display:grid; grid-template-columns:minmax(0,1.22fr) minmax(0,1fr); gap:28px; padding:6px 24px 26px; } .wss.is-site .ws-show { position:sticky; top:0; align-self:start; margin:0; } .wss.is-site .wss-top { padding:18px 18px 12px 24px; } .wss.is-site .wss-top h2 { font-size:22px; } .wss.is-site .wss-foot { padding:14px 24px 18px; } .wss.is-site .ws-buy { justify-content:flex-end; } .wss.is-site .ws-buy .ws-btn { width:260px; } }

    /* Trying a website */
    .wsd { position:fixed; inset:0; width:100%; max-width:none; height:100%; max-height:none; margin:0; padding:0; border:0; background:#1b100b; color:#fff; } .wsd[open] { display:flex; flex-direction:column; animation:ws-fade .2s; }
    .wsd-bar { display:flex; align-items:center; gap:8px; flex-shrink:0; padding:calc(9px + env(safe-area-inset-top, 0px)) 12px 9px 18px; } .wsd-bar b { flex:1; min-width:0; overflow:hidden; font-size:14px; font-weight:700; text-overflow:ellipsis; white-space:nowrap; }
    .wsd-bar :is(a,button) { display:grid; place-items:center; width:40px; height:40px; flex-shrink:0; padding:0; border:0; border-radius:50%; background:rgba(255,255,255,.12); color:#fff; } .wsd-bar button[aria-pressed="true"] { background:var(--blue); }
    .wsd-view { position:relative; flex:1; min-height:0; overflow:hidden; border-radius:18px 18px 0 0; } .wsd-view iframe { position:absolute; top:0; left:50%; border:0; background:#fff; transform-origin:0 0; }

    .ws-toast { position:fixed; left:50%; bottom:calc(var(--tabbar, 60px) + env(safe-area-inset-bottom, 0px) + 14px); z-index:210; width:max-content; max-width:calc(100% - 32px); padding:13px 20px; border-radius:24px; background:#18181b; color:#fff; font-size:13px; font-weight:600; text-align:center; transform:translateX(-50%); }
    :is(.ws,.wss,.wsd) :is(button,a):focus-visible { outline:3px solid var(--accent); outline-offset:2px; }
    @keyframes ws-rise { from { opacity:0; transform:translateY(12px); } }
    @keyframes ws-up { from { transform:translateY(100%); } }
    @keyframes ws-fade { from { opacity:0; } }
    @keyframes ws-pop { from { opacity:0; transform:scale(.7); } 60% { transform:scale(1.06); } }
    @keyframes ws-drift { to { transform:translateY(-50%); } }
    @keyframes ws-work { from { background-position:60% 0; } to { background-position:15% 0; } }
    @media (prefers-reduced-motion:reduce) { .ws *, .wss, .wss *, .wsd { animation:none !important; transition:none !important; } }
</style>

@php
    // The moving wall uses your own pictures. Few pictures are repeated, so it never has a hole.
    $wall = $sites->flatMap(fn ($s) => array_slice($s['pictures'], 0, 2))->take(8)->all();
    while ($wall !== [] && count($wall) < 6) $wall = array_merge($wall, $wall);
    $wall = array_slice($wall, 0, 8);
    $half = (int) ceil(count($wall) / 2);
@endphp
<div class="ws">
    <section class="ws-top">
        <div><h2>{{ __('Your website is already built') }}</h2><p>{{ __('Try one. Download it, or let us put it online for you.') }}</p></div>
        <div class="ws-wall" aria-hidden="true">
            @foreach ($wall === [] ? [[], []] : [array_slice($wall, 0, $half), array_slice($wall, $half)] as $column)
                <div>@for ($turn = 0; $turn < 2; $turn++)@forelse ($column as $u)<img src="{{ $u }}" alt="" decoding="async">@if (count($column) < 4)<img src="{{ $wall[($loop->index + $half + 1) % count($wall)] }}" alt="" decoding="async">@endif @empty @for ($i = 0; $i < 6; $i++)<i></i>@endfor @endforelse @endfor</div>
            @endforeach
        </div>
    </section>

    @if (session('error'))<p class="ws-bad" role="alert" style="margin:0 !important">{{ session('error') }}</p>@endif

    <div class="ws-tabs" id="ws-tabs" role="tablist" hidden><button type="button" role="tab" id="ws-t-shop" aria-controls="ws-shop" aria-selected="true">{{ __('Choose one') }}</button><button type="button" role="tab" id="ws-t-mine" aria-controls="ws-mine" aria-selected="false"></button></div>

    <section id="ws-mine" role="tabpanel" aria-labelledby="ws-t-mine" hidden><div class="ws-mine" id="ws-orders"></div></section>

    <section id="ws-shop">
        @if ($sites->isEmpty())
            <div class="ws-none"><b>{{ __('New websites are on the way') }}</b>{{ __('Nothing is on sale yet. Please check again soon.') }}</div>
        @else
            @if ($cats->count() > 1)
                <div class="ws-cats" role="group" aria-label="{{ __('Kind of website') }}"><button type="button" data-cat="" aria-pressed="true">{{ __('All') }}</button>@foreach ($cats as $c)<button type="button" data-cat="{{ $c }}" aria-pressed="false">{{ $c }}</button>@endforeach</div>
            @endif
            <div class="ws-grid">
                @foreach ($sites as $s)
                    <button type="button" class="ws-item" data-id="{{ $s['id'] }}" data-in="{{ $s['category'] }}">
                        <span class="ws-stage">@if ($s['left'] === 0)<span class="ws-few">{{ __('Sold out') }}</span>@elseif ($s['left'] !== null && $s['left'] <= 3)<span class="ws-few">{{ __('Only :n left', ['n' => $s['left']]) }}</span>@endif<span class="ws-win"><span class="ws-dots"><i></i><i></i><i></i></span><img src="{{ $s['pictures'][0] ?? '' }}" alt="" loading="{{ $loop->index < 3 ? 'eager' : 'lazy' }}" decoding="async" data-tone></span></span>
                        <span class="ws-name"><b>{{ $s['name'] }}</b><em>@if (count($s['prices']) > 1)<small>{{ __('from') }}</small> @endif{{ $symbol . number_format(min($s['prices'])) }}</em></span><small>{{ $s['short'] ?: $s['category'] }}</small>
                    </button>
                @endforeach
            </div>
        @endif
    </section>
</div>

<dialog class="wss" id="ws-sheet" aria-labelledby="ws-title">
    <div class="wss-top"><h2 id="ws-title" tabindex="-1" autofocus></h2><button type="button" class="ws-round" id="ws-share" aria-label="{{ __('Share') }}">{!! $ico($icons['share'], 17) !!}</button><button type="button" class="ws-round" id="ws-x" aria-label="{{ __('Close') }}">{!! $ico($icons['x']) !!}</button></div>
    <div class="wss-body" id="ws-body"></div>
    <div class="wss-foot" id="ws-foot"></div>
</dialog>

<dialog class="wsd" id="ws-demo" aria-labelledby="ws-dname">
    <div class="wsd-bar"><b id="ws-dname"></b><button type="button" id="ws-dp" aria-label="{{ __('See it on a phone') }}">{!! $ico($icons['phone'], 18) !!}</button><button type="button" id="ws-dc" aria-label="{{ __('See it on a computer') }}">{!! $ico($icons['pc'], 18) !!}</button><a id="ws-do" target="_blank" rel="noopener noreferrer" aria-label="{{ __('Open in a new tab') }}">{!! $ico($icons['out'], 17) !!}</a><button type="button" id="ws-dx" aria-label="{{ __('Close') }}">{!! $ico($icons['x']) !!}</button></div>
    <div class="wsd-view" id="ws-view"></div>
</dialog>
<div class="ws-toast" id="ws-toast" role="status" hidden></div>
@endsection

@push('scripts')
<script>window.WS = {{ \Illuminate\Support\Js::from(['sites' => $sites, 'orders' => $orders, 'balance' => $balance, 'symbol' => $symbol, 'csrf' => csrf_token(), 'home' => route('websites.index'), 'buy' => route('websites.purchase'), 'order' => url('/websites/order'), 'funds' => Route::has('wallet.index') ? route('wallet.index') : null, 'support' => Route::has('support.index') ? route('support.index') : null, 'icons' => array_map(fn ($d) => $ico($d, 17), $icons)]) }};</script>
@verbatim
<script>
(() => {
    const $ = (id) => document.getElementById(id), sheet = $('ws-sheet'), body = $('ws-body'), foot = $('ws-foot');
    const el = (tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text !== undefined && text !== null) n.textContent = text; return n; };
    const icon = (name, cls) => { const s = el('span', cls || ''); s.innerHTML = WS.icons[name]; return s; };   // our own drawings only
    const cash = (n) => WS.symbol + Number(n).toLocaleString('en-US');
    const button = (cls, text, act) => { const b = el('button', cls, text); b.type = 'button'; b.addEventListener('click', act); return b; };
    let balance = WS.balance, orders = WS.orders, busy = false, tap = null, clock = null;

    function toast(text) { const t = $('ws-toast'); if (sheet.open) sheet.append(t); else document.body.append(t); t.textContent = text; t.hidden = false; clearTimeout(clock); clock = setTimeout(() => { t.hidden = true; }, 3500); }
    async function send(url, data) {
        const r = await fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': WS.csrf }, body: JSON.stringify(data || {}) }).catch(() => null);
        const b = r ? await r.json().catch(() => null) : null;
        if (r && (r.status === 401 || r.status === 419)) return { clear: true, message: 'You were signed out. Reload the page and log in.' };
        if (!b || r.status >= 500) return { clear: false, message: 'We did not get an answer. Reload and check My websites before you try again.' };
        return r.ok ? { ok: true, clear: true, ...b.data } : { clear: true, code: b.code, message: b.errors ? Object.values(b.errors)[0][0] : b.message || 'That did not work. Please try again.' };
    }
    function took(r) {
        balance = r.balance.amount; document.querySelectorAll('[data-wallet-balance]').forEach((n) => { n.textContent = r.balance.formatted; });
        const i = orders.findIndex((o) => o.ref === r.order.ref); if (i < 0) orders.unshift(r.order); else orders[i] = r.order; mine();
    }
    /* A website stands on its own main colour, read from its picture */
    function tone(img) {
        const go = () => { try { const c = document.createElement('canvas'), g = c.getContext('2d', { willReadFrequently: true }); c.width = 24; c.height = 16; g.drawImage(img, 0, 0, 24, 16); const d = g.getImageData(0, 0, 24, 16).data, t = [0, 0, 0, 0]; for (let i = 0; i < d.length; i += 4) { const hi = Math.max(d[i], d[i + 1], d[i + 2]), w = ((hi - Math.min(d[i], d[i + 1], d[i + 2])) / 255) ** 2; t[3] += w; for (let k = 0; k < 3; k++) t[k] += d[i + k] * w; } if (t[3] > .6) img.closest('.ws-stage').style.setProperty('--tone', 'rgb(' + t.slice(0, 3).map((x) => Math.round(x / t[3])).join(',') + ')'); } catch (e) {} };
        if (img.complete && img.naturalWidth) go(); else img.addEventListener('load', go, { once: true });
    }
    function open(title, share) { $('ws-title').textContent = title; $('ws-share').hidden = !share; sheet.classList.toggle('is-site', !!share); body.replaceChildren(); foot.replaceChildren(); foot.hidden = false; body.scrollTop = 0; if (!sheet.open) sheet.showModal(); }
    const bad = (text, funds) => { foot.querySelector('.ws-bad')?.remove(); if (!text) return; const p = el('p', 'ws-bad'); p.setAttribute('role', 'alert'); p.append(el('span', null, text)); if (funds && WS.funds) { const a = el('a', null, 'Add funds'); a.href = WS.funds; p.append(a); } foot.prepend(p); };
    const table = (rows) => { const d = el('dl', 'ws-sum'); rows.filter((r) => r[1]).forEach(([a, b]) => { const x = el('div'), dd = el('dd'); dd.append(b); x.append(el('dt', null, a), dd); d.append(x); }); return d; };
    const link = (url, text, cls) => { const a = el('a', cls || '', text); if (/^https?:\/\//i.test(url)) a.href = url; a.target = '_blank'; a.rel = 'noopener noreferrer'; return a; };

    /* ── One website ── */
    const WAYS = { files: ['file', 'Get the files', (s) => 'For your own hosting' + (s.size ? '. ' + s.size + ' MB zip' : '')], setup: ['wand', 'Set it up for me', (s) => 'Your name on it, online in about ' + s.days + (s.days === 1 ? ' day' : ' days')] };
    const owned = (s) => orders.find((o) => o.site === s.id && o.kind === 'files' && o.status === 'done');
    function look(s, kind) {
        open(s.name, true); tap = null;
        const show = el('div', 'ws-show'), stage = el('div', 'ws-stage'), win = el('div', 'ws-win'), dots = el('div', 'ws-dots'), pics = el('div', 'ws-pics'), info = el('div', 'ws-info'); dots.append(el('i'), el('i'), el('i'));
        s.pictures.forEach((u, i) => { const m = el('img'); m.src = u; m.alt = s.name + ', picture ' + (i + 1); m.loading = i ? 'lazy' : 'eager'; pics.append(m); }); win.append(dots, pics); stage.append(win); show.append(stage);
        if (s.demo) { const b = button('ws-try', '', () => demo(s)); b.append(icon('eye'), 'Try the demo'); stage.append(b); }
        if (s.pictures.length > 1) {
            const mini = el('div', 'ws-mini'), at = () => Math.round(pics.scrollLeft / Math.max(1, pics.clientWidth)), mark = () => [...mini.children].forEach((b, i) => b.setAttribute('aria-current', i === at()));
            s.pictures.forEach((u, i) => { const b = button('', '', () => pics.scrollTo({ left: i * pics.clientWidth, behavior: 'smooth' })), m = el('img'); b.setAttribute('aria-label', 'Picture ' + (i + 1)); m.src = u; m.alt = ''; b.append(m); mini.append(b); });
            pics.addEventListener('scroll', mark, { passive: true }); show.append(mini); mark();
        }
        body.append(show, info); if (pics.firstChild) tone(pics.firstChild);
        if (s.short) info.append(el('p', 'ws-lead', s.short));
        if (s.left === 0) { foot.append(button('ws-btn', 'Sold out', () => {})); foot.firstChild.disabled = true; }
        else {
            const kinds = Object.keys(s.prices); let now = kinds.includes(kind) ? kind : kinds[0];
            const pick = el('div', 'ws-pick'), bar = el('div', 'ws-buy'), sum = el('div'), cost = el('strong'), go = button('ws-btn', '', () => { const o = now === 'files' && owned(s); o ? bought(o) : now === 'setup' ? about(s) : confirm(s, 'files', {}); });
            const draw = () => { const o = now === 'files' && owned(s); go.textContent = o ? 'Open my files' : 'Continue'; sum.firstChild.textContent = o ? 'You own this' : 'You pay'; cost.textContent = cash(s.prices[now]); };
            kinds.forEach((k) => { const l = el('label'), i = el('input'), x = el('span'), [ic, name, say] = WAYS[k]; i.type = 'radio'; i.name = 'ws-kind'; i.value = k; i.checked = k === now; i.addEventListener('change', () => { now = k; draw(); }); x.append(icon(ic), el('b', null, name), el('small', null, say(s)), el('em', null, cash(s.prices[k]))); l.append(i, x); pick.append(l); });
            sum.append(el('small'), cost); info.append(pick); draw(); bar.append(sum, go); foot.append(bar);
        }
        if (s.includes.length) { const u = el('ul', 'ws-ticks'); s.includes.forEach((t) => { const l = el('li'); l.append(icon('tick'), el('span', null, t)); u.append(l); }); info.append(el('h3', null, 'What is inside'), u); }
        if (s.about) info.append(el('h3', null, 'About this website'), el('p', 'ws-text', s.about));
        $('ws-share').onclick = async () => { const url = WS.home + '?w=' + encodeURIComponent(s.slug); try { if (navigator.share) return await navigator.share({ title: s.name, url }); await navigator.clipboard.writeText(url); toast('Link copied'); } catch (e) { if (e.name !== 'AbortError') toast(url); } };
    }

    /* ── What we need for a setup ── */
    const ASK = [['business', 'Name on the website', 'Ada Foods', 80, 1], ['contact', 'WhatsApp number or email', '0803 000 0000', 80, 1], ['domain', 'Website address you want', 'adafoods.com', 120, 0], ['notes', 'Anything we should know', 'Your colours, what you sell, your opening hours', 2000, 0]];
    function form(values) {
        const f = el('form'); f.noValidate = true; f.id = 'ws-form';
        ASK.forEach(([k, name, hint, max, must]) => { const l = el('label', 'ws-f'), b = el('b', null, name + ' '), i = el(k === 'notes' ? 'textarea' : 'input'); if (!must) b.append(el('small', null, 'Optional')); i.name = k; i.maxLength = max; i.placeholder = hint; i.value = values[k] || ''; if (k === 'domain') { i.autocapitalize = 'none'; i.spellcheck = false; } l.append(b, i); f.append(l); });
        f.append(el('p', 'ws-note', 'Do not type passwords here. If we need your hosting, we will ask you how to do it safely.'));
        f.addEventListener('input', () => bad(''));
        return f;
    }
    const read = (f) => Object.fromEntries(ASK.map(([k]) => [k, f.elements[k].value.trim()]));
    const missing = (d) => (!d.business ? 'Type the name for the website.' : !d.contact ? 'Type a WhatsApp number or email, so we can reach you.' : '');
    const kept = {};
    function about(s) {
        open('Tell us about your website'); const f = form(kept); body.append(f);
        const next = () => { const d = Object.assign(kept, read(f)), m = missing(d); if (m) return bad(m); confirm(s, 'setup', { ...d }); };
        f.addEventListener('submit', (e) => { e.preventDefault(); next(); });
        const g = el('div', 'ws-gap'); g.append(button('ws-btn', 'Continue', next), button('ws-btn is-soft', 'Go back', () => { Object.assign(kept, read(f)); look(s, 'setup'); })); foot.append(g);
    }

    function confirm(s, kind, details) {
        open('Check before you pay'); const price = s.prices[kind]; tap = (crypto.randomUUID ? crypto.randomUUID() : 'ws-' + Date.now() + '-' + Math.random().toString(36).slice(2, 12));
        body.append(table([['Website', s.name], ['You get', kind === 'files' ? 'The files, to download' : 'Set up and online'], ['Name on it', details.business], ['Address', details.domain], ['We reach you on', details.contact], ['Wallet', cash(Math.floor(balance))], ['Total', cash(price)]]));
        body.append(el('p', 'ws-note', kind === 'files' ? 'Files can be downloaded at once, so they cannot be returned. Try the demo first if you are not sure.' : 'You can cancel and get all your money back until we start working on it.'));
        const pay = button('ws-btn', 'Pay ' + cash(price), async () => {
            if (busy) return; busy = true; pay.disabled = back.disabled = true; pay.textContent = 'Paying…'; bad('');
            const ask = () => send(WS.buy, { site: s.id, kind, expected: price, request_id: tap, ...details }); let r = await ask();
            if (!r.clear) { await new Promise((ok) => setTimeout(ok, 2500)); r = await ask(); }   // the same order number: never a second charge
            busy = false;
            if (r.ok) { took(r); fresh_ = true; return bought(r.order, true); }
            pay.textContent = 'Pay ' + cash(price); back.disabled = false; pay.disabled = !r.clear || ['GONE', 'SOLD_OUT', 'PRICE_CHANGED'].includes(r.code); bad(r.message, r.code === 'INSUFFICIENT_FUNDS');
        }), back = button('ws-btn is-soft', 'Go back', () => (kind === 'setup' ? about(s) : look(s, kind)));
        const g = el('div', 'ws-gap'); g.append(pay, back); foot.append(g);
        if (balance < price) { bad('You need ' + cash(Math.ceil(price - balance)) + ' more in your wallet.', true); pay.disabled = true; }
    }

    /* ── Bought ones ── */
    const SAY = { waiting: 'Waiting', processing: 'Being set up', refunded: 'Refunded' }, word = (o) => SAY[o.status] || (o.kind === 'files' ? 'Yours' : 'Online');
    const face = (o) => { const t = el('span', 'ws-thumb'), s = WS.sites.find((x) => x.id === o.site); if (s && s.pictures[0]) { const m = el('img'); m.src = s.pictures[0]; m.alt = ''; t.append(m); } else t.append(icon(o.kind === 'files' ? 'file' : 'site')); return t; };
    function tab(which) { const m = which === 'mine' && orders.length > 0; $('ws-mine').hidden = !m; $('ws-shop').hidden = m; $('ws-t-mine').setAttribute('aria-selected', m); $('ws-t-shop').setAttribute('aria-selected', !m); }
    function mine() {
        $('ws-tabs').hidden = !orders.length; $('ws-t-mine').textContent = 'My websites, ' + orders.length;
        $('ws-orders').replaceChildren(...orders.map((o) => { const b = button('ws-row', '', () => bought(o)), t = el('span', 'ws-in'); t.append(el('b', null, (o.details && o.details.business) || o.name), el('small', null, (o.kind === 'files' ? 'Files' : o.name) + ', ' + o.at), el('span', 'ws-pill ' + o.status, word(o))); b.append(face(o), t); return b; }));
    }
    function bought(o, fresh) {
        open(fresh ? 'All done' : (o.details && o.details.business) || o.name);
        if (fresh) { const y = el('div', 'ws-ok'), i = el('i'); i.append(icon('tick')); y.append(i, el('b', null, o.kind === 'files' ? 'It is yours' : 'We have your order'), el('span', null, o.kind === 'files' ? 'Download it now, or any time from My websites.' : 'You can follow it here in My websites.')); body.append(y); }
        const open_ = o.status === 'waiting' || o.status === 'processing', g = el('div', 'ws-gap');
        if (o.kind === 'setup' && o.status !== 'refunded') {
            const at = { waiting: 1, processing: 2, done: 3 }[o.status], u = el('ol', 'ws-steps');
            [['Paid', o.at], ['We set it up', at === 1 ? 'About ' + o.days + (o.days === 1 ? ' day' : ' days') : at === 2 ? 'We are on it' : ''], ['Online', at === 3 ? '' : 'We email you']].forEach(([a, b], n) => { const l = el('li', n < at ? 'is-on' + (n === 1 && at === 2 ? ' is-now' : '') : ''); l.append(el('b', null, a)); if (b) l.append(el('small', null, b)); u.append(l); }); body.append(u);
        }
        if (o.reply) body.append(el('h3', null, 'Message from us'), el('p', 'ws-note is-say', o.reply), el('h3', null, 'Your order'));
        const d = o.details || {};
        body.append(table([['Website', o.name], ['Online at', o.live ? link(o.live, o.live.replace(/^https?:\/\//, '')) : null], ['Name on it', d.business], ['Address you want', o.live ? null : d.domain], ['We reach you on', d.contact], ['Your notes', d.notes], [o.status === 'refunded' ? 'Returned to wallet' : 'Paid', o.total], ['Order', o.ref]]));
        if (o.live) g.append(link(o.live, 'Open my website', 'ws-btn'));
        if (o.download) { const a = el('a', 'ws-btn' + (o.live ? ' is-soft' : '')); a.href = o.download; a.append(icon('file'), 'Download the files'); g.append(a); }
        if (open_) g.append(button('ws-btn', 'Change my details', () => change(o)));
        if (o.status === 'waiting') g.append(button('ws-btn is-soft', 'Cancel and refund ' + o.total, function () { if (this.dataset.sure) return cancel(o, this); this.dataset.sure = 1; this.textContent = 'Tap again to cancel it'; }));
        if (o.status === 'done' && !o.download && !o.live) { body.append(el('p', 'ws-note', 'The file is not here right now. Write to support and we will send it to you.')); }
        if (WS.support && !open_ && o.status !== 'refunded') { const a = el('a', 'ws-btn is-soft', 'I need help'); a.href = WS.support; g.append(a); }
        if (g.children.length) foot.append(g); else foot.hidden = true;
    }
    async function cancel(o, b) { if (busy) return; busy = true; b.disabled = true; b.textContent = 'Cancelling…'; const r = await send(WS.order + '/' + o.ref + '/cancel'); busy = false; if (r.ok) { took(r); bought(r.order); return toast('Cancelled. Your money is back in your wallet.'); } b.hidden = true; bad(r.message); }
    function change(o) {
        open('Change my details'); const f = form(o.details); body.append(f);
        const save = button('ws-btn', 'Save', async () => { const d = read(f), m = missing(d); if (m) return bad(m); if (busy) return; busy = true; save.disabled = true; const r = await send(WS.order + '/' + o.ref + '/details', d); busy = false; save.disabled = false; if (!r.ok) return bad(r.message); took(r); bought(r.order); toast('Saved'); });
        f.addEventListener('submit', (e) => { e.preventDefault(); save.click(); });
        const g = el('div', 'ws-gap'); g.append(save, button('ws-btn is-soft', 'Go back', () => bought(o))); foot.append(g);
    }

    /* ── Demo: real width, made small to fit ── */
    let wide = innerWidth > 800;
    function fit() {
        const v = $('ws-view'), f = v.firstChild; if (!f) return; const W = v.clientWidth, H = v.clientHeight, w = wide ? Math.max(1280, W) : Math.min(390, W), z = Math.min(1, W / w);
        Object.assign(f.style, { width: w + 'px', height: H / z + 'px', transform: 'scale(' + z + ') translateX(-50%)' }); $('ws-dp').setAttribute('aria-pressed', !wide); $('ws-dc').setAttribute('aria-pressed', wide);
    }
    function demo(s) {
        const f = el('iframe'), here = new URL(s.demo).origin === location.origin; f.title = s.name;
        f.setAttribute('sandbox', 'allow-scripts allow-forms allow-popups' + (here ? '' : ' allow-same-origin')); f.referrerPolicy = 'no-referrer'; f.src = s.demo;   // a demo can never move or read this page
        $('ws-dname').textContent = s.name; $('ws-do').href = s.demo; $('ws-view').replaceChildren(f); $('ws-demo').showModal(); fit();
    }
    $('ws-dp').addEventListener('click', () => { wide = false; fit(); }); $('ws-dc').addEventListener('click', () => { wide = true; fit(); }); $('ws-dx').addEventListener('click', () => $('ws-demo').close()); addEventListener('resize', fit);
    $('ws-demo').addEventListener('close', () => $('ws-view').replaceChildren());

    $('ws-x').addEventListener('click', () => sheet.close());
    sheet.addEventListener('click', (e) => { if (e.target === sheet && !busy) sheet.close(); });
    sheet.addEventListener('cancel', (e) => { if (busy) e.preventDefault(); });
    let fresh_ = false; sheet.addEventListener('close', () => { if (fresh_) { fresh_ = false; tab('mine'); } });   // after buying, show what was bought
    const items = [...document.querySelectorAll('.ws-item')], chips = [...document.querySelectorAll('[data-cat]')];
    items.forEach((i) => i.addEventListener('click', () => look(WS.sites.find((s) => s.id === Number(i.dataset.id)))));
    chips.forEach((c) => c.addEventListener('click', () => { chips.forEach((x) => x.setAttribute('aria-pressed', x === c)); items.forEach((i) => { i.hidden = !!c.dataset.cat && i.dataset.in !== c.dataset.cat; }); }));
    document.querySelectorAll('[data-tone]').forEach(tone);
    $('ws-t-mine').addEventListener('click', () => { tab('mine'); history.replaceState(null, '', '#mine'); }); $('ws-t-shop').addEventListener('click', () => { tab('shop'); history.replaceState(null, '', location.pathname); });
    mine(); if (location.hash === '#mine') tab('mine');
    const want = new URLSearchParams(location.search).get('w'), s = want && WS.sites.find((x) => x.slug === want); if (s) look(s);
})();
</script>
@endverbatim
@endpush