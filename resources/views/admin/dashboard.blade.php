@extends('layouts.admin')

@section('title', __('Dashboard'))

@php
    $dIcons = [
        'cash'   => '<rect x="3" y="6" width="18" height="12" rx="3"/><circle cx="12" cy="12" r="2.500"/>',
        'bag'    => '<path d="M6 8h12l-1 12H7zM9 8V6.500a3 3 0 0 1 6 0V8"/>',
        'plus'   => '<path d="M12 5v14M5 12h14"/>',
        'users'  => '<circle cx="9" cy="8" r="3.200"/><path d="M3.500 20a5.500 5.500 0 0 1 11 0M16 5.200a3.200 3.200 0 0 1 0 6M20.500 20a5.500 5.500 0 0 0-4-5.300"/>',
        'wallet' => '<rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10.500h18M7 15h3"/>',
        'hash'   => '<path d="M4 9h16M4 15h16M10 4 8 20M16 4l-2 16"/>',
        'layers' => '<path d="m12 4 9 4.500-9 4.500-9-4.500zM3 13.500 12 18l9-4.500"/>',
        'star'   => '<path d="m12 4 2.400 5 5.600.700-4.100 3.800 1.100 5.500-5-2.700L7 19l1.100-5.500L4 9.700 9.600 9z"/>',
        'image'  => '<rect x="3.500" y="4" width="17" height="16" rx="3"/><circle cx="9" cy="9.500" r="1.500"/><path d="m20.500 15-4.500-4.500L6 20"/>',
        'globe'  => '<circle cx="12" cy="12" r="8.500"/><path d="M3.500 12h17M12 3.500c5 5 5 12 0 17M12 3.500c-5 5-5 12 0 17"/>',
        'note'   => '<path d="M5 4h10l4 4v12H5zM9 10h6M9 14h6"/>',
        'cog'    => '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
        'go'     => '<path d="m9 6 6 6-6 6"/>',
        'tick'   => '<path d="m5 12.500 4.500 4.500L19 7.500"/>',
        'stuck'  => '<path d="M12 4 3 19.500h18zM12 10v4M12 17v.01"/>',
        'wait'   => '<circle cx="12" cy="12" r="8.500"/><path d="M12 7.500V12l3 2"/>',
        'stock'  => '<path d="m12 4 9 4.500-9 4.500-9-4.500zM3 13.500 12 18l9-4.500"/>',
        'ban'    => '<circle cx="12" cy="12" r="8.500"/><path d="m6 6 12 12"/>',
    ];
    $dIcon = fn ($n) => new \Illuminate\Support\HtmlString('<svg viewBox="0 0 24 24" aria-hidden="true">' . $dIcons[$n] . '</svg>');
    $dGo   = fn ($r) => $r && Route::has($r[0]) ? route($r[0], $r[1]) : null;
    $dAgo  = fn ($at) => $at ? \Illuminate\Support\Carbon::parse($at)->diffForHumans() : '';
@endphp

@section('header')
    <div class="dh">
        <div>
            <p id="d-date">{{ now()->format('l, j F Y') }}</p>
            <h2 id="d-hi">{{ __('Welcome') }}, {{ \Illuminate\Support\Str::before(auth('admin')->user()->name ?? __('Admin'), ' ') }}</h2>
        </div>
    </div>
@endsection

@section('content')
<style>
.dh p{margin:0;font-size:12.5px;font-weight:500;color:var(--ad-m)}
.dh h2{margin:2px 0 0;font-size:24px;font-weight:800;letter-spacing:-.04em;line-height:1.2;color:var(--ad-i)}
.d{color:var(--ad-i);font-size:13px;line-height:1.45;display:grid;gap:16px;grid-template-columns:minmax(0,1fr)}
.d *{box-sizing:border-box}
.d svg{width:17px!important;height:17px!important;min-width:17px;flex:none;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
.d a{text-decoration:none}
.d a.d-row{color:inherit}
.d :is(a,button,[tabindex]):focus-visible{outline:2px solid var(--ad-o);outline-offset:2px}
.d-card{border:1px solid var(--ad-l);border-radius:22px;background:var(--ad-s);padding:18px;min-width:0}
.d-in{animation:d-in .45s var(--ad-ease) both;animation-delay:calc(var(--n,0)*55ms)}
@keyframes d-in{from{opacity:0;translate:0 12px}}
.d-h{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px}
.d-h h3{margin:0;font-size:14.5px;font-weight:700;letter-spacing:-.02em}
.d-h a{font-size:12.5px;font-weight:700;color:var(--ad-od);padding:8px 0}
/* top cards */
.d-tiles{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px}
.d-tile{position:relative;overflow:hidden;border-radius:20px;padding:15px 16px;color:#fff;background:var(--c);min-width:0;transition:translate .2s var(--ad-ease)}
a.d-tile:hover{translate:0 -2px}
.d-tile div{display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:12.5px;font-weight:600}
.d-tile i{display:grid;place-items:center;width:32px;height:32px;border-radius:99px;background:rgba(255,255,255,.17);flex:none}
.d-tile b{display:block;margin:9px 0 3px;font-size:clamp(17px,1.65vw,23px);font-weight:800;letter-spacing:-.04em;line-height:1.15;overflow-wrap:anywhere}
.d-tile small{display:block;font-size:11.5px;font-weight:500;opacity:.92}
.d-tile.is-soft{background:var(--ad-peach);color:var(--ad-brown)}
.d-tile.is-soft i{background:var(--ad-s);color:var(--ad-od)}
.dark .d-tile:not(.is-soft){background:color-mix(in srgb,var(--c) 82%,#000)}
/* columns */
.d-cols{display:grid;grid-template-columns:minmax(0,1fr) 316px;gap:16px;align-items:start}
.d-col{display:grid;grid-template-columns:minmax(0,1fr);gap:16px;min-width:0}
/* chart */
.d-pick{display:flex;gap:3px;padding:3px;border-radius:99px;background:var(--ad-f)}
.d-pick button{min-height:34px;padding:0 13px;border:0;border-radius:99px;background:none;color:var(--ad-m);font-size:12px;font-weight:700;cursor:pointer}
.d-pick button[aria-pressed=true]{background:var(--ad-s);color:var(--ad-od);box-shadow:0 1px 4px rgba(20,10,5,.12)}
.dark .d-pick button[aria-pressed=true]{background:var(--ad-ot)}
.d-sum{display:flex;align-items:baseline;flex-wrap:wrap;gap:3px 9px}
.d-sum b{font-size:26px;font-weight:800;letter-spacing:-.045em;line-height:1.15}
.d-sum span{color:var(--ad-m);font-size:12.5px}
.d-plot{position:relative;height:190px;margin:18px 0 0 44px;border-bottom:1px solid var(--ad-l)}
.d-line{position:absolute;left:0;right:0;height:0;border-top:1px solid var(--ad-l);opacity:.7}
.d-line span{position:absolute;right:calc(100% + 8px);top:-8px;font-size:11px;color:var(--ad-m);white-space:nowrap}
.d-bars{position:absolute;inset:0;display:flex;touch-action:pan-y;outline-offset:6px!important;border-radius:4px}
.d-bar{flex:1;display:flex;align-items:flex-end;justify-content:center;min-width:0;padding:0 1px}
.d-bar i{display:block;width:100%;max-width:24px;border-radius:4px 4px 0 0;background:var(--ad-o);transform-origin:bottom;animation:d-grow .5s var(--ad-ease) both;transition:opacity .15s}
@keyframes d-grow{from{transform:scaleY(0)}}
.d-bars.is-on .d-bar:not(.is-on) i{opacity:.35}
.d-axis{display:flex;justify-content:space-between;margin:7px 0 0 44px;font-size:11px;color:var(--ad-m)}
.d-tip{position:absolute;bottom:calc(100% + 4px);z-index:3;min-width:150px;max-width:210px;padding:10px 12px;border-radius:14px;background:#241712;color:#fff;font-size:12px;pointer-events:none;box-shadow:0 10px 26px -10px rgba(0,0,0,.45)}
.dark .d-tip{background:#34343a}
.d-tip b{display:block;font-size:14px;margin:1px 0 3px}
.d-tip p{display:flex;justify-content:space-between;gap:14px;margin:2px 0 0;opacity:.9}
.d-shops{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px 26px;margin-top:20px;padding-top:16px;border-top:1px solid var(--ad-l)}
.d-shop div{display:flex;justify-content:space-between;gap:10px;font-size:12.5px}
.d-shop b{font-weight:700}
.d-shop span{color:var(--ad-m)}
.d-track{height:7px;margin-top:6px;border-radius:99px;background:var(--ad-f);overflow:hidden}
.d-track i{display:block;height:100%;border-radius:99px;background:var(--ad-o);transition:width .5s var(--ad-ease)}
/* rows */
.d-row{display:flex;align-items:center;gap:11px;min-height:58px;padding:9px 0;border-top:1px solid var(--ad-l)}
.d-h+.d-row,.d-quick .d-row:first-child{border-top:0}
a.d-row{border-radius:0;transition:opacity .15s}
a.d-row:hover .d-t b{color:var(--ad-od)}
.d-ic{display:grid;place-items:center;width:38px;height:38px;border-radius:13px;background:var(--ad-ot);color:var(--ad-od);flex:none}
.d-ic.is-wait{background:var(--ad-warnt);color:var(--ad-warn)}
.d-ic.is-ok{background:var(--ad-okt);color:var(--ad-ok)}
.d-t{flex:1;min-width:0}
.d-t b{display:block;font-size:13px;font-weight:650;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.d-t small{display:block;font-size:11.5px;color:var(--ad-m);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.d-t.is-wrap small{white-space:normal;overflow-wrap:anywhere}
.d-r{flex:none;text-align:right}
.d-r b{display:block;font-size:13px;font-weight:700}
.d-tag{display:inline-block;margin-top:2px;padding:2px 8px;border-radius:99px;font-size:11px;font-weight:600;background:var(--ad-f);color:var(--ad-m)}
.d-tag.is-ok{background:var(--ad-okt);color:var(--ad-ok)}.d-tag.is-wait{background:var(--ad-warnt);color:var(--ad-warn)}
.d-n{min-width:28px;padding:3px 8px;border-radius:99px;background:var(--ad-peach);color:var(--ad-brown);font-size:12px;font-weight:800;text-align:center;flex:none}
.d-face{display:grid;place-items:center;width:36px;height:36px;border-radius:99px;background:var(--ad-peach);color:var(--ad-brown);font-size:13px;font-weight:800;flex:none}
.d-go{color:var(--ad-m);display:flex}
.d-none{margin:0;padding:22px 10px;text-align:center;color:var(--ad-m)}
.d-quick{display:grid;gap:0}
.d-hide{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%);white-space:nowrap}
@media(max-width:1279px){.d-tiles{grid-template-columns:repeat(6,minmax(0,1fr))}.d-tile{grid-column:span 2}.d-tile:nth-child(n+4){grid-column:span 3}.d-tile b{font-size:22px}}
@media(max-width:1179px){.d-cols{grid-template-columns:repeat(2,minmax(0,1fr))}.d-col{display:contents}.d-cols section{order:var(--ord)}.d-wide{grid-column:1/-1}}
@media(max-width:699px){.d,.d-cols,.d-col{gap:12px}.d-card{padding:15px;border-radius:20px}.d-tiles{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.d-tile,.d-tile:nth-child(n+4){grid-column:auto;padding:13px 14px}.d-tile:first-child{grid-column:1/-1}.d-tile b{font-size:19px}.d-tile:first-child b{font-size:28px}
.d-cols,.d-shops{grid-template-columns:minmax(0,1fr)}.d-plot{height:160px}.dh h2{font-size:22px}.d-quick{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.d-quick .d-row,.d-quick .d-row:first-child{border:1px solid var(--ad-l);border-radius:16px;padding:9px 11px}.d-quick .d-go{display:none}.d-quick .d-t b{white-space:normal;line-height:1.25}}
@media(prefers-reduced-motion:reduce){.d *{animation:none!important;transition:none!important}}
</style>

<div class="d">
    {{-- ───────── Today ───────── --}}
    <div class="d-tiles">
        <div class="d-tile d-in" style="--c:#2a1710">
            <div>{{ __('Sales today') }}<i>{{ $dIcon('cash') }}</i></div>
            <b>{{ $stats['sales_today']['formatted'] }}</b>
            <small>{{ $stats['sales_yesterday']['formatted'] }} {{ __('yesterday') }}</small>
        </div>
        <a class="d-tile d-in" style="--c:#c83f13;--n:1" href="{{ route('admin.orders.index') }}">
            <div>{{ __('Orders today') }}<i>{{ $dIcon('bag') }}</i></div>
            <b>{{ number_format($stats['orders_today']) }}</b>
            <small>{{ number_format($stats['orders_yesterday']) }} {{ __('yesterday') }}</small>
        </a>
        <a class="d-tile d-in" style="--c:#177245;--n:2" href="{{ route('admin.transactions.index') }}">
            <div>{{ __('Added to wallets') }}<i>{{ $dIcon('plus') }}</i></div>
            <b>{{ $stats['topups_today']['formatted'] }}</b>
            <small>{{ $stats['topups_yesterday']['formatted'] }} {{ __('yesterday') }}</small>
        </a>
        <a class="d-tile d-in" style="--c:#8a4a31;--n:3" href="{{ route('admin.customers.index') }}">
            <div>{{ __('Customers') }}<i>{{ $dIcon('users') }}</i></div>
            <b>{{ number_format($stats['customers']) }}</b>
            <small>{{ number_format($stats['customers_new']) }} {{ __('new today') }}</small>
        </a>
        <div class="d-tile is-soft d-in" style="--n:4">
            <div>{{ __('Held in wallets') }}<i>{{ $dIcon('wallet') }}</i></div>
            <b>{{ $stats['held']['formatted'] }}</b>
            <small>{{ __('Money customers have not spent') }}</small>
        </div>
    </div>

    <div class="d-cols">
        <div class="d-col">
            {{-- ───────── Sales ───────── --}}
            <section class="d-card d-wide d-in" style="--ord:1;--n:3" aria-labelledby="d-sales">
                <div class="d-h">
                    <h3 id="d-sales">{{ __('Sales') }}</h3>
                    <div class="d-pick" id="d-pick">
                        <button type="button" data-d="7" aria-pressed="true">{{ __('7 days') }}</button>
                        <button type="button" data-d="14" aria-pressed="false">{{ __('14') }}</button>
                        <button type="button" data-d="30" aria-pressed="false">{{ __('30') }}</button>
                    </div>
                </div>
                <div class="d-sum"><b id="d-total"></b><span id="d-count"></span></div>
                <div class="d-plot" id="d-plot">
                    <div id="d-lines" aria-hidden="true"></div>
                    <div class="d-bars" id="d-bars" tabindex="0" role="group" aria-label="{{ __('Sales for each day. Use the left and right arrow keys.') }}"></div>
                    <div class="d-tip" id="d-tip" hidden></div>
                </div>
                <div class="d-axis" id="d-axis" aria-hidden="true"></div>
                <p class="d-hide" id="d-say" aria-live="polite"></p>
                <div class="d-shops" id="d-shops"></div>
                <p style="margin:16px 0 0;font-size:12px;color:var(--ad-m)">{{ __('This month') }} <b style="color:var(--ad-i)">{{ $stats['sales_month']['formatted'] }}</b> · {{ __('All time') }} <b style="color:var(--ad-i)">{{ $stats['sales_all']['formatted'] }}</b></p>
            </section>

            {{-- ───────── Latest orders ───────── --}}
            <section class="d-card d-wide d-in" style="--ord:4;--n:4">
                <div class="d-h"><h3>{{ __('Latest orders') }}</h3><a href="{{ route('admin.orders.index') }}">{{ __('See all') }}</a></div>
                @forelse ($orders as $o)
                    @php $u = $dGo($o['route']); @endphp
                    <{{ $u ? 'a' : 'div' }} class="d-row" @if ($u) href="{{ $u }}" @endif>
                        <span class="d-ic">{{ $dIcon($o['icon']) }}</span>
                        <span class="d-t"><b>{{ $o['title'] }}</b><small>{{ $o['who'] }} · {{ $dAgo($o['at']) }}</small></span>
                        <span class="d-r"><b>{{ $o['amount'] }}</b><span class="d-tag is-{{ $o['tone'] }}">{{ $o['status'] }}</span></span>
                    </{{ $u ? 'a' : 'div' }}>
                @empty
                    <p class="d-none">{{ __('No orders yet. New ones show here by themselves.') }}</p>
                @endforelse
            </section>

            {{-- ───────── Best sellers ───────── --}}
            <section class="d-card d-in" style="--ord:5;--n:6">
                <div class="d-h"><h3>{{ __('Best sellers this month') }}</h3></div>
                @forelse ($top as $i => $t)
                    <div class="d-row"><span class="d-n">{{ $i + 1 }}</span><span class="d-t"><b>{{ $t['name'] }}</b><small>{{ number_format($t['n']) }} {{ $t['n'] === 1 ? __('order') : __('orders') }}</small></span><span class="d-r"><b>{{ $t['total']['formatted'] }}</b></span></div>
                @empty
                    <p class="d-none">{{ __('No sales this month yet.') }}</p>
                @endforelse
            </section>
        </div>

        <div class="d-col d-aside">
            {{-- ───────── Needs attention ───────── --}}
            <section class="d-card d-in" style="--ord:2;--n:4">
                <div class="d-h"><h3>{{ __('Needs your attention') }}</h3></div>
                @forelse ($attention as $a)
                    @php $u = $dGo($a['route']); @endphp
                    <{{ $u ? 'a' : 'div' }} class="d-row" @if ($u) href="{{ $u }}" @endif>
                        <span class="d-ic is-wait">{{ $dIcon($a['kind']) }}</span>
                        <span class="d-t is-wrap"><b style="white-space:normal">{{ $a['title'] }}</b><small>{{ $a['text'] }}</small></span>
                        <span class="d-n">{{ number_format($a['n']) }}</span>
                    </{{ $u ? 'a' : 'div' }}>
                @empty
                    <div class="d-row"><span class="d-ic is-ok">{{ $dIcon('tick') }}</span><span class="d-t"><b>{{ __('All good') }}</b><small>{{ __('Nothing to fix right now') }}</small></span></div>
                @endforelse
            </section>

            {{-- ───────── Quick actions ───────── --}}
            <section class="d-card d-in" style="--ord:3;--n:5">
                <div class="d-h"><h3>{{ __('Quick actions') }}</h3></div>
                <div class="d-quick">
                    @foreach ([['Write a note', 'admin.notes.index', 'note', '?new=1'], ['Add accounts', 'admin.logs.index', 'layers', ''], ['Find a customer', 'admin.customers.index', 'users', ''], ['Change a banner', 'admin.banners.index', 'image', ''], ['Prices and settings', 'admin.settings.index', 'cog', '']] as [$l, $r, $i, $q])
                        @if (Route::has($r))
                            <a class="d-row" href="{{ route($r) . $q }}"><span class="d-ic">{{ $dIcon($i) }}</span><span class="d-t"><b>{{ __($l) }}</b></span><span class="d-go">{{ $dIcon('go') }}</span></a>
                        @endif
                    @endforeach
                </div>
            </section>

            {{-- ───────── New customers ───────── --}}
            <section class="d-card d-in" style="--ord:6;--n:7">
                <div class="d-h"><h3>{{ __('New customers') }}</h3><a href="{{ route('admin.customers.index') }}">{{ __('See all') }}</a></div>
                @forelse ($people as $p)
                    <a class="d-row" href="{{ route('admin.customers.show', $p->id) }}">
                        <span class="d-face">{{ mb_strtoupper(mb_substr(trim((string) $p->name), 0, 1)) ?: '?' }}</span>
                        <span class="d-t"><b>{{ $p->name }}</b><small>{{ $dAgo($p->created_at) }}</small></span>
                        @if ($p->suspended_at)<span class="d-tag is-wait">{{ __('Suspended') }}</span>@else<span class="d-go">{{ $dIcon('go') }}</span>@endif
                    </a>
                @empty
                    <p class="d-none">{{ __('No customers yet.') }}</p>
                @endforelse
            </section>
        </div>
    </div>
</div>

@push('scripts')
<script>window.DASH = {!! \Illuminate\Support\Js::from(['days' => $days, 'shops' => $shops, 'symbol' => $symbol]) !!};</script>
@verbatim
<script>
(function () {
    var D = window.DASH, $ = function (id) { return document.getElementById(id); }, hour = new Date().getHours();
    var hi = $('d-hi'); hi.textContent = 'Good ' + (hour < 12 ? 'morning' : hour < 17 ? 'afternoon' : 'evening') + ',' + hi.textContent.split(',').slice(1).join(',');
    var cash = function (n) { return D.symbol + Number(n).toLocaleString('en-US', { maximumFractionDigits: 0 }); };
    var tiny = function (n) { return D.symbol + (n >= 1e6 ? +(n / 1e6).toFixed(1) + 'm' : n >= 1e3 ? +(n / 1e3).toFixed(1) + 'k' : n); };
    var el = function (t, c, x) { var e = document.createElement(t); if (c) e.className = c; if (x !== undefined) e.textContent = x; return e; };
    var days = [], on = -1, bars = $('d-bars'), tip = $('d-tip');

    // A round number at the top of the chart, a little above the best day
    function roof(n) { if (n <= 0) return 1000; var p = Math.pow(10, Math.floor(Math.log10(n))), r = [1, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10].find(function (x) { return x * p >= n; }); return Math.max(2, r * p); }

    function draw(count) {
        days = D.days.slice(-count); hide();
        var total = 0, orders = 0, max = roof(Math.max.apply(null, days.map(function (d) { return d.total; })));
        bars.replaceChildren.apply(bars, days.map(function (d, i) {
            total += d.total; orders += d.orders; var b = el('div', 'd-bar'), x = el('i');
            x.style.height = d.total > 0 ? 'max(3px,' + (d.total / max * 100) + '%)' : '0'; x.style.animationDelay = Math.min(i * 18, 300) + 'ms'; b.append(x); return b;
        }));
        $('d-lines').replaceChildren.apply($('d-lines'), [1, .5, 0].map(function (p) { var l = el('div', 'd-line'); l.style.bottom = p * 100 + '%'; l.append(el('span', '', tiny(max * p))); return l; }));
        $('d-total').textContent = cash(total); $('d-count').textContent = orders.toLocaleString('en-US') + (orders === 1 ? ' order' : ' orders') + ' received';
        $('d-axis').replaceChildren(el('span', '', days[0].short), el('span', '', days[Math.floor((count - 1) / 2)].short), el('span', '', 'Today'));

        var shops = D.shops.map(function (name, i) { return { name: name, t: days.reduce(function (s, d) { return s + d.shops[i][0]; }, 0), n: days.reduce(function (s, d) { return s + d.shops[i][1]; }, 0) }; }).sort(function (a, b) { return b.t - a.t; });
        var top = shops.length ? shops[0].t : 0;
        $('d-shops').replaceChildren.apply($('d-shops'), shops.map(function (s) {
            var r = el('div', 'd-shop'), h = el('div'), a = el('b', '', s.name), v = el('span', '', s.n.toLocaleString('en-US') + (s.n === 1 ? ' order · ' : ' orders · ')), m = el('b', '', cash(s.t)), t = el('div', 'd-track'), f = el('i');
            m.style.color = 'var(--ad-i)'; v.append(m); h.append(a, v); f.style.width = top > 0 ? s.t / top * 100 + '%' : '0'; t.append(f); r.append(h, t); return r;
        }));
        document.querySelectorAll('#d-pick button').forEach(function (b) { b.setAttribute('aria-pressed', String(+b.dataset.d === count)); });
    }
    function show(i) {
        if (i < 0 || i >= days.length || i === on) return; on = i; var d = days[i];
        bars.classList.add('is-on'); [].forEach.call(bars.children, function (b, k) { b.classList.toggle('is-on', k === i); });
        tip.replaceChildren(el('span', '', d.label), el('b', '', cash(d.total)));
        d.shops.forEach(function (s, k) { if (s[1]) { var p = el('p'); p.append(el('span', '', D.shops[k]), el('span', '', cash(s[0]))); tip.append(p); } });
        if (!d.orders) tip.append(el('span', '', 'No sales'));
        tip.hidden = false; var w = bars.clientWidth, x = (i + .5) / days.length * w;
        tip.style.left = Math.max(-40, Math.min(w - tip.offsetWidth, x - tip.offsetWidth / 2)) + 'px';
        $('d-say').textContent = d.label + ', ' + cash(d.total) + ', ' + d.orders + ' orders';
    }
    function hide() { on = -1; tip.hidden = true; bars.classList.remove('is-on'); }
    function near(e) { var r = bars.getBoundingClientRect(); show(Math.max(0, Math.min(days.length - 1, Math.floor((e.clientX - r.left) / r.width * days.length)))); }
    bars.addEventListener('pointermove', near); bars.addEventListener('pointerdown', near);
    bars.addEventListener('pointerleave', function (e) { if (e.pointerType === 'mouse') hide(); });
    document.addEventListener('pointerdown', function (e) { if (!bars.contains(e.target)) hide(); });
    bars.addEventListener('keydown', function (e) { if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') { e.preventDefault(); show(on < 0 ? days.length - 1 : on + (e.key === 'ArrowRight' ? 1 : -1)); } else if (e.key === 'Escape') hide(); });
    bars.addEventListener('blur', hide);
    $('d-pick').addEventListener('click', function (e) { var b = e.target.closest('button'); if (b) draw(+b.dataset.d); });
    draw(7);
})();
</script>
@endverbatim
@endpush
@endsection