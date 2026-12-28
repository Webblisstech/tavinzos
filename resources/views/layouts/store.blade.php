<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
{{-- Frame for people who are not logged in: first page, sellers and store pages. Colours are the same as layouts/app. --}}
@php
    $gsName  = config('app.name', 'Tavinzos');
    $gsText  = trim($__env->yieldContent('share_text')) ?: e(__('Buy accounts, VPN and codes, and pay from one wallet. Delivered at once.'));
    $gsImage = trim($__env->yieldContent('share_image'));
@endphp
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#0f0f11" media="(prefers-color-scheme: dark)">
    <title>@yield('title') · {{ $gsName }}</title>
    <meta name="description" content="{!! $gsText !!}">
    <link rel="canonical" href="{{ url()->current() }}">

    {{-- The card that WhatsApp, Facebook, Telegram and X show for a shared link --}}
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $gsName }}">
    <meta property="og:title" content="@yield('title')">
    <meta property="og:description" content="{!! $gsText !!}">
    <meta property="og:url" content="{{ url()->current() }}">
    @if ($gsImage)<meta property="og:image" content="{!! $gsImage !!}">@endif
    <meta name="twitter:card" content="summary">

    <script>
        (function () { try { var t = localStorage.getItem('theme'); document.documentElement.classList.toggle('dark', t === 'dark' || (!t && matchMedia('(prefers-color-scheme: dark)').matches)); } catch (e) {} })();
    </script>
    @include('partials.head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <style>
        :root {
            --blue:#d24417; --blue-2:#b5390f; --blue-t:rgba(222,92,46,.12); --accent:#bc3c10; --mint:#0d8456; --mint-t:rgba(18,168,112,.12);
            --pink:#e98a63; --green:#3fae4a; --coral:#ec5c3d; --violet:#8a4a31; --amber:#f5a524;
            --night:#2a1710; --night-2:#3b231a; --peach:#fae8e0; --peach-2:#f5d5c7; --brown:#5b1e0b;
            --page:#fff; --bg:#f6f6f7; --surface:#fff; --line:#eaeaed; --ink:#18181b; --muted:#63636c;   /* --page: behind everything. --bg: soft fill inside cards */
            --ease:cubic-bezier(.2,.7,.2,1); --tabbar:78px;
            --font:'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            --mk-top:60px;
        }
        .dark { --page:#0f0f11; --bg:#101013; --surface:#19191c; --line:#2b2b30; --ink:#f4f4f5; --muted:#a3a3ad; --blue-t:rgba(255,130,84,.15); --accent:#ff9166; --mint:#4ade9f; --mint-t:rgba(74,222,159,.14); --night:#1c1c20; --night-2:#26262b; --peach:#232327; --peach-2:#313137; --brown:#f4f4f5; }
        body, button, input, select, textarea { font-family:var(--font) !important; }
        body { margin:0; min-height:100vh; min-height:100dvh; display:flex; flex-direction:column; background:var(--page); color:var(--ink); -webkit-font-smoothing:antialiased; letter-spacing:-.005em; }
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

        .app-sun { display:none; }
        .dark .app-sun { display:block; }
        .dark .app-moon { display:none; }
        .app-bars { position:absolute; z-index:-1; right:-12px; bottom:-10px; overflow:visible; fill:#8c3b20; } .app-bars-dot { fill:#f08a63; }
        .gs-top { position:sticky; top:0; z-index:30; border-bottom:1px solid var(--line); background:var(--page); } .gs-top > div { display:flex; align-items:center; gap:8px; box-sizing:border-box; height:60px; max-width:1240px; margin:0 auto; padding:0 14px; } .gs-top .app-brand { flex:1; }
        .gs-in, .gs-join { display:inline-flex; align-items:center; height:38px; padding:0 15px; border-radius:99px; font-size:12.5px; font-weight:700; text-decoration:none; white-space:nowrap; } .gs-in { border:1px solid var(--line); color:var(--ink); } .gs-in:hover { border-color:var(--accent); color:var(--accent); } .gs-join { background:var(--blue); color:#fff; } .gs-join:hover { background:var(--blue-2); }
        .gs-top a:focus-visible, .gs-top button:focus-visible, .gs-foot a:focus-visible { outline:2px solid var(--accent); outline-offset:2px; }
        .gs-main { flex:1; box-sizing:border-box; width:100%; max-width:1240px; margin:0 auto; padding:14px 14px 40px; min-width:0; } .gs-h { margin:4px 0 16px; color:var(--ink) !important; font-size:20px; font-weight:800; letter-spacing:-.035em; }
        .gs-foot { border-top:1px solid var(--line); color:var(--muted); font-size:12px; } .gs-foot > div { display:flex; flex-wrap:wrap; gap:8px 18px; box-sizing:border-box; max-width:1240px; margin:0 auto; padding:18px 14px calc(22px + env(safe-area-inset-bottom,0px)); } .gs-foot span { flex:1 1 160px; } .gs-foot a { color:inherit; font-weight:600; text-decoration:none; } .gs-foot a:hover { color:var(--accent); }
        @media (max-width:519px) { .gs-join { display:none; } .gs-in { border-color:var(--blue); background:var(--blue); color:#fff; } .gs-in:hover { color:#fff; background:var(--blue-2); } }
        @media (max-width:374px) { .gs-main { padding-left:10px; padding-right:10px; } }
        @media (min-width:760px) { .gs-main { padding-top:22px; } }
        @media (prefers-reduced-motion:reduce) { *, *::before, *::after { animation:none !important; transition:none !important; } }
    </style>
    @stack('head')
</head>
<body>
<header class="gs-top"><div>
    <a href="{{ url('/') }}" class="app-brand"><span class="app-brand-mark"><svg viewBox="0 0 24 24" width="22" height="22" style="display:block;width:22px !important;height:22px !important;max-width:none !important" fill="none" aria-hidden="true"><path d="M5 16.5v-2M9 16.5v-5M13 16.5v-8" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/><circle cx="18" cy="6.5" r="3.4" fill="currentColor"/><path d="m16.7 6.5 1 1 1.6-1.9" stroke="#D24417" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></span><b>{{ $gsName }}</b></a>
    <button type="button" class="app-round" id="gs-theme" aria-label="{{ __('Dark mode on or off') }}"><svg class="app-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5a8.5 8.5 0 1 0 10.7 10.7Z"/></svg>
                <svg class="app-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2.5v2M12 19.5v2M21.5 12h-2M4.5 12h-2M18.4 5.6l-1.4 1.4M7 17l-1.4 1.4M18.4 18.4 17 17M7 7 5.6 5.6"/></svg></button>
    <a href="{{ route('login') }}" class="gs-in">{{ __('Log in') }}</a>
    @if (Route::has('register'))<a href="{{ route('register', request()->only(['ref', 'r', 'referral'])) }}" class="gs-join">{{ __('Create account') }}</a>@endif
</div></header>

<main class="gs-main">
    @unless (request()->routeIs('shop.show'))<h1 class="gs-h">@yield('title')</h1>@endunless
    @yield('content')
</main>

<footer class="gs-foot"><div>
    <span>© {{ date('Y') }} {{ $gsName }}</span>
    <a href="{{ url('/') }}">{{ __('Products') }}</a>
    @if (Route::has('shop.index'))<a href="{{ route('shop.index') }}">{{ __('Sellers') }}</a>@endif
    @if (Route::has('about'))<a href="{{ route('about') }}">{{ __('About') }}</a>@endif
</div></footer>

<script>
document.getElementById('gs-theme').addEventListener('click', function () { var d = document.documentElement.classList.toggle('dark'); try { localStorage.setItem('theme', d ? 'dark' : 'light'); } catch (e) {} });
</script>
@stack('scripts')
</body>
</html>