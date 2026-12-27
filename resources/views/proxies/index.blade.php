@extends('layouts.app')

@section('title', __('Proxies'))

@section('content')
@php
    // Sizes are set inline so site-wide icon rules cannot shrink them.
    $line  = fn (string $d, int $n = 16) => '<svg viewBox="0 0 24 24" width="' . $n . '" height="' . $n . '" style="display:block;flex-shrink:0;width:' . $n . 'px !important;height:' . $n . 'px !important;max-width:none !important" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
    $down  = $line('<path d="m6 9 6 6 6-6"/>', 16);
    $globe = '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.500 2.700 3.800 5.700 3.800 9s-1.300 6.300-3.800 9c-2.500-2.700-3.800-5.700-3.800-9S9.500 5.700 12 3z"/>';
    $icons = [
        'mobile'      => '<rect x="6.500" y="2.500" width="11" height="19" rx="3"/><path d="M10.500 18h3"/>',
        'residential' => '<path d="m3.500 11 8.500-7.500 8.500 7.500"/><path d="M5.500 9.500V18A2.500 2.500 0 0 0 8 20.500h8a2.500 2.500 0 0 0 2.500-2.500V9.500"/>',
        'server'      => '<rect x="3.500" y="4" width="17" height="7" rx="2.500"/><rect x="3.500" y="13" width="17" height="7" rx="2.500"/><path d="M7.500 7.500h.1M7.500 16.500h.1"/>',
        'globe'       => $globe,
        'isp'         => '<path d="M4 20V9.500a2 2 0 0 1 2-2h4V5a1.500 1.500 0 0 1 1.500-1.500h7A1.500 1.500 0 0 1 20 5v15M2.500 20.500h19"/><path d="M13.500 8h3M13.500 12h3M13.500 16h3M7 12h.1M7 16h.1"/>',
        'tick'        => '<path d="m5 12.500 4.500 4.500L19 7.500"/>',
        'down'        => '<path d="m6 9 6 6 6-6"/>',
        'copy'        => '<rect x="9" y="9" width="11" height="11" rx="2.500"/><path d="M5 15h-.500A1.500 1.500 0 0 1 3 13.500v-9A1.500 1.500 0 0 1 4.500 3h9A1.500 1.500 0 0 1 15 4.500V5"/>',
    ];
    $steps = ['product' => __('Proxy type'), 'plan' => __('Plan'), 'country' => __('Country'), 'type' => __('Connection'), 'item' => __('Address')];
@endphp

<style>
    /* ── Proxies: phone first, colours come from the layout ── */
    .px { display:grid; grid-template-columns:minmax(0,1fr); gap:16px; color:var(--ink); }
    .px, .px *, .pxs, .pxs * { box-sizing:border-box; }
    .px [hidden], .pxs [hidden], .px-toast[hidden] { display:none !important; }
    .px p, .px h2, .pxs p, .pxs h2 { margin:0; }
    .px button, .pxs button { font-family:inherit; cursor:pointer; -webkit-tap-highlight-color:transparent; touch-action:manipulation; }
    .px-num { font-variant-numeric:tabular-nums; letter-spacing:-.02em; }
    @media (min-width:640px) { .px { max-width:560px; margin:0 auto; } }
    @media (min-width:1024px) { .px { grid-template-columns:minmax(0,1fr) 380px; gap:26px; align-items:start; max-width:990px; margin:0; } }

    /* Top card */
    .px-top { position:relative; isolation:isolate; overflow:hidden; display:flex; align-items:center; min-height:126px; padding:18px 142px 18px 18px; border-radius:24px; background:var(--night); color:#fff; animation:px-rise .5s var(--ease) backwards; }
    .px-top::before { content:""; position:absolute; z-index:-2; width:186px; height:186px; right:-54px; top:-30px; border-radius:50%; background:var(--blue); opacity:.92; }
    .px-top::after { content:""; position:absolute; z-index:-2; width:70px; height:70px; right:104px; bottom:-44px; border-radius:50%; background:var(--blue); opacity:.3; }
    .px-top b { display:block; font-size:17.5px; font-weight:800; letter-spacing:-.025em; line-height:1.3; }
    .px .px-top p { margin-top:5px; font-size:12.5px; line-height:1.5; color:rgba(255,255,255,.76); }
    .px-world { position:absolute; z-index:-1; right:7px; top:50%; width:112px !important; height:112px !important; max-width:none !important; margin-top:-56px; color:#fff; }
    .px-world .is-orbit { transform-origin:60px 60px; animation:px-spin 16s linear infinite; }
    .px-world .is-orbit.is-back { animation-duration:23s; animation-direction:reverse; }
    .px-world .is-ping { transform-origin:center; transform-box:fill-box; animation:px-ping 2.6s ease-out infinite; }

    .px-main { display:grid; grid-template-columns:minmax(0,1fr); gap:12px; min-width:0; }
    .px-card { display:grid; grid-template-columns:minmax(0,1fr); gap:18px; min-width:0; padding:16px 14px; border:1px solid var(--line); border-radius:24px; background:var(--surface); animation:px-rise .5s .06s var(--ease) backwards; }
    .px-step { min-width:0; animation:px-in .35s var(--ease); }

    /* A number that turns into a tick when the step is done */
    .px .px-label { display:flex; align-items:center; gap:8px; margin:0 0 9px; font-size:13px; font-weight:700; letter-spacing:-.01em; line-height:1.4; }
    .px-label > small { margin-left:auto; font-size:11.5px; font-weight:500; letter-spacing:0; color:var(--muted); }
    .px-label > button { min-height:36px; margin:-7px 0 -7px auto; padding:0 0 0 14px; border:0; background:none; color:var(--accent); font-size:12px; font-weight:700; }
    .px-no { display:grid; place-items:center; width:22px; height:22px; flex-shrink:0; border-radius:50%; background:var(--bg); color:var(--muted); font-size:11px; font-weight:800; transition:background .3s, color .3s; }
    .px-step.is-now .px-no { background:var(--blue); color:#fff; }
    .px-step.is-done .px-no { background:var(--mint-t); color:var(--mint); }
    .px-no svg { display:none !important; }
    .px-step.is-done .px-no svg { display:block !important; animation:px-pop .35s var(--ease); }
    .px-step.is-done .px-no span { display:none; }

    /* Proxy types: cards you swipe */
    .px-cats { display:flex; gap:9px; margin:0 -14px; padding:2px 14px 4px; overflow-x:auto; scroll-padding:0 14px; scroll-snap-type:x proximity; scrollbar-width:none; }
    .px-cats::-webkit-scrollbar { display:none; }
    .px-cat { position:relative; display:flex; flex-direction:column; align-items:flex-start; gap:10px; flex:0 0 136px; min-height:126px; padding:12px; border:1.5px solid var(--line); border-radius:19px; background:var(--surface); color:var(--ink); text-align:left; scroll-snap-align:start; transition:border-color .2s, background .25s, transform .2s var(--ease); animation:px-in .4s var(--ease) backwards; animation-delay:calc(var(--i, 0) * 45ms); }
    .px-cat:active { transform:scale(.97); }
    .px-cat .px-face { width:40px; height:40px; border-radius:14px; transition:background .25s, color .25s; }
    .px-cat b { display:-webkit-box; overflow:hidden; font-size:12.5px; font-weight:700; line-height:1.35; -webkit-line-clamp:2; -webkit-box-orient:vertical; }
    .px-cat small { display:block; margin-top:auto; font-size:11px; line-height:1.35; color:var(--muted); }
    .px-cat[aria-pressed="true"] { border-color:var(--blue); background:var(--blue-t); }
    .px-cat[aria-pressed="true"] .px-face { background:var(--blue); color:#fff; }
    .px-dot { position:absolute; top:11px; right:11px; display:grid; place-items:center; width:20px; height:20px; border-radius:50%; background:var(--blue); color:#fff; transform:scale(0); transition:transform .3s var(--ease); }
    [aria-pressed="true"] > .px-dot { transform:none; }

    /* Plans: price cards */
    .px-plans { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:9px; }
    @media (min-width:520px) { .px-plans { grid-template-columns:repeat(3, minmax(0,1fr)); } }
    .px-plan { position:relative; display:block; min-width:0; padding:11px 13px; border:1.5px solid var(--line); border-radius:17px; background:var(--surface); color:var(--ink); text-align:left; transition:border-color .2s, background .25s, transform .15s; animation:px-in .35s var(--ease) backwards; animation-delay:calc(var(--i, 0) * 35ms); }
    .px-plan:active:not(:disabled) { transform:scale(.97); }
    .px-plan span { display:block; font-size:12.5px; font-weight:600; line-height:1.4; color:var(--muted); }
    .px-plan .px-dot { display:grid; color:#fff; }
    .px-plan b { display:block; overflow:hidden; font-size:16px; font-weight:800; letter-spacing:-.02em; line-height:1.4; text-overflow:ellipsis; white-space:nowrap; }
    .px-plan small { display:block; font-size:11px; line-height:1.4; color:var(--muted); }
    .px-plan[aria-pressed="true"] { border-color:var(--blue); background:var(--blue-t); }
    .px-plan[aria-pressed="true"] span:first-child { color:var(--accent); }
    .px-plan:disabled { background:var(--bg); cursor:not-allowed; }
    .px-plan:disabled b { color:var(--muted); font-weight:600; }

    /* Country: box and quick flags */
    .px-box { display:flex; align-items:center; gap:10px; width:100%; min-width:0; min-height:52px; padding:7px 13px 7px 11px; border:1.5px solid var(--line); border-radius:17px; background:var(--surface); color:var(--ink); text-align:left; transition:border-color .2s, transform .15s; }
    .px-box:hover:not(:disabled) { border-color:var(--blue); }
    .px-box:active:not(:disabled) { transform:scale(.99); }
    .px-box:disabled { background:var(--bg); cursor:not-allowed; }
    .px-box.is-set { border-color:var(--blue); background:var(--blue-t); }
    .px-box > svg { color:var(--muted); }
    .px-in { flex:1; min-width:0; }
    .px-in b { display:block; overflow:hidden; font-size:13px; font-weight:600; line-height:1.4; text-overflow:ellipsis; white-space:nowrap; }
    .px-in small { display:block; overflow:hidden; font-size:11.5px; line-height:1.4; color:var(--muted); text-overflow:ellipsis; white-space:nowrap; }
    .px-in.is-empty b { font-weight:500; color:var(--muted); }
    .px-face { display:grid; place-items:center; width:34px; height:34px; flex-shrink:0; border-radius:50%; background:var(--peach); color:var(--accent); font-size:11.5px; font-weight:800; overflow:hidden; }
    .px-face img { display:block; width:100%; height:100%; object-fit:cover; background:none !important; }
    .px-flags { display:flex; gap:4px; margin:10px -14px 0; padding:3px 12px; overflow-x:auto; scrollbar-width:none; }
    .px-flags::-webkit-scrollbar { display:none; }
    .px-flag { flex:0 0 62px; min-width:0; padding:2px 0; border:0; background:none; color:var(--muted); font-size:10.5px; font-weight:600; line-height:1.4; text-align:center; }
    .px-flag > span:last-child { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .px-flag .px-face { width:40px; height:40px; margin:0 auto 5px; box-shadow:0 0 0 2px var(--surface), 0 0 0 3.5px transparent; transition:box-shadow .25s, transform .2s var(--ease); }
    .px-flag:active .px-face { transform:scale(.9); }
    .px-flag[aria-pressed="true"] { color:var(--ink); font-weight:700; }
    .px-flag[aria-pressed="true"] .px-face { box-shadow:0 0 0 2px var(--surface), 0 0 0 4px var(--blue); }

    /* Connection: pills */
    .px-types { display:flex; flex-wrap:wrap; gap:8px; }
    .px-type { display:inline-flex; align-items:center; gap:7px; min-height:42px; padding:0 15px; border:1.5px solid var(--line); border-radius:21px; background:var(--surface); color:var(--ink); font-size:12.5px; font-weight:600; transition:border-color .2s, background .25s, color .2s, transform .15s; }
    .px-type:active:not(:disabled) { transform:scale(.96); }
    .px-type small { font-size:11.5px; font-weight:600; color:var(--muted); }
    .px-type[aria-pressed="true"] { border-color:var(--blue); background:var(--blue-t); color:var(--accent); font-weight:700; }
    .px-type[aria-pressed="true"] small { color:inherit; }
    .px-type:disabled { background:var(--bg); color:var(--muted); cursor:not-allowed; }

    .px-ghost { display:block; width:58%; height:13px; border-radius:7px; background:linear-gradient(100deg, var(--line) 35%, var(--surface) 50%, var(--line) 65%) 0 0 / 260% 100%; animation:px-load 1.2s linear infinite; }
    .px-cat.is-ghost, .px-plan.is-ghost { justify-content:flex-end; border-color:var(--line); pointer-events:none; }
    .px-plan.is-ghost { display:grid; gap:9px; padding:15px 13px; }
    .px-tip { padding:13px 14px; border-radius:16px; background:var(--bg); font-size:12.5px; line-height:1.5; color:var(--muted); }

    /* Summary */
    .px-pay { padding:14px; border-radius:20px; background:var(--peach); color:var(--brown); }
    .px-sum { display:flex; align-items:center; justify-content:space-between; gap:12px; }
    .px-sum > div:first-child { min-width:0; }
    .px-sum small { display:block; font-size:12px; font-weight:500; line-height:1.4; }
    .px-sum b { display:block; font-size:25px; font-weight:800; line-height:1.25; }
    .px-sum b.is-new { animation:px-pop .3s var(--ease); }
    .px-qty { display:flex; align-items:center; gap:4px; flex-shrink:0; padding:4px; border-radius:23px; background:var(--surface); color:var(--ink); }
    .px-qty button { display:grid; place-items:center; width:36px; height:36px; border:0; border-radius:50%; background:var(--peach); color:var(--accent); transition:transform .15s; }
    .px-qty button:active { transform:scale(.88); }
    .px-qty button:disabled { background:transparent; color:var(--muted); opacity:.6; cursor:default; }
    .px-qty b { min-width:30px; font-size:15px; font-weight:800; text-align:center; }
    .px-pay .px-go { margin-top:12px; }
    .px-pay .px-go:disabled { background:var(--surface); box-shadow:none; }
    .px .px-line { display:flex; justify-content:space-between; gap:10px; margin-top:11px; font-size:11.5px; font-weight:500; line-height:1.45; }
    .px-go { display:flex; align-items:center; justify-content:center; gap:8px; width:100%; height:50px; padding:0 20px; border:0; border-radius:25px; background:var(--blue); color:#fff !important; font-size:14px; font-weight:700; text-decoration:none; transition:background .25s, transform .15s; }
    .px-go:hover { background:var(--blue-2); }
    .px-go:active { transform:scale(.98); }
    .px-go:disabled { background:var(--bg); color:var(--muted) !important; box-shadow:inset 0 0 0 1px var(--line); cursor:not-allowed; transform:none; }
    .px-go.is-soft { background:var(--bg); color:var(--ink) !important; }
    .px-bad { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:9px 10px 9px 14px; border-radius:15px; background:var(--blue-t); font-size:12.5px; font-weight:600; line-height:1.45; color:var(--accent); animation:px-in .3s var(--ease); }
    .px-bad a, .px-bad button { flex-shrink:0; display:inline-flex; align-items:center; height:36px; padding:0 14px; border:0; border-radius:18px; background:var(--blue); color:#fff; font-size:12px; font-weight:700; text-decoration:none; }
    .px-rule { font-size:11.5px; line-height:1.5; color:var(--muted); text-align:center; }

    .px-bar { display:flex; align-items:baseline; justify-content:space-between; gap:8px; }
    .px-bar span { padding-right:2px; font-size:11.5px; font-weight:600; color:var(--muted); }
    .px-h { margin:0 0 8px 2px !important; font-size:13.5px; font-weight:700; letter-spacing:-.01em; }
    .px-list { border:1px solid var(--line); border-radius:22px; background:var(--surface); overflow:hidden; }
    .px-row { display:flex; align-items:center; gap:11px; width:100%; min-width:0; min-height:62px; padding:10px 13px 10px 12px; border:0; background:transparent; color:var(--ink); text-align:left; animation:px-in .32s var(--ease) backwards; transition:background .2s; }
    .px-row + .px-row { border-top:1px solid var(--line); }
    .px-row:active { background:var(--bg); }
    .px-end { display:grid; justify-items:end; gap:3px; flex-shrink:0; }
    .px-end b { font-size:13px; font-weight:700; }
    .px-pill { padding:1px 8px; border-radius:10px; background:var(--bg); color:var(--muted); font-size:10.5px; font-weight:700; line-height:1.65; white-space:nowrap; }
    .px-pill.active { background:var(--mint-t); color:var(--mint); }
    .px-pill.open { background:rgba(245,165,36,.16); color:#92560a; }
    .dark .px-pill.open { color:#fbbf24; }
    .px-none { display:grid; justify-items:center; gap:4px; padding:30px 18px; text-align:center; font-size:12.5px; line-height:1.5; color:var(--muted); }
    .px-none .px-face { width:52px; height:52px; margin-bottom:6px; }
    .px-none b { font-size:13.5px; font-weight:700; color:var(--ink); }

    /* Slide-up card */
    .pxs { position:fixed; inset:auto 0 0; width:100%; max-width:none; max-height:90vh; max-height:90dvh; margin:0; padding:0; border:0; border-radius:26px 26px 0 0; overflow:hidden; background:var(--surface); color:var(--ink); }
    .pxs[open] { display:flex; flex-direction:column; animation:px-up .36s var(--ease); }
    .pxs.is-tall { height:90vh; height:90dvh; }
    .pxs::backdrop { background:rgba(8,8,12,.55); animation:px-fade .25s ease; }
    @media (min-width:640px) { .pxs { inset:0; width:430px; height:max-content; max-height:86vh; margin:auto; border-radius:26px; } .pxs.is-tall { height:min(620px, 86vh); } .pxs[open] { animation-name:px-rise; } }
    .pxs-head { flex-shrink:0; padding:14px 14px 10px 18px; }
    .pxs-top { display:flex; align-items:center; justify-content:space-between; gap:10px; }
    .pxs h2 { min-width:0; outline:0; font-size:15px; font-weight:800; letter-spacing:-.02em; line-height:1.35; overflow-wrap:anywhere; }
    .pxs-x { display:grid; place-items:center; width:36px; height:36px; flex-shrink:0; border:0; border-radius:50%; background:var(--bg); color:var(--ink); }
    .pxs .pxs-q { display:block; width:calc(100% + 4px); height:46px; margin:9px 0 0 -4px; padding:0 16px; border:1.5px solid transparent; border-radius:23px; outline:0; background:var(--bg); box-shadow:none; color:var(--ink); font-family:inherit; font-size:16px; -webkit-appearance:none; appearance:none; }
    .pxs .pxs-q:focus { border-color:var(--blue); }
    .pxs-q::placeholder { font-size:13.5px; color:var(--muted); }
    .pxs-body { flex:1; min-height:0; padding:2px 14px calc(16px + env(safe-area-inset-bottom, 0px)); overflow-y:auto; overscroll-behavior:contain; }
    .pxs-pick { display:flex; align-items:center; gap:11px; width:100%; min-width:0; min-height:54px; margin-bottom:7px; padding:8px 14px 8px 10px; border:1.5px solid var(--line); border-radius:17px; background:transparent; color:var(--ink); text-align:left; }
    .pxs-pick[aria-pressed="true"] { border-color:var(--blue); background:var(--blue-t); }
    .pxs-pick:disabled { opacity:.5; cursor:not-allowed; }
    .pxs-pick em { flex-shrink:0; font-size:13px; font-style:normal; font-weight:800; }
    .pxs-more { width:100%; height:42px; border:0; background:transparent; color:var(--accent); font-size:12.5px; font-weight:700; }

    .pxs dl { margin:0 0 12px; padding:2px 14px; border-radius:16px; background:var(--bg); font-size:12.5px; }
    .pxs dl div { display:flex; align-items:center; justify-content:space-between; gap:16px; min-height:40px; padding:5px 0; }
    .pxs dl div + div { border-top:1px solid var(--line); }
    .pxs dt { flex-shrink:0; color:var(--muted); }
    .pxs dd { min-width:0; margin:0; font-weight:700; text-align:right; overflow-wrap:anywhere; }
    .px-secret { display:flex; align-items:center; gap:8px; margin-bottom:7px; padding:7px 7px 7px 14px; border-radius:15px; background:var(--mint-t); }
    .px-secret code { flex:1; min-width:0; font-family:ui-monospace, SFMono-Regular, Menlo, monospace; font-size:12px; font-weight:600; line-height:1.5; color:var(--ink); overflow-wrap:anywhere; background:none; }
    .px-secret button { display:grid; place-items:center; width:36px; height:36px; flex-shrink:0; border:0; border-radius:50%; background:var(--surface); color:var(--accent); }
    .px-many { max-height:236px; margin-bottom:8px; overflow-y:auto; overscroll-behavior:contain; border-radius:15px; }
    .px-copy { display:inline-flex; align-items:center; justify-content:flex-end; gap:8px; max-width:100%; min-height:40px; margin:-5px 0; padding:0; border:0; background:none; color:inherit; font:inherit; text-align:right; overflow-wrap:anywhere; }
    .px-copy svg { color:var(--accent); }
    .px-turn { display:flex; align-items:center; justify-content:space-between; margin:14px 0 7px 2px; font-size:12.5px; font-weight:700; }
    .px-turn span { display:flex; gap:6px; }
    .px-turn button { display:grid; place-items:center; width:38px; height:38px; border:0; border-radius:50%; background:var(--bg); color:var(--ink); }
    .px-turn button:first-child svg { transform:rotate(90deg); } .px-turn button:last-child svg { transform:rotate(-90deg); }
    .px-turn button:disabled { opacity:.35; }
    .px-how { margin:4px 0 14px; padding:15px 14px 14px; border:1px solid var(--line); border-radius:20px; }
    .px-how h3 { margin:0 0 10px; font-size:14px; font-weight:800; letter-spacing:-.02em; }
    .px-tabs { display:flex; gap:6px; margin:0 -14px 14px; padding:2px 14px; overflow-x:auto; scrollbar-width:none; }
    .px-tabs::-webkit-scrollbar { display:none; }
    .px-tabs button { flex:1 0 auto; min-height:38px; padding:0 13px; border:0; border-radius:19px; background:var(--bg); color:var(--muted); font-size:12px; font-weight:700; }
    .px-tabs button[aria-selected="true"] { background:var(--blue-t); color:var(--accent); }
    .px-how ol { display:grid; gap:11px; margin:0; padding:0; list-style:none; counter-reset:n; animation:px-in .25s ease; }
    .px-how li { display:flex; gap:10px; font-size:12.5px; line-height:1.55; overflow-wrap:anywhere; }
    .px-how li::before { counter-increment:n; content:counter(n); display:grid; place-items:center; flex:0 0 22px; height:22px; border-radius:50%; background:var(--peach); color:var(--accent); font-size:11px; font-weight:800; }
    .px-how li span { min-width:0; }
    .px-how li b { font-weight:700; }
    .px-how p { margin:13px 0 0 !important; padding:10px 13px; border-radius:14px; background:var(--bg); color:var(--muted); font-size:12px; line-height:1.5; }
    .px-how p a { color:var(--accent); font-weight:700; }
    .px-sub { margin:2px 0 7px 2px !important; font-size:12.5px; font-weight:700; }
    .px-rules { display:grid; gap:9px; margin:0 0 14px; padding:0; list-style:none; counter-reset:n; text-align:left; }
    .px-rules li { display:flex; gap:10px; font-size:12.5px; line-height:1.5; color:var(--muted); counter-increment:n; }
    .px-rules li::before { content:counter(n); display:grid; place-items:center; width:21px; height:21px; flex-shrink:0; border-radius:50%; background:var(--peach); color:var(--accent); font-size:11px; font-weight:800; }
    .px-rules b { color:var(--ink); font-weight:700; }
    .px-note { margin-bottom:10px !important; padding:11px 14px; border-radius:15px; background:rgba(245,165,36,.14); color:#92560a; font-size:12.5px; font-weight:600; line-height:1.45; }
    .dark .px-note { color:#fbbf24; }
    .px-acts { display:grid; gap:8px; margin-top:10px; }
    .px-yes { display:grid; justify-items:center; gap:2px; padding:4px 0 16px; text-align:center; }
    .px-yes i { display:grid; place-items:center; width:58px; height:58px; margin-bottom:9px; border-radius:50%; background:var(--mint-t); color:var(--mint); animation:px-pop .5s var(--ease); }
    .px-yes i svg path { stroke-dasharray:24; animation:px-draw .5s .2s ease-out backwards; }
    .px-yes b { font-size:17px; font-weight:800; letter-spacing:-.02em; }
    .px-yes span { font-size:12.5px; line-height:1.5; color:var(--muted); }

    .px-toast { position:fixed; left:50%; bottom:calc(var(--tabbar) + env(safe-area-inset-bottom, 0px) + 14px); z-index:210; width:max-content; max-width:calc(100% - 32px); padding:12px 18px; border-radius:22px; background:#18181b; color:#fff; font-size:12.5px; font-weight:600; text-align:center; transform:translateX(-50%); box-shadow:0 0 0 1px rgba(255,255,255,.1), 0 18px 40px -12px rgba(0,0,0,.5); animation:px-toast .3s var(--ease); }
    .px button:focus-visible, .px a:focus-visible, .pxs button:focus-visible { outline:3px solid var(--accent); outline-offset:-2px; }

    @keyframes px-rise  { from { opacity:0; transform:translateY(12px); } }
    @keyframes px-in    { from { opacity:0; transform:translateY(-4px); } }
    @keyframes px-pop   { from { opacity:0; transform:scale(.7); } 60% { transform:scale(1.06); } }
    @keyframes px-draw  { from { stroke-dashoffset:24; } }
    @keyframes px-spin  { to { transform:rotate(360deg); } }
    @keyframes px-ping  { from { opacity:.8; transform:scale(1); } 80%, to { opacity:0; transform:scale(3.4); } }
    @keyframes px-up    { from { transform:translateY(100%); } }
    @keyframes px-fade  { from { opacity:0; } }
    @keyframes px-toast { from { opacity:0; transform:translate(-50%, 12px); } }
    @keyframes px-load  { from { background-position:100% 0; } to { background-position:-60% 0; } }
    @media (prefers-reduced-motion: reduce) { .px *, .px *::before, .pxs, .pxs *, .px-toast { animation:none !important; transition:none !important; } }
</style>

<div class="px">
    <div class="px-main">
        <section class="px-top">
            <div>
                <b>{{ __('Go online from another place') }}</b>
                <p>{{ __('Pick a proxy, pay, and copy it. It works at once.') }}</p>
            </div>
            <svg class="px-world" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <circle cx="60" cy="60" r="31" fill="rgba(255,255,255,.13)"/>
                <path d="M29 60h62M33.500 44.500h53M33.500 75.500h53M60 29c9 9 13 19 13 31s-4 22-13 31c-9-9-13-19-13-31s4-22 13-31z" opacity=".75" stroke-width="1.700"/>
                <g class="is-orbit"><circle cx="60" cy="60" r="46" stroke-dasharray="2 8" opacity=".6"/><circle cx="60" cy="14" r="5.500" fill="currentColor" stroke="none"/></g>
                <g class="is-orbit is-back"><circle cx="106" cy="60" r="3.500" fill="currentColor" stroke="none" opacity=".85"/></g>
                <circle class="is-ping" cx="72" cy="46" r="3.500" fill="currentColor" stroke="none"/><circle cx="72" cy="46" r="3.500" fill="currentColor" stroke="none"/>
                <circle class="is-ping" cx="47" cy="70" r="3" fill="currentColor" stroke="none" style="animation-delay:1.2s"/><circle cx="47" cy="70" r="3" fill="currentColor" stroke="none"/>
            </svg>
        </section>

        @if ($open)
            <section class="px-card" id="px-form">
                @foreach ($steps as $key => $label)
                    <div class="px-step" id="px-step-{{ $key }}" @if ($key !== 'product') hidden @endif>
                        <div class="px-label" id="px-l-{{ $key }}"><i class="px-no" style="font-style:normal">{!! $line($icons['tick'], 13) !!}<span></span></i>{{ $label }}@if ($key === 'product')<button type="button" id="px-all" hidden>{{ __('See all') }}</button>@else<small id="px-tip-{{ $key }}"></small>@endif</div>
                        @if ($key === 'product')
                            <div class="px-cats" id="px-cats" role="group" aria-labelledby="px-l-product"></div>
                        @elseif ($key === 'plan')
                            <div class="px-plans" id="px-plans" role="group" aria-labelledby="px-l-plan"></div>
                        @elseif ($key === 'type')
                            <div class="px-types" id="px-types" role="group" aria-labelledby="px-l-type"></div>
                        @else
                            <button type="button" class="px-box" id="px-{{ $key }}" aria-labelledby="px-l-{{ $key }} px-in-{{ $key }}" aria-haspopup="dialog" disabled><span class="px-in" id="px-in-{{ $key }}"></span>{!! $down !!}</button>
                            @if ($key === 'country')<div class="px-flags" id="px-flags" hidden></div>@endif
                        @endif
                    </div>
                @endforeach

                <div class="px-bad" id="px-bad" role="alert" hidden><span></span><a href="{{ Route::has('wallet.index') ? route('wallet.index') : '#' }}" hidden>{{ __('Add funds') }}</a><button type="button" hidden>{{ __('Try again') }}</button></div>

                <div class="px-pay">
                    <div class="px-sum">
                        <div><small>{{ __('Charge') }}</small><b class="px-num" id="px-total"></b></div>
                        <div class="px-qty" id="px-qty" hidden>
                            <button type="button" id="px-less" aria-label="{{ __('One less') }}">{!! $line('<path d="M6 12h12"/>', 17) !!}</button>
                            <b class="px-num" id="px-n" aria-live="polite">1</b>
                            <button type="button" id="px-plus" aria-label="{{ __('One more') }}">{!! $line('<path d="M12 6v12M6 12h12"/>', 17) !!}</button>
                        </div>
                    </div>
                    <button type="button" class="px-go" id="px-buy" disabled></button>
                    <p class="px-line"><span>{{ __('Wallet:') }} <span class="px-num" data-wallet-balance>{{ $symbol . number_format($balance, 2) }}</span></span><span>{{ __('For lawful use only') }}</span></p>
                </div>
            </section>
        @else
            <section class="px-card"><div class="px-none"><span class="px-face">{!! $line($globe, 24) !!}</span><b>{{ __('Proxies are closed right now') }}</b>{{ __('Please check again later. The ones you bought are still here.') }}</div></section>
        @endif
    </div>

    <section>
        <div class="px-bar"><h2 class="px-h">{{ __('My proxies') }}</h2><span id="px-count"></span></div>
        <div class="px-list" id="px-list"></div>
    </section>
</div>

<dialog class="pxs" id="px-sheet" aria-labelledby="px-title">
    <div class="pxs-head">
        <div class="pxs-top"><h2 id="px-title" tabindex="-1" autofocus></h2><button type="button" class="pxs-x" id="px-x" aria-label="{{ __('Close') }}">{!! $line('<path d="M6 6l12 12M18 6 6 18"/>', 16) !!}</button></div>
        <input type="search" class="pxs-q" id="px-q" placeholder="{{ __('Search') }}" aria-label="{{ __('Search') }}" autocomplete="off" autocorrect="off" spellcheck="false" hidden>
    </div>
    <div class="pxs-body" id="px-body"></div>
</dialog>
<div id="px-toast" class="px-toast" role="status" aria-live="polite" hidden></div>
@foreach ($icons as $key => $path)<template data-px="{{ $key }}">{!! $line($path, ['copy' => 15, 'tick' => 28][$key] ?? 19) !!}</template>@endforeach
@endsection

@push('scripts')
<script>window.PROXIES = {{ \Illuminate\Support\Js::from(['open' => $open, 'balance' => $balance, 'symbol' => $symbol, 'orders' => $orders, 'base' => url('/proxies')]) }};</script>
@verbatim
<script>
(function () {
    const cfg = window.PROXIES, $ = (id) => document.getElementById(id), csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const sheet = $('px-sheet'), body = $('px-body'), q = $('px-q');
    let orders = cfg.orders || [], balance = cfg.balance;
    document.body.append(sheet, $('px-toast'));   // above the bottom nav on iPhones

    function el(tag, cls, text) { const n = document.createElement(tag); if (cls) n.className = cls; if (text != null) n.textContent = text; return n; }
    function button(cls, text, act) { const b = el('button', cls, text); b.type = 'button'; b.addEventListener('click', act); return b; }
    const num = (v) => Number(v).toLocaleString('en-US'), cash = (v) => cfg.symbol + num(v);
    const icon = (name) => document.importNode((document.querySelector('template[data-px="' + name + '"]') || document.querySelector('template[data-px="globe"]')).content, true);

    let toastTimer;
    function toast(text) {
        const t = $('px-toast'); t.textContent = text; t.hidden = false; (sheet.open ? sheet : document.body).append(t);
        clearTimeout(toastTimer); toastTimer = setTimeout(() => { t.hidden = true; }, 2400);
    }
    async function copy(text) { try { await navigator.clipboard.writeText(text); toast('Copied'); } catch (e) { toast('Could not copy. Press and hold the text.'); } }

    async function call(path, data) {
        const opt = { headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' } };
        if (data) { opt.method = 'POST'; opt.body = JSON.stringify(data); }
        try {
            const res = await fetch(cfg.base + path, opt), json = await res.json().catch(() => null);
            const said = json && (json.code || json.success);
            return { ok: res.ok && !!said, http: res.status, code: json && json.code, clear: !!said || [419, 422, 429].includes(res.status), data: json && json.data,
                message: res.status === 419 ? 'Your session expired. Reload the page.' : res.status === 429 && !(json && json.code) ? 'Too many tries. Please wait a minute.' : (json && json.message) || 'Something went wrong. Please try again.' };
        } catch (e) { return { ok: false, clear: false, message: 'No connection. Please try again.' }; }
    }

    /* ── Pictures ── */

    function face(name, code) {
        const f = el('span', 'px-face');
        if (code) { const i = el('img'); i.alt = ''; i.loading = 'lazy'; i.src = 'https://flagcdn.com/w80/' + code.toLowerCase() + '.png'; i.onerror = () => f.replaceChildren(code.toUpperCase()); f.append(i); }
        else f.append(icon(name));
        return f;
    }
    const picOf = (s) => /mobile|cell/.test(s) ? 'mobile' : /resid/.test(s) ? 'residential' : /isp|static/.test(s) ? 'isp' : /ipv|data|server/.test(s) ? 'server' : 'globe';
    let places = null; try { places = new Intl.DisplayNames(['en'], { type: 'region' }); } catch (e) { /* old browser: show the code */ }
    const placeName = (c) => { try { return (places && places.of(c)) || c; } catch (e) { return c; } };

    /* ── Slide-up card ── */

    function openSheet(title, search) {
        $('px-title').textContent = title; q.hidden = !search; q.value = ''; q.placeholder = search || '';
        sheet.classList.toggle('is-tall', !!search); body.replaceChildren();
        if (!sheet.open) sheet.showModal(); body.scrollTop = 0;
    }
    $('px-x').addEventListener('click', () => sheet.close());
    sheet.addEventListener('click', (e) => { if (e.target === sheet) sheet.close(); });
    let onSearch = null;
    q.addEventListener('input', () => { if (onSearch) onSearch(q.value.trim().toLowerCase()); });
    sheet.addEventListener('close', () => { onSearch = null; clearInterval(poll); poll = null; shown = null; });

    function choice(pic, title, sub, end, on, off, act) {
        const b = button('pxs-pick', null, () => { sheet.close(); act(); }), t = el('span', 'px-in'); b.setAttribute('aria-pressed', on ? 'true' : 'false'); b.disabled = off;
        t.append(el('b', null, title)); if (sub) t.append(el('small', null, sub)); if (pic) b.append(pic); b.append(t); if (end) b.append(el('em', 'px-num', end));
        return b;
    }

    /* ── My proxies ── */

    const WORDS = { active: 'Active', ended: 'Ended', open: 'Checking', refunded: 'Refunded' };
    function left(o) {
        if (!o.ends || o.status !== 'active') return '';
        const h = (o.ends - Date.now() / 1000) / 3600;
        return h <= 0 ? 'Ended' : h < 1 ? 'Ends within the hour' : h < 48 ? 'Ends in ' + Math.floor(h) + (Math.floor(h) === 1 ? ' hour' : ' hours') : 'Ends in ' + Math.floor(h / 24) + ' days';
    }
    function drawOrders() {
        const list = $('px-list'), on = orders.filter((o) => o.status === 'active').length; $('px-count').textContent = on ? num(on) + ' active' : '';
        if (!orders.length) { const n = el('div', 'px-none'), f = face('globe'); n.append(f, el('b', null, 'No proxies yet'), 'What you buy will show up here.'); return list.replaceChildren(n); }
        list.replaceChildren(...orders.map((o) => {
            const b = button('px-row', null, () => openOrder(o.ref)), t = el('span', 'px-in'), e = el('span', 'px-end');
            t.append(el('b', null, (o.quantity > 1 ? o.quantity + ' × ' : '') + o.label), el('small', null, [o.plan, left(o) || o.at].join(' · ')));
            e.append(el('b', 'px-num', o.total), el('span', 'px-pill ' + o.status, WORDS[o.status])); b.append(face('server', o.country), t, e); return b;
        }));
    }
    function keep(o) { const i = orders.findIndex((x) => x.ref === o.ref); if (i < 0) orders.unshift(o); else orders[i] = o; drawOrders(); }
    function setBalance(b) { if (!b) return; balance = b.amount; document.querySelectorAll('#wallet-balance, [data-wallet-balance]').forEach((n) => { n.textContent = b.formatted; }); }

    let shown = null, poll = null, fresh = false;
    async function openOrder(ref, ready) {
        fresh = !!ready;
        const first = orders.find((o) => o.ref === ref); shown = ref;
        openSheet(first ? first.label : 'Your order'); body.append(el('span', 'px-ghost'));
        if (ready) paint(ready); else await load(ref);
    }
    async function load(ref) {
        const r = await call('/orders/' + encodeURIComponent(ref)); if (shown !== ref) return;
        if (!r.ok) { if (!poll) body.replaceChildren(el('p', 'px-note', r.message), button('px-go is-soft', 'Try again', () => load(ref))); return; }
        paint(r.data);
    }
    /* ── How to connect: the steps depend on the device and on the kind of proxy ── */
    function partsOf(p) {
        if (p.part && p.part.host && p.part.port) return p.part;
        const m = String(p.line).match(/^(?:(\w+):\/\/)?(?:([^:@\s]+):([^@\s]+)@)?([^:@\s\/]+):(\d+)(?::([^:\s]+):(\S+))?$/);
        return m ? { protocol: m[1] || '', host: m[4], port: m[5], username: m[2] || m[6], password: m[3] || m[7] } : null;
    }
    const user = (p) => p.username ? 'Type the *Username* and *Password*.' : '';
    const GUIDES = {
        http: {
            iPhone: (p) => [['Open *Settings*, then *Wi-Fi*.', 'Tap the small *i* beside the Wi-Fi you are using.', 'Scroll down, tap *Configure Proxy*, then *Manual*.', `Server: *${p.host}*. Port: *${p.port}*.`, p.username ? 'Turn on *Authentication*. ' + user(p) : '', 'Tap *Save*.'], 'It works on this Wi-Fi only, not on mobile data. When you finish, set Configure Proxy back to Off.'],
            Android: (p) => [['Open *Settings*, then *Wi-Fi*.', 'Tap your Wi-Fi (or the gear beside it), then *Edit* or *Advanced*.', 'Change *Proxy* to *Manual*.', `Host name: *${p.host}*. Port: *${p.port}*. Tap *Save*.`, p.username ? 'Open Chrome. When it asks, type the *Username* and *Password*.' : ''], 'It works on this Wi-Fi only, and some apps ignore it. When you finish, set Proxy back to None.'],
            Windows: (p) => [['Open *Settings*, then *Network & internet*, then *Proxy*.', 'Beside *Manual proxy setup*, click *Set up* and turn it on.', `Address: *${p.host}*. Port: *${p.port}*. Click *Save*.`, p.username ? 'Open your browser. When it asks, type the *Username* and *Password*.' : ''], 'When you finish, turn Manual proxy setup off.'],
            Mac: (p) => [['Open *System Settings*, then *Network*, then *Wi-Fi*.', 'Click *Details*, then *Proxies*.', 'Turn on *Web proxy (HTTP)* and *Secure web proxy (HTTPS)*.', `In both, Server: *${p.host}*. Port: *${p.port}*.`, p.username ? 'Turn on *Proxy server requires password*. ' + user(p) : '', 'Click *OK*.'], 'When you finish, turn both proxies off.'],
        },
        socks: {
            iPhone: (p) => [['iPhone settings do not accept SOCKS5, so you need an app that does, such as *Shadowrocket*.', 'In the app, add a new server and choose the type *SOCKS5*.', `Address: *${p.host}*. Port: *${p.port}*.`, user(p), 'Save it, then switch it on. Allow the VPN message if your phone asks.'], 'When you finish, switch it off in the app.'],
            Android: (p) => [['Android settings do not accept SOCKS5, so you need an app that does, such as *v2rayNG*.', 'In the app, tap *+* and choose *SOCKS*.', `Address: *${p.host}*. Port: *${p.port}*.`, user(p), 'Save it, then switch it on. Allow the VPN message if your phone asks.'], 'When you finish, switch it off in the app.'],
            Computer: (p) => [['Windows, Mac and Chrome do not take a SOCKS5 password, so install *Proxifier*.', 'Open it, go to *Proxy Servers*, then *Add*.', `Address: *${p.host}*. Port: *${p.port}*. Protocol: *SOCKS Version 5*.`, p.username ? 'Turn on *Authentication*. ' + user(p) : '', 'Click *OK*, and say yes if it asks to use this proxy by default.'], 'When you finish, close Proxifier.'],
            Telegram: (p) => [['Open Telegram *Settings*, then *Data and Storage*, then *Proxy*. On a computer it is under *Advanced*, then *Connection type*.', 'Tap *Add proxy* and choose *SOCKS5*.', `Server: *${p.host}*. Port: *${p.port}*.`, user(p), 'Save. It shows *Connected* when it is working.'], 'This changes Telegram only, not your other apps.'],
        },
    };
    let device = null;
    function rich(tag, text) { const n = el(tag); text.split('*').forEach((t, i) => { if (t) n.append(i % 2 ? el('b', null, t) : t); }); return n; }
    function howTo(p) {
        const kind = /socks/i.test(p.protocol || '') ? 'socks' : 'http', all = GUIDES[kind], ua = navigator.userAgent, box = el('section', 'px-how'), tabs = el('div', 'px-tabs'), out = el('div');
        const mine = /iPhone|iPad/.test(ua) ? 'iPhone' : /Android/.test(ua) ? 'Android' : kind === 'socks' ? 'Computer' : /Mac/.test(ua) ? 'Mac' : 'Windows';
        if (!all[device]) device = mine;
        const draw = () => {
            const [steps, end] = all[device](p), list = el('ol'); steps.filter(Boolean).forEach((s) => { const li = el('li'); li.append(rich('span', s)); list.append(li); });
            const check = el('p'), a = el('a', null, 'Check your IP'); a.href = 'https://ipinfo.io'; a.target = '_blank'; a.rel = 'noopener noreferrer';
            check.append(device === 'Telegram' ? '' : 'Is it working? ', ...(device === 'Telegram' ? [] : [a, '. It should show the proxy, not your own place. ']), end);
            out.replaceChildren(list, check);
            [...tabs.children].forEach((t) => { const on = t.textContent === device; t.setAttribute('aria-selected', on); t.tabIndex = on ? 0 : -1; });
        };
        tabs.setAttribute('role', 'tablist'); const names = Object.keys(all);
        names.forEach((n, i) => { const t = button(null, n, () => { device = n; draw(); }); t.setAttribute('role', 'tab'); t.addEventListener('keydown', (e) => { const d = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0; if (d) { const x = tabs.children[(i + d + names.length) % names.length]; x.click(); x.focus(); } }); tabs.append(t); });
        box.append(el('h3', null, 'How to connect'), tabs, out); draw(); return box;
    }
    /* Details of one proxy, each with its own copy button, then the steps for it */
    let pickAt = 0, pickRef = null;
    function useIt(o, list) {
        const wrap = el('div');
        if (pickRef !== o.ref) { pickRef = o.ref; pickAt = 0; }
        const draw = () => {
            const p = partsOf(list[pickAt]); wrap.replaceChildren();
            if (list.length > 1) {
                const t = el('div', 'px-turn'), g = el('span'), move = (d, name) => { const b = button(null, null, () => { pickAt += d; draw(); }); b.setAttribute('aria-label', name); b.append(icon('down')); b.disabled = !list[pickAt + d]; g.append(b); };
                move(-1, 'Previous proxy'); move(1, 'Next proxy'); t.append(el('b', null, 'Proxy ' + (pickAt + 1) + ' of ' + list.length), g); wrap.append(t);
            }
            if (!p) return;
            const dl = el('dl');
            [['Type', p.protocol && String(p.protocol).toUpperCase()], ['Host', p.host], ['Port', p.port], ['Username', p.username], ['Password', p.password]].forEach(([a, v]) => {
                if (v == null || v === '') return; const x = el('div'), dd = el('dd');
                if (a === 'Type') dd.textContent = v; else { const b = button('px-copy', null, () => copy(String(v))); b.append(el('span', null, String(v)), icon('copy')); b.setAttribute('aria-label', 'Copy ' + a.toLowerCase() + ' ' + v); dd.append(b); }
                x.append(el('dt', null, a), dd); dl.append(x);
            });
            wrap.append(dl); if (o.status === 'active') wrap.append(howTo(p));
        };
        draw(); return wrap;
    }
    /* Shown once, right after the proxies are bought */
    function rules(o) {
        const ol = el('ol', 'px-rules');
        [
            left(o) ? ['Connect it now.', 'Your time is already counting.'] : null,
            ['Test it straight away.', 'If it does not work, contact support with the reference below.'],
            ['Keep it to yourself.', 'Sharing it can make it slow or get it blocked.'],
            ['Do not use it for fraud, spam or attacks.', 'What you do with it is your responsibility.'],
            ['It cannot be returned.', 'The details have already been given to you.'],
        ].filter(Boolean).forEach(([a, b]) => { const li = el('li'), s = el('span'); s.append(el('b', null, a), ' ' + b); li.append(s); ol.append(li); });
        return ol;
    }
    function paint(d) {
        const o = d.order, dl = el('dl'), out = [], acts = el('div', 'px-acts'); keep(o); setBalance(d.balance); $('px-title').textContent = o.label;
        const row = (a, b) => { const x = el('div'); x.append(el('dt', null, a), el('dd', null, b)); dl.append(x); };
        if (o.status === 'open') out.push(el('p', 'px-note', 'We did not get a clear answer yet, so we are checking. You will get your proxies or your money back. Please do not order again.'));
        if (o.status === 'refunded') out.push(el('p', 'px-note', 'This order could not be completed. Your ' + o.total + ' is back in your wallet.'));
        if (fresh && d.proxies.length) { const y = el('div', 'px-yes'), i = el('i'); i.append(icon('tick')); y.append(i, el('b', null, d.proxies.length > 1 ? 'Your proxies are ready' : 'Your proxy is ready'), el('span', null, 'See how to connect below. It also stays under My proxies.')); out.push(y, rules(o)); fresh = false; }
        if (d.proxies.length) {
            out.push(el('p', 'px-sub', d.proxies.length > 1 ? 'Copy one, or copy all' : 'Full address'));
            const many = el('div', d.proxies.length > 4 ? 'px-many' : null); out.push(many);
            d.proxies.forEach((p) => { const s = el('div', 'px-secret'), b = button(null, null, () => copy(p.line)); b.setAttribute('aria-label', 'Copy'); b.append(icon('copy')); s.append(el('code', null, p.line), b); many.append(s); });
            if (d.proxies.length > 1) { const all = button('px-go is-soft', 'Copy all ' + d.proxies.length, () => copy(d.proxies.map((x) => x.line).join('\n'))); all.style.marginBottom = '4px'; out.push(all); }
            out.push(useIt(o, d.proxies));
        } else if (o.status === 'active' || o.status === 'ended') out.push(el('p', 'px-note', 'We could not open this one. Please contact support with the reference below.'));
        row('Plan', (o.quantity > 1 ? o.quantity + ' × ' : '') + o.plan); if (left(o)) row('Time left', left(o).replace(/^Ends (in|within) /, '')); row('Paid', o.total); row('Bought', o.at); row('Reference', o.ref);
        out.push(dl, acts); body.replaceChildren(...out);
        clearInterval(poll); poll = null; if (o.status === 'open') poll = setInterval(() => { if (!document.hidden) load(o.ref); }, 6000);
    }
    drawOrders();
    if (!cfg.open) return;

    /* ── Choosing ── */

    let cats = [], plans = [], countries = [], cat = null, plan = null, country = null, type = null, item = null, itemPlace = '', itemPage = 0, qty = 1, turn = 0, busy = false, unsure = false, tap = null, again = null;
    const step = (k, on) => { $('px-step-' + k).hidden = !on; };
    const ABOUT = { mobile: 'From phone networks', residential: 'From home internet', isp: 'Fixed home-type address', server: 'From fast servers', globe: 'Ready to use' };
    function fill(k, title, sub, empty, pic) {
        const n = $('px-in-' + k), box = $('px-' + k), old = box.querySelector('.px-face'); if (old) old.remove(); box.prepend(pic || face(k === 'country' ? 'globe' : 'server'));
        n.replaceChildren(el('b', null, title)); if (sub) n.append(el('small', null, sub)); n.classList.toggle('is-empty', !!empty); box.classList.toggle('is-set', !empty);
    }
    function wait(k) { const b = $('px-' + k), old = b.querySelector('.px-face'); if (old) old.remove(); b.disabled = true; b.classList.remove('is-set'); $('px-in-' + k).replaceChildren(el('span', 'px-ghost')); }
    const ghosts = (cls, n) => Array.from({ length: n }, () => { const g = el('span', cls + ' is-ghost'); g.append(el('span', 'px-ghost'), el('span', 'px-ghost')); return g; });
    const mark = (box, b) => box.querySelectorAll('[aria-pressed]').forEach((x) => x.setAttribute('aria-pressed', x === b ? 'true' : 'false'));
    function dot() { const d = el('span', 'px-dot'); d.append(icon('tick')); d.firstChild.style.setProperty('width', '12px', 'important'); d.firstChild.style.setProperty('height', '12px', 'important'); return d; }
    const stock = (n) => n === null || n === undefined ? '' : n > 0 ? num(n) + ' in stock' : 'Sold out';

    const types = () => cat && cat.type ? (cat.country ? (country ? country.types : []) : (plan ? plan.types : [])) : [];
    function each() {
        if (!cat || !plan) return null;
        if (cat.item) return item ? item.price : null;
        if (cat.country) return country && (!cat.type || type) ? (country.price || plan.price) : null;
        return cat.type ? (type ? type.price : null) : plan.price;
    }
    function most() { const s = type ? type.stock : plan ? plan.stock : null; return Math.max(1, Math.min(cat ? cat.max : 1, s === null || s === undefined ? 100 : s)); }

    function bad(text, link, retry) { const b = $('px-bad'); b.firstChild.textContent = text || ''; b.hidden = !text; b.querySelector('a').hidden = link !== 'funds'; again = retry || null; b.querySelector('button').hidden = !retry; }
    $('px-bad').querySelector('button').addEventListener('click', () => { const f = again; bad(''); if (f) f(); });

    function draw() {
        const p = each(), next = !cat ? 'product' : !plan ? 'plan' : cat.country && !country ? 'country' : cat.type && !type ? 'type' : cat.item && !item ? 'item' : null;
        qty = Math.min(qty, most()); $('px-qty').hidden = !(cat && cat.max > 1 && p !== null); $('px-n').textContent = qty; $('px-less').disabled = qty < 2 || busy; $('px-plus').disabled = qty >= most() || busy;
        const total = $('px-total'), sum = cash(p === null ? 0 : p * qty); if (total.textContent !== sum) { total.textContent = sum; total.classList.remove('is-new'); void total.offsetWidth; total.classList.add('is-new'); }
        let n = 0; const has = { product: cat, plan: plan, country: country, type: type, item: item };   // steps in use: numbered, then ticked
        ['product', 'plan', 'country', 'type', 'item'].forEach((k) => { const s = $('px-step-' + k); if (s.hidden) return; s.querySelector('.px-no span').textContent = ++n; s.classList.toggle('is-done', !!has[k]); s.classList.toggle('is-now', k === next); });
        const b = $('px-buy'); b.disabled = p === null || busy || unsure;
        b.textContent = busy ? 'Buying…' : { product: 'Choose a proxy type', plan: 'Choose a plan', country: 'Choose a country', type: 'Choose a connection', item: 'Choose an address' }[next] || (p === null ? 'Not available' : 'Buy ' + (qty > 1 ? num(qty) + ' proxies' : 'proxy'));
        tap = null;   // a different choice is a different order
    }
    function clearFrom(k) {
        const o = ['plan', 'country', 'type', 'item'], i = o.indexOf(k);
        if (i <= 0) { plan = null; plans = []; } if (i <= 1) { country = null; countries = []; } if (i <= 2) type = null; if (i <= 3) item = null;
        // A step shows up only when the one before it is done.
        step('plan', !!cat); step('country', !!cat && cat.country && !!plan); step('type', !!cat && cat.type && (cat.country ? !!country : !!plan)); step('item', !!cat && cat.item && !!plan);
        if (i <= 1) { fill('country', 'Choose a country', null, true); $('px-country').disabled = true; $('px-flags').hidden = true; }
        fill('item', 'Choose an address', null, true); $('px-item').disabled = !(cat && cat.item && plan); drawTypes();
    }

    function catCard(c, i) {
        const b = button('px-cat', null, () => { if (!busy) setCat(c); }), t = el('b', null, c.name), k = picOf(c.section); b.style.setProperty('--i', Math.min(i, 6)); b.dataset.id = c.id;
        b.setAttribute('aria-pressed', cat === c ? 'true' : 'false'); b.append(face(k), t, el('small', null, ABOUT[k]), dot()); return b;
    }
    function planCard(p, i) {
        const b = button('px-plan', null, () => { if (!busy) setPlan(p); }), out = p.stock === 0; b.style.setProperty('--i', Math.min(i, 8)); b.dataset.id = p.id; b.disabled = out; b.setAttribute('aria-pressed', plan === p ? 'true' : 'false');
        const kinds = p.types.filter((t) => t.price), from = kinds.length > 1, price = kinds.length ? Math.min(...kinds.map((t) => t.price)) : p.price;
        b.append(el('span', null, p.name), el('b', 'px-num', out ? 'Sold out' : price ? cash(price) : 'See prices'), el('small', null, out ? 'Check back later' : from ? 'and up' : cat.unit === 'gb' ? 'Traffic' : 'Each proxy'), dot()); return b;
    }
    const SHOWN = 6;
    function drawPlans(all) {
        const list = all || plans.length <= SHOWN + 1 ? plans : plans.slice(0, SHOWN), box = $('px-plans'); box.replaceChildren(...list.map(planCard));
        if (list.length < plans.length) { const m = button('px-type', 'Show all ' + plans.length + ' plans', () => drawPlans(true)); m.style.gridColumn = '1 / -1'; m.style.justifyContent = 'center'; box.append(m); }
    }
    function drawTypes() {
        const list = types(), many = new Set(list.map((t) => t.price)).size > 1;
        $('px-types').replaceChildren(...list.map((t) => { const b = button('px-type', t.name, () => { if (!busy) setType(t); }); b.disabled = t.stock === 0; b.setAttribute('aria-pressed', type === t ? 'true' : 'false'); b.append(el('small', 'px-num', t.stock === 0 ? 'Sold out' : many && t.price ? cash(t.price) : '')); if (!b.lastChild.textContent) b.lastChild.remove(); return b; }));
    }
    // The first countries people usually ask for, if they are on sale.
    const FIRST = ['US', 'GB', 'CA', 'DE', 'NG', 'FR', 'NL', 'AU', 'ZA', 'IN', 'BR'];
    const onSale = (c) => !cat.type || c.types.some((t) => t.stock !== 0);
    function drawFlags() {
        const list = FIRST.map((x) => countries.find((c) => c.code === x && onSale(c))).filter(Boolean).slice(0, 8), box = $('px-flags'); box.hidden = list.length < 2;
        box.replaceChildren(...list.map((c) => { const b = button('px-flag', null, () => { if (!busy) setCountry(c); }); b.dataset.id = c.id; b.setAttribute('aria-pressed', country === c ? 'true' : 'false'); b.append(face('globe', c.code), el('span', null, { US: 'USA', GB: 'UK' }[c.code] || c.name)); return b; }));
    }

    async function start() {
        cat = null; clearFrom('plan'); $('px-cats').replaceChildren(...ghosts('px-cat', 3)); draw();
        const r = await call('/catalog');
        if (!r.ok || !r.data.length) { const p = el('p', 'px-tip', 'Nothing to show right now.'); p.style.flex = '1'; $('px-cats').replaceChildren(p); return bad(r.ok ? 'No proxies are on sale right now.' : r.message, null, start); }
        cats = r.data; $('px-all').hidden = cats.length < 5; $('px-cats').replaceChildren(...cats.map(catCard)); draw(); if (cats.length === 1) setCat(cats[0]);
    }
    async function setCat(c) {
        const mine = ++turn, cards = $('px-cats'), card = cards.querySelector('[data-id="' + c.id + '"]'); cat = c; qty = 1; bad(''); clearFrom('plan'); mark(cards, card);
        if (card) cards.scrollTo({ left: card.offsetLeft - cards.offsetLeft - 14, behavior: 'smooth' });
        $('px-tip-plan').textContent = c.unit === 'gb' ? 'Sold by traffic' : 'Sold by time'; $('px-plans').replaceChildren(...ghosts('px-plan', 4)); draw();
        const r = await call('/catalog/' + c.id + '/plans'); if (mine !== turn) return;
        if (!r.ok) { $('px-plans').replaceChildren(); return bad(r.message, null, () => setCat(c)); }
        plans = r.data; if (plans.length) drawPlans(); else { const p = el('p', 'px-tip', 'Sold out. Please choose another type.'); p.style.gridColumn = '1 / -1'; $('px-plans').replaceChildren(p); }
        draw(); if (plans.length === 1 && plans[0].stock !== 0) setPlan(plans[0]);
    }
    async function setPlan(p) {
        const mine = ++turn; plan = p; bad(''); clearFrom('country'); mark($('px-plans'), $('px-plans').querySelector('[data-id="' + p.id + '"]')); draw();
        if (!cat.country) { const on = types().filter((t) => t.stock !== 0); if (on.length === 1) setType(on[0]); return; }
        wait('country'); const r = await call('/catalog/' + cat.id + '/plans/' + p.id + '/countries'); if (mine !== turn) return;
        if (!r.ok) { fill('country', 'Could not load', null, true); return bad(r.message, null, () => setPlan(p)); }
        countries = r.data; $('px-country').disabled = !countries.length; fill('country', countries.length ? 'Choose a country' : 'Sold out', countries.length ? num(countries.length) + (countries.length === 1 ? ' country' : ' countries') : null, true); drawFlags(); draw();
    }
    function setCountry(c) { country = c; bad(''); clearFrom('type'); fill('country', c.name, null, false, face('globe', c.code)); drawFlags(); draw(); const on = types().filter((t) => t.stock !== 0); if (on.length === 1) setType(on[0]); }
    function setType(t) { type = t; bad(''); drawTypes(); $('px-tip-type').textContent = stock(t.stock); draw(); }
    function setItem(i, place, page) { item = i; itemPlace = place; itemPage = page; bad(''); fill('item', [i.city, placeName(i.country)].filter(Boolean).join(', '), i.isp, false, face('globe', i.country)); draw(); }

    $('px-all').addEventListener('click', () => {
        if (busy) return; openSheet('Proxy type', cats.length > 8 ? 'Search' : '');
        const show = (w) => body.replaceChildren(...cats.filter((c) => !w || c.name.toLowerCase().includes(w)).map((c) => choice(face(picOf(c.section)), c.name, c.unit === 'gb' ? 'Sold by traffic' : 'Sold by time', null, cat === c, false, () => setCat(c)))); show(''); onSearch = show;
    });
    $('px-country').addEventListener('click', () => {
        openSheet('Country', 'Search countries');
        const show = (w) => { const rows = countries.filter((c) => c.name.toLowerCase().includes(w)); body.replaceChildren(...rows.map((c) => choice(face('globe', c.code), c.name, null, c.price ? cash(c.price) : null, country === c, !onSale(c), () => setCountry(c)))); if (!rows.length) body.append(el('p', 'px-none', 'No country matches.')); };
        show(''); onSearch = show;
    });
    // Addresses sold one by one. Typing a country name asks the server for that country.
    const CODES = 'AE AL AR AT AU AZ BA BD BE BG BR CA CH CL CN CO CY CZ DE DK DZ EE EG ES FI FR GB GE GH GR HK HR HU ID IE IL IN IS IT JP KE KR KZ LT LU LV MA MD MX MY NG NL NO NZ PE PH PK PL PT RO RS SA SE SG SI SK TH TN TR TW UA US UZ VN ZA'.split(' ');
    $('px-item').addEventListener('click', () => {
        openSheet('Address', 'Type a country'); let place = '', page = 0, run = 0;
        async function more() {
            const mine = ++run, ghost = el('span', 'px-ghost'); body.append(ghost);
            const r = await call('/catalog/' + cat.id + '/items?page=' + page + (place ? '&country=' + place : '')); ghost.remove(); if (mine !== run || !sheet.open) return;
            if (!r.ok) return body.append(el('p', 'px-none', r.message));
            const at = page; body.append(...r.data.filter((i) => i.price).map((i) => choice(face('globe', i.country), [i.city, placeName(i.country)].filter(Boolean).join(', '), i.isp, cash(i.price), item && item.id === i.id, false, () => setItem(i, place, at))));
            if (!r.data.length) body.append(el('p', 'px-none', page ? 'That is all of them.' : 'None here right now.'));
            if (r.data.length === 50) body.append(button('pxs-more', 'Show more', (e) => { e.target.remove(); page++; more(); }));
        }
        let timer; onSearch = (w) => { clearTimeout(timer); timer = setTimeout(() => { const hit = w ? CODES.find((c) => c.toLowerCase() === w || placeName(c).toLowerCase().startsWith(w)) || '' : ''; if (hit === place) return; place = hit; page = 0; body.replaceChildren(); more(); }, 350); };
        more();
    });
    $('px-less').addEventListener('click', () => { if (qty > 1) { qty--; draw(); } });
    $('px-plus').addEventListener('click', () => { if (qty < most()) { qty++; draw(); } });

    /* ── Buying ── */

    $('px-buy').addEventListener('click', () => {
        const p = each(); if (p === null || busy || unsure) return;
        if (balance < p * qty) return bad('You need ' + cash(Math.ceil(p * qty - balance)) + ' more in your wallet.', 'funds');
        openSheet('Check before you pay'); const dl = el('dl'), row = (a, b) => { const x = el('div'); x.append(el('dt', null, a), el('dd', null, b)); dl.append(x); };
        row('Proxy', cat.name); row('Plan', plan.name); if (country) row('Country', country.name); if (type) row('Connection', type.name); if (item) row('Address', [item.city, placeName(item.country)].filter(Boolean).join(', ')); row('How many', num(qty)); row('Total', cash(p * qty));
        const acts = el('div', 'px-acts'); acts.append(button('px-go', 'Pay ' + cash(p * qty), pay), button('px-go is-soft', 'Go back', () => sheet.close()));
        body.append(dl, el('p', 'px-rule', 'Proxies cannot be returned once they are delivered.'), acts);
    });

    async function pay() {
        const p = each(); if (p === null || busy || unsure) return;   // one order at a time, whatever gets tapped
        busy = true; tap = tap || (window.crypto && crypto.randomUUID ? crypto.randomUUID() : 'px-' + Date.now() + '-' + Math.random().toString(36).slice(2, 12)); const id = tap; sheet.close(); bad(''); draw(); tap = id;
        const send = () => call('/buy', { category: cat.id, plan: plan.id, country: country ? country.id : null, type: type ? type.key : null, item: item ? item.id : null, place: item ? itemPlace || null : null, page: item ? itemPage : null, quantity: qty, expected: p * qty, request_id: id });
        let r = await send();
        if (!r.clear) { await new Promise((ok) => setTimeout(ok, 2500)); r = await send(); }   // the same order number: never a second charge
        busy = false;
        if (r.ok) { draw(); setBalance(r.data.balance); keep(r.data.order); return openOrder(r.data.order.ref, r.data); }
        if (!r.clear) { unsure = true; draw(); return bad('We did not get an answer. Reload and check My proxies before you try again.'); }
        draw(); if (r.code !== 'IN_PROGRESS') tap = null;
        if (r.code === 'INSUFFICIENT_FUNDS') return bad(r.message, 'funds');
        bad(r.message); if (r.code === 'PRICE_CHANGED' || r.code === 'NOT_AVAILABLE') { const m = r.message; await setCat(cat); bad(m); }
    }
    start();
})();
</script>
@endverbatim
@endpush