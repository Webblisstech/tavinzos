@extends('layouts.app')

@section('title', __('SMS Service'))

@php
    $popular = ['WhatsApp', 'Facebook', 'Telegram', 'TikTok', 'Instagram', 'Google', 'Signal', 'Tinder', 'Fiverr'];
    $countryCount = is_countable($countries) ? count($countries) : 0;
@endphp



@section('content')
{{-- Styles live here (not a stack) so they load whatever the layout supports. --}}
<style>
    /* ── Self-contained styles: no Tailwind rebuild needed ───────────── */
    .sms { --navy:#3b78f0; --navy-2:#2f66d6; --gold:#e3a94b; --ink:#0f172a; --muted:#64748b;
           --line:#e6e8ef; --soft:#f5f6fa; --card:#fff; --green:#2f855a; --title:#14352a; --red:#c2410c; }
    .dark .sms { --ink:#e8eaf2; --muted:#9aa3b8; --line:#262c40; --soft:#141a2b; --card:#0e1322;
                 --title:#e8eaf2; --green:#4ade80; }
    .sms[hidden], .sms [hidden] { display:none !important; }
    .sms-block[hidden] + .sms-block { margin-top:0; padding-top:0; border-top:0; }
    .sms, .sms * { box-sizing:border-box; }

    .sms-title { margin:0; font-size:23.5px; font-weight:800; letter-spacing:-.03em; color:var(--title); }
    .sms-sub   { margin:6px 0 0; font-size:11.5px; color:var(--muted); }
    .sms-help  { display:inline-flex; align-items:center; gap:6px; margin-top:10px; font-size:11.5px;
                 font-weight:600; color:var(--green); text-decoration:none; }
    .sms-help:hover { text-decoration:underline; }
    .sms-head-row { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-top:20px; flex-wrap:wrap; }
    .sms-btn-outline { display:inline-flex; align-items:center; height:42px; padding:0 18px; border:1.5px solid var(--line);
                       border-radius:999px; font-size:11.5px; font-weight:600; color:var(--ink); text-decoration:none;
                       background:var(--card); transition:background .15s; }
    .sms-btn-outline:hover { background:var(--soft); }
    .sms-balance { display:inline-flex; align-items:center; gap:12px; height:46px; padding:0 18px 0 5px; border-radius:999px;
                   background:var(--navy); color:#fff; font-weight:700; font-size:12.5px; text-decoration:none;
                   box-shadow:0 12px 28px -10px rgba(27,37,81,.55); }
    .sms-balance-ico { display:grid; place-items:center; width:35px; height:35px; border-radius:999px; background:rgba(255,255,255,.14); }

    .sms-grid { display:grid; gap:14px; grid-template-columns:minmax(0,1fr); }

    .sms-eyebrow { margin:0 0 10px; font-size:10px; font-weight:700; letter-spacing:.16em; color:var(--muted); text-transform:uppercase; }

    /* Step 1 — where */
    .sms-where { display:grid; grid-template-columns:1fr 1fr; gap:6px; padding:6px; border:1.5px solid var(--line);
                 border-radius:20px; background:var(--card); margin-bottom:14px; }
    .sms-where-opt { display:flex; align-items:center; justify-content:center; gap:12px; min-height:52px; padding:8px 12px;
                     border:0; border-radius:15px; background:transparent; color:var(--ink); cursor:pointer; text-align:left;
                     transition:background .2s, color .2s, box-shadow .2s; }
    .sms-where-opt b { display:block; font-size:11.5px; font-weight:700; }
    .sms-where-opt small { display:block; margin-top:2px; font-size:10px; color:var(--muted); }
    .sms-where-opt.is-active { background:var(--navy); color:#fff; box-shadow:0 14px 30px -14px rgba(27,37,81,.7); }
    .sms-where-opt.is-active small { color:rgba(255,255,255,.75); }
    .sms-where-ico { display:grid; place-items:center; width:34px; height:34px; flex-shrink:0; border-radius:999px; overflow:hidden; }
    .sms-where-ico img { width:100%; height:100%; object-fit:cover; border:3px solid #fff; border-radius:999px; }
    .sms-where-opt:not(.is-active) .sms-where-ico { color:var(--muted); }
    @media (max-width:420px) { .sms-where-ico { width:36px; height:36px; } .sms-where-opt b { font-size:11px; } }

    /* Cards */
    .sms-card { border:1px solid var(--line); border-radius:22px; background:var(--card); padding:16px; }
    @media (min-width:640px) { .sms-card { padding:22px; } }
    .sms-step-head { display:flex; align-items:center; gap:14px; margin-bottom:14px; }
    .sms-step-head h3 { margin:0; font-size:15px; font-weight:800; letter-spacing:-.02em; color:var(--ink); }
    .sms-num { display:grid; place-items:center; width:28px; height:28px; flex-shrink:0; border-radius:999px;
               background:var(--navy); color:#fff; font-weight:700; font-size:11.5px; }
    .sms-block + .sms-block { margin-top:26px; padding-top:22px; border-top:1.5px dashed var(--line); }

    .sms-alert { margin-bottom:16px; padding:12px 14px; border-radius:16px; font-size:10px; font-weight:500;
                 background:#fff4ed; color:var(--red); border:1px solid #fed7aa; }
    .dark .sms-alert { background:rgba(194,65,12,.12); border-color:rgba(194,65,12,.3); color:#fdba74; }

    /* Chips */
    .sms-chips { display:flex; gap:8px; overflow-x:auto; scroll-snap-type:x proximity; scrollbar-width:none;
                 margin:0 -16px; padding:2px 16px 4px; }
    .sms-chips::-webkit-scrollbar { display:none; }
    .sms-chips .sms-chip { flex-shrink:0; scroll-snap-align:start; }
    @media (min-width:640px) { .sms-chips { flex-wrap:wrap; overflow:visible; margin:0; padding:0; } }
    .sms-chip { display:inline-flex; align-items:center; gap:10px; height:36px; padding:0 12px 0 3px; border:1.5px solid var(--line);
                border-radius:999px; background:var(--card); color:var(--ink); font-size:11px; font-weight:600; cursor:pointer;
                transition:border-color .15s, background .15s, transform .1s; }
    .sms-chip:hover { border-color:#c7cbe0; }
    .sms-chip:active { transform:scale(.97); }
    .sms-chip.is-active { border-color:var(--navy); background:#eef0fa; }
    .dark .sms-chip.is-active { background:rgba(99,112,190,.18); border-color:#6370be; }
    .sms-chip-ico { display:grid; place-items:center; width:28px; height:28px; border-radius:999px; background:var(--soft); overflow:hidden; }
    .sms-chip-ico svg, .sms-chip-ico img { width:15px; height:15px; object-fit:contain; }
    .sms-ico-letter { display:grid; place-items:center; width:100%; height:100%; font-size:10px; font-weight:800; color:var(--muted); }
    .sms-ico-letter[hidden] { display:none !important; }
    .sms-note { margin:14px 0 0; font-size:10.5px; color:var(--muted); }

    /* Search */
    .sms-search { position:relative; margin-top:14px; }
    .sms-search-field { display:flex; align-items:center; gap:12px; height:48px; padding:0 14px; border:1.5px solid var(--line);
                        border-radius:20px; background:var(--card); transition:border-color .15s, box-shadow .15s; }
    .sms-search-field:focus-within { border-color:var(--navy); box-shadow:0 0 0 4px rgba(27,37,81,.08); }
    .sms-search-field input { flex:1; min-width:0; height:100%; border:0; outline:0; background:transparent; padding:0;
                              font-size:16px; font-weight:500; color:var(--ink); box-shadow:none !important; }
    .sms-search-field input::placeholder { color:#a0a7b8; font-weight:400; }
    .sms-search-field input:disabled { cursor:not-allowed; }
    .sms-search-field .sms-ico { color:var(--muted); flex-shrink:0; }
    .sms-clear { display:grid; place-items:center; width:30px; height:30px; border:0; border-radius:999px; background:var(--soft);
                 color:var(--muted); cursor:pointer; flex-shrink:0; }
    .sms-results { position:absolute; left:0; right:0; top:calc(100% + 6px); z-index:40; max-height:320px; overflow-y:auto;
                   margin:0; padding:6px; list-style:none; border:1.5px solid var(--line); border-radius:18px; background:var(--card);
                   box-shadow:0 24px 48px -16px rgba(15,23,42,.25); }
    .sms-result { display:flex; align-items:center; gap:12px; padding:10px 12px; border-radius:12px; font-size:11px;
                  color:var(--ink); cursor:pointer; }
    .sms-result:hover, .sms-result.is-active { background:var(--soft); }
    .sms-result .sms-name { flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-weight:600; }
    .sms-result .sms-price { flex-shrink:0; font-family:ui-monospace,SFMono-Regular,Menlo,monospace; font-size:10px; color:var(--muted); }
    .sms-results-empty { padding:18px; text-align:center; font-size:10px; color:var(--muted); }
    .sms-avatar { display:grid; place-items:center; width:30px; height:30px; flex-shrink:0; border-radius:999px; background:var(--soft);
                  font-size:10px; font-weight:700; color:var(--muted); overflow:hidden; }
    .sms-avatar svg, .sms-avatar img { width:18px; height:18px; }
    .sms-flag { width:24px; height:18px; flex-shrink:0; border-radius:3px; object-fit:cover; box-shadow:0 0 0 1px rgba(15,23,42,.08); }

    /* Price tiers */
    .sms-tiers { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:10px;
                 max-height:420px; overflow-y:auto; padding:8px 7px 14px; margin:0 -7px; scrollbar-width:thin; }
    @media (min-width:640px) { .sms-tiers { grid-template-columns:repeat(auto-fill, minmax(165px, 1fr)); } }
    @media (max-width:359px) { .sms-tiers { grid-template-columns:1fr; } }
    .sms-tier { position:relative; display:block; cursor:pointer; animation:sms-tier-in .35s cubic-bezier(.2,.7,.2,1) backwards; }
    .sms-tier input { position:absolute; opacity:0; pointer-events:none; }
    .sms-pill {
        position:relative; display:flex; flex-direction:column; gap:6px; height:100%; padding:12px 12px 11px;
        border:1.5px solid var(--line); border-radius:18px; background:var(--card);
        transition:border-color .2s, background .2s, box-shadow .2s, transform .15s;
    }
    .sms-tier:hover .sms-pill { border-color:#c9cee0; }
    .sms-tier:active .sms-pill { transform:scale(.98); }
    .sms-pill-top { display:flex; align-items:center; justify-content:space-between; gap:8px; }
    .sms-radio {
        display:grid; place-items:center; width:20px; height:20px; flex-shrink:0; border-radius:999px;
        border:2px solid #c9cee0; background:var(--card); transition:border-color .2s, background .2s;
    }
    .sms-radio svg { width:11px; height:11px; color:#fff; opacity:0; transform:scale(.4); transition:opacity .2s, transform .25s cubic-bezier(.3,1.6,.5,1); }
    .sms-tag { padding:3px 8px; border-radius:999px; font-size:10px; font-weight:800; letter-spacing:.04em; text-transform:uppercase;
               background:var(--soft); color:var(--muted); white-space:nowrap; }
    .sms-tag.is-best { background:#fff3e0; color:#b45309; }
    .dark .sms-tag.is-best { background:rgba(227,169,75,.16); color:#fbbf24; }
    .sms-pill-price { font-size:15.5px; font-weight:800; letter-spacing:-.02em; color:var(--ink); font-variant-numeric:tabular-nums; }
    .sms-pill-meta { display:flex; align-items:center; gap:6px; font-size:10px; color:var(--muted); }
    .sms-pill-meta i { width:6px; height:6px; border-radius:999px; background:#22c55e; flex-shrink:0; }
    .sms-pill-meta i.low { background:#f59e0b; }
    .sms-tier input:checked + .sms-pill {
        border-color:var(--navy); background:#f3f4fb;
        box-shadow:0 0 0 3px rgba(27,37,81,.08), 0 10px 22px -14px rgba(27,37,81,.5);
    }
    .dark .sms-tier input:checked + .sms-pill { background:rgba(99,112,190,.14); border-color:#6370be; box-shadow:0 0 0 3px rgba(99,112,190,.15); }
    .sms-tier input:checked + .sms-pill .sms-radio { border-color:var(--navy); background:var(--navy); }
    .dark .sms-tier input:checked + .sms-pill .sms-radio { border-color:#6370be; background:#6370be; }
    .sms-tier input:checked + .sms-pill .sms-radio svg { opacity:1; transform:none; }
    .sms-tier input:focus-visible + .sms-pill { outline:2px solid var(--navy); outline-offset:2px; }
    .sms-skel { height:96px; border-radius:18px; background:var(--soft); animation:sms-pulse 1.2s ease-in-out infinite; }
    @keyframes sms-tier-in { from { opacity:0; transform:translateY(8px); } to { opacity:1; transform:none; } }
    @keyframes sms-pulse { 50% { opacity:.5; } }

    .sms-error { margin-top:18px; padding:14px; border-radius:18px; text-align:center; font-size:10px; font-weight:500;
                 background:#fff4ed; color:var(--red); border:1px solid #fed7aa; }
    .dark .sms-error { background:rgba(194,65,12,.12); border-color:rgba(194,65,12,.3); color:#fdba74; }
    .sms-error a { display:inline-block; margin-top:8px; padding:8px 16px; border-radius:999px; background:var(--navy); color:#fff;
                   font-size:10px; font-weight:700; text-decoration:none; }

    .sms-cta { display:flex; align-items:center; justify-content:center; gap:10px; width:100%; height:48px; margin-top:18px; border:0;
               border-radius:999px; background:var(--navy); color:#fff; font-size:13px; font-weight:700; cursor:pointer;
               transition:background .15s, transform .1s; }
    .sms-cta:hover:not(:disabled) { background:var(--navy-2); }
    .sms-cta:active:not(:disabled) { transform:scale(.99); }
    .sms-cta:disabled { background:#a2a8ba; cursor:not-allowed; }
    .dark .sms-cta:disabled { background:#2a3047; color:#8a92a8; }
    .sms-cta.is-busy { opacity:.75; cursor:progress; }

    /* My numbers */
    .sms-side { display:grid; gap:14px; }
    @media (min-width:1024px) { .sms-side { grid-template-columns:minmax(0,3fr) minmax(0,2fr); align-items:start; } }
    .sms-side-head { display:flex; align-items:center; justify-content:space-between; gap:12px; }
    .sms-side-head h3 { margin:0; font-size:17px; font-weight:800; letter-spacing:-.02em; color:var(--ink); }
    .sms-side-head span { font-size:11px; color:var(--muted); }
    .sms-empty { padding:34px 10px 14px; text-align:center; }
    .sms-empty p { margin:10px 0 0; font-size:10.5px; color:var(--muted); }
    .sms-stack { display:grid; gap:12px; margin-top:16px; max-height:62vh; overflow-y:auto; padding-right:2px; }
    .sms-order { border:1.5px solid var(--line); border-radius:20px; padding:14px; }
    .sms-order-head { display:flex; align-items:center; justify-content:space-between; gap:8px; }
    .sms-order-who { display:flex; align-items:center; gap:8px; min-width:0; font-size:11px; font-weight:700; color:var(--ink); }
    .sms-order-who span:last-child { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .sms-badge { flex-shrink:0; padding:3px 10px; border-radius:999px; font-size:10px; font-weight:700; }
    .sms-badge.waiting   { background:#fef3c7; color:#92400e; }
    .sms-badge.completed { background:#d1fae5; color:#065f46; }
    .sms-badge.cancelled { background:var(--soft); color:var(--muted); }
    .sms-box { display:flex; align-items:center; justify-content:space-between; gap:8px; margin-top:10px; padding:10px 12px;
               border-radius:14px; background:var(--soft); }
    .sms-box .sms-mono { font-family:ui-monospace,SFMono-Regular,Menlo,monospace; font-size:11.5px; color:var(--ink);
                         overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .sms-code { margin-top:10px; padding:10px 12px; border-radius:14px; border:2px solid var(--navy); background:#eef0fa; }
    .dark .sms-code { background:rgba(99,112,190,.15); border-color:#6370be; }
    .sms-code p { margin:0; font-size:10px; font-weight:700; letter-spacing:.12em; color:var(--navy); }
    .dark .sms-code p { color:#a5b0f0; }
    .sms-code .sms-mono { font-size:17px; letter-spacing:.14em; font-weight:700; }
    .sms-copy { display:grid; place-items:center; width:32px; height:32px; flex-shrink:0; border:0; border-radius:10px;
                background:transparent; color:var(--muted); cursor:pointer; }
    .sms-copy:hover { background:rgba(15,23,42,.06); }
    .sms-meta { display:flex; justify-content:space-between; margin-top:10px; font-family:ui-monospace,SFMono-Regular,Menlo,monospace;
                font-size:10px; color:var(--muted); }
    .sms-cancel { width:100%; height:42px; margin-top:10px; border:1.5px solid var(--line); border-radius:999px; background:var(--card);
                  color:var(--ink); font-size:10.5px; font-weight:600; cursor:pointer; transition:background .15s; }
    .sms-cancel:hover:not(:disabled) { background:var(--soft); }
    .sms-cancel:disabled { opacity:.5; cursor:not-allowed; }
    .sms-cancel.is-claim { border-color:var(--navy); background:var(--navy); color:#fff; }
    .sms-order-note { margin:6px 0 0; text-align:center; font-size:10px; color:var(--muted); }
    .sms-more { display:flex; align-items:center; justify-content:center; height:42px; margin-top:14px; border:1.5px solid var(--line);
                border-radius:999px; font-size:10px; font-weight:600; color:var(--ink); text-decoration:none; }
    .sms-more:hover { background:var(--soft); }

    /* How-to */
    .sms-video { margin:16px -22px 0; aspect-ratio:16/9; background:var(--soft); }
    @media (min-width:640px) { .sms-video { margin:16px -26px 0; } }
    .sms-video iframe { width:100%; height:100%; border:0; display:block; }
    .sms-steps { margin:18px 0 0; padding:0; list-style:none; display:grid; gap:10px; }
    .sms-steps li { display:flex; gap:10px; font-size:10.5px; color:var(--muted); }
    .sms-steps li span:first-child { display:grid; place-items:center; width:22px; height:22px; flex-shrink:0; border-radius:999px;
                                     background:var(--soft); font-size:10px; font-weight:700; color:var(--ink); }

    /* Confirm modal */
    .sms-modal { position:fixed; inset:0; z-index:200; display:flex; align-items:center; justify-content:center; padding:20px; }
    .sms-modal-scrim { position:absolute; inset:0; background:rgba(10,14,30,.55); backdrop-filter:blur(4px); animation:sms-fade .2s ease-out; }
    .sms-modal-card { position:relative; width:100%; max-width:400px; max-height:calc(100dvh - 40px); overflow-y:auto; padding:24px;
                      border-radius:26px; background:var(--card); box-shadow:0 30px 70px -20px rgba(0,0,0,.45);
                      animation:sms-pop .32s cubic-bezier(.2,.9,.3,1.2); }
    @keyframes sms-fade { from { opacity:0; } }
    @keyframes sms-pop  { from { opacity:0; transform:translateY(12px) scale(.94); } }
    .sms-modal-card h3 { margin:0; font-size:15.5px; font-weight:800; color:var(--ink); }
    .sms-modal-card > p { margin:4px 0 0; font-size:10.5px; color:var(--muted); }
    .sms-summary { margin-top:18px; padding:16px; border:1.5px solid var(--line); border-radius:20px; display:grid; gap:10px; }
    .sms-summary div { display:flex; justify-content:space-between; gap:12px; font-size:11px; color:var(--muted); }
    .sms-summary b { color:var(--ink); font-weight:700; text-align:right; }
    .sms-summary .sms-total { padding-top:10px; border-top:1.5px solid var(--line); }
    .sms-summary .sms-total b { font-variant-numeric:tabular-nums; font-weight:800; font-size:14px; color:var(--navy); }
    .dark .sms-summary .sms-total b { color:#a5b0f0; }
    .sms-fine { margin:12px 0 0; font-size:10px; line-height:1.5; color:var(--muted); }
    .sms-modal-actions { display:flex; gap:10px; margin-top:20px; }
    .sms-modal-actions button { flex:1; height:46px; border-radius:999px; font-size:11.5px; font-weight:700; cursor:pointer; }
    .sms-btn-ghost { border:1.5px solid var(--line); background:var(--card); color:var(--ink); }
    .sms-btn-primary { border:0; background:var(--navy); color:#fff; }
    .sms-btn-primary:disabled { opacity:.6; cursor:progress; }

    .sms-toast { position:fixed; left:50%; bottom:110px; z-index:210; transform:translateX(-50%); max-width:calc(100% - 32px);
                 padding:12px 18px; border-radius:16px; background:#0f172a; color:#fff; font-size:10.5px; font-weight:600;
                 box-shadow:0 18px 40px -12px rgba(0,0,0,.4); }
    .sms-toast.is-error { background:var(--red); }

    /* ═════════ Colour theme: bold tinted cards ═════════ */
    .sms { --pink:#ea6fb4; --green:#57c25c; --blue:#3b78f0; --night:#121a2e; --coral:#ec5c3d; }

    /* Step 1 — two coloured tiles */
    .sms-where { gap:10px; padding:0; border:0; background:transparent; }
    .sms-where-opt {
        position:relative; justify-content:flex-start; gap:10px; min-height:74px; padding:14px; border-radius:20px;
        color:#fff; opacity:.55; filter:saturate(.75); transform:scale(.98);
        transition:opacity .25s, filter .25s, transform .3s cubic-bezier(.2,.7,.2,1), box-shadow .3s;
    }
    .sms-where-opt[data-tab="usa"]    { background:var(--blue); }
    .sms-where-opt[data-tab="global"] { background:var(--green); }
    .sms-where-opt small, .sms-where-opt.is-active small { color:rgba(255,255,255,.85); }
    .sms-where-opt b { font-size:12.5px; }
    .sms-where-opt:not(.is-active) .sms-where-ico { color:#fff; }
    .sms-where-ico { background:rgba(255,255,255,.2); }
    .sms-where-ico img { border:2px solid rgba(255,255,255,.9); }
    .sms-where-opt.is-active { opacity:1; filter:none; transform:none; }
    .sms-where-opt[data-tab="usa"].is-active    { background:var(--blue);  box-shadow:0 16px 30px -14px rgba(59,120,240,.8); }
    .sms-where-opt[data-tab="global"].is-active { background:var(--green); box-shadow:0 16px 30px -14px rgba(87,194,92,.8); }
    .sms-where-opt.is-active::after {   /* tick badge */
        content:""; position:absolute; top:10px; right:10px; width:20px; height:20px; border-radius:999px;
        background:#fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23111827' stroke-width='3.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m5 12.5 4.5 4.5L19 7.5'/%3E%3C/svg%3E") center/11px no-repeat;
        animation:sms-pop-in .35s cubic-bezier(.3,1.6,.5,1);
    }

    /* Step numbers + main button in the bright blue */
    .sms-num { box-shadow:0 8px 16px -8px rgba(59,120,240,.8); }
    .sms-cta:not(:disabled) { box-shadow:0 14px 28px -14px rgba(59,120,240,.85); }

    /* Price cards — each option its own colour */
    .sms-pill { border:0; color:#fff; padding:14px 13px 12px; min-height:108px; }
    .sms-tier.tone-0 { --tone:var(--pink); }
    .sms-tier.tone-1 { --tone:var(--green); }
    .sms-tier.tone-2 { --tone:var(--blue); }
    .sms-tier.tone-3 { --tone:var(--night); }
    .sms-tier.tone-4 { --tone:var(--coral); }
    .dark .sms-tier.tone-3 { --tone:#25304f; }
    .sms-tier .sms-pill { background:var(--tone, var(--blue)); }
    .sms-pill-price { color:#fff; font-size:19px; margin-top:4px; }
    .sms-pill-meta { color:rgba(255,255,255,.88); }
    .sms-pill-meta i { background:#fff; }
    .sms-pill-meta i.low { background:#fde68a; }
    .sms-tag, .sms-tag.is-best, .dark .sms-tag.is-best { background:rgba(255,255,255,.22); color:#fff; }
    .sms-radio { order:2; width:26px; height:26px; border:0; background:rgba(255,255,255,.22); color:var(--tone, var(--blue)); }
    .sms-pill-top .sms-tag { order:1; }
    .sms-radio svg { width:12px; height:12px; color:inherit; }
    .sms-tier:hover .sms-pill { filter:brightness(1.05); }

    .sms-tier input:checked + .sms-pill,
    .dark .sms-tier input:checked + .sms-pill {
        border-color:transparent; background:var(--tone, var(--blue)); transform:translateY(-2px);
        box-shadow:0 0 0 3px var(--card), 0 0 0 5.5px var(--tone, var(--blue)), 0 16px 28px -14px rgba(15,23,42,.55);
    }
    .sms-tier input:checked + .sms-pill .sms-radio,
    .dark .sms-tier input:checked + .sms-pill .sms-radio { background:#fff; border-color:#fff; }
    .sms-tier input:checked + .sms-pill .sms-radio svg { opacity:1; transform:none; }
    .sms-skel { height:108px; }

    /* Popular chips get a soft tint when picked */
    .sms-chip.is-active { border-color:var(--blue); background:rgba(59,120,240,.1); }
    .dark .sms-chip.is-active { background:rgba(59,120,240,.18); }

    /* Order cards: a coloured strip by status */
    .sms-order { position:relative; overflow:hidden; padding-left:18px; }
    .sms-order::before { content:""; position:absolute; left:0; top:0; bottom:0; width:5px; background:var(--blue); }
    .sms-order:has(.sms-badge.completed)::before { background:var(--green); }
    .sms-order:has(.sms-badge.cancelled)::before { background:#b8bfd0; }
    .sms-code { border-color:var(--blue); background:rgba(59,120,240,.08); }
    .sms-code p { color:var(--blue); }

    @keyframes sms-pop-in { from { transform:scale(0); } to { transform:scale(1); } }

    /* ═════ Responsive tuning ═════ */
    .sms { min-width:0; }
    .sms-name, .sms-where-opt b, .sms-where-opt small { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .sms-where-opt > span:last-child { min-width:0; }
    /* Small phones: location tiles stack icon over text so names never wrap */
    @media (max-width:374px) {
        .sms-where-opt { flex-direction:column; align-items:flex-start; gap:8px; min-height:0; padding:12px; }
        .sms-where-ico { width:30px; height:30px; }
        .sms-card { padding:14px; border-radius:18px; }
        .sms-chips { margin:0 -14px; padding:2px 14px 4px; }
        .sms-pill { padding:12px 11px 11px; min-height:96px; }
        .sms-pill-price { font-size:16px; }
        .sms-step-head h3 { font-size:14.5px; }
    }
    /* Tablets */
    @media (min-width:640px) and (max-width:1023px) {
        .sms-where-opt { min-height:70px; }
        .sms-tiers { grid-template-columns:repeat(3, minmax(0,1fr)); }
        .sms-side { grid-template-columns:repeat(2, minmax(0,1fr)); align-items:start; }
    }
    /* Desktop: price cards in tidy rows of four */
    @media (min-width:1024px) { .sms-tiers { grid-template-columns:repeat(4, minmax(0,1fr)); } }
    @media (min-width:1440px) { .sms-tiers { grid-template-columns:repeat(5, minmax(0,1fr)); } }
    /* Price cards: let the page scroll, never a cramped box inside the card */
    .sms-tiers { max-height:none; overflow:visible; }
    /* Search results never wider than the screen */
    .sms-results { max-width:100%; }
    @media (min-width:1024px) { .sms-results { max-height:380px; } }

    /* ═════ Overflow guard ═════ */
    .sms, .sms-grid, .sms-side { min-width:0; }
    .sms-grid > *, .sms-card, .sms-block, .sms-search, .sms-order { min-width:0; max-width:100%; }
    .sms-where-opt b { color:#fff; }
    .sms-step-head h3, .sms-side-head h3 { color:var(--ink); }
</style>
@include('partials.banners', ['class' => 'mb-4'])

<div class="sms">
<div class="sms-grid">

    {{-- ═══════════════ Order form ═══════════════ --}}
    <div>
        <p class="sms-eyebrow">{{ __('Step 1 · Choose where') }}</p>

        <div class="sms-where" role="tablist" aria-label="{{ __('Number pool') }}"
             @if (! ($usaEnabled && $globalEnabled)) style="grid-template-columns:1fr" @endif>
            @if ($usaEnabled)
                <button type="button" role="tab" class="sms-where-opt" data-tab="usa">
                    <span class="sms-where-ico"><img src="https://flagcdn.com/w80/us.png" alt=""></span>
                    <span><b>{{ __('United States') }}</b><small>{{ __('Fast US numbers') }}</small></span>
                </button>
            @endif
            @if ($globalEnabled)
                <button type="button" role="tab" class="sms-where-opt" data-tab="global">
                    <span class="sms-where-ico">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.7 3.8 5.7 3.8 9s-1.3 6.3-3.8 9c-2.5-2.7-3.8-5.7-3.8-9S9.5 5.7 12 3z"/></svg>
                    </span>
                    <span><b>{{ __('All Countries') }}</b><small>{{ __(':n countries', ['n' => number_format($countryCount)]) }}</small></span>
                </button>
            @endif
        </div>

        @if ($usaError)
            <p id="err-usa" class="sms-alert" hidden>{{ $usaError }}</p>
        @endif
        @if ($countryError)
            <p id="err-global" class="sms-alert" hidden>{{ $countryError }}</p>
        @endif

        <section class="sms-card">

            {{-- Country (All Countries only) --}}
            <div id="country-step" class="sms-block" hidden>
                <div class="sms-step-head">
                    <span class="sms-num">2</span>
                    <h3>{{ __('Choose the country') }}</h3>
                </div>
                <div class="sms-search">
                    <label for="country-search" class="sr-only">{{ __('Search countries') }}</label>
                    <div class="sms-search-field">
                        <span id="country-flag" class="sms-ico">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/></svg>
                        </span>
                        <input id="country-search" type="text" autocomplete="off" role="combobox" aria-controls="country-results"
                               placeholder="{{ __('Search :n countries', ['n' => number_format($countryCount)]) }}">
                    </div>
                    <ul id="country-results" class="sms-results" role="listbox" hidden></ul>
                </div>
            </div>

            {{-- Service --}}
            <div class="sms-block">
                <div class="sms-step-head">
                    <span class="sms-num" id="service-num">2</span>
                    <h3>{{ __('Choose the service') }}</h3>
                </div>

                <div class="sms-search">
                    <label for="service-search" class="sr-only">{{ __('Search services') }}</label>
                    <div class="sms-search-field">
                        <svg class="sms-ico" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/></svg>
                        <input id="service-search" type="text" autocomplete="off" role="combobox" aria-controls="service-results"
                               placeholder="{{ __('Search services') }}">
                        <button type="button" id="service-clear" class="sms-clear" aria-label="{{ __('Clear') }}" hidden>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                        </button>
                    </div>
                    <ul id="service-results" class="sms-results" role="listbox" hidden></ul>
                </div>

                <p class="sms-eyebrow" style="margin-top:16px">{{ __('Popular services') }}</p>
                <div class="sms-chips" id="chips">
                    @foreach ($popular as $name)
                        <button type="button" class="sms-chip" data-popular="{{ $name }}">
                            @php $slug = strtolower(preg_replace('/[^a-z0-9]/i', '', $name)); @endphp
                            <span class="sms-chip-ico">
                                <img src="https://cdn.simpleicons.org/{{ $slug }}{{ $slug === 'tiktok' ? '/000000/ffffff' : '' }}"
                                     alt="" width="20" height="20" loading="lazy"
                                     onerror="this.hidden=true;this.nextElementSibling.hidden=false">
                                <b class="sms-ico-letter" hidden>{{ mb_substr($name, 0, 1) }}</b>
                            </span>
                            {{ $name }}
                        </button>
                    @endforeach
                </div>

                {{-- Price --}}
                <div id="tiers-block" style="margin-top:22px" hidden>
                    <p class="sms-eyebrow">{{ __('Choose a price') }}</p>
                    <div id="tiers" class="sms-tiers"></div>
                    <div id="tiers-skeleton" class="sms-tiers" hidden>
                        <div class="sms-skel"></div><div class="sms-skel"></div><div class="sms-skel"></div><div class="sms-skel"></div>
                    </div>
                </div>
                <p id="tiers-hint" class="sms-note" hidden></p>

                <div id="buy-error" class="sms-error" hidden>
                    <div id="buy-error-text"></div>
                    <a id="buy-error-action" href="{{ Route::has('wallet.index') ? route('wallet.index') : '#' }}" hidden>{{ __('Top up wallet') }}</a>
                </div>

                <button type="button" id="buy" class="sms-cta" disabled>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6.5" y="2.5" width="11" height="19" rx="2.5"/><path d="M10.5 18.5h3"/></svg>
                    <span id="buy-label">{{ __('Choose a service') }}</span>
                </button>
            </div>
        </section>
    </div>

    {{-- ═══════════════ My numbers + how-to ═══════════════ --}}
    <div class="sms-side">
        <section class="sms-card" id="my-numbers">
            <div class="sms-side-head">
                <h3>{{ __('My numbers') }}</h3>
                <span id="orders-count">{{ __('Nothing waiting') }}</span>
            </div>

            <div id="orders-empty" class="sms-empty">
                <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" style="color:var(--muted)" aria-hidden="true"><rect x="6.5" y="2.5" width="11" height="19" rx="2.5"/><path d="M10.5 18.5h3"/></svg>
                <p>{{ __('Your number and its code appear here.') }}</p>
            </div>

            <div id="orders-stack" class="sms-stack" hidden></div>

            <a id="orders-more" class="sms-more" hidden
               href="{{ Route::has('orders.index') ? route('orders.index') : '#' }}">
                <span id="orders-more-text">{{ __('View all') }}</span>
            </a>
        </section>

        <section class="sms-card" id="how-to">
            <div class="sms-side-head"><h3 style="font-size:18px">{{ __('How to place an order') }}</h3></div>

            @if ($tutorial)
                <div class="sms-video">
                    <iframe src="{{ $tutorial }}" title="{{ __('How to place an order') }}" loading="lazy"
                            referrerpolicy="strict-origin-when-cross-origin"
                            allow="accelerometer; clipboard-write; encrypted-media; picture-in-picture" allowfullscreen></iframe>
                </div>
            @endif

            <ol class="sms-steps">
                @foreach ([
                    __('Pick United States or the country you need.'),
                    __('Tap a popular service or search for yours.'),
                    __('Choose a price, then press Buy.'),
                    __('Enter the number in the app and request the code — it appears under My numbers.'),
                    __('No code? Wait for the timer, then cancel for a full refund.'),
                ] as $i => $step)
                    <li><span>{{ $i + 1 }}</span><span>{{ $step }}</span></li>
                @endforeach
            </ol>
        </section>
    </div>
</div>

{{-- ═══════════════ Confirm purchase ═══════════════ --}}
<div id="confirm-buy" class="sms sms-modal" hidden>
    <div class="sms-modal-scrim" data-confirm-close></div>
    <div class="sms-modal-card" role="dialog" aria-modal="true" aria-labelledby="cb-title">
        <h3 id="cb-title">{{ __('Confirm purchase') }}</h3>
        <p>{{ __('Review before we charge your wallet.') }}</p>

        <div class="sms-summary">
            <div><span>{{ __('Service') }}</span><b id="cb-service"></b></div>
            <div><span>{{ __('Where') }}</span><b id="cb-pool"></b></div>
            <div class="sms-total"><span>{{ __('Total') }}</span><b id="cb-price"></b></div>
        </div>

        <p class="sms-fine">{{ __('The number is rented — enter it in the app and request your code. No code? Cancel for a full refund.') }}</p>

        <div class="sms-modal-actions">
            <button type="button" class="sms-btn-ghost" data-confirm-close>{{ __('Back') }}</button>
            <button type="button" class="sms-btn-primary" id="cb-confirm">{{ __('Confirm & buy') }}</button>
        </div>
    </div>
</div>

<div id="toast" class="sms sms-toast" role="status" aria-live="polite" hidden></div>
</div>
@endsection

@push('scripts')
<script>
    window.NUMBERS = {
        tab: @json($tab),
        pollUsa: @json($pollUsa),
        pollGlobal: @json($pollGlobal),
        cancelLock: @json($cancelLock),
        countries: @json($countries),
        usaServices: @json($usaServices),
        orders: @json($orders),
        routes: {
            usaServices:    @json(route('numbers.usa.services')),
            globalServices: @json(url('/numbers/services')),
            globalPrices:   @json(route('numbers.prices')),
            purchase:       @json(route('numbers.store')),
            order:          @json(url('/numbers/order')),
        },
    };
</script>
@verbatim
<script>
(function () {
    const cfg  = window.NUMBERS;
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const $    = (id) => document.getElementById(id);
    const show = (node, on) => { if (node) node.hidden = !on; };
    const n    = (v) => Number(v).toLocaleString();

    // Overlays live directly in <body>: inside the scrolling page they get
    // trapped under the bottom nav (iOS stacks scroll containers separately).
    ['confirm-buy', 'toast'].forEach((id) => { const node = $(id); if (node) document.body.appendChild(node); });

    function el(tag, cls, text) {
        const node = document.createElement(tag);
        if (cls) node.className = cls;
        if (text != null) node.textContent = text;
        return node;
    }

    /* ═══════════════ Network ═══════════════ */

    async function api(url, options = {}) {
        const res = await fetch(url, {
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
            },
            ...options,
        });

        let body = {};
        try { body = await res.json(); } catch (e) { /* empty or HTML body */ }

        const ok = res.ok && body.success !== false;

        if (!ok) {
            console.error('API', res.status, url, body);
            const framework = !body.message ||
                /^too many attempts/i.test(body.message) ||
                /^unauthenticated/i.test(body.message);

            if (framework) {
                body.message = ({
                    401: 'Please sign in again.',
                    403: 'You do not have access to that.',
                    419: 'Your session expired. Reload the page and try again.',
                    429: 'Going a bit fast — wait a few seconds and try again.',
                    500: 'Something broke on our side. Try again in a moment.',
                    503: 'This service is temporarily unavailable. Please try again shortly.',
                })[res.status] || ('Request failed (HTTP ' + res.status + ').');
            }
        }

        return { ok, status: res.status, body };
    }

    window.addEventListener('unhandledrejection', (e) => {
        console.error('Unhandled', e.reason);
        toast('Something went wrong — please try again', 'error');
    });

    let toastTimer;
    function toast(message, tone = 'ok') {
        const t = $('toast');
        t.textContent = message;
        t.className = 'sms sms-toast' + (tone === 'error' ? ' is-error' : '');
        show(t, true);
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => show(t, false), 3600);
    }

    function setBalance(money) {
        if (!money) return;
        document.querySelectorAll('#wallet-balance, [data-wallet-balance]')
            .forEach((node) => { node.textContent = money.formatted; });
    }

    function flag(iso, name, cls) {
        if (iso) {
            const img = document.createElement('img');
            img.src = 'https://flagcdn.com/w40/' + iso + '.png';
            img.srcset = 'https://flagcdn.com/w80/' + iso + '.png 2x';
            img.alt = ''; img.loading = 'lazy';
            img.className = cls || 'sms-flag';
            return img;
        }
        return el('span', 'sms-avatar', (name || '?').slice(0, 2).toUpperCase());
    }

    // Brand icons are rendered server-side on the popular chips; reuse them
    // in search results when the name matches.
    const chipIcons = {};
    document.querySelectorAll('[data-popular]').forEach((chip) => {
        const ico = chip.querySelector('.sms-chip-ico');
        if (ico) chipIcons[chip.dataset.popular.toLowerCase()] = ico.innerHTML;
    });

    // Every service gets a logo attempt from the icon CDN (by name); if there
    // isn't one, a letter shows instead. Popular ones reuse the chip's icon.
    const iconTried = {};
    function avatar(name) {
        const key = (name || '').toLowerCase();
        const hit = Object.keys(chipIcons).find((k) => key === k || key.startsWith(k + ' '));
        const a = el('span', 'sms-avatar');
        if (hit) { a.innerHTML = chipIcons[hit]; return a; }

        const letter = el('b', 'sms-ico-letter', (name || '?').slice(0, 1).toUpperCase());
        const slug = key.split(/[\s(\-–/]/)[0].replace(/[^a-z0-9]/g, '');

        if (slug.length < 2 || iconTried[slug] === false) {
            a.append(letter);
            return a;
        }

        const img = document.createElement('img');
        img.src = 'https://cdn.simpleicons.org/' + slug;
        img.alt = ''; img.width = 18; img.height = 18; img.loading = 'lazy';
        letter.hidden = true;
        img.onerror = () => { iconTried[slug] = false; img.hidden = true; letter.hidden = false; };
        a.append(img, letter);
        return a;
    }

    /* ═══════════════ Search dropdown ═══════════════ */

    function searchBox({ input, results, items, row, onPick }) {
        let filtered = [], active = -1;

        function filter(force) {
            const q = (force != null ? force : input.value).trim().toLowerCase();
            const starts = [], contains = [];
            items().forEach((it) => {
                const name = (it.name || '').toLowerCase();
                if (!q || name.startsWith(q)) starts.push(it);
                else if (name.includes(q)) contains.push(it);
            });
            filtered = starts.concat(contains).slice(0, 100);
            active = filtered.length ? 0 : -1;
            draw();
        }

        function draw() {
            results.replaceChildren();
            if (!filtered.length) {
                results.append(el('li', 'sms-results-empty', 'Nothing matches that.'));
            }
            filtered.forEach((it, i) => {
                const li = el('li', 'sms-result' + (i === active ? ' is-active' : ''));
                li.setAttribute('role', 'option');
                row(li, it);
                // mousedown fires before the input's blur, so the pick lands.
                li.addEventListener('mousedown', (e) => { e.preventDefault(); choose(it); });
                results.append(li);
            });
            show(results, true);
        }

        function choose(it) {
            show(results, false);
            onPick(it);
            input.blur();
        }

        input.addEventListener('focus', () => {
            if (input.disabled) return;
            // Showing a chosen value? Open the full list instead of just it.
            filter(input.dataset.chosen && input.value === input.dataset.chosen ? '' : null);
            if (input.dataset.chosen && input.value === input.dataset.chosen) input.select();
        });
        input.addEventListener('input', () => filter());
        input.addEventListener('keydown', (e) => {
            if (results.hidden) return;
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                if (!filtered.length) return;
                active = e.key === 'ArrowDown'
                    ? Math.min(active + 1, filtered.length - 1)
                    : Math.max(active - 1, 0);
                draw();
                const node = results.children[active];
                if (node) node.scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (filtered[active]) choose(filtered[active]);
            } else if (e.key === 'Escape') {
                show(results, false);
                input.blur();
            }
        });
        input.addEventListener('blur', () => {
            setTimeout(() => show(results, false), 120);
            // Typed something and walked away: put the chosen value back.
            if (input.dataset.chosen && input.value !== input.dataset.chosen) {
                input.value = input.dataset.chosen;
            }
        });

        return { close() { show(results, false); } };
    }

    /* ═══════════════ State ═══════════════ */

    let source      = cfg.tab;   // 'usa' | 'global'
    let pick        = null;      // { code } for USA, { quote } for global
    let serviceName = '';
    let serviceCode = '';
    let countryId   = '';
    let countryName = '';
    let globalList  = [];
    let buying      = false;

    // USA lists the same service several times — one row per pool/price.
    // Group by name; the pools become the price options.
    const usaGroups = new Map();
    (cfg.usaServices || []).forEach((s) => {
        const key = (s.name || '').trim();
        if (!usaGroups.has(key)) usaGroups.set(key, []);
        usaGroups.get(key).push(s);
    });
    const usaItems = Array.from(usaGroups, ([name, entries]) => {
        entries.sort((a, b) => a.price.amount - b.price.amount);
        return { name, entries, price: entries[0].price };
    });

    const cInput = $('country-search'), sInput = $('service-search'),
          tiers  = $('tiers'), hint = $('tiers-hint'), buyBtn = $('buy'), buyLabel = $('buy-label');

    /* ═══════════════ Country ═══════════════ */

    searchBox({
        input: cInput,
        results: $('country-results'),
        items: () => cfg.countries || [],
        row(li, c) {
            li.append(flag(c.iso, c.name), el('span', 'sms-name', c.name));
        },
        onPick(c) {
            countryId = String(c.id);
            countryName = c.name;
            cInput.value = c.name;
            cInput.dataset.chosen = c.name;
            $('country-flag').replaceChildren(flag(c.iso, c.name));
            loadGlobalServices();
        },
    });

    /* ═══════════════ Service ═══════════════ */

    searchBox({
        input: sInput,
        results: $('service-results'),
        items: () => (source === 'usa' ? usaItems : globalList),
        row(li, s) {
            li.append(avatar(s.name), el('span', 'sms-name', s.name));
            if (s.price) {
                li.append(el('span', 'sms-price',
                    (s.entries && s.entries.length > 1 ? 'from ' : '') + s.price.formatted));
            }
        },
        onPick: selectService,
    });

    $('service-clear').addEventListener('click', () => {
        resetService();
        sInput.focus();
    });

    function selectService(item) {
        serviceName = item.name;
        sInput.value = item.name;
        sInput.dataset.chosen = item.name;
        show($('service-clear'), true);
        markChips(item.name);
        clearBuyError();

        if (source === 'usa') {
            showTiers(item.entries.map((e) => ({ code: e.code, price: e.price })));
        } else {
            serviceCode = item.code;
            loadPrices();
        }
    }

    function resetService() {
        serviceName = '';
        serviceCode = '';
        sInput.value = '';
        delete sInput.dataset.chosen;
        show($('service-clear'), false);
        markChips('');
        resetTiers('');
    }

    function markChips(name) {
        const key = (name || '').toLowerCase();
        document.querySelectorAll('[data-popular]').forEach((chip) => {
            const want = chip.dataset.popular.toLowerCase();
            chip.classList.toggle('is-active', !!key && (key === want || key.startsWith(want + ' ')));
        });
    }

    document.querySelectorAll('[data-popular]').forEach((chip) => {
        chip.addEventListener('click', () => {
            if (source === 'global' && !countryId) {
                toast('Pick a country first', 'error');
                return cInput.focus();
            }
            if (source === 'global' && !globalList.length) {
                return toast('Services are still loading — one moment', 'error');
            }

            const want = chip.dataset.popular.toLowerCase();
            const list = source === 'usa' ? usaItems : globalList;
            const found = list.find((i) => i.name.toLowerCase() === want)
                       || list.find((i) => i.name.toLowerCase().startsWith(want))
                       || list.find((i) => i.name.toLowerCase().includes(want));

            if (!found) {
                return toast(chip.dataset.popular + ' is not available here right now', 'error');
            }
            selectService(found);
        });
    });

    async function loadGlobalServices() {
        resetService();
        globalList = [];
        sInput.disabled = true;
        sInput.placeholder = 'Loading services…';

        const { ok, body } = await api(cfg.routes.globalServices + '/' + encodeURIComponent(countryId));

        if (!ok) {
            sInput.placeholder = 'Unavailable';
            return buyError(body.message || 'Could not load services.');
        }

        globalList = body.data || [];
        sInput.disabled = globalList.length === 0;
        sInput.placeholder = globalList.length
            ? 'Search ' + n(globalList.length) + ' services'
            : 'No services in ' + countryName;
    }

    /* ═══════════════ Price ═══════════════ */

    function setCta() {
        if (!serviceName) {
            buyBtn.disabled = true;
            buyLabel.textContent = 'Choose a service';
        } else if (!pick) {
            buyBtn.disabled = true;
            buyLabel.textContent = 'Choose a price';
        } else {
            buyBtn.disabled = buying;
            buyLabel.textContent = buying ? 'Buying…' : 'Buy for ' + pick.price;
        }
    }

    function resetTiers(message) {
        tiers.replaceChildren();
        show($('tiers-block'), false);
        show($('tiers-skeleton'), false);
        show(tiers, true);
        hint.textContent = message || '';
        show(hint, !!message);
        pick = null;
        setCta();
    }

    function clearBuyError() {
        show($('buy-error'), false);
        show($('buy-error-action'), false);
    }

    function buyError(message, short = false) {
        $('buy-error-text').textContent = message;
        show($('buy-error-action'), short);
        show($('buy-error'), true);
    }

    function showTiers(options) {
        tiers.replaceChildren();
        pick = null;

        if (!options || !options.length) {
            return resetTiers('No prices available right now.');
        }

        show($('tiers-block'), true);
        show(hint, options.length > 1);
        hint.textContent = options.length > 1 ? 'Higher prices usually come from fresher stock.' : '';

        const check = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>';

        options.forEach((opt, i) => {
            const label = el('label', 'sms-tier tone-' + (i % 5));
            label.style.animationDelay = Math.min(i * 40, 320) + 'ms';

            const input = document.createElement('input');
            input.type = 'radio';
            input.name = 'tier';
            input.value = String(i);

            const pill = el('span', 'sms-pill');

            const top = el('span', 'sms-pill-top');
            const radio = el('span', 'sms-radio');
            radio.innerHTML = check;
            const best = i === 0 && options.length > 1;
            top.append(radio, el('span', 'sms-tag' + (best ? ' is-best' : ''),
                best ? 'Best price' : (options.length === 1 ? 'Price' : 'Option ' + (i + 1))));

            const meta = el('span', 'sms-pill-meta');
            if (opt.available != null) {
                const dot = el('i', Number(opt.available) < 20 ? 'low' : '');
                meta.append(dot, document.createTextNode(n(opt.available) + ' in stock'));
            } else {
                meta.append(el('i'), document.createTextNode('Ready to use'));
            }

            pill.append(top, el('span', 'sms-pill-price', opt.price.formatted), meta);
            label.append(input, pill);
            tiers.append(label);

            input.addEventListener('change', () => {
                pick = opt.quote
                    ? { quote: opt.quote, price: opt.price.formatted, service: serviceName }
                    : { code: opt.code, price: opt.price.formatted, service: serviceName };
                clearBuyError();
                setCta();
            });
        });

        setCta();
        if (options.length === 1) tiers.querySelector('input').click();
    }

    async function loadPrices() {
        resetTiers('');
        show($('tiers-block'), true);
        show(tiers, false);
        show($('tiers-skeleton'), true);

        let res;
        try {
            res = await api(cfg.routes.globalPrices, {
                method: 'POST',
                body: JSON.stringify({ country: Number(countryId), service: serviceCode }),
            });
        } catch (e) {
            console.error('prices', e);
            show($('tiers-skeleton'), false);
            return resetTiers('Could not reach the server. Check your connection.');
        }

        show($('tiers-skeleton'), false);
        show(tiers, true);

        if (!res.ok) {
            resetTiers('');
            return buyError(res.body.message || 'No prices available right now.');
        }

        showTiers(res.body.data || []);
    }

    /* ═══════════════ Step 1 — where ═══════════════ */

    function activateTab(name) {
        source = name;

        document.querySelectorAll('.sms-where-opt').forEach((btn) => {
            const on = btn.dataset.tab === name;
            btn.classList.toggle('is-active', on);
            btn.setAttribute('aria-selected', on ? 'true' : 'false');
        });

        show($('country-step'), name === 'global');
        $('service-num').textContent = name === 'global' ? '3' : '2';

        clearBuyError();
        resetService();
        globalList = [];

        if (name === 'usa') {
            sInput.disabled = usaItems.length === 0;
            sInput.placeholder = usaItems.length
                ? 'Search ' + n(usaItems.length) + ' services'
                : 'The USA pool is not responding — try All Countries';
        } else {
            countryId = '';
            countryName = '';
            cInput.value = '';
            delete cInput.dataset.chosen;
            $('country-flag').innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/></svg>';
            sInput.disabled = true;
            sInput.placeholder = 'Pick a country first';
        }

        show($('err-usa'), name === 'usa');
        show($('err-global'), name === 'global');

        const url = new URL(window.location);
        url.searchParams.set('tab', name);
        history.replaceState({}, '', url);
    }

    document.querySelectorAll('.sms-where-opt').forEach((b) => {
        b.addEventListener('click', () => { if (!b.classList.contains('is-active')) activateTab(b.dataset.tab); });
    });
    activateTab(cfg.tab);

    /* ═══════════════ My numbers ═══════════════
       Every number bought stays on screen with its own timer. */

    const stack = $('orders-stack'), oEmpty = $('orders-empty'), oCount = $('orders-count');
    const orders = new Map();
    const VISIBLE = 3;

    function waiting() {
        let w = 0;
        orders.forEach((o) => { if (o.data.status === 'Waiting') w++; });
        return w;
    }

    function syncPanel() {
        show(oEmpty, orders.size === 0);
        show(stack, orders.size > 0);

        const w = waiting();
        oCount.textContent = w ? w + ' waiting' : 'Nothing waiting';

        let hidden = 0;
        Array.from(stack.children).forEach((card, i) => {
            const over = i >= VISIBLE;
            card.hidden = over;
            if (over) hidden++;
        });

        show($('orders-more'), orders.size > 0);
        $('orders-more-text').textContent = hidden ? hidden + ' more · view all' : 'View all orders';
    }

    function copyButton(read, aria) {
        const b = el('button', 'sms-copy');
        b.type = 'button';
        b.setAttribute('aria-label', aria);
        b.innerHTML = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2.5"/><path d="M5 15H4.5A1.5 1.5 0 0 1 3 13.5v-9A1.5 1.5 0 0 1 4.5 3h9A1.5 1.5 0 0 1 15 4.5V5"/></svg>';
        b.addEventListener('click', async () => {
            const text = read().trim();
            if (!text || text === '—') return;
            try { await navigator.clipboard.writeText(text); toast('Copied'); }
            catch (e) { toast('Could not copy', 'error'); }
        });
        return b;
    }

    function buildCard(d) {
        const card = el('article', 'sms-order');

        const head = el('div', 'sms-order-head');
        const who = el('div', 'sms-order-who');
        const fslot = el('span');
        const title = el('span');
        who.append(fslot, title);
        const status = el('span', 'sms-badge');
        head.append(who, status);

        const numBox = el('div', 'sms-box');
        const num = el('span', 'sms-mono', d.number || '—');
        numBox.append(num, copyButton(() => num.textContent, 'Copy number'));

        const codeBox = el('div', 'sms-code');
        codeBox.hidden = true;
        const codeRow = el('div', 'sms-box');
        codeRow.style.cssText = 'margin:4px 0 0;padding:0;background:transparent';
        const code = el('span', 'sms-mono');
        codeRow.append(code, copyButton(() => code.textContent, 'Copy code'));
        codeBox.append(el('p', null, 'VERIFICATION CODE'), codeRow);

        const meta = el('div', 'sms-meta');
        const ref = el('span', null, d.ref);
        const paid = el('span', null, d.charged ? d.charged.formatted : '—');
        meta.append(ref, paid);

        const cancel = el('button', 'sms-cancel');
        cancel.type = 'button';
        cancel.addEventListener('click', () => cancelOrder(d.ref));

        const note = el('p', 'sms-order-note');

        card.append(head, numBox, codeBox, meta, cancel, note);
        return { card, fslot, title, status, num, codeBox, code, paid, cancel, note };
    }

    function paint(entry) {
        const d = entry.data, nd = entry.nodes;

        nd.title.textContent = (d.service || '') + (d.country ? ' · ' + d.country : '');
        nd.num.textContent = d.number || '—';
        nd.paid.textContent = d.charged ? d.charged.formatted : '—';

        if (!nd.fslot.firstChild) {
            const match = (cfg.countries || []).find((c) => c.name === d.country);
            nd.fslot.replaceChildren(flag(match ? match.iso : (d.mode === 'usa' ? 'us' : null), d.country));
        }

        const tone = { Waiting: 'waiting', Completed: 'completed', Cancelled: 'cancelled' }[d.status] || 'waiting';
        nd.status.className = 'sms-badge ' + tone;
        nd.status.textContent = d.status;

        if (d.code) {
            nd.code.textContent = d.code;
            nd.codeBox.hidden = false;
        }

        nd.cancel.classList.remove('is-claim');

        // A cancel is in flight: the button stays locked no matter what the
        // once-a-second repaint thinks. This is what stops a double cancel.
        if (entry.busy) {
            nd.cancel.disabled = true;
            nd.cancel.textContent = 'Cancelling…';
            nd.note.textContent = 'Please wait — do not refresh.';
            return;
        }

        if (d.status === 'Completed') {
            nd.cancel.disabled = true;
            nd.cancel.textContent = 'Code received';
            nd.note.textContent = '';
        } else if (d.status === 'Cancelled') {
            if (d.refunded) {
                nd.cancel.disabled = true;
                nd.cancel.textContent = 'Refunded';
                nd.note.textContent = 'This number was cancelled and your refund was credited.';
            } else {
                nd.cancel.disabled = false;
                nd.cancel.classList.add('is-claim');
                nd.cancel.textContent = 'Claim refund';
                nd.note.textContent = 'This number was cancelled by the network — claim your refund.';
            }
        } else {
            const left = cfg.cancelLock - Math.floor(Date.now() / 1000 - d.bought_at);
            nd.cancel.disabled = left > 0;
            nd.cancel.textContent = left > 0 ? 'Cancel in ' + left + 's' : 'Cancel and refund';
            nd.note.textContent = left > 0
                ? 'Enter this number in ' + (d.service || 'the app') + ' and request the code.'
                : 'No code yet? Cancel for a full refund.';
        }
    }

    function upsert(d) {
        let entry = orders.get(d.ref);
        if (entry) {
            entry.data = Object.assign(entry.data, d);
        } else {
            entry = { data: d, nodes: buildCard(d), nextPoll: 0, busy: false };
            orders.set(d.ref, entry);
            stack.prepend(entry.nodes.card);
        }
        paint(entry);
        syncPanel();
        return entry;
    }

    (cfg.orders || []).slice().reverse().forEach(upsert);
    syncPanel();

    let sweeping = false;

    function gap(mode) {
        const base = (mode === 'usa' ? cfg.pollUsa : cfg.pollGlobal) * 1000;
        return Math.max(base, waiting() * 1300);
    }

    setInterval(async () => {
        if (sweeping) return;
        sweeping = true;
        try {
            const now = Date.now();
            for (const [ref, entry] of orders) {
                if (entry.busy || entry.data.status !== 'Waiting' || now < entry.nextPoll) {
                    paint(entry);
                    continue;
                }
                entry.nextPoll = now + gap(entry.data.mode);
                await pollOne(ref);
            }
        } finally {
            sweeping = false;
        }
    }, 1000);

    async function pollOne(ref) {
        const entry = orders.get(ref);
        if (!entry) return;

        const { ok, body } = await api(cfg.routes.order + '/' + encodeURIComponent(ref));
        if (!ok || entry.busy) return;

        const d = body.data || {};
        const had = entry.data.code;

        entry.data.status = d.status || entry.data.status;
        entry.data.code = d.code || entry.data.code;
        entry.data.number = d.number || entry.data.number;
        if (d.refunded) entry.data.refunded = true;

        paint(entry);
        syncPanel();

        if (d.code && !had) toast('Code for ' + (entry.data.service || ref) + ': ' + d.code);
    }

    async function cancelOrder(ref) {
        const entry = orders.get(ref);
        // Second click while the first is running: ignored outright.
        if (!entry || entry.busy) return;

        entry.busy = true;
        paint(entry);

        let res;
        try {
            res = await api(cfg.routes.order + '/' + encodeURIComponent(ref) + '/cancel', { method: 'POST' });
        } catch (e) {
            entry.busy = false;
            paint(entry);
            return toast('Could not reach the server. Check your connection.', 'error');
        }

        entry.busy = false;
        const { ok, body } = res;
        const d = body.data || {};

        if (ok && d.outcome === 'code_received') {
            entry.data.status = 'Completed';
            entry.data.code = d.code;
            paint(entry);
            syncPanel();
            return toast('Code arrived: ' + d.code);
        }

        if (!ok) {
            paint(entry);
            return toast(body.message || 'Could not cancel', 'error');
        }

        entry.data.status = 'Cancelled';
        entry.data.refunded = true;
        paint(entry);
        syncPanel();
        setBalance(d.balance);
        toast(d.refund ? 'Refunded ' + d.refund.formatted : 'Refunded');
    }

    /* ═══════════════ Buy ═══════════════ */

    const modal = $('confirm-buy'), confirmBtn = $('cb-confirm');

    function openConfirm() {
        if (!pick || buying) return;
        $('cb-service').textContent = pick.service || serviceName || 'Number';
        $('cb-pool').textContent = pick.quote ? (countryName || 'Global') : 'United States';
        $('cb-price').textContent = pick.price || '';
        confirmBtn.disabled = false;
        show(modal, true);
        document.body.style.overflow = 'hidden';
    }

    function closeConfirm() {
        show(modal, false);
        document.body.style.overflow = '';
    }

    modal.querySelectorAll('[data-confirm-close]').forEach((b) => b.addEventListener('click', closeConfirm));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.hidden) closeConfirm(); });
    buyBtn.addEventListener('click', openConfirm);

    confirmBtn.addEventListener('click', async () => {
        // One purchase at a time from this page, whatever gets clicked.
        if (!pick || buying) return;
        buying = true;
        confirmBtn.disabled = true;
        closeConfirm();

        buyBtn.classList.add('is-busy');
        setCta();
        clearBuyError();

        const payload = pick.quote
            ? { mode: 'global', quote: pick.quote, service_name: serviceName }
            : { mode: 'usa', code: pick.code };

        let res;
        try {
            res = await api(cfg.routes.purchase, { method: 'POST', body: JSON.stringify(payload) });
        } catch (e) {
            console.error('purchase', e);
            res = null;
        } finally {
            buying = false;
            buyBtn.classList.remove('is-busy');
            setCta();
        }

        if (!res) return buyError('Could not reach the server. Check your connection.');

        const { ok, body } = res;

        if (!ok) {
            const message = body.message || 'Purchase failed';

            if (body.code === 'INSUFFICIENT_FUNDS') return buyError(message, true);

            if (payload.mode === 'global' && serviceCode) {
                await loadPrices();
            }
            // Shown last: loadPrices() resets the area.
            return buyError(message);
        }

        if (!body.data || !body.data.ref) {
            console.error('purchase: unexpected response', body);
            return buyError('The order did not come back properly. Check My numbers.');
        }

        try {
            upsert(body.data);
            setBalance(body.data.balance);
        } catch (e) {
            console.error('render order', e);
            toast('Number bought — reload to see it', 'error');
        }

        toast('Number ready — waiting for the SMS');

        // The global quote is spent once a number is issued; fetch fresh ones.
        if (payload.mode === 'global' && serviceCode) loadPrices();

        if (window.innerWidth < 1024) {
            $('my-numbers').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });
})();
</script>
@endverbatim
@endpush