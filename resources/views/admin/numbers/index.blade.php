@extends('layouts.admin')

@section('title', __('Numbers catalog'))

@section('header')
    <div class="nc-h">
        <h2>{{ __('Numbers catalog') }}</h2>
        <p>{{ __('Choose what customers can buy, and add extra profit.') }}</p>
    </div>
@endsection

@php
    $ncSvg = [
        'services'  => '<rect x="6.500" y="2.500" width="11" height="19" rx="3"/><path d="M10.500 18h3"/>',
        'countries' => '<circle cx="12" cy="12" r="8.500"/><path d="M3.500 12h17M12 3.500c2.500 2.500 3.700 5.300 3.700 8.500s-1.200 6-3.700 8.500c-2.500-2.500-3.700-5.300-3.700-8.500s1.200-6 3.700-8.500z"/>',
        'tiers'     => '<path d="M5 19v-5M10 19V9M15 19v-7M20 19V5"/>',
        'pricing'   => '<path d="M4 12.500V5.500A1.500 1.500 0 0 1 5.500 4h7l7.500 7.500a1.500 1.500 0 0 1 0 2.100l-5.900 5.900a1.500 1.500 0 0 1-2.100 0z"/><path d="M8.500 8.500h.1"/>',
        'search'    => '<circle cx="11" cy="11" r="6.500"/><path d="m20 20-4.200-4.200"/>',
        'back'      => '<path d="m15 6-6 6 6 6"/>',
        'bang'      => '<path d="M12 7v6.500M12 17v.1"/>',
    ];
    $ncIcon  = fn ($n) => new \Illuminate\Support\HtmlString('<svg viewBox="0 0 24 24" aria-hidden="true">' . $ncSvg[$n] . '</svg>');
    $ncLogos = is_file($ncFile = resource_path('brand-logos.php')) ? require $ncFile : [];
    // The real logo when there is one, or the first letter.
    $ncFace  = function (string $name) use ($ncLogos) {
        foreach (preg_split('/[^a-z0-9]+/', mb_strtolower($name), -1, PREG_SPLIT_NO_EMPTY) as $w) {
            $w = $w === 'x' ? 'twitter' : $w;
            if (isset($ncLogos[$w])) {
                [$back, $front, $path] = $ncLogos[$w];
                return new \Illuminate\Support\HtmlString('<i class="nc-face is-logo" style="background:' . e($back) . ';color:' . e($front) . '" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="' . e($path) . '"/></svg></i>');
            }
        }
        return new \Illuminate\Support\HtmlString('<i class="nc-face" aria-hidden="true">' . e(mb_strtoupper(mb_substr(trim($name), 0, 1)) ?: '#') . '</i>');
    };
    $ncSym  = config('services.numbers.currency.symbol', '₦');
    $services2 = $services2 ?? collect();
    $services3 = $services3 ?? collect();
    $ncTabs = ['services' => __('USA Server 1'), 'services2' => __('USA Server 2'), 'services3' => __('USA Server 3'), 'countries' => __('Countries'), 'tiers' => __('Single prices'), 'pricing' => __('Extra profit')];
    $ncLists = [
        'services'  => ['rows' => $services,  'type' => 'block_service', 'find' => __('Find a service'), 'none' => __('The services did not load'), 'one' => __('services')],
        'services2' => ['rows' => $services2, 'type' => 'block_service', 'find' => __('Find a service'), 'none' => __('USA Server 2 has no services to show'), 'one' => __('services')],
        'services3' => ['rows' => $services3, 'type' => 'block_service', 'find' => __('Find a service'), 'none' => __('USA Server 3 has no services to show'), 'one' => __('services')],
        'countries' => ['rows' => $countries, 'type' => 'block_country', 'find' => __('Find a country'), 'none' => __('The countries did not load'), 'one' => __('countries')],
    ];
    $ncHidden = $services->where('blocked', true)->count() + $services2->where('blocked', true)->count() + $services3->where('blocked', true)->count() + $countries->where('blocked', true)->count() + $hiddenTiers;
@endphp

@section('content')
<style>
.nc-h h2{margin:0;font-size:24px;font-weight:800;letter-spacing:-.04em;line-height:1.2;color:var(--ad-i)}
.nc-h p{margin:3px 0 0;font-size:13px;color:var(--ad-m)}
.nc{color:var(--ad-i);font-size:13px;line-height:1.5}
.nc *{box-sizing:border-box}.nc [hidden]{display:none!important}.nc :is(p,h3,ul){margin:0;padding:0}.nc i{font-style:normal}
.nc svg{width:18px!important;height:18px!important;min-width:18px;max-width:none!important;flex:none;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
.nc button{font:inherit;color:inherit;cursor:pointer;-webkit-tap-highlight-color:transparent}
.nc :is(a,button):focus-visible,.nc-sw input:focus-visible+i{outline:2px solid var(--ad-o);outline-offset:2px}
@keyframes nc-in{from{opacity:0;translate:0 13px}}
@keyframes nc-side{from{opacity:0;translate:18px 0}}
@keyframes nc-grow{from{scale:1 0}}
@keyframes nc-pop{0%{scale:.4;opacity:0}70%{scale:1.120}}
@keyframes nc-wait{50%{opacity:.4}}
/* top */
.nc-top{position:relative;isolation:isolate;overflow:hidden;padding:28px 32px;border-radius:26px;background:var(--ad-night);color:#fff;animation:nc-in .45s var(--ad-ease) both}
.nc-top>span{position:absolute;z-index:-1;right:34px;bottom:0;display:flex;align-items:flex-end;gap:12px;height:100%}
.nc-top>span i{width:38px;border-radius:99px 99px 0 0;background:#8c3b20;opacity:.55;transform-origin:bottom;animation:nc-grow .8s calc(var(--n)*90ms) var(--ad-ease) both}
.nc-top>span i:last-child{background:#d24417;opacity:1}
.nc-top small{font-size:12.5px;font-weight:600;color:rgba(255,255,255,.82)}
.nc-top>b{display:block;margin:3px 0 18px;font-size:clamp(34px,4.200vw,50px);font-weight:800;letter-spacing:-.05em;line-height:1.05;font-variant-numeric:tabular-nums}
.nc-facts{display:flex;flex-wrap:wrap;gap:8px;max-width:calc(100% - 190px)}
.nc-facts div{display:flex;align-items:center;gap:6px;min-height:36px;padding:0 14px;border-radius:99px;background:rgba(75,52,44,.92);font-size:12.5px}
.nc-facts b{font-size:14px;font-weight:800;font-variant-numeric:tabular-nums}
.nc-bad{display:flex;align-items:center;gap:11px;margin-bottom:14px;padding:13px 16px;border-radius:18px;background:var(--ad-ot);color:var(--ad-od);font-weight:650;animation:nc-in .4s var(--ad-ease) both}
/* tabs */
.nc-tabs{display:flex;gap:8px;margin:18px 0 14px;padding:2px;overflow-x:auto;scrollbar-width:none}.nc-tabs::-webkit-scrollbar{display:none}
.nc-tab{display:flex;align-items:center;gap:8px;flex:none;min-height:46px;padding:0 18px 0 14px;border:1px solid var(--ad-l);border-radius:99px;background:var(--ad-s);font-size:13.5px!important;font-weight:650!important;transition:background .22s,color .22s,border-color .22s}
.nc-tab svg{color:var(--ad-od)}.nc-tab:hover{background:var(--ad-f)}
.nc-tab[aria-selected=true]{border-color:#d24417;background:#d24417;color:#fff}.nc-tab[aria-selected=true] svg{color:#fff}
/* find */
.nc-find{display:flex;align-items:center;gap:10px;margin-bottom:14px}
.nc-q{position:relative;display:block;flex:1;min-width:0;max-width:420px}
.nc-q>svg{position:absolute;left:16px;top:14px;color:var(--ad-m);pointer-events:none}
.nc-q input{display:block;width:100%;height:46px;padding:0 16px 0 44px;border:1px solid transparent!important;border-radius:99px;background:var(--ad-f)!important;color:var(--ad-i);font-size:16px;box-shadow:none!important;outline:0!important;transition:border-color .2s,background .2s}
.nc-q input:focus{border-color:var(--ad-o)!important;background:var(--ad-s)!important}.nc-q input::placeholder{color:var(--ad-m);opacity:1;font-size:14px}
.nc-pick{display:flex;gap:3px;padding:3px;border-radius:99px;background:var(--ad-f)}
.nc-pick label{position:relative;flex:1;min-width:0}
.nc-pick input{position:absolute;inset:0;width:100%;height:100%;margin:0;opacity:0;cursor:pointer}
.nc-pick span{display:flex;align-items:center;justify-content:center;gap:6px;min-height:40px;padding:0 16px;border-radius:99px;color:var(--ad-m);font-size:12.5px;font-weight:650;white-space:nowrap;transition:background .2s,color .2s}
.nc-pick span b{font-weight:650;font-variant-numeric:tabular-nums;opacity:.75}
.nc-pick input:checked+span{background:var(--ad-s);color:var(--ad-od);box-shadow:0 1px 4px rgba(20,10,5,.12)}.dark .nc-pick input:checked+span{background:var(--ad-ot)}
.nc-pick input:focus-visible+span{outline:2px solid var(--ad-o)}
/* list */
.nc-panel{animation:nc-in .38s var(--ad-ease) both}
.nc-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(270px,1fr));gap:10px}
.nc-row{display:flex;align-items:center;gap:12px;min-height:66px;padding:10px 14px 10px 11px;border:1px solid var(--ad-l);border-radius:20px;background:var(--ad-s);cursor:pointer;content-visibility:auto;contain-intrinsic-size:auto 66px;transition:background .2s,border-color .2s}
.nc-row:hover{background:var(--ad-f)}.nc-row:hover .nc-face{rotate:-6deg}
.nc-face{display:grid;place-items:center;width:42px;height:42px;flex:none;border-radius:14px;background:var(--ad-ot);color:var(--ad-od);font-size:16px;font-weight:800;transition:rotate .25s var(--ad-ease),filter .25s,opacity .25s}
.nc-face svg{width:21px!important;height:21px!important}.nc-face.is-logo svg{fill:currentColor;stroke:none}
.nc-t{flex:1;min-width:0}.nc-t :is(b,small){display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.nc-t b{font-size:13.5px;font-weight:700;letter-spacing:-.01em}.nc-t small{color:var(--ad-m);font-size:12px;font-variant-numeric:tabular-nums}
.nc-row.is-off{background:var(--ad-f);border-color:transparent}.nc-row.is-off .nc-face{filter:grayscale(1);opacity:.5}.nc-row.is-off b{color:var(--ad-m)}
.nc-sw{position:relative;display:block;width:48px;height:29px;flex:none}
.nc-sw input{position:absolute;inset:0;width:100%;height:100%;margin:0;opacity:0;cursor:pointer}
.nc-sw i{position:absolute;inset:0;border-radius:99px;background:#a9a2a0;pointer-events:none;transition:background .25s}.dark .nc-sw i{background:#55555d}
.nc-sw i::after{content:"";position:absolute;left:3px;top:3px;width:23px;height:23px;border-radius:50%;background:#fff;box-shadow:0 1px 4px rgba(0,0,0,.28);transition:translate .28s var(--ad-ease)}
.nc-sw input:checked+i{background:#177245}.nc-sw input:checked+i::after{translate:19px 0}
.nc-none{padding:54px 20px;border:1px solid var(--ad-l);border-radius:24px;text-align:center;color:var(--ad-m)}.nc-none b{display:block;color:var(--ad-i);font-size:16px}
/* single prices: country, service, prices side by side */
.nc-cols{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr) minmax(0,1.150fr);border:1px solid var(--ad-l);border-radius:24px;background:var(--ad-s);overflow:hidden}
.nc-col{display:flex;flex-direction:column;min-width:0;height:min(600px,calc(100dvh - 190px));min-height:390px;padding:16px 10px 0}
.nc-col+.nc-col{border-left:1px solid var(--ad-l)}
.nc-col h3{display:flex;align-items:center;gap:8px;min-height:30px;margin:0 8px 10px;font-size:14px;font-weight:750;letter-spacing:-.02em}
.nc-col h3 span{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.nc-col .nc-q{flex:none;max-width:none;margin:0 6px 8px}.nc-col .nc-q input{height:42px}.nc-col .nc-q>svg{top:12px}
.nc-back{display:none;place-items:center;width:40px;height:40px;margin-left:-6px;flex:none;border:0;border-radius:50%;background:var(--ad-f)}
.nc-scroll{flex:1;min-height:0;padding:0 0 12px;overflow-y:auto;overscroll-behavior:contain}
.nc-go{display:flex;align-items:center;gap:11px;width:100%;min-height:50px;padding:6px 10px;border:0;border-radius:15px;background:none;text-align:left;transition:background .18s,color .18s}
.nc-go:hover{background:var(--ad-f)}.nc-go[aria-pressed=true]{background:var(--ad-ot);color:var(--ad-od)}
.nc-go .nc-face{width:34px;height:34px;border-radius:12px;font-size:14px}.nc-go .nc-face svg{width:18px!important;height:18px!important}
.nc-scroll .nc-row{margin:0 6px 8px;content-visibility:visible;animation:nc-side .32s calc(var(--n)*30ms) var(--ad-ease) both}
.nc-scroll .nc-row .nc-t b{font-size:16px;font-weight:800;letter-spacing:-.02em;font-variant-numeric:tabular-nums}
.nc-hint{padding:36px 22px;text-align:center;color:var(--ad-m)}.nc-hint.is-wait{animation:nc-wait 1.200s infinite}
.nc-hint button{display:block;min-height:42px;margin:12px auto 0;padding:0 18px;border:1px solid var(--ad-l);border-radius:99px;background:var(--ad-s);color:var(--ad-i);font-weight:700!important}
/* profit */
.nc-two{display:grid;grid-template-columns:minmax(0,430px) minmax(0,1fr);gap:16px;align-items:start}
.nc-card{padding:22px;border:1px solid var(--ad-l);border-radius:24px;background:var(--ad-s)}
.nc-card h3{font-size:16px;font-weight:750;letter-spacing:-.025em}.nc-card h3+p{margin-top:2px;color:var(--ad-m)}
.nc-f{display:block;margin-top:16px}.nc-f>b{display:block;margin-bottom:6px;font-size:13px;font-weight:650}
.nc-f .nc-pick span{padding:0 8px}
.nc-in{display:block;width:100%;height:48px;padding:0 15px;border:1px solid var(--ad-l)!important;border-radius:15px;background:var(--ad-s)!important;color:var(--ad-i);font-size:16px;font-weight:600;box-shadow:none!important;outline:0!important}
.nc-in:focus{border-color:var(--ad-o)!important}.nc-in::placeholder{color:var(--ad-m);opacity:1;font-size:14px;font-weight:500}
.nc-see{margin-top:14px!important;padding:12px 15px!important;border-radius:16px;background:var(--ad-peach);font-weight:600}.nc-see b{font-weight:800;font-variant-numeric:tabular-nums}
.nc-add{width:100%;min-height:50px;margin-top:14px;border:0;border-radius:99px;background:#d24417;color:#fff!important;font-size:14px!important;font-weight:700!important;transition:background .2s,scale .15s}
.nc-add:hover{background:#b93a12}.nc-add:active{scale:.98}
.nc-rules{margin-top:12px!important;list-style:none}
.nc-rules li{display:flex;align-items:center;gap:13px;min-height:68px;padding:10px 0;border-top:1px solid var(--ad-l)}.nc-rules li:first-child{border-top:0}
.nc-amt{display:grid;place-items:center;min-width:72px;min-height:42px;padding:0 11px;border-radius:14px;background:var(--ad-okt);color:var(--ad-ok);font-size:14px;font-weight:800;font-variant-numeric:tabular-nums;white-space:nowrap}
.nc-amt.is-less{background:var(--ad-warnt);color:var(--ad-warn)}li.is-off .nc-amt{background:var(--ad-f);color:var(--ad-m)}
.nc-rules form{display:flex;flex:none}
.nc-rm{min-height:40px;padding:0 13px;border:0;border-radius:99px;background:none;color:var(--ad-od)!important;font-size:12.5px!important;font-weight:700!important;transition:background .2s}.nc-rm:hover{background:var(--ad-ot)}.nc-rm.is-sure{background:#d24417;color:#fff!important}
.nc-toast{position:fixed;left:50%;bottom:calc(26px + var(--ad-bar,0px) + env(safe-area-inset-bottom));translate:-50% 0;z-index:90;max-width:calc(100vw - 32px);padding:12px 20px;border-radius:99px;background:#241712;color:#fff;font-weight:600;animation:nc-in .2s both}
@media(max-width:1099px){.nc-two{grid-template-columns:minmax(0,1fr)}}
@media(max-width:899px){.nc{--gut:24px}.nc-tabs{margin-inline:calc(var(--gut)*-1);padding-inline:var(--gut)}
.nc-cols{grid-template-columns:minmax(0,1fr)}.nc-col{display:none;height:auto;max-height:none;min-height:340px;animation:nc-side .3s var(--ad-ease) both}.nc-col+.nc-col{border-left:0}.nc-cols[data-step="1"] .nc-col:nth-child(1),.nc-cols[data-step="2"] .nc-col:nth-child(2),.nc-cols[data-step="3"] .nc-col:nth-child(3){display:flex}
.nc-back{display:grid}.nc-scroll{overflow:visible}}
@media(max-width:639px){.nc{--gut:16px}.nc-h h2{font-size:22px}.nc-top{padding:22px 20px;border-radius:24px}.nc-top>span{right:18px;display:none}.nc-facts{max-width:none;gap:6px}.nc-facts div{padding:0 12px}
.nc-find{flex-wrap:wrap}.nc-find .nc-q{flex:1 1 100%;max-width:none}.nc-find .nc-pick{width:100%}.nc-list{grid-template-columns:minmax(0,1fr);gap:8px}.nc-card{padding:18px 16px;border-radius:22px}
.nc-rules li{flex-wrap:wrap;gap:8px 11px}.nc-rules .nc-t{flex:1 1 40%}.nc-amt{min-width:62px;font-size:13px}.nc-rm{padding:0 9px}}
@media(prefers-reduced-motion:reduce){.nc *,.nc *::after{animation:none!important;transition:none!important}}
</style>

<div class="nc">
    @if (session('error'))<div class="nc-bad" role="alert">{{ $ncIcon('bang') }}{{ session('error') }}</div>@endif
    @if ($errors->any())<div class="nc-bad" role="alert">{{ $ncIcon('bang') }}{{ $errors->first() }}</div>@endif

    <section class="nc-top">
        <span aria-hidden="true">@foreach ([34, 56, 82] as $h)<i style="height:{{ $h }}%;--n:{{ $loop->index }}"></i>@endforeach</span>
        <small>{{ __('USA Server 1 services on sale') }}</small>
        <b id="nc-n-services">{{ number_format($services->where('blocked', false)->count()) }}</b>
        <div class="nc-facts">
            <div><b id="nc-n-services2">{{ number_format($services2->where('blocked', false)->count()) }}</b> {{ __('on USA Server 2') }}</div>
            <div><b id="nc-n-services3">{{ number_format($services3->where('blocked', false)->count()) }}</b> {{ __('on USA Server 3') }}</div>
            <div><b id="nc-n-countries">{{ number_format($countries->where('blocked', false)->count()) }}</b> {{ __('countries on sale') }}</div>
            <div><b id="nc-n-hidden">{{ number_format($ncHidden) }}</b> {{ __('hidden by you') }}</div>
            <div><b>{{ number_format($priceRules->filter(fn ($r) => (bool) $r->active)->count()) }}</b> {{ __('profit rules on') }}</div>
        </div>
    </section>

    <div class="nc-tabs" role="tablist" aria-label="{{ __('Numbers catalog') }}">
        @foreach ($ncTabs as $key => $label)
            <button type="button" class="nc-tab" role="tab" id="nc-t-{{ $key }}" data-tab="{{ $key }}" aria-controls="nc-{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $ncIcon(str_starts_with($key, 'services') ? 'services' : $key) }}{{ $label }}</button>
        @endforeach
    </div>

    {{-- Services and countries: one switch each --}}
    @foreach ($ncLists as $key => $l)
        <section class="nc-panel" id="nc-{{ $key }}" data-panel="{{ $key }}" role="tabpanel" aria-labelledby="nc-t-{{ $key }}" @if (! $loop->first) hidden @endif>
            @if ($l['rows']->isEmpty())
                <div class="nc-none"><b>{{ $l['none'] }}</b>{{ __('Your numbers supplier did not answer. Try again in a minute, or check the key in Settings.') }}</div>
            @else
                <div class="nc-find">
                    <label class="nc-q">{{ $ncIcon('search') }}<input type="search" data-find="{{ $key }}" placeholder="{{ $l['find'] }}" aria-label="{{ $l['find'] }}" autocapitalize="off" spellcheck="false"></label>
                    <div class="nc-pick" role="radiogroup" aria-label="{{ __('Show') }}">
                        @foreach (['all' => __('All'), 'on' => __('On sale'), 'off' => __('Hidden')] as $v => $name)
                            <label><input type="radio" name="show-{{ $key }}" value="{{ $v }}" data-show="{{ $key }}" @checked($v === 'all')><span>{{ $name }} <b data-n="{{ $v }}"></b></span></label>
                        @endforeach
                    </div>
                </div>
                <div class="nc-list" data-list="{{ $key }}" data-type="{{ $l['type'] }}">
                    @foreach ($l['rows'] as $r)
                        <label class="nc-row {{ $r['blocked'] ? 'is-off' : '' }}" data-name="{{ mb_strtolower($r['name'] . ' ' . ($r['code'] ?? '')) }}">
                            {{ $ncFace($r['name']) }}
                            <span class="nc-t"><b>{{ $r['name'] }}</b>@isset($r['code'])<small>{{ __('Costs you') }} ${{ number_format($r['price'], 2) }}, {{ $r['code'] }}</small>@endisset</span>
                            <span class="nc-sw"><input type="checkbox" role="switch" data-target="{{ $r['code'] ?? $r['name'] }}" aria-label="{{ __('On sale') }}: {{ $r['name'] }}" autocomplete="off" @checked(! $r['blocked'])><i></i></span>
                        </label>
                    @endforeach
                </div>
                <div class="nc-none" data-none="{{ $key }}" hidden><b>{{ __('Nothing here') }}</b>{{ __('Try another word, or choose All.') }}</div>
            @endif
        </section>
    @endforeach

    {{-- One price inside one service --}}
    <section class="nc-panel" id="nc-tiers" data-panel="tiers" role="tabpanel" aria-labelledby="nc-t-tiers" hidden>
        <div class="nc-cols" id="nc-cols" data-step="1">
            <div class="nc-col">
                <h3><span>{{ __('1. Choose a country') }}</span></h3>
                <label class="nc-q">{{ $ncIcon('search') }}<input type="search" data-filter="nc-c" placeholder="{{ __('Find a country') }}" aria-label="{{ __('Find a country') }}" autocapitalize="off" spellcheck="false"></label>
                <div class="nc-scroll" id="nc-c">
                    @forelse ($countryList as $c)
                        <button type="button" class="nc-go" data-country="{{ $c['id'] }}" data-name="{{ mb_strtolower($c['name']) }}" aria-pressed="false">{{ $ncFace($c['name']) }}<span class="nc-t"><b>{{ $c['name'] }}</b></span></button>
                    @empty
                        <p class="nc-hint">{{ __('The countries did not load. Try again in a minute.') }}</p>
                    @endforelse
                </div>
            </div>
            <div class="nc-col">
                <h3><button type="button" class="nc-back" data-back="1" aria-label="{{ __('Back to countries') }}">{{ $ncIcon('back') }}</button><span id="nc-s-h">{{ __('2. Choose a service') }}</span></h3>
                <label class="nc-q">{{ $ncIcon('search') }}<input type="search" data-filter="nc-s" placeholder="{{ __('Find a service') }}" aria-label="{{ __('Find a service') }}" autocapitalize="off" spellcheck="false"></label>
                <div class="nc-scroll" id="nc-s" aria-live="polite"><p class="nc-hint">{{ __('Choose a country first.') }}</p></div>
            </div>
            <div class="nc-col">
                <h3><button type="button" class="nc-back" data-back="2" aria-label="{{ __('Back to services') }}">{{ $ncIcon('back') }}</button><span id="nc-p-h">{{ __('3. Turn prices on or off') }}</span></h3>
                <div class="nc-scroll" id="nc-p" aria-live="polite"><p class="nc-hint">{{ __('The prices will show here.') }}</p></div>
            </div>
        </div>
    </section>

    {{-- Extra profit --}}
    <section class="nc-panel" id="nc-pricing" data-panel="pricing" role="tabpanel" aria-labelledby="nc-t-pricing" hidden>
        <div class="nc-two">
            <form class="nc-card" method="POST" action="{{ route('admin.numbers.store') }}" id="nc-form" autocomplete="off">
                @csrf
                <h3>{{ __('Add extra profit') }}</h3>
                <p>{{ __('It goes on top of the profit in Settings.') }}</p>
                <div class="nc-f"><b id="nc-l1">{{ __('For') }}</b>
                    <div class="nc-pick" role="radiogroup" aria-labelledby="nc-l1">
                        @foreach (['price_all' => __('All numbers'), 'price_service' => __('One service'), 'price_country' => __('One country')] as $v => $name)<label><input type="radio" name="type" value="{{ $v }}" @checked($loop->first)><span>{{ $name }}</span></label>@endforeach
                    </div>
                </div>
                <label class="nc-f" id="nc-tf" hidden><b id="nc-tl"></b><input class="nc-in" name="target" id="nc-target" maxlength="255" autocapitalize="off" spellcheck="false"></label>
                <datalist id="nc-dl-service">@foreach ($services->pluck('name')->merge($services2->pluck('name'))->merge($services3->pluck('name'))->unique() as $n)<option value="{{ $n }}">@endforeach</datalist>
                <datalist id="nc-dl-country">@foreach ($countries as $c)<option value="{{ $c['name'] }}">@endforeach</datalist>
                <div class="nc-f"><b id="nc-l2">{{ __('Kind') }}</b>
                    <div class="nc-pick" role="radiogroup" aria-labelledby="nc-l2">
                        <label><input type="radio" name="price_mode" value="percent" checked><span>{{ __('Percent') }}</span></label>
                        <label><input type="radio" name="price_mode" value="flat"><span>{{ __('Fixed amount') }}</span></label>
                    </div>
                </div>
                <label class="nc-f"><b id="nc-vl">{{ __('How many percent') }}</b><input class="nc-in" name="price_value" id="nc-value" inputmode="decimal" required placeholder="20"></label>
                <p class="nc-see" id="nc-see" aria-live="polite"></p>
                <button type="submit" class="nc-add">{{ __('Add rule') }}</button>
            </form>

            <div class="nc-card">
                <h3>{{ __('Your rules') }}</h3>
                <p>{{ __('Rules add up when more than one fits the same number.') }}</p>
                <ul class="nc-rules">
                    @forelse ($priceRules as $r)
                        @php $v = (float) $r->price_value; $num = rtrim(rtrim(number_format(abs($v), 2), '0'), '.'); @endphp
                        <li class="{{ $r->active ? '' : 'is-off' }}">
                            <span class="nc-amt {{ $v < 0 ? 'is-less' : '' }}">{{ $v < 0 ? '−' : '+' }}{{ $r->price_mode === 'percent' ? $num . '%' : $ncSym . $num }}</span>
                            <span class="nc-t"><b>{{ $r->type === 'price_all' ? __('All numbers') : $r->target }}</b><small>{{ ['price_all' => __('Every service and country'), 'price_service' => __('This service'), 'price_country' => __('This country')][$r->type] }}{{ $r->active ? '' : ', ' . __('off') }}</small></span>
                            <form method="POST" action="{{ route('admin.numbers.destroy', $r->id) }}" data-remove>@csrf<button type="submit" class="nc-rm">{{ __('Remove') }}</button></form>
                            <form method="POST" action="{{ route('admin.numbers.toggle', $r->id) }}">@csrf<span class="nc-sw"><input type="checkbox" role="switch" data-rule autocomplete="off" aria-label="{{ __('Use this rule') }}" @checked($r->active)><i></i></span></form>
                        </li>
                    @empty
                        <li style="justify-content:center;color:var(--ad-m)">{{ __('No rules yet. Customers pay your normal price.') }}</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </section>
</div>

@push('scripts')
<script>window.NC = {{ \Illuminate\Support\Js::from(['csrf' => csrf_token(), 'block' => route('admin.numbers.toggle-block'), 'tier' => route('admin.numbers.toggle-tier'), 'country' => url('admin/numbers/country'), 'sym' => $ncSym, 'logos' => $ncLogos]) }};</script>
@verbatim
<script>
(function () {
    const $ = id => document.getElementById(id), root = document.querySelector('.nc'), all = (s, r) => [...(r || root).querySelectorAll(s)], calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const el = (tag, cls, text) => { const e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; };
    function toast(text) { all('.nc-toast').forEach(t => t.remove()); const t = el('div', 'nc-toast', text); t.setAttribute('role', 'status'); root.append(t); setTimeout(() => t.remove(), 2600); }

    /* ── Tabs ── */
    const tabs = all('.nc-tab');
    function open(key, save) {
        const t = tabs.find(x => x.dataset.tab === key) || tabs[0];
        tabs.forEach(x => { x.setAttribute('aria-selected', x === t); x.tabIndex = x === t ? 0 : -1; }); all('[data-panel]').forEach(p => { p.hidden = p.dataset.panel !== t.dataset.tab; });
        const s = t.parentElement; s.scrollTo({ left: t.offsetLeft - (s.clientWidth - t.offsetWidth) / 2, behavior: save && !calm ? 'smooth' : 'auto' });
        if (save) { try { sessionStorage.setItem('nc-tab', t.dataset.tab); } catch (e) {} }
    }
    tabs.forEach((t, i) => { t.onclick = () => open(t.dataset.tab, true); t.onkeydown = e => { const d = { ArrowRight: 1, ArrowLeft: -1 }[e.key]; if (d) { const n = tabs[(i + d + tabs.length) % tabs.length]; n.click(); n.focus(); } }; });
    let last = null; try { last = sessionStorage.getItem('nc-tab'); } catch (e) {} open(last);

    /* ── Switches: saved one by one, and put back if saving fails ── */
    async function send(url, data) {
        const res = await fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': NC.csrf }, body: JSON.stringify(data) });
        const body = await res.json().catch(() => null); if (!res.ok || !body || body.ok !== true) throw res.status; return body;
    }
    let hidden = parseInt($('nc-n-hidden').textContent.replace(/\D/g, ''), 10) || 0;
    async function flip(box, url, data, done) {
        const row = box.closest('.nc-row'), show = box.checked; if (box.dataset.busy) { box.checked = !show; return; }
        box.dataset.busy = 1; row.classList.toggle('is-off', !show); hidden += show ? -1 : 1; count();
        try { await send(url, { ...data, hide: !show }); toast(show ? 'On sale now' : 'Hidden from customers'); }
        catch (e) { box.checked = !show; row.classList.toggle('is-off', show); hidden += show ? 1 : -1; count(); toast(e === 419 || e === 401 ? 'You were signed out. Reload the page.' : 'Not saved. Please try again.'); }
        delete box.dataset.busy;
    }
    function count() {
        all('[data-list]').forEach(l => {
            const key = l.dataset.list, rows = l.children.length, off = l.querySelectorAll('.is-off').length, p = l.closest('.nc-panel');
            p.querySelector('[data-n=all]').textContent = rows; p.querySelector('[data-n=on]').textContent = rows - off; p.querySelector('[data-n=off]').textContent = off; $('nc-n-' + key).textContent = (rows - off).toLocaleString('en-US');
        });
        $('nc-n-hidden').textContent = Math.max(0, hidden).toLocaleString('en-US');
    }
    all('[data-list]').forEach(l => l.addEventListener('change', e => flip(e.target, NC.block, { type: l.dataset.type, target: e.target.dataset.target })));
    count();

    /* ── Find, and On sale / Hidden ── */
    function filter(key) {
        const list = root.querySelector('[data-list="' + key + '"]'), p = list.closest('.nc-panel'), words = p.querySelector('[data-find]').value.toLowerCase().split(/\s+/).filter(Boolean), show = p.querySelector('[data-show]:checked').value; let n = 0;
        [...list.children].forEach(r => { const off = r.classList.contains('is-off'), on = words.every(w => r.dataset.name.includes(w)) && (show === 'all' || (show === 'off') === off); r.hidden = !on; if (on) n++; });
        p.querySelector('[data-none]').hidden = n > 0;
    }
    all('[data-find]').forEach(i => i.addEventListener('input', () => filter(i.dataset.find))); all('[data-show]').forEach(i => { if (i.value === 'all') i.checked = true; i.addEventListener('change', () => filter(i.dataset.show)); });
    all('[data-filter]').forEach(i => i.addEventListener('input', () => { const q = i.value.trim().toLowerCase(); all('.nc-go', $(i.dataset.filter)).forEach(b => { b.hidden = !b.dataset.name.includes(q); }); }));

    /* ── Single prices ── */
    const cols = $('nc-cols'); let run = 0, country = null, place = '';
    function step(n) { cols.dataset.step = n; if (matchMedia('(max-width:899px)').matches && cols.getBoundingClientRect().top < 0) cols.scrollIntoView({ block: 'start' }); }
    all('[data-back]').forEach(b => { b.onclick = () => step(b.dataset.back); });
    function hint(box, text, again) { const p = el('p', 'nc-hint' + (again === 'wait' ? ' is-wait' : ''), text); if (typeof again === 'function') { const b = el('button', '', 'Try again'); b.type = 'button'; b.onclick = again; p.append(b); } box.replaceChildren(p); }
    async function get(url) { const r = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } }); if (!r.ok) throw r.status; return r.json(); }
    const press = (box, b) => all('.nc-go', box).forEach(x => x.setAttribute('aria-pressed', x === b));
    function face(name) {
        const w = name.toLowerCase().split(/[^a-z0-9]+/).map(x => x === 'x' ? 'twitter' : x).find(x => Object.prototype.hasOwnProperty.call(NC.logos, x)), i = el('i', 'nc-face'); i.setAttribute('aria-hidden', 'true');
        if (!w) { i.textContent = name.trim().charAt(0).toUpperCase() || '#'; return i; }
        const [back, front, d] = NC.logos[w], ns = 'http://www.w3.org/2000/svg', svg = document.createElementNS(ns, 'svg'), path = document.createElementNS(ns, 'path'); i.className += ' is-logo'; i.style.background = back; i.style.color = front; svg.setAttribute('viewBox', '0 0 24 24'); path.setAttribute('d', d); svg.append(path); i.append(svg); return i;
    }

    all('[data-country]').forEach(b => { b.onclick = () => { press($('nc-c'), b); country = b.dataset.country; place = b.querySelector('b').textContent; services(); step(2); }; });
    async function services() {
        const me = ++run, box = $('nc-s'), q = root.querySelector('[data-filter=nc-s]'); q.value = ''; $('nc-s-h').textContent = place; $('nc-p-h').textContent = '3. Turn prices on or off'; hint(box, 'Loading services…', 'wait'); hint($('nc-p'), 'Choose a service.');
        try {
            const list = (await get(NC.country + '/' + encodeURIComponent(country) + '/services')).services || []; if (me !== run) return;
            if (!list.length) return hint(box, 'No services in this country right now.');
            box.replaceChildren(...list.map(s => { const b = el('button', 'nc-go'), t = el('span', 'nc-t'), name = String(s.name || s.code); b.type = 'button'; b.dataset.name = (name + ' ' + s.code).toLowerCase(); b.setAttribute('aria-pressed', 'false'); t.append(el('b', '', name)); b.append(face(name), t); b.onclick = () => { press(box, b); prices(s.code, name); step(3); }; return b; }));
            box.scrollTop = 0; q.dispatchEvent(new Event('input'));
        } catch (e) { if (me === run) hint(box, 'The services did not load.', services); }
    }
    async function prices(code, name) {
        const me = ++run, box = $('nc-p'); $('nc-p-h').textContent = name + ', ' + place; hint(box, 'Loading prices…', 'wait');
        try {
            const list = (await get(NC.country + '/' + encodeURIComponent(country) + '/service/' + encodeURIComponent(code) + '/tiers')).tiers || []; if (me !== run) return;
            if (!list.length) return hint(box, 'No prices for this service right now.');
            box.replaceChildren(...list.map((p, i) => {
                const price = p.price && typeof p.price === 'object' ? p.price.formatted : p.price, row = el('label', 'nc-row' + (p.blocked ? ' is-off' : '')), t = el('span', 'nc-t'), sw = el('span', 'nc-sw'), c = el('input'); row.style.setProperty('--n', Math.min(i, 12));
                t.append(el('b', '', price)); if (p.available != null) t.append(el('small', '', Number(p.available).toLocaleString('en-US') + ' available'));
                c.type = 'checkbox'; c.setAttribute('role', 'switch'); c.setAttribute('aria-label', 'On sale: ' + price); c.checked = !p.blocked; c.addEventListener('change', () => flip(c, NC.tier, { target: p.key })); sw.append(c, el('i')); row.append(t, sw); return row;
            })); box.scrollTop = 0;
        } catch (e) { if (me === run) hint(box, 'The prices did not load.', () => prices(code, name)); }
    }

    /* ── Extra profit ── */
    const form = $('nc-form'), value = $('nc-value'), target = $('nc-target'), get1 = n => form.elements[n].value, cash = n => NC.sym + Math.round(n).toLocaleString('en-US'); let sent = false;
    const amount = () => { const v = value.value.replace(/[, ]/g, ''); return /^-?(\d+(\.\d+)?|\.\d+)$/.test(v) ? parseFloat(v) : NaN; };
    function draw() {
        const type = get1('type'), pct = get1('price_mode') === 'percent', v = amount(), one = type !== 'price_all'; $('nc-tf').hidden = !one; target.required = one;
        if (one) { const s = type === 'price_service'; $('nc-tl').textContent = s ? 'Which service' : 'Which country'; target.placeholder = s ? 'Such as WhatsApp' : 'Such as Nigeria'; target.setAttribute('list', s ? 'nc-dl-service' : 'nc-dl-country'); }
        $('nc-vl').textContent = pct ? 'How many percent' : 'How much in ' + NC.sym; value.placeholder = pct ? '20' : '200';
        const see = $('nc-see'); see.replaceChildren();
        if (!value.value.trim()) return see.append('Type a number to see what happens to a price.');
        if (!isFinite(v) || v === 0) return see.append('Type a number, such as ' + value.placeholder + '.');
        if (pct && (v <= -100 || v > 1000)) return see.append('A percent must be more than -100 and not above 1000.');
        see.append('A number that sells for ', el('b', '', cash(1000)), ' becomes ', el('b', '', cash(Math.max(0, pct ? 1000 * (1 + v / 100) : 1000 + v))), v < 0 ? '. This lowers your price.' : pct && v >= 200 ? '. That is a big jump. Did you mean a fixed amount?' : !pct && v < 20 ? '. That is very small. Did you mean percent?' : '.');
    }
    form.addEventListener('input', draw); form.addEventListener('change', e => { if (e.target.name === 'type') target.value = ''; draw(); }); draw();
    form.addEventListener('submit', e => { const v = amount(), pct = get1('price_mode') === 'percent'; if (sent || !isFinite(v) || v === 0 || (pct && (v <= -100 || v > 1000))) { e.preventDefault(); if (!sent) value.focus(); return; } value.value = v; sent = true; form.querySelector('.nc-add').textContent = 'Adding…'; });
    all('[data-rule]').forEach(c => c.addEventListener('change', () => { if (!sent) { sent = true; c.form.submit(); } }));
    // Remove asks once more on the same button
    all('[data-remove]').forEach(f => f.addEventListener('submit', e => { const b = f.querySelector('button'); if (sent) return e.preventDefault(); if (!b.classList.contains('is-sure')) { e.preventDefault(); b.classList.add('is-sure'); b.textContent = 'Tap again'; setTimeout(() => { b.classList.remove('is-sure'); b.textContent = 'Remove'; }, 3000); return; } sent = true; }));
    addEventListener('pageshow', e => { if (e.persisted) location.reload(); });
})();
</script>
@endverbatim
@endpush
@endsection