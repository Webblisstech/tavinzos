@extends('layouts.admin')

@section('title', __('Order :ref', ['ref' => $order['ref']]))

@section('header')
    <a href="{{ route('admin.orders.index') }}" class="oo-back"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg>{{ __('All orders') }}</a>
@endsection

@php
    $ooSvg = [
        'numbers'    => '<rect x="6.500" y="2.500" width="11" height="19" rx="3"/><path d="M10.500 18h3"/>',
        'accounts'   => '<path d="m12 4 9 4.500-9 4.500-9-4.500zM3 13.500 12 18l9-4.500"/>',
        'telegram'   => '<path d="M21 4 3 11.200l5.800 2.200L18 6.500l-7 8.200V20l3-3.400 3.600 2.600z"/>',
        'followers'  => '<path d="m4 16 5.500-5.500 3.500 3.500L20 7M15 7h5v5"/>',
        'playground' => '<path d="M11 4l1.800 5.200L18 11l-5.200 1.800L11 18l-1.800-5.200L4 11l5.200-1.800zM18.500 16v4M16.500 18h4"/>',
        'proxies'    => '<rect x="4" y="4.500" width="16" height="6" rx="2"/><rect x="4" y="13.500" width="16" height="6" rx="2"/><path d="M8 7.500h.1M8 16.500h.1"/>',
        'copy'       => '<rect x="9" y="9" width="11" height="11" rx="2.500"/><path d="M5 15H4.500A1.500 1.500 0 0 1 3 13.500v-9A1.500 1.500 0 0 1 4.500 3h9A1.500 1.500 0 0 1 15 4.500V5"/>',
        'tick'       => '<path d="m5 12.500 4.500 4.500L19 7.500"/>',
        'x'          => '<path d="m7 7 10 10M17 7 7 17"/>',
        'back'       => '<path d="M9 7 4.500 11.500 9 16M5 11.500h9a5 5 0 0 1 0 10h-2"/>',
        'go'         => '<path d="m9 6 6 6-6 6"/>',
        'bang'       => '<path d="M12 7v6.500M12 17v.1"/>',
    ];
    $ooIcon  = fn ($n) => new \Illuminate\Support\HtmlString('<svg viewBox="0 0 24 24" aria-hidden="true">' . $ooSvg[$n] . '</svg>');
    $ooLogos = is_file($ooFile = resource_path('brand-logos.php')) ? require $ooFile : [];
    $ooLogo  = null;
    foreach (preg_split('/[^a-z0-9]+/', $order['brand'], -1, PREG_SPLIT_NO_EMPTY) as $w) {
        $ooLogo ??= $ooLogos[$w === 'x' ? 'twitter' : $w] ?? null;
    }
    $ooUser  = $order['user'];
    $ooFace  = $ooUser ? (mb_strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/u', trim($ooUser['name']), -1, PREG_SPLIT_NO_EMPTY), 0, 2)))) ?: '?') : '?';
    $ooCan   = $order['kind'] !== '' && ! $order['refunded'] && $ooUser && $order['amount']['amount'] > 0;
@endphp

@section('content')
<style>
.oo-back{display:inline-flex;align-items:center;gap:6px;min-height:40px;padding:0 16px 0 10px;border:1px solid var(--ad-l);border-radius:99px;background:var(--ad-s);color:var(--ad-i);font-size:13px;font-weight:650;text-decoration:none;transition:background .2s}
.oo-back:hover{background:var(--ad-f)}.oo-back svg{transition:translate .2s var(--ad-ease)}.oo-back:hover svg{translate:-3px 0}
.oo-back svg,.oo svg,.oo-sheet svg{width:18px!important;height:18px!important;min-width:18px;max-width:none!important;flex:none;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
.oo{display:grid;gap:16px;color:var(--ad-i);font-size:13px;line-height:1.5}
.oo *,.oo-sheet *{box-sizing:border-box}
.oo a{color:inherit;text-decoration:none}
.oo :is(p,h2,h3,ol,dl,dd),.oo-sheet :is(p,h3){margin:0;padding:0}
.oo button,.oo-sheet button{font:inherit;color:inherit;cursor:pointer;-webkit-tap-highlight-color:transparent}
.oo :is(a,button):focus-visible,.oo-sheet button:focus-visible{outline:2px solid var(--ad-o);outline-offset:2px}
@keyframes oo-in{from{opacity:0;translate:0 14px}}
@keyframes oo-pop{0%{scale:.3;opacity:0}70%{scale:1.120}}
@keyframes oo-line{from{scale:0 1}}
@keyframes oo-liney{from{scale:1 0}}
@keyframes oo-beat{to{scale:2;opacity:0}}
@keyframes oo-bar{from{scale:1 0}}
@keyframes oo-rise{from{translate:0 100%}}
@keyframes oo-fade{from{opacity:0}}
/* top */
.oo-top{position:relative;isolation:isolate;overflow:hidden;display:flex;align-items:center;justify-content:space-between;gap:24px;padding:28px 32px;border-radius:26px;background:var(--ad-night);color:#fff;animation:oo-in .45s var(--ad-ease) both}
.oo-bars{position:absolute;z-index:-1;right:270px;bottom:0;display:flex;align-items:flex-end;gap:12px;height:100%}
.oo-bars i{width:34px;border-radius:99px 99px 0 0;background:#8c3b20;opacity:.42;transform-origin:bottom;animation:oo-bar .8s var(--ad-ease) both}
.oo-bars i:nth-child(1){height:30%}.oo-bars i:nth-child(2){height:52%;animation-delay:.08s}.oo-bars i:nth-child(3){height:78%;animation-delay:.16s}
.oo-id{display:flex;align-items:center;gap:18px;min-width:0}
.oo-id>div{min-width:0}
.oo-face{display:grid;place-items:center;width:68px;height:68px;flex:none;border-radius:23px;background:#fbe3d9;color:#a83410;animation:oo-pop .55s .12s var(--ad-ease) both}
.oo-face svg{width:32px!important;height:32px!important}
.oo-face.is-logo svg{fill:currentColor;stroke:none}
.oo-id h2{font-size:clamp(20px,2.400vw,26px);font-weight:800;letter-spacing:-.035em;line-height:1.2;overflow-wrap:anywhere}
.oo-tags{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-top:9px}
.oo-pill{display:inline-flex;align-items:center;min-height:28px;padding:0 12px;border-radius:99px;font-size:12px;font-weight:700}
.oo-pill.is-ok{background:#d9f3e4;color:#14613a}.oo-pill.is-wait{background:#ffe9bd;color:#744600}.oo-pill.is-warn{background:#fff;color:#a83410}.oo-pill.is-off{background:rgba(255,255,255,.16)}
.oo-ref{display:inline-flex;align-items:center;gap:6px;min-height:28px;padding:0 11px;border:0;border-radius:99px;background:rgba(255,255,255,.12);font-size:12px!important;font-weight:600!important;font-variant-numeric:tabular-nums;transition:background .2s}
.oo-ref:hover{background:rgba(255,255,255,.22)}.oo-ref svg{width:14px!important;height:14px!important;min-width:14px}
.oo-sum{text-align:right;flex:none}
.oo-sum small{display:block;font-size:12.5px;font-weight:600;color:rgba(255,255,255,.85)}
.oo-sum b{font-size:clamp(28px,3.600vw,42px);font-weight:800;letter-spacing:-.05em;line-height:1.15;font-variant-numeric:tabular-nums}
/* notes */
.oo-say{display:flex;align-items:center;gap:11px;padding:13px 16px;border-radius:18px;background:var(--ad-ot);color:var(--ad-od);font-weight:650;animation:oo-in .4s var(--ad-ease) both}
/* columns */
.oo-cols{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:16px;align-items:start}
.oo-main,.oo-side{display:grid;grid-template-columns:minmax(0,1fr);gap:16px;min-width:0}
.oo-card{padding:20px 22px;border:1px solid var(--ad-l);border-radius:24px;background:var(--ad-s);animation:oo-in .45s calc(var(--n)*70ms) var(--ad-ease) both}
.oo-card h3{font-size:15px;font-weight:750;letter-spacing:-.02em}
/* story */
.oo-steps{display:grid;grid-auto-flow:column;grid-auto-columns:minmax(0,1fr);margin-top:18px!important;list-style:none}
.oo-step{position:relative;padding-right:14px}
.oo-step::before{content:"";position:absolute;left:36px;right:8px;top:15px;height:3px;border-radius:3px;background:var(--ad-l)}
.oo-step.is-on::before{background:var(--ad-ok);transform-origin:left;animation:oo-line .5s calc(var(--n)*.28s + .35s) var(--ad-ease) both}
.oo-step:last-child::before{display:none}
.oo-step i{position:relative;display:grid;place-items:center;width:32px;height:32px;margin-bottom:10px;border-radius:50%;background:var(--ad-f);color:var(--ad-m);animation:oo-pop .5s calc(var(--n)*.28s + .2s) var(--ad-ease) both}
.oo-step i svg{width:16px!important;height:16px!important;min-width:16px;stroke-width:2.600}
.oo-step.is-done i{background:var(--ad-ok);color:#fff}.dark .oo-step.is-done i{color:#0c2418}
.oo-step.is-now i{background:var(--ad-warnt);color:var(--ad-warn)}
.oo-step.is-now i::before{content:"";width:10px;height:10px;border-radius:50%;background:currentColor}
.oo-step.is-now i::after{content:"";position:absolute;inset:0;border-radius:50%;border:2px solid var(--ad-warn);animation:oo-beat 1.7s ease-out infinite}
.oo-step.is-bad i{background:var(--ad-ot);color:var(--ad-od)}
.oo-step.is-next i{box-shadow:inset 0 0 0 2px var(--ad-l);background:none}
.oo-step b{display:block;font-size:13.5px;font-weight:700}.oo-step.is-next b{color:var(--ad-m);font-weight:600}
.oo-step small{display:block;color:var(--ad-m);font-size:12px;line-height:1.4}
/* code + facts */
.oo-code{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:16px;padding:12px 12px 12px 18px;border-radius:18px;background:var(--ad-okt);color:var(--ad-ok)}
.oo-code small{display:block;font-size:12px;font-weight:600}.oo-code b{font-size:25px;font-weight:800;letter-spacing:.08em;line-height:1.2;overflow-wrap:anywhere;font-variant-numeric:tabular-nums}
.oo-copy{display:grid;place-items:center;width:42px;height:42px;flex:none;border:0;border-radius:50%;background:var(--ad-s);transition:scale .15s,background .2s}
.oo-copy:active{scale:.88}
.oo-list{margin-top:8px!important}
.oo-list>div{display:flex;align-items:center;justify-content:space-between;gap:18px;min-height:52px;padding:6px 0;border-top:1px solid var(--ad-l)}
.oo-list>div:first-child{border-top:0}
.oo-list dt{color:var(--ad-m);flex:none}
.oo-list dd{display:flex;align-items:center;gap:8px;min-width:0;font-size:13.5px;font-weight:650;text-align:right;overflow-wrap:anywhere}
.oo-list .oo-copy{width:38px;height:38px;background:var(--ad-f);color:var(--ad-od)}
.oo-list .oo-copy:hover{background:var(--ad-ot)}.oo-list .oo-copy svg{width:16px!important;height:16px!important;min-width:16px}
.oo-list .oo-copy{margin-right:-6px}
/* customer */
.oo-who{display:flex;align-items:center;gap:13px;margin:14px -10px 0;padding:10px;border-radius:18px;transition:background .2s}
a.oo-who:hover{background:var(--ad-f)}a.oo-who:hover>svg{translate:4px 0}
.oo-who>svg{margin-left:auto;color:var(--ad-m);transition:translate .2s var(--ad-ease)}
.oo-who i{display:grid;place-items:center;width:46px;height:46px;flex:none;border-radius:16px;background:var(--ad-ot);color:var(--ad-od);font-size:15px;font-style:normal;font-weight:800}
.oo-who span{min-width:0}.oo-who :is(b,small){display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.oo-who b{font-size:14px;font-weight:700}.oo-who small{color:var(--ad-m);font-size:12.5px}
.oo-wal{display:flex;justify-content:space-between;gap:12px;margin-top:12px!important;padding:12px 15px!important;border-radius:16px;background:var(--ad-f)}
.oo-wal b{font-weight:750;font-variant-numeric:tabular-nums}
/* money */
.oo-card p.oo-t{margin-top:5px;color:var(--ad-m)}
.oo-done{display:flex;align-items:center;gap:13px;margin-top:14px;padding:14px;border-radius:18px;background:var(--ad-okt);color:var(--ad-ok)}
.oo-done i{display:grid;place-items:center;width:38px;height:38px;flex:none;border-radius:50%;background:var(--ad-ok);color:#fff;animation:oo-pop .5s .4s var(--ad-ease) both}.dark .oo-done i{color:#0c2418}
.oo-done :is(b,small){display:block}.oo-done b{font-size:17px;font-weight:800;letter-spacing:-.02em}.oo-done small{font-size:12.5px;font-weight:600}
.oo-go{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;min-height:50px;padding:0 18px;border:0;border-radius:99px;background:#d24417;color:#fff!important;font-size:14px!important;font-weight:700!important;text-align:center;transition:background .2s,scale .15s}
.oo-go:hover{background:#b93a12}.oo-go:active{scale:.98}
.oo-card .oo-go{margin-top:16px}
.oo-go.is-soft{background:none;border:1px solid var(--ad-l);color:var(--ad-i)!important}.oo-go.is-soft:hover{background:var(--ad-f)}
.oo-go[aria-disabled=true]{opacity:.65;pointer-events:none}
/* refund box */
.oo-sheet{width:min(430px,calc(100vw - 32px));max-height:calc(var(--vh,100dvh) - 32px);margin:auto;padding:26px 24px 20px;border:0;border-radius:28px;background:var(--ad-s);color:var(--ad-i);font-size:13px;line-height:1.5;overflow-y:auto;overscroll-behavior:contain}
.oo-sheet[open]{animation:oo-in .3s var(--ad-ease) both}
.oo-sheet::backdrop{background:rgba(12,8,6,.55);animation:oo-fade .25s both}
.oo-sheet>form>i{display:grid;place-items:center;width:58px;height:58px;margin:0 auto 12px;border-radius:50%;background:var(--ad-ot);color:var(--ad-od);animation:oo-pop .5s .1s var(--ad-ease) both}
.oo-sheet>form>i svg{width:27px!important;height:27px!important}
.oo-sheet h3{text-align:center;font-size:19px;font-weight:800;letter-spacing:-.03em}
.oo-sheet h3+p{margin:5px auto 0;max-width:320px;text-align:center;color:var(--ad-m)}
.oo-move{display:grid;grid-template-columns:minmax(0,1fr) 26px minmax(0,1fr);align-items:center;gap:6px;margin:16px 0;padding:13px 15px;border-radius:18px;background:var(--ad-f);text-align:center}
.oo-move small{display:block;color:var(--ad-m);font-size:12px}.oo-move b{display:block;font-size:15.500px;font-weight:800;letter-spacing:-.02em;overflow-wrap:anywhere}
.oo-move svg{color:var(--ad-m)}.oo-move div:last-child b{color:var(--ad-ok)}
.oo-warn{margin:0 0 14px!important;padding:11px 14px!important;border-radius:15px;background:var(--ad-warnt);color:var(--ad-warn);font-weight:600}
.oo-f{display:block;margin-bottom:16px}
.oo-f span{display:block;margin-bottom:6px;font-weight:650}
.oo-f input{display:block;width:100%;height:48px;padding:0 15px;border:1px solid var(--ad-l)!important;border-radius:15px;background:var(--ad-s)!important;color:var(--ad-i);font-size:16px;box-shadow:none!important;outline:0!important}
.oo-f input:focus{border-color:var(--ad-o)!important}.oo-f input::placeholder{color:var(--ad-m);opacity:1;font-size:14px}
.oo-no{display:block;width:100%;min-height:46px;margin-top:4px;border:0;border-radius:99px;background:none;color:var(--ad-m)!important;font-weight:700!important}
.oo-toast{position:fixed;left:50%;bottom:calc(26px + var(--ad-bar,0px) + env(safe-area-inset-bottom));translate:-50% 0;z-index:90;padding:12px 20px;border-radius:99px;background:#241712;color:#fff;font-weight:600;animation:oo-fade .2s both}
@media(max-width:1099px){.oo-cols{grid-template-columns:minmax(0,1fr)}.oo-side{grid-template-columns:repeat(2,minmax(0,1fr));align-items:start}}
@media(max-width:699px){
.oo,.oo-main,.oo-side,.oo-cols{gap:12px}.oo-side{grid-template-columns:minmax(0,1fr)}
.oo-top{display:grid;gap:20px;padding:22px 20px;border-radius:24px}.oo-id{gap:14px;align-items:flex-start}.oo-face{width:54px;height:54px;border-radius:19px}.oo-face svg{width:26px!important;height:26px!important}
.oo-sum{text-align:left}.oo-sum b{font-size:36px}.oo-bars{right:16px;gap:8px}.oo-bars i{width:26px}
.oo-card{padding:18px 17px;border-radius:22px}
.oo-steps{grid-auto-flow:row;gap:0}.oo-step{display:grid;grid-template-columns:32px minmax(0,1fr);gap:0 13px;min-height:62px;padding:0 0 12px}.oo-step:last-child{min-height:0;padding:0}
.oo-step i{grid-row:1/3;margin:0}.oo-step b{align-self:center;min-height:32px;display:flex;align-items:center}.oo-step small{margin-top:-5px}
.oo-step::before{left:14.500px;right:auto;top:36px;bottom:4px;width:3px;height:auto}.oo-step.is-on::before{transform-origin:top;animation-name:oo-liney}
.oo-sheet{width:100%;max-width:none;margin:auto 0 0;bottom:var(--kb,0px);padding:24px 20px calc(14px + env(safe-area-inset-bottom));border-radius:28px 28px 0 0;max-height:calc(var(--vh,100dvh) - 20px)}.oo-sheet[open]{animation-name:oo-rise}}
@media(prefers-reduced-motion:reduce){.oo *,.oo *::before,.oo *::after,.oo-sheet,.oo-sheet *,.oo-sheet::backdrop{animation:none!important;transition:none!important}}
</style>

<div class="oo">
    @if (session('error'))<div class="oo-say" role="alert">{{ $ooIcon('bang') }}{{ session('error') }}</div>@endif

    <section class="oo-top">
        <span class="oo-bars" aria-hidden="true"><i></i><i></i><i></i></span>
        <div class="oo-id">
            @if ($ooLogo)<span class="oo-face is-logo" style="background:{{ $ooLogo[0] }};color:{{ $ooLogo[1] }}" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="{{ $ooLogo[2] }}"/></svg></span>
            @else<span class="oo-face" aria-hidden="true">{{ $ooIcon($order['shop']) }}</span>@endif
            <div>
                <h2>{{ $order['title'] }}</h2>
                <div class="oo-tags">
                    <span class="oo-pill is-{{ $order['tone'] }}">{{ $order['status'] }}</span>
                    <button type="button" class="oo-ref" data-copy="{{ $order['ref'] }}" aria-label="{{ __('Copy reference') }}">{{ $order['ref'] }}{{ $ooIcon('copy') }}</button>
                </div>
            </div>
        </div>
        <div class="oo-sum"><small>{{ __('Paid') }}</small><b>{{ $order['amount']['formatted'] }}</b></div>
    </section>

    @if ($order['owed'])<div class="oo-say">{{ $ooIcon('bang') }}{{ __('This number was cancelled, but the money has not gone back to the customer yet.') }}</div>@endif

    <div class="oo-cols">
        <div class="oo-main">
            <section class="oo-card" style="--n:1">
                <h3>{{ __('What happened') }}</h3>
                <ol class="oo-steps">
                    @foreach ($order['steps'] as [$t, $small, $how])
                        <li class="oo-step is-{{ $how }} {{ in_array($order['steps'][$loop->index + 1][2] ?? '', ['done', 'now', 'bad'], true) ? 'is-on' : '' }}" style="--n:{{ $loop->index }}"><i aria-hidden="true">@if ($how === 'done'){{ $ooIcon('tick') }}@elseif ($how === 'bad'){{ $ooIcon($t === __('Refunded') ? 'back' : 'x') }}@endif</i><b>{{ $t }}</b>@if ($small)<small>{{ $small }}</small>@endif</li>
                    @endforeach
                </ol>
            </section>

            <section class="oo-card" style="--n:2">
                <h3>{{ __('Details') }}</h3>
                @if ($order['code'])
                    <div class="oo-code"><span style="min-width:0"><small>{{ __('Code') }}</small><b>{{ $order['code'] }}</b></span><button type="button" class="oo-copy" data-copy="{{ $order['code'] }}" aria-label="{{ __('Copy code') }}">{{ $ooIcon('copy') }}</button></div>
                @endif
                <dl class="oo-list">
                    @foreach ($order['facts'] as [$name, $value, $copy])
                        <div><dt>{{ $name }}</dt><dd><span>{{ $value }}</span>@if ($copy)<button type="button" class="oo-copy" data-copy="{{ $value }}" aria-label="{{ __('Copy') }} {{ mb_strtolower($name) }}">{{ $ooIcon('copy') }}</button>@endif</dd></div>
                    @endforeach
                </dl>
            </section>
        </div>

        <div class="oo-side">
            <section class="oo-card" style="--n:2">
                <h3>{{ __('Customer') }}</h3>
                @if ($ooUser)
                    <a class="oo-who" href="{{ route('admin.customers.show', $ooUser['id']) }}"><i aria-hidden="true">{{ $ooFace }}</i><span><b>{{ $ooUser['name'] }}</b><small>{{ $ooUser['suspended'] ? __('Suspended') : $ooUser['email'] }}</small></span>{{ $ooIcon('go') }}</a>
                    <p class="oo-wal"><span>{{ __('In their wallet') }}</span><b>{{ $ooUser['balance']['formatted'] }}</b></p>
                @else
                    <p class="oo-t">{{ __('This account no longer exists.') }}</p>
                @endif
            </section>

            <section class="oo-card" style="--n:3">
                <h3>{{ __('Refund') }}</h3>
                @if ($order['back'])
                    <div class="oo-done"><i aria-hidden="true">{{ $ooIcon('tick') }}</i><span><b>{{ $order['back']['formatted'] }}</b><small>{{ __('is back in the wallet') }}</small></span></div>
                @elseif ($ooCan)
                    <p class="oo-t">{{ __('Return :amt to the customer\'s wallet.', ['amt' => $order['amount']['formatted']]) }}</p>
                    <button type="button" class="oo-go" id="oo-ask">{{ $ooIcon('back') }}{{ __('Refund :amt', ['amt' => $order['amount']['formatted']]) }}</button>
                @elseif ($order['kind'] === '' && $ooUser)
                    <p class="oo-t">{{ $order['group'] === 'check' ? __('It is not clear if this order went through. Find out first, before you give anything back.') : ($order['group'] === 'open' ? __('If this order fails, the money goes back by itself. Do not add it by hand while the order is still open, or the customer may be paid twice.') : __('This shop returns money by itself. To give something back anyway, add it on the customer\'s page.')) }}</p>
                    @if ($order['group'] === 'done')<a class="oo-go is-soft" href="{{ route('admin.customers.show', $ooUser['id']) }}">{{ __('Open customer') }}</a>@endif
                @else
                    <p class="oo-t">{{ $order['refunded'] ? __('This order was already refunded.') : __('There is nothing to return for this order.') }}</p>
                @endif
            </section>
        </div>
    </div>
</div>

@if ($ooCan)
<dialog class="oo-sheet" id="oo-sheet" aria-labelledby="oo-sheet-h">
    <form method="POST" action="{{ route('admin.orders.refund', $order['ref']) }}" id="oo-form">
        @csrf
        <input type="hidden" name="kind" value="{{ $order['kind'] }}">
        <i aria-hidden="true">{{ $ooIcon('back') }}</i>
        <h3 id="oo-sheet-h">{{ __('Refund :amt?', ['amt' => $order['amount']['formatted']]) }}</h3>
        <p>{{ __('It goes to :name\'s wallet at once and cannot be undone here.', ['name' => $ooUser['name']]) }}</p>
        <div class="oo-move"><div><small>{{ __('Wallet now') }}</small><b>{{ $ooUser['balance']['formatted'] }}</b></div>{{ $ooIcon('go') }}<div><small>{{ __('After') }}</small><b>{{ $ooUser['after']['formatted'] }}</b></div></div>
        @if ($order['group'] === 'open')<p class="oo-warn">{{ __('This order is still open. Refunding closes it, so a code that comes later will not show.') }}</p>
        @elseif ($order['group'] === 'check')<p class="oo-warn">{{ __('It is not clear if this order went through. Refund only if you checked and it did not.') }}</p>
        @elseif ($order['group'] === 'done')<p class="oo-warn">{{ $order['shop'] === 'numbers' ? __('The customer already received a code for this number.') : __('The customer already received this order.') }}</p>@endif
        @if ($order['kind'] !== 'followers')<label class="oo-f"><span>{{ __('Reason') }}</span><input name="reason" maxlength="150" autocomplete="off" placeholder="{{ __('Optional, such as: code did not work') }}"></label>@endif
        <button type="submit" class="oo-go">{{ __('Yes, refund') }}</button>
        <button type="button" class="oo-no" id="oo-no">{{ __('Go back') }}</button>
    </form>
</dialog>
@endif

@push('scripts')
@verbatim
<script>
(function () {
    const $ = id => document.getElementById(id), sheet = $('oo-sheet');

    if (sheet) {
        const fit = () => { const v = window.visualViewport; if (v) { const r = document.documentElement.style; r.setProperty('--vh', v.height + 'px'); r.setProperty('--kb', Math.max(0, innerHeight - v.height - v.offsetTop) + 'px'); } };
        if (window.visualViewport) { visualViewport.addEventListener('resize', fit); visualViewport.addEventListener('scroll', fit); }
        let down = null, sent = false;
        $('oo-ask').onclick = () => { fit(); sheet.showModal(); $('oo-no').focus({ preventScroll: true }); };
        $('oo-no').onclick = () => sheet.close();
        sheet.addEventListener('pointerdown', e => { down = e.target; });
        sheet.addEventListener('click', e => { if (e.target === sheet && down === sheet && !sent) sheet.close(); });
        sheet.addEventListener('cancel', e => { if (sent) e.preventDefault(); });
        // One tap, one send
        $('oo-form').addEventListener('submit', e => { if (sent) return e.preventDefault(); sent = true; const b = e.target.querySelector('[type=submit]'); b.setAttribute('aria-disabled', 'true'); b.textContent = 'Refunding…'; $('oo-no').hidden = true; });
        addEventListener('pageshow', e => { if (e.persisted) location.reload(); });
    }

    document.querySelectorAll('[data-copy]').forEach(b => b.onclick = async () => {
        let ok = true; try { await navigator.clipboard.writeText(b.dataset.copy); } catch (e) { ok = false; }
        document.querySelectorAll('.oo-toast').forEach(x => x.remove()); const t = document.createElement('div'); t.className = 'oo-toast'; t.setAttribute('role', 'status'); t.textContent = ok ? 'Copied' : 'Press and hold to copy';
        document.body.append(t); setTimeout(() => t.remove(), 1800);
    });
})();
</script>
@endverbatim
@endpush
@endsection