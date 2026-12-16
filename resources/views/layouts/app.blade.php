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
        /* ═════════════════════════════════════════════════════════════
           APP LAYOUT. Main colour is --blue; change it here and the whole
           shell follows. Self-contained: no Tailwind rebuild needed.
        ═════════════════════════════════════════════════════════════ */
        :root {
            --blue:#3b78f0; --blue-2:#2f62d8; --blue-t:rgba(59,120,240,.1);
            --pink:#ea6fb4; --green:#3fae4a; --coral:#ec5c3d; --violet:#8b5cf6; --amber:#f5a524;
            --night:#0f1730; --night-2:#18223f;
            --bg:#f3f5fa; --surface:#fff; --line:#e6e9f1; --ink:#0f172a; --muted:#646d82;
            --ease:cubic-bezier(.2,.7,.2,1); --tabbar:68px;
            --font:'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
        }
        .dark { --bg:#0a0f1e; --surface:#121a2e; --line:#232c45; --ink:#e8ebf3; --muted:#9aa2b8; --blue-t:rgba(59,120,240,.2); --night:#0d1426; --night-2:#16203a; }

        html, body { height:100%; }
        body, .font-sans, button, input, select, textarea { font-family:var(--font) !important; }
        body { -webkit-font-smoothing:antialiased; -moz-osx-font-smoothing:grayscale; letter-spacing:-.005em; }
        body.app-body { margin:0; background:var(--bg); color:var(--ink); }
        .app-shell { display:flex; height:100vh; height:100dvh; overflow:hidden; }
        @media (min-width:1024px) { .app-mobile-only  { display:none !important; } }
        @media (max-width:1023px) { .app-desktop-only { display:none !important; } }

        /* ── round buttons ── */
        .app-round { position:relative; display:grid; place-items:center; width:40px; height:40px; flex-shrink:0; border:0; border-radius:999px;
            background:var(--bg); color:var(--ink); cursor:pointer; text-decoration:none; transition:background .2s, transform .2s var(--ease); }
        .app-round:hover { background:var(--blue-t); color:var(--blue); }
        .app-round:active { transform:scale(.92); }
        .app-round svg { width:19px; height:19px; }

        /* ── sidebar: deep navy ── */
        .app-side { position:fixed; inset:0 auto 0 0; z-index:60; width:272px; max-width:86vw; display:flex; flex-direction:column;
            background:var(--night); color:#fff; transform:translateX(-102%); transition:transform .34s var(--ease); }
        .app-side.is-open { transform:none; box-shadow:30px 0 60px -24px rgba(0,0,0,.5); }
        @media (min-width:1024px) { .app-side { position:static; transform:none; flex-shrink:0; } }
        .app-side-top { display:flex; align-items:center; justify-content:space-between; gap:10px; height:70px; padding:0 18px; flex-shrink:0; }
        .app-side-top .app-round { background:rgba(255,255,255,.08); color:#fff; }

        /* wallet as a bank card */
        .app-wallet { position:relative; overflow:hidden; display:block; margin:0 16px 16px; padding:14px 16px; border-radius:18px; color:#fff; text-decoration:none;
            background:linear-gradient(125deg,var(--blue) 0%,#2c4fc2 55%,var(--violet) 100%); }
        .app-wallet::before { content:""; position:absolute; width:130px; height:130px; right:-40px; bottom:-70px; border-radius:999px; background:rgba(255,255,255,.14); animation:app-float 9s ease-in-out infinite; }
        .app-wallet > * { position:relative; }
        .app-wallet-top { display:flex; align-items:center; justify-content:space-between; }
        .app-chip { width:30px; height:22px; border-radius:6px; background:linear-gradient(135deg,#f8dc9c,#dc9d3a); }
        .app-wallet-plus { display:grid; place-items:center; width:30px; height:30px; border-radius:999px; background:#fff; color:var(--blue); transition:transform .25s var(--ease); }
        .app-wallet:hover .app-wallet-plus { transform:rotate(90deg); }
        .app-wallet small { display:block; margin-top:12px; font-size:11px; font-weight:600; opacity:.85; }
        .app-wallet-amt { margin-top:1px; font-size:20px; font-weight:800; letter-spacing:-.02em; font-variant-numeric:tabular-nums; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }

        .app-nav { position:relative; flex:1; overflow-y:auto; padding:0 12px 12px; scrollbar-width:none; }
        .app-nav::-webkit-scrollbar { display:none; }
        .app-nav-head { margin:4px 0 8px; padding:0 12px; font-size:11px; font-weight:700; letter-spacing:.08em; color:rgba(255,255,255,.55); }
        .app-link { position:relative; z-index:1; display:flex; align-items:center; gap:12px; height:44px; margin-bottom:2px; padding:0 10px;
            border-radius:14px; color:rgba(255,255,255,.86); font-size:13.5px; font-weight:600; text-decoration:none; transition:color .2s;
            animation:app-slide-in .45s var(--ease) backwards; animation-delay:calc(var(--i, 0) * 35ms + 60ms); }
        .app-link:hover { color:#fff; }
        .app-link-ico { display:grid; place-items:center; width:30px; height:30px; flex-shrink:0; border-radius:10px;
            background:color-mix(in srgb, var(--c) 22%, transparent); color:color-mix(in srgb, var(--c) 70%, #fff); transition:background .25s, color .25s; }
        .app-link-ico svg { width:16px; height:16px; }
        .app-link.is-active { color:var(--night); font-weight:700; }
        .app-link.is-active .app-link-ico { background:var(--c); color:#fff; }
        .app-link-text { flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .app-glider { position:absolute; left:12px; right:12px; top:0; height:44px; z-index:0; border-radius:14px;
            background:rgba(255,255,255,.08); opacity:0; pointer-events:none; transition:transform .36s var(--ease), opacity .25s; }
        .app-nav.has-glider .app-glider { opacity:1; }
        /* the current page sits on a white pill */
        .app-nav .app-link.is-active::before { content:""; position:absolute; inset:0; z-index:-1; border-radius:14px; background:#fff; }
        .dark .app-nav .app-link.is-active { color:var(--ink); }
        .dark .app-nav .app-link.is-active::before { background:var(--night-2); }

        .app-help { margin:0 16px 16px; padding:14px; border-radius:18px; flex-shrink:0; background:var(--night-2); }
        .app-help b { display:block; font-size:13.5px; }
        .app-help p { margin:3px 0 10px; font-size:11.5px; line-height:1.45; color:rgba(255,255,255,.7); }
        .app-help a { display:flex; align-items:center; justify-content:center; gap:7px; height:36px; margin-top:6px; border-radius:999px;
            font-size:12px; font-weight:700; text-decoration:none; transition:filter .2s, transform .15s; }
        .app-help a:hover { filter:brightness(1.08); }
        .app-help a:active { transform:scale(.97); }
        .app-help .app-help-main { background:rgba(255,255,255,.1); color:#fff; }
        .app-help .app-help-green { background:#25d366; color:#06371a; }
        .app-help svg { width:15px; height:15px; }

        .app-scrim { position:fixed; inset:0; z-index:55; background:rgba(8,12,28,.5); backdrop-filter:blur(3px); opacity:0; pointer-events:none; transition:opacity .3s; }
        .app-scrim.is-open { opacity:1; pointer-events:auto; }
        @media (min-width:1024px) { .app-scrim { display:none; } }

        /* ── main column ── */
        .app-main { display:flex; flex-direction:column; flex:1; min-width:0; overflow:hidden; }
        .app-top { display:flex; align-items:center; gap:8px; height:64px; padding:0 14px; flex-shrink:0; background:var(--surface); border-bottom:1px solid var(--line); }
        @media (min-width:640px)  { .app-top { padding:0 22px; gap:10px; } }
        @media (min-width:1024px) { .app-top { height:72px; padding:0 30px; } }
        .app-title { flex:1; min-width:0; }
        .app-title h1 { margin:0; font-size:18px; font-weight:800; letter-spacing:-.025em; color:var(--ink); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .app-title p { margin:1px 0 0; font-size:12px; color:var(--muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        @media (max-width:639px) { .app-title p { display:none; } }

        .app-search { display:none; align-items:center; gap:10px; width:250px; height:42px; padding:0 14px; border:1px solid transparent; border-radius:999px; background:var(--bg);
            transition:border-color .2s, box-shadow .2s, width .3s var(--ease); }
        .app-search:focus-within { border-color:var(--blue); box-shadow:0 0 0 4px var(--blue-t); width:290px; background:var(--surface); }
        .app-search input { flex:1; min-width:0; border:0; outline:0; background:transparent; padding:0; font-size:13px; color:var(--ink); box-shadow:none !important; }
        .app-search input::placeholder { color:var(--muted); }
        @media (min-width:1280px) { .app-search { display:flex; } }

        /* balance chip: tap to add funds */
        .app-bal { display:inline-flex; align-items:center; gap:8px; height:40px; padding:0 5px 0 14px; border-radius:999px; background:var(--blue); color:#fff;
            font-size:13px; font-weight:800; font-variant-numeric:tabular-nums; text-decoration:none; white-space:nowrap; flex-shrink:0; transition:background .2s; }
        .app-bal:hover { background:var(--blue-2); }
        .app-bal i { display:grid; place-items:center; width:30px; height:30px; border-radius:999px; background:rgba(255,255,255,.22); font-style:normal; }
        .app-bal svg { width:15px; height:15px; }
        @media (max-width:374px) { .app-bal { padding:0 12px; } .app-bal i { display:none; } }

        .app-bell b { position:absolute; top:9px; right:10px; width:8px; height:8px; border-radius:999px; background:var(--coral); box-shadow:0 0 0 2px var(--bg); animation:app-pulse 2s infinite; }
        .app-account { position:relative; flex-shrink:0; }
        .app-avatar-btn { display:flex; align-items:center; gap:10px; padding:0; border:0; background:transparent; color:var(--ink); cursor:pointer; }
        .app-avatar { display:grid; place-items:center; width:40px; height:40px; border-radius:999px; flex-shrink:0; background:var(--night); color:#fff; font-size:12.5px; font-weight:800; transition:transform .2s var(--ease); }
        .dark .app-avatar { background:var(--blue); }
        .app-avatar-btn:active .app-avatar { transform:scale(.92); }
        .app-account-name { text-align:left; line-height:1.25; }
        .app-account-name b { display:block; font-size:13px; }
        .app-account-name small { font-size:11.5px; color:var(--muted); }
        .app-menu { position:absolute; right:0; top:calc(100% + 10px); z-index:70; width:250px; padding:6px; border:1px solid var(--line); border-radius:20px; background:var(--surface);
            box-shadow:0 24px 50px -16px rgba(15,23,42,.3); opacity:0; transform:translateY(-6px) scale(.97); transform-origin:top right; pointer-events:none; transition:opacity .18s, transform .24s var(--ease); }
        .app-menu.is-open { opacity:1; transform:none; pointer-events:auto; }
        .app-menu-head { display:flex; align-items:center; gap:10px; padding:10px 10px 12px; border-bottom:1px solid var(--line); margin-bottom:6px; }
        .app-menu-head b { display:block; font-size:13px; }
        .app-menu-head small { font-size:12px; color:var(--muted); }
        .app-menu a, .app-menu button { display:flex; align-items:center; gap:10px; width:100%; height:42px; padding:0 10px; border:0; border-radius:12px;
            background:transparent; color:var(--ink); font-size:13px; font-weight:600; text-decoration:none; cursor:pointer; }
        .app-menu a:hover, .app-menu button:hover { background:var(--bg); }
        .app-menu .app-danger { color:#dc2626; }
        .app-menu .app-danger:hover { background:rgba(220,38,38,.08); }

        .app-scroll { flex:1; overflow-y:auto; }
        .app-content { max-width:1400px; margin:0 auto; padding:16px 14px calc(var(--tabbar) + 40px + env(safe-area-inset-bottom, 0px)); }
        @media (min-width:640px)  { .app-content { padding:20px 22px calc(var(--tabbar) + 44px + env(safe-area-inset-bottom, 0px)); } }
        @media (min-width:1024px) { .app-content { padding:26px 30px 40px; } }
        .app-page > * { animation:app-rise .5s var(--ease) backwards; }
        .app-page > *:nth-child(2) { animation-delay:.06s; }
        .app-page > *:nth-child(n+3) { animation-delay:.12s; }
        .app-leaving .app-content { opacity:.35; filter:blur(1px); transition:opacity .2s, filter .2s; pointer-events:none; }
        .app-loader { position:fixed; inset:0; z-index:35; display:grid; place-items:center; pointer-events:none; opacity:0; transition:opacity .2s; }
        .app-leaving .app-loader { opacity:1; }
        .app-loader-box { display:flex; align-items:center; gap:12px; padding:14px 18px; border-radius:999px; background:var(--surface); border:1px solid var(--line);
            box-shadow:0 18px 40px -16px rgba(15,23,42,.35); font-size:13px; font-weight:700; color:var(--ink); transform:scale(.9); transition:transform .25s var(--ease); }
        .app-leaving .app-loader-box { transform:none; }
        .app-spinner { width:22px; height:22px; border-radius:999px; flex-shrink:0; border:3px solid var(--blue-t); border-top-color:var(--blue); animation:app-spin .7s linear infinite; }
        @keyframes app-spin { to { transform:rotate(360deg); } }
        .app-page-head { margin-bottom:16px; }
        .app-flash { display:flex; align-items:flex-start; gap:10px; margin-bottom:16px; padding:12px 14px; border-radius:16px;
            background:rgba(63,174,74,.12); border:1px solid rgba(63,174,74,.3); color:#166534; font-size:13px; font-weight:600; }
        .dark .app-flash { color:#86efac; }
        .app-foot { display:flex; flex-wrap:wrap; justify-content:space-between; gap:10px; margin-top:30px; padding-top:18px; border-top:1px solid var(--line); font-size:12px; color:var(--muted); }
        .app-foot a { color:inherit; text-decoration:none; margin-left:16px; }
        .app-foot a:hover { color:var(--ink); }

        /* ── phone bottom bar: docked, raised centre button ── */
        .app-tabs { position:fixed; left:0; right:0; bottom:0; z-index:40; display:grid; grid-template-columns:repeat(5,1fr); align-items:end;
            height:calc(var(--tabbar) + env(safe-area-inset-bottom, 0px)); padding:0 6px calc(8px + env(safe-area-inset-bottom, 0px));
            background:var(--surface); border-top:1px solid var(--line); box-shadow:0 -10px 30px -20px rgba(15,23,42,.3); }
        @media (min-width:1024px) { .app-tabs { display:none; } }
        .app-tab { position:relative; display:flex; flex-direction:column; align-items:center; justify-content:flex-end; gap:4px; height:100%;
            color:var(--muted); text-decoration:none; transition:color .2s; -webkit-tap-highlight-color:transparent; }
        .app-tab-ico { display:grid; place-items:center; width:52px; height:30px; border-radius:999px; transition:background .25s, transform .25s var(--ease); }
        .app-tab-ico svg { width:21px; height:21px; }
        .app-tab-label { font-size:11px; font-weight:700; white-space:nowrap; }
        .app-tab:active .app-tab-ico { transform:scale(.9); }
        .app-tab.is-active { color:var(--blue); }
        .app-tab.is-active .app-tab-ico { background:var(--blue-t); }
        .app-tab-center .app-tab-ico { position:absolute; left:50%; top:-24px; width:58px; height:58px; margin-left:-29px; border-radius:999px;
            background:var(--blue); color:#fff; box-shadow:0 0 0 5px var(--surface), 0 14px 24px -10px rgba(59,120,240,.8); }
        .app-tab-center .app-tab-ico svg { width:25px; height:25px; }
        .app-tab-center.is-active .app-tab-ico { background:var(--night); }
        .dark .app-tab-center.is-active .app-tab-ico { background:var(--blue-2); }
        .app-tab-center:active .app-tab-ico { transform:scale(.92); }

        /* ── impersonation banner ── */
        .app-imp { position:fixed; inset:0 0 auto; z-index:80; display:flex; align-items:center; justify-content:center; gap:12px; padding:8px 16px; background:var(--amber); color:#451a03; font-size:12px; font-weight:700; }
        .app-imp button { padding:5px 10px; border:0; border-radius:999px; background:rgba(69,26,3,.15); font-weight:700; cursor:pointer; }
        .app-imp + .app-progress + .app-loader + .app-shell { padding-top:36px; }

        /* ── WhatsApp support button ── */
        .app-wa { position:fixed; right:14px; bottom:calc(var(--tabbar) + 16px + env(safe-area-inset-bottom, 0px)); z-index:45; display:flex; align-items:center; height:50px; padding:0 13px;
            border-radius:999px; background:#25d366; color:#fff; text-decoration:none; font-size:13px; font-weight:700; box-shadow:0 14px 30px -10px rgba(37,211,102,.75);
            animation:app-wa-in .6s var(--ease) .6s backwards; transition:transform .2s var(--ease); }
        .app-wa:hover { transform:translateY(-2px); }
        .app-wa-ico { display:grid; place-items:center; width:24px; height:24px; }
        .app-wa-ico img { width:24px; height:24px; }
        .app-wa-label { max-width:0; overflow:hidden; white-space:nowrap; transition:max-width .35s var(--ease), margin .35s var(--ease); }
        .app-wa:hover .app-wa-label { max-width:120px; margin-left:9px; }
        @media (min-width:1024px) { .app-wa { right:26px; bottom:26px; } }

        /* ── community popup: shows on every page load ── */
        .app-cm { position:fixed; inset:0; z-index:95; display:flex; align-items:flex-end; justify-content:center; visibility:hidden; }
        .app-cm.is-open { visibility:visible; }
        .app-cm-bg { position:absolute; inset:0; background:rgba(8,12,28,.55); opacity:0; transition:opacity .25s; }
        .app-cm.is-open .app-cm-bg { opacity:1; }
        .app-cm-box { position:relative; width:100%; padding:10px 20px calc(20px + env(safe-area-inset-bottom, 0px)); border-radius:26px 26px 0 0; background:var(--surface); color:var(--ink);
            text-align:center; transform:translateY(100%); transition:transform .34s var(--ease); }
        .app-cm.is-open .app-cm-box { transform:none; }
        .app-cm-box:focus { outline:none; }
        .app-cm-grab { width:40px; height:4px; margin:0 auto 18px; border-radius:4px; background:var(--line); }
        @media (min-width:640px) {
            .app-cm { align-items:center; padding:16px; }
            .app-cm-box { max-width:380px; padding:28px 24px 22px; border-radius:26px; transform:translateY(12px) scale(.97); opacity:0; transition:transform .25s var(--ease), opacity .25s; }
            .app-cm.is-open .app-cm-box { opacity:1; }
            .app-cm-grab { display:none; }
        }
        .app-cm-x { position:absolute; top:14px; right:14px; }
        .app-cm-ico { display:grid; place-items:center; width:64px; height:64px; margin:0 auto 14px; border-radius:999px; background:#25d366; color:#fff; box-shadow:0 0 0 8px rgba(37,211,102,.14); }
        .app-cm-ico svg { width:30px; height:30px; }
        .app-cm h2 { margin:0; font-size:19px; font-weight:800; letter-spacing:-.02em; }
        .app-cm p { margin:6px auto 0; max-width:32ch; font-size:13.5px; line-height:1.5; color:var(--muted); }
        .app-cm-go { display:flex; align-items:center; justify-content:center; gap:8px; height:50px; margin-top:20px; border-radius:999px; background:#25d366; color:#063a1b;
            font-size:15px; font-weight:800; text-decoration:none; transition:filter .2s, transform .15s; }
        .app-cm-go:hover { filter:brightness(1.05); }
        .app-cm-go:active { transform:scale(.98); }
        .app-cm-later { width:100%; height:44px; margin-top:8px; border:0; border-radius:999px; background:transparent; color:var(--muted); font-size:14px; font-weight:700; cursor:pointer; }
        .app-cm-later:hover { color:var(--ink); background:var(--bg); }

        /* ── progress bar + ripple ── */
        .app-progress { position:fixed; top:0; left:0; z-index:90; height:3px; width:0; background:linear-gradient(90deg,var(--blue),var(--violet));
            border-radius:0 3px 3px 0; opacity:0; transition:width 1.2s cubic-bezier(.1,.6,.2,1), opacity .2s; }
        .app-leaving .app-progress { opacity:1; width:85%; }
        .app-ripple { position:relative; overflow:hidden; }
        .app-ripple-dot { position:absolute; border-radius:999px; pointer-events:none; transform:scale(0); background:currentColor; opacity:.16; animation:app-ripple .55s ease-out forwards; }

        @keyframes app-rise     { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:none; } }
        @keyframes app-slide-in { from { opacity:0; transform:translateX(-10px); } to { opacity:1; transform:none; } }
        @keyframes app-pulse    { 0%,100% { opacity:1; } 50% { opacity:.4; } }
        @keyframes app-float    { 0%,100% { transform:translate(0,0); } 50% { transform:translate(-12px,-8px); } }
        @keyframes app-ripple   { to { transform:scale(2.6); opacity:0; } }
        @keyframes app-wa-in    { from { opacity:0; transform:translateY(20px) scale(.8); } to { opacity:1; transform:none; } }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation:none !important; transition:none !important; }
            .app-spinner { animation:app-spin 1.4s linear infinite !important; }
        }

        /* ── responsive tuning ── */
        .app-scroll { overflow-x:clip; }
        .app-content, .app-content > div { min-width:0; max-width:100%; }
        @supports not (overflow:clip) { .app-scroll { overflow-x:hidden; } }
        @media (max-width:374px) {
            .app-top { gap:6px; padding:0 10px; }
            .app-round, .app-avatar { width:36px; height:36px; }
            .app-title h1 { font-size:16px; }
            .app-content { padding-left:10px; padding-right:10px; }
            .app-tab-label { font-size:10px; }
            .app-tab-ico { width:44px; }
            .app-tab-center .app-tab-ico { width:52px; height:52px; margin-left:-26px; top:-20px; }
        }
        @media (min-width:1024px) and (max-width:1199px) { .app-side { width:240px; } }
        @media (min-width:1600px) { .app-content { max-width:1500px; padding:30px 38px 48px; } .app-side { width:290px; } }
        @media (max-height:500px) and (max-width:1023px) {
            :root { --tabbar:54px; }
            .app-tab-label { display:none; }
            .app-tab { justify-content:center; }
            .app-tab-center .app-tab-ico { width:46px; height:46px; margin-left:-23px; top:-14px; }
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

    // Community group, shown in the sidebar and in the popup on every page load.
    $groupUrl   = 'https://chat.whatsapp.com/DcnkmZ8CcJj4IC6PdikWgG';
    $groupLabel = __('Join our community');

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

        <a href="{{ $walletUrl }}" class="app-wallet" aria-label="{{ __('Wallet balance') }} · {{ __('Add funds') }}">
            <span class="app-wallet-top">
                <span class="app-chip" aria-hidden="true"></span>
                <span class="app-wallet-plus" aria-hidden="true"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></span>
            </span>
            <small>{{ __('Wallet balance') }}</small>
            <div class="app-wallet-amt" data-wallet-balance data-count-up>{{ $balanceText }}</div>
        </a>

        <nav class="app-nav" id="app-nav">
            <span class="app-glider" aria-hidden="true"></span>
            <p class="app-nav-head">{{ __('Menu') }}</p>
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
            <p>{{ __('Questions about an order or a code that didn’t arrive? We reply fast.') }}</p>
            <a href="{{ $groupUrl }}" target="_blank" rel="noopener" class="app-help-green"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.5 14.4c-.3-.1-1.8-.9-2-1-.3-.1-.5-.1-.7.1-.2.3-.8 1-.9 1.2-.2.2-.3.2-.6.1-.3-.1-1.3-.5-2.4-1.5-.9-.8-1.5-1.8-1.7-2-.2-.3 0-.5.1-.6l.4-.5c.2-.2.2-.3.3-.5.1-.2 0-.4 0-.5-.1-.1-.7-1.6-.9-2.2-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.1.2 2.1 3.2 5.1 4.5 2.5 1 3 .8 3.5.8.6-.1 1.8-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.2-.3-.3-.6-.4ZM12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2c-1.5 0-3-.4-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Z"/></svg> {{ $groupLabel }}</a>
            <a href="{{ Route::has('support.index') ? route('support.index') : '#' }}" class="app-help-main">{{ __('Contact support') }}</a>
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

            <a href="{{ $walletUrl }}" class="app-bal" aria-label="{{ __('Wallet balance') }} · {{ __('Add funds') }}">
                <span data-wallet-balance>{{ $balanceText }}</span>
                <i aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></i>
            </a>

            <button type="button" class="app-round app-ripple app-desktop-only" data-theme-toggle aria-label="{{ __('Toggle dark mode') }}">
                <svg class="dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><path d="M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5a8.5 8.5 0 1 0 10.7 10.7Z"/></svg>
                <svg class="hidden dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2.5v2M12 19.5v2M21.5 12h-2M4.5 12h-2M18.4 5.6l-1.4 1.4M7 17l-1.4 1.4M18.4 18.4 17 17M7 7 5.6 5.6"/></svg>
            </button>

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
                    <a href="{{ $groupUrl }}" target="_blank" rel="noopener">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3.2"/><path d="M3.5 20a5.5 5.5 0 0 1 11 0M16 5.2a3.2 3.2 0 0 1 0 6M18.5 20a5.5 5.5 0 0 0-3-4.9"/></svg>
                        {{ __('Join our community') }}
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

        {{-- ═══════════ Phone bottom bar: docked, raised centre button ═══════════ --}}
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

{{-- ═══════════ Community popup: opens on every page load ═══════════ --}}
<div class="app-cm" id="community" role="dialog" aria-modal="true" aria-labelledby="community-title" aria-hidden="true">
    <div class="app-cm-bg" data-cm-close></div>
    <div class="app-cm-box" tabindex="-1">
        <div class="app-cm-grab"></div>
        <button type="button" class="app-round app-cm-x" data-cm-close aria-label="{{ __('Close') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
        </button>
        <div class="app-cm-ico"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.5 14.4c-.3-.1-1.8-.9-2-1-.3-.1-.5-.1-.7.1-.2.3-.8 1-.9 1.2-.2.2-.3.2-.6.1-.3-.1-1.3-.5-2.4-1.5-.9-.8-1.5-1.8-1.7-2-.2-.3 0-.5.1-.6l.4-.5c.2-.2.2-.3.3-.5.1-.2 0-.4 0-.5-.1-.1-.7-1.6-.9-2.2-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.1.2 2.1 3.2 5.1 4.5 2.5 1 3 .8 3.5.8.6-.1 1.8-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.2-.3-.3-.6-.4ZM12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2c-1.5 0-3-.4-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Z"/></svg></div>
        <h2 id="community-title">{{ __('Join our community') }}</h2>
        <p>{{ __('Get updates, new services and quick help from other members and our team.') }}</p>
        <a href="{{ $groupUrl }}" target="_blank" rel="noopener" class="app-cm-go" data-cm-close>{{ __('Join the group') }}</a>
        <button type="button" class="app-cm-later" data-cm-close>{{ __('Maybe later') }}</button>
    </div>
</div>
<script>
(function () {
    var box = document.getElementById('community');
    if (!box) return;
    var last = null;
    function open() {
        last = document.activeElement;
        box.classList.add('is-open');
        box.setAttribute('aria-hidden', 'false');
        box.querySelector('.app-cm-box').focus({ preventScroll: true });
    }
    function close() {
        box.classList.remove('is-open');
        box.setAttribute('aria-hidden', 'true');
        if (last && last.focus) last.focus({ preventScroll: true });
    }
    box.querySelectorAll('[data-cm-close]').forEach(function (el) { el.addEventListener('click', close); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && box.classList.contains('is-open')) close(); });
    // Every page load, shortly after the page appears.
    window.addEventListener('load', function () { setTimeout(open, 700); });
    // Coming back with the browser's back button counts as a page load too.
    window.addEventListener('pageshow', function (e) { if (e.persisted) setTimeout(open, 400); });
})();
</script>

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