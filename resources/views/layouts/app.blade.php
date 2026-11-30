<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0e1a33">

    <title>@hasSection('title')@yield('title') · @endif{{ config('app.name', 'Numera') }}</title>

    {{-- Theme is applied before first paint so dark mode never flashes white --}}
    <script>
        (function () {
            var t = localStorage.getItem('theme');
            var dark = t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', dark);
        })();
    </script>

    @include('partials.head')

    {{-- Font: Plus Jakarta Sans. To try another, change the family in this link and in --font below. --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">

    {{-- Layout styles are self-contained: no Tailwind rebuild needed. --}}
    <style>
        :root {
            --side:      #0e1a33;   /* sidebar navy        */
            --side-2:    #15254a;   /* sidebar raised      */
            --side-line: rgba(255,255,255,.08);
            --side-text: #aab4cc;
            --accent:    #f26b1d;   /* active / highlights */
            --accent-2:  #ff8a3d;
            --bg:        #f4f6fb;   /* page background     */
            --surface:   #ffffff;
            --line:      #e7eaf2;
            --ink:       #0f172a;
            --muted:     #6b7489;
            --ease:      cubic-bezier(.2,.7,.2,1);
            --font:      'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
        }
        .dark {
            --side:      #0a1226;
            --side-2:    #121c38;
            --bg:        #0b1020;
            --surface:   #11182b;
            --line:      #222a40;
            --ink:       #e8ebf3;
            --muted:     #959db3;
        }

        html, body { height:100%; }
        /* One font everywhere — layout, every page, and form controls
           (which don't inherit by default). Numbers in font-mono keep it. */
        body, .font-sans, button, input, select, textarea { font-family:var(--font) !important; }
        body { -webkit-font-smoothing:antialiased; -moz-osx-font-smoothing:grayscale; letter-spacing:-.005em; }
        body.app-body { margin:0; background:var(--bg); color:var(--ink); }
        .app-shell { display:flex; height:100vh; height:100dvh; overflow:hidden; }

        /* ── Sidebar ─────────────────────────────────────────── */
        .app-side {
            position:fixed; inset:0 auto 0 0; z-index:50; width:256px; display:flex; flex-direction:column;
            background:var(--side); color:#fff; transform:translateX(-100%);
            transition:transform .32s var(--ease); box-shadow:none;
        }
        .app-side.is-open { transform:none; box-shadow:24px 0 60px -20px rgba(0,0,0,.5); }
        @media (min-width:1024px) {
            .app-side { position:static; transform:none; flex-shrink:0; }
        }
        .app-side-top { display:flex; align-items:center; justify-content:space-between; height:68px; padding:0 18px; flex-shrink:0; }
        .app-logo, .app-logo * { color:#fff !important; }
        .app-icon-btn {
            display:grid; place-items:center; width:36px; height:36px; border:0; border-radius:11px;
            background:transparent; color:inherit; cursor:pointer; transition:background .2s;
        }
        .app-side .app-icon-btn:hover { background:var(--side-line); }

        .app-wallet {
            position:relative; margin:4px 16px 18px; padding:16px; border-radius:20px; overflow:hidden;
            background:linear-gradient(135deg, var(--accent) 0%, #e2531a 100%);
            box-shadow:0 18px 36px -18px rgba(242,107,29,.8);
        }
        .app-wallet::after {   /* soft moving sheen */
            content:""; position:absolute; inset:-40% -60%; pointer-events:none;
            background:linear-gradient(115deg, transparent 40%, rgba(255,255,255,.22) 50%, transparent 60%);
            animation:app-sheen 6s ease-in-out infinite;
        }
        .app-wallet-row { display:flex; align-items:center; justify-content:space-between; gap:8px; }
        .app-wallet small { font-size:10px; font-weight:700; letter-spacing:.12em; opacity:.9; }
        .app-wallet-amt { margin:8px 0 0; font-size:20px; font-weight:800; letter-spacing:-.02em; font-variant-numeric:tabular-nums; }
        .app-wallet a {
            display:grid; place-items:center; width:30px; height:30px; border-radius:999px;
            background:rgba(255,255,255,.2); color:#fff; transition:background .2s, transform .2s;
        }
        .app-wallet a:hover { background:rgba(255,255,255,.32); transform:rotate(90deg); }

        .app-nav { flex:1; overflow-y:auto; padding:0 12px 12px; scrollbar-width:none; }
        .app-nav::-webkit-scrollbar { display:none; }
        .app-nav-head { margin:6px 0 8px; padding:0 12px; font-size:10px; font-weight:700; letter-spacing:.16em; color:#6f7a96; }
        .app-link {
            position:relative; display:flex; align-items:center; gap:13px; height:42px; margin-bottom:2px; padding:0 13px;
            border-radius:14px; color:var(--side-text); font-size:12.5px; font-weight:600; text-decoration:none;
            transition:background .2s, color .2s;
            animation:app-slide-in .45s var(--ease) backwards; animation-delay:calc(var(--i, 0) * 35ms + 80ms);
        }
        .app-link svg { width:17px; height:17px; flex-shrink:0; transition:transform .25s var(--ease); }
        .app-link:hover { background:var(--side-line); color:#fff; }
        .app-link:hover svg { transform:translateX(2px); }
        .app-link.is-active {
            background:var(--accent); color:#fff;
            box-shadow:0 12px 26px -12px rgba(242,107,29,.9);
        }
        .app-link span.app-link-text { flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }

        .app-help {
            margin:0 16px 16px; padding:18px; border-radius:20px; flex-shrink:0;
            background:var(--side-2); border:1px solid var(--side-line);
        }
        .app-help b { display:block; font-size:13px; line-height:1.3; }
        .app-help b em { font-style:normal; color:var(--accent-2); }
        .app-help p { margin:6px 0 12px; font-size:10.5px; color:var(--side-text); }
        .app-help a {
            display:flex; align-items:center; justify-content:center; gap:6px; height:35px; margin-top:8px;
            border-radius:12px; font-size:11px; font-weight:700; text-decoration:none; transition:transform .15s, background .2s;
        }
        .app-help a:active { transform:scale(.98); }
        .app-help .app-help-ghost { border:1px solid var(--side-line); color:#fff; }
        .app-help .app-help-ghost:hover { background:var(--side-line); }
        .app-help .app-help-green { background:#22c55e; color:#fff; }
        .app-help .app-help-green:hover { background:#16a34a; }

        .app-scrim {
            position:fixed; inset:0; z-index:45; background:rgba(8,12,28,.5); backdrop-filter:blur(2px);
            opacity:0; pointer-events:none; transition:opacity .3s;
        }
        .app-scrim.is-open { opacity:1; pointer-events:auto; }
        @media (min-width:1024px) { .app-scrim { display:none; } }

        /* ── Main column ─────────────────────────────────────── */
        .app-main { display:flex; flex-direction:column; flex:1; min-width:0; overflow:hidden; }

        .app-top {
            display:flex; align-items:center; gap:10px; height:60px; padding:0 16px; flex-shrink:0;
            background:var(--surface); border-bottom:1px solid var(--line);
        }
        @media (min-width:640px)  { .app-top { padding:0 24px; } }
        @media (min-width:1024px) { .app-top { height:68px; padding:0 32px; } }
        .app-top .app-icon-btn { color:var(--muted); border:1px solid var(--line); background:var(--surface); }
        .app-top .app-icon-btn:hover { background:var(--bg); color:var(--ink); }

        .app-hello { min-width:0; flex:1; }
        .app-hello h1 { margin:0; font-size:17.5px; font-weight:800; letter-spacing:-.02em; color:var(--ink);
                        overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .app-hello p  { margin:2px 0 0; font-size:11px; color:var(--muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        @media (max-width:1023px) { .app-hello { display:none; } }

        .app-search {
            display:none; align-items:center; gap:10px; width:280px; height:40px; padding:0 14px;
            border:1px solid var(--line); border-radius:14px; background:var(--bg); transition:border-color .2s, box-shadow .2s, width .3s var(--ease);
        }
        .app-search:focus-within { border-color:var(--accent); box-shadow:0 0 0 4px rgba(242,107,29,.12); width:320px; }
        .app-search input { flex:1; min-width:0; border:0; outline:0; background:transparent; padding:0; font-size:11.5px; color:var(--ink); box-shadow:none !important; }
        .app-search input::placeholder { color:var(--muted); }
        .app-search kbd { font-family:ui-monospace,monospace; font-size:10px; padding:2px 6px; border:1px solid var(--line); border-radius:6px; color:var(--muted); }
        @media (min-width:1280px) { .app-search { display:flex; } }

        .app-status {
            display:none; align-items:center; gap:8px; height:40px; padding:0 14px; border-radius:12px;
            background:rgba(34,197,94,.1); color:#15803d; font-size:10.5px; font-weight:700;
        }
        .dark .app-status { color:#4ade80; }
        .app-status i { width:7px; height:7px; border-radius:999px; background:currentColor; animation:app-pulse 2s infinite; }
        @media (min-width:1440px) { .app-status { display:inline-flex; } }

        .app-bell { position:relative; }
        .app-bell b {
            position:absolute; top:7px; right:8px; width:8px; height:8px; border-radius:999px;
            background:var(--accent); box-shadow:0 0 0 2px var(--surface); animation:app-pulse 2s infinite;
        }

        .app-account { position:relative; }
        .app-account-btn {
            display:flex; align-items:center; gap:10px; padding:4px 8px 4px 4px; border:0; border-radius:14px;
            background:transparent; color:var(--ink); cursor:pointer; transition:background .2s;
        }
        .app-account-btn:hover { background:var(--bg); }
        .app-avatar {
            display:grid; place-items:center; width:34px; height:34px; border-radius:999px; flex-shrink:0;
            background:linear-gradient(135deg, var(--side-2), var(--side)); color:#fff; font-size:11px; font-weight:800;
        }
        .app-account-name { display:none; text-align:left; line-height:1.2; }
        .app-account-name b { display:block; font-size:11.5px; }
        .app-account-name small { font-size:10px; color:var(--muted); }
        @media (min-width:640px) { .app-account-name { display:block; } }
        .app-menu {
            position:absolute; right:0; top:calc(100% + 8px); z-index:60; width:230px; padding:6px;
            border:1px solid var(--line); border-radius:18px; background:var(--surface);
            box-shadow:0 24px 50px -16px rgba(15,23,42,.28);
            opacity:0; transform:translateY(-6px) scale(.98); transform-origin:top right; pointer-events:none;
            transition:opacity .18s, transform .22s var(--ease);
        }
        .app-menu.is-open { opacity:1; transform:none; pointer-events:auto; }
        .app-menu a, .app-menu button {
            display:flex; align-items:center; gap:10px; width:100%; height:38px; padding:0 12px; border:0; border-radius:11px;
            background:transparent; color:var(--ink); font-size:11.5px; font-weight:600; text-decoration:none; cursor:pointer;
        }
        .app-menu a:hover { background:var(--bg); }
        .app-menu hr { margin:6px 0; border:0; border-top:1px solid var(--line); }
        .app-menu .app-danger { color:#dc2626; }
        .app-menu .app-danger:hover { background:rgba(220,38,38,.08); }

        .app-scroll { flex:1; overflow-y:auto; -webkit-overflow-scrolling:touch; }
        .app-content { max-width:1400px; margin:0 auto; padding:22px 16px 130px; }
        @media (min-width:640px)  { .app-content { padding:26px 24px 130px; } }
        @media (min-width:1024px) { .app-content { padding:30px 32px 40px; } }

        /* Page enters: fade + rise. "backwards" leaves no transform behind,
           so fixed-position modals inside pages keep working. */
        .app-page > * { animation:app-rise .55s var(--ease) backwards; }
        .app-page > *:nth-child(2) { animation-delay:.06s; }
        .app-page > *:nth-child(3) { animation-delay:.12s; }
        .app-page > *:nth-child(4) { animation-delay:.18s; }
        .app-page > *:nth-child(n+5) { animation-delay:.22s; }
        .app-leaving .app-content { opacity:0; transform:translateY(6px); transition:opacity .16s, transform .16s; }

        .app-page-head { margin-bottom:22px; }

        .app-flash {
            display:flex; align-items:flex-start; gap:12px; margin-bottom:20px; padding:14px 16px; border-radius:16px;
            background:rgba(34,197,94,.1); border:1px solid rgba(34,197,94,.25); color:#166534; font-size:11.5px; font-weight:600;
        }
        .dark .app-flash { color:#86efac; }

        .app-foot {
            display:flex; flex-wrap:wrap; justify-content:space-between; gap:10px; margin-top:36px; padding-top:20px;
            border-top:1px solid var(--line); font-size:10.5px; color:var(--muted);
        }
        .app-foot a { color:inherit; text-decoration:none; margin-left:18px; }
        .app-foot a:hover { color:var(--ink); }

        /* ── Mobile bottom nav: floating bar, raised centre button ── */
        .app-tabs {
            position:fixed; left:12px; right:12px; bottom:calc(10px + env(safe-area-inset-bottom, 0px)); z-index:40;
            display:grid; grid-template-columns:repeat(5, 1fr); align-items:end;
            height:70px; padding:0 4px 9px; border-radius:28px;
            background:var(--surface); border:1px solid var(--line);
            box-shadow:0 18px 40px -18px rgba(15,23,42,.35), 0 2px 8px -4px rgba(15,23,42,.08);
            animation:app-tabs-in .55s var(--ease) .15s backwards;
        }
        @media (min-width:1024px) { .app-tabs { display:none; } }

        .app-tab {
            position:relative; display:flex; flex-direction:column; align-items:center; justify-content:flex-end; gap:4px;
            height:100%; border-radius:20px; color:var(--muted); text-decoration:none; transition:color .2s;
        }
        .app-tab-ico { display:grid; place-items:center; width:42px; height:30px; border-radius:12px; transition:background .25s, transform .25s var(--ease); }
        .app-tab-ico svg { width:21px; height:21px; }
        .app-tab-label { font-size:10.5px; font-weight:700; letter-spacing:-.01em; white-space:nowrap; }
        .app-tab:active .app-tab-ico { transform:scale(.9); }
        .app-tab.is-active { color:var(--ink); }
        .app-tab.is-active .app-tab-ico { background:rgba(242,107,29,.12); color:var(--accent); animation:app-hop .5s var(--ease); }

        /* Raised centre action */
        .app-tab-center .app-tab-ico {
            position:absolute; left:50%; top:-30px; width:62px; height:62px; margin-left:-31px; border-radius:999px;
            background:var(--side); color:#fff;
            box-shadow:0 0 0 6px var(--surface), 0 0 0 7px var(--line), 0 16px 26px -10px rgba(14,26,51,.6);
            transition:transform .25s var(--ease), background .25s, box-shadow .25s;
        }
        .app-tab-center .app-tab-ico svg { width:26px; height:26px; }
        .app-tab-center:hover .app-tab-ico { transform:translateY(-2px); }
        .app-tab-center:active .app-tab-ico { transform:scale(.92); }
        .app-tab-center.is-active .app-tab-ico {
            background:linear-gradient(135deg, var(--accent), #e2531a); color:#fff; animation:none;
            box-shadow:0 0 0 6px var(--surface), 0 0 0 7px var(--line), 0 16px 28px -10px rgba(242,107,29,.75);
        }
        .app-tab-center .app-tab-ico::after {   /* gentle breathing glow */
            content:""; position:absolute; inset:-6px; border-radius:inherit; pointer-events:none;
            box-shadow:0 0 0 0 rgba(242,107,29,.35); animation:app-breathe 3s ease-in-out infinite;
        }

        @keyframes app-tabs-in { from { opacity:0; transform:translateY(24px); } to { opacity:1; transform:none; } }
        @keyframes app-breathe { 0%,100% { box-shadow:0 0 0 0 rgba(242,107,29,0); } 50% { box-shadow:0 0 0 8px rgba(242,107,29,.16); } }

        .app-imp {
            position:fixed; inset:0 0 auto; z-index:70; display:flex; align-items:center; justify-content:center; gap:12px;
            padding:8px 16px; background:#f59e0b; color:#451a03; font-size:11px; font-weight:700;
        }
        .app-imp button { padding:5px 10px; border:0; border-radius:8px; background:rgba(69,26,3,.15); font-weight:700; cursor:pointer; }
        .app-imp + .app-shell { padding-top:38px; }

        /* ── Motion ──────────────────────────────────────────── */
        @keyframes app-rise     { from { opacity:0; transform:translateY(14px); } to { opacity:1; transform:none; } }
        @keyframes app-slide-in { from { opacity:0; transform:translateX(-12px); } to { opacity:1; transform:none; } }
        @keyframes app-grow     { from { transform:scaleX(0); } to { transform:scaleX(1); } }
        @keyframes app-pulse    { 0%,100% { opacity:1; } 50% { opacity:.4; } }
        @keyframes app-sheen    { 0%,70% { transform:translateX(-60%); } 100% { transform:translateX(60%); } }


        /* ── WhatsApp button ─────────────────────────────────── */
        .app-wa {
            position:fixed; right:16px; bottom:calc(104px + env(safe-area-inset-bottom, 0px)); z-index:45;
            display:flex; align-items:center; gap:0; height:54px; padding:0 15px 0 15px; border-radius:999px;
            background:#25d366; color:#fff; text-decoration:none; font-size:13px; font-weight:700;
            box-shadow:0 14px 30px -10px rgba(37,211,102,.75);
            animation:app-wa-in .6s var(--ease) .6s backwards;
            transition:transform .2s var(--ease), box-shadow .2s;
        }
        .app-wa::before {   /* soft pulse ring */
            content:""; position:absolute; inset:0; border-radius:inherit; border:2px solid #25d366;
            animation:app-wa-ring 2.4s ease-out infinite; pointer-events:none;
        }
        .app-wa:hover { transform:translateY(-2px); box-shadow:0 18px 34px -10px rgba(37,211,102,.85); }
        .app-wa:active { transform:scale(.96); }
        .app-wa-ico { display:grid; place-items:center; width:24px; height:24px; }
        .app-wa-ico img { width:24px; height:24px; }
        .app-wa-label { max-width:0; overflow:hidden; white-space:nowrap; transition:max-width .35s var(--ease), margin .35s var(--ease); }
        .app-wa:hover .app-wa-label { max-width:120px; margin-left:9px; }
        @media (min-width:1024px) { .app-wa { right:28px; bottom:28px; } }
        @keyframes app-wa-in   { from { opacity:0; transform:translateY(20px) scale(.8); } to { opacity:1; transform:none; } }
        @keyframes app-wa-ring { 0% { transform:scale(1); opacity:.7; } 100% { transform:scale(1.45); opacity:0; } }

        @media (min-width:1024px) { .app-mobile-only { display:none !important; } }


        /* ── Extra motion ────────────────────────────────────── */

        /* Slow aurora behind the sidebar */
        .app-side { overflow:hidden; }
        .app-side::before, .app-side::after {
            content:""; position:absolute; z-index:0; width:260px; height:260px; border-radius:999px;
            filter:blur(70px); opacity:.35; pointer-events:none;
        }
        .app-side::before { top:-80px; left:-90px; background:var(--accent); animation:app-drift 14s ease-in-out infinite; }
        .app-side::after  { bottom:-110px; right:-120px; background:#3b5bdb; animation:app-drift 18s ease-in-out infinite reverse; }
        .app-side > * { position:relative; z-index:1; }

        /* Magnetic highlight: one orange pill glides to whatever you hover,
           then settles back on the current page. */
        .app-nav { position:relative; }
        .app-glider {
            position:absolute; left:12px; right:12px; top:0; height:42px; z-index:0; border-radius:14px;
            background:linear-gradient(135deg, var(--accent), #e2531a);
            box-shadow:0 12px 26px -12px rgba(242,107,29,.9);
            opacity:0; transition:transform .38s var(--ease), opacity .25s, height .25s;
            pointer-events:none;
        }
        .app-nav.has-glider .app-glider { opacity:1; }
        .app-nav.has-glider .app-link { z-index:1; }
        .app-nav.has-glider .app-link.is-active { background:transparent; box-shadow:none; color:var(--side-text); }
        .app-nav.has-glider .app-link:hover { background:transparent; }
        .app-nav.has-glider .app-link.is-under { color:#fff; }

        /* Thin progress bar while the next page loads */
        .app-progress {
            position:fixed; top:0; left:0; z-index:80; height:3px; width:0;
            background:linear-gradient(90deg, var(--accent), var(--accent-2));
            box-shadow:0 0 12px rgba(242,107,29,.7); border-radius:0 3px 3px 0;
            opacity:0; transition:width 1.2s cubic-bezier(.1,.6,.2,1), opacity .2s;
        }
        .app-leaving .app-progress { opacity:1; width:85%; }

        /* Tap ripple on buttons and links in the chrome */
        .app-ripple { position:relative; overflow:hidden; }
        .app-ripple-dot {
            position:absolute; border-radius:999px; pointer-events:none; transform:scale(0);
            background:currentColor; opacity:.18; animation:app-ripple .55s ease-out forwards;
        }


        @keyframes app-drift  { 0%,100% { transform:translate(0,0) scale(1); } 50% { transform:translate(40px,60px) scale(1.15); } }
        @keyframes app-ripple { to { transform:scale(2.6); opacity:0; } }
        @keyframes app-hop    { 0% { transform:translateY(0); } 40% { transform:translateY(-4px); } 100% { transform:translateY(0); } }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation:none !important; transition:none !important; }
        }
    </style>

    @stack('head')
</head>

<body class="app-body font-sans antialiased">

@php
    $navItems = [
        ['label' => __('Overview'),        'route' => 'dashboard',          'icon' => 'grid'],
        ['label' => __('Virtual numbers'), 'route' => 'numbers.index',      'icon' => 'hash'],
        ['label' => __('Logs store'),      'route' => 'logs.index',         'icon' => 'layers'],
        ['label' => __('Add funds'),       'route' => 'wallet.index',       'icon' => 'wallet'],
        ['label' => __('Transactions'),    'route' => 'transactions.index', 'icon' => 'swap'],
        ['label' => __('Orders'),          'route' => 'orders.index',       'icon' => 'list'],
        ['label' => __('Affiliates'),      'route' => 'affiliates.index',   'icon' => 'users'],
        ['label' => __('Support'),         'route' => 'support.index',      'icon' => 'help'],
        ['label' => __('Settings'),        'route' => 'settings.index',     'icon' => 'cog'],
    ];

    $bottomNav = [
        ['label' => __('Home'),     'route' => 'dashboard',     'icon' => 'home'],
        ['label' => __('Numbers'),  'route' => 'numbers.index', 'icon' => 'apps'],
        ['label' => __('Buy Logs'), 'route' => 'logs.index',    'icon' => 'bag', 'center' => true],
        ['label' => __('Orders'),   'route' => 'orders.index',  'icon' => 'box'],
        ['label' => __('Wallet'),   'route' => 'wallet.index',  'icon' => 'wallet'],
    ];

    $icons = [
        'grid'   => '<rect x="3" y="3" width="7" height="8" rx="2"/><rect x="14" y="3" width="7" height="5" rx="2"/><rect x="14" y="11" width="7" height="10" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/>',
        'hash'   => '<path d="M4 9h16M4 15h16M10 3 8 21M16 3l-2 18"/>',
        'layers' => '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 13 9 5 9-5"/>',
        'wallet' => '<rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10h18"/><circle cx="17" cy="14.5" r="1.2"/>',
        'swap'   => '<path d="M7 4 3 8l4 4"/><path d="M3 8h13"/><path d="m17 20 4-4-4-4"/><path d="M21 16H8"/>',
        'list'   => '<path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4.5" cy="6" r="1"/><circle cx="4.5" cy="12" r="1"/><circle cx="4.5" cy="18" r="1"/>',
        'users'  => '<circle cx="9" cy="8" r="3.2"/><path d="M3.5 20a5.5 5.5 0 0 1 11 0"/><path d="M16 5.2a3.2 3.2 0 0 1 0 6M18.5 20a5.5 5.5 0 0 0-3-4.9"/>',
        'help'   => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 0 1 4.5 1.5c0 1.5-2 2-2 3M12 17h.01"/>',
        'home'   => '<path d="M4 10.5 12 4l8 6.5V19a1.5 1.5 0 0 1-1.5 1.5H15v-5.5a3 3 0 0 0-6 0v5.5H5.5A1.5 1.5 0 0 1 4 19z"/>',
        'apps'   => '<rect x="4" y="4" width="6.5" height="6.5" rx="2.2"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="2.2"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="2.2"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="2.2"/>',
        'bag'    => '<path d="M6.5 8h11l1.2 10.4A2.3 2.3 0 0 1 16.4 21H7.6a2.3 2.3 0 0 1-2.3-2.6z"/><path d="M9.5 11a2.5 2.5 0 0 0 5 0"/>',
        'box'    => '<path d="m12 3 8 4.5v9L12 21l-8-4.5v-9z"/><path d="m4 7.5 8 4.5 8-4.5M12 12v9M8 5.3l8 4.5"/>',
        'cog'    => '<circle cx="12" cy="12" r="3.2"/><path d="M12 3v2.2M12 18.8V21M21 12h-2.2M5.2 12H3M18.4 5.6l-1.6 1.6M7.2 16.8l-1.6 1.6M18.4 18.4l-1.6-1.6M7.2 7.2 5.6 5.6"/>',
    ];

    $svg = fn (string $name) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($icons[$name] ?? $icons['cog']) . '</svg>';

    $user      = auth()->user();
    $userName  = $user->name ?? __('Guest');
    $firstName = Str::of($userName)->explode(' ')->first();
    $initials  = Str::of($userName)->explode(' ')->take(2)
        ->map(fn ($w) => Str::upper(Str::substr($w, 0, 1)))->implode('');

    $hour     = (int) now()->format('G');
    $greeting = $hour < 12 ? __('Good morning') : ($hour < 17 ? __('Good afternoon') : __('Good evening'));

    $sset       = \Illuminate\Support\Facades\Cache::get('settings') ?: [];
    $groupUrl   = trim((string) ($sset['support.group'] ?? ''));
    $groupLabel = trim((string) ($sset['support.group_label'] ?? '')) ?: __('Join our group');

    $balanceText = config('services.numbers.currency.symbol', '₦') . number_format((float) ($user->wallet_balance ?? 0), 2);
@endphp

@if (session()->has('impersonator_admin_id'))
    <div class="app-imp">
        <span>{{ __('Viewing as :name', ['name' => $user->name ?? __('customer')]) }}</span>
        <form method="POST" action="{{ route('impersonate.stop') }}">
            @csrf
            <button type="submit">{{ __('Return to admin') }}</button>
        </form>
    </div>
@endif

<div class="app-progress" aria-hidden="true"></div>

<div class="app-shell">

    <div id="scrim" class="app-scrim"></div>

    {{-- ───────────────── Sidebar ───────────────── --}}
    <aside id="sidebar" class="app-side" aria-label="{{ __('Navigation') }}">

        <div class="app-side-top">
            <div class="app-logo">@include('partials.logo', ['size' => 'md'])</div>
            <button type="button" class="app-ripple app-icon-btn app-mobile-only" data-close-sidebar aria-label="{{ __('Close navigation') }}">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <div class="app-wallet">
            <div class="app-wallet-row">
                <small>{{ __('WALLET BALANCE') }}</small>
                <a href="{{ Route::has('wallet.index') ? route('wallet.index') : '#' }}" aria-label="{{ __('Add funds') }}">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                </a>
            </div>
            <p class="app-wallet-amt" data-wallet-balance data-count-up>{{ $balanceText }}</p>
        </div>

        <nav class="app-nav" id="app-nav">
            <span class="app-glider" aria-hidden="true"></span>
            <p class="app-nav-head">{{ __('MENU') }}</p>
            @foreach ($navItems as $i => $item)
                @php
                    $exists = Route::has($item['route']);
                    $active = $exists && request()->routeIs($item['route'] . '*');
                @endphp
                <a href="{{ $exists ? route($item['route']) : '#' }}" data-nav
                   class="app-link {{ $active ? 'is-active' : '' }}" style="--i: {{ $i }}"
                   @if ($active) aria-current="page" @endif>
                    {!! $svg($item['icon']) !!}
                    <span class="app-link-text">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>

        <div class="app-help">
            <b>{{ __('Need help?') }}<br><em>{{ __('We reply fast.') }}</em></b>
            <p>{{ __('Questions about an order or a code that didn’t arrive.') }}</p>
            <a href="{{ Route::has('support.index') ? route('support.index') : '#' }}" class="app-help-ghost">{{ __('Contact support') }}</a>
            @if ($groupUrl !== '')
                <a href="{{ $groupUrl }}" target="_blank" rel="noopener" class="app-help-green">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    {{ $groupLabel }}
                </a>
            @endif
        </div>
    </aside>

    {{-- ───────────────── Main column ───────────────── --}}
    <div class="app-main">

        <header class="app-top">
            <button type="button" class="app-ripple app-icon-btn app-mobile-only" data-open-sidebar aria-label="{{ __('Open navigation') }}">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h10"/></svg>
            </button>

            <div class="app-mobile-only" style="min-width:0;flex:1">@include('partials.logo', ['size' => 'sm'])</div>

            <div class="app-hello">
                @hasSection('header')
                    <h1>{{ $greeting }}, {{ $firstName }} 👋</h1>
                    <p>{{ now()->translatedFormat('l, j F Y') }}</p>
                @else
                    <h1>@hasSection('title')@yield('title')@else{{ __('Overview') }}@endif</h1>
                    <p>{{ $greeting }}, {{ $firstName }} — {{ __('here’s what’s happening today.') }}</p>
                @endif
            </div>

            <form action="#" method="GET" class="app-search" role="search">
                <label for="global-search" class="sr-only">{{ __('Search') }}</label>
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="color:var(--muted)" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/></svg>
                <input id="global-search" name="q" type="search" placeholder="{{ __('Search service, country or order ID') }}">
                <kbd>⌘K</kbd>
            </form>

            <span class="app-status"><i></i>{{ __('All gateways online') }}</span>

            <button type="button" class="app-ripple app-icon-btn" data-theme-toggle aria-label="{{ __('Toggle dark mode') }}">
                <svg class="dark:hidden" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><path d="M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5a8.5 8.5 0 1 0 10.7 10.7Z"/></svg>
                <svg class="hidden dark:block" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2.5v2M12 19.5v2M21.5 12h-2M4.5 12h-2M18.4 5.6l-1.4 1.4M7 17l-1.4 1.4M18.4 18.4 17 17M7 7 5.6 5.6"/></svg>
            </button>

            <a href="#" class="app-ripple app-icon-btn app-bell" aria-label="{{ __('Notifications') }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 9a6 6 0 1 0-12 0c0 5-2 6-2 6h16s-2-1-2-6Z"/><path d="M10.5 20a2 2 0 0 0 3 0"/></svg>
                <b></b>
            </a>

            <div class="app-account" id="account-menu">
                <button type="button" class="app-ripple app-account-btn" data-menu-button aria-expanded="false" aria-haspopup="true">
                    <span class="app-avatar">{{ $initials }}</span>
                    <span class="app-account-name">
                        <b>{{ $userName }}</b>
                        <small>{{ __('Member') }}</small>
                    </span>
                    <svg class="hidden sm:block" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="color:var(--muted)" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>

                <div class="app-menu" data-menu-panel>
                    <a href="{{ Route::has('profile.edit') ? route('profile.edit') : '#' }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                        {{ __('Profile') }}
                    </a>
                    <a href="{{ Route::has('wallet.index') ? route('wallet.index') : '#' }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10h18"/></svg>
                        {{ __('Add funds') }}
                    </a>
                    <hr>
                    <form method="POST" action="{{ Route::has('logout') ? route('logout') : '#' }}">
                        @csrf
                        <button type="submit" class="app-danger">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="m10 17-5-5 5-5"/><path d="M15 12H5"/></svg>
                            {{ __('Log out') }}
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main class="app-scroll scroll-y" id="app-scroll">
            <div class="app-content app-page">
                {{-- Rendered once (not twice for mobile/desktop), so ids inside
                     page headers — like the balance — stay unique. --}}
                @hasSection('header')
                    <div class="app-page-head">@yield('header')</div>
                @endif

                @if (session('status'))
                    <div class="app-flash">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
                        {{ session('status') }}
                    </div>
                @endif

                <div>@yield('content')</div>

                <footer class="app-foot">
                    <span>&copy; {{ date('Y') }} {{ config('app.name', 'Numera') }}. {{ __('All rights reserved.') }}</span>
                    <span>
                        <a href="#">{{ __('Status') }}</a>
                        <a href="{{ Route::has('support.index') ? route('support.index') : '#' }}">{{ __('Support') }}</a>
                    </span>
                </footer>
            </div>
        </main>

        {{-- ═══════════ Mobile bottom nav ═══════════ --}}
        <nav class="app-tabs" aria-label="{{ __('Primary') }}">
            @foreach ($bottomNav as $item)
                @php
                    $exists = Route::has($item['route']);
                    $active = $exists && request()->routeIs($item['route'] . '*');
                    $center = ! empty($item['center']);
                @endphp
                <a href="{{ $exists ? route($item['route']) : '#' }}" data-nav
                   class="app-tab {{ $center ? 'app-tab-center' : 'app-ripple' }} {{ $active ? 'is-active' : '' }}"
                   @if ($active) aria-current="page" @endif>
                    <span class="app-tab-ico">{!! $svg($item['icon']) !!}</span>
                    <span class="app-tab-label">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>
    </div>
</div>

@verbatim
<script>
(function () {
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* Sidebar (mobile) */
    var sidebar = document.getElementById('sidebar');
    var scrim   = document.getElementById('scrim');

    function openSidebar()  { sidebar.classList.add('is-open');    scrim.classList.add('is-open');    document.body.style.overflow = 'hidden'; }
    function closeSidebar() { sidebar.classList.remove('is-open'); scrim.classList.remove('is-open'); document.body.style.overflow = ''; }

    document.querySelectorAll('[data-open-sidebar]').forEach(function (el) { el.addEventListener('click', openSidebar); });
    document.querySelectorAll('[data-close-sidebar]').forEach(function (el) { el.addEventListener('click', closeSidebar); });
    scrim.addEventListener('click', closeSidebar);

    /* Theme */
    document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var dark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('theme', dark ? 'dark' : 'light');
        });
    });

    /* Account menu */
    var menu   = document.getElementById('account-menu');
    var button = menu.querySelector('[data-menu-button]');
    var panel  = menu.querySelector('[data-menu-panel]');

    function setMenu(open) {
        panel.classList.toggle('is-open', open);
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    button.addEventListener('click', function (e) { e.stopPropagation(); setMenu(!panel.classList.contains('is-open')); });
    document.addEventListener('click', function (e) { if (!menu.contains(e.target)) setMenu(false); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { setMenu(false); closeSidebar(); }
        // ⌘K / Ctrl+K focuses the search
        if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
            var s = document.getElementById('global-search');
            if (s && s.offsetParent) { e.preventDefault(); s.focus(); }
        }
    });


    /* Magnetic nav highlight */
    var nav = document.getElementById('app-nav');
    if (nav && !reduce) {
        var glider = nav.querySelector('.app-glider');
        var links  = Array.prototype.slice.call(nav.querySelectorAll('.app-link'));
        var home   = nav.querySelector('.app-link.is-active');

        function glideTo(link, instant) {
            if (!link) { nav.classList.remove('has-glider'); return; }
            if (instant) glider.style.transition = 'none';
            glider.style.transform = 'translateY(' + link.offsetTop + 'px)';
            glider.style.height = link.offsetHeight + 'px';
            links.forEach(function (l) { l.classList.toggle('is-under', l === link); });
            nav.classList.add('has-glider');
            if (instant) { void glider.offsetWidth; glider.style.transition = ''; }
        }

        // Start on the current page (after the items' entrance animation).
        if (home) setTimeout(function () { glideTo(home, true); }, 420);

        links.forEach(function (l) {
            l.addEventListener('mouseenter', function () { glideTo(l); });
            l.addEventListener('focus', function () { glideTo(l); });
        });
        nav.addEventListener('mouseleave', function () { glideTo(home); });
        window.addEventListener('resize', function () { glideTo(home, true); });
    }

    /* Tap ripple */
    if (!reduce) {
        document.addEventListener('pointerdown', function (e) {
            var host = e.target.closest('.app-ripple');
            if (!host) return;
            var r = host.getBoundingClientRect();
            var size = Math.max(r.width, r.height);
            var dot = document.createElement('span');
            dot.className = 'app-ripple-dot';
            dot.style.width = dot.style.height = size + 'px';
            dot.style.left = (e.clientX - r.left - size / 2) + 'px';
            dot.style.top  = (e.clientY - r.top  - size / 2) + 'px';
            host.appendChild(dot);
            setTimeout(function () { dot.remove(); }, 600);
        });
    }

    /* Balance counts up once on load */
    if (!reduce) {
        document.querySelectorAll('[data-count-up]').forEach(function (node) {
            var text  = node.textContent.trim();
            var match = text.match(/^([^\d-]*)([\d,]+(?:\.\d+)?)(.*)$/);
            if (!match) return;
            var prefix = match[1], suffix = match[3];
            var target = parseFloat(match[2].replace(/,/g, ''));
            var decimals = (match[2].split('.')[1] || '').length;
            if (!isFinite(target) || target <= 0) return;

            var start = null, duration = 900, last = '', stopped = false;
            function write(v) { last = v; node.textContent = v; }
            function frame(ts) {
                if (stopped) return;
                if (start === null) start = ts;
                var p = Math.min((ts - start) / duration, 1);
                var eased = 1 - Math.pow(1 - p, 3);
                write(prefix + (target * eased).toLocaleString(undefined, {
                    minimumFractionDigits: decimals, maximumFractionDigits: decimals,
                }) + suffix);
                if (p < 1) requestAnimationFrame(frame);
                else { write(text); obs.disconnect(); }
            }

            // If a page script changes the balance mid-animation, it wins.
            var obs = new MutationObserver(function () {
                if (node.textContent !== last) { stopped = true; obs.disconnect(); }
            });

            write(prefix + (0).toFixed(decimals) + suffix);
            obs.observe(node, { childList: true, characterData: true, subtree: true });
            requestAnimationFrame(frame);
        });
    }

    /* Soft fade between pages for nav links */
    if (!reduce) {
        document.querySelectorAll('a[data-nav]').forEach(function (a) {
            a.addEventListener('click', function (e) {
                var href = a.getAttribute('href');
                if (!href || href === '#' || e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return;
                if (a.classList.contains('is-active')) return;
                e.preventDefault();
                closeSidebar();
                document.body.classList.add('app-leaving');
                setTimeout(function () { window.location.href = href; }, 150);
            });
        });
        // Coming back via the back button: never stay faded out.
        window.addEventListener('pageshow', function () { document.body.classList.remove('app-leaving'); });
    }
})();
</script>
@endverbatim

@include('partials.announcement')
@include('partials.group-modal')

@stack('scripts')

{{-- WhatsApp support button --}}
@php
    $waNumber  = '2348051531224';   // 08051531224 in international format
    $waMessage = rawurlencode('Hello, I need help with my ' . config('app.name', 'account') . ' account.');
@endphp
<a href="https://wa.me/{{ $waNumber }}?text={{ $waMessage }}" target="_blank" rel="noopener"
   class="app-wa" aria-label="{{ __('Chat with us on WhatsApp') }}">
    <span class="app-wa-ico">
        <img src="https://cdn.simpleicons.org/whatsapp/ffffff" alt="" width="26" height="26"
             onerror="this.hidden=true;this.nextElementSibling.hidden=false">
        <svg hidden width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8.5 8.5 0 0 1-12.6 7.4L3 21l1.6-5.2A8.5 8.5 0 1 1 21 12Z"/></svg>
    </span>
    <span class="app-wa-label">{{ __('Chat with us') }}</span>
</a>
</body>
</html>