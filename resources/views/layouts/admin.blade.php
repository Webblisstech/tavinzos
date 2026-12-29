<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@hasSection('title')@yield('title') · @endif{{ __('Admin') }} · {{ config('app.name', 'Tavinzos') }}</title>

    {{-- Dark mode and the small sidebar are set before anything is drawn, so nothing flashes --}}
    <script>
        (function () {
            var c = document.documentElement.classList;
            try {
                var t = localStorage.getItem('theme');
                c.toggle('dark', t === 'dark' || (!t && matchMedia('(prefers-color-scheme: dark)').matches));
                c.toggle('ad-rail', localStorage.getItem('admin-rail') === '1');
            } catch (e) {}
        })();
    </script>

    @include('partials.head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">

    {{-- Everything the frame needs is here: no Tailwind rebuild. Colours are at the top. --}}
    <style>
        :root {
            --ad-o:#d24417; --ad-ot:#fbeae4; --ad-od:#b53a13; --ad-page:#fff; --ad-s:#fff; --ad-f:#f6f6f7; --ad-l:#e9e9ec; --ad-i:#18181b; --ad-m:#63636c;
            --ad-night:#2a1710; --ad-night2:#1f100a; --ad-peach:#fae8e0; --ad-brown:#5b1e0b; --ad-ok:#177245; --ad-okt:#e4f4eb; --ad-warn:#8a5300; --ad-warnt:#fdf0d9;
            --ad-side:#d9c6bd; --ad-side-l:rgba(255,255,255,.1); --ad-ease:cubic-bezier(.2,.7,.2,1); --ad-bar:0px;
        }
        .dark {
            --ad-o:#e8602f; --ad-ot:#38231b; --ad-od:#ff9166; --ad-page:#0f0f11; --ad-s:#19191c; --ad-f:#222226; --ad-l:#2b2b30; --ad-i:#f4f4f5; --ad-m:#a3a3ad;
            --ad-night:#19191c; --ad-night2:#151517; --ad-peach:#26262a; --ad-brown:#f4f4f5; --ad-ok:#5cc795; --ad-okt:#173226; --ad-warn:#f2b95c; --ad-warnt:#352917; --ad-side:#b4b4bd;
        }
        html, body { height:100%; }
        body.ad, .ad button, .ad input, .ad select, .ad textarea { font-family:'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif; }
        body.ad { margin:0; background:var(--ad-page); color:var(--ad-i); -webkit-font-smoothing:antialiased; }
        .ad-shell { display:flex; height:100vh; height:100dvh; overflow:hidden; }
        .ad-ic { width:18px !important; height:18px !important; min-width:18px; flex:none; fill:none; stroke:currentColor; stroke-width:1.9; stroke-linecap:round; stroke-linejoin:round; }
        .ad-shell :is(a,button):focus-visible, .ad-find :is(input,a):focus-visible { outline:2px solid var(--ad-o); outline-offset:2px; }

        /* ── sidebar ── */
        .ad-side { position:relative; z-index:60; display:flex; flex-direction:column; width:248px; flex:none; background:linear-gradient(180deg,var(--ad-night),var(--ad-night2)); color:var(--ad-side); font-size:13px; }
        .dark .ad-side { border-right:1px solid var(--ad-l); }
        .ad-logo { display:flex; align-items:center; gap:10px; height:66px; padding:0 16px; flex:none; color:#fff; text-decoration:none; }
        .ad-mark { display:grid; place-items:center; width:36px; height:36px; flex:none; border-radius:11px; color:#fff; background:linear-gradient(145deg,#ee7444,#b5390f); transition:transform .3s var(--ad-ease); }
        .ad-logo:hover .ad-mark { transform:rotate(-5deg) scale(1.05); }
        .ad-mark svg { width:21px !important; height:21px !important; }
        .ad-logo b { display:block; font-size:16px; font-weight:800; letter-spacing:-.035em; line-height:1.15; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .ad-logo small { display:block; font-size:10px; font-weight:700; letter-spacing:.1em; color:#ffab8a; }
        .ad-x { margin-left:auto; }
        .ad-nav { flex:1; min-height:0; overflow-y:auto; overscroll-behavior:contain; padding:4px 12px 16px; scrollbar-width:thin; scrollbar-color:var(--ad-side-l) transparent; }
        .ad-head { display:flex; align-items:center; justify-content:space-between; width:100%; min-height:36px; margin-top:12px; padding:0 12px; border:0; background:none; color:var(--ad-side); font-size:11.5px; font-weight:700; cursor:pointer; opacity:.85; }
        .ad-head .ad-ic { width:14px !important; height:14px !important; min-width:14px; transition:transform .25s var(--ad-ease); }
        .ad-head[aria-expanded=false] .ad-ic { transform:rotate(180deg); }
        .ad-group { display:grid; grid-template-rows:1fr; transition:grid-template-rows .28s var(--ad-ease); }
        .ad-group > div { overflow:hidden; min-height:0; display:grid; gap:2px; }
        .ad-group.is-shut { grid-template-rows:0fr; visibility:hidden; transition:grid-template-rows .28s var(--ad-ease), visibility 0s .28s; }
        .ad-link { display:flex; align-items:center; gap:11px; min-height:42px; padding:0 12px; border:0; border-radius:13px; background:none; color:var(--ad-side); font-size:13px; font-weight:600; text-align:left; text-decoration:none; cursor:pointer; width:100%; box-sizing:border-box; outline-offset:-2px !important; transition:background .18s, color .18s; }
        .ad-link span { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .ad-link:hover { background:var(--ad-side-l); color:#fff; }
        .ad-link[aria-current=page] { background:#fff; color:#b5390f; font-weight:700; }
        .dark .ad-link[aria-current=page] { background:var(--ad-ot); color:var(--ad-od); }
        .ad-end { flex:none; display:grid; gap:2px; padding:10px 12px calc(12px + env(safe-area-inset-bottom)); border-top:1px solid var(--ad-side-l); }
        .ad-end form { margin:0; }

        /* ── main column ── */
        .ad-main { display:flex; flex-direction:column; flex:1; min-width:0; }
        .ad-scroll { flex:1; min-height:0; overflow-y:auto; overflow-x:hidden; -webkit-overflow-scrolling:touch; }
        .ad-top { position:sticky; top:0; z-index:40; display:flex; align-items:center; gap:8px; height:66px; padding:0 32px; background:var(--ad-page); border-bottom:1px solid var(--ad-l); }
        .ad-round { display:grid; place-items:center; width:40px; height:40px; flex:none; padding:0; border:1px solid var(--ad-l); border-radius:99px; background:var(--ad-s); color:var(--ad-i); cursor:pointer; transition:background .2s, transform .2s var(--ad-ease); }
        .ad-round:hover { background:var(--ad-ot); color:var(--ad-od); }
        .ad-round:active, .ad-new:active { transform:scale(.94); }
        .ad-search { display:flex; align-items:center; gap:9px; width:min(340px,100%); height:40px; padding:0 8px 0 14px; border:0; border-radius:99px; background:var(--ad-f); color:var(--ad-m); font-size:13px; font-weight:500; cursor:pointer; text-align:left; }
        .ad-search:hover { color:var(--ad-i); }
        .ad-search span { flex:1; }
        .ad-search kbd { font:600 11px/1 inherit; font-family:inherit; padding:6px 8px; border:1px solid var(--ad-l); border-radius:8px; background:var(--ad-s); }
        .ad-gap { flex:1; }
        .ad-new { display:inline-flex; align-items:center; gap:6px; height:40px; padding:0 17px 0 13px; flex:none; border:0; border-radius:99px; background:#d24417; color:#fff; font-size:13px; font-weight:700; cursor:pointer; transition:background .2s, transform .2s var(--ad-ease); }
        .ad-new:hover { background:#b5390f; }
        .ad-drop { position:relative; flex:none; }
        .ad-me { display:flex; align-items:center; gap:9px; height:46px; padding:0 12px 0 5px; border:1px solid var(--ad-l); border-radius:99px; background:var(--ad-s); color:var(--ad-i); cursor:pointer; text-align:left; }
        .ad-face { display:grid; place-items:center; width:36px; height:36px; flex:none; border-radius:99px; background:var(--ad-peach); color:var(--ad-brown); font-size:12.5px; font-weight:800; }
        .ad-me b { display:block; max-width:130px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:12.5px; font-weight:700; line-height:1.3; }
        .ad-me small { display:block; font-size:11px; color:var(--ad-m); line-height:1.3; }
        .ad-pop { position:absolute; right:0; top:calc(100% + 8px); width:232px; padding:7px; border:1px solid var(--ad-l); border-radius:18px; background:var(--ad-s); box-shadow:0 18px 44px -16px rgba(20,10,5,.3); animation:ad-in .18s var(--ad-ease); }
        .ad-pop[hidden] { display:none !important; }
        .ad-pop form { margin:0; }
        .ad-item { display:flex; align-items:center; gap:11px; width:100%; min-height:42px; box-sizing:border-box; padding:0 11px; border:0; border-radius:12px; background:none; color:var(--ad-i); font-size:13px; font-weight:600; text-align:left; text-decoration:none; cursor:pointer; }
        .ad-item .ad-ic { color:var(--ad-o); }
        .ad-item:hover, .ad-item.is-on { background:var(--ad-f); }
        .ad-pagehead { padding:24px 32px 0; }
        .ad-wide { max-width:1400px; margin:0 auto; }
        .ad-body { padding:20px 32px 36px; }
        .ad-ok { display:flex; align-items:center; gap:10px; margin-bottom:16px; padding:13px 16px; border-radius:16px; background:var(--ad-okt); color:var(--ad-ok); font-size:13px; font-weight:600; animation:ad-in .3s var(--ad-ease); }

        /* ── phone bottom bar ── */
        .ad-tabs { display:none; }
        .ad-phone { display:none !important; }
        .ad-scrim { position:fixed; inset:0; z-index:55; background:rgba(20,10,6,.5); opacity:0; visibility:hidden; transition:opacity .25s, visibility .25s; }

        /* ── computer: small sidebar ── */
        @media (min-width:1024px) {
            .ad-rail .ad-side { width:74px; }
            .ad-rail .ad-side :is(.ad-logo > span:last-of-type, .ad-link span, .ad-head span, .ad-head svg) { display:none; }
            .ad-rail .ad-logo { justify-content:center; padding:0; }
            .ad-rail .ad-link { justify-content:center; padding:0; }
            .ad-rail .ad-head { min-height:1px; height:1px; margin:10px 0; padding:0; background:var(--ad-side-l); pointer-events:none; }
            .ad-rail .ad-group { grid-template-rows:1fr !important; visibility:visible !important; }
        }
        @media (max-width:1023px) {
            :root { --ad-bar:66px; }
            .ad-desk { display:none !important; }
            .ad-phone { display:grid !important; }
            .ad-side { position:fixed; inset:0 auto 0 0; width:min(290px,84vw); padding-top:env(safe-area-inset-top); transform:translateX(-102%); visibility:hidden; transition:transform .3s var(--ad-ease), visibility 0s .3s; }
            .ad-side.is-open { transform:none; visibility:visible; transition:transform .3s var(--ad-ease); }
            .ad-scrim.is-open { opacity:1; visibility:visible; }
            .ad-top { height:60px; padding:0 16px; }
            .ad-pagehead { padding:20px 16px 0; }
            .ad-body { padding:16px 16px 28px; }
            .ad-mini { display:flex !important; align-items:center; gap:9px; min-width:0; color:var(--ad-od); text-decoration:none; font-size:16px; font-weight:800; letter-spacing:-.035em; }
            .ad-mini b { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
            .ad-mini .ad-mark { width:34px; height:34px; }
            .ad-new { width:40px; padding:0; justify-content:center; }
            .ad-new span { display:none; }
            .ad-tabs { display:flex; flex:none; gap:2px; padding:6px 8px calc(6px + env(safe-area-inset-bottom)); border-top:1px solid var(--ad-l); background:var(--ad-s); }
            .ad-tab { display:grid; justify-items:center; gap:2px; flex:1; min-width:0; min-height:52px; padding:3px 2px 0; box-sizing:border-box; border:0; background:none; color:var(--ad-m); font-size:11px; font-weight:600; text-decoration:none; cursor:pointer; }
            .ad-tab i { display:grid; place-items:center; width:50px; height:28px; border-radius:99px; transition:background .2s; }
            .ad-tab .ad-ic { width:20px !important; height:20px !important; }
            .ad-tab[aria-current=page] { color:var(--ad-od); }
            .ad-tab[aria-current=page] i { background:var(--ad-ot); }
        }
        @media (min-width:640px) and (max-width:1023px) { .ad-top, .ad-pagehead, .ad-body { padding-left:24px; padding-right:24px; } .ad-pop { width:250px; } }
        @media (min-width:1024px) { .ad-mini { display:none !important; } }

        /* ── search box ── */
        .ad-find { width:min(520px,calc(100vw - 32px)); max-width:none; max-height:min(520px,80vh); margin:9vh auto auto; padding:0; border:1px solid var(--ad-l); border-radius:22px; background:var(--ad-s); color:var(--ad-i); overflow:hidden; }
        .ad-find::backdrop { background:rgba(20,10,6,.5); }
        .ad-find[open] { display:flex; flex-direction:column; animation:ad-in .2s var(--ad-ease); }
        .ad-find-in { display:flex; align-items:center; gap:10px; padding:0 12px 0 18px; border-bottom:1px solid var(--ad-l); color:var(--ad-m); }
        .ad-find-in input { flex:1; min-width:0; height:56px; border:0 !important; background:none !important; box-shadow:none !important; outline:0 !important; color:var(--ad-i); font-size:16px; padding:0; }
        .ad-find-list { overflow-y:auto; padding:8px; }
        .ad-find-list small { margin-left:auto; font-size:11.5px; font-weight:500; color:var(--ad-m); }
        .ad-find-none { margin:0; padding:26px 16px; text-align:center; font-size:13px; color:var(--ad-m); }
        @keyframes ad-in { from { opacity:0; translate:0 -6px; } }
        @media (prefers-reduced-motion:reduce) { .ad *, .ad *::before { animation:none !important; transition:none !important; } }
    </style>
    @stack('head')
</head>

@php
    /* The menu. To add a page: one line here, and it also shows in the search box. */
    $adNav = [
        '' => [
            ['Dashboard', 'admin.dashboard', 'home'],
            ['Notes', 'admin.notes.index', 'note'],
        ],
        'Sales' => [
            ['Orders', 'admin.orders.index', 'bag'],
            ['Transactions', 'admin.transactions.index', 'wallet'],
            ['Customers', 'admin.customers.index', 'users'],
            ['Sellers', 'admin.sellers.index', 'store'],
        ],
        'Products' => [
            ['Accounts', 'admin.logs.index', 'layers'],
            ['Categories', 'admin.categories.index', 'tag'],
            ['Numbers catalog', 'admin.numbers.index', 'hash'],
            ['Websites', 'admin.websites.index', 'globe'],
        ],
        'Website' => [
            ['Broadcast email', 'admin.broadcasts.index', 'mail'],
            ['Banners', 'admin.banners.index', 'image'],
            ['Settings', 'admin.settings.index', 'cog'],
            ['System logs', 'admin.system-logs.index', 'alert'],
        ],
    ];

    /* A page that is not on your site yet is left out instead of going nowhere. */
    $adNav = array_filter(array_map(fn ($g) => array_values(array_filter(array_map(function ($i) {
        [$label, $route, $icon] = $i;

        return Route::has($route) ? [
            'label' => __($label), 'url' => route($route), 'icon' => $icon, 'route' => $route,
            'on' => request()->routeIs($route, preg_replace('/\.index$/', '', $route) . '.*'),
        ] : null;
    }, $g))), $adNav));
    $adAll = array_merge(...array_values($adNav));

    $adNew = array_values(array_filter([
        ['Write a note', 'admin.notes.index', 'note', '?new=1'],
        ['Add accounts', 'admin.logs.index', 'layers', ''],
        ['Add a category', 'admin.categories.index', 'tag', ''],
        ['Add a banner', 'admin.banners.index', 'image', ''],
    ], fn ($i) => Route::has($i[1])));

    $adIcons = [
        'globe'  => '<circle cx="12" cy="12" r="8.500"/><path d="M3.500 12h17M12 3.500c5 5 5 12 0 17M12 3.500c-5 5-5 12 0 17"/>',
        'mail'   => '<rect x="3" y="5.500" width="18" height="13.500" rx="3"/><path d="m4 8 8 5.500L20 8"/>',
        'home'   => '<path d="M4 11 12 4l8 7v8a1 1 0 0 1-1 1h-4v-6H9v6H5a1 1 0 0 1-1-1z"/>',
        'note'   => '<path d="M5 4h10l4 4v12H5zM9 10h6M9 14h6"/>',
        'bag'    => '<path d="M6 8h12l-1 12H7zM9 8V6.500a3 3 0 0 1 6 0V8"/>',
        'wallet' => '<rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10.500h18M7 15h3"/>',
        'users'  => '<circle cx="9" cy="8" r="3.200"/><path d="M3.500 20a5.500 5.500 0 0 1 11 0M16 5.200a3.200 3.200 0 0 1 0 6M20.500 20a5.500 5.500 0 0 0-4-5.300"/>',
        'layers' => '<path d="m12 4 9 4.500-9 4.500-9-4.500zM3 13.500 12 18l9-4.500"/>',
        'tag'    => '<path d="M4 5v6.500L12.500 20l7.500-7.500L11.500 4H5a1 1 0 0 0-1 1z"/><circle cx="8.500" cy="8.500" r="1"/>',
        'link'   => '<path d="M10 14a4 4 0 0 0 5.700 0l3-3A4 4 0 0 0 13 5.300l-1 1M14 10a4 4 0 0 0-5.700 0l-3 3A4 4 0 0 0 11 18.700l1-1"/>',
        'hash'   => '<path d="M4 9h16M4 15h16M10 4 8 20M16 4l-2 16"/>',
        'image'  => '<rect x="3.500" y="4" width="17" height="16" rx="3"/><circle cx="9" cy="9.500" r="1.500"/><path d="m20.500 15-4.500-4.500L6 20"/>',
        'cog'    => '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
        'alert'  => '<path d="M12 4 3 19.500h18zM12 10v4M12 17v.01"/>',
        'menu'   => '<path d="M4 7h16M4 12h16M4 17h10"/>',
        'find'   => '<circle cx="11" cy="11" r="6.500"/><path d="m20 20-4.200-4.200"/>',
        'plus'   => '<path d="M12 5v14M5 12h14"/>',
        'x'      => '<path d="m6 6 12 12M18 6 6 18"/>',
        'up'     => '<path d="m6 15 6-6 6 6"/>',
        'store'  => '<path d="M4 9.500 5.500 4h13L20 9.500M4 9.500a2.700 2.700 0 0 0 5.300 0 2.700 2.700 0 0 0 5.400 0 2.700 2.700 0 0 0 5.300 0M5.500 12.500V20h13v-7.500M10 20v-4.500h4V20"/>',
        'out'    => '<path d="M10 5H6a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1h4M14 8l4 4-4 4M18 12H9.500"/>',
        'me'     => '<circle cx="12" cy="8" r="3.500"/><path d="M5 20a7 7 0 0 1 14 0"/>',
        'moon'   => '<path d="M20 14.200A8 8 0 1 1 9.800 4a6.500 6.500 0 0 0 10.200 10.200z"/>',
        'tick'   => '<path d="m5 12.500 4.500 4.500L19 7.500"/>',
    ];
    $adIcon = fn ($n) => new \Illuminate\Support\HtmlString('<svg class="ad-ic" viewBox="0 0 24 24" aria-hidden="true">' . $adIcons[$n] . '</svg>');
    $adMark = new \Illuminate\Support\HtmlString('<span class="ad-mark"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 17v-2.500M9 17v-5M13 17V9" stroke="currentColor" stroke-width="2.400" stroke-linecap="round"/><circle cx="18" cy="6.500" r="3.500" fill="currentColor"/><path d="m16.600 6.500 1 1 1.700-1.900" stroke="#c4400f" stroke-width="1.500" stroke-linecap="round" stroke-linejoin="round"/></svg></span>');

    $adBrand = trim((string) (\Illuminate\Support\Facades\Cache::get('settings')['site.name'] ?? '')) ?: config('app.name', 'Tavinzos');
    $adUser  = auth('admin')->user();
    $adName  = $adUser->name ?? __('Admin');
    $adRole  = ucfirst((string) ($adUser->role ?? '')) ?: __('Administrator');
    $adShort = mb_strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/u', trim($adName), -1, PREG_SPLIT_NO_EMPTY), 0, 2))));
    $adHome  = Route::has('admin.dashboard') ? route('admin.dashboard') : url('/admin');
    $adStore = Route::has('dashboard') ? route('dashboard') : url('/');
@endphp

<body class="ad font-sans antialiased">
<div class="ad-shell" x-data="{ open: false }">

    <div id="admin-scrim" class="ad-scrim" data-close-admin></div>

    {{-- ───────── Menu ───────── --}}
    <aside id="admin-sidebar" class="ad-side" aria-label="{{ __('Admin menu') }}">
        <a href="{{ $adHome }}" class="ad-logo">
            {{ $adMark }}
            <span style="min-width:0"><b>{{ $adBrand }}</b><small>ADMIN</small></span>
        </a>

        <nav class="ad-nav">
            @foreach ($adNav as $adHeading => $adItems)
                @if ($adHeading !== '')
                    <button type="button" class="ad-head" data-ad-group="{{ $adHeading }}" aria-expanded="true" aria-controls="ad-g{{ $loop->index }}">
                        <span>{{ __($adHeading) }}</span>{{ $adIcon('up') }}
                    </button>
                @endif
                <div class="ad-group" id="ad-g{{ $loop->index }}"><div>
                    @foreach ($adItems as $adI)
                        <a href="{{ $adI['url'] }}" class="ad-link" title="{{ $adI['label'] }}" @if ($adI['on']) aria-current="page" @endif>{{ $adIcon($adI['icon']) }}<span>{{ $adI['label'] }}</span></a>
                    @endforeach
                </div></div>
            @endforeach
        </nav>

        <div class="ad-end">
            <a href="{{ $adStore }}" class="ad-link" title="{{ __('Exit to store') }}">{{ $adIcon('store') }}<span>{{ __('Exit to store') }}</span></a>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="ad-link" title="{{ __('Log out') }}">{{ $adIcon('out') }}<span>{{ __('Log out') }}</span></button>
            </form>
        </div>
    </aside>

    {{-- ───────── Page ───────── --}}
    <div class="ad-main">
        <div class="ad-scroll" id="admin-scroll">
            <header class="ad-top">
                <button type="button" class="ad-round ad-desk" id="ad-rail" aria-label="{{ __('Make the menu smaller or bigger') }}">{{ $adIcon('menu') }}</button>
                <a href="{{ $adHome }}" class="ad-mini">{{ $adMark }}<b>{{ $adBrand }}</b></a>
                <button type="button" class="ad-search ad-desk" data-ad-find>{{ $adIcon('find') }}<span>{{ __('Search pages') }}</span><kbd id="ad-key">Ctrl K</kbd></button>
                <span class="ad-gap"></span>
                <button type="button" class="ad-round ad-phone" data-ad-find aria-label="{{ __('Search pages') }}">{{ $adIcon('find') }}</button>

                @if ($adNew)
                    <div class="ad-drop">
                        <button type="button" class="ad-new" data-ad-pop="ad-pop-new" aria-expanded="false" aria-label="{{ __('Add something new') }}">{{ $adIcon('plus') }}<span>{{ __('New') }}</span></button>
                        <div class="ad-pop" id="ad-pop-new" hidden>
                            @foreach ($adNew as [$adL, $adR, $adK, $adQ])
                                <a class="ad-item" href="{{ route($adR) . $adQ }}">{{ $adIcon($adK) }}{{ __($adL) }}</a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <button type="button" class="ad-round ad-desk" data-theme-toggle aria-label="{{ __('Dark mode') }}">{{ $adIcon('moon') }}</button>

                <div class="ad-drop">
                    <button type="button" class="ad-me ad-desk" data-ad-pop="ad-pop-me" aria-expanded="false">
                        <span class="ad-face">{{ $adShort }}</span>
                        <span><b>{{ $adName }}</b><small>{{ $adRole }}</small></span>
                    </button>
                    <button type="button" class="ad-round ad-phone" data-ad-pop="ad-pop-me" aria-expanded="false" aria-label="{{ __('My account') }}" style="background:var(--ad-peach);color:var(--ad-brown);font-size:12.5px;font-weight:800;border-color:transparent">{{ $adShort }}</button>
                    <div class="ad-pop" id="ad-pop-me" hidden>
                        <a class="ad-item" href="{{ route('admin.account.index') }}">{{ $adIcon('me') }}{{ __('My account') }}</a>
                        <button type="button" class="ad-item" data-theme-toggle>{{ $adIcon('moon') }}{{ __('Dark mode on or off') }}</button>
                        <a class="ad-item" href="{{ $adStore }}">{{ $adIcon('store') }}{{ __('Exit to store') }}</a>
                        <form method="POST" action="{{ route('admin.logout') }}">
                            @csrf
                            <button type="submit" class="ad-item">{{ $adIcon('out') }}{{ __('Log out') }}</button>
                        </form>
                    </div>
                </div>
            </header>

            @hasSection('header')
                <div class="ad-pagehead"><div class="ad-wide">@yield('header')</div></div>
            @endif

            <main class="ad-body">
                <div class="ad-wide">
                    {{-- Settings shows its own message --}}
                    @if (session('status') && ! request()->routeIs('admin.settings.*'))
                        <div class="ad-ok" role="status">{{ $adIcon('tick') }}<span>{{ session('status') }}</span></div>
                    @endif

                    @yield('content')
                </div>
            </main>
        </div>

        {{-- Phone and tablet --}}
        <nav class="ad-tabs" aria-label="{{ __('Main pages') }}">
            @foreach ($adAll as $adI)
                @if (in_array($adI['route'], ['admin.dashboard', 'admin.orders.index', 'admin.customers.index', 'admin.notes.index'], true))
                    <a href="{{ $adI['url'] }}" class="ad-tab" @if ($adI['on']) aria-current="page" @endif><i>{{ $adIcon($adI['icon']) }}</i>{{ $adI['route'] === 'admin.dashboard' ? __('Home') : $adI['label'] }}</a>
                @endif
            @endforeach
            <button type="button" class="ad-tab" data-open-admin aria-controls="admin-sidebar" aria-expanded="false"><i>{{ $adIcon('menu') }}</i>{{ __('Menu') }}</button>
        </nav>
    </div>
</div>

{{-- ───────── Search ───────── --}}
<dialog class="ad-find" id="ad-find" aria-label="{{ __('Search pages') }}">
    <div class="ad-find-in">
        {{ $adIcon('find') }}
        <input id="ad-q" type="text" placeholder="{{ __('Where do you want to go?') }}" aria-label="{{ __('Search pages') }}" autocomplete="off" autocapitalize="off" spellcheck="false">
        <button type="button" class="ad-round" id="ad-find-x" style="border:0" aria-label="{{ __('Close') }}">{{ $adIcon('x') }}</button>
    </div>
    <div class="ad-find-list" id="ad-find-list">
        @foreach ($adNav as $adHeading => $adItems)
            @foreach ($adItems as $adI)
                <a class="ad-item" href="{{ $adI['url'] }}" data-w="{{ mb_strtolower($adI['label'] . ' ' . $adHeading) }}">{{ $adIcon($adI['icon']) }}{{ $adI['label'] }}<small>{{ __($adHeading) }}</small></a>
            @endforeach
        @endforeach
        @foreach ($adNew as [$adL, $adR, $adK, $adQ])
            <a class="ad-item" href="{{ route($adR) . $adQ }}" data-w="{{ mb_strtolower(__($adL)) }} new">{{ $adIcon($adK) }}{{ __($adL) }}<small>{{ __('New') }}</small></a>
        @endforeach
        <a class="ad-item" href="{{ route('admin.account.index') }}" data-w="my account password profile">{{ $adIcon('me') }}{{ __('My account') }}</a>
        <p class="ad-find-none" id="ad-find-none" hidden>{{ __('No page with that name.') }}</p>
    </div>
</dialog>

<script>
(function () {
    var root = document.documentElement, $ = function (id) { return document.getElementById(id); }, all = function (q, f) { document.querySelectorAll(q).forEach(f); };
    var keep = function (k, v) { try { localStorage.setItem(k, v); } catch (e) {} }, read = function (k) { try { return localStorage.getItem(k); } catch (e) { return null; } };
    var side = $('admin-sidebar'), scrim = $('admin-scrim'), from = null;

    // Phone menu
    function openNav() {
        from = document.activeElement; side.classList.add('is-open'); scrim.classList.add('is-open');
        all('[data-open-admin]', function (b) { b.setAttribute('aria-expanded', 'true'); });
        setTimeout(function () { var a = side.querySelector('[aria-current=page]') || side.querySelector('a'); a.focus({ preventScroll: true }); }, 60);
    }
    function closeNav() {
        if (!side.classList.contains('is-open')) return;
        side.classList.remove('is-open'); scrim.classList.remove('is-open');
        all('[data-open-admin]', function (b) { b.setAttribute('aria-expanded', 'false'); }); if (from) from.focus({ preventScroll: true });
    }
    all('[data-open-admin]', function (b) { b.addEventListener('click', openNav); });
    all('[data-close-admin]', function (b) { b.addEventListener('click', closeNav); });
    side.addEventListener('keydown', function (e) {
        if (e.key !== 'Tab' || !side.classList.contains('is-open')) return;
        var f = [].filter.call(side.querySelectorAll('a,button'), function (x) { return x.offsetParent && getComputedStyle(x).visibility !== 'hidden'; }), a = f[0], z = f[f.length - 1];
        if (e.shiftKey && document.activeElement === a) { e.preventDefault(); z.focus(); } else if (!e.shiftKey && document.activeElement === z) { e.preventDefault(); a.focus(); }
    });
    matchMedia('(min-width:1024px)').addEventListener('change', closeNav);

    // Small or full menu on a computer, and folded groups: remembered on this device
    $('ad-rail').addEventListener('click', function () { keep('admin-rail', root.classList.toggle('ad-rail') ? '1' : '0'); });
    var shut = (read('admin-shut') || '').split(',').filter(Boolean);
    all('[data-ad-group]', function (b) {
        var g = $(b.getAttribute('aria-controls')), name = b.dataset.adGroup;
        function set(open) { g.classList.toggle('is-shut', !open); b.setAttribute('aria-expanded', open); }
        if (shut.indexOf(name) > -1 && !g.querySelector('[aria-current=page]')) set(false);
        b.addEventListener('click', function () {
            var open = g.classList.contains('is-shut'); set(open);
            shut = shut.filter(function (x) { return x !== name; }); if (!open) shut.push(name); keep('admin-shut', shut.join(','));
        });
    });
    var here = side.querySelector('[aria-current=page]'), nav = side.querySelector('.ad-nav');
    if (here && here.offsetTop + 50 > nav.clientHeight) nav.scrollTop = here.offsetTop - nav.clientHeight / 2;

    // Small drop-down menus
    function closePops(not) { all('.ad-pop', function (p) { if (p.id !== not) p.hidden = true; }); all('[data-ad-pop]', function (b) { b.setAttribute('aria-expanded', String(!$(b.dataset.adPop).hidden)); }); }
    all('[data-ad-pop]', function (b) { b.addEventListener('click', function () { var p = $(b.dataset.adPop); p.hidden = !p.hidden; closePops(p.id); }); });
    document.addEventListener('click', function (e) { if (!e.target.closest('.ad-drop')) closePops(); });

    // Dark mode
    all('[data-theme-toggle]', function (b) { b.addEventListener('click', function () { keep('theme', root.classList.toggle('dark') ? 'dark' : 'light'); }); });

    // Search
    var find = $('ad-find'), q = $('ad-q'), items = [].slice.call(find.querySelectorAll('.ad-item')), at = 0;
    if (/Mac|iPhone|iPad/.test(navigator.platform)) $('ad-key').textContent = '⌘ K';
    function shown() { return items.filter(function (i) { return !i.hidden; }); }
    function mark(n) { var s = shown(); at = s.length ? (n + s.length) % s.length : 0; items.forEach(function (i) { i.classList.remove('is-on'); }); if (s[at]) { s[at].classList.add('is-on'); s[at].scrollIntoView({ block: 'nearest' }); } }
    function filter() { var w = q.value.trim().toLowerCase().split(/\s+/); items.forEach(function (i) { i.hidden = !w.every(function (x) { return i.dataset.w.indexOf(x) > -1; }); i.style.display = i.hidden ? 'none' : ''; }); $('ad-find-none').hidden = shown().length > 0; mark(0); }
    function openFind() { closeNav(); closePops(); if (find.open) return; q.value = ''; find.showModal(); filter(); q.focus(); }
    all('[data-ad-find]', function (b) { b.addEventListener('click', openFind); });
    q.addEventListener('input', filter);
    q.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown') { e.preventDefault(); mark(at + 1); } else if (e.key === 'ArrowUp') { e.preventDefault(); mark(at - 1); }
        else if (e.key === 'Enter' && !e.isComposing) { e.preventDefault(); var s = shown()[at]; if (s) s.click(); }
    });
    $('ad-find-x').addEventListener('click', function () { find.close(); });
    find.addEventListener('click', function (e) { if (e.target === find) find.close(); });

    document.addEventListener('keydown', function (e) {
        if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); openFind(); }
        if (e.key === 'Escape') { closeNav(); closePops(); }
    });
})();
</script>

@stack('scripts')
</body>
</html>