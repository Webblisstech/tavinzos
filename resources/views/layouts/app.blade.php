<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#19191c" media="(prefers-color-scheme: dark)">

    <title>@hasSection('title')@yield('title') · @endif{{ config('app.name', 'Numera') }}</title>

    {{-- Theme is applied before first paint so dark mode never flashes white --}}
    <script>
        (function () {
            var t = localStorage.getItem('theme');
            var dark = t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', dark);
            if (localStorage.getItem('hide-balance') === '1') document.documentElement.classList.add('hide-balance');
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
           APP LAYOUT. The main colour is --blue (the old name is kept so your
           pages keep working; it now holds the brand red). Change it here
           and the whole shell follows. --accent is the same red for text. Self-contained: no Tailwind rebuild needed.
        ═════════════════════════════════════════════════════════════ */
        :root {
            /* --blue is the main brand colour (orange); the old name is kept so every page follows it */
            --blue:#d24417; --blue-2:#b5390f; --blue-t:rgba(222,92,46,.12); --accent:#bc3c10; --mint:#0d8456; --mint-t:rgba(18,168,112,.12);
            --pink:#e98a63; --green:#3fae4a; --coral:#ec5c3d; --violet:#8a4a31; --amber:#f5a524;
            --night:#2a1710; --night-2:#3b231a; --peach:#fae8e0; --peach-2:#f5d5c7; --brown:#5b1e0b;
            --page:#fff; --bg:#f6f6f7; --surface:#fff; --line:#eaeaed; --ink:#18181b; --muted:#63636c;   /* --page: behind everything. --bg: soft fill inside cards */
            --ease:cubic-bezier(.2,.7,.2,1); --tabbar:78px;
            --font:'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
        }
        .dark { --page:#0f0f11; --bg:#101013; --surface:#19191c; --line:#2b2b30; --ink:#f4f4f5; --muted:#a3a3ad; --blue-t:rgba(255,130,84,.15); --accent:#ff9166; --mint:#4ade9f; --mint-t:rgba(74,222,159,.14); --night:#1c1c20; --night-2:#26262b; --peach:#232327; --peach-2:#313137; --brown:#f4f4f5; }

        html, body { height:100%; }
        body, .font-sans, button, input, select, textarea { font-family:var(--font) !important; }
        body { -webkit-font-smoothing:antialiased; -moz-osx-font-smoothing:grayscale; letter-spacing:-.005em; }
        body.app-body { margin:0; background:var(--page); color:var(--ink); }
        .app-shell { display:flex; height:100vh; height:100dvh; overflow:hidden; }
        @media (min-width:1024px) { .app-mobile-only  { display:none !important; } }
        @media (max-width:1023px) { .app-desktop-only { display:none !important; } }

        /* ── round buttons ── */
        .app-round { position:relative; display:grid; place-items:center; width:38px; height:38px; flex-shrink:0; border:1px solid var(--line); border-radius:999px;
            background:var(--bg); color:var(--ink); cursor:pointer; text-decoration:none; transition:background .2s, transform .2s var(--ease); }
        .app-round:hover { background:var(--blue-t); color:var(--accent); }
        .app-round:active { transform:scale(.92); }
        .app-round svg { width:17px; height:17px; }

        /* ── logo ── */
        .app-brand { display:flex; align-items:center; gap:10px; min-width:0; color:var(--accent); text-decoration:none; }
        .app-brand-mark { display:grid; place-items:center; width:34px; height:34px; flex-shrink:0; border-radius:10px; color:#fff;
            background:linear-gradient(145deg,#ee7444,#b5390f); box-shadow:0 10px 18px -10px rgba(210,68,23,.8); transition:transform .3s var(--ease); }
        .app-brand:hover .app-brand-mark { transform:rotate(-5deg) scale(1.05); }
        .app-brand-mark svg { width:20px; height:20px; }
        .app-brand b { min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:17px; font-weight:800; letter-spacing:-.035em; }

        /* ── sidebar (computers only; phones use the More sheet) ── */
        .app-side { display:none; flex-direction:column; width:280px; flex-shrink:0; background:var(--surface); color:var(--ink); border-right:1px solid var(--line); }
        @media (min-width:1024px) { .app-side { display:flex; } }
        .app-side-top { display:flex; align-items:center; justify-content:space-between; gap:10px; height:66px; padding:0 16px 0 20px; flex-shrink:0; }

        /* wallet card */
        .app-wallet { position:relative; overflow:hidden; display:flex; align-items:center; gap:10px; margin:2px 16px 12px; padding:12px 14px; border:1px solid var(--line); border-radius:20px;
            color:var(--ink); text-decoration:none; background:linear-gradient(120deg, var(--blue-t), transparent 75%); transition:border-color .2s, transform .2s var(--ease); }
        .app-wallet:hover { border-color:var(--accent); transform:translateY(-1px); }
        .app-wallet-text { flex:1; min-width:0; }
        .app-wallet small { display:block; font-size:11px; font-weight:600; color:var(--muted); }
        .app-wallet-amt { margin-top:2px; font-size:17px; font-weight:800; letter-spacing:-.02em; color:var(--mint); font-variant-numeric:tabular-nums; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .app-wallet-plus { display:grid; place-items:center; width:32px; height:32px; flex-shrink:0; border-radius:999px; background:var(--blue); color:#fff; transition:transform .25s var(--ease); }
        .app-wallet:hover .app-wallet-plus { transform:rotate(90deg); }

        .app-nav { position:relative; flex:1; overflow-y:auto; padding:0 12px 12px; scrollbar-width:none; }
        .app-nav::-webkit-scrollbar { display:none; }
        .app-nav-head { margin:12px 0 4px; padding:0 12px; font-size:11px; font-weight:700; color:var(--muted); }
        .app-nav-head:first-of-type { margin-top:2px; }
        .app-link { position:relative; z-index:1; display:flex; align-items:center; gap:12px; height:40px; margin-bottom:2px; padding:0 12px;
            border-radius:14px; color:var(--ink); font-size:13px; font-weight:500; text-decoration:none; transition:color .2s;
            animation:app-slide-in .45s var(--ease) backwards; animation-delay:calc(var(--i, 0) * 35ms + 60ms); }
        .app-link-ico { display:grid; place-items:center; width:22px; height:22px; flex-shrink:0; color:var(--accent); transition:transform .3s var(--ease); }
        .app-link-ico svg { width:18px; height:18px; }
        .app-link:hover .app-link-ico { transform:scale(1.14); }
        .app-link.is-active { color:var(--accent); font-weight:700; }
        .app-link.is-active::before { content:""; position:absolute; inset:0; z-index:-1; border-radius:14px; background:var(--blue-t); }
        .app-link-text { flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .app-glider { position:absolute; left:12px; right:12px; top:0; height:44px; z-index:0; border-radius:14px;
            background:var(--bg); opacity:0; pointer-events:none; transition:transform .36s var(--ease), opacity .25s; }
        .app-nav.has-glider .app-glider { opacity:1; }

        .app-help { display:grid; gap:8px; margin:0 16px 16px; padding-top:14px; border-top:1px solid var(--line); flex-shrink:0; }
        .app-join { display:flex; align-items:center; gap:10px; min-width:0; padding:10px 12px 10px 10px; border-radius:18px; background:var(--peach); color:var(--brown); text-decoration:none; transition:background .2s, transform .15s; }
        .app-join:hover { background:var(--peach-2); }
        .app-join:active { transform:scale(.98); }
        .app-join-ico { display:grid; place-items:center; width:36px; height:36px; flex-shrink:0; border-radius:50%; background:#25d366; color:#fff; }
        .app-join-text { flex:1; min-width:0; }
        .app-join b { display:block; overflow:hidden; font-size:12.5px; font-weight:700; line-height:1.35; text-overflow:ellipsis; white-space:nowrap; }
        .app-join small { display:block; font-size:11px; font-weight:500; line-height:1.35; }

        .app-scrim { position:fixed; inset:0; z-index:55; background:rgba(8,8,12,.5); backdrop-filter:blur(3px); opacity:0; pointer-events:none; transition:opacity .3s; }
        .app-scrim.is-open { opacity:1; pointer-events:auto; }
        @media (min-width:1024px) { .app-scrim { display:none; } }

        /* ── More sheet (phones) ── */
        .app-sheet { position:fixed; left:0; right:0; bottom:0; z-index:60; display:flex; flex-direction:column; max-height:84vh; max-height:84dvh; border-radius:26px 26px 0 0; background:var(--surface); color:var(--ink);
            visibility:hidden; transform:translateY(102%); transition:transform .38s var(--ease), visibility .38s; }
        .app-sheet.is-open { visibility:visible; transform:none; box-shadow:0 -24px 60px -20px rgba(0,0,0,.4); }
        .app-sheet.is-dragging { transition:none; }
        .app-sheet:focus { outline:none; }
        @media (min-width:1024px) { .app-sheet { display:none; } }
        .app-sheet-head { flex-shrink:0; padding:8px 15px 8px; touch-action:none; }
        .app-sheet-grab { width:64px; height:5px; margin:0 auto 6px; border-radius:5px; background:var(--line); }
        .app-sheet-title { display:flex; align-items:center; justify-content:space-between; }
        .app-sheet-title h2 { margin:0; font-size:17px; font-weight:700; letter-spacing:-.025em; }
        .app-sheet-body { flex:1; min-height:0; overflow-y:auto; overscroll-behavior:contain; padding:2px 15px calc(16px + env(safe-area-inset-bottom, 0px)); }
        /* wallet card, shared by the More sheet and the dashboard */
        .app-bank { position:relative; isolation:isolate; overflow:hidden; display:flex; align-items:center; justify-content:space-between; gap:12px; padding:13px 14px 13px 16px; border-radius:18px; color:#fff;
            background:var(--night); }
        .app-bars { position:absolute; z-index:-1; right:-12px; bottom:-10px; overflow:visible; fill:#8c3b20; }
        .app-bars-dot { fill:#f08a63; }
        .app-bank .app-bars { bottom:-52px; }
        .app-bank-text { min-width:0; }
        .app-bank-text small { display:block; font-size:12px; font-weight:500; line-height:1.3; }
        .app-bank-row { display:flex; align-items:center; gap:2px; }
        .app-bank-amt { min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:clamp(19px, 6vw, 23px); font-weight:800; line-height:1.3; letter-spacing:-.03em; font-variant-numeric:tabular-nums; transition:filter .25s; }
        .app-bank .app-eye { margin:-4px 0; color:#fff; }
        .app-bank a.app-bank-add { display:inline-flex; align-items:center; gap:6px; flex-shrink:0; height:38px; padding:0 15px 0 12px; border-radius:999px; background:var(--blue); color:#fff; font-size:13px; font-weight:700; text-decoration:none; transition:transform .15s; }
        .app-bank a.app-bank-add:active { transform:scale(.96); }
        .app-bank-add svg { width:15px; height:15px; }
        .app-bank-add:focus-visible, .app-bank .app-eye:focus-visible { outline:3px solid #fff; outline-offset:2px; }

        .app-eye { display:grid; place-items:center; width:36px; height:36px; flex-shrink:0; padding:0; border:0; border-radius:999px; background:transparent; color:var(--muted); cursor:pointer; }
        .app-eye svg { width:17px; height:17px; }
        .app-eye .slash { stroke-dasharray:26; stroke-dashoffset:26; transition:stroke-dashoffset .28s var(--ease); }
        .hide-balance .app-eye .slash { stroke-dashoffset:0; }
        .hide-balance [data-wallet-balance] { filter:blur(8px); user-select:none; }
        .app-sheet-group { margin-top:12px; padding-top:10px; border-top:1px solid var(--line); }
        .app-sheet-group h3 { margin:0 0 7px; font-size:11.5px; line-height:1.3; font-weight:700; color:var(--muted); }
        .app-sheet-grid { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:7px; }
        .app-item { display:flex; align-items:center; gap:8px; min-width:0; min-height:52px; padding:7px 10px 7px 9px; border:1px solid var(--line); border-radius:15px; background:var(--surface); color:var(--ink);
            font-size:13px; font-weight:600; line-height:1.2; text-decoration:none; transition:border-color .2s, transform .15s, background .2s; -webkit-tap-highlight-color:transparent; }
        .app-item:active { transform:scale(.97); background:var(--bg); }
        .app-item.is-active { border-color:var(--accent); background:var(--blue-t); color:var(--accent); }
        .app-item-ico { display:grid; place-items:center; width:34px; height:34px; flex-shrink:0; border-radius:50%; background:var(--peach); }
        .app-item-ico svg { filter:drop-shadow(0 3px 3px rgba(15,15,20,.16)); }
        .app-item-text { flex:1; min-width:0; }
        .app-item:last-child:nth-child(odd) { grid-column:1 / -1; }
        .app-item-go { width:12px !important; height:12px !important; flex-shrink:0; color:var(--muted); }
        .app-sheet.is-open .app-item { animation:app-rise .42s var(--ease) backwards; animation-delay:calc(var(--i) * 30ms + 90ms); }
        .app-item.is-soon { color:var(--muted); }
        .app-soon { display:block; width:max-content; margin-top:1px; padding:0 6px; line-height:1.45; border-radius:999px; background:var(--blue-t); color:var(--accent); font-size:10px; font-weight:700; }
        .app-sheet-out { display:flex; align-items:center; justify-content:center; gap:9px; width:100%; height:42px; margin-top:12px; border:0; border-radius:999px; background:var(--blue-t); color:var(--accent); font-size:13px; font-weight:700; cursor:pointer; }
        .app-sheet-out svg { width:18px; height:18px; }
        @media (max-width:385px) { .app-item-go { display:none; } }
        @media (max-width:359px) { .app-item { gap:8px; padding:8px; font-size:12px; } }

        /* ── main column ── */
        .app-main { display:flex; flex-direction:column; flex:1; min-width:0; overflow:hidden; }
        .app-top { display:flex; align-items:center; gap:8px; height:60px; padding:0 14px; flex-shrink:0; background:var(--surface); border-bottom:1px solid var(--line); }
        @media (min-width:640px)  { .app-top { padding:0 22px; gap:10px; } }
        @media (min-width:1024px) { .app-top { height:66px; padding:0 30px; } }
        .app-title { flex:1; min-width:0; }
        .app-title h1 { margin:0; font-size:16px; font-weight:800; letter-spacing:-.025em; color:var(--ink); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .app-title p { margin:1px 0 0; font-size:11.5px; color:var(--muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .app-top > .app-brand { flex:1; }
        .app-heading { margin:0 0 14px; font-size:18px; font-weight:800; letter-spacing:-.03em; line-height:1.2; color:var(--ink); }

        /* sun / moon */
        .app-sun { display:none; }
        .dark .app-sun { display:block; }
        .dark .app-moon { display:none; }
        [data-theme-toggle]:active svg { transform:rotate(40deg); }
        [data-theme-toggle] svg { transition:transform .35s var(--ease); }

        /* unread messages */
        .app-count { display:grid; place-items:center; min-width:20px; height:20px; padding:0 6px; flex-shrink:0; border-radius:99px; background:var(--blue); color:#fff; font-size:11px; font-weight:800; line-height:1; font-variant-numeric:tabular-nums; }
        .app-count[hidden] { display:none; }
        .app-chats { overflow:visible; } .app-chats .app-count { position:absolute; top:-5px; right:-5px; box-shadow:0 0 0 2px var(--surface); }
        @media (max-width:359px) { .app-top .app-brand b { display:none; } }

        /* phone wallet button */
        .app-round.app-wal { background:var(--mint-t); border-color:color-mix(in srgb, var(--mint) 35%, transparent); color:var(--mint); }

        /* balance chip: tap to add funds */
        .app-bal { display:inline-flex; align-items:center; gap:9px; height:38px; padding:0 4px 0 13px; border:1px solid color-mix(in srgb, var(--mint) 35%, transparent); border-radius:999px; background:var(--mint-t); color:var(--mint);
            font-size:12px; font-weight:800; font-variant-numeric:tabular-nums; text-decoration:none; white-space:nowrap; flex-shrink:0; transition:border-color .2s; }
        .app-bal:hover { border-color:var(--mint); }
        .app-bal i { display:grid; place-items:center; width:28px; height:28px; border-radius:999px; background:var(--blue); color:#fff; font-style:normal; }
        .app-bal svg { width:15px; height:15px; }

        .app-account { position:relative; flex-shrink:0; }
        .app-avatar-btn { display:flex; align-items:center; gap:10px; padding:0; border:0; background:transparent; color:var(--ink); cursor:pointer; }
        .app-avatar { display:grid; place-items:center; width:38px; height:38px; border-radius:999px; flex-shrink:0; background:var(--blue); color:#fff; font-size:12px; font-weight:800; transition:transform .2s var(--ease); }
        .app-avatar-btn:active .app-avatar { transform:scale(.92); }
        .app-account-name { text-align:left; line-height:1.25; }
        .app-account-name b { display:block; font-size:12.5px; }
        .app-account-name small { font-size:11px; color:var(--muted); }
        .app-burger { transition:background .2s; }
        .app-burger path { transform-box:view-box; transform-origin:center; transition:transform .3s var(--ease), opacity .2s; }
        [aria-expanded="true"] .app-burger { background:var(--blue-t); color:var(--accent); }
        [aria-expanded="true"] .app-burger path:nth-child(1) { transform:translateY(5px) rotate(45deg); }
        [aria-expanded="true"] .app-burger path:nth-child(2) { opacity:0; }
        [aria-expanded="true"] .app-burger path:nth-child(3) { transform:translateY(-5px) rotate(-45deg); }

        .app-menu { position:absolute; right:0; top:calc(100% + 12px); z-index:70; width:262px; max-width:calc(100vw - 28px); max-height:calc(100vh - 96px); max-height:calc(100dvh - 96px); overflow-y:auto;
            padding:6px; border:1px solid var(--line); border-radius:20px; background:var(--surface); visibility:hidden;
            box-shadow:0 30px 60px -18px rgba(15,15,20,.34); opacity:0; transform:translateY(-8px) scale(.95); transform-origin:top right;
            transition:opacity .18s, transform .28s var(--ease), visibility .28s; }
        .app-menu.is-open { opacity:1; transform:none; visibility:visible; }
        .app-menu.is-open > * { animation:app-rise .32s var(--ease) backwards; }
        .app-menu.is-open > *:nth-child(2) { animation-delay:.04s; }
        .app-menu.is-open > *:nth-child(3) { animation-delay:.08s; }
        .app-menu.is-open > *:nth-child(4) { animation-delay:.12s; }
        .app-menu-head { padding:10px 12px 11px; }
        .app-menu-head b, .app-menu-head span { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .app-menu-head b { font-size:14px; font-weight:700; }
        .app-menu-head span { margin-top:1px; font-size:12px; color:var(--muted); }
        .app-menu-group { padding:6px 0; border-top:1px solid var(--line); }
        .app-menu-group p { margin:4px 0 2px; padding:0 12px; font-size:11px; font-weight:700; color:var(--muted); }
        .app-menu a, .app-menu button { display:flex; align-items:center; gap:12px; width:100%; min-height:42px; padding:0 12px; border:0; border-radius:14px;
            background:transparent; color:var(--ink); font-size:13px; font-weight:500; text-align:left; text-decoration:none; cursor:pointer; transition:background .2s; }
        .app-menu a:hover, .app-menu button:hover { background:var(--bg); }
        .app-menu svg { width:18px; height:18px; flex-shrink:0; color:var(--accent); }
        .app-menu a small { margin-left:auto; font-size:12px; font-weight:700; color:var(--mint); font-variant-numeric:tabular-nums; white-space:nowrap; }
        .app-menu .app-danger { color:var(--accent); font-weight:700; }
        .app-menu .app-danger:hover { background:var(--blue-t); }

        .app-scroll { flex:1; overflow-y:auto; }
        .app-content { max-width:1400px; margin:0 auto; padding:13px 14px calc(var(--tabbar) + 24px + env(safe-area-inset-bottom, 0px)); }
        @media (min-width:640px)  { .app-content { padding:20px 22px calc(var(--tabbar) + 44px + env(safe-area-inset-bottom, 0px)); } }
        @media (min-width:1024px) { .app-content { padding:26px 30px 40px; } }
        .app-page > * { animation:app-rise .5s var(--ease) backwards; }
        .app-page > *:nth-child(2) { animation-delay:.06s; }
        .app-page > *:nth-child(n+3) { animation-delay:.12s; }
        .app-leaving .app-content { opacity:.35; filter:blur(1px); transition:opacity .2s, filter .2s; pointer-events:none; }
        .app-loader { position:fixed; inset:0; z-index:35; display:grid; place-items:center; pointer-events:none; opacity:0; transition:opacity .2s; }
        .app-leaving .app-loader { opacity:1; }
        .app-loader-box { display:flex; align-items:center; gap:12px; padding:14px 18px; border-radius:999px; background:var(--surface); border:1px solid var(--line);
            box-shadow:0 18px 40px -16px rgba(15,15,20,.35); font-size:13px; font-weight:700; color:var(--ink); transform:scale(.9); transition:transform .25s var(--ease); }
        .app-leaving .app-loader-box { transform:none; }
        .app-spinner { width:22px; height:22px; border-radius:999px; flex-shrink:0; border:3px solid var(--blue-t); border-top-color:var(--blue); animation:app-spin .7s linear infinite; }
        @keyframes app-spin { to { transform:rotate(360deg); } }
        .app-page-head { margin-bottom:16px; }
        .app-flash { display:flex; align-items:flex-start; gap:10px; margin-bottom:16px; padding:12px 14px; border-radius:16px;
            background:rgba(63,174,74,.12); border:1px solid rgba(63,174,74,.3); color:#166534; font-size:13px; font-weight:600; }
        .dark .app-flash { color:#86efac; }
        .app-foot { display:flex; flex-wrap:wrap; justify-content:space-between; gap:10px; margin-top:20px; padding-top:14px; border-top:1px solid var(--line); font-size:12px; color:var(--muted); }
        .app-foot a { color:inherit; text-decoration:none; margin-left:16px; }
        .app-foot a:hover { color:var(--ink); }

        /* ── phone bottom bar ── */
        .app-tabs { position:fixed; left:0; right:0; bottom:0; z-index:40; display:grid; grid-template-columns:repeat(5,minmax(0,1fr));
            height:calc(var(--tabbar) + env(safe-area-inset-bottom, 0px)); padding:0 8px env(safe-area-inset-bottom, 0px);
            background:var(--surface); border-top:1px solid var(--line); }
        @media (min-width:1024px) { .app-tabs { display:none; } }
        .app-tab { position:relative; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:2px; min-width:0; padding:0; border:0; background:transparent;
            color:var(--muted); text-decoration:none; cursor:pointer; transition:color .2s; -webkit-tap-highlight-color:transparent; }
        .app-tab-ico { display:flex; align-items:center; justify-content:center; width:60px; max-width:100%; height:42px; border-radius:999px; transition:background .25s, transform .25s var(--ease); }
        .app-tab-ico svg { flex-shrink:0; }
        .app-tab-label { font-size:11px; font-weight:600; white-space:nowrap; }
        .app-tab:active .app-tab-ico { transform:scale(.84); }
        .app-tab.is-active { color:var(--accent); }
        .app-tab.is-active .app-tab-label { font-weight:700; }
        .app-tab.is-active .app-tab-ico { background:var(--blue-t); }
        .app-tab.is-active .app-tab-ico svg { animation:app-hop .55s var(--ease) .15s backwards; }

        .app-tab:focus-visible, .app-link:focus-visible, .app-round:focus-visible, .app-menu a:focus-visible, .app-menu button:focus-visible, .app-avatar-btn:focus-visible { outline:3px solid var(--accent); outline-offset:-2px; }

        /* ── impersonation banner ── */
        .app-imp { position:fixed; inset:0 0 auto; z-index:80; display:flex; align-items:center; justify-content:center; gap:12px; padding:8px 16px; background:var(--amber); color:#451a03; font-size:12px; font-weight:700; }
        .app-imp button { padding:5px 10px; border:0; border-radius:999px; background:rgba(69,26,3,.15); font-weight:700; cursor:pointer; }
        .app-imp + .app-progress + .app-loader + .app-shell { padding-top:36px; }

        /* ── WhatsApp support button ── */
        .app-wa { position:fixed; right:14px; bottom:calc(var(--tabbar) + 14px + env(safe-area-inset-bottom, 0px)); z-index:45; display:flex; align-items:center; height:52px; padding:0 4px;
            border-radius:26px; background:var(--surface); color:var(--ink); text-decoration:none; font-size:13px; font-weight:700; box-shadow:0 0 0 1px var(--line), 0 12px 26px -10px rgba(15,15,20,.4);
            animation:app-wa-in .6s var(--ease) .6s backwards; transition:transform .2s var(--ease); }
        .app-wa:hover { transform:translateY(-2px); }
        .app-wa:active { transform:scale(.94); }
        .app-wa-ico { display:grid; place-items:center; width:44px; height:44px; border-radius:50%; background:#25d366; color:#fff; }
        .app-wa-label { max-width:0; overflow:hidden; white-space:nowrap; transition:max-width .35s var(--ease), margin .35s var(--ease); }
        @media (hover:hover) { .app-wa:hover .app-wa-label { max-width:150px; margin:0 14px 0 10px; } }
        @media (min-width:1024px) { .app-wa { right:26px; bottom:26px; } }
        /* The live chat button sits just above the bottom bar, and WhatsApp goes on top of it */
        .has-chat .app-wa { right:18px; bottom:calc(var(--tabbar) + 82px + env(safe-area-inset-bottom, 0px)); }
        @media (min-width:1024px) { .has-chat .app-wa { right:26px; bottom:94px; } }

        /* ── community popup: shows on every page load ── */
        .app-cm { position:fixed; inset:0; z-index:95; display:flex; align-items:flex-end; justify-content:center; visibility:hidden; }
        .app-cm.is-open { visibility:visible; }
        .app-cm-bg { position:absolute; inset:0; background:rgba(8,8,12,.55); opacity:0; transition:opacity .25s; }
        .app-cm.is-open .app-cm-bg { opacity:1; }
        .app-cm-box { position:relative; width:100%; max-height:92vh; max-height:92dvh; border-radius:28px 28px 0 0; overflow-y:auto; overscroll-behavior:contain; background:var(--surface); color:var(--ink);
            transform:translateY(100%); transition:transform .38s var(--ease); }
        .app-cm.is-open .app-cm-box { transform:none; }
        .app-cm-box:focus { outline:none; }
        /* The dark top: your bars with chat bubbles in front */
        .app-cm-top { position:relative; isolation:isolate; overflow:hidden; height:142px; background:var(--night); }
        .app-cm-top .app-bars { right:-8px; bottom:-12px; }
        .app-cm-x { position:absolute; z-index:2; top:12px; right:12px; display:grid; place-items:center; width:38px; height:38px; padding:0; border:0; border-radius:50%; background:#fff; color:#18181b; cursor:pointer; }
        .app-cm-chat { position:absolute; display:flex; align-items:center; gap:6px; height:32px; padding:0 13px; border-radius:16px; background:#fff; }
        .app-cm-chat i { display:block; height:6px; border-radius:3px; background:#e3e3e7; }
        .app-cm-chat.is-1 { left:20px; top:24px; border-bottom-left-radius:5px; }
        .app-cm-chat.is-2 { left:92px; top:63px; border-bottom-right-radius:5px; background:var(--blue); }
        .app-cm-chat.is-2 i { background:rgba(255,255,255,.75); }
        .app-cm-chat.is-3 { left:92px; top:102px; height:28px; border-bottom-left-radius:5px; }
        .app-cm-chat.is-3 i { width:6px; background:#a3a3ad; }
        .app-cm.is-open .app-cm-chat { animation:app-cm-pop .45s var(--ease) backwards; animation-delay:.25s; }
        .app-cm.is-open .app-cm-chat.is-2 { animation-delay:.5s; }
        .app-cm.is-open .app-cm-chat.is-3 { animation-delay:.75s; }
        .app-cm.is-open .app-cm-chat.is-3 i { animation:app-cm-dot 1.1s ease-in-out infinite; animation-delay:calc(var(--n) * .16s + 1s); }
        .app-cm-body { position:relative; padding:0 20px calc(14px + env(safe-area-inset-bottom, 0px)); }
        .app-cm-ico { position:relative; z-index:1; display:grid; place-items:center; width:58px; height:58px; margin:-29px 0 10px; border-radius:50%; background:#25d366; color:#fff; box-shadow:0 0 0 5px var(--surface); }
        .app-cm h2 { margin:0; font-size:18px; font-weight:800; letter-spacing:-.025em; }
        .app-cm p { margin:3px 0 0; font-size:12.5px; line-height:1.5; color:var(--muted); }
        .app-cm ul { display:grid; gap:9px; margin:13px 0 0; padding:0; list-style:none; }
        .app-cm li { display:flex; align-items:center; gap:10px; font-size:12.5px; font-weight:600; line-height:1.4; }
        .app-cm li span { display:grid; place-items:center; width:32px; height:32px; flex-shrink:0; border-radius:50%; background:var(--peach); color:var(--accent); }
        .app-cm-go { display:flex; align-items:center; justify-content:center; gap:8px; height:48px; margin-top:16px; border-radius:999px; background:var(--blue); color:#fff; font-size:14px; font-weight:700; text-decoration:none; transition:background .2s, transform .15s; }
        .app-cm-go:hover { background:var(--blue-2); }
        .app-cm-go:active { transform:scale(.98); }
        .app-cm-x:focus-visible, .app-cm-go:focus-visible, .app-cm-later:focus-visible, .app-join:focus-visible, .app-wa:focus-visible { outline:3px solid var(--accent); outline-offset:2px; }
        @keyframes app-cm-pop { from { opacity:0; transform:translateY(10px) scale(.8); } }
        @keyframes app-cm-dot { 50% { transform:translateY(-3px); } }
        @media (min-width:640px) {
            .app-cm { align-items:center; padding:16px; }
            .app-cm-box { max-width:370px; border-radius:28px; transform:translateY(12px) scale(.97); opacity:0; transition:transform .25s var(--ease), opacity .25s; }
            .app-cm.is-open .app-cm-box { opacity:1; }
        }
        /* Sell popup: the same box, with products being sold on top */
        .app-sp-item { position:absolute; display:flex; align-items:center; gap:9px; width:196px; height:40px; padding:0 8px; border-radius:14px; background:#fff; color:#177245; font-size:11px; font-weight:800; }
        .app-sp-item i { display:block; height:6px; border-radius:3px; background:#e3e3e7; }
        .app-sp-item i:first-child { width:24px; height:24px; border-radius:8px; background:#f5d5c7; }
        .app-sp-item span { margin-left:auto; padding:2px 9px; border-radius:99px; background:#e4f4eb; }
        .app-sp-item.is-1 { left:20px; top:20px; } .app-sp-item.is-2 { left:44px; top:68px; }
        .app-cm.is-open .app-sp-item { animation:app-cm-pop .45s var(--ease) .25s backwards; } .app-cm.is-open .app-sp-item.is-2 { animation-delay:.5s; }
        .app-cm .app-sp-ico { background:var(--blue); }
        @media (max-height:460px) { .app-sp-item { display:none; } }
        @media (prefers-reduced-motion:reduce) { .app-cm .app-sp-item { animation:none !important; } }
        @media (max-height:460px) { .app-cm-top { height:64px; } .app-cm-chat { display:none; } }
        @media (prefers-reduced-motion:reduce) { .app-cm-box, .app-cm-chat, .app-cm-chat i, .app-wa { animation:none !important; transition:none !important; } }
        .app-cm-later { width:100%; height:44px; margin-top:4px; border:0; border-radius:999px; background:transparent; color:var(--muted); font-size:13px; font-weight:700; cursor:pointer; }
        .app-cm-later:hover { color:var(--ink); background:var(--bg); }

        /* ── progress bar + ripple ── */
        .app-progress { position:fixed; top:0; left:0; z-index:90; height:3px; width:0; background:linear-gradient(90deg,var(--blue),var(--amber));
            border-radius:0 3px 3px 0; opacity:0; transition:width 1.2s cubic-bezier(.1,.6,.2,1), opacity .2s; }
        .app-leaving .app-progress { opacity:1; width:85%; }
        .app-ripple { position:relative; overflow:hidden; }
        .app-ripple-dot { position:absolute; border-radius:999px; pointer-events:none; transform:scale(0); background:currentColor; opacity:.16; animation:app-ripple .55s ease-out forwards; }

        @keyframes app-rise     { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:none; } }
        @keyframes app-slide-in { from { opacity:0; transform:translateX(-10px); } to { opacity:1; transform:none; } }
        @keyframes app-hop      { 0% { transform:scale(.75); } 55% { transform:translateY(-4px) scale(1.1); } }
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
            .app-content { padding-left:10px; padding-right:10px; }
            .app-brand b { font-size:16px; }
            .app-tab-label { font-size:10.5px; }
        }
        @media (min-width:1024px) and (max-width:1199px) { .app-side { width:240px; } }
        @media (min-width:1600px) { .app-content { max-width:1500px; padding:30px 38px 48px; } .app-side { width:290px; } }
        @media (max-height:500px) and (max-width:1023px) {
            :root { --tabbar:54px; }
            .app-tab-label { display:none; }
        }
    </style>

    @stack('head')
</head>

<body class="app-body font-sans antialiased">

@php
    // Selling. $shop is this user's seller row, or null when they have not applied yet.
    $canSell = Route::has('seller.index') && auth()->check();
    $shop    = $canSell ? rescue(fn () => \Illuminate\Support\Facades\DB::table('sellers')->where('user_id', auth()->id())->first(['status']), false, false) : false;
    $sellName = $shop && $shop->status === 'approved' ? __('My shop') : __('Sell');

    $canChat = Route::has('chats.index') && auth()->check();
    $unread  = $canChat ? rescue(fn () => \App\Http\Controllers\SellerChatController::unreadFor((int) auth()->id()), 0, false) : 0;

    $navGroups = [
        __('Menu') => [
            ['label' => __('Overview'),        'route' => 'dashboard',          'icon' => 'home'],
            ['label' => __('Virtual numbers'), 'route' => 'numbers.index',      'icon' => 'hash'],
            ['label' => __('Logs store'),      'route' => 'logs.index',         'icon' => 'bag'],
            ['label' => __('Websites'),        'route' => 'websites.index',     'icon' => 'site'],
            ...($canSell ? [['label' => $sellName, 'route' => 'seller.index', 'icon' => 'shop']] : []),
        ],
        __('Account') => [
            ['label' => __('Orders'),          'route' => 'orders.index',       'icon' => 'box'],
            ...($canChat ? [['label' => __('Messages'), 'route' => 'chats.index', 'icon' => 'mail', 'count' => true]] : []),
            ['label' => __('Add funds'),       'route' => 'wallet.index',       'icon' => 'wallet'],
            ['label' => __('Transactions'),    'route' => 'transactions.index', 'icon' => 'swap'],
            ['label' => __('Affiliates'),      'route' => 'affiliates.index',   'icon' => 'users'],
            ['label' => __('Settings'),        'route' => 'settings.index',     'icon' => 'cog'],
        ],
        __('Help') => [
            ['label' => __('Support'),         'route' => 'support.index',      'icon' => 'chat'],
            ...($canSell ? [['label' => __('Report a problem'), 'route' => 'seller.reports', 'icon' => 'flag']] : []),
        ],
    ];

    // Phone bottom bar. "More" is added after these and opens the full menu.
    $bottomNav = [
        ['label' => __('Home'),     'route' => 'dashboard',     'art' => 'home'],
        ['label' => __('Numbers'),  'route' => 'numbers.index', 'art' => 'phone'],
        ['label' => __('Buy Logs'), 'route' => 'logs.index',    'art' => 'bag'],
        ['label' => __('Orders'),   'route' => 'orders.index',  'art' => 'orders'],
    ];

    // Colour icons for the phone bar, drawn here so they look the same on every phone.
    $art = [
        'home'   => '<path d="M21 8V5.500h3.500V11z" fill="#9c320e"/><path d="M7 14 16 6.500 25 14v11a3 3 0 0 1-3 3H10a3 3 0 0 1-3-3z" fill="url(#nv-wall)"/><path d="M13 28v-6a3 3 0 0 1 6 0v6z" fill="#b5390f"/><path d="M4.800 15.200 14.700 6.500a2 2 0 0 1 2.600 0l9.900 8.700" fill="none" stroke="url(#nv-red)" stroke-width="3.800" stroke-linecap="round" stroke-linejoin="round"/>',
        'phone'  => '<rect x="7.500" y="3" width="17" height="26" rx="5" fill="url(#nv-blue)"/><rect x="10" y="6.500" width="12" height="16.500" rx="2.500" fill="#fff"/><path d="M14.900 10.800l-1 8M18.600 10.800l-1 8M12.600 13.400h7.200M12.200 16.400h7.200" fill="none" stroke="#d24417" stroke-width="1.600" stroke-linecap="round"/><path d="M14.300 26h3.400" stroke="#fff" stroke-width="1.700" stroke-linecap="round"/>',
        'bag'    => '<path d="M11.200 13V9.800a4.800 4.800 0 0 1 9.600 0V13" fill="none" stroke="#7a3a22" stroke-width="2.400" stroke-linecap="round"/><path d="M8.300 10.500h15.400a2.500 2.500 0 0 1 2.500 2.200l1.200 12a3.300 3.300 0 0 1-3.300 3.700H7.900a3.300 3.300 0 0 1-3.300-3.700l1.200-12a2.500 2.500 0 0 1 2.500-2.200z" fill="url(#nv-violet)"/><circle cx="11.200" cy="14.300" r="1.300" fill="#fff"/><circle cx="20.800" cy="14.300" r="1.300" fill="#fff"/><path d="M11.500 19.500a5 5 0 0 0 9 0" fill="none" stroke="#fff" stroke-width="2.200" stroke-linecap="round"/>',
        'orders' => '<rect x="5.500" y="5" width="21" height="24" rx="5" fill="url(#nv-amber)"/><rect x="8.500" y="9" width="15" height="17" rx="2.500" fill="#fff"/><rect x="11" y="3" width="10" height="6" rx="3" fill="#6b2f1b"/><path d="m11.300 14.300 1.300 1.300 2.300-2.600M11.300 20.300l1.300 1.300 2.300-2.600" fill="none" stroke="#d24417" stroke-width="1.700" stroke-linecap="round" stroke-linejoin="round"/><path d="M17.500 14.800h3.300M17.500 20.800h3.300" stroke="#e6d2c8" stroke-width="1.800" stroke-linecap="round"/>',
        'more'   => '<rect x="4" y="4" width="11" height="11" rx="3.8" fill="url(#nv-red)"/><rect x="17" y="4" width="11" height="11" rx="3.8" fill="url(#nv-blue)"/><rect x="4" y="17" width="11" height="11" rx="3.8" fill="url(#nv-amber)"/><rect x="17" y="17" width="11" height="11" rx="5.5" fill="url(#nv-green)"/>',
        'wallet' => '<path d="M7 9.5 20.5 4.3a2.2 2.2 0 0 1 3 2v4z" fill="#a8390f"/><rect x="3.5" y="8.5" width="25" height="19" rx="5" fill="url(#nv-green)"/><path d="M28.5 14.5H22a3.7 3.7 0 0 0 0 7.4h6.5z" fill="#fff"/><circle cx="22.4" cy="18.2" r="1.7" fill="#d24417"/>',
        'swap'   => '<circle cx="16" cy="16" r="12.5" fill="url(#nv-teal)"/><path d="M10 13.2h11.5M18.5 10l3.2 3.2-3.2 3.2M22 19.4H10.5M13.5 16.2l-3.2 3.2 3.2 3.2" fill="none" stroke="#fff" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"/>',
        'gift'   => '<rect x="5.5" y="14" width="21" height="14.5" rx="3.5" fill="url(#nv-red)"/><rect x="3.5" y="9.5" width="25" height="7" rx="2.5" fill="#f49b76"/><path d="M13.7 9.5h4.6v19h-4.6z" fill="url(#nv-amber)"/><path d="M16 9.5c-1.5-4-4-6-6.3-5.2-2.4 1-1.7 5.2 6.3 5.2zM16 9.5c1.5-4 4-6 6.3-5.2 2.4 1 1.7 5.2-6.3 5.2z" fill="none" stroke="#e8894f" stroke-width="2.2" stroke-linejoin="round"/>',
        'chat'   => '<path d="M16 4.5c7.2 0 12.5 4.6 12.5 10.5S23.2 25.5 16 25.5c-1.3 0-2.6-.2-3.8-.5l-5.4 2.8a.8.8 0 0 1-1.1-.9l.9-4.5C4.6 20.5 3.5 17.900 3.500 15 3.500 9.100 8.800 4.500 16 4.500z" fill="url(#nv-blue)"/><circle cx="10.8" cy="15" r="1.8" fill="#fff"/><circle cx="16" cy="15" r="1.8" fill="#fff"/><circle cx="21.2" cy="15" r="1.8" fill="#fff"/>',
        'grow'   => '<rect x="3.5" y="3.5" width="25" height="25" rx="7" fill="url(#nv-pink)"/><path d="M8.500 21.500l5-5.500 3.700 3.500 6.300-8" fill="none" stroke="#fff" stroke-width="2.600" stroke-linecap="round" stroke-linejoin="round"/><path d="M18.800 10.800l5-.3.200 5" fill="none" stroke="#fff" stroke-width="2.600" stroke-linecap="round" stroke-linejoin="round"/>',
        'spark'  => '<path d="M18.500 6.500c1.200 6 3.500 8.300 9.500 9.500-6 1.200-8.300 3.500-9.500 9.500-1.200-6-3.500-8.300-9.500-9.500 6-1.200 8.300-3.500 9.500-9.500z" fill="url(#nv-amber)" stroke="url(#nv-amber)" stroke-width="1.500" stroke-linejoin="round"/><path d="M8.500 3.500c.6 2.900 1.600 3.900 4.500 4.500-2.900.6-3.900 1.600-4.500 4.500C7.900 9.600 6.900 8.600 4 8c2.900-.6 3.900-1.600 4.500-4.500zM8 20.500c.5 2.400 1.300 3.200 3.700 3.700-2.400.5-3.200 1.300-3.700 3.700-.5-2.400-1.300-3.200-3.700-3.700 2.400-.5 3.200-1.300 3.700-3.700z" fill="#ff9d6b"/>',
        'ticket' => '<g transform="rotate(-18 16 16)"><path d="M5.500 8.500h21A2.500 2.500 0 0 1 29 11v2.300a2.800 2.800 0 0 0 0 5.400V21a2.500 2.500 0 0 1-2.500 2.500h-21A2.500 2.500 0 0 1 3 21v-2.300a2.800 2.800 0 0 0 0-5.400V11a2.500 2.500 0 0 1 2.500-2.500z" fill="url(#nv-teal)"/><path d="M20.500 11v10" stroke="#fff" stroke-width="1.800" stroke-linecap="round" stroke-dasharray=".1 3.300"/><path d="M8 13.800h8M8 18.200h5" stroke="#fff" stroke-width="2.200" stroke-linecap="round"/></g>',
        'web'    => '<rect x="3" y="5" width="26" height="22" rx="5" fill="url(#nv-red)"/><path d="M3 12h26v10a5 5 0 0 1-5 5H8a5 5 0 0 1-5-5z" fill="#fff"/><circle cx="7.500" cy="8.500" r="1.300" fill="#fff"/><circle cx="11.500" cy="8.500" r="1.300" fill="#fff"/><rect x="7" y="15" width="8.500" height="8.500" rx="2" fill="#f49b76"/><path d="M18.500 16.500H25M18.500 20h4.500" stroke="#8a4a31" stroke-width="2" stroke-linecap="round"/>',
        'net'    => '<rect x="4" y="5" width="24" height="10" rx="3.600" fill="url(#nv-blue)"/><rect x="4" y="17" width="24" height="10" rx="3.600" fill="#8a4a31"/><circle cx="9.300" cy="10" r="1.800" fill="#fff"/><circle cx="9.300" cy="22" r="1.800" fill="#fff"/><path d="M15 10h8M15 22h8" stroke="#fff" stroke-width="2.200" stroke-linecap="round"/>',
        'track'  => '<path d="M14.500 3.500 25.500 9v11.500L14.500 26 3.500 20.500V9z" fill="#d99a5b"/><path d="M14.500 14.500V26l-11-5.500V9z" fill="#c07f40"/><path d="M14.500 3.500 25.500 9l-11 5.500L3.500 9z" fill="#efbd84"/><path d="m9 6.250 11 5.500v4l-2.500 1.200v-4L6.500 7.500z" fill="#a5672c"/><path d="m25.500 25.500 3 3" stroke="#7a3a22" stroke-width="3.600" stroke-linecap="round"/><circle cx="21.500" cy="21.500" r="5.700" fill="#fdeee7" stroke="url(#nv-blue)" stroke-width="2.600"/>',
        'plane'  => '<path d="M29 4 3.200 13.600a.7.7 0 0 0 0 1.300l7.600 2.900z" fill="#f7b79a"/><path d="M29 4 10.800 17.800l1.700 8.700z" fill="#8f2d0b"/><path d="M29 4 12.500 26.500l4.700-5z" fill="#e2693c"/><path d="M29 4 15 19.700l8.300 6.500a.8.8 0 0 0 1.300-.5z" fill="url(#nv-blue)"/>',
        'key'    => '<path d="M17.500 14.500 5.800 26.200M9.300 22.700l3.300 3.300M13 19l2.600 2.600" fill="none" stroke="#d9682e" stroke-width="3.600" stroke-linecap="round" stroke-linejoin="round"/><circle cx="21" cy="11" r="8" fill="url(#nv-amber)"/><circle cx="22.700" cy="9.300" r="2.700" fill="#fff"/>',
        'group'  => '<circle cx="21.5" cy="10.5" r="4.500" fill="#d24417"/><path d="M14 26.500c0-5.500 3-9 7.500-9s7.500 3.500 7.500 8a2 2 0 0 1-2 2H15a1 1 0 0 1-1-1z" fill="#d24417"/><circle cx="11.500" cy="10" r="5.500" fill="url(#nv-green)"/><path d="M2.500 26c0-5.500 3.700-9 9-9s9 3.500 9 9a2.200 2.200 0 0 1-2.200 2.200H4.700A2.200 2.200 0 0 1 2.500 26z" fill="url(#nv-green)" stroke="#fff" stroke-width="1.200"/>',
        'shop'   => '<path d="M6 13h20v12.500a3 3 0 0 1-3 3H9a3 3 0 0 1-3-3z" fill="#fbd9ca"/><rect x="9" y="19" width="6" height="5" rx="1.400" fill="#fff"/><path d="M18 28.500V21a2 2 0 0 1 2-2h1a2 2 0 0 1 2 2v7.500z" fill="#b5390f"/><path d="M7.500 4h17a2 2 0 0 1 1.900 1.400L29 13H3l2.600-7.600A2 2 0 0 1 7.500 4z" fill="url(#nv-red)"/><path d="M3 13a3.250 3.250 0 0 0 6.500 0zM16 13a3.250 3.250 0 0 0 6.500 0z" fill="#c93f12"/><path d="M9.500 13a3.250 3.250 0 0 0 6.500 0zM22.500 13a3.250 3.250 0 0 0 6.500 0z" fill="#ffb989"/>',
        'mail'   => '<path d="M4 9a4 4 0 0 1 4-4h12a4 4 0 0 1 4 4v7a4 4 0 0 1-4 4h-7l-5.200 4a.8.8 0 0 1-1.300-.6V20A4 4 0 0 1 4 16z" fill="url(#nv-violet)"/><path d="M13 15a3.500 3.500 0 0 1 3.500-3.500H25a3.500 3.500 0 0 1 3.500 3.500v6a3.500 3.500 0 0 1-3 3.460V27.500a.8.8 0 0 1-1.300.6l-4.400-3.600h-3.300A3.500 3.500 0 0 1 13 21z" fill="url(#nv-red)" stroke="#fff" stroke-width="1.200"/><path d="M17 16.500h7.500M17 20h4.500" stroke="#fff" stroke-width="1.900" stroke-linecap="round"/>',
        'flag'   => '<path d="M8 4v24" stroke="#7a3a22" stroke-width="3" stroke-linecap="round"/><path d="M9.500 5.500h15a1.500 1.500 0 0 1 1.200 2.400L22.500 12l3.200 4.100a1.500 1.500 0 0 1-1.200 2.400h-15z" fill="url(#nv-red)"/>',
        'cog'    => '<path d="M16 5v22M5 16h22M8.200 8.200l15.600 15.600M23.800 8.200 8.200 23.800" stroke="#7d5a4b" stroke-width="5" stroke-linecap="round"/><circle cx="16" cy="16" r="9" fill="url(#nv-slate)"/><circle cx="16" cy="16" r="3.800" fill="#fff"/>',
    ];

    // The More sheet on phones. Add a page here and it appears as a card.
    $moreGroups = [
        __('Services') => [
            ['label' => __('Numbers'),         'route' => 'numbers.index',      'art' => 'phone',  'c' => '#d9562a'],
            ['label' => __('Logs store'),      'route' => 'logs.index',         'art' => 'bag',    'c' => '#8a4a31'],
            ...($canSell ? [['label' => $sellName, 'route' => 'seller.index', 'art' => 'shop', 'c' => '#c93f12']] : []),
            ['label' => __('Proxies'),        'route' => 'proxies.index',     'art' => 'net',    'c' => '#8a4a31'],
            ['label' => __('Websites'),       'route' => 'websites.index',    'art' => 'web',    'c' => '#c93f12'],
            // These show "Soon" until a route with that name exists, then become links by themselves.
            ['label' => __('Telegram'),       'route' => 'telegram.index',    'art' => 'plane',  'c' => '#d9562a'],
            ['label' => __('Grow followers'), 'route' => 'followers.index',   'art' => 'grow',   'c' => '#e0693c'],
            ['label' => __('Playground'),     'route' => 'playground.index',  'art' => 'spark',  'c' => '#e8894f'],
            ['label' => __('Tickets'),        'route' => 'tickets.index',     'art' => 'ticket', 'c' => '#a65a3c'],
            ['label' => __('Tracking'),       'route' => 'tracking.index',    'art' => 'track',  'c' => '#c07f40'],
        ],
        __('Account') => [
            ['label' => __('Orders'),          'route' => 'orders.index',       'art' => 'orders', 'c' => '#e8894f'],
            ...($canChat ? [['label' => __('Messages'), 'route' => 'chats.index', 'art' => 'mail', 'c' => '#d9562a', 'count' => true]] : []),
            ['label' => __('Add funds'),       'route' => 'wallet.index',       'art' => 'wallet', 'c' => '#22a565'],
            ['label' => __('Transactions'),    'route' => 'transactions.index', 'art' => 'swap',   'c' => '#a65a3c'],
            ['label' => __('Settings'),        'route' => 'settings.index',     'art' => 'cog',    'c' => '#8a7469'],
        ],
        __('Earn & help') => [
            ['label' => __('Refer & earn'),    'route' => 'affiliates.index',   'art' => 'gift',   'c' => '#c93f12'],
            ['label' => __('Support'),         'route' => 'support.index',      'art' => 'chat',   'c' => '#d9562a'],
            ...($canSell ? [['label' => __('Report a problem'), 'route' => 'seller.reports', 'art' => 'flag', 'c' => '#c93f12']] : []),
            ['label' => __('Our community'),   'url'   => 'group',              'art' => 'group',  'c' => '#22a565'],
        ],
    ];

    // orders.index -> orders.*, so detail pages keep their tab highlighted.
    // Sell and Report a problem share the name "seller", so Sell only lights up on its own page.
    $isOn = fn (string $route) => $route === 'seller.index'
        ? request()->routeIs('seller.index')
        : request()->routeIs($route, Str::beforeLast($route, '.index') . '.*');

    $icons = [
        'home'   => '<path d="M4 10.5 12 4l8 6.5V19a1.5 1.5 0 0 1-1.5 1.5H15v-5.5a3 3 0 0 0-6 0v5.5H5.5A1.5 1.5 0 0 1 4 19z"/>',
        'hash'   => '<path d="M4 9h16M4 15h16M10 3 8 21M16 3l-2 18"/>',
        'bag'    => '<path d="M6.5 8h11l1.2 10.4A2.3 2.3 0 0 1 16.4 21H7.6a2.3 2.3 0 0 1-2.3-2.6z"/><path d="M9.5 11a2.5 2.5 0 0 0 5 0"/>',
        'wallet' => '<rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10h18"/><circle cx="17" cy="14.5" r="1.2"/>',
        'swap'   => '<path d="M7 4 3 8l4 4"/><path d="M3 8h13"/><path d="m17 20 4-4-4-4"/><path d="M21 16H8"/>',
        'box'    => '<path d="m12 3 8 4.5v9L12 21l-8-4.5v-9z"/><path d="m4 7.5 8 4.5 8-4.5M12 12v9"/>',
        'users'  => '<circle cx="9" cy="8" r="3.2"/><path d="M3.5 20a5.5 5.5 0 0 1 11 0"/><path d="M16 5.2a3.2 3.2 0 0 1 0 6M18.5 20a5.5 5.5 0 0 0-3-4.9"/>',
        'chat'   => '<path d="M21 12a8.5 8.5 0 0 1-12.6 7.4L3.5 21l1.500-4.900A8.5 8.5 0 1 1 21 12Z"/>',
        'user'   => '<circle cx="12" cy="8" r="4"/><path d="M4.500 20.500a7.500 7.500 0 0 1 15 0"/>',
        'logout' => '<path d="M10 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h4"/><path d="m15.500 16.500 4.500-4.500-4.500-4.500M20 12H9.500"/>',
        'cog'    => '<circle cx="12" cy="12" r="3.2"/><path d="M12 3v2.2M12 18.8V21M21 12h-2.2M5.2 12H3M18.4 5.6l-1.6 1.6M7.2 16.8l-1.6 1.6M18.4 18.4l-1.6-1.6M7.2 7.2 5.6 5.6"/>',
        'shop'   => '<path d="M4 9.500 5.500 4h13L20 9.500M4 9.500a2.700 2.700 0 0 0 5.300 0 2.700 2.700 0 0 0 5.400 0 2.700 2.700 0 0 0 5.300 0M5.500 12.500V20h13v-7.500M10 20v-4.500h4V20"/>',
        'mail'   => '<path d="M4 6.500A2.500 2.500 0 0 1 6.500 4h11A2.500 2.500 0 0 1 20 6.500v7a2.500 2.500 0 0 1-2.500 2.500H11l-4.500 4v-4A2.500 2.500 0 0 1 4 13.500zM8 8.500h8M8 12h5"/>',
        'flag'   => '<path d="M6 21V4M6 5h11.500l-2.500 4 2.500 4H6"/>',
        'site'   => '<rect x="3" y="4.500" width="18" height="15" rx="3"/><path d="M3 9.500h18M6.500 7h.1M9.500 7h.1"/>',
        'menu'   => '<path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/>',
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
    $wa = fn (int $n) => '<svg viewBox="0 0 24 24" width="' . $n . '" height="' . $n . '" style="display:block;flex-shrink:0;width:' . $n . 'px !important;height:' . $n . 'px !important;max-width:none !important" fill="currentColor" aria-hidden="true"><path d="M17.5 14.4c-.3-.1-1.8-.9-2-1-.3-.1-.5-.1-.7.1-.2.3-.8 1-.9 1.2-.2.2-.3.2-.6.1-.3-.1-1.3-.5-2.4-1.5-.9-.8-1.5-1.8-1.7-2-.2-.3 0-.5.1-.6l.4-.5c.2-.2.2-.3.3-.5.1-.2 0-.4 0-.5-.1-.1-.7-1.6-.9-2.2-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.1.2 2.1 3.2 5.1 4.5 2.5 1 3 .8 3.5.8.6-.1 1.8-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.2-.3-.3-.6-.4ZM12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2c-1.5 0-3-.4-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Z"/></svg>';

    $balanceText = config('services.numbers.currency.symbol', '₦') . number_format((float) ($user->wallet_balance ?? 0), 2);
    $homeUrl     = Route::has('dashboard') ? route('dashboard') : url('/');
    $link        = fn (string $route) => Route::has($route) ? route($route) : '#';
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
            <a href="{{ $homeUrl }}" class="app-brand">
                <span class="app-brand-mark"><svg viewBox="0 0 24 24" width="22" height="22" style="display:block;width:22px !important;height:22px !important;max-width:none !important" fill="none" aria-hidden="true"><path d="M5 16.5v-2M9 16.5v-5M13 16.5v-8" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/><circle cx="18" cy="6.5" r="3.4" fill="currentColor"/><path d="m16.7 6.5 1 1 1.6-1.9" stroke="#D24417" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                <b>{{ config('app.name', 'Tavinzos') }}</b>
            </a>
        </div>

        <a href="{{ $walletUrl }}" class="app-wallet" aria-label="{{ __('Wallet balance') }} · {{ __('Add funds') }}">
            <span class="app-wallet-text">
                <small>{{ __('Wallet balance') }}</small>
                <span class="app-wallet-amt" style="display:block" data-wallet-balance data-count-up>{{ $balanceText }}</span>
            </span>
            <span class="app-wallet-plus" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></span>
        </a>

        <nav class="app-nav" id="app-nav">
            <span class="app-glider" aria-hidden="true"></span>
            @php $n = 0; @endphp
            @foreach ($navGroups as $heading => $items)
                <p class="app-nav-head">{{ $heading }}</p>
                @foreach ($items as $item)
                    @php $active = $isOn($item['route']); @endphp
                    <a href="{{ $link($item['route']) }}" data-nav
                       class="app-link {{ $active ? 'is-active' : '' }}" style="--i: {{ $n++ }}"
                       @if ($active) aria-current="page" @endif>
                        <span class="app-link-ico">{!! $svg($item['icon']) !!}</span>
                        <span class="app-link-text">{{ $item['label'] }}</span>
                        @if (! empty($item['count']))<b class="app-count" data-chat-count @if (! $unread) hidden @endif>{{ $unread }}</b>@endif
                    </a>
                @endforeach
            @endforeach
        </nav>

        <div class="app-help">
            <a href="{{ $groupUrl }}" target="_blank" rel="noopener" class="app-join">
                <span class="app-join-ico">{!! $wa(20) !!}</span>
                <span class="app-join-text"><b>{{ $groupLabel }}</b><small>{{ __('Updates and quick help') }}</small></span>
                <svg viewBox="0 0 24 24" width="14" height="14" style="width:14px !important;height:14px !important;flex-shrink:0" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
            </a>
        </div>
    </aside>

    {{-- ───────────────── Main column ───────────────── --}}
    <div class="app-main">

        <header class="app-top">
            <a href="{{ $homeUrl }}" class="app-brand app-mobile-only">
                <span class="app-brand-mark"><svg viewBox="0 0 24 24" width="22" height="22" style="display:block;width:22px !important;height:22px !important;max-width:none !important" fill="none" aria-hidden="true"><path d="M5 16.5v-2M9 16.5v-5M13 16.5v-8" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/><circle cx="18" cy="6.5" r="3.4" fill="currentColor"/><path d="m16.7 6.5 1 1 1.6-1.9" stroke="#D24417" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                <b>{{ config('app.name', 'Tavinzos') }}</b>
            </a>

            <div class="app-title app-desktop-only">
                <h1>@hasSection('title')@yield('title')@else{{ __('Overview') }}@endif</h1>
                <p>{{ $greeting }}, {{ $firstName }} · {{ now()->translatedFormat('l, j F') }}</p>
            </div>

            <button type="button" class="app-round app-ripple" data-theme-toggle aria-label="{{ __('Toggle dark mode') }}">
                <svg class="app-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5a8.5 8.5 0 1 0 10.7 10.7Z"/></svg>
                <svg class="app-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2.5v2M12 19.5v2M21.5 12h-2M4.5 12h-2M18.4 5.6l-1.4 1.4M7 17l-1.4 1.4M18.4 18.4 17 17M7 7 5.6 5.6"/></svg>
            </button>

            @if ($canChat)
                <a href="{{ route('chats.index') }}" class="app-round app-chats" aria-label="{{ __('Messages') }}">{!! $svg('mail') !!}<b class="app-count" data-chat-count @if (! $unread) hidden @endif>{{ $unread }}</b></a>
            @endif

            {{-- Wallet: round button on phones, balance chip on computers --}}
            <a href="{{ $walletUrl }}" class="app-round app-ripple app-wal app-mobile-only" aria-label="{{ __('Add funds') }}">{!! $svg('wallet') !!}</a>
            <a href="{{ $walletUrl }}" class="app-bal app-desktop-only" aria-label="{{ __('Wallet balance') }} · {{ __('Add funds') }}">
                <span data-wallet-balance>{{ $balanceText }}</span>
                <i aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></i>
            </a>

            <div class="app-account" id="account-menu">
                <button type="button" class="app-avatar-btn" data-menu-button aria-expanded="false" aria-controls="account-panel" aria-label="{{ __('Account menu') }}">
                    <span class="app-round app-burger app-mobile-only">{!! $svg('menu') !!}</span>
                    <span class="app-avatar app-desktop-only">{{ $initials }}</span>
                    <span class="app-account-name app-desktop-only">
                        <b>{{ $userName }}</b>
                        <small>{{ __('Member') }}</small>
                    </span>
                </button>

                <div class="app-menu" id="account-panel" data-menu-panel>
                    <div class="app-menu-head">
                        <b>{{ $userName }}</b>
                        <span>{{ $user->email ?? '' }}</span>
                    </div>
                    <div class="app-menu-group">
                        <p>{{ __('Account') }}</p>
                        <a href="{{ $link('profile.edit') }}">{!! $svg('user') !!} {{ __('Profile & settings') }}</a>
                        <a href="{{ $link('orders.index') }}">{!! $svg('box') !!} {{ __('My orders') }}</a>
                        <a href="{{ $walletUrl }}">{!! $svg('wallet') !!} {{ __('Wallet') }} <small data-wallet-balance>{{ $balanceText }}</small></a>
                    </div>
                    <div class="app-menu-group">
                        <p>{{ __('Help') }}</p>
                        <a href="{{ $link('support.index') }}">{!! $svg('chat') !!} {{ __('Support') }}</a>
                        <a href="{{ $groupUrl }}" target="_blank" rel="noopener">{!! $svg('users') !!} {{ __('Join our community') }}</a>
                    </div>
                    <div class="app-menu-group" style="padding-bottom:0">
                        <form method="POST" action="{{ $link('logout') }}">
                            @csrf
                            <button type="submit" class="app-danger">{!! $svg('logout') !!} {{ __('Log out') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="app-scroll scroll-y" id="app-scroll">
            <div class="app-content app-page">
                {{-- Phones show the logo in the top bar, so the page title goes here --}}
                @if (! request()->routeIs('dashboard'))
                    @hasSection('title')
                        <h1 class="app-heading app-mobile-only">@yield('title')</h1>
                    @endif
                @endif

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

        {{-- ═══════════ Phone bottom bar ═══════════ --}}
        <nav class="app-tabs" aria-label="{{ __('Primary') }}">
            <svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
                <linearGradient id="nv-red" x1="0" y1="0" x2=".4" y2="1"><stop stop-color="#f0774a"/><stop offset="1" stop-color="#c93f12"/></linearGradient>
                <linearGradient id="nv-wall" x1="0" y1="0" x2=".4" y2="1"><stop stop-color="#fbe4da"/><stop offset="1" stop-color="#f5c6b2"/></linearGradient>
                <linearGradient id="nv-blue" x1="0" y1="0" x2=".4" y2="1"><stop stop-color="#f28c61"/><stop offset="1" stop-color="#d24417"/></linearGradient>
                <linearGradient id="nv-violet" x1="0" y1="0" x2=".4" y2="1"><stop stop-color="#b8694a"/><stop offset="1" stop-color="#7a3a22"/></linearGradient>
                <linearGradient id="nv-amber" x1="0" y1="0" x2=".4" y2="1"><stop stop-color="#ffb989"/><stop offset="1" stop-color="#e8773a"/></linearGradient>
                <linearGradient id="nv-green" x1="0" y1="0" x2=".4" y2="1"><stop stop-color="#f5a27a"/><stop offset="1" stop-color="#d24417"/></linearGradient>
                <linearGradient id="nv-pink" x1="0" y1="0" x2=".4" y2="1"><stop stop-color="#f58a5e"/><stop offset="1" stop-color="#c93f12"/></linearGradient>
                <linearGradient id="nv-teal" x1="0" y1="0" x2=".4" y2="1"><stop stop-color="#b06a4c"/><stop offset="1" stop-color="#6b2f1b"/></linearGradient>
                <linearGradient id="nv-slate" x1="0" y1="0" x2=".4" y2="1"><stop stop-color="#c2a496"/><stop offset="1" stop-color="#7d5a4b"/></linearGradient>
            </defs></svg>
            @php $inBar = false; @endphp
            @foreach ($bottomNav as $item)
                @php
                    $active = $isOn($item['route']);
                    $inBar  = $inBar || $active;
                @endphp
                <a href="{{ $link($item['route']) }}" data-nav class="app-tab {{ $active ? 'is-active' : '' }}"
                   @if ($active) aria-current="page" @endif>
                    <span class="app-tab-ico" aria-hidden="true"><svg viewBox="0 0 32 32" width="32" height="32" style="display:block;width:32px !important;height:32px !important;max-width:none !important">{!! $art[$item['art']] !!}</svg></span>
                    <span class="app-tab-label">{{ $item['label'] }}</span>
                </a>
            @endforeach
            <button type="button" class="app-tab {{ $inBar ? '' : 'is-active' }}" data-open-sidebar aria-controls="more-sheet" aria-haspopup="dialog" aria-expanded="false">
                <span class="app-tab-ico" aria-hidden="true"><svg viewBox="0 0 32 32" width="32" height="32" style="display:block;width:32px !important;height:32px !important;max-width:none !important">{!! $art['more'] !!}</svg></span>
                <span class="app-tab-label">{{ __('More') }}</span>
            </button>
        </nav>
    </div>
</div>

{{-- ═══════════ More sheet (phones) ═══════════ --}}
<div id="more-sheet" class="app-sheet" role="dialog" aria-modal="true" aria-labelledby="more-title" tabindex="-1">
    <div class="app-sheet-head" data-sheet-drag>
        <div class="app-sheet-grab" aria-hidden="true"></div>
        <div class="app-sheet-title">
            <h2 id="more-title">{{ __('More') }}</h2>
            <button type="button" class="app-round app-ripple" data-close-sidebar aria-label="{{ __('Close') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>
    </div>
    <div class="app-sheet-body">
        <div class="app-bank">
            <svg class="app-bars" viewBox="0 0 120 100" style="width:156px !important;height:130px !important;max-width:none !important" aria-hidden="true"><rect x="0" y="58" width="24" height="60" rx="12"/><rect x="32" y="36" width="24" height="80" rx="12"/><rect x="64" y="10" width="24" height="110" rx="12"/><circle class="app-bars-dot" cx="108" cy="8" r="17"/></svg>
            <div class="app-bank-text">
                <small>{{ __('Wallet balance') }}</small>
                <div class="app-bank-row">
                    <span class="app-bank-amt" data-wallet-balance>{{ $balanceText }}</span>
                    <button type="button" class="app-eye" data-balance-eye aria-pressed="false" aria-label="{{ __('Hide balance') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/><path class="slash" d="M3.5 3.5l17 17"/></svg></button>
                </div>
            </div>
            <a href="{{ route('wallet.index') }}" class="app-bank-add"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>{{ __('Add funds') }}</a>
        </div>

        @php $n = 0; @endphp
        @foreach ($moreGroups as $heading => $items)
            <section class="app-sheet-group">
                <h3>{{ $heading }}</h3>
                <div class="app-sheet-grid">
                    @foreach ($items as $item)
                        @php
                            $outside = ! isset($item['route']);
                            $active  = ! $outside && empty($item['alias']) && $isOn($item['route']);
                        @endphp
                        @if (! $outside && ! Route::has($item['route']))
                            <div class="app-item is-soon" style="--i: {{ $n++ }}; --c: {{ $item['c'] }}">
                                <span class="app-item-ico"><svg viewBox="0 0 32 32" width="23" height="23" style="display:block;width:23px !important;height:23px !important;max-width:none !important" aria-hidden="true">{!! $art[$item['art']] !!}</svg></span>
                                <span class="app-item-text">{{ $item['label'] }}<span class="app-soon">{{ __('Soon') }}</span></span>
                            </div>
                            @continue
                        @endif
                        <a href="{{ $outside ? $groupUrl : $link($item['route']) }}" class="app-item {{ $active ? 'is-active' : '' }}" style="--i: {{ $n++ }}; --c: {{ $item['c'] }}"
                           @if ($outside) target="_blank" rel="noopener" @else data-nav @endif
                           @if ($active) aria-current="page" @endif>
                            <span class="app-item-ico"><svg viewBox="0 0 32 32" width="23" height="23" style="display:block;width:23px !important;height:23px !important;max-width:none !important" aria-hidden="true">{!! $art[$item['art']] !!}</svg></span>
                            <span class="app-item-text">{{ $item['label'] }}</span>
                            @if (! empty($item['count']))<b class="app-count" data-chat-count @if (! $unread) hidden @endif>{{ $unread }}</b>@endif
                            <svg class="app-item-go" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach

        <form method="POST" action="{{ $link('logout') }}">
            @csrf
            <button type="submit" class="app-sheet-out">{!! $svg('logout') !!} {{ __('Log out') }}</button>
        </form>
    </div>
</div>

@verbatim
<script>
(function () {
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* More sheet (phones) */
    var sheet   = document.getElementById('more-sheet');
    var scrim   = document.getElementById('scrim');
    var openers = document.querySelectorAll('[data-open-sidebar]');
    var opener  = null;
    function setSheet(open) {
        sheet.classList.toggle('is-open', open);
        scrim.classList.toggle('is-open', open);
        openers.forEach(function (el) { if (el.hasAttribute('aria-expanded')) el.setAttribute('aria-expanded', open ? 'true' : 'false'); });
    }
    function openSidebar(e) { opener = e.currentTarget; setSheet(true); sheet.focus({ preventScroll: true }); }
    function closeSidebar() {
        if (!sheet.classList.contains('is-open')) return;
        setSheet(false);
        if (opener) { opener.focus({ preventScroll: true }); opener = null; }
    }
    openers.forEach(function (el) { el.addEventListener('click', openSidebar); });
    document.querySelectorAll('[data-close-sidebar]').forEach(function (el) { el.addEventListener('click', closeSidebar); });
    scrim.addEventListener('click', closeSidebar);

    // Keep Tab inside the sheet while it is open.
    sheet.addEventListener('keydown', function (e) {
        if (e.key !== 'Tab') return;
        var items = sheet.querySelectorAll('a[href], button');
        var first = items[0], end = items[items.length - 1];
        if (e.shiftKey && (document.activeElement === first || document.activeElement === sheet)) { e.preventDefault(); end.focus(); }
        else if (!e.shiftKey && document.activeElement === end) { e.preventDefault(); first.focus(); }
    });

    // Drag the top of the sheet down to close it.
    var grip = sheet.querySelector('[data-sheet-drag]');
    var startY = null, moved = 0;
    grip.addEventListener('touchstart', function (e) { startY = e.touches[0].clientY; moved = 0; sheet.classList.add('is-dragging'); }, { passive: true });
    grip.addEventListener('touchmove', function (e) {
        if (startY === null) return;
        moved = Math.max(0, e.touches[0].clientY - startY);
        sheet.style.transform = 'translateY(' + moved + 'px)';
    }, { passive: true });
    function drop() {
        if (startY === null) return;
        startY = null;
        sheet.classList.remove('is-dragging');
        sheet.style.transform = '';
        if (moved > 90) closeSidebar();
    }
    grip.addEventListener('touchend', drop);
    grip.addEventListener('touchcancel', drop);

    /* Hide balance: remembered, and shared with the dashboard */
    var root = document.documentElement;
    var eyes = document.querySelectorAll('[data-balance-eye]');
    function syncEyes() { eyes.forEach(function (el) { el.setAttribute('aria-pressed', root.classList.contains('hide-balance') ? 'true' : 'false'); }); }
    document.querySelectorAll('[data-balance-eye]').forEach(function (el) {
        el.addEventListener('click', function () {
            var hidden = root.classList.toggle('hide-balance');
            try { localStorage.setItem('hide-balance', hidden ? '1' : '0'); } catch (e) {}
            syncEyes();
        });
    });
    syncEyes();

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

    /* Any normal form (add funds, log out, settings) is sent once, however fast the taps */
    document.addEventListener('submit', function (e) {
        var f = e.target;
        if (e.defaultPrevented || (f.getAttribute('method') || 'get').toLowerCase() !== 'post') return;
        if (f.dataset.sent) { e.preventDefault(); return; }
        f.dataset.sent = '1';
        setTimeout(function () { delete f.dataset.sent; }, 8000);
    });
    window.addEventListener('pageshow', function () { document.querySelectorAll('form[data-sent]').forEach(function (f) { delete f.dataset.sent; }); });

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
        <div class="app-cm-top" aria-hidden="true">
            <svg class="app-bars" viewBox="0 0 120 100" style="width:156px !important;height:130px !important;max-width:none !important" aria-hidden="true"><rect x="0" y="58" width="24" height="60" rx="12"/><rect x="32" y="36" width="24" height="80" rx="12"/><rect x="64" y="10" width="24" height="110" rx="12"/><circle class="app-bars-dot" cx="108" cy="8" r="17"/></svg>
            <div class="app-cm-chat is-1"><i style="width:46px"></i><i style="width:26px"></i></div>
            <div class="app-cm-chat is-2"><i style="width:30px"></i><i style="width:52px"></i></div>
            <div class="app-cm-chat is-3"><i style="--n:0"></i><i style="--n:1"></i><i style="--n:2"></i></div>
        </div>
        <button type="button" class="app-cm-x" data-cm-close aria-label="{{ __('Close') }}">
            <svg viewBox="0 0 24 24" width="16" height="16" style="width:16px !important;height:16px !important" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
        </button>
        <div class="app-cm-body">
            <div class="app-cm-ico">{!! $wa(32) !!}</div>
            <h2 id="community-title">{{ $groupLabel }}</h2>
            <p>{{ __('We are on WhatsApp. It is free to join.') }}</p>
            <ul>
                <li><span><svg viewBox="0 0 24 24" width="16" height="16" style="width:16px !important;height:16px !important" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 16V11a6 6 0 0 1 12 0v5l1.500 2h-15z"/><path d="M10 21h4"/></svg></span>{{ __('Hear about updates and new services') }}</li>
            <li><span><svg viewBox="0 0 24 24" width="16" height="16" style="width:16px !important;height:16px !important" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 12a8 8 0 0 1-11.800 7L4 20l1.200-4A8 8 0 1 1 20 12z"/></svg></span>{{ __('Get quick help from our team and members') }}</li>
            </ul>
            <a href="{{ $groupUrl }}" target="_blank" rel="noopener" class="app-cm-go" data-cm-close>{!! $wa(18) !!}{{ __('Join the group') }}</a>
            <button type="button" class="app-cm-later" data-cm-close>{{ __('Maybe later') }}</button>
        </div>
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
    // One popup at a time: when the sell popup is due, this one waits for the next page.
    window.addEventListener('load', function () { setTimeout(function () { if (!window.sellPopupDue && !window.quietPage) open(); }, 700); });
    // Coming back with the browser's back button counts as a page load too.
    window.addEventListener('pageshow', function (e) { if (e.persisted && !window.quietPage && !document.querySelector('#sell-popup.is-open')) setTimeout(open, 400); });
})();
</script>

@if ($canChat)
<script>
(function () {
    // Unread messages: checked now and then, only while the page is being looked at.
    var url = {{ \Illuminate\Support\Js::from(route('chats.unread')) }}, spots = document.querySelectorAll('[data-chat-count]');
    window.setChatCount = function (n) { spots.forEach(function (s) { s.textContent = n > 99 ? '99+' : n; s.hidden = !n; }); };
    function look() {
        if (document.hidden) return;
        fetch(url, { headers: { Accept: 'application/json' } }).then(function (r) { return r.ok ? r.json() : null; }).then(function (d) { if (d) window.setChatCount(d.count); }).catch(function () {});
    }
    setInterval(look, 30000);
    document.addEventListener('visibilitychange', look);
})();
</script>
@endif

{{-- ═══════════ Sell popup: tells users they can sell. Never shown to people who already applied. ═══════════ --}}
@if ($canSell && $shop === null && ! request()->routeIs('seller.*', 'chats.*'))
@php
    $sellKeep = rescue(fn () => rtrim(rtrim(number_format(100 - (float) \App\Support\SellerMoney::rules()->fee_percent, 2), '0'), '.'), null, false);
    $sellDot  = fn (string $d) => '<span><svg viewBox="0 0 24 24" width="16" height="16" style="width:16px !important;height:16px !important" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg></span>';
@endphp
<div class="app-cm" id="sell-popup" role="dialog" aria-modal="true" aria-labelledby="sell-title" aria-hidden="true">
    <div class="app-cm-bg" data-sell-later></div>
    <div class="app-cm-box" tabindex="-1">
        <div class="app-cm-top" aria-hidden="true">
            <svg class="app-bars" viewBox="0 0 120 100" style="width:156px !important;height:130px !important;max-width:none !important" aria-hidden="true"><rect x="0" y="58" width="24" height="60" rx="12"/><rect x="32" y="36" width="24" height="80" rx="12"/><rect x="64" y="10" width="24" height="110" rx="12"/><circle class="app-bars-dot" cx="108" cy="8" r="17"/></svg>
            <div class="app-sp-item is-1"><i></i><i style="width:58px"></i><span>{{ __('Sold') }}</span></div>
            <div class="app-sp-item is-2"><i></i><i style="width:42px"></i><span>{{ __('Sold') }}</span></div>
        </div>
        <button type="button" class="app-cm-x" data-sell-later aria-label="{{ __('Close') }}">
            <svg viewBox="0 0 24 24" width="16" height="16" style="width:16px !important;height:16px !important" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
        </button>
        <div class="app-cm-body">
            <div class="app-cm-ico app-sp-ico"><svg viewBox="0 0 24 24" width="27" height="27" style="width:27px !important;height:27px !important" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons['shop'] !!}</svg></div>
            <h2 id="sell-title">{{ __('You can now sell here') }}</h2>
            <p>{{ __('Open your own shop for accounts you created, or codes and licences you own.') }}</p>
            <ul>
                @if ($sellKeep !== null)<li>{!! $sellDot('<path d="M7 17 17 7"/><circle cx="7.500" cy="7.500" r="2.500"/><circle cx="16.500" cy="16.500" r="2.500"/>') !!}{{ __('You keep :n% of every sale', ['n' => $sellKeep]) }}</li>@endif
                <li>{!! $sellDot('<path d="M12 3 5 6v5.500c0 4.500 3 7.500 7 9.500 4-2 7-5 7-9.500V6z"/><path d="m9 12 2.200 2.200L15.200 10"/>') !!}{{ __('We check each product, then buyers can see it') }}</li>
                <li>{!! $sellDot('<path d="M4 9.500 12 4l8 5.500zM6 10v8M10 10v8M14 10v8M18 10v8M4 20h16"/>') !!}{{ __('Withdraw your money to your bank') }}</li>
            </ul>
            <a href="{{ route('seller.index') }}" class="app-cm-go" data-sell-go>{{ __('Start selling') }}</a>
            <button type="button" class="app-cm-later" data-sell-later>{{ __('Maybe later') }}</button>
        </div>
    </div>
</div>
<script>
(function () {
    // How many days to wait before showing it again after "Maybe later".
    var DAYS = 7, KEY = 'sell-popup-until';
    var box = document.getElementById('sell-popup'), panel = box.querySelector('.app-cm-box'), last = null, until = 0;
    try { until = Number(localStorage.getItem(KEY)) || 0; } catch (e) {}
    if (Date.now() < until) return;
    window.sellPopupDue = true;

    function wait() { try { localStorage.setItem(KEY, String(Date.now() + DAYS * 864e5)); } catch (e) {} }
    function open() { last = document.activeElement; box.classList.add('is-open'); box.setAttribute('aria-hidden', 'false'); panel.focus({ preventScroll: true }); }
    function close() { wait(); box.classList.remove('is-open'); box.setAttribute('aria-hidden', 'true'); if (last && last.focus) last.focus({ preventScroll: true }); }

    box.querySelectorAll('[data-sell-later]').forEach(function (el) { el.addEventListener('click', close); });
    box.querySelector('[data-sell-go]').addEventListener('click', wait);
    document.addEventListener('keydown', function (e) {
        if (!box.classList.contains('is-open')) return;
        if (e.key === 'Escape') return close();
        if (e.key !== 'Tab') return;
        var f = box.querySelectorAll('a, button'), a = f[0], z = f[f.length - 1], now = document.activeElement;
        if (e.shiftKey && (now === a || now === panel)) { e.preventDefault(); z.focus(); } else if (!e.shiftKey && now === z) { e.preventDefault(); a.focus(); }
    });
    window.addEventListener('load', function () { setTimeout(open, 700); });
})();
</script>
@endif

@stack('scripts')

{{-- WhatsApp button: opens the community group --}}
<a href="{{ $groupUrl }}" target="_blank" rel="noopener"
   class="app-wa" aria-label="{{ __('Join our community on WhatsApp') }}">
    <span class="app-wa-ico">{!! $wa(26) !!}</span>
    <span class="app-wa-label">{{ __('Join our community') }}</span>
</a>

{{-- Live chat, moved up so it does not cover "More" in the bottom bar --}}
<script>
(function () {
    var css = '@media (max-width:1023px) {'
        + '.launch { right:14px !important; bottom:calc(var(--tabbar, 78px) + 12px + env(safe-area-inset-bottom, 0px)) !important; }'
        + '.flyout { bottom:calc(var(--tabbar, 78px) + 84px + env(safe-area-inset-bottom, 0px)) !important; }'
        + '}'
        + '@media (min-width:521px) and (max-width:1023px) {'
        + '.panel { bottom:calc(var(--tabbar, 78px) + 84px + env(safe-area-inset-bottom, 0px)) !important; height:min(680px, calc(100vh - var(--tabbar, 78px) - 104px)) !important; }'
        + '}';
    function place(host) {
        var root = host.shadowRoot || host;
        function ready() {
            var button = root.querySelector('.launch'), panel = root.querySelector('.panel');
            if (!button) return false;
            var style = document.createElement('style'); style.textContent = css; root.appendChild(style);
            document.documentElement.classList.add('has-chat');
            // Closed: under the menu and pop-ups. Open: on top of everything.
            function layer() { host.style.zIndex = panel && panel.classList.contains('open') ? '2147483000' : '54'; }
            layer();
            if (panel) new MutationObserver(layer).observe(panel, { attributes: true, attributeFilter: ['class'] });
            return true;
        }
        if (!ready()) { var wait = new MutationObserver(function () { if (ready()) wait.disconnect(); }); wait.observe(root, { childList: true, subtree: true }); }
    }
    function find() { var host = document.getElementById('aistaff-chat-widget'); if (host) place(host); return !!host; }
    if (!find()) { var look = new MutationObserver(function () { if (find()) look.disconnect(); }); look.observe(document.body, { childList: true }); }
})();
</script>
<script src="https://blissbot.net/widget.js" data-key="wk_xfpvldtu8sic06qwpxlgtxkj4ad1" async></script>
</body>
</html>