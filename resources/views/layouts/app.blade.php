<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#0b1020" media="(prefers-color-scheme: dark)">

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

    {{-- Font: Plus Jakarta Sans. To try another, change the family here and in --font below. --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">

    {{-- Layout styles are self-contained: no Tailwind rebuild needed. --}}
    <style>
        :root {
            --blue:    #3b78f0;   /* primary — buttons, active states */
            --blue-2:  #2f62d8;
            --blue-t:  rgba(59,120,240,.1);
            --pink:    #ea6fb4;
            --green:   #57c25c;
            --coral:   #ec5c3d;
            --violet:  #8b5cf6;
            --amber:   #f5a524;
            --night:   #121a2e;

            --bg:      #f2f4f9;   /* page background */
            --surface: #ffffff;
            --line:    #e8ebf2;
            --ink:     #0f172a;
            --muted:   #6b7489;
            --ease:    cubic-bezier(.2,.7,.2,1);
            --font:    'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
        }
        .dark {
            --bg:      #0b1020;
            --surface: #11182b;
            --line:    #222a40;
            --ink:     #e8ebf3;
            --muted:   #959db3;
            --blue-t:  rgba(59,120,240,.18);
        }

        html, body { height:100%; }
        body, .font-sans, button, input, select, textarea { font-family:var(--font) !important; }
        body { -webkit-font-smoothing:antialiased; -moz-osx-font-smoothing:grayscale; letter-spacing:-.005em; }
        body.app-body { margin:0; background:var(--bg); color:var(--ink); }
        .app-shell { display:flex; height:100vh; height:100dvh; overflow:hidden; }

        @media (min-width:1024px) { .app-mobile-only  { display:none !important; } }
        @media (max-width:1023px) { .app-desktop-only { display:none !important; } }

        /* ── Round icon buttons ──────────────────────────────── */
        .app-round {
            position:relative; display:grid; place-items:center; width:40px; height:40px; flex-shrink:0;
            border:1px solid var(--line); border-radius:999px; background:var(--surface); color:var(--ink);
            cursor:pointer; transition:background .2s, transform .2s var(--ease), box-shadow .2s;
        }
        .app-round:hover { background:var(--bg); }
        .app-round:active { transform:scale(.92); }
        .app-round svg { width:18px; height:18px; }
        .app-round.is-primary {
            border:0; background:var(--blue); color:#fff;
            box-shadow:0 10px 20px -8px rgba(59,120,240,.75);
        }
        .app-round.is-primary:hover { background:var(--blue-2); }

        /* ── Sidebar (white, coloured icons) ─────────────────── */
        .app-side {
            position:fixed; inset:0 auto 0 0; z-index:60; width:270px; max-width:86vw; display:flex; flex-direction:column;
            background:var(--surface); border-right:1px solid var(--line);
            transform:translateX(-102%); transition:transform .34s var(--ease);
        }
        .app-side.is-open { transform:none; box-shadow:30px 0 60px -24px rgba(15,23,42,.35); }
        @media (min-width:1024px) { .app-side { position:static; transform:none; flex-shrink:0; } }

        .app-side-top { display:flex; align-items:center; justify-content:space-between; gap:10px; height:68px; padding:0 18px; flex-shrink:0; }

        .app-wallet {
            position:relative; overflow:hidden; display:flex; align-items:center; justify-content:space-between; gap:10px;
            margin:2px 14px 14px; padding:13px 14px; border-radius:18px; color:#fff;
            background:linear-gradient(120deg, var(--blue) 0%, #2a4fc0 100%);
            box-shadow:0 14px 28px -16px rgba(59,120,240,.9);
        }
        .app-wallet::before {
            content:""; position:absolute; width:120px; height:120px; right:-40px; top:-60px; border-radius:999px;
            background:rgba(255,255,255,.14); animation:app-float 9s ease-in-out infinite;
        }
        .app-wallet > * { position:relative; }
        .app-wallet small { display:block; font-size:9.5px; font-weight:700; letter-spacing:.14em; text-transform:uppercase; opacity:.8; }
        .app-wallet-amt { margin-top:3px; font-size:17px; font-weight:800; letter-spacing:-.02em; font-variant-numeric:tabular-nums; white-space:nowrap; }
        .app-wallet a {
            display:grid; place-items:center; width:32px; height:32px; flex-shrink:0; border-radius:999px;
            background:#fff; color:var(--blue); transition:transform .25s var(--ease);
        }
        .app-wallet a:hover { transform:rotate(90deg); }

        .app-nav { position:relative; flex:1; overflow-y:auto; padding:0 12px 12px; scrollbar-width:none; }
        .app-nav::-webkit-scrollbar { display:none; }
        .app-nav-head { margin:4px 0 6px; padding:0 10px; font-size:9.5px; font-weight:800; letter-spacing:.16em; color:var(--muted); }
        .app-link {
            position:relative; z-index:1; display:flex; align-items:center; gap:11px; height:44px; margin-bottom:2px; padding:0 8px;
            border-radius:14px; color:var(--ink); font-size:12.5px; font-weight:600; text-decoration:none;
            transition:color .2s;
            animation:app-slide-in .45s var(--ease) backwards; animation-delay:calc(var(--i, 0) * 35ms + 60ms);
        }
        .app-link-ico {
            display:grid; place-items:center; width:30px; height:30px; flex-shrink:0; border-radius:10px;
            background:color-mix(in srgb, var(--c) 14%, transparent); color:var(--c);
            transition:background .25s, color .25s, transform .25s var(--ease);
        }
        .app-link-ico svg { width:16px; height:16px; }
        .app-link:hover .app-link-ico { transform:scale(1.06); }
        .app-link.is-active { color:var(--blue); font-weight:700; }
        .app-link.is-active .app-link-ico { background:var(--c); color:#fff; }
        .app-link-text { flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }

        /* Hover/active highlight that glides between items */
        .app-glider {
            position:absolute; left:12px; right:12px; top:0; height:44px; z-index:0; border-radius:14px;
            background:var(--blue-t); opacity:0; pointer-events:none;
            transition:transform .36s var(--ease), opacity .25s;
        }
        .app-nav.has-glider .app-glider { opacity:1; }

        .app-help {
            position:relative; overflow:hidden; margin:0 14px 14px; padding:16px; border-radius:18px; flex-shrink:0;
            background:var(--night); color:#fff;
        }
        .app-help::after {
            content:""; position:absolute; width:140px; height:140px; right:-60px; bottom:-70px; border-radius:999px;
            background:radial-gradient(circle, rgba(59,120,240,.55), transparent 70%);
        }
        .app-help > * { position:relative; z-index:1; }
        .app-help b { display:block; font-size:13px; }
        .app-help p { margin:4px 0 10px; font-size:10.5px; color:#aab4cc; }
        .app-help a {
            display:flex; align-items:center; justify-content:center; gap:6px; height:34px; margin-top:6px; border-radius:999px;
            font-size:11px; font-weight:700; text-decoration:none; transition:transform .15s, filter .2s;
        }
        .app-help a:active { transform:scale(.97); }
        .app-help .app-help-main { background:var(--blue); color:#fff; }
        .app-help .app-help-green { background:#22c55e; color:#fff; }
        .app-help a:hover { filter:brightness(1.07); }

        .app-scrim {
            position:fixed; inset:0; z-index:55; background:rgba(8,12,28,.45); backdrop-filter:blur(3px);
            opacity:0; pointer-events:none; transition:opacity .3s;
        }
        .app-scrim.is-open { opacity:1; pointer-events:auto; }
        @media (min-width:1024px) { .app-scrim { display:none; } }

        /* ── Main column ─────────────────────────────────────── */
        .app-main { display:flex; flex-direction:column; flex:1; min-width:0; overflow:hidden; }

        .app-top {
            display:flex; align-items:center; gap:8px; height:62px; padding:0 12px; flex-shrink:0;
            background:var(--surface); border-bottom:1px solid var(--line);
        }
        @media (min-width:640px)  { .app-top { padding:0 20px; gap:10px; } }
        @media (min-width:1024px) { .app-top { height:70px; padding:0 28px; } }

        .app-title { flex:1; min-width:0; }
        .app-title h1 { margin:0; font-size:19px; font-weight:800; letter-spacing:-.03em; color:var(--ink);
                        overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .app-title p  { margin:1px 0 0; font-size:11px; color:var(--muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        @media (max-width:639px) { .app-title p { display:none; } }

        .app-search {
            display:none; align-items:center; gap:10px; width:260px; height:40px; padding:0 14px;
            border:1px solid var(--line); border-radius:999px; background:var(--bg);
            transition:border-color .2s, box-shadow .2s, width .3s var(--ease);
        }
        .app-search:focus-within { border-color:var(--blue); box-shadow:0 0 0 4px var(--blue-t); width:300px; }
        .app-search input { flex:1; min-width:0; border:0; outline:0; background:transparent; padding:0; font-size:12px; color:var(--ink); box-shadow:none !important; }
        .app-search input::placeholder { color:var(--muted); }
        @media (min-width:1280px) { .app-search { display:flex; } }

        .app-bell b {
            position:absolute; top:8px; right:9px; width:8px; height:8px; border-radius:999px;
            background:var(--coral); box-shadow:0 0 0 2px var(--surface); animation:app-pulse 2s infinite;
        }

        .app-account { position:relative; flex-shrink:0; }
        .app-avatar-btn {
            display:flex; align-items:center; gap:10px; padding:0; border:0; background:transparent; color:var(--ink); cursor:pointer;
        }
        .app-avatar {
            display:grid; place-items:center; width:40px; height:40px; border-radius:999px; flex-shrink:0;
            background:linear-gradient(135deg, var(--blue), var(--violet)); color:#fff; font-size:12px; font-weight:800;
            box-shadow:0 0 0 2px var(--surface), 0 0 0 3.5px var(--line);
            transition:transform .2s var(--ease);
        }
        .app-avatar-btn:active .app-avatar { transform:scale(.92); }
        .app-account-name { text-align:left; line-height:1.2; }
        .app-account-name b { display:block; font-size:12px; }
        .app-account-name small { font-size:10.5px; color:var(--muted); }
        .app-menu {
            position:absolute; right:0; top:calc(100% + 10px); z-index:70; width:240px; padding:6px;
            border:1px solid var(--line); border-radius:20px; background:var(--surface);
            box-shadow:0 24px 50px -16px rgba(15,23,42,.3);
            opacity:0; transform:translateY(-6px) scale(.97); transform-origin:top right; pointer-events:none;
            transition:opacity .18s, transform .24s var(--ease);
        }
        .app-menu.is-open { opacity:1; transform:none; pointer-events:auto; }
        .app-menu-head { display:flex; align-items:center; gap:10px; padding:10px 10px 12px; border-bottom:1px solid var(--line); margin-bottom:6px; }
        .app-menu-head b { display:block; font-size:12.5px; }
        .app-menu-head small { font-size:10.5px; color:var(--muted); }
        .app-menu a, .app-menu button {
            display:flex; align-items:center; gap:10px; width:100%; height:40px; padding:0 10px; border:0; border-radius:12px;
            background:transparent; color:var(--ink); font-size:12px; font-weight:600; text-decoration:none; cursor:pointer;
        }
        .app-menu a:hover, .app-menu button:hover { background:var(--bg); }
        .app-menu .app-danger { color:#dc2626; }
        .app-menu .app-danger:hover { background:rgba(220,38,38,.08); }

        .app-scroll { flex:1; overflow-y:auto; }
        .app-content { max-width:1400px; margin:0 auto; padding:14px 12px 130px; }
        @media (min-width:640px)  { .app-content { padding:20px 20px 130px; } }
        @media (min-width:1024px) { .app-content { padding:24px 28px 40px; } }

        /* Page enters: fade + rise ("backwards" leaves no transform behind,
           so fixed-position modals inside pages keep working). */
        .app-page > * { animation:app-rise .5s var(--ease) backwards; }
        .app-page > *:nth-child(2) { animation-delay:.06s; }
        .app-page > *:nth-child(n+3) { animation-delay:.12s; }
        /* While the next page loads: keep this one visible (dimmed) and show a spinner,
           instead of a blank screen. */
        .app-leaving .app-content { opacity:.35; filter:blur(1px); transition:opacity .2s, filter .2s; pointer-events:none; }
        .app-loader {
            position:fixed; inset:0; z-index:35; display:grid; place-items:center; pointer-events:none;
            opacity:0; transition:opacity .2s;
        }
        .app-leaving .app-loader { opacity:1; }
        .app-loader-box {
            display:flex; align-items:center; gap:12px; padding:14px 18px; border-radius:999px;
            background:var(--surface); border:1px solid var(--line); box-shadow:0 18px 40px -16px rgba(15,23,42,.35);
            font-size:12.5px; font-weight:700; color:var(--ink);
            transform:scale(.9); transition:transform .25s var(--ease);
        }
        .app-leaving .app-loader-box { transform:none; }
        .app-spinner {
            width:22px; height:22px; border-radius:999px; flex-shrink:0;
            border:3px solid var(--blue-t); border-top-color:var(--blue);
            animation:app-spin .7s linear infinite;
        }
        @keyframes app-spin { to { transform:rotate(360deg); } }
        .app-page-head { margin-bottom:16px; }

        .app-flash {
            display:flex; align-items:flex-start; gap:10px; margin-bottom:16px; padding:12px 14px; border-radius:16px;
            background:rgba(87,194,92,.12); border:1px solid rgba(87,194,92,.3); color:#166534; font-size:12px; font-weight:600;
        }
        .dark .app-flash { color:#86efac; }

        .app-foot {
            display:flex; flex-wrap:wrap; justify-content:space-between; gap:10px; margin-top:30px; padding-top:18px;
            border-top:1px solid var(--line); font-size:10.5px; color:var(--muted);
        }
        .app-foot a { color:inherit; text-decoration:none; margin-left:16px; }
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
            -webkit-tap-highlight-color:transparent;
        }
        .app-tab-ico { display:grid; place-items:center; width:42px; height:30px; border-radius:12px; transition:background .25s, transform .25s var(--ease); }
        .app-tab-ico svg { width:21px; height:21px; }
        .app-tab-label { font-size:10.5px; font-weight:700; letter-spacing:-.01em; white-space:nowrap; }
        .app-tab:active .app-tab-ico { transform:scale(.9); }
        .app-tab.is-active { color:var(--ink); }
        .app-tab.is-active .app-tab-ico { background:var(--blue-t); color:var(--blue); animation:app-hop .5s var(--ease); }

        /* Raised centre action */
        .app-tab-center .app-tab-ico {
            position:absolute; left:50%; top:-30px; width:62px; height:62px; margin-left:-31px; border-radius:999px;
            background:var(--night); color:#fff;
            box-shadow:0 0 0 6px var(--surface), 0 0 0 7px var(--line), 0 16px 26px -10px rgba(14,26,51,.6);
            transition:transform .25s var(--ease), background .25s, box-shadow .25s;
        }
        .dark .app-tab-center .app-tab-ico { background:#25304f; }
        .app-tab-center .app-tab-ico svg { width:26px; height:26px; }
        .app-tab-center:hover .app-tab-ico { transform:translateY(-2px); }
        .app-tab-center:active .app-tab-ico { transform:scale(.92); }
        .app-tab-center.is-active .app-tab-ico {
            background:linear-gradient(135deg, var(--blue), var(--blue-2)); color:#fff; animation:none;
            box-shadow:0 0 0 6px var(--surface), 0 0 0 7px var(--line), 0 16px 28px -10px rgba(59,120,240,.75);
        }
        .app-tab-center .app-tab-ico::after {   /* gentle breathing glow */
            content:""; position:absolute; inset:-6px; border-radius:inherit; pointer-events:none;
            animation:app-breathe 3s ease-in-out infinite;
        }
        @keyframes app-breathe { 0%,100% { box-shadow:0 0 0 0 rgba(59,120,240,0); } 50% { box-shadow:0 0 0 8px rgba(59,120,240,.16); } }
        @keyframes app-hop     { 0% { transform:translateY(0); } 40% { transform:translateY(-4px); } 100% { transform:translateY(0); } }

        /* ── Impersonation banner ────────────────────────────── */
        .app-imp {
            position:fixed; inset:0 0 auto; z-index:80; display:flex; align-items:center; justify-content:center; gap:12px;
            padding:8px 16px; background:var(--amber); color:#451a03; font-size:11px; font-weight:700;
        }
        .app-imp button { padding:5px 10px; border:0; border-radius:999px; background:rgba(69,26,3,.15); font-weight:700; cursor:pointer; }
        .app-imp + .app-progress + .app-shell { padding-top:36px; }

        /* ── WhatsApp button ─────────────────────────────────── */
        .app-wa {
            position:fixed; right:14px; bottom:calc(104px + env(safe-area-inset-bottom, 0px)); z-index:45;
            display:flex; align-items:center; height:52px; padding:0 14px; border-radius:999px;
            background:#25d366; color:#fff; text-decoration:none; font-size:12.5px; font-weight:700;
            box-shadow:0 14px 30px -10px rgba(37,211,102,.75);
            animation:app-wa-in .6s var(--ease) .6s backwards; transition:transform .2s var(--ease);
        }
        .app-wa::before {
            content:""; position:absolute; inset:0; border-radius:inherit; border:2px solid #25d366;
            animation:app-wa-ring 2.4s ease-out infinite; pointer-events:none;
        }
        .app-wa:hover { transform:translateY(-2px); }
        .app-wa:active { transform:scale(.95); }
        .app-wa-ico { display:grid; place-items:center; width:24px; height:24px; }
        .app-wa-ico img { width:24px; height:24px; }
        .app-wa-label { max-width:0; overflow:hidden; white-space:nowrap; transition:max-width .35s var(--ease), margin .35s var(--ease); }
        .app-wa:hover .app-wa-label { max-width:120px; margin-left:9px; }
        @media (min-width:1024px) { .app-wa { right:26px; bottom:26px; } }

        /* ── Progress bar + ripple ───────────────────────────── */
        .app-progress {
            position:fixed; top:0; left:0; z-index:90; height:3px; width:0;
            background:linear-gradient(90deg, var(--blue), var(--violet), var(--pink));
            border-radius:0 3px 3px 0; opacity:0; transition:width 1.2s cubic-bezier(.1,.6,.2,1), opacity .2s;
        }
        .app-leaving .app-progress { opacity:1; width:85%; }
        .app-ripple { position:relative; overflow:hidden; }
        .app-ripple-dot {
            position:absolute; border-radius:999px; pointer-events:none; transform:scale(0);
            background:currentColor; opacity:.16; animation:app-ripple .55s ease-out forwards;
        }

        /* ── Motion ──────────────────────────────────────────── */
        @keyframes app-rise     { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:none; } }
        @keyframes app-slide-in { from { opacity:0; transform:translateX(-10px); } to { opacity:1; transform:none; } }
        @keyframes app-tabs-in  { from { opacity:0; transform:translateY(20px); } to { opacity:1; transform:none; } }
        @keyframes app-pill     { from { transform:scaleX(.4); opacity:.4; } to { transform:none; opacity:1; } }
        @keyframes app-pulse    { 0%,100% { opacity:1; } 50% { opacity:.4; } }
        @keyframes app-float    { 0%,100% { transform:translate(0,0); } 50% { transform:translate(-12px,10px); } }
        @keyframes app-ripple   { to { transform:scale(2.6); opacity:0; } }
        @keyframes app-wa-in    { from { opacity:0; transform:translateY(20px) scale(.8); } to { opacity:1; transform:none; } }
        @keyframes app-wa-ring  { 0% { transform:scale(1); opacity:.7; } 100% { transform:scale(1.45); opacity:0; } }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation:none !important; transition:none !important; }
            .app-spinner { animation:app-spin 1.4s linear infinite !important; }
        }
    
        /* ═════ Responsive tuning ═════ */
        .app-scroll { overflow-x:clip; }
        .app-content, .app-content > div { min-width:0; max-width:100%; }
        @supports not (overflow:clip) { .app-scroll { overflow-x:hidden; } }
        /* Small phones (iPhone SE, small Androids) */
        @media (max-width:374px) {
            .app-top { gap:6px; padding:0 10px; }
            .app-round, .app-avatar { width:36px; height:36px; }
            .app-round svg { width:16px; height:16px; }
            .app-title h1 { font-size:16.5px; }
            .app-content { padding:12px 10px 124px; }
            .app-tabs { left:8px; right:8px; height:66px; }
            .app-tab-label { font-size:9.5px; }
            .app-tab-ico { width:38px; }
            .app-tab-center .app-tab-ico { width:56px; height:56px; margin-left:-28px; top:-26px; }
            .app-wa { right:10px; height:48px; padding:0 12px; }
        }
        /* Tablets: keep the floating bar a comfortable size, centred */
        @media (min-width:640px) and (max-width:1023px) {
            .app-tabs { left:50%; right:auto; width:min(560px, calc(100% - 40px)); transform:translateX(-50%); }
            .app-tabs { animation:none; }
            .app-wa { bottom:calc(108px + env(safe-area-inset-bottom, 0px)); right:20px; }
        }
        /* Small laptops: slimmer sidebar so the page keeps its room */
        @media (min-width:1024px) and (max-width:1199px) {
            .app-side { width:236px; }
            .app-link { font-size:12px; }
        }
        /* Large screens */
        @media (min-width:1600px) {
            .app-content { max-width:1500px; padding:28px 36px 48px; }
            .app-side { width:288px; }
        }
        /* Landscape phones: short screens */
        @media (max-height:500px) and (max-width:1023px) {
            .app-tabs { height:58px; padding-bottom:6px; }
            .app-tab-center .app-tab-ico { width:50px; height:50px; margin-left:-25px; top:-20px; }
            .app-tab-label { display:none; }
            .app-tab { justify-content:center; }
            .app-content { padding-bottom:100px; }
        }
</style>

    @stack('head')
</head>

<body class="app-body font-sans antialiased">

@php
    $navItems = [
        ['label' => __('Overview'),        'route' => 'dashboard',          'icon' => 'home',   'c' => 'var(--blue)'],
        ['label' => __('Virtual numbers'), 'route' => 'numbers.index',      'icon' => 'hash',   'c' => 'var(--green)'],
        ['label' => __('Logs store'),      'route' => 'logs.index',         'icon' => 'bag',    'c' => 'var(--pink)'],
        ['label' => __('Add funds'),       'route' => 'wallet.index',       'icon' => 'wallet', 'c' => 'var(--coral)'],
        ['label' => __('Transactions'),    'route' => 'transactions.index', 'icon' => 'swap',   'c' => 'var(--violet)'],
        ['label' => __('Orders'),          'route' => 'orders.index',       'icon' => 'box',    'c' => 'var(--amber)'],
        ['label' => __('Affiliates'),      'route' => 'affiliates.index',   'icon' => 'users',  'c' => 'var(--pink)'],
        ['label' => __('Support'),         'route' => 'support.index',      'icon' => 'help',   'c' => 'var(--green)'],
        ['label' => __('Settings'),        'route' => 'settings.index',     'icon' => 'cog',    'c' => 'var(--muted)'],
    ];

    $bottomNav = [
        ['label' => __('Home'),     'route' => 'dashboard',     'icon' => 'home'],
        ['label' => __('Numbers'),  'route' => 'numbers.index', 'icon' => 'apps'],
        ['label' => __('Buy Logs'), 'route' => 'logs.index',    'icon' => 'bag', 'center' => true],
        ['label' => __('Orders'),   'route' => 'orders.index',  'icon' => 'box'],
        ['label' => __('Wallet'),   'route' => 'wallet.index',  'icon' => 'wallet'],
    ];

    $icons = [
        'home'   => '<path d="M4 10.5 12 4l8 6.5V19a1.5 1.5 0 0 1-1.5 1.5H15v-5.5a3 3 0 0 0-6 0v5.5H5.5A1.5 1.5 0 0 1 4 19z"/>',
        'hash'   => '<path d="M4 9h16M4 15h16M10 3 8 21M16 3l-2 18"/>',
        'bag'    => '<path d="M6.5 8h11l1.2 10.4A2.3 2.3 0 0 1 16.4 21H7.6a2.3 2.3 0 0 1-2.3-2.6z"/><path d="M9.5 11a2.5 2.5 0 0 0 5 0"/>',
        'wallet' => '<rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10h18"/><circle cx="17" cy="14.5" r="1.2"/>',
        'swap'   => '<path d="M7 4 3 8l4 4"/><path d="M3 8h13"/><path d="m17 20 4-4-4-4"/><path d="M21 16H8"/>',
        'box'    => '<path d="m12 3 8 4.5v9L12 21l-8-4.5v-9z"/><path d="m4 7.5 8 4.5 8-4.5M12 12v9"/>',
        'users'  => '<circle cx="9" cy="8" r="3.2"/><path d="M3.5 20a5.5 5.5 0 0 1 11 0"/><path d="M16 5.2a3.2 3.2 0 0 1 0 6M18.5 20a5.5 5.5 0 0 0-3-4.9"/>',
        'help'   => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 0 1 4.5 1.5c0 1.5-2 2-2 3M12 17h.01"/>',
        'cog'    => '<circle cx="12" cy="12" r="3.2"/><path d="M12 3v2.2M12 18.8V21M21 12h-2.2M5.2 12H3M18.4 5.6l-1.6 1.6M7.2 16.8l-1.6 1.6M18.4 18.4l-1.6-1.6M7.2 7.2 5.6 5.6"/>',
        'apps'   => '<rect x="4" y="4" width="6.5" height="6.5" rx="2.2"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="2.2"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="2.2"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="2.2"/>',
        'menu'   => '<path d="M4 7h16M4 12h16M4 17h16"/>',
    ];

    $svg = fn (string $name) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($icons[$name] ?? $icons['cog']) . '</svg>';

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
    $walletUrl   = Route::has('wallet.index') ? route('wallet.index') : '#';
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
<div class="app-loader" aria-hidden="true"><div class="app-loader-box"><span class="app-spinner"></span>{{ __('Loading…') }}</div></div>

<div class="app-shell">

    <div id="scrim" class="app-scrim"></div>

    {{-- ───────────────── Sidebar ───────────────── --}}
    <aside id="sidebar" class="app-side" aria-label="{{ __('Navigation') }}">

        <div class="app-side-top">
            @include('partials.logo', ['size' => 'md'])
            <button type="button" class="app-round app-ripple app-mobile-only" data-close-sidebar aria-label="{{ __('Close navigation') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <div class="app-wallet">
            <div style="min-width:0">
                <small>{{ __('Wallet balance') }}</small>
                <div class="app-wallet-amt" data-wallet-balance data-count-up>{{ $balanceText }}</div>
            </div>
            <a href="{{ $walletUrl }}" aria-label="{{ __('Add funds') }}">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            </a>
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
                   class="app-link {{ $active ? 'is-active' : '' }}" style="--i: {{ $i }}; --c: {{ $item['c'] }}"
                   @if ($active) aria-current="page" @endif>
                    <span class="app-link-ico">{!! $svg($item['icon']) !!}</span>
                    <span class="app-link-text">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>

        <div class="app-help">
            <b>{{ __('Need help?') }}</b>
            <p>{{ __('Questions about an order or a code that didn’t arrive — we reply fast.') }}</p>
            <a href="{{ Route::has('support.index') ? route('support.index') : '#' }}" class="app-help-main">{{ __('Contact support') }}</a>
            @if ($groupUrl !== '')
                <a href="{{ $groupUrl }}" target="_blank" rel="noopener" class="app-help-green">{{ $groupLabel }}</a>
            @endif
        </div>
    </aside>

    {{-- ───────────────── Main column ───────────────── --}}
    <div class="app-main">

        <header class="app-top">
            <button type="button" class="app-round app-ripple app-mobile-only" data-open-sidebar aria-label="{{ __('Open navigation') }}">
                {!! $svg('menu') !!}
            </button>

            <div class="app-title">
                <h1>@hasSection('title')@yield('title')@else{{ __('Overview') }}@endif</h1>
                <p>{{ $greeting }}, {{ $firstName }} · {{ now()->translatedFormat('l, j F') }}</p>
            </div>

            <form action="#" method="GET" class="app-search" role="search">
                <label for="global-search" class="sr-only">{{ __('Search') }}</label>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="color:var(--muted)" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/></svg>
                <input id="global-search" name="q" type="search" placeholder="{{ __('Search service or order ID') }}">
            </form>

            <button type="button" class="app-round app-ripple app-desktop-only" data-theme-toggle aria-label="{{ __('Toggle dark mode') }}">
                <svg class="dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><path d="M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5a8.5 8.5 0 1 0 10.7 10.7Z"/></svg>
                <svg class="hidden dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2.5v2M12 19.5v2M21.5 12h-2M4.5 12h-2M18.4 5.6l-1.4 1.4M7 17l-1.4 1.4M18.4 18.4 17 17M7 7 5.6 5.6"/></svg>
            </button>

            <a href="{{ $walletUrl }}" class="app-round app-ripple is-primary" aria-label="{{ __('Add funds') }}" title="{{ __('Add funds') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            </a>

            <a href="#" class="app-round app-ripple app-bell" aria-label="{{ __('Notifications') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 9a6 6 0 1 0-12 0c0 5-2 6-2 6h16s-2-1-2-6Z"/><path d="M10.5 20a2 2 0 0 0 3 0"/></svg>
                <b></b>
            </a>

            <div class="app-account" id="account-menu">
                <button type="button" class="app-avatar-btn" data-menu-button aria-expanded="false" aria-haspopup="true" aria-label="{{ __('Account') }}">
                    <span class="app-avatar">{{ $initials }}</span>
                    <span class="app-account-name app-desktop-only">
                        <b>{{ $userName }}</b>
                        <small>{{ __('Member') }}</small>
                    </span>
                </button>

                <div class="app-menu" data-menu-panel>
                    <div class="app-menu-head">
                        <span class="app-avatar" style="width:34px;height:34px;font-size:11px">{{ $initials }}</span>
                        <div style="min-width:0">
                            <b>{{ $userName }}</b>
                            <small data-wallet-balance>{{ $balanceText }}</small>
                        </div>
                    </div>
                    <a href="{{ Route::has('profile.edit') ? route('profile.edit') : '#' }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                        {{ __('Profile') }}
                    </a>
                    <a href="{{ $walletUrl }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10h18"/></svg>
                        {{ __('Add funds') }}
                    </a>
                    <button type="button" data-theme-toggle class="app-mobile-only">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><path d="M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5a8.5 8.5 0 1 0 10.7 10.7Z"/></svg>
                        {{ __('Dark mode') }}
                    </button>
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

        {{-- ═══════════ Mobile bottom nav: floating bar, raised centre button ═══════════ --}}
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

    /* Sidebar drawer (mobile) */
    var sidebar = document.getElementById('sidebar');
    var scrim   = document.getElementById('scrim');
    function openSidebar()  { sidebar.classList.add('is-open');    scrim.classList.add('is-open'); }
    function closeSidebar() { sidebar.classList.remove('is-open'); scrim.classList.remove('is-open'); }
    document.querySelectorAll('[data-open-sidebar]').forEach(function (el) { el.addEventListener('click', openSidebar); });
    document.querySelectorAll('[data-close-sidebar]').forEach(function (el) { el.addEventListener('click', closeSidebar); });
    scrim.addEventListener('click', closeSidebar);

    // Swipe left on the drawer to close it.
    var sx = null;
    sidebar.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
    sidebar.addEventListener('touchend', function (e) {
        if (sx !== null && sx - e.changedTouches[0].clientX > 60) closeSidebar();
        sx = null;
    });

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
        if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
            var s = document.getElementById('global-search');
            if (s && s.offsetParent) { e.preventDefault(); s.focus(); }
        }
    });

    /* Sidebar highlight glides between items, rests on the current page */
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
            nav.classList.add('has-glider');
            if (instant) { void glider.offsetWidth; glider.style.transition = ''; }
        }
        if (home) setTimeout(function () { glideTo(home, true); }, 400);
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

    /* Balances count up once on load; a page update mid-count wins */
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
            var obs = new MutationObserver(function () {
                if (node.textContent !== last) { stopped = true; obs.disconnect(); }
            });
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
            write(prefix + (0).toFixed(decimals) + suffix);
            obs.observe(node, { childList: true, characterData: true, subtree: true });
            requestAnimationFrame(frame);
        });
    }

    /* Loading state between pages: dim + spinner + progress bar */
    function stopLoading() { document.body.classList.remove('app-leaving'); }
    document.querySelectorAll('a[data-nav]').forEach(function (a) {
        a.addEventListener('click', function (e) {
            var href = a.getAttribute('href');
            if (!href || href === '#' || e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return;
            if (a.classList.contains('is-active')) return;
            e.preventDefault();
            closeSidebar();
            document.body.classList.add('app-leaving');
            setTimeout(function () { window.location.href = href; }, 60);
            setTimeout(stopLoading, 15000);   // safety: never stuck if the page fails to load
        });
    });
    window.addEventListener('pageshow', stopLoading);   // back button: never stay dimmed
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
        <img src="https://cdn.simpleicons.org/whatsapp/ffffff" alt="" width="24" height="24"
             onerror="this.hidden=true;this.nextElementSibling.hidden=false">
        <svg hidden width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8.5 8.5 0 0 1-12.6 7.4L3 21l1.6-5.2A8.5 8.5 0 1 1 21 12Z"/></svg>
    </span>
    <span class="app-wa-label">{{ __('Chat with us') }}</span>
</a>
</body>
</html>