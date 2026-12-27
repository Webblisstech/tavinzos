@extends('layouts.app')

@section('title', __('Buy Logs'))

@section('content')
@php
    $mset = \Illuminate\Support\Facades\Cache::get('settings') ?: [];
    $mGroupUrl = trim((string) ($mset['support.group'] ?? ''));
    $mGroupLabel = trim((string) ($mset['support.group_label'] ?? '')) ?: __('Join our group');
    $productCount = collect($groups)->sum(fn ($g) => count($g['products']));
@endphp

<style>
    /* ═════ Logs store ═════
       Every colour comes from layouts/app.blade.php (--blue, --accent, --peach, --mint …),
       so changing the brand colour there changes this page too, in light and dark. */
    .lg { min-width:0; color:var(--ink); --bad:#b91c1c; --bad-t:rgba(220,38,38,.09); }
    .dark .lg { --bad:#fca5a5; --bad-t:rgba(248,113,113,.14); }
    .lg, .lg * { box-sizing:border-box; }
    .lg[hidden], .lg [hidden] { display:none !important; }
    .lg-num { font-variant-numeric:tabular-nums; letter-spacing:-.02em; }
    .lg button:focus-visible, .lg a:focus-visible, .lg input:focus-visible + span, .lg-row:has(input:focus-visible) { outline:2px solid var(--accent); outline-offset:2px; }

    /* ── Top card: same dark card and bars as the wallet ── */
    .lg-top { position:relative; isolation:isolate; overflow:hidden; padding:15px 14px 14px; border-radius:18px; background:var(--night); color:#fff; }
    .lg-top h2 { max-width:290px; margin:0 0 12px; padding-right:40px; color:#fff; font-size:15px; font-weight:800; line-height:1.3; letter-spacing:-.025em; text-wrap:balance; }
    .lg-top .app-bars { right:-12px; bottom:-4px; width:108px !important; height:90px !important; max-width:none !important; }
    .lg-top-link { display:inline-block; margin-top:11px; color:#fff; font-size:12px; font-weight:700; text-underline-offset:3px; }
    .lg-by { color:var(--muted); font-size:11px; font-weight:500; }
    .lg-ask { display:inline-block; margin-top:5px; color:var(--accent); font-size:12px; font-weight:700; text-underline-offset:3px; }
    .lg-care { margin:12px 0 0; padding:12px 14px; border-radius:14px; background:var(--peach); color:var(--brown); font-size:11.5px; line-height:1.55; }
    .lg-care a { color:inherit; font-weight:700; }
    .lg-search { display:flex; align-items:center; gap:9px; height:40px; padding:0 14px; border-radius:999px; background:var(--surface); color:var(--ink); }
    .dark .lg-search { background:var(--page); box-shadow:0 0 0 1px var(--line); }
    .lg .lg-search:focus-within { box-shadow:0 0 0 2px var(--blue); }
    .lg-search svg { flex-shrink:0; color:var(--muted); }
    .lg-search:focus-within svg { color:var(--accent); }
    .lg-search input { flex:1; min-width:0; height:100%; padding:0; border:0; outline:0; background:transparent; color:var(--ink); font-size:12.5px; font-weight:500; box-shadow:none !important; }
    .lg-search input::placeholder { color:var(--muted); opacity:1; }

    /* ── Categories. Phones and tablets: tabs that stay on top. Computers: a list on the left. ── */
    .lg-cats { position:sticky; top:0; z-index:5; display:flex; gap:18px; min-width:0; margin:4px -14px 14px; padding:0 14px; overflow-x:auto; border-bottom:1px solid var(--line); background:var(--page); scrollbar-width:none; }
    .lg-cats::-webkit-scrollbar { display:none; }
    .lg-cat { display:inline-flex; align-items:center; gap:6px; flex-shrink:0; height:42px; padding:0; border:0; border-bottom:2px solid transparent; background:transparent; color:var(--muted); font-size:12px; font-weight:600; white-space:nowrap; cursor:pointer; transition:color .2s, border-color .2s, background .2s; }
    .lg-cat:hover { color:var(--ink); }
    .lg-cat[aria-pressed="true"] { border-color:var(--accent); color:var(--accent); font-weight:700; }
    .lg .lg-cat:focus-visible { outline-offset:-2px; }
    .lg-cat-ico { display:grid; place-items:center; width:16px; height:16px; flex-shrink:0; color:var(--accent); }
    .lg-cat-ico svg, .lg-cat-ico img { width:15px; height:15px; }
    .lg-cat-name { min-width:0; overflow:hidden; text-overflow:ellipsis; }
    .lg-cat small { color:var(--muted); font-size:11px; font-weight:500; font-variant-numeric:tabular-nums; }
    @media (max-width:374px) { .lg-cats { margin-left:-10px; margin-right:-10px; padding-left:10px; padding-right:10px; } }
    @media (min-width:640px) {
        .lg-top { padding:20px 22px; border-radius:20px; }
        .lg-top h2 { max-width:none; margin-bottom:13px; padding-right:180px; font-size:17px; }
        .lg-search { max-width:400px; }
        .lg-top .app-bars { right:20px; bottom:-26px; width:160px !important; height:133px !important; }
        .lg-cats { margin:10px 0 18px; padding:0; }
    }

    /* ── Products: one panel per category, one line per product ── */
    .lg-list { display:grid; grid-template-columns:minmax(0,1fr); align-content:start; gap:14px; min-width:0; scroll-margin-top:56px; container-type:inline-size; }
    .lg-list.is-alone { margin-top:14px; }
    .lg-section { min-width:0; overflow:hidden; border:1px solid var(--line); border-radius:16px; background:var(--surface); }
    .lg-head { display:flex; align-items:center; gap:8px; height:38px; padding:0 12px; border-bottom:1px solid var(--line); background:var(--bg); }
    .lg-head-ico { display:grid; place-items:center; width:16px; height:16px; flex-shrink:0; color:var(--accent); }
    .lg-head-ico svg, .lg-head-ico img { width:16px; height:16px; }
    .lg-head h3 { flex:1; min-width:0; margin:0; overflow:hidden; color:var(--ink); font-size:12.5px; font-weight:700; letter-spacing:-.01em; text-overflow:ellipsis; white-space:nowrap; }
    .lg-count { flex-shrink:0; color:var(--muted); font-size:11px; font-weight:500; font-variant-numeric:tabular-nums; }

    .lg-item { position:relative; display:grid; grid-template-columns:34px minmax(0,1fr) auto; align-items:center; gap:0 11px; min-width:0; padding:10px 12px; transition:background .15s; }
    .lg-item + .lg-item::before { content:""; position:absolute; top:0; left:57px; right:0; height:1px; background:var(--line); }
    .lg-item:not(.is-out):active { background:var(--bg); }
    @media (hover:hover) { .lg-item:not(.is-out):hover { background:var(--bg); } }
    .lg-thumb { display:grid; place-items:center; width:34px; height:34px; overflow:hidden; border-radius:10px; background:var(--peach); color:var(--accent); }
    .lg-thumb > img.lg-pic { width:100%; height:100%; object-fit:cover; }
    .lg-thumb svg, .lg-thumb img:not(.lg-pic) { width:18px; height:18px; }
    .lg-info { min-width:0; }
    .lg-name { display:-webkit-box; margin:0; overflow:hidden; color:var(--ink); font-size:12.5px; font-weight:600; line-height:1.35; word-break:break-word; -webkit-line-clamp:2; -webkit-box-orient:vertical; }
    .lg-meta { display:flex; flex-wrap:wrap; align-items:center; gap:1px 9px; margin-top:3px; }
    .lg-price { color:var(--ink); font-size:12.5px; font-weight:800; white-space:nowrap; }
    .lg-country { display:inline-flex; align-items:center; gap:5px; min-width:0; color:var(--muted); font-size:11px; font-weight:500; }
    .lg-country img { width:15px; height:11px; flex-shrink:0; border-radius:2px; object-fit:cover; }
    .lg-pill { display:inline-flex; align-items:center; gap:5px; font-size:11px; font-weight:600; font-variant-numeric:tabular-nums; white-space:nowrap; }
    .lg-pill i { width:5px; height:5px; border-radius:50%; background:currentColor; }
    .lg-pill.in  { color:var(--mint); }
    .lg-pill.pre { color:var(--accent); }
    .lg-pill.out { color:var(--muted); }
    .lg-buy { min-width:58px; height:30px; padding:0 13px; border:1px solid transparent; border-radius:999px; background:var(--blue-t); color:var(--accent); font-size:11.5px; font-weight:700; white-space:nowrap; cursor:pointer; transition:background .15s, color .15s; }
    .lg-buy::after { content:""; position:absolute; inset:0; }   /* the whole line is tappable, not just the small button */
    .lg-buy.is-pre { border-color:var(--line); background:var(--surface); }
    .lg-buy:active:not(:disabled) { background:var(--blue); color:#fff; }
    @media (hover:hover) { .lg-item:hover .lg-buy:not(:disabled) { background:var(--blue); border-color:transparent; color:#fff; } }
    .lg-buy:disabled { padding:0; background:transparent; color:var(--muted); font-weight:600; cursor:not-allowed; }
    .lg-item.is-out .lg-thumb, .lg-item.is-out .lg-name, .lg-item.is-out .lg-price { opacity:.6; }

    .lg-off { color:var(--mint); font-size:11px; font-weight:700; }

    /* Wide enough: every detail gets its own column, so prices and stock line up */
    @container (min-width:640px) {
        .lg-item { grid-template-columns:34px minmax(0,1fr) 112px 92px 96px 88px; padding:8px 14px; }
        .lg-item + .lg-item::before { left:59px; }
        .lg-head { padding:0 14px; }
        .lg-info, .lg-meta { display:contents; }
        .lg-item > *, .lg-info > *, .lg-meta > * { grid-row:1; }
        .lg-name { grid-column:2; }
        .lg-country { grid-column:3; }
        .lg-pill { grid-column:4; }
        .lg-price { grid-column:5; text-align:right; }
        .lg-buy { grid-column:6; justify-self:end; }
        .lg-item:has(.lg-off) > *, .lg-item:has(.lg-off) :is(.lg-country, .lg-pill, .lg-price) { grid-row:1 / span 2; }
        .lg-meta > .lg-off { grid-column:2; grid-row:2; margin-top:1px; }
    }

    @media (min-width:1024px) {
        .lg-shop { display:grid; grid-template-columns:184px minmax(0,1fr); align-items:start; gap:18px 24px; }
        .lg-shop > .lg-top { grid-column:1 / -1; }
        .lg-shop.is-single { grid-template-columns:minmax(0,1fr); }
        .lg-cats { flex-direction:column; gap:2px; max-height:calc(100dvh - 106px); margin:0; overflow:hidden auto; border:0; }
        .lg-cat { width:100%; height:34px; gap:9px; padding:0 11px; border:0; border-radius:10px; text-align:left; }
        .lg-cat:hover { background:var(--bg); }
        .lg-cat[aria-pressed="true"] { background:var(--blue-t); }
        .lg-cat-name { flex:1; }
        .lg-list { scroll-margin-top:14px; }
        .lg-list.is-alone { margin-top:0; }
    }

    .lg-empty { padding:34px 20px; border:1px dashed var(--line); border-radius:16px; text-align:center; }
    .lg-empty b { display:block; font-size:12.5px; font-weight:700; }
    .lg-empty p { margin:3px 0 0; color:var(--muted); font-size:11.5px; }

    /* ── Pop-ups (moved into <body> by the script): sheet on phones, centred box above ── */
    .lg-modal { position:fixed; inset:0; z-index:200; display:flex; align-items:flex-end; justify-content:center; }
    .lg-scrim { position:absolute; inset:0; background:rgba(8,8,12,.55); animation:lg-fade .25s ease-out; }
    .lg-sheet { position:relative; display:flex; flex-direction:column; width:100%; max-height:92vh; max-height:92dvh; overflow:hidden; border-radius:20px 20px 0 0; background:var(--surface); animation:lg-up .38s var(--ease); }
    .lg-sheet-head { display:flex; align-items:flex-start; gap:12px; flex-shrink:0; padding:18px 16px 14px; }
    .lg-sheet-ico { display:grid; place-items:center; width:38px; height:38px; flex-shrink:0; overflow:hidden; border-radius:14px; background:var(--peach); color:var(--accent); font-size:12px; font-weight:800; }
    .lg-sheet-ico img { width:100%; height:100%; object-fit:cover; }
    .lg-sheet-head h3 { margin:0; color:var(--ink); font-size:13.5px; font-weight:800; line-height:1.3; letter-spacing:-.025em; word-break:break-word; }
    .lg-sheet-head p { display:flex; flex-wrap:wrap; align-items:center; gap:4px 10px; margin:4px 0 0; }
    .lg-sheet-sub { color:var(--muted); font-size:11.5px; line-height:1.45; }
    .lg-chip-price { font-size:11.5px; font-weight:700; }
    .lg-close { display:grid; place-items:center; width:34px; height:34px; flex-shrink:0; padding:0; border:1px solid var(--line); border-radius:50%; background:var(--bg); color:var(--ink); cursor:pointer; transition:background .2s; }
    .lg-close:hover { background:var(--blue-t); color:var(--accent); }
    .lg-sheet-body { flex:1; min-height:0; overflow-y:auto; overscroll-behavior:contain; padding:4px 16px 18px; }
    .lg-sheet-foot { flex-shrink:0; padding:14px 16px calc(16px + env(safe-area-inset-bottom, 0px)); border-top:1px solid var(--line); }
    @media (min-width:640px) {
        .lg-modal { align-items:center; padding:16px; }
        .lg-sheet { max-width:400px; max-height:calc(100dvh - 32px); border-radius:20px; animation-name:lg-pop; animation-duration:.25s; }
        .lg-sheet.is-wide { max-width:460px; }
        .lg-sheet-head { padding:20px 20px 14px; } .lg-sheet-body { padding:4px 20px 20px; } .lg-sheet-foot { padding:16px 20px 20px; }
    }

    .lg-note { margin:0 0 16px; padding:12px 14px; border-radius:16px; background:var(--peach); color:var(--brown); font-size:11.5px; line-height:1.55; white-space:pre-line; word-break:break-word; }
    .lg-label { display:flex; align-items:baseline; justify-content:space-between; gap:10px; margin:0 0 8px; color:var(--ink); font-size:12px; font-weight:700; }
    .lg-label span { color:var(--muted); font-size:11px; font-weight:500; }

    .lg-seg { display:grid; grid-template-columns:1fr 1fr; gap:4px; margin-bottom:16px; padding:4px; border-radius:999px; background:var(--bg); }
    .lg-seg button { height:32px; border:0; border-radius:999px; background:transparent; color:var(--muted); font-size:11.5px; font-weight:600; cursor:pointer; transition:background .2s, color .2s; }
    .lg-seg button.is-on { background:var(--surface); color:var(--accent); font-weight:700; box-shadow:0 0 0 1px var(--line); }

    .lg-stepper { display:flex; align-items:center; gap:8px; padding:5px; border:1px solid var(--line); border-radius:999px; }
    .lg-stepper:focus-within { border-color:var(--accent); }
    .lg-stepper button { display:grid; place-items:center; width:36px; height:36px; flex-shrink:0; padding:0; border:0; border-radius:50%; background:var(--peach); color:var(--accent); font-size:17px; font-weight:700; line-height:1; cursor:pointer; transition:background .2s, transform .15s; }
    .lg-stepper button:hover { background:var(--peach-2); }
    .lg-stepper button:active { transform:scale(.92); }
    .lg-stepper input { flex:1; min-width:0; height:36px; padding:0; border:0; outline:0; background:transparent; color:var(--ink); font-size:15px; font-weight:800; font-variant-numeric:tabular-nums; text-align:center; box-shadow:none !important; appearance:textfield; -moz-appearance:textfield; }
    .lg-stepper input::-webkit-inner-spin-button, .lg-stepper input::-webkit-outer-spin-button { margin:0; -webkit-appearance:none; }

    .lg-deliv { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-top:16px; }
    .lg-deliv.is-foot { margin:0 0 12px; }
    .lg-deliv label { position:relative; cursor:pointer; }
    .lg-deliv input { position:absolute; opacity:0; pointer-events:none; }
    .lg-deliv span { display:flex; align-items:center; justify-content:center; gap:7px; height:40px; border:1px solid var(--line); border-radius:12px; color:var(--ink); font-size:11.5px; font-weight:600; transition:border-color .2s, background .2s, color .2s; }
    .lg-deliv svg { width:16px; height:16px; flex-shrink:0; }
    .lg-deliv input:checked + span { border-color:var(--accent); background:var(--blue-t); color:var(--accent); font-weight:700; }

    /* Bulk prices: built by the script */
    .lg-levels { display:flex; gap:7px; margin:0 0 16px; padding:2px; overflow-x:auto; scrollbar-width:none; }
    .lg-levels::-webkit-scrollbar { display:none; }
    .lg-levels.is-foot { margin-bottom:10px; }
    .lg-level { flex:1 0 auto; min-width:84px; min-height:52px; padding:8px 12px; border:1px solid var(--line); border-radius:12px; background:var(--surface); color:var(--ink); text-align:left; cursor:pointer; transition:border-color .2s, background .2s; }
    .lg-level:disabled { cursor:default; }
    .lg-level small { display:block; color:var(--muted); font-size:11px; font-weight:500; white-space:nowrap; }
    .lg-level b { display:block; font-size:12.5px; font-weight:800; white-space:nowrap; }
    .lg-level.is-on { border-color:var(--accent); background:var(--blue-t); }
    .lg-level.is-on b { color:var(--accent); }
    .lg-hint { margin:0 0 10px; color:var(--mint); font-size:11.5px; font-weight:600; line-height:1.45; }

    /* Account rows (built by the script) */
    .lg-rows { display:grid; grid-template-columns:minmax(0,1fr); gap:7px; }
    #m-preview-list { max-height:280px; overflow-y:auto; }
    .lg-row { position:relative; display:flex; align-items:center; gap:10px; min-width:0; padding:10px 10px 10px 12px; border:1px solid var(--line); border-radius:15px; cursor:pointer; transition:border-color .2s, background .2s, opacity .2s; }
    #m-preview-list .lg-row { outline-offset:-3px; }
    .lg-row.is-on { border-color:var(--accent); background:var(--blue-t); }
    .lg-row.is-off { opacity:.45; }
    .lg-row input { position:absolute; opacity:0; pointer-events:none; }
    .lg-check { display:grid; place-items:center; width:22px; height:22px; flex-shrink:0; border:2px solid color-mix(in srgb, var(--muted) 55%, transparent); border-radius:50%; transition:background .2s, border-color .2s; }
    .lg-check svg { width:12px; height:12px; color:#fff; opacity:0; transition:opacity .2s; }
    .lg-row.is-on .lg-check { border-color:var(--blue); background:var(--blue); }
    .lg-row.is-on .lg-check svg { opacity:1; }
    .lg-row-text { flex:1; min-width:0; }
    .lg-row-text b, .lg-row-text small { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .lg-row-text b { font-size:12px; font-weight:700; }
    .lg-row-text small { color:var(--muted); font-size:11px; }
    .lg-peek { flex-shrink:0; padding:8px 12px; border-radius:999px; background:var(--peach); color:var(--brown); font-size:11px; font-weight:700; text-decoration:none; }
    .lg-peek:hover { background:var(--peach-2); }
    .lg-info-msg { margin:0; padding:26px 10px; color:var(--muted); font-size:11.5px; text-align:center; }
    .lg-info-msg.bad { color:var(--bad); }

    .lg-error { margin:14px 0 0; padding:11px 14px; border-radius:15px; background:var(--bad-t); color:var(--bad); font-size:11.5px; font-weight:600; line-height:1.45; }
    .lg-error.is-foot { margin:0 0 12px; }
    .lg-total { display:flex; align-items:baseline; justify-content:space-between; gap:12px; margin-bottom:12px; }
    .lg-total > span { color:var(--muted); font-size:12px; font-weight:600; }
    .lg-total > span b { color:var(--ink); font-weight:700; }
    .lg-total > b { font-size:17px; font-weight:800; }

    /* Buttons */
    .lg-cta, .lg-ghost, .lg-primary, .lg-group { display:flex; align-items:center; justify-content:center; gap:8px; border-radius:999px; font-weight:700; text-decoration:none; cursor:pointer; transition:background .2s, transform .15s; }
    .lg-cta { width:100%; height:42px; border:0; background:var(--blue); color:#fff; font-size:12.5px; }
    .lg-cta:hover:not(:disabled), .lg-primary:hover { background:var(--blue-2); }
    .lg-cta:active:not(:disabled), .lg-ghost:active, .lg-primary:active { transform:scale(.98); }
    .lg-cta:disabled { background:var(--bg); color:var(--muted); cursor:not-allowed; }
    .lg-cta.is-busy:disabled { background:var(--blue); color:#fff; }
    .lg-cta.is-busy::before { content:""; width:17px; height:17px; border:2.5px solid rgba(255,255,255,.4); border-top-color:#fff; border-radius:50%; animation:lg-spin .7s linear infinite; }
    .lg-ghost, .lg-primary { flex:1; height:40px; font-size:12px; }
    .lg-ghost { border:1px solid var(--line); background:var(--surface); color:var(--ink); }
    .lg-ghost:hover { border-color:var(--accent); color:var(--accent); }
    .lg-primary { background:var(--blue); color:#fff; }
    .lg-group { height:40px; margin-top:8px; background:var(--peach); color:var(--brown); font-size:12px; }
    .lg-group:hover { background:var(--peach-2); }
    .lg-pair { display:flex; gap:8px; }

    /* Receipt */
    .lg-success { display:grid; place-items:center; width:38px; height:38px; flex-shrink:0; border-radius:50%; background:var(--mint-t); color:var(--mint); }
    .lg-acc { overflow:hidden; border:1px solid var(--line); border-radius:16px; }
    .lg-acc + .lg-acc { margin-top:8px; }
    .lg-acc-head { display:flex; align-items:center; justify-content:space-between; padding:7px 7px 7px 14px; background:var(--bg); }
    .lg-acc-head span { color:var(--muted); font-size:11px; font-weight:700; }
    .lg-acc-head button { height:32px; padding:0 13px; border:0; border-radius:999px; background:var(--blue-t); color:var(--accent); font-size:11px; font-weight:700; cursor:pointer; }
    .lg-acc pre { max-height:160px; margin:0; padding:11px 14px; overflow:auto; color:var(--ink); font-family:ui-monospace,SFMono-Regular,Menlo,monospace; font-size:11.5px; line-height:1.55; white-space:pre-wrap; word-break:break-all; }
    .lg-file { padding:22px 16px 16px; border-radius:18px; background:var(--bg); text-align:center; }
    .lg-file b { display:block; font-size:12.5px; font-weight:700; }
    .lg-file p { margin:4px 0 16px; color:var(--muted); font-size:11.5px; }

    .lg.lg-toast { position:fixed; left:50%; bottom:calc(var(--tabbar) + 24px + env(safe-area-inset-bottom, 0px)); z-index:210; width:max-content; max-width:calc(100% - 32px); padding:12px 18px; border-radius:999px; background:var(--night-2); color:#fff; font-size:12px; font-weight:600; transform:translateX(-50%); animation:lg-fade .2s ease-out; }
    .lg.lg-toast.is-error { background:#b91c1c; }

    @keyframes lg-fade { from { opacity:0; } }
    @keyframes lg-up   { from { transform:translateY(100%); } }
    @keyframes lg-pop  { from { opacity:0; transform:translateY(12px) scale(.97); } }
    @keyframes lg-spin { to { transform:rotate(360deg); } }

    /* Very small phones */
    @media (max-width:374px) {
        .lg-item { padding:9px 10px; gap:0 9px; }
        .lg-item + .lg-item::before { left:53px; }
        .lg-buy { min-width:0; padding:0 11px; }
        .lg-deliv span { gap:5px; font-size:11px; }
    }
</style>

<div class="lg">
    @include('partials.banners', ['class' => 'mb-4'])

    <div class="lg-shop {{ count($groups) > 1 ? '' : 'is-single' }}">
        <div class="lg-top">
            <svg class="app-bars" viewBox="0 0 120 100" aria-hidden="true"><rect x="0" y="58" width="24" height="60" rx="12"/><rect x="32" y="36" width="24" height="80" rx="12"/><rect x="64" y="10" width="24" height="110" rx="12"/><circle class="app-bars-dot" cx="108" cy="8" r="17"/></svg>
            <h2>{{ __('Ready-made accounts, delivered the instant you buy.') }}</h2>
            <div class="lg-search">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/></svg>
                <input id="product-search" type="search" autocomplete="off" aria-label="{{ __('Search products') }}" placeholder="{{ __('Search :n products…', ['n' => number_format($productCount)]) }}">
            </div>
            @if (Route::has('seller.index'))<a href="{{ route('seller.index') }}" class="lg-top-link">{{ __('Sell your own') }}</a>@endif
        </div>

        {{-- Category filter --}}
        @if (count($groups) > 1)
            <div class="lg-cats" role="group" aria-label="{{ __('Categories') }}">
                <button type="button" class="lg-cat" data-cat="" aria-pressed="true">
                    <span class="lg-cat-name">{{ __('All') }}</span>
                    <small>{{ number_format($productCount) }}</small>
                </button>
                @foreach ($groups as $g)
                    <button type="button" class="lg-cat" data-cat="{{ $loop->index }}" aria-pressed="false">
                        <span class="lg-cat-ico">@include('partials.brand-icon', ['icon' => $g['icon'] ?? '', 'class' => 'h-4 w-4'])</span>
                        <span class="lg-cat-name">{{ $g['name'] }}</span>
                        <small>{{ count($g['products']) }}</small>
                    </button>
                @endforeach
            </div>
        @endif

        {{-- Products --}}
        <div id="product-list" class="lg-list {{ count($groups) > 1 ? '' : 'is-alone' }}">
            @forelse ($groups as $g)
                <section data-group="{{ $loop->index }}" id="cat-{{ Str::slug($g['name']) }}" class="lg-section">
                    <div class="lg-head">
                        <span class="lg-head-ico">@include('partials.brand-icon', ['icon' => $g['icon'] ?? '', 'class' => 'h-4 w-4'])</span>
                        <h3>{{ $g['name'] }}</h3>
                        <span class="lg-count">{{ count($g['products']) }}</span>
                    </div>

                    @foreach ($g['products'] as $p)
                        @php
                            $pre  = $p['pre_order'] && $p['stock'] === 0;
                            $out  = ! $p['pre_order'] && $p['stock'] === 0;
                        @endphp
                        <article class="lg-item {{ $out ? 'is-out' : '' }}" data-name="{{ Str::lower($p['name']) }}">
                            <span class="lg-thumb">
                                @if (! empty($p['image']))
                                    <img class="lg-pic" src="{{ $p['image'] }}" alt="" loading="lazy">
                                @else
                                    @include('partials.brand-icon', ['icon' => $p['icon'] ?? '', 'class' => 'h-5 w-5'])
                                @endif
                            </span>

                            <div class="lg-info">
                                <p class="lg-name">{{ $p['name'] }}</p>
                                <div class="lg-meta">
                                    <span class="lg-price lg-num">{{ $p['price']['formatted'] }}</span>
                                    @if (! $pre && ! $out)
                                        <span class="lg-pill in"><i></i>{{ number_format($p['stock']) }} {{ __('in stock') }}</span>
                                    @endif
                                    @if ($p['flag'] || $p['country'])
                                        <span class="lg-country">
                                            @if ($p['flag'])<img src="https://flagcdn.com/w40/{{ $p['flag'] }}.png" alt="" loading="lazy">@endif
                                            {{ $p['country'] }}
                                        </span>
                                    @endif
                                    @if ($pBulk = $p['bulk'] ?? [])
                                        <span class="lg-off">{{ $pBulk[0]['min'] }}+ {{ __('at') }} {{ $pBulk[0]['price']['formatted'] }} {{ __('each') }}</span>
                                    @endif
                                </div>
                            </div>

                            <button type="button" class="lg-buy {{ $pre ? 'is-pre' : '' }}" data-buy="{{ $p['slug'] }}" aria-label="{{ $pre ? __('Pre-order') : ($out ? __('Sold out') : __('Buy')) }}: {{ $p['name'] }}" @disabled($out)>
                                {{ $pre ? __('Pre-order') : ($out ? __('Sold out') : __('Buy')) }}
                            </button>
                        </article>
                    @endforeach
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
</div>

{{-- ═══════════════ Buy modal ═══════════════ --}}
<div id="modal" class="lg lg-modal" hidden>
    <div class="lg-scrim" id="modal-scrim"></div>
    <div class="lg-sheet" role="dialog" aria-modal="true" aria-labelledby="m-name">
        <div class="lg-sheet-head">
            <span id="m-flag" class="lg-sheet-ico"></span>
            <div style="min-width:0;flex:1">
                <h3 id="m-name"></h3>
                <p><span id="m-price" class="lg-chip-price lg-num"></span><span id="m-stock" class="lg-pill in"></span><span id="m-seller" class="lg-by"></span></p>
                <a id="m-ask" class="lg-ask" href="#" hidden>{{ __('Ask the seller') }}</a>
            </div>
            <button type="button" id="m-close" class="lg-close" aria-label="{{ __('Close') }}">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <div class="lg-sheet-body">
            <p id="m-instructions" class="lg-note" hidden></p>
            <div id="m-levels" class="lg-levels" role="group" aria-label="{{ __('Bulk prices') }}" hidden></div>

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
            <p id="m-hint" class="lg-hint" role="status" hidden></p>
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
                <a id="pk-ask" class="lg-ask" href="#" hidden>{{ __('Ask the seller') }}</a>
                <p class="lg-sheet-sub">{{ __('Open a profile to preview it, then tick the ones you want.') }}</p>
            </div>
            <button type="button" id="pk-close" class="lg-close" aria-label="{{ __('Close') }}">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <div class="lg-sheet-body">
            <div id="pk-list" class="lg-rows"></div>
        </div>

        <div class="lg-sheet-foot">
            <div id="pk-levels" class="lg-levels is-foot" role="group" aria-label="{{ __('Bulk prices') }}" hidden></div>
            <p id="pk-hint" class="lg-hint" role="status" hidden></p>
            <div class="lg-total"><span><b id="pk-count">0</b> {{ __('selected') }} <span id="pk-max"></span></span><b id="pk-total" class="lg-num"></b></div>
            <div class="lg-deliv is-foot">
                <label>
                    <input type="radio" name="pk-delivery" value="screen" checked>
                    <span>{{ __('On screen') }}</span>
                </label>
                <label>
                    <input type="radio" name="pk-delivery" value="file">
                    <span>{{ __('Download') }}</span>
                </label>
            </div>
            <p id="pk-error" class="lg-error is-foot" hidden></p>
            <button type="button" id="pk-buy" class="lg-cta" disabled>{{ __('Select accounts') }}</button>
        </div>
    </div>
</div>

{{-- ═══════════════ Receipt ═══════════════ --}}
<div id="receipt" class="lg lg-modal" hidden>
    <div class="lg-scrim" id="receipt-scrim"></div>
    <div class="lg-sheet is-wide" role="dialog" aria-modal="true" aria-labelledby="r-title">
        <div class="lg-sheet-head" style="align-items:center">
            <span class="lg-success">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
            </span>
            <div style="min-width:0;flex:1">
                <h3 id="r-title">{{ __('Order delivered') }}</h3>
                <p id="r-sub" class="lg-sheet-sub"></p>
            </div>
            <button type="button" id="r-close" class="lg-close" aria-label="{{ __('Close') }}">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <div class="lg-sheet-body">
            <p id="r-care" class="lg-care" style="margin:0 0 12px" hidden><span></span> <a href="{{ Route::has('seller.reports') ? route('seller.reports') : '#' }}">{{ __('Report a problem') }}</a> <span id="r-ask" hidden>{{ __('or') }} <a href="#">{{ __('message the seller') }}</a></span></p>
            <div id="r-items"></div>
            <div id="r-file" class="lg-file" hidden>
                <b>{{ __('Your accounts are ready') }}</b>
                <p>{{ __('Kept in your orders — download again anytime.') }}</p>
                <div class="lg-pair">
                    <a id="r-download" href="#" class="lg-ghost">{{ __('.txt file') }}</a>
                    <a id="r-download-pdf" href="#" class="lg-primary">{{ __('PDF') }}</a>
                </div>
            </div>
        </div>

        <div class="lg-sheet-foot">
            <div class="lg-pair">
                <button type="button" id="r-copy-all" class="lg-ghost">{{ __('Copy all') }}</button>
                <a id="r-orders" href="{{ Route::has('orders.index') ? route('orders.index', ['tab' => 'accounts']) : '#' }}" class="lg-primary">{{ __('My orders') }}</a>
            </div>
            @if ($mGroupUrl !== '')
                <a href="{{ $mGroupUrl }}" target="_blank" rel="noopener" class="lg-group">{{ $mGroupLabel }}</a>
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
            chat:     @json(Route::has('chats.index') ? url('/chats/product') : null),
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
    // Bulk prices: [{ min, price: { amount, formatted } }], smallest quantity first.
    // The whole order gets the price of the highest level it reaches.
    const levelOf = (p, n) => (p.bulk || []).reduce((best, l) => (n >= l.min && l.price.amount < best.price.amount ? l : best), { min: 1, price: p.price });
    const unitOf  = (p, n) => levelOf(p, n).price.amount;
    // Keeps the same number of decimals as the listed price.
    const money  = (p, n) => p.price.formatted.replace(/\d[\d.,]*/, (m) => {
        const d = (m.match(/\.(\d{1,2})$/) || ['', ''])[1].length;
        return (unitOf(p, n) * n).toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: Math.max(d, 2) });
    });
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
    const priceOf = (p, n) => Math.round(unitOf(p, n) * n * 100) / 100;

    // "Ask the seller" is shown only on products from a seller.
    function askLink(box, link, p) {
        const on = !!(cfg.routes.chat && p && p.seller);
        show(box, on);
        if (on) link.href = cfg.routes.chat + '/' + encodeURIComponent(p.slug);
    }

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

    /* ── Bulk prices (shared by modal + picker) ─────────────────── */
    function drawLevels(prefix, p, n, pick) {
        const box = $(prefix + '-levels'), hint = $(prefix + '-hint'), top = ceilingOf(p);
        const levels = (p.bulk || []).filter((l) => l.min <= top);     // only what this order can reach
        show(box, levels.length > 0);
        if (!levels.length) return show(hint, false);

        const now = levelOf(p, n), next = levels.find((l) => l.min > n && l.price.amount < now.price.amount);
        box.replaceChildren(...[{ min: 1, price: p.price }, ...levels].map((l) => {
            const b = el('button', 'lg-level' + (l.min === now.min ? ' is-on' : ''));
            b.type = 'button'; b.disabled = !pick;
            b.append(el('small', null, l.min === 1 ? '1 to ' + (levels[0].min - 1) : l.min + ' or more'), el('b', 'lg-num', l.price.formatted));
            if (pick) b.addEventListener('click', () => pick(l.min));
            return b;
        }));

        const saved = (p.price.amount - now.price.amount) * n;
        const parts = [];
        if (saved > 0) parts.push('You save ' + p.price.formatted.replace(/\d[\d.,]*/, saved.toLocaleString('en-US', { maximumFractionDigits: 2 })) + '.');
        if (n > 0 && next) parts.push('Add ' + (next.min - n) + ' more to pay ' + next.price.formatted + ' each.');
        hint.textContent = parts.join(' ');
        show(hint, parts.length > 0);
    }

    /* ── Search + category filter ───────────────────────────────── */
    const search = $('product-search');
    const cats   = document.querySelectorAll('.lg-cat');
    let cat = '';
    function filter() {
        const q = search.value.trim().toLowerCase();
        let total = 0;
        document.querySelectorAll('#product-list [data-group]').forEach((section) => {
            let shown = 0;
            section.querySelectorAll('article[data-name]').forEach((card) => {
                const on = (!cat || section.dataset.group === cat) && (!q || card.dataset.name.includes(q));
                card.style.display = on ? '' : 'none';
                if (on) shown++;
            });
            section.style.display = shown ? '' : 'none';
            total += shown;
        });
        show($('no-match'), total === 0 && bySlug.size > 0);
    }
    function pickCat(value) {
        cat = value;
        cats.forEach((c) => c.setAttribute('aria-pressed', c.dataset.cat === value ? 'true' : 'false'));
    }
    search.addEventListener('input', () => { pickCat(''); filter(); });   // a search always looks through everything
    cats.forEach((c) => c.addEventListener('click', () => {
        search.value = '';
        pickCat(c.dataset.cat);
        filter();
        const list = $('product-list');
        if (list.getBoundingClientRect().top < 104) list.scrollIntoView({ block: 'start' });
    }));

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
        box.dataset.slug = product.slug;
        let res;
        try { res = await api(cfg.routes.items + '/' + encodeURIComponent(product.slug) + '/list'); }
        catch (e) { if (box.dataset.slug === product.slug) box.innerHTML = '<p class="lg-info-msg bad">Could not load accounts.</p>'; return; }
        if (box.dataset.slug !== product.slug) return;   // another product was opened meanwhile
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

        $('m-seller').textContent = p.seller ? 'Sold by ' + p.seller : '';
        askLink($('m-ask'), $('m-ask'), p);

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
            if ($('m-qty').value !== '') $('m-qty').value = q;   // let the box be empty while typing
            btn.disabled = buying || c < 1;
            btn.textContent = current.pre_order && current.stock === 0 ? 'Pre-order ' + q : 'Buy ' + q + (q > 1 ? ' accounts' : ' account');
        }
        if (buying) btn.textContent = 'Processing…';
        $('m-total').textContent = money(current, q);
        $('m-price').textContent = levelOf(current, q).price.formatted + ' each';
        drawLevels('m', current, q, buyMode === 'quantity' && !buying ? (n) => { $('m-qty').value = n; recalc(); } : null);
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
    $('m-qty').addEventListener('blur', () => { if ($('m-qty').value === '') { $('m-qty').value = 1; recalc(); } });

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
        openReceipt(res.body.data, delivery, current);
    });

    /* ── Preview picker ─────────────────────────────────────────── */
    let pkProduct = null;
    const pkSelected = new Set();
    let pkBuying = false;

    function refreshPicker() {
        const n = pkSelected.size;
        $('pk-count').textContent = n;
        $('pk-total').textContent = pkProduct ? money(pkProduct, n) : '';
        if (pkProduct) drawLevels('pk', pkProduct, n, null);
        $('pk-buy').disabled = n === 0 || pkBuying;
        $('pk-buy').textContent = pkBuying ? 'Processing…' : (n === 0 ? 'Select accounts' : 'Buy ' + n + (n > 1 ? ' accounts' : ' account'));
    }

    function openPicker(product) {
        pkProduct = product;
        pkSelected.clear();
        $('pk-name').textContent = product.name + (product.seller ? ' (sold by ' + product.seller + ')' : '');
        askLink($('pk-ask'), $('pk-ask'), product);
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
        openReceipt(res.body.data, delivery, pkProduct);
    });

    /* ── Receipt ────────────────────────────────────────────────── */
    let receiptItems = [];

    function openReceipt(data, delivery, product) {
        receiptItems = data.items || [];
        $('r-sub').textContent = data.quantity + ' × ' + (data.product || 'Accounts') + ' · ' + data.total.formatted;
        const list = $('r-items');
        list.replaceChildren();
        show($('r-care'), !!data.seller);
        askLink($('r-ask'), $('r-ask').querySelector('a'), product);
        if (data.seller) $('r-care').querySelector('span').textContent = 'Sold by ' + data.seller.name + '. Check it now: you have ' + data.seller.days + (data.seller.days === 1 ? ' day' : ' days') + ' to report a problem and ask for your money back.';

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