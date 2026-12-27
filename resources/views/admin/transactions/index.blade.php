@extends('layouts.admin')

@section('title', __('Transactions'))

@section('header')
    <div class="tx-h">
        <h2>{{ __('Transactions') }}</h2>
        <p>{{ __('Every naira in and out of customer wallets.') }}</p>
    </div>
@endsection

@php
    $txUrl = fn (array $change = []) => route('admin.transactions.index', array_filter(array_merge(['q' => $filters['q'], 'type' => $filters['type'] === 'all' ? '' : $filters['type'], 'status' => $filters['status']], $change), fn ($v) => $v !== '' && $v !== null));
    $txSvg = [
        'all'        => '<path d="M5 8h14M15 4l4 4-4 4M19 16H5M9 12l-4 4 4 4"/>',
        'topup'      => '<path d="M12 5v14M5 12h14"/>',
        'purchase'   => '<path d="M5 7.500h14l-1 12H6zM9 7.500a3 3 0 0 1 6 0"/>',
        'refund'     => '<path d="M9 7 4.500 11.500 9 16M5 11.500h9a5 5 0 0 1 0 10h-2"/>',
        'reversal'   => '<path d="M4 12a8 8 0 1 0 2.500-5.800M4 4v4.500h4.500"/>',
        'adjustment' => '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
        'other'      => '<circle cx="12" cy="12" r="8"/><path d="M12 8v4.500l3 1.500"/>',
        'search'     => '<circle cx="11" cy="11" r="6.500"/><path d="m20 20-4.200-4.200"/>',
        'x'          => '<path d="m7 7 10 10M17 7 7 17"/>',
        'go'         => '<path d="m9 6 6 6-6 6"/>',
    ];
    $txIcon  = fn ($n) => new \Illuminate\Support\HtmlString('<svg viewBox="0 0 24 24" aria-hidden="true">' . ($txSvg[$n] ?? $txSvg['other']) . '</svg>');
@endphp

@section('content')
<style>
.tx-h h2{margin:0;font-size:24px;font-weight:800;letter-spacing:-.04em;line-height:1.2;color:var(--ad-i)}
.tx-h p{margin:3px 0 0;font-size:13px;color:var(--ad-m)}
.tx{color:var(--ad-i);font-size:13px;line-height:1.45}
.tx *{box-sizing:border-box}
.tx a{color:inherit;text-decoration:none}
.tx svg{width:18px!important;height:18px!important;min-width:18px;max-width:none!important;flex:none;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
.tx :is(a,button):focus-visible{outline:2px solid var(--ad-o);outline-offset:2px}
@keyframes tx-in{from{opacity:0;translate:0 14px}}
@keyframes tx-grow{from{scale:1 0}}
@keyframes tx-fade{from{opacity:0}}
@keyframes tx-beat{50%{scale:1.7;opacity:.25}}
/* top card: money added and spent, day by day */
.tx-top{position:relative;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,440px);align-items:end;gap:36px;padding:28px 32px 24px;border-radius:26px;background:var(--ad-night);color:#fff;animation:tx-in .45s var(--ad-ease) both}
.tx-say{align-self:center;min-width:0}
.tx-top small{font-size:12.5px;font-weight:600;color:rgba(255,255,255,.8)}
.tx-big{display:block;margin:4px 0 20px;font-size:clamp(32px,4.200vw,50px);font-weight:800;letter-spacing:-.05em;line-height:1.05;font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
.tx-facts{display:flex;flex-wrap:wrap;gap:8px}
.tx-facts>*{display:flex;align-items:center;gap:7px;min-height:38px;padding:0 14px;border-radius:99px;background:rgba(255,255,255,.12);font-size:12.5px}
.tx-facts a{transition:background .2s}.tx-facts a:hover{background:rgba(255,255,255,.22)}
.tx-facts b{font-size:14px;font-weight:800}
.tx-facts .is-warn{background:#fff;color:#a83410}
.tx-facts .is-warn:hover{background:#fbe3d9}
.tx-dot{position:relative;width:8px;height:8px;border-radius:50%;background:#ffc46b;flex:none}
.tx-dot::after{content:"";position:absolute;inset:0;border-radius:50%;background:inherit;animation:tx-beat 1.8s ease-in-out infinite}
.tx-bars{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:10px;margin:0;padding:0;list-style:none}
.tx-bar{position:relative;display:grid;gap:8px;text-align:center;outline:0}
.tx-bar span{position:relative;display:flex;align-items:flex-end;justify-content:center;height:132px}
.tx-bar i{position:relative;display:block;width:50%;max-width:19px;min-height:7px;height:calc(var(--h)*1%*.94);border-radius:99px;background:#d24417;transform-origin:bottom;animation:tx-grow .8s calc(var(--n)*70ms + .15s) var(--ad-ease) both}
.tx-bar i+i{background:#f6c3ab;animation-delay:calc(var(--n)*70ms + .23s)}
.tx-bar span{gap:3px}
.tx-bar:is(:hover,:focus) span{border-radius:14px;background:rgba(255,255,255,.08)}
.tx-bar small{font-size:11.5px;font-weight:600}
.tx-bar:last-child small{color:#fff}
.tx-key{display:flex;gap:16px;justify-content:flex-end;margin-bottom:12px;font-size:12px;font-weight:600}
.tx-key span{display:flex;align-items:center;gap:6px}.tx-key span::before{content:"";width:10px;height:10px;border-radius:50%;background:#d24417}.tx-key span+span::before{background:#f6c3ab}
.tx-tip{position:absolute;z-index:3;left:50%;bottom:calc(100% - 26px);translate:-50% 6px;padding:8px 13px;border-radius:12px;background:#fff;color:#2a1710;font-size:11.5px;font-weight:600;line-height:1.5;text-align:left;white-space:nowrap;opacity:0;pointer-events:none;transition:opacity .16s,translate .16s}
.tx-tip b{font-size:13px;font-weight:800}
.tx-bar:is(:hover,:focus) .tx-tip{opacity:1;translate:-50% 0}
.tx-bar:first-child .tx-tip{left:0;translate:0 6px}.tx-bar:first-child:is(:hover,:focus) .tx-tip{translate:0}
.tx-bar:last-child .tx-tip{left:auto;right:0;translate:0 6px}.tx-bar:last-child:is(:hover,:focus) .tx-tip{translate:0}
/* shops */
.tx-shops{position:relative;display:flex;gap:8px;margin:18px 0 12px;padding:2px;overflow-x:auto;scrollbar-width:none}
.tx-shops::-webkit-scrollbar{display:none}
.tx-shops a{display:flex;align-items:center;gap:8px;flex:none;min-height:44px;padding:0 15px 0 12px;border:1px solid var(--ad-l);border-radius:99px;background:var(--ad-s);font-size:13px;font-weight:650;transition:background .22s,color .22s,border-color .22s}
.tx-shops a svg{color:var(--ad-od)}
.tx-shops a small{color:var(--ad-m);font-size:12px;font-weight:600;font-variant-numeric:tabular-nums}
.tx-shops a:hover{background:var(--ad-f)}
.tx-shops a[aria-current]{border-color:var(--ad-o);background:var(--ad-o);color:#fff}
.tx-shops a[aria-current] :is(svg,small){color:#fff}
.dark .tx-shops a[aria-current]{border-color:#c93f12;background:#c93f12}
/* find */
.tx-find{display:flex;align-items:center;gap:10px;margin-bottom:14px}
.tx-q{position:relative;flex:1;min-width:0;max-width:440px}
.tx-q>svg{position:absolute;left:16px;top:14px;color:var(--ad-m);pointer-events:none}
.tx-q input{display:block;width:100%;height:46px;padding:0 46px 0 44px;border:1px solid transparent!important;border-radius:99px;background:var(--ad-f)!important;color:var(--ad-i);font-size:16px;box-shadow:none!important;outline:0!important;transition:border-color .2s,background .2s}
.tx-q input::-webkit-search-cancel-button{display:none}
.tx-q input:focus{border-color:var(--ad-o)!important;background:var(--ad-s)!important}
.tx-q input::placeholder{color:var(--ad-m);opacity:1;font-size:14px}
.tx-q a{position:absolute;right:4px;top:4px;display:grid;place-items:center;width:38px;height:38px;border-radius:99px;color:var(--ad-m)}
.tx-seg{position:relative;isolation:isolate;display:flex;gap:2px;padding:3px;border-radius:99px;background:var(--ad-f);flex:none}
.tx-seg a{display:flex;align-items:center;justify-content:center;min-height:40px;padding:0 15px;border-radius:99px;font-size:12.5px;font-weight:650;color:var(--ad-m);white-space:nowrap;transition:color .2s}
.tx-seg a[aria-current]{color:var(--ad-od)}
.tx-seg i{position:absolute;z-index:-1;left:0;top:3px;bottom:3px;width:0;border-radius:99px;background:var(--ad-s);box-shadow:0 1px 4px rgba(20,10,5,.12);transition:translate .34s var(--ad-ease),width .34s var(--ad-ease)}
.dark .tx-seg i{background:var(--ad-ot)}
/* list */
#tx-results{transition:opacity .15s}
#tx-results.is-busy{opacity:.45}
.tx-day{display:flex;align-items:baseline;justify-content:space-between;gap:10px;margin:20px 4px 9px;font-size:14px;font-weight:750;letter-spacing:-.015em;animation:tx-fade .4s both}
.tx-day:first-child{margin-top:0}
.tx-day small{color:var(--ad-m);font-size:12.5px;font-weight:500;letter-spacing:0}
.tx-list{border:1px solid var(--ad-l);border-radius:24px;background:var(--ad-s);overflow:hidden}
.tx-row{display:grid;grid-template-columns:minmax(0,1.900fr) minmax(0,1.300fr) minmax(0,.900fr) minmax(0,1.100fr) 46px 18px;align-items:center;gap:16px;min-height:70px;padding:10px 20px 10px 14px;border-top:1px solid var(--ad-l);transition:background .18s;animation:tx-in .42s calc(var(--n)*24ms) var(--ad-ease) both;outline-offset:-3px!important}
.tx-row:first-child{border-top:0}
.tx-row:hover{background:var(--ad-f)}
.tx-row:hover .tx-go{translate:4px 0;color:var(--ad-od)}
.tx-row:hover .tx-face{rotate:-6deg;scale:1.060}
.tx-what{display:flex;align-items:center;gap:13px;min-width:0}
.tx-what>span:last-child,.tx-who{min-width:0}
.tx-face{display:grid;place-items:center;width:44px;height:44px;flex:none;border-radius:15px;background:var(--fb);color:var(--fc);transition:rotate .25s var(--ad-ease),scale .25s var(--ad-ease)}
.tx-face svg{width:21px!important;height:21px!important}
.tx-face.is-logo svg{fill:currentColor;stroke:none}
.is-topup{--fb:#dcf1e5;--fc:#17683f}.is-purchase{--fb:#fbe3d9;--fc:#a83410}.is-refund{--fb:#dfebf9;--fc:#28599b}.is-reversal{--fb:#e9e5f8;--fc:#5a3f9e}.is-adjustment{--fb:#fbeec4;--fc:#7a5600}.tx-face{background:var(--fb,var(--ad-f));color:var(--fc,var(--ad-m))}
.dark .is-topup{--fb:#1d3a2c;--fc:#79d6a9}.dark .is-purchase{--fb:#45281d;--fc:#ff9d74}.dark .is-refund{--fb:#203350;--fc:#93bdf5}.dark .is-reversal{--fb:#30284a;--fc:#bba6f5}.dark .is-adjustment{--fb:#3d3317;--fc:#efc65f}
.tx-row :is(b,small){display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.tx-what b{font-size:14px;font-weight:700;letter-spacing:-.01em}
.tx-who b{font-size:13px;font-weight:600}
.tx-row small{color:var(--ad-m);font-size:12px;font-variant-numeric:tabular-nums}
.tx-st{display:flex;flex-wrap:wrap;align-items:center;gap:5px 7px;min-width:0}
.tx-pill{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:99px;font-size:11.5px;font-weight:700;white-space:nowrap}
.tx-pill.is-ok{background:var(--ad-okt);color:var(--ad-ok)}
.tx-pill.is-wait{background:var(--ad-warnt);color:var(--ad-warn)}
.tx-pill.is-warn{background:var(--ad-ot);color:var(--ad-od)}
.tx-pill.is-off{background:var(--ad-f);color:var(--ad-m)}
.tx-row:hover .tx-pill.is-off{background:var(--ad-l)}
.tx-pill .tx-dot{width:6px;height:6px;background:currentColor}
.tx-sum{font-size:14.500px;font-weight:750;text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
.tx-sum.is-in{color:var(--ad-ok)}.tx-sum.is-no{color:var(--ad-m);text-decoration:line-through;text-decoration-thickness:1px}
.tx-sum small{display:block;font-weight:500;text-decoration:none}
.tx-time{color:var(--ad-m);font-size:12.5px;text-align:right;font-variant-numeric:tabular-nums}
.tx-go{display:flex;color:var(--ad-m);transition:translate .2s var(--ad-ease),color .2s}
.tx-none{display:grid;justify-items:center;gap:5px;padding:64px 20px;text-align:center;color:var(--ad-m);border:1px solid var(--ad-l);border-radius:24px;animation:tx-in .4s var(--ad-ease) both}
.tx-none i{display:grid;place-items:center;width:62px;height:62px;margin-bottom:8px;border-radius:22px;background:var(--ad-ot);color:var(--ad-od);rotate:-6deg}
.tx-none i svg{width:28px!important;height:28px!important}
.tx-none b{color:var(--ad-i);font-size:16px}
.tx-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:0 20px;border:1px solid var(--ad-l);border-radius:99px;background:var(--ad-s);font-weight:700;transition:background .2s}
.tx-btn:hover{background:var(--ad-f)}
.tx-btn.is-off{opacity:.4;pointer-events:none}
.tx-pages{display:flex;align-items:center;justify-content:center;gap:12px;margin-top:18px;color:var(--ad-m);font-weight:600}
@media(max-width:1179px){.tx-row{grid-template-columns:minmax(0,1.700fr) minmax(0,1.200fr) minmax(0,.800fr) auto}.tx-time,.tx-go{display:none}.tx-top{grid-template-columns:minmax(0,1fr) minmax(0,340px);gap:24px}}
@media(max-width:899px){.tx{--gut:24px}
.tx-find{flex-wrap:wrap}.tx-q{flex:1 1 100%;max-width:none}.tx-seg{flex:1;min-width:0}.tx-seg a{flex:1;padding:0 6px}
.tx-row{grid-template-columns:minmax(0,1fr) auto;gap:3px 12px;padding:12px 16px 12px 13px}
.tx-what{grid-row:1/3}.tx-who{display:none}.tx-sum{grid-column:2;grid-row:1;align-self:end}.tx-st{grid-column:2;grid-row:2;justify-content:flex-end;align-self:start}.tx-sum small{display:none}
.tx-shops{margin-inline:calc(var(--gut,14px)*-1);padding-inline:var(--gut,14px)}}
@media(max-width:699px){
.tx-h h2{font-size:22px}.tx-top{grid-template-columns:minmax(0,1fr);gap:26px;padding:22px 20px 18px;border-radius:24px}
.tx-big{margin-bottom:16px;font-size:clamp(32px,11vw,42px)}.tx-facts{gap:6px}.tx-facts>*{padding:0 12px}
.tx-bars{gap:7px}.tx-bar span{height:104px}.tx-key{justify-content:flex-start}
.tx-list{border-radius:20px}.tx-face{width:42px;height:42px;border-radius:14px}.tx-what{gap:11px}.tx-what b{font-size:13.5px}.tx-sum{font-size:14px}}
@media(max-width:639px){.tx{--gut:16px}}
@media(max-width:374px){.tx-seg a{font-size:12px;padding:0 3px}.tx-bars{gap:5px}}
@media(prefers-reduced-motion:reduce){.tx *,.tx *::before,.tx *::after,.tx-top{animation:none!important;transition:none!important}}
</style>

<div class="tx">
    <section class="tx-top">
        <div class="tx-say">
            <small>{{ __('Added by customers today') }}</small>
            <b class="tx-big" id="tx-big" data-n="{{ $week[6]['added']['amount'] }}">{{ $week[6]['added']['formatted'] }}</b>
            <div class="tx-facts">
                @if ($stats['pending'])<a href="{{ route('admin.transactions.index', ['status' => 'pending']) }}"><i class="tx-dot"></i><b>{{ number_format($stats['pending']) }}</b> {{ __('waiting') }}</a>@endif
                <span><b>{{ $stats['held']['formatted'] }}</b> {{ __('in wallets') }}</span>
                <span><b>{{ $stats['added']['formatted'] }}</b> {{ __('added in all') }}</span>
                <span><b>{{ $stats['spent']['formatted'] }}</b> {{ __('spent in all') }}</span>
                <span><b>{{ $stats['back']['formatted'] }}</b> {{ __('refunded in all') }}</span>
            </div>
        </div>
        <div>
            <div class="tx-key" aria-hidden="true"><span>{{ __('Added') }}</span><span>{{ __('Spent') }}</span></div>
            <ul class="tx-bars" aria-label="{{ __('Money added and spent in the last 7 days') }}">
                @foreach ($week as $d)
                    <li class="tx-bar" tabindex="0" style="--n:{{ $loop->index }}" aria-label="{{ $d['name'] }}: {{ $d['added']['formatted'] }} {{ __('added') }}, {{ $d['spent']['formatted'] }} {{ __('spent') }}">
                        <span><i style="--h:{{ $d['h_added'] }}"></i><i style="--h:{{ $d['h_spent'] }}"></i></span><small>{{ $d['name'] }}</small>
                        <em class="tx-tip" style="font-style:normal" aria-hidden="true"><b>{{ $d['added']['formatted'] }}</b> {{ __('added') }}<br><b>{{ $d['spent']['formatted'] }}</b> {{ __('spent') }}</em>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    <nav class="tx-shops" id="tx-shops" aria-label="{{ __('Types') }}">
        @foreach (['all' => __('All')] + $types as $key => $label)
            <a href="{{ $txUrl(['type' => $key === 'all' ? '' : $key]) }}" @if ($filters['type'] === $key) aria-current="true" @endif>{{ $txIcon($key) }}{{ $label }} <small>{{ number_format($counts[$key]) }}</small></a>
        @endforeach
    </nav>

    <form method="GET" action="{{ route('admin.transactions.index') }}" class="tx-find" id="tx-form" role="search">
        @if ($filters['type'] !== 'all')<input type="hidden" name="type" value="{{ $filters['type'] }}">@endif
        @if ($filters['status'])<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
        <label class="tx-q">
            {{ $txIcon('search') }}
            <input id="tx-q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="{{ __('Reference, note or customer') }}" aria-label="{{ __('Search transactions') }}" autocomplete="off" autocapitalize="off" spellcheck="false">
            <a href="{{ $txUrl(['q' => '']) }}" id="tx-clear" aria-label="{{ __('Clear search') }}" @if ($filters['q'] === '') hidden style="display:none" @endif>{{ $txIcon('x') }}</a>
        </label>
        <div class="tx-seg" id="tx-seg">
            <i aria-hidden="true"></i>
            @foreach (['' => __('All'), 'settled' => __('Done'), 'pending' => __('Waiting'), 'failed' => __('Failed')] as $val => $label)
                <a href="{{ $txUrl(['status' => $val]) }}" @if ($filters['status'] === (string) $val) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </div>
    </form>

    <div id="tx-results" aria-live="polite">
        @if ($rows->isEmpty())
            <div class="tx-none">
                <i>{{ $txIcon($filters['q'] !== '' ? 'search' : 'all') }}</i>
                <b>{{ $filters['status'] === 'pending' && $filters['q'] === '' ? __('Nothing is waiting') : __('No transactions here') }}</b>
                <span>{{ $filters['q'] !== '' ? __('Check the spelling, or search with the customer\'s email.') : __('Money movements will show here.') }}</span>
                @if ($filters['q'] !== '' || $filters['status'] !== '' || $filters['type'] !== 'all')<a class="tx-btn" style="margin-top:12px" href="{{ route('admin.transactions.index') }}">{{ __('Show all') }}</a>@endif
            </div>
        @else
            @php $n = 0; @endphp
            @foreach ($rows->groupBy('day') as $day => $list)
                <h3 class="tx-day">{{ $day }}@if ($loop->first)<small>{{ number_format($found) }} {{ $found === 1 ? __('transaction') : __('transactions') }}</small>@endif</h3>
                <div class="tx-list">
                    @foreach ($list as $r)
                        <a class="tx-row" style="--n:{{ min($n++, 14) }}" href="{{ route('admin.transactions.show', $r['ref']) }}">
                            <span class="tx-what"><span class="tx-face is-{{ $r['type'] }}" aria-hidden="true">{{ $txIcon($r['type']) }}</span><span><b>{{ $r['title'] }}</b><small>{{ $r['note'] ?: $r['ref'] }}</small></span></span>
                            <span class="tx-who"><b>{{ $r['user'] }}</b><small>{{ $r['email'] }}</small></span>
                            <span class="tx-st"><span class="tx-pill is-{{ $r['tone'] }}">@if ($r['tone'] === 'wait')<i class="tx-dot"></i>@endif{{ $r['status'] }}</span></span>
                            <span class="tx-sum {{ $r['settled'] ? ($r['in'] ? 'is-in' : '') : ($r['tone'] === 'off' ? 'is-no' : '') }}">{{ $r['amount'] }}@if ($r['after'])<small>{{ __('Left :amt', ['amt' => $r['after']]) }}</small>@endif</span>
                            <span class="tx-time">{{ $r['time'] }}</span>
                            <span class="tx-go">{{ $txIcon('go') }}</span>
                        </a>
                    @endforeach
                </div>
            @endforeach

            @if ($pages > 1)
                <nav class="tx-pages" aria-label="{{ __('Pages') }}">
                    <a class="tx-btn {{ $page <= 1 ? 'is-off' : '' }}" data-top @if ($page > 1) href="{{ $txUrl(['page' => $page - 1]) }}" @endif>{{ __('Back') }}</a>
                    <span>{{ number_format($from) }}–{{ number_format($from + $rows->count() - 1) }} {{ __('of') }} {{ number_format($found) }}</span>
                    <a class="tx-btn {{ $page >= $pages ? 'is-off' : '' }}" data-top @if ($page < $pages) href="{{ $txUrl(['page' => $page + 1]) }}" @endif>{{ __('Next') }}</a>
                </nav>
            @endif
        @endif
    </div>
</div>

@push('scripts')
@verbatim
<script>
(function () {
    const $ = id => document.getElementById(id), form = $('tx-form'), q = $('tx-q'), calm = matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Today's money counts up once
    const big = $('tx-big'), end = parseFloat(big.dataset.n), text = big.textContent, sign = text.replace(/[\d.,\s]+$/, ''), dec = (text.split('.')[1] || '').length;
    if (end > 0 && !calm && !document.hidden) {
        const from = performance.now(); (function tick(now) {
            const p = Math.min(1, Math.max(0, now - from) / 900), v = end * (1 - Math.pow(1 - p, 4));
            big.textContent = p < 1 ? sign + v.toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec }) : text; if (p < 1) requestAnimationFrame(tick);
        })(from);
    }

    // The white pill slides to the chosen status, and the chosen type stays in view
    function mark(slide) {
        const seg = $('tx-seg'), pill = seg.querySelector('i'), a = seg.querySelector('[aria-current]'), shop = $('tx-shops').querySelector('[aria-current]');
        if (a) { if (!slide) pill.style.transition = 'none'; pill.style.width = a.offsetWidth + 'px'; pill.style.translate = a.offsetLeft + 'px 0'; if (!slide) { void pill.offsetWidth; pill.style.transition = ''; } }
        if (shop) { const b = $('tx-shops'); b.scrollTo({ left: shop.offsetLeft - (b.clientWidth - shop.offsetWidth) / 2, behavior: slide && !calm ? 'smooth' : 'auto' }); }
    }
    mark(false); addEventListener('resize', () => mark(false)); if (document.fonts) document.fonts.ready.then(() => mark(false));

    // Search, tabs and pages change the list without reloading. If anything fails, the normal page opens.
    let run = 0, timer = 0, stop = null;
    async function go(url, how, top) {
        const me = ++run; if (stop) stop.abort(); stop = new AbortController(); $('tx-results').classList.add('is-busy');
        try {
            const res = await fetch(url, { signal: stop.signal, credentials: 'same-origin', headers: { Accept: 'text/html' } }), doc = new DOMParser().parseFromString(await res.text(), 'text/html');
            if (me !== run) return; if (!res.ok || !doc.getElementById('tx-results')) throw 0;
            ['tx-results', 'tx-clear'].forEach(id => $(id).replaceWith(document.adoptNode(doc.getElementById(id))));
            ['tx-shops', 'tx-seg'].forEach(id => { const now = $(id).querySelectorAll('a'), next = doc.getElementById(id).querySelectorAll('a'); now.forEach((a, i) => { const b = next[i]; a.href = b.href; a.toggleAttribute('aria-current', b.hasAttribute('aria-current')); if (b.hasAttribute('aria-current')) a.setAttribute('aria-current', 'true'); const s = a.querySelector('small'); if (s) s.textContent = b.querySelector('small').textContent; }); });
            form.querySelectorAll('input[type=hidden]').forEach(i => i.remove()); doc.querySelectorAll('#tx-form input[type=hidden]').forEach(i => form.prepend(document.adoptNode(i)));
            if (document.activeElement !== q) q.value = doc.getElementById('tx-q').value;
            mark(true); if (how) history[how](null, '', url); if (top) form.scrollIntoView({ block: 'center', behavior: calm ? 'auto' : 'smooth' });
        } catch (e) { if (me === run && !(e && e.name === 'AbortError')) location.href = url; }
    }
    const typed = () => { const p = new URLSearchParams(); new FormData(form).forEach((v, k) => { if (String(v).trim()) p.set(k, String(v).trim()); }); return form.action + (String(p) ? '?' + p : ''); };
    q.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => go(typed(), 'replaceState'), 350); });
    form.addEventListener('submit', e => { e.preventDefault(); clearTimeout(timer); go(typed(), 'replaceState'); q.blur(); });
    document.querySelector('.tx').addEventListener('click', e => {
        const a = e.target.closest('#tx-shops a, #tx-seg a, .tx-pages a, .tx-facts a, #tx-clear, .tx-none a'); if (!a || !a.href || e.metaKey || e.ctrlKey || e.shiftKey) return;
        e.preventDefault(); clearTimeout(timer); if (a.id === 'tx-clear' || a.closest('.tx-none, .tx-facts')) { q.value = ''; q.blur(); } go(a.href, 'pushState', a.hasAttribute('data-top') || !!a.closest('.tx-facts'));
    });
    addEventListener('popstate', () => { q.blur(); go(location.href); });
})();
</script>
@endverbatim
@endpush
@endsection