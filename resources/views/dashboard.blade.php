@extends('layouts.app')

@section('title', __('Dashboard'))

@section('content')
@php
    $firstName = \Illuminate\Support\Str::of($name ?? '')->explode(' ')->first() ?: __('there');
    $hour      = (int) now()->format('G');
    $hello     = $hour < 12 ? __('Good morning') : ($hour < 17 ? __('Good afternoon') : __('Good evening'));
    $days      = collect(range(6, 0))->map(fn ($i) => now()->subDays($i)->format('D'))->all();
    $activePct = $ceiling > 0 ? min(100, round($active / $ceiling * 100)) : 0;
    $cash      = fn ($n) => config('services.numbers.currency.symbol', '₦') . number_format((float) $n, (int) config('services.numbers.currency.decimals', 0));

    // Pass $recentOrders or $picks from DashboardController to override these.
    // Order "meta" is never selected: it can hold account logins.
    $recentOrders ??= rescue(fn () => \Illuminate\Support\Facades\DB::table('log_orders')
        ->where('user_id', auth()->id())
        ->orderByDesc('id')->limit(4)
        ->get(['reference', 'product_name', 'quantity', 'total', 'status', 'created_at']), collect());

    // In-stock products from your own store, in your admin sort order.
    $picks ??= rescue(fn () => \Illuminate\Support\Facades\DB::table('log_products as p')
        ->leftJoin('log_categories as c', 'c.id', '=', 'p.log_category_id')
        ->where('p.is_active', true)->where('p.price', '>', 0)
        ->where(fn ($q) => $q->whereNull('p.log_category_id')->orWhere('c.is_active', true))
        ->whereExists(fn ($q) => $q->selectRaw('1')->from('log_items as i')->whereColumn('i.log_product_id', 'p.id')->where('i.status', 'available'))
        ->select('p.name', 'p.price', 'p.image', 'p.category', 'c.name as cat_name', 'c.icon as cat_icon')
        ->selectSub(fn ($q) => $q->from('log_items as s')->selectRaw('COUNT(*)')->whereColumn('s.log_product_id', 'p.id')->where('s.status', 'available'), 'stock')
        ->orderBy('p.sort')->orderBy('p.name')->limit(4)->get(), collect());

    // Colour icons, same family as the phone bar
    $art = [
        'phone'  => '<rect x="7.5" y="3" width="17" height="26" rx="5" fill="url(#dz-blue)"/><rect x="10" y="6.5" width="12" height="16.5" rx="2.5" fill="#fff"/><path d="M14.9 10.8l-1 8M18.6 10.8l-1 8M12.6 13.4h7.2M12.2 16.4h7.2" fill="none" stroke="#2f6fe4" stroke-width="1.6" stroke-linecap="round"/><path d="M14.3 26h3.4" stroke="#fff" stroke-width="1.7" stroke-linecap="round"/>',
        'bag'    => '<path d="M11.2 13V9.8a4.8 4.8 0 0 1 9.6 0V13" fill="none" stroke="#6d3fd0" stroke-width="2.4" stroke-linecap="round"/><path d="M8.3 10.5h15.4a2.5 2.5 0 0 1 2.5 2.2l1.2 12a3.3 3.3 0 0 1-3.3 3.7H7.9a3.3 3.3 0 0 1-3.3-3.7l1.2-12a2.5 2.5 0 0 1 2.5-2.2z" fill="url(#dz-violet)"/><circle cx="11.2" cy="14.3" r="1.3" fill="#fff"/><circle cx="20.8" cy="14.3" r="1.3" fill="#fff"/><path d="M11.5 19.5a5 5 0 0 0 9 0" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round"/>',
        'wallet' => '<path d="M7 9.500 20.500 4.300a2.200 2.200 0 0 1 3 2v4z" fill="#1c8f57"/><rect x="3.500" y="8.500" width="25" height="19" rx="5" fill="url(#dz-green)"/><path d="M28.500 14.500H22a3.700 3.700 0 0 0 0 7.400h6.500z" fill="#fff"/><circle cx="22.400" cy="18.200" r="1.700" fill="#1fa463"/>',
        'orders' => '<rect x="5.5" y="5" width="21" height="24" rx="5" fill="url(#dz-amber)"/><rect x="8.5" y="9" width="15" height="17" rx="2.5" fill="#fff"/><rect x="11" y="3" width="10" height="6" rx="3" fill="#a85a08"/><path d="m11.3 14.3 1.3 1.3 2.3-2.6M11.3 20.3l1.3 1.3 2.3-2.6" fill="none" stroke="#1fa463" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/><path d="M17.5 14.8h3.3M17.5 20.8h3.3" stroke="#c9ced9" stroke-width="1.8" stroke-linecap="round"/>',
        'grow'   => '<rect x="3.5" y="3.5" width="25" height="25" rx="7" fill="url(#dz-pink)"/><path d="M8.500 21.500l5-5.500 3.700 3.500 6.300-8" fill="none" stroke="#fff" stroke-width="2.600" stroke-linecap="round" stroke-linejoin="round"/><path d="M18.800 10.800l5-.3.200 5" fill="none" stroke="#fff" stroke-width="2.600" stroke-linecap="round" stroke-linejoin="round"/>',
        'spark'  => '<path d="M18.500 6.500c1.200 6 3.500 8.300 9.500 9.500-6 1.200-8.300 3.500-9.500 9.500-1.200-6-3.500-8.300-9.500-9.500 6-1.200 8.300-3.500 9.500-9.500z" fill="url(#dz-amber)" stroke="url(#dz-amber)" stroke-width="1.500" stroke-linejoin="round"/><path d="M8.500 3.500c.6 2.900 1.600 3.900 4.500 4.500-2.900.6-3.900 1.600-4.500 4.500C7.900 9.600 6.900 8.600 4 8c2.900-.6 3.900-1.600 4.500-4.500zM8 20.500c.5 2.400 1.300 3.200 3.700 3.700-2.400.5-3.200 1.300-3.700 3.700-.5-2.400-1.300-3.200-3.700-3.700 2.400-.5 3.200-1.300 3.700-3.700z" fill="#ff9d6b"/>',
        'ticket' => '<g transform="rotate(-18 16 16)"><path d="M5.500 8.500h21A2.500 2.500 0 0 1 29 11v2.300a2.800 2.800 0 0 0 0 5.400V21a2.500 2.500 0 0 1-2.500 2.500h-21A2.500 2.500 0 0 1 3 21v-2.300a2.800 2.800 0 0 0 0-5.400V11a2.500 2.500 0 0 1 2.500-2.500z" fill="url(#dz-teal)"/><path d="M20.500 11v10" stroke="#fff" stroke-width="1.800" stroke-linecap="round" stroke-dasharray=".1 3.300"/><path d="M8 13.800h8M8 18.200h5" stroke="#fff" stroke-width="2.200" stroke-linecap="round"/></g>',
        'track'  => '<path d="M14.500 3.500 25.500 9v11.500L14.500 26 3.500 20.500V9z" fill="#d99a5b"/><path d="M14.500 14.500V26l-11-5.500V9z" fill="#c07f40"/><path d="M14.500 3.500 25.500 9l-11 5.500L3.500 9z" fill="#efbd84"/><path d="m9 6.250 11 5.500v4l-2.500 1.200v-4L6.500 7.500z" fill="#a5672c"/><path d="m25.500 25.500 3 3" stroke="#2456b8" stroke-width="3.600" stroke-linecap="round"/><circle cx="21.500" cy="21.500" r="5.700" fill="#d9ecff" stroke="url(#dz-blue)" stroke-width="2.600"/>',
        'plane'  => '<path d="M29 4 3.200 13.600a.7.7 0 0 0 0 1.300l7.600 2.900z" fill="#8cc6ff"/><path d="M29 4 10.800 17.800l1.700 8.700z" fill="#1d57c4"/><path d="M29 4 12.500 26.500l4.700-5z" fill="#3f86ee"/><path d="M29 4 15 19.700l8.300 6.500a.8.8 0 0 0 1.300-.5z" fill="url(#dz-blue)"/>',
        'key'    => '<path d="M17.500 14.500 5.800 26.200M9.300 22.700l3.300 3.300M13 19l2.600 2.600" fill="none" stroke="#e38b12" stroke-width="3.600" stroke-linecap="round" stroke-linejoin="round"/><circle cx="21" cy="11" r="8" fill="url(#dz-amber)"/><circle cx="22.700" cy="9.300" r="2.700" fill="#fff"/>',
        'gift'   => '<rect x="5.500" y="14" width="21" height="14.500" rx="3.500" fill="url(#dz-red)"/><rect x="3.500" y="9.500" width="25" height="7" rx="2.500" fill="#ff7d81"/><path d="M13.700 9.500h4.600v19h-4.600z" fill="url(#dz-amber)"/><path d="M16 9.500c-1.500-4-4-6-6.300-5.200-2.400 1-1.700 5.200 6.300 5.200zM16 9.500c1.500-4 4-6 6.300-5.200 2.400 1 1.700 5.200-6.300 5.200z" fill="none" stroke="#f09a22" stroke-width="2.200" stroke-linejoin="round"/>',
        'more'   => '<rect x="4" y="4" width="11" height="11" rx="3.8" fill="url(#dz-red)"/><rect x="17" y="4" width="11" height="11" rx="3.8" fill="url(#dz-blue)"/><rect x="4" y="17" width="11" height="11" rx="3.8" fill="url(#dz-amber)"/><rect x="17" y="17" width="11" height="11" rx="5.5" fill="url(#dz-green)"/>',
    ];

    $shortcuts = [
        ['label' => __('Numbers'),      'route' => 'numbers.index',      'art' => 'phone',  'c' => '#3b82f6'],
        ['label' => __('Buy logs'),     'route' => 'logs.index',         'art' => 'bag',    'c' => '#8b5cf6'],
        // Opens the logs store for now. Change the route when it has its own page.
        ['label' => __('Buy socials'),  'route' => 'logs.index',         'art' => 'key',    'c' => '#f09a22'],
        ['label' => __('Add funds'),    'route' => 'wallet.index',       'art' => 'wallet', 'c' => '#22a565'],
        ['label' => __('Orders'),       'route' => 'orders.index',       'art' => 'orders', 'c' => '#f09a22'],
        ['label' => __('Refer & earn'), 'route' => 'affiliates.index',   'art' => 'gift',   'c' => '#e5484d'],
        // These show "Soon" until a route with that name exists, then become links by themselves.
        ['label' => __('Telegram'),       'route' => 'telegram.index',    'art' => 'plane',  'c' => '#3b82f6'],
        ['label' => __('Grow followers'), 'route' => 'followers.index',   'art' => 'grow',   'c' => '#e0529c'],
        ['label' => __('Playground'),     'route' => 'playground.index',  'art' => 'spark',  'c' => '#f09a22'],
        ['label' => __('Tickets'),        'route' => 'tickets.index',     'art' => 'ticket', 'c' => '#14a3a8'],
        ['label' => __('Tracking'),       'route' => 'tracking.index',    'art' => 'track',  'c' => '#c07f40'],
        ['label' => __('More'),         'route' => null,                 'art' => 'more',   'c' => '#7b8496'],
    ];

    $stats = [
        ['label' => __('Spent'),     'value' => $spend['formatted'],     'sub' => $orders . ' ' . trans_choice('order|orders', $orders) . ' · ' . __('avg') . ' ' . $average['formatted']],
        ['label' => __('Deposited'), 'value' => $deposited['formatted'], 'sub' => __('funds added')],
        ['label' => __('Accounts'),  'value' => number_format($accounts), 'sub' => __('bought this week')],
        ['label' => __('Delivered'), 'value' => $rate === null ? '—' : rtrim(rtrim(number_format($rate, 1), '0'), '.') . '%', 'sub' => $rate === null ? __('No numbers in 24h') : __('codes received · 24h')],
    ];

    $arrow = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>';
@endphp

<style>
    /* ── Dashboard: self-contained, colours come from the layout ─────────── */
    .dash { --d-red:var(--blue, #d91f2c); --d-text:var(--accent, #c91b28); --d-tint:var(--blue-t, rgba(217,31,44,.09)); --d-mint:var(--mint, #12a870); --d-mint-t:var(--mint-t, rgba(18,168,112,.11));
            --d-ink:var(--ink, #0f172a); --d-muted:var(--muted, #646d82); --d-line:var(--line, #e6e9f1); --d-card:var(--surface, #fff); --d-soft:var(--bg, #f6f7fa);
            --d-ease:cubic-bezier(.2,.8,.2,1); display:grid; grid-template-columns:minmax(0,1fr); gap:16px; min-width:0; color:var(--d-ink); }
    .dash, .dash * { box-sizing:border-box; }
    .dash a { text-decoration:none; color:inherit; }
    .dash h2, .dash h3, .dash p { margin:0; }
    .dash-num { font-variant-numeric:tabular-nums; letter-spacing:-.02em; }
    .dash-cut { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .dash > * { min-width:0; animation:dash-rise .5s var(--d-ease) backwards; animation-delay:calc(var(--o, 0) * 60ms); }

    /* Greeting + wallet */
    .dash-hello { margin:0 0 8px !important; font-size:16px; font-weight:700; letter-spacing:-.025em; color:var(--d-ink); }
    @media (min-width:1024px) { .dash-hello { display:none; } }   /* already in the top bar */
    .dash-hero { display:grid; grid-template-columns:minmax(0,1fr); gap:14px; }

    /* Shortcuts */
    .dash-apps { display:grid; grid-template-columns:repeat(4, minmax(0,1fr)); gap:11px 6px; }
    @media (min-width:768px) { .dash-apps { grid-template-columns:repeat(6, minmax(0,1fr)); gap:14px 6px; } }
    .dash .dash-app { display:flex; flex-direction:column; align-items:center; gap:5px; min-width:0; padding:0; border:0; background:transparent; color:var(--d-ink); font-size:11.5px; font-weight:600; text-align:center; cursor:pointer;
        animation:dash-pop .5s var(--d-ease) backwards; animation-delay:calc(var(--i) * 40ms + 120ms); -webkit-tap-highlight-color:transparent; }
    .dash-app-ico { display:grid; place-items:center; width:52px; height:52px; border:1px solid color-mix(in srgb, var(--c) 28%, transparent); border-radius:17px; background:color-mix(in srgb, var(--c) 12%, var(--d-card)); transition:transform .25s var(--d-ease), box-shadow .25s; }
    .dash-app-ico svg { width:29px; height:29px; filter:drop-shadow(0 3px 3px rgba(15,23,42,.16)); transition:transform .3s var(--d-ease); }
    .dash-app:hover .dash-app-ico { transform:translateY(-3px); box-shadow:0 12px 18px -12px var(--c); }
    .dash-app:hover .dash-app-ico svg { transform:scale(1.1) rotate(-5deg); }
    .dash-app:active .dash-app-ico { transform:scale(.9); }
    .dash-app > span:last-child { max-width:100%; }
    .dash .dash-app.is-soon { position:relative; color:var(--d-muted); cursor:default; }
    .dash-soon { position:absolute; top:-6px; left:calc(50% + 7px); padding:1px 6px; border:1px solid var(--d-line); border-radius:999px; background:var(--d-card); color:var(--d-text); font-size:9.5px; font-weight:700; line-height:1.35; }

    /* Section heads and cards */
    .dash-head { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:6px; }
    .dash-head h3 { font-size:14.5px; font-weight:700; letter-spacing:-.02em; color:var(--d-ink); }
    .dash .dash-head a { display:inline-flex; align-items:center; gap:3px; flex-shrink:0; padding:4px 0; font-size:12.5px; font-weight:600; color:var(--d-text); }
    .dash-head a svg { transition:transform .2s var(--d-ease); }
    .dash-head a:hover svg { transform:translateX(3px); }
    .dash-card { min-width:0; border:1px solid var(--d-line); border-radius:20px; background:var(--d-card); overflow:hidden; }
    .dash-pad { padding:16px; }
    .dash-cols { display:grid; grid-template-columns:minmax(0,1fr); gap:16px; align-items:start; }
    .dash-cols > div { display:grid; grid-template-columns:minmax(0,1fr); gap:16px; }
    @media (min-width:900px) { .dash-cols.is-two { grid-template-columns:repeat(2, minmax(0,1fr)); } }

    /* Rows */
    .dash .dash-row { display:flex; align-items:center; gap:10px; padding:8px 12px; transition:background .2s; }
    .dash-row + .dash-row { border-top:1px solid var(--d-line); }
    .dash a.dash-row:hover { background:var(--d-soft); }
    .dash-dot { display:grid; place-items:center; width:34px; height:34px; flex-shrink:0; border-radius:11px; color:var(--c); background:color-mix(in srgb, var(--c) 13%, transparent); }
    .dash-dot svg { width:16px; height:16px; }
    .dash-main { flex:1; min-width:0; }
    .dash-main b, .dash-main small { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .dash-main b { font-size:12.5px; font-weight:600; color:var(--d-ink); }
    .dash-main small { margin-top:1px; font-size:11px; color:var(--d-muted); }
    .dash-end { flex-shrink:0; text-align:right; font-size:12.5px; font-weight:700; }
    .dash-end.in { color:var(--d-mint); }
    .dash-end small { display:block; margin-top:1px; font-size:11px; font-weight:600; color:var(--d-muted); }
    .dash-end small.ok { color:var(--d-mint); }
    .dash-pill { flex-shrink:0; display:inline-flex; align-items:center; gap:5px; padding:4px 9px; border-radius:999px; font-size:11px; font-weight:700; background:rgba(245,165,36,.16); color:#92560a; }
    .dark .dash-pill { color:#fbbf24; }
    .dash-pill.done { background:var(--d-mint-t); color:var(--d-mint); }
    .dash-pill i { width:6px; height:6px; border-radius:50%; background:currentColor; animation:dash-blink 1.4s ease-in-out infinite; }
    .dash-code { flex-shrink:0; padding:4px 10px; border-radius:9px; background:var(--d-mint-t); color:var(--d-mint); font-size:13px; font-weight:800; letter-spacing:.08em; font-variant-numeric:tabular-nums; }
    .dash-open { padding:11px 14px; border-top:1px solid var(--d-line); font-size:11.5px; color:var(--d-muted); }
    .dash-meter { height:5px; margin-top:7px; border-radius:9px; background:var(--d-soft); overflow:hidden; }
    .dash-meter i { display:block; height:100%; border-radius:inherit; background:var(--c, var(--d-red)); transform-origin:left; animation:dash-x .9s var(--d-ease) .4s backwards; }
    .dash-none { padding:14px; font-size:12.5px; color:var(--d-muted); }
    .dash .dash-none a { font-weight:700; color:var(--d-text); }

    /* Quick picks */
    .dash-picks { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:9px; }
    @media (min-width:900px) { .dash-picks { grid-template-columns:repeat(4, minmax(0,1fr)); } }
    .dash .dash-pick { display:flex; flex-direction:column; min-width:0; border:1px solid var(--d-line); border-radius:18px; background:var(--d-card); overflow:hidden; transition:transform .25s var(--d-ease), box-shadow .25s; }
    .dash-pick:hover { transform:translateY(-3px); box-shadow:0 20px 28px -22px rgba(15,23,42,.5); }
    .dash-pick:active { transform:scale(.98); }
    .dash-pic { position:relative; display:grid; place-items:center; aspect-ratio:4/3; overflow:hidden; color:var(--d-text); background:linear-gradient(140deg, var(--d-tint), transparent), var(--d-soft); }
    .dash-pic > img { width:100%; height:100%; object-fit:cover; transition:transform .5s var(--d-ease); }
    .dash-pick:hover .dash-pic > img { transform:scale(1.06); }
    .dash-pic-ico { display:grid; place-items:center; }
    .dash-pic-ico svg, .dash-pic-ico img { width:42px; height:42px; }
    .dash-stock { position:absolute; top:8px; right:8px; padding:3px 9px; border-radius:999px; background:var(--d-card); color:var(--d-ink); font-size:10.5px; font-weight:700; box-shadow:0 4px 10px -4px rgba(15,23,42,.35); }
    .dash-pick-text { display:flex; flex-direction:column; flex:1; gap:6px; padding:9px 11px 10px; }
    .dash-pick-text b { display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; font-size:12.5px; font-weight:600; line-height:1.35; color:var(--d-ink); word-break:break-word; }
    .dash-pick-text span { display:flex; align-items:center; justify-content:space-between; gap:6px; margin-top:auto; font-size:13.5px; font-weight:800; color:var(--d-text); }
    .dash-pick-text i { display:grid; place-items:center; width:27px; height:27px; flex-shrink:0; border-radius:50%; background:var(--d-red); color:#fff; }

    /* Your week */
    .dash-week { display:grid; grid-template-columns:minmax(0,1fr); }
    .dash-stats { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:1px; background:var(--d-line); }
    .dash-stat { min-width:0; padding:10px 13px; background:var(--d-card); }
    .dash-stat small { font-size:11.5px; font-weight:500; color:var(--d-muted); }
    .dash-stat b { display:block; margin:2px 0 1px; font-size:clamp(15px, 4.6vw, 18px); font-weight:800; color:var(--d-ink); }
    .dash-stat em { display:block; font-size:11px; font-style:normal; color:var(--d-muted); }
    .dash-trend { padding:14px 14px 12px; border-top:1px solid var(--d-line); }
    .dash-trend > p { margin-bottom:8px; font-size:11.5px; font-weight:500; color:var(--d-muted); }
    .dash-chart { display:grid; grid-template-columns:repeat(7, minmax(0,1fr)); gap:8px; }
    .dash-bar { display:flex; flex-direction:column; align-items:center; gap:5px; font-size:10.5px; font-weight:600; color:var(--d-muted); }
    .dash-bar em { height:14px; font-style:normal; }
    .dash-bar div { position:relative; width:100%; max-width:30px; height:74px; border-radius:8px; background:var(--d-soft); overflow:hidden; }
    .dash-bar i { position:absolute; inset:auto 0 0; border-radius:8px; background:var(--c); transform-origin:bottom; animation:dash-y .8s var(--d-ease) backwards; animation-delay:calc(var(--i) * 60ms + 300ms); }
    @media (min-width:900px) { .dash-week { grid-template-columns:repeat(2, minmax(0,1fr)); } .dash-stat { padding:18px; } .dash-trend { padding:18px; border-top:0; border-left:1px solid var(--d-line); } }

    /* Top services + rank */
    .dash-top { display:grid; gap:13px; }
    .dash-top p { display:flex; justify-content:space-between; gap:10px; font-size:12.5px; font-weight:600; }
    .dash-top p span:last-child { flex-shrink:0; font-size:11.5px; font-weight:500; color:var(--d-muted); }
    .dash-me { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:13px 14px; background:var(--d-tint); }
    .dash-me b { flex-shrink:0; font-size:19px; font-weight:800; color:var(--d-text); }
    .dash-me p { font-size:12.5px; font-weight:600; }
    .dash-me small { font-size:11px; color:var(--d-muted); }
    .dash-medal { display:grid; place-items:center; width:26px; height:26px; margin:0 4px; flex-shrink:0; border-radius:50%; color:#fff; font-size:11px; font-weight:800; background:var(--c); }

    .dash a:focus-visible, .dash button:focus-visible { outline:3px solid var(--d-text); outline-offset:2px; }
    @media (max-width:374px) { .dash-app-ico { width:46px; height:46px; border-radius:15px; } .dash .dash-app { font-size:10.5px; } }

    @keyframes dash-rise  { from { opacity:0; transform:translateY(14px); } }
    @keyframes dash-pop   { from { opacity:0; transform:scale(.7); } }
    @keyframes dash-x     { from { transform:scaleX(0); } }
    @keyframes dash-y     { from { transform:scaleY(0); } }
    @keyframes dash-blink { 50% { opacity:.25; } }
    @media (prefers-reduced-motion: reduce) { .dash *, .dash > *, .dash *::before, .dash *::after { animation:none !important; transition:none !important; } }
</style>

<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
    @foreach (['red' => ['#ff6b70', '#cf1a27'], 'blue' => ['#6db0ff', '#2563dc'], 'violet' => ['#b493ff', '#7443e0'], 'amber' => ['#ffc95c', '#ec8a14'], 'green' => ['#6bdc94', '#1fa463'], 'teal' => ['#5fdcd6', '#0f8f98'], 'pink' => ['#ff8fc4', '#d63384']] as $id => $g)
        <linearGradient id="dz-{{ $id }}" x1="0" y1="0" x2=".4" y2="1"><stop stop-color="{{ $g[0] }}"/><stop offset="1" stop-color="{{ $g[1] }}"/></linearGradient>
    @endforeach
</defs></svg>

<div class="dash">

    {{-- ═══════════ Greeting + wallet ═══════════ --}}
    <section style="--o:0">
        <h2 class="dash-hello">{{ $hello }}, {{ $firstName }}</h2>
        <div class="dash-hero">
            <div class="app-bank">
                <svg class="app-bank-art" viewBox="0 0 200 160" width="225" height="180" style="width:225px !important;height:180px !important;max-width:none !important" fill="none" stroke="#fff" aria-hidden="true"><circle cx="160" cy="20" r="40"/><circle cx="160" cy="20" r="68"/><circle cx="160" cy="20" r="96"/><circle cx="160" cy="20" r="124"/></svg>
                <div class="app-bank-text">
                    <small>{{ __('Wallet balance') }}</small>
                    <div class="app-bank-row">
                        <span class="app-bank-amt" data-wallet-balance data-count-up>{{ $balance['formatted'] }}</span>
                        <button type="button" class="app-eye" data-balance-eye aria-pressed="false" aria-label="{{ __('Hide balance') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/><path class="slash" d="M3.5 3.5l17 17"/></svg></button>
                    </div>
                </div>
                <a href="{{ route('wallet.index') }}" class="app-bank-add"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>{{ __('Add funds') }}</a>
            </div>

    {{-- ═══════════ Shortcuts ═══════════ --}}
    <nav class="dash-apps" aria-label="{{ __('Shortcuts') }}">
        @foreach ($shortcuts as $i => $a)
            @if ($a['route'] && ! Route::has($a['route']))
                <span class="dash-app is-soon" style="--i:{{ $i }}; --c:{{ $a['c'] }}">
                    <span class="dash-app-ico"><svg viewBox="0 0 32 32" width="30" height="30" style="display:block;width:30px !important;height:30px !important;max-width:none !important" aria-hidden="true">{!! $art[$a['art']] !!}</svg></span>
                    <i class="dash-soon" style="font-style:normal">{{ __('Soon') }}</i>
                    <span>{{ $a['label'] }}</span>
                </span>
            @elseif ($a['route'])
                <a href="{{ route($a['route']) }}" class="dash-app" style="--i:{{ $i }}; --c:{{ $a['c'] }}">
                    <span class="dash-app-ico"><svg viewBox="0 0 32 32" width="30" height="30" style="display:block;width:30px !important;height:30px !important;max-width:none !important" aria-hidden="true">{!! $art[$a['art']] !!}</svg></span>
                    <span class="dash-cut">{{ $a['label'] }}</span>
                </a>
            @else
                {{-- Opens the full menu on phones; computers already show it --}}
                <button type="button" data-open-sidebar class="dash-app app-mobile-only" style="--i:{{ $i }}; --c:{{ $a['c'] }}">
                    <span class="dash-app-ico"><svg viewBox="0 0 32 32" width="30" height="30" style="display:block;width:30px !important;height:30px !important;max-width:none !important" aria-hidden="true">{!! $art[$a['art']] !!}</svg></span>
                    <span class="dash-cut">{{ $a['label'] }}</span>
                </button>
                <a href="{{ Route::has('settings.index') ? route('settings.index') : '#' }}" class="dash-app app-desktop-only" style="--i:{{ $i }}; --c:{{ $a['c'] }}">
                    <span class="dash-app-ico"><svg viewBox="0 0 32 32" width="30" height="30" style="display:block;width:30px !important;height:30px !important;max-width:none !important" aria-hidden="true">{!! $art[$a['art']] !!}</svg></span>
                    <span class="dash-cut">{{ __('Settings') }}</span>
                </a>
            @endif
        @endforeach
    </nav>
        </div>
    </section>

    {{-- Banners are off for now. To bring them back, move this line out of the comment:
         @include('partials.banners', ['class' => '']) --}}

    {{-- ═══════════ Numbers today + recent orders ═══════════ --}}
    @php $showLive = $live->isNotEmpty() || $active > 0; @endphp
    <div class="dash-cols {{ $showLive ? 'is-two' : '' }}" style="--o:2">
        @if ($showLive)
            <section>
                <div class="dash-head">
                    <h3>{{ __('Your numbers today') }}</h3>
                    <a href="{{ route('numbers.index') }}">{{ __('Open') }} {!! $arrow !!}</a>
                </div>
                <div class="dash-card">
                    @foreach ($live as $n)
                        @php $done = $n['status'] === 'Completed'; @endphp
                        <a href="{{ route('numbers.index') }}" class="dash-row">
                            <span class="dash-dot" style="--c: {{ $done ? 'var(--d-mint)' : '#3b82f6' }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $done ? '<path d="m5 12.5 4.5 4.5L19 7.5"/>' : '<circle cx="12" cy="12" r="9"/><path d="M12 7.5V12l3 2"/>' !!}</svg>
                            </span>
                            <span class="dash-main">
                                <b>{{ $n['service'] ?? __('Number') }}</b>
                                <small class="dash-num">{{ $n['number'] ?? '—' }}</small>
                            </span>
                            @if ($done && $n['code'])
                                <span class="dash-code">{{ $n['code'] }}</span>
                            @elseif ($done)
                                <span class="dash-pill done">{{ __('Done') }}</span>
                            @else
                                <span class="dash-pill"><i></i>{{ __('Waiting') }}</span>
                            @endif
                        </a>
                    @endforeach
                    @if ($active > 0)
                        <div class="dash-open">
                            {{ __(':n of :max numbers open', ['n' => $active, 'max' => $ceiling ?: '∞']) }}
                            @if ($ceiling > 0)<div class="dash-meter"><i style="width: {{ $activePct }}%"></i></div>@endif
                        </div>
                    @endif
                </div>
            </section>
        @endif

        <section>
            <div class="dash-head">
                <h3>{{ __('Recent orders') }}</h3>
                <a href="{{ route('orders.index', ['tab' => 'accounts']) }}">{{ __('See all') }} {!! $arrow !!}</a>
            </div>
            <div class="dash-card">
                @forelse ($recentOrders as $o)
                    <a href="{{ route('orders.index', ['tab' => 'accounts']) }}" class="dash-row">
                        <span class="dash-dot" style="--c: #8b5cf6"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 8 4.5v9L12 21l-8-4.5v-9z"/><path d="m4 7.5 8 4.5 8-4.5M12 12v9"/></svg></span>
                        <span class="dash-main">
                            <b>{{ $o->product_name }}</b>
                            <small>{{ $o->quantity }}× · {{ \Illuminate\Support\Carbon::parse($o->created_at)->diffForHumans() }}</small>
                        </span>
                        <span class="dash-end dash-num">{{ $cash($o->total) }}<small class="{{ $o->status === 'delivered' ? 'ok' : '' }}">{{ __(\Illuminate\Support\Str::ucfirst($o->status)) }}</small></span>
                    </a>
                @empty
                    <p class="dash-none">{{ __('No orders yet.') }} <a href="{{ route('logs.index') }}">{{ __('Start shopping') }}</a></p>
                @endforelse
            </div>
        </section>
    </div>

    {{-- ═══════════ Quick picks ═══════════ --}}
    @if ($picks->isNotEmpty())
        <section style="--o:3">
            <div class="dash-head">
                <h3>{{ __('Quick picks') }}</h3>
                <a href="{{ route('logs.index') }}">{{ __('Browse all') }} {!! $arrow !!}</a>
            </div>
            <div class="dash-picks">
                @foreach ($picks as $p)
                    <a href="{{ route('logs.index') }}#cat-{{ \Illuminate\Support\Str::slug($p->cat_name ?? $p->category ?? __('Other')) }}" class="dash-pick">
                        <span class="dash-pic">
                            @if ($p->image)
                                <img src="{{ route('media.show', $p->image) }}" alt="" loading="lazy">
                            @else
                                <span class="dash-pic-ico">@include('partials.brand-icon', ['icon' => $p->cat_icon ?? '', 'class' => 'h-10 w-10'])</span>
                            @endif
                            <span class="dash-stock">{{ __(':n in stock', ['n' => number_format($p->stock)]) }}</span>
                        </span>
                        <span class="dash-pick-text">
                            <b>{{ $p->name }}</b>
                            <span class="dash-num">{{ $cash($p->price) }} <i>{!! $arrow !!}</i></span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ═══════════ Your week ═══════════ --}}
    <section style="--o:4">
        <div class="dash-head"><h3>{{ __('Your week') }}</h3></div>
        <div class="dash-card dash-week">
            <div class="dash-stats">
                @foreach ($stats as $s)
                    <div class="dash-stat">
                        <small>{{ $s['label'] }}</small>
                        <b class="dash-num dash-cut">{{ $s['value'] }}</b>
                        <em class="dash-cut">{{ $s['sub'] }}</em>
                    </div>
                @endforeach
            </div>
            <div class="dash-trend">
                <p>{{ __('Numbers that received a code, per day') }}</p>
                <div class="dash-chart" role="img" aria-label="{{ __('Delivery rate for the last 7 days') }}: {{ collect($trend)->map(fn ($v, $i) => ($days[$i] ?? '') . ' ' . $v . '%')->implode(', ') }}">
                    @foreach ($trend as $i => $v)
                        <div class="dash-bar">
                            <em class="dash-num">{{ $v ? $v . '%' : '' }}</em>
                            <div>@if ($v > 0)<i style="height: {{ min(100, max(8, $v)) }}%; --i: {{ $i }}; --c: {{ $v >= 70 ? 'var(--d-mint)' : ($v >= 40 ? '#f5a524' : '#ef6a5a') }}"></i>@endif</div>
                            <span>{{ $days[$i] ?? '' }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- ═══════════ Activity · top services · rank ═══════════ --}}
    <div class="dash-cols is-two" style="--o:5">
        <section>
            <div class="dash-head">
                <h3>{{ __('Recent activity') }}</h3>
                <a href="{{ Route::has('transactions.index') ? route('transactions.index') : route('wallet.index') }}">{{ __('See all') }} {!! $arrow !!}</a>
            </div>
            <div class="dash-card">
                @forelse ($ledger as $t)
                    @php
                        [$label, $c, $icon] = match ($t['type']) {
                            'topup'    => [__('Wallet funded'), 'var(--d-mint)', '<path d="M12 5v14M6 13l6 6 6-6"/>'],
                            'purchase' => [__('Purchase'),      '#8b5cf6',       '<path d="M6 8h12l-1 12H7L6 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>'],
                            'refund'   => [__('Refund'),        '#3b82f6',       '<path d="M3 7v6h6"/><path d="M3 13a9 9 0 1 0 3-7.7L3 8"/>'],
                            'reversal' => [__('Reversal'),      '#f09a22',       '<path d="M3 7v6h6"/><path d="M3 13a9 9 0 1 0 3-7.7L3 8"/>'],
                            default    => [__('Adjustment'),    '#7b8496',       '<path d="M5 9h14M5 15h14"/>'],
                        };
                    @endphp
                    <div class="dash-row">
                        <span class="dash-dot" style="--c: {{ $c }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg></span>
                        <span class="dash-main">
                            <b>{{ $label }}</b>
                            <small>{{ \Illuminate\Support\Carbon::parse($t['at'])->diffForHumans() }}</small>
                        </span>
                        <span class="dash-end dash-num {{ $t['amount'] >= 0 ? 'in' : '' }}">{{ $t['formatted'] }}</span>
                    </div>
                @empty
                    <p class="dash-none">{{ __('Nothing here yet.') }} <a href="{{ route('wallet.index') }}">{{ __('Add funds') }}</a></p>
                @endforelse
            </div>
        </section>

        <div>
            <section>
                <div class="dash-head"><h3>{{ __('Your top services') }}</h3></div>
                <div class="dash-card">
                    @if ($top->isNotEmpty())
                        @php $most = max(1, $top->max('count')); $colors = ['#e5484d', '#3b82f6', '#8b5cf6', '#f09a22', '#22a565']; @endphp
                        <div class="dash-top dash-pad">
                            @foreach ($top as $s)
                                <div>
                                    <p><span class="dash-cut">{{ $s['service'] ?? __('Service') }}</span><span class="dash-num">{{ $s['count'] }}× · {{ $s['spend']['formatted'] }}</span></p>
                                    <div class="dash-meter"><i style="width: {{ round($s['count'] / $most * 100) }}%; --c: {{ $colors[$loop->index % 5] }}"></i></div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="dash-none">{{ __('No favourites yet.') }} <a href="{{ route('numbers.index') }}">{{ __('Buy a number') }}</a></p>
                    @endif
                </div>
            </section>

            @if ($rank['podium']->isNotEmpty())
                <section>
                    <div class="dash-head"><h3>{{ __('Top depositors') }}</h3></div>
                    <div class="dash-card">
                        <div class="dash-me">
                            <div>
                                <p>{{ $rank['position'] ? __('Your position') : __('Not ranked yet') }}</p>
                                <small>{{ $rank['position'] ? __(':amt deposited', ['amt' => $rank['deposited']['formatted']]) : __('Deposit to join the board') }}</small>
                            </div>
                            <b class="dash-num">{{ $rank['position'] ? '#' . $rank['position'] : '—' }}</b>
                        </div>
                        @foreach ($rank['podium'] as $r)
                            <div class="dash-row" style="border-top:1px solid var(--d-line)">
                                <span class="dash-medal" style="--c: {{ [1 => '#d98a0b', 2 => '#7d8a9e', 3 => '#b45a2a'][$r['position']] ?? '#64748b' }}">{{ $r['position'] }}</span>
                                <span class="dash-main"><b @if ($r['is_you']) style="color:var(--d-text)" @endif>{{ $r['is_you'] ? __('You') : $r['name'] }}</b></span>
                                <span class="dash-end dash-num">{{ $r['deposited']['formatted'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </div>
</div>
@endsection