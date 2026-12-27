@extends('layouts.admin')

@section('title', __('Transaction :ref', ['ref' => $tx['ref']]))

@section('header')
    <a href="{{ route('admin.transactions.index') }}" class="td-back"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg>{{ __('All transactions') }}</a>
@endsection

@php
    $tdSvg = [
        'topup'      => '<path d="M12 5v14M5 12h14"/>',
        'purchase'   => '<path d="M5 7.500h14l-1 12H6zM9 7.500a3 3 0 0 1 6 0"/>',
        'refund'     => '<path d="M9 7 4.500 11.500 9 16M5 11.500h9a5 5 0 0 1 0 10h-2"/>',
        'reversal'   => '<path d="M4 12a8 8 0 1 0 2.500-5.800M4 4v4.500h4.500"/>',
        'adjustment' => '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
        'other'      => '<circle cx="12" cy="12" r="8"/><path d="M12 8v4.500l3 1.500"/>',
        'copy'       => '<rect x="9" y="9" width="11" height="11" rx="2.500"/><path d="M5 15H4.500A1.500 1.500 0 0 1 3 13.500v-9A1.500 1.500 0 0 1 4.500 3h9A1.500 1.500 0 0 1 15 4.500V5"/>',
        'go'         => '<path d="m9 6 6 6-6 6"/>',
        'arrow'      => '<path d="M5 12h14M13 6l6 6-6 6"/>',
    ];
    $tdIcon = fn ($n) => new \Illuminate\Support\HtmlString('<svg viewBox="0 0 24 24" aria-hidden="true">' . ($tdSvg[$n] ?? $tdSvg['other']) . '</svg>');
    $tdUser = $tx['user'];
    $tdFace = $tdUser ? (mb_strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/u', trim($tdUser['name']), -1, PREG_SPLIT_NO_EMPTY), 0, 2)))) ?: '?') : '?';
@endphp

@section('content')
<style>
.td-back{display:inline-flex;align-items:center;gap:6px;min-height:40px;padding:0 16px 0 10px;border:1px solid var(--ad-l);border-radius:99px;background:var(--ad-s);color:var(--ad-i);font-size:13px;font-weight:650;text-decoration:none;transition:background .2s}
.td-back:hover{background:var(--ad-f)}.td-back svg{transition:translate .2s var(--ad-ease)}.td-back:hover svg{translate:-3px 0}
.td-back svg,.td svg{width:18px!important;height:18px!important;min-width:18px;max-width:none!important;flex:none;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
.td{display:grid;gap:16px;color:var(--ad-i);font-size:13px;line-height:1.5}
.td *{box-sizing:border-box}
.td a{color:inherit;text-decoration:none}
.td :is(p,h2,h3,ol,dl,dd){margin:0;padding:0}
.td button{font:inherit;color:inherit;cursor:pointer;-webkit-tap-highlight-color:transparent}
.td :is(a,button):focus-visible{outline:2px solid var(--ad-o);outline-offset:2px}
@keyframes td-in{from{opacity:0;translate:0 14px}}
@keyframes td-pop{0%{scale:.3;opacity:0}70%{scale:1.120}}
@keyframes td-line{from{scale:0 1}}
@keyframes td-liney{from{scale:1 0}}
@keyframes td-beat{to{scale:2;opacity:0}}
@keyframes td-bar{from{scale:1 0}}
@keyframes td-rise{from{translate:0 100%}}
@keyframes td-fade{from{opacity:0}}
/* top */
.td-top{position:relative;isolation:isolate;overflow:hidden;display:flex;align-items:center;justify-content:space-between;gap:24px;padding:28px 32px;border-radius:26px;background:var(--ad-night);color:#fff;animation:td-in .45s var(--ad-ease) both}
.td-bars{position:absolute;z-index:-1;right:270px;bottom:0;display:flex;align-items:flex-end;gap:12px;height:100%}
.td-bars i{width:34px;border-radius:99px 99px 0 0;background:#8c3b20;opacity:.42;transform-origin:bottom;animation:td-bar .8s var(--ad-ease) both}
.td-bars i:nth-child(1){height:30%}.td-bars i:nth-child(2){height:52%;animation-delay:.08s}.td-bars i:nth-child(3){height:78%;animation-delay:.16s}
.td-id{display:flex;align-items:center;gap:18px;min-width:0}
.td-id>div{min-width:0}
.td-face{display:grid;place-items:center;width:68px;height:68px;flex:none;border-radius:23px;background:#fbe3d9;color:#a83410;animation:td-pop .55s .12s var(--ad-ease) both}
.td-face svg{width:32px!important;height:32px!important}
.td-face.is-logo svg{fill:currentColor;stroke:none}
.td-id h2{font-size:clamp(20px,2.400vw,26px);font-weight:800;letter-spacing:-.035em;line-height:1.2;overflow-wrap:anywhere}
.td-tags{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-top:9px}
.td-pill{display:inline-flex;align-items:center;min-height:28px;padding:0 12px;border-radius:99px;font-size:12px;font-weight:700}
.td-pill.is-ok{background:#d9f3e4;color:#14613a}.td-pill.is-wait{background:#ffe9bd;color:#744600}.td-pill.is-warn{background:#fff;color:#a83410}.td-pill.is-off{background:rgba(255,255,255,.16)}
.td-ref{display:inline-flex;align-items:center;gap:6px;min-height:28px;padding:0 11px;border:0;border-radius:99px;background:rgba(255,255,255,.12);font-size:12px!important;font-weight:600!important;font-variant-numeric:tabular-nums;transition:background .2s}
.td-ref:hover{background:rgba(255,255,255,.22)}.td-ref svg{width:14px!important;height:14px!important;min-width:14px}
.td-sum{text-align:right;flex:none}
.td-sum small{display:block;font-size:12.5px;font-weight:600;color:rgba(255,255,255,.85)}
.td-sum b{font-size:clamp(28px,3.600vw,42px);font-weight:800;letter-spacing:-.05em;line-height:1.15;font-variant-numeric:tabular-nums}
/* notes */
.td-say{display:flex;align-items:center;gap:11px;padding:13px 16px;border-radius:18px;background:var(--ad-ot);color:var(--ad-od);font-weight:650;animation:td-in .4s var(--ad-ease) both}
/* columns */
.td-cols{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:16px;align-items:start}
.td-main,.td-side{display:grid;grid-template-columns:minmax(0,1fr);gap:16px;min-width:0}
.td-card{padding:20px 22px;border:1px solid var(--ad-l);border-radius:24px;background:var(--ad-s);animation:td-in .45s calc(var(--n)*70ms) var(--ad-ease) both}
.td-card h3{font-size:15px;font-weight:750;letter-spacing:-.02em}
/* code + facts */
.td-copy{display:grid;place-items:center;width:42px;height:42px;flex:none;border:0;border-radius:50%;background:var(--ad-s);transition:scale .15s,background .2s}
.td-copy:active{scale:.88}
.td-list{margin-top:8px!important}
.td-list>div{display:flex;align-items:center;justify-content:space-between;gap:18px;min-height:52px;padding:6px 0;border-top:1px solid var(--ad-l)}
.td-list>div:first-child{border-top:0}
.td-list dt{color:var(--ad-m);flex:none}
.td-list dd{display:flex;align-items:center;gap:8px;min-width:0;font-size:13.5px;font-weight:650;text-align:right;overflow-wrap:anywhere}
.td-list .td-copy{width:38px;height:38px;background:var(--ad-f);color:var(--ad-od)}
.td-list .td-copy:hover{background:var(--ad-ot)}.td-list .td-copy svg{width:16px!important;height:16px!important;min-width:16px}
.td-list .td-copy{margin-right:-6px}
/* wallet before and after */
.td-flow{display:grid;grid-template-columns:minmax(0,1fr) 44px minmax(0,1fr);align-items:center;gap:8px;margin-top:16px}
.td-flow>div{min-width:0;padding:16px;border-radius:18px;background:var(--ad-f);text-align:center;animation:td-in .45s .25s var(--ad-ease) both}
.td-flow>div:last-child{background:var(--ad-ot);animation-delay:.6s}.td-flow.is-in>div:last-child{background:var(--ad-okt);color:var(--ad-ok)}
.td-flow small{display:block;font-size:12px;font-weight:600;opacity:.85}.td-flow b{display:block;margin-top:2px;font-size:clamp(16px,2vw,20px);font-weight:800;letter-spacing:-.03em;font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
.td-flow i{display:grid;place-items:center;width:44px;height:44px;border-radius:50%;background:var(--ad-o);color:#fff;animation:td-pop .5s .42s var(--ad-ease) both}.dark .td-flow i{background:#c93f12}
.td-wait{display:flex;align-items:center;gap:11px;margin-top:14px;padding:14px 16px;border-radius:16px;background:var(--ad-warnt);color:var(--ad-warn);font-weight:600}
.td-wait.is-off{background:var(--ad-f);color:var(--ad-m)}
.td-link{display:flex;align-items:center;justify-content:space-between;gap:10px;min-height:50px;margin-top:14px;padding:0 16px 0 18px;border:1px solid var(--ad-l);border-radius:99px;font-weight:700;transition:background .2s}
.td-link:hover{background:var(--ad-f)}.td-link svg{transition:translate .2s var(--ad-ease)}.td-link:hover svg{translate:4px 0}
/* customer */
.td-who{display:flex;align-items:center;gap:13px;margin:14px -10px 0;padding:10px;border-radius:18px;transition:background .2s}
a.td-who:hover{background:var(--ad-f)}a.td-who:hover>svg{translate:4px 0}
.td-who>svg{margin-left:auto;color:var(--ad-m);transition:translate .2s var(--ad-ease)}
.td-who i{display:grid;place-items:center;width:46px;height:46px;flex:none;border-radius:16px;background:var(--ad-ot);color:var(--ad-od);font-size:15px;font-style:normal;font-weight:800}
.td-who span{min-width:0}.td-who :is(b,small){display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.td-who b{font-size:14px;font-weight:700}.td-who small{color:var(--ad-m);font-size:12.5px}
.td-wal{display:flex;justify-content:space-between;gap:12px;margin-top:12px!important;padding:12px 15px!important;border-radius:16px;background:var(--ad-f)}
.td-wal b{font-weight:750;font-variant-numeric:tabular-nums}
.td-t{margin-top:12px!important;color:var(--ad-m)}
.td-toast{position:fixed;left:50%;bottom:calc(26px + var(--ad-bar,0px) + env(safe-area-inset-bottom));translate:-50% 0;z-index:90;padding:12px 20px;border-radius:99px;background:#241712;color:#fff;font-weight:600;animation:td-fade .2s both}
@media(max-width:1099px){.td-cols{grid-template-columns:minmax(0,1fr)}.td-side{grid-template-columns:minmax(0,1fr)}}
@media(max-width:699px){
.td,.td-main,.td-side,.td-cols{gap:12px}.td-side{grid-template-columns:minmax(0,1fr)}
.td-top{display:grid;gap:20px;padding:22px 20px;border-radius:24px}.td-id{gap:14px;align-items:flex-start}.td-face{width:54px;height:54px;border-radius:19px}.td-face svg{width:26px!important;height:26px!important}
.td-sum{text-align:left}.td-sum b{font-size:36px}.td-bars{right:16px;gap:8px}.td-bars i{width:26px}
.td-card{padding:18px 17px;border-radius:22px}
}
@media(prefers-reduced-motion:reduce){.td *,.td *::before,.td *::after{animation:none!important;transition:none!important}}
</style>

<div class="td">
    <section class="td-top">
        <span class="td-bars" aria-hidden="true"><i></i><i></i><i></i></span>
        <div class="td-id">
            <span class="td-face" aria-hidden="true">{{ $tdIcon($tx['type']) }}</span>
            <div>
                <h2>{{ $tx['title'] }}</h2>
                <div class="td-tags">
                    <span class="td-pill is-{{ $tx['tone'] }}">{{ $tx['status'] }}</span>
                    <button type="button" class="td-ref" data-copy="{{ $tx['ref'] }}" aria-label="{{ __('Copy reference') }}">{{ $tx['ref'] }}{{ $tdIcon('copy') }}</button>
                </div>
            </div>
        </div>
        <div class="td-sum"><small>{{ $tx['in'] ? __('Money in') : __('Money out') }}</small><b>{{ $tx['amount'] }}</b></div>
    </section>

    <div class="td-cols">
        <div class="td-main">
            <section class="td-card" style="--n:1">
                <h3>{{ __('The wallet') }}</h3>
                @if ($tx['after'])
                    <div class="td-flow {{ $tx['in'] ? 'is-in' : '' }}"><div><small>{{ __('Before') }}</small><b>{{ $tx['before'] }}</b></div><i aria-hidden="true">{{ $tdIcon('arrow') }}</i><div><small>{{ __('After') }}</small><b>{{ $tx['after'] }}</b></div></div>
                @else
                    <p class="td-wait {{ $tx['tone'] === 'wait' ? '' : 'is-off' }}">{{ $tx['tone'] === 'wait' ? __('Not finished yet. The wallet has not changed.') : ($tx['settled'] ? __('The balance was not recorded for this one.') : __('This did not go through. The wallet was not changed.')) }}</p>
                @endif
            </section>

            <section class="td-card" style="--n:2">
                <h3>{{ __('Details') }}</h3>
                <dl class="td-list">
                    @if ($tx['note'] !== '')<div><dt>{{ __('Note') }}</dt><dd><span>{{ $tx['note'] }}</span></dd></div>@endif
                    @if ($tx['payment'])<div><dt>{{ __('Payment reference') }}</dt><dd><span>{{ $tx['payment'] }}</span><button type="button" class="td-copy" data-copy="{{ $tx['payment'] }}" aria-label="{{ __('Copy payment reference') }}">{{ $tdIcon('copy') }}</button></dd></div>@endif
                    <div><dt>{{ __('Date') }}</dt><dd><span>{{ $tx['when'] }}</span></dd></div>
                    <div><dt>{{ __('Reference') }}</dt><dd><span>{{ $tx['ref'] }}</span><button type="button" class="td-copy" data-copy="{{ $tx['ref'] }}" aria-label="{{ __('Copy reference') }}">{{ $tdIcon('copy') }}</button></dd></div>
                </dl>
                @if ($tx['order'])<a class="td-link" href="{{ route('admin.orders.show', $tx['order']) }}"><span>{{ __('Open order :ref', ['ref' => $tx['order']]) }}</span>{{ $tdIcon('go') }}</a>@endif
            </section>
        </div>

        <div class="td-side">
            <section class="td-card" style="--n:3">
                <h3>{{ __('Customer') }}</h3>
                @if ($tdUser)
                    <a class="td-who" href="{{ route('admin.customers.show', $tdUser['id']) }}"><i aria-hidden="true">{{ $tdFace }}</i><span><b>{{ $tdUser['name'] }}</b><small>{{ $tdUser['suspended'] ? __('Suspended') : $tdUser['email'] }}</small></span>{{ $tdIcon('go') }}</a>
                    <p class="td-wal"><span>{{ __('In their wallet now') }}</span><b>{{ $tdUser['balance'] }}</b></p>
                @else
                    <p class="td-t">{{ __('This account no longer exists.') }}</p>
                @endif
            </section>
        </div>
    </div>
</div>

@push('scripts')
@verbatim
<script>
document.querySelectorAll('[data-copy]').forEach(b => b.onclick = async () => {
    let ok = true; try { await navigator.clipboard.writeText(b.dataset.copy); } catch (e) { ok = false; }
    document.querySelectorAll('.td-toast').forEach(x => x.remove()); const t = document.createElement('div'); t.className = 'td-toast'; t.setAttribute('role', 'status'); t.textContent = ok ? 'Copied' : 'Press and hold to copy';
    document.body.append(t); setTimeout(() => t.remove(), 1800);
});
</script>
@endverbatim
@endpush
@endsection