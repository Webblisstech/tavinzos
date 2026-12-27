@extends('layouts.admin')

@section('title', __('Orders'))

@section('header')
    <div class="ao-h">
        <h2>{{ __('Orders') }}</h2>
        <p>{{ __('Everything customers buy, from every shop.') }}</p>
    </div>
@endsection

@php
    $aoUrl = fn (array $change = []) => route('admin.orders.index', array_filter(array_merge(['q' => $filters['q'], 'type' => $filters['type'] === 'all' ? '' : $filters['type'], 'status' => $filters['status']], $change), fn ($v) => $v !== '' && $v !== null));
    $aoSvg = [
        'all'        => '<path d="M5 7.500h14l-1 12H6zM9 7.500a3 3 0 0 1 6 0"/>',
        'numbers'    => '<rect x="6.500" y="2.500" width="11" height="19" rx="3"/><path d="M10.500 18h3"/>',
        'accounts'   => '<path d="m12 4 9 4.500-9 4.500-9-4.500zM3 13.500 12 18l9-4.500"/>',
        'telegram'   => '<path d="M21 4 3 11.200l5.800 2.200L18 6.500l-7 8.200V20l3-3.400 3.600 2.600z"/>',
        'followers'  => '<path d="m4 16 5.500-5.500 3.500 3.500L20 7M15 7h5v5"/>',
        'playground' => '<path d="M11 4l1.800 5.200L18 11l-5.200 1.800L11 18l-1.800-5.200L4 11l5.200-1.800zM18.500 16v4M16.500 18h4"/>',
        'proxies'    => '<rect x="4" y="4.500" width="16" height="6" rx="2"/><rect x="4" y="13.500" width="16" height="6" rx="2"/><path d="M8 7.500h.1M8 16.500h.1"/>',
        'search'     => '<circle cx="11" cy="11" r="6.500"/><path d="m20 20-4.200-4.200"/>',
        'x'          => '<path d="m7 7 10 10M17 7 7 17"/>',
        'go'         => '<path d="m9 6 6 6-6 6"/>',
    ];
    $aoIcon  = fn ($n) => new \Illuminate\Support\HtmlString('<svg viewBox="0 0 24 24" aria-hidden="true">' . $aoSvg[$n] . '</svg>');
    $aoLogos = is_file($aoFile = resource_path('brand-logos.php')) ? require $aoFile : [];
    // The real logo when the service has one, or the shop's own icon.
    $aoFace  = function (array $r) use ($aoLogos, $aoIcon) {
        foreach (preg_split('/[^a-z0-9]+/', $r['brand'], -1, PREG_SPLIT_NO_EMPTY) as $w) {
            $w = $w === 'x' ? 'twitter' : $w;
            if (isset($aoLogos[$w])) {
                [$back, $front, $path] = $aoLogos[$w];
                return new \Illuminate\Support\HtmlString('<span class="ao-face is-logo" style="background:' . e($back) . ';color:' . e($front) . '" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="' . e($path) . '"/></svg></span>');
            }
        }
        return new \Illuminate\Support\HtmlString('<span class="ao-face is-' . $r['shop'] . '" aria-hidden="true">' . $aoIcon($r['shop']) . '</span>');
    };
@endphp

@section('content')
<style>
.ao-h h2{margin:0;font-size:24px;font-weight:800;letter-spacing:-.04em;line-height:1.2;color:var(--ad-i)}
.ao-h p{margin:3px 0 0;font-size:13px;color:var(--ad-m)}
.ao{color:var(--ad-i);font-size:13px;line-height:1.45}
.ao *{box-sizing:border-box}
.ao a{color:inherit;text-decoration:none}
.ao svg{width:18px!important;height:18px!important;min-width:18px;max-width:none!important;flex:none;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
.ao :is(a,button):focus-visible{outline:2px solid var(--ad-o);outline-offset:2px}
@keyframes ao-in{from{opacity:0;translate:0 14px}}
@keyframes ao-grow{from{scale:1 0}}
@keyframes ao-fade{from{opacity:0}}
@keyframes ao-drop{0%{opacity:0;translate:0 -46px}60%{opacity:1;translate:0 5px}}
@keyframes ao-beat{50%{scale:1.7;opacity:.25}}
/* top card: the logo's rising bars, drawn from real sales */
.ao-top{position:relative;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,440px);align-items:end;gap:36px;padding:28px 32px 24px;border-radius:26px;background:var(--ad-night);color:#fff;animation:ao-in .45s var(--ad-ease) both}
.ao-say{align-self:center;min-width:0}
.ao-top small{font-size:12.5px;font-weight:600;color:rgba(255,255,255,.8)}
.ao-big{display:block;margin:4px 0 20px;font-size:clamp(32px,4.200vw,50px);font-weight:800;letter-spacing:-.05em;line-height:1.05;font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
.ao-facts{display:flex;flex-wrap:wrap;gap:8px}
.ao-facts>*{display:flex;align-items:center;gap:7px;min-height:38px;padding:0 14px;border-radius:99px;background:rgba(255,255,255,.12);font-size:12.5px}
.ao-facts a{transition:background .2s}.ao-facts a:hover{background:rgba(255,255,255,.22)}
.ao-facts b{font-size:14px;font-weight:800}
.ao-facts .is-warn{background:#fff;color:#a83410}
.ao-facts .is-warn:hover{background:#fbe3d9}
.ao-dot{position:relative;width:8px;height:8px;border-radius:50%;background:#ffc46b;flex:none}
.ao-dot::after{content:"";position:absolute;inset:0;border-radius:50%;background:inherit;animation:ao-beat 1.8s ease-in-out infinite}
.ao-bars{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:10px;margin:0;padding:0;list-style:none}
.ao-bar{position:relative;display:grid;gap:8px;text-align:center;outline:0}
.ao-bar span{position:relative;display:flex;align-items:flex-end;justify-content:center;height:132px}
.ao-bar i{position:relative;display:block;width:100%;max-width:38px;min-height:14px;height:calc(var(--h)*1%*.86);border-radius:99px;background:#8c3b20;transform-origin:bottom;animation:ao-grow .8s calc(var(--n)*70ms + .15s) var(--ad-ease) both;transition:background .2s}
.ao-bar:last-child i{background:#d24417}
.ao-bar:last-child i::before{content:"";position:absolute;left:50%;top:-22px;width:15px;height:15px;margin-left:-7.500px;border-radius:50%;background:#f08a63;animation:ao-drop .6s .95s var(--ad-ease) both}
.ao-bar:is(:hover,:focus) i{background:#f08a63}
.ao-bar small{font-size:11.5px;font-weight:600}
.ao-bar:last-child small{color:#fff}
.ao-tip{position:absolute;z-index:3;left:50%;bottom:calc(100% - 26px);translate:-50% 6px;padding:7px 12px;border-radius:12px;background:#fff;color:#2a1710;font-size:11.5px;font-weight:600;line-height:1.35;white-space:nowrap;opacity:0;pointer-events:none;transition:opacity .16s,translate .16s}
.ao-tip b{display:block;font-size:13.5px;font-weight:800}
.ao-bar:is(:hover,:focus) .ao-tip{opacity:1;translate:-50% 0}
.ao-bar:first-child .ao-tip{left:0;translate:0 6px}.ao-bar:first-child:is(:hover,:focus) .ao-tip{translate:0}
.ao-bar:last-child .ao-tip{left:auto;right:0;translate:0 6px}.ao-bar:last-child:is(:hover,:focus) .ao-tip{translate:0}
/* shops */
.ao-shops{position:relative;display:flex;gap:8px;margin:18px 0 12px;padding:2px;overflow-x:auto;scrollbar-width:none}
.ao-shops::-webkit-scrollbar{display:none}
.ao-shops a{display:flex;align-items:center;gap:8px;flex:none;min-height:44px;padding:0 15px 0 12px;border:1px solid var(--ad-l);border-radius:99px;background:var(--ad-s);font-size:13px;font-weight:650;transition:background .22s,color .22s,border-color .22s}
.ao-shops a svg{color:var(--ad-od)}
.ao-shops a small{color:var(--ad-m);font-size:12px;font-weight:600;font-variant-numeric:tabular-nums}
.ao-shops a:hover{background:var(--ad-f)}
.ao-shops a[aria-current]{border-color:var(--ad-o);background:var(--ad-o);color:#fff}
.ao-shops a[aria-current] :is(svg,small){color:#fff}
.dark .ao-shops a[aria-current]{border-color:#c93f12;background:#c93f12}
/* find */
.ao-find{display:flex;align-items:center;gap:10px;margin-bottom:14px}
.ao-q{position:relative;flex:1;min-width:0;max-width:440px}
.ao-q>svg{position:absolute;left:16px;top:14px;color:var(--ad-m);pointer-events:none}
.ao-q input{display:block;width:100%;height:46px;padding:0 46px 0 44px;border:1px solid transparent!important;border-radius:99px;background:var(--ad-f)!important;color:var(--ad-i);font-size:16px;box-shadow:none!important;outline:0!important;transition:border-color .2s,background .2s}
.ao-q input::-webkit-search-cancel-button{display:none}
.ao-q input:focus{border-color:var(--ad-o)!important;background:var(--ad-s)!important}
.ao-q input::placeholder{color:var(--ad-m);opacity:1;font-size:14px}
.ao-q a{position:absolute;right:4px;top:4px;display:grid;place-items:center;width:38px;height:38px;border-radius:99px;color:var(--ad-m)}
.ao-seg{position:relative;isolation:isolate;display:flex;gap:2px;padding:3px;border-radius:99px;background:var(--ad-f);flex:none}
.ao-seg a{display:flex;align-items:center;justify-content:center;min-height:40px;padding:0 15px;border-radius:99px;font-size:12.5px;font-weight:650;color:var(--ad-m);white-space:nowrap;transition:color .2s}
.ao-seg a[aria-current]{color:var(--ad-od)}
.ao-seg i{position:absolute;z-index:-1;left:0;top:3px;bottom:3px;width:0;border-radius:99px;background:var(--ad-s);box-shadow:0 1px 4px rgba(20,10,5,.12);transition:translate .34s var(--ad-ease),width .34s var(--ad-ease)}
.dark .ao-seg i{background:var(--ad-ot)}
/* list */
#ao-results{transition:opacity .15s}
#ao-results.is-busy{opacity:.45}
.ao-day{display:flex;align-items:baseline;justify-content:space-between;gap:10px;margin:20px 4px 9px;font-size:14px;font-weight:750;letter-spacing:-.015em;animation:ao-fade .4s both}
.ao-day:first-child{margin-top:0}
.ao-day small{color:var(--ad-m);font-size:12.5px;font-weight:500;letter-spacing:0}
.ao-list{border:1px solid var(--ad-l);border-radius:24px;background:var(--ad-s);overflow:hidden}
.ao-row{display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1.500fr) minmax(0,1.150fr) auto 46px 18px;align-items:center;gap:16px;min-height:70px;padding:10px 20px 10px 14px;border-top:1px solid var(--ad-l);transition:background .18s;animation:ao-in .42s calc(var(--n)*24ms) var(--ad-ease) both;outline-offset:-3px!important}
.ao-row:first-child{border-top:0}
.ao-row:hover{background:var(--ad-f)}
.ao-row:hover .ao-go{translate:4px 0;color:var(--ad-od)}
.ao-row:hover .ao-face{rotate:-6deg;scale:1.060}
.ao-what{display:flex;align-items:center;gap:13px;min-width:0}
.ao-what>span:last-child,.ao-who{min-width:0}
.ao-face{display:grid;place-items:center;width:44px;height:44px;flex:none;border-radius:15px;background:var(--fb);color:var(--fc);transition:rotate .25s var(--ad-ease),scale .25s var(--ad-ease)}
.ao-face svg{width:21px!important;height:21px!important}
.ao-face.is-logo svg{fill:currentColor;stroke:none}
.is-numbers{--fb:#fbe3d9;--fc:#a83410}.is-accounts{--fb:#f3e2da;--fc:#6f3620}.is-telegram{--fb:#dfebf9;--fc:#28599b}.is-followers{--fb:#dcf1e5;--fc:#17683f}.is-playground{--fb:#fbeec4;--fc:#7a5600}.is-proxies{--fb:#e9e5f8;--fc:#5a3f9e}
.dark .is-numbers{--fb:#45281d;--fc:#ff9d74}.dark .is-accounts{--fb:#3a2c26;--fc:#e0b6a3}.dark .is-telegram{--fb:#203350;--fc:#93bdf5}.dark .is-followers{--fb:#1d3a2c;--fc:#79d6a9}.dark .is-playground{--fb:#3d3317;--fc:#efc65f}.dark .is-proxies{--fb:#30284a;--fc:#bba6f5}
.ao-row :is(b,small){display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ao-what b{font-size:14px;font-weight:700;letter-spacing:-.01em}
.ao-who b{font-size:13px;font-weight:600}
.ao-row small{color:var(--ad-m);font-size:12px;font-variant-numeric:tabular-nums}
.ao-st{display:flex;flex-wrap:wrap;align-items:center;gap:5px 7px;min-width:0}
.ao-pill{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:99px;font-size:11.5px;font-weight:700;white-space:nowrap}
.ao-pill.is-ok{background:var(--ad-okt);color:var(--ad-ok)}
.ao-pill.is-wait{background:var(--ad-warnt);color:var(--ad-warn)}
.ao-pill.is-warn{background:var(--ad-ot);color:var(--ad-od)}
.ao-pill.is-off{background:var(--ad-f);color:var(--ad-m)}
.ao-row:hover .ao-pill.is-off{background:var(--ad-l)}
.ao-pill .ao-dot{width:6px;height:6px;background:currentColor}
.ao-code{font-size:12.5px;font-weight:750;letter-spacing:.03em;font-variant-numeric:tabular-nums}
.ao-sum{font-size:14.500px;font-weight:750;text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
.ao-time{color:var(--ad-m);font-size:12.5px;text-align:right;font-variant-numeric:tabular-nums}
.ao-go{display:flex;color:var(--ad-m);transition:translate .2s var(--ad-ease),color .2s}
.ao-none{display:grid;justify-items:center;gap:5px;padding:64px 20px;text-align:center;color:var(--ad-m);border:1px solid var(--ad-l);border-radius:24px;animation:ao-in .4s var(--ad-ease) both}
.ao-none i{display:grid;place-items:center;width:62px;height:62px;margin-bottom:8px;border-radius:22px;background:var(--ad-ot);color:var(--ad-od);rotate:-6deg}
.ao-none i svg{width:28px!important;height:28px!important}
.ao-none b{color:var(--ad-i);font-size:16px}
.ao-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:0 20px;border:1px solid var(--ad-l);border-radius:99px;background:var(--ad-s);font-weight:700;transition:background .2s}
.ao-btn:hover{background:var(--ad-f)}
.ao-btn.is-off{opacity:.4;pointer-events:none}
.ao-pages{display:flex;align-items:center;justify-content:center;gap:12px;margin-top:18px;color:var(--ad-m);font-weight:600}
@media(max-width:1179px){.ao-row{grid-template-columns:minmax(0,1.700fr) minmax(0,1.200fr) minmax(0,1.100fr) auto}.ao-time,.ao-go{display:none}.ao-top{grid-template-columns:minmax(0,1fr) minmax(0,340px);gap:24px}}
@media(max-width:899px){.ao{--gut:24px}
.ao-find{flex-wrap:wrap}.ao-q{flex:1 1 100%;max-width:none}.ao-seg{flex:1;min-width:0}.ao-seg a{flex:1;padding:0 6px}
.ao-row{grid-template-columns:minmax(0,1fr) auto;gap:3px 12px;padding:12px 16px 12px 13px}
.ao-what{grid-row:1/3}.ao-who{display:none}.ao-sum{grid-column:2;grid-row:1;align-self:end}.ao-st{grid-column:2;grid-row:2;justify-content:flex-end;align-self:start}.ao-code{display:none}
.ao-shops{margin-inline:calc(var(--gut,14px)*-1);padding-inline:var(--gut,14px)}}
@media(max-width:699px){
.ao-h h2{font-size:22px}.ao-top{grid-template-columns:minmax(0,1fr);gap:26px;padding:22px 20px 18px;border-radius:24px}
.ao-big{margin-bottom:16px;font-size:clamp(32px,11vw,42px)}.ao-facts{gap:6px}.ao-facts>*{padding:0 12px}
.ao-bars{gap:7px}.ao-bar span{height:104px}.ao-bar i{max-width:32px}
.ao-list{border-radius:20px}.ao-face{width:42px;height:42px;border-radius:14px}.ao-what{gap:11px}.ao-what b{font-size:13.5px}.ao-sum{font-size:14px}}
@media(max-width:639px){.ao{--gut:16px}}
@media(max-width:374px){.ao-seg a{font-size:12px;padding:0 3px}.ao-bars{gap:5px}}
@media(prefers-reduced-motion:reduce){.ao *,.ao *::before,.ao *::after,.ao-top{animation:none!important;transition:none!important}}
</style>

<div class="ao">
    <section class="ao-top">
        <div class="ao-say">
            <small>{{ __('Sales today') }}</small>
            <b class="ao-big" id="ao-big" data-n="{{ $week[6]['sales']['amount'] }}">{{ $week[6]['sales']['formatted'] }}</b>
            <div class="ao-facts">
                <span><b>{{ number_format($stats['today']) }}</b> {{ $stats['today'] === 1 ? __('order today') : __('orders today') }}</span>
                @if ($stats['open'])<a href="{{ route('admin.orders.index', ['status' => 'open']) }}"><i class="ao-dot"></i><b>{{ number_format($stats['open']) }}</b> {{ __('in progress') }}</a>@endif
                @if ($stats['check'])<a class="is-warn" href="{{ route('admin.orders.index', ['status' => 'check']) }}"><b>{{ number_format($stats['check']) }}</b> {{ __('to check') }}</a>@endif
                <span><b>{{ $stats['back']['formatted'] }}</b> {{ __('returned in 7 days') }}</span>
            </div>
        </div>
        <ul class="ao-bars" aria-label="{{ __('Sales in the last 7 days') }}">
            @foreach ($week as $d)
                <li class="ao-bar" tabindex="0" style="--h:{{ $d['height'] }};--n:{{ $loop->index }}" aria-label="{{ $d['name'] }}: {{ $d['sales']['formatted'] }}, {{ $d['orders'] }} {{ __('orders') }}">
                    <span><i></i></span><small>{{ $d['name'] }}</small>
                    <em class="ao-tip" style="font-style:normal" aria-hidden="true"><b>{{ $d['sales']['formatted'] }}</b>{{ number_format($d['orders']) }} {{ $d['orders'] === 1 ? __('order') : __('orders') }}</em>
                </li>
            @endforeach
        </ul>
    </section>

    <nav class="ao-shops" id="ao-shops" aria-label="{{ __('Shops') }}">
        @foreach (['all' => __('All')] + $shops as $key => $label)
            <a href="{{ $aoUrl(['type' => $key === 'all' ? '' : $key]) }}" @if ($filters['type'] === $key) aria-current="true" @endif>{{ $aoIcon($key) }}{{ $label }} <small>{{ number_format($counts[$key]) }}</small></a>
        @endforeach
    </nav>

    <form method="GET" action="{{ route('admin.orders.index') }}" class="ao-find" id="ao-form" role="search">
        @if ($filters['type'] !== 'all')<input type="hidden" name="type" value="{{ $filters['type'] }}">@endif
        @if ($filters['status'])<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
        <label class="ao-q">
            {{ $aoIcon('search') }}
            <input id="ao-q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="{{ __('Reference, service, phone or customer') }}" aria-label="{{ __('Search orders') }}" autocomplete="off" autocapitalize="off" spellcheck="false">
            <a href="{{ $aoUrl(['q' => '']) }}" id="ao-clear" aria-label="{{ __('Clear search') }}" @if ($filters['q'] === '') hidden style="display:none" @endif>{{ $aoIcon('x') }}</a>
        </label>
        <div class="ao-seg" id="ao-seg">
            <i aria-hidden="true"></i>
            @foreach (['' => __('All'), 'open' => __('Open'), 'check' => __('To check'), 'done' => __('Done'), 'closed' => __('Returned')] as $val => $label)
                <a href="{{ $aoUrl(['status' => $val]) }}" @if ($filters['status'] === (string) $val) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </div>
    </form>

    <div id="ao-results" aria-live="polite">
        @if ($rows->isEmpty())
            <div class="ao-none">
                <i>{{ $aoIcon($filters['q'] !== '' ? 'search' : 'all') }}</i>
                <b>{{ $filters['status'] === 'check' && $filters['q'] === '' ? __('Nothing to check') : __('No orders here') }}</b>
                <span>{{ $filters['q'] !== '' ? __('Check the spelling, or search with the customer\'s email.') : ($filters['status'] === 'check' ? __('Every order gave a clear answer.') : __('Orders will show here as customers buy.')) }}</span>
                @if ($filters['q'] !== '' || $filters['status'] !== '' || $filters['type'] !== 'all')<a class="ao-btn" style="margin-top:12px" href="{{ route('admin.orders.index') }}">{{ __('Show all orders') }}</a>@endif
            </div>
        @else
            @php $n = 0; @endphp
            @foreach ($rows->groupBy('day') as $day => $list)
                <h3 class="ao-day">{{ $day }}@if ($loop->first)<small>{{ number_format($found) }} {{ $found === 1 ? __('order') : __('orders') }}</small>@endif</h3>
                <div class="ao-list">
                    @foreach ($list as $r)
                        <a class="ao-row" style="--n:{{ min($n++, 14) }}" href="{{ route('admin.orders.show', $r['ref']) }}">
                            <span class="ao-what">{{ $aoFace($r) }}<span><b>{{ $r['title'] }}</b><small>{{ $r['sub'] ?: $r['ref'] }}</small></span></span>
                            <span class="ao-who"><b>{{ $r['user'] }}</b><small>{{ $r['email'] }}</small></span>
                            <span class="ao-st">
                                @if ($r['owed'])<span class="ao-pill is-warn">{{ __('Not refunded') }}</span>
                                @else<span class="ao-pill is-{{ $r['tone'] }}">@if ($r['tone'] === 'wait')<i class="ao-dot"></i>@endif{{ $r['status'] }}</span>@endif
                                @if ($r['code'])<span class="ao-code">{{ $r['code'] }}</span>@endif
                            </span>
                            <span class="ao-sum">{{ $r['amount'] }}</span>
                            <span class="ao-time">{{ $r['time'] }}</span>
                            <span class="ao-go">{{ $aoIcon('go') }}</span>
                        </a>
                    @endforeach
                </div>
            @endforeach

            @if ($pages > 1)
                <nav class="ao-pages" aria-label="{{ __('Pages') }}">
                    <a class="ao-btn {{ $page <= 1 ? 'is-off' : '' }}" data-top @if ($page > 1) href="{{ $aoUrl(['page' => $page - 1]) }}" @endif>{{ __('Back') }}</a>
                    <span>{{ number_format($from) }}–{{ number_format($from + $rows->count() - 1) }} {{ __('of') }} {{ number_format($found) }}</span>
                    <a class="ao-btn {{ $page >= $pages ? 'is-off' : '' }}" data-top @if ($page < $pages) href="{{ $aoUrl(['page' => $page + 1]) }}" @endif>{{ __('Next') }}</a>
                </nav>
            @endif
        @endif
    </div>
</div>

@push('scripts')
@verbatim
<script>
(function () {
    const $ = id => document.getElementById(id), form = $('ao-form'), q = $('ao-q'), calm = matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Today's sales count up once
    const big = $('ao-big'), end = parseFloat(big.dataset.n), text = big.textContent, sign = text.replace(/[\d.,\s]+$/, ''), dec = (text.split('.')[1] || '').length;
    if (end > 0 && !calm && !document.hidden) {
        const from = performance.now(); (function tick(now) {
            const p = Math.min(1, Math.max(0, now - from) / 900), v = end * (1 - Math.pow(1 - p, 4));
            big.textContent = p < 1 ? sign + v.toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec }) : text; if (p < 1) requestAnimationFrame(tick);
        })(from);
    }

    // The white pill slides to the chosen status, and the chosen shop stays in view
    function mark(slide) {
        const seg = $('ao-seg'), pill = seg.querySelector('i'), a = seg.querySelector('[aria-current]'), shop = $('ao-shops').querySelector('[aria-current]');
        if (a) { if (!slide) pill.style.transition = 'none'; pill.style.width = a.offsetWidth + 'px'; pill.style.translate = a.offsetLeft + 'px 0'; if (!slide) { void pill.offsetWidth; pill.style.transition = ''; } }
        if (shop) { const b = $('ao-shops'); b.scrollTo({ left: shop.offsetLeft - (b.clientWidth - shop.offsetWidth) / 2, behavior: slide && !calm ? 'smooth' : 'auto' }); }
    }
    mark(false); addEventListener('resize', () => mark(false)); if (document.fonts) document.fonts.ready.then(() => mark(false));

    // Search, tabs and pages change the list without reloading. If anything fails, the normal page opens.
    let run = 0, timer = 0, stop = null;
    async function go(url, how, top) {
        const me = ++run; if (stop) stop.abort(); stop = new AbortController(); $('ao-results').classList.add('is-busy');
        try {
            const res = await fetch(url, { signal: stop.signal, credentials: 'same-origin', headers: { Accept: 'text/html' } }), doc = new DOMParser().parseFromString(await res.text(), 'text/html');
            if (me !== run) return; if (!res.ok || !doc.getElementById('ao-results')) throw 0;
            ['ao-results', 'ao-clear'].forEach(id => $(id).replaceWith(document.adoptNode(doc.getElementById(id))));
            ['ao-shops', 'ao-seg'].forEach(id => { const now = $(id).querySelectorAll('a'), next = doc.getElementById(id).querySelectorAll('a'); now.forEach((a, i) => { const b = next[i]; a.href = b.href; a.toggleAttribute('aria-current', b.hasAttribute('aria-current')); if (b.hasAttribute('aria-current')) a.setAttribute('aria-current', 'true'); const s = a.querySelector('small'); if (s) s.textContent = b.querySelector('small').textContent; }); });
            form.querySelectorAll('input[type=hidden]').forEach(i => i.remove()); doc.querySelectorAll('#ao-form input[type=hidden]').forEach(i => form.prepend(document.adoptNode(i)));
            if (document.activeElement !== q) q.value = doc.getElementById('ao-q').value;
            mark(true); if (how) history[how](null, '', url); if (top) form.scrollIntoView({ block: 'center', behavior: calm ? 'auto' : 'smooth' });
        } catch (e) { if (me === run && !(e && e.name === 'AbortError')) location.href = url; }
    }
    const typed = () => { const p = new URLSearchParams(); new FormData(form).forEach((v, k) => { if (String(v).trim()) p.set(k, String(v).trim()); }); return form.action + (String(p) ? '?' + p : ''); };
    q.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => go(typed(), 'replaceState'), 350); });
    form.addEventListener('submit', e => { e.preventDefault(); clearTimeout(timer); go(typed(), 'replaceState'); q.blur(); });
    document.querySelector('.ao').addEventListener('click', e => {
        const a = e.target.closest('#ao-shops a, #ao-seg a, .ao-pages a, .ao-facts a, #ao-clear, .ao-none a'); if (!a || !a.href || e.metaKey || e.ctrlKey || e.shiftKey) return;
        e.preventDefault(); clearTimeout(timer); if (a.id === 'ao-clear' || a.closest('.ao-none, .ao-facts')) { q.value = ''; q.blur(); } go(a.href, 'pushState', a.hasAttribute('data-top') || !!a.closest('.ao-facts'));
    });
    addEventListener('popstate', () => { q.blur(); go(location.href); });
})();
</script>
@endverbatim
@endpush
@endsection