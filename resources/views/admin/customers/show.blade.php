@extends('layouts.admin')

@section('title', $u['name'])

@php
    $cIcons = [
        'back'  => '<path d="m15 5-7 7 7 7"/>', 'go' => '<path d="m9 6 6 6-6 6"/>', 'x' => '<path d="m6 6 12 12M18 6 6 18"/>',
        'plus'  => '<path d="M12 5v14M5 12h14"/>', 'minus' => '<path d="M5 12h14"/>',
        'eye'   => '<path d="M2.500 12S6 5.500 12 5.500 21.500 12 21.500 12 18 18.500 12 18.500 2.500 12 2.500 12z"/><circle cx="12" cy="12" r="2.800"/>',
        'copy'  => '<rect x="9" y="9" width="11" height="11" rx="2.500"/><path d="M5 15V6.500A2.500 2.500 0 0 1 7.500 4H15"/>',
        'edit'  => '<path d="M4 20h4L19 9l-4-4L4 16zM13 7l4 4"/>',
        'key'   => '<circle cx="8" cy="15" r="4"/><path d="m11 12 8-8M16 7l3 3"/>',
        'ban'   => '<circle cx="12" cy="12" r="8.500"/><path d="m6 6 12 12"/>', 'tick' => '<path d="m5 12.500 4.500 4.500L19 7.500"/>',
        'bag'   => '<path d="M6 8h12l-1 12H7zM9 8V6.500a3 3 0 0 1 6 0V8"/>', 'cash' => '<rect x="3" y="6" width="18" height="12" rx="3"/><circle cx="12" cy="12" r="2.500"/>',
        'gift'  => '<path d="M4 11h16v9H4zM3 7.500h18V11H3zM12 7.500V20M12 7.500S10.500 3.500 8 4s-1.500 3.500 4 3.500zM12 7.500s1.500-4 4-3.500 1.500 3.500-4 3.500z"/>',
        'wallet' => '<rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10.500h18M7 15h3"/>',
        'verifications' => '<path d="M4 9h16M4 15h16M10 4 8 20M16 4l-2 16"/>', 'log_orders' => '<path d="m12 4 9 4.500-9 4.500-9-4.500zM3 13.500 12 18l9-4.500"/>',
        'follower_orders' => '<circle cx="9" cy="8" r="3.200"/><path d="M3.500 20a5.500 5.500 0 0 1 11 0M16 5.200a3.200 3.200 0 0 1 0 6M20.500 20a5.500 5.500 0 0 0-4-5.300"/>',
        'telegram_orders' => '<path d="m12 4 2.400 5 5.600.700-4.100 3.800 1.100 5.500-5-2.700L7 19l1.100-5.500L4 9.700 9.600 9z"/>',
        'play_orders' => '<rect x="3.500" y="4" width="17" height="16" rx="3"/><circle cx="9" cy="9.500" r="1.500"/><path d="m20.500 15-4.500-4.500L6 20"/>',
        'proxy_orders' => '<circle cx="12" cy="12" r="8.500"/><path d="M3.500 12h17M12 3.500c5 5 5 12 0 17M12 3.500c-5 5-5 12 0 17"/>',
    ];
    $cIcon = fn ($n) => new \Illuminate\Support\HtmlString('<svg viewBox="0 0 24 24" aria-hidden="true">' . $cIcons[$n] . '</svg>');
    $cDay  = fn ($at, $f = 'j M Y, H:i') => $at ? \Illuminate\Support\Carbon::parse($at)->format($f) : '—';
    $cFace = mb_strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/u', trim((string) $u['name']), -1, PREG_SPLIT_NO_EMPTY), 0, 2)))) ?: '?';
    $cFirst = \Illuminate\Support\Str::before(trim((string) $u['name']), ' ') ?: __('customer');
    // After a mistake in a form, that form opens again with the words still in it.
    $cOpen = $errors->any() ? (string) old('_sheet') : '';
    $cAll  = array_sum($counts);
@endphp

@section('header')
    <a href="{{ route('admin.customers.index') }}" class="cs-back">{{ $cIcon('back') }}{{ __('All customers') }}</a>
@endsection

@section('content')
<style>
.cs,.cs-back,.cs-sheet{color:var(--ad-i);font-size:13px;line-height:1.45}
.cs *,.cs-sheet *{box-sizing:border-box}
:is(.cs,.cs-sheet) a{text-decoration:none}
:is(.cs,.cs-back,.cs-sheet) svg{width:18px!important;height:18px!important;min-width:18px;flex:none;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
:is(.cs,.cs-sheet) button{font:inherit;color:inherit;cursor:pointer;-webkit-tap-highlight-color:transparent}
:is(.cs,.cs-sheet) :is(a,button):focus-visible,.cs-back:focus-visible{outline:2px solid var(--ad-o);outline-offset:2px}
.cs-back{display:inline-flex;align-items:center;gap:5px;min-height:36px;margin-left:-5px;padding-right:8px;color:var(--ad-m);font-weight:600;text-decoration:none}
.cs-back:hover{color:var(--ad-od)}
.cs{display:grid;grid-template-columns:minmax(0,1fr);gap:16px;margin-top:-8px}
.cs-in{animation:cs-in .45s var(--ad-ease) both;animation-delay:calc(var(--n,0)*60ms)}
@keyframes cs-in{from{opacity:0;translate:0 12px}}
/* who */
.cs-top{position:relative;isolation:isolate;overflow:hidden;display:grid;grid-template-columns:minmax(0,1fr) auto;gap:24px 30px;padding:28px 30px;border-radius:28px;background:var(--ad-night);color:#fff}
.cs-top::before,.cs-top::after{content:"";position:absolute;z-index:-1;border-radius:50%;background:#d24417}
.cs-top::before{width:420px;height:420px;right:-150px;top:-190px}
.cs-top::after{width:170px;height:170px;right:250px;bottom:-118px;opacity:.28}
.cs-id{display:flex;align-items:center;gap:17px;min-width:0}
.cs-face{display:grid;place-items:center;width:72px;height:72px;flex:none;border-radius:24px;background:#fae8e0;color:#a83410;font-size:24px;font-weight:800;letter-spacing:-.04em}
.is-off .cs-face{filter:grayscale(1)}
.cs-id>div{min-width:0}
.cs-id h2{margin:0 0 5px;font-size:25px;font-weight:800;letter-spacing:-.045em;line-height:1.15;overflow-wrap:anywhere}
.cs-copy{display:inline-flex!important;align-items:center;gap:7px;max-width:100%;min-height:32px;margin-right:14px;padding:0;border:0;background:none;color:#fff!important;font-size:13px!important;font-weight:500!important;opacity:.88}
.cs-copy:hover{opacity:1}
.cs-copy span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.cs-copy svg{width:15px!important;height:15px!important;min-width:15px;opacity:.75}
.cs-bal{text-align:right;align-self:center;padding-right:6px}
.cs-bal small{font-size:12.5px;font-weight:600}
.cs-bal b{display:block;font-size:clamp(28px,3.300vw,38px);font-weight:800;letter-spacing:-.05em;line-height:1.1;margin-top:2px}
.cs-acts{grid-column:1/-1;display:flex;flex-wrap:wrap;gap:9px}
.cs-acts form{margin:0}
.cs-act{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:44px;padding:0 18px 0 14px;border:0;border-radius:99px;background:rgba(255,255,255,.14);color:#fff!important;font-weight:700!important;transition:background .2s,scale .15s}
.cs-act:hover{background:rgba(255,255,255,.24)}.cs-act:active{scale:.96}
.cs-act.is-main{background:#fff;color:#a83410!important}.cs-act.is-main:hover{background:#fae8e0}
/* notices */
.cs-say{display:flex;align-items:flex-start;gap:11px;padding:14px 17px;border-radius:18px;background:var(--ad-warnt);color:var(--ad-warn);font-weight:600}
.cs-say.is-bad{background:var(--ad-ot);color:var(--ad-od)}
.cs-say small{display:block;font-size:12.5px;font-weight:500;overflow-wrap:anywhere}
/* facts */
.cs-facts{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.cs-fact{display:flex;align-items:center;gap:13px;min-width:0;padding:16px;border:1px solid var(--ad-l);border-radius:22px;background:var(--ad-s)}
.cs-fact i,.cs-ic{display:grid;place-items:center;width:42px;height:42px;flex:none;border-radius:14px;background:var(--fb,var(--ad-ot));color:var(--fc,var(--ad-od))}
.cs-fact div{min-width:0}
.cs-fact small{display:block;color:var(--ad-m);font-size:12px;font-weight:500}
.cs-fact b{display:block;font-size:17px;font-weight:800;letter-spacing:-.035em;line-height:1.25;overflow-wrap:anywhere}
.cs-g{--fb:var(--ad-okt);--fc:var(--ad-ok)}.cs-y{--fb:var(--ad-warnt);--fc:var(--ad-warn)}.cs-n{--fb:var(--ad-peach);--fc:var(--ad-brown)}
/* cards */
.cs-cols{display:grid;grid-template-columns:minmax(0,1fr) 350px;gap:16px;align-items:start}
.cs-side{display:grid;grid-template-columns:minmax(0,1fr);gap:16px}
.cs-card{padding:20px;border:1px solid var(--ad-l);border-radius:24px;background:var(--ad-s);min-width:0}
.cs-h{display:flex;align-items:center;justify-content:space-between;gap:10px;min-height:36px;margin-bottom:8px}
.cs-h h3{margin:0;font-size:15px;font-weight:700;letter-spacing:-.025em}
.cs-link{display:inline-flex;align-items:center;gap:6px;min-height:36px;padding:0 13px 0 10px;border:0;border-radius:99px;background:var(--ad-ot);color:var(--ad-od)!important;font-size:12.5px!important;font-weight:700!important}
.cs-link svg{width:15px!important;height:15px!important;min-width:15px}
.cs-tabs{display:flex;gap:2px;padding:3px;border-radius:99px;background:var(--ad-f);width:max-content;max-width:100%}
.cs-tabs button{min-height:38px;padding:0 18px;border:0;border-radius:99px;background:none;color:var(--ad-m);font-weight:650;transition:background .2s,color .2s}
.cs-tabs button[aria-selected=true]{background:var(--ad-s);color:var(--ad-od);box-shadow:0 1px 4px rgba(20,10,5,.12)}
.dark .cs-tabs button[aria-selected=true]{background:var(--ad-ot)}
.cs-chips{display:flex;flex-wrap:wrap;gap:6px;margin:14px 0 4px}
.cs-chips span{padding:5px 11px;border-radius:99px;background:var(--ad-f);color:var(--ad-m);font-size:12px}
.cs-chips b{color:var(--ad-i)}
.cs-row{display:flex;align-items:center;gap:13px;min-height:64px;padding:10px 0;border-top:1px solid var(--ad-l);color:inherit!important}
.cs-row:first-child{border-top:0}
.cs-list{margin-top:8px}
.cs-t{flex:1;min-width:0}
.cs-t b{display:block;font-size:13.5px;font-weight:650;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
a.cs-row:hover .cs-t b{color:var(--ad-od)}
.cs-t small{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;overflow-wrap:anywhere;color:var(--ad-m);font-size:12px}
.cs-r{flex:none;text-align:right}
.cs-r b{display:block;font-size:13.5px;font-weight:700}
.cs-r b.is-in{color:var(--ad-ok)}
.cs-tag{display:inline-block;margin-top:2px;padding:2px 9px;border-radius:99px;font-size:11px;font-weight:650;background:var(--ad-f);color:var(--ad-m)}
.cs-tag.is-ok{background:var(--ad-okt);color:var(--ad-ok)}.cs-tag.is-wait{background:var(--ad-warnt);color:var(--ad-warn)}
.cs-none{padding:44px 16px;text-align:center;color:var(--ad-m)}
.cs-dl{margin:0}
.cs-dl div{display:flex;align-items:baseline;justify-content:space-between;gap:16px;padding:10px 0;border-top:1px solid var(--ad-l)}
.cs-dl div:first-child{border-top:0}
.cs-dl dt{color:var(--ad-m);flex:none}
.cs-dl dd{margin:0;min-width:0;text-align:right;font-weight:650;overflow-wrap:anywhere}
.cs-dl a{color:var(--ad-od)}
.cs-do{display:flex;align-items:center;gap:13px;width:100%;min-height:60px;padding:9px 0;border:0;border-top:1px solid var(--ad-l);background:none;text-align:left}
.cs-do:first-of-type{border-top:0}
.cs-do>svg:last-child{color:var(--ad-m);transition:translate .2s}.cs-do:hover>svg:last-child{translate:3px 0}
.cs-do span:nth-child(2){flex:1;min-width:0}
.cs-do b{display:block;font-size:13.5px;font-weight:650}.cs-do small{display:block;color:var(--ad-m);font-size:12px}
/* sheets */
.cs-sheet{width:min(440px,calc(100vw - 32px));max-width:none;max-height:min(760px,calc(100dvh - 48px));margin:auto;padding:0;border:0;border-radius:28px;background:var(--ad-s);overflow:hidden;box-shadow:0 30px 80px -20px rgba(20,8,2,.5)}
.cs-sheet.is-wide{width:min(660px,calc(100vw - 32px))}
.cs-sheet::backdrop{background:rgba(26,13,7,.5);animation:cs-fade .25s both}
.cs-sheet[open]{display:flex;flex-direction:column;animation:cs-up .3s var(--ad-ease) both}
@keyframes cs-up{from{opacity:0;translate:0 26px;scale:.98}}@keyframes cs-fade{from{opacity:0}}
.cs-sheet form{display:flex;flex-direction:column;min-height:0;margin:0}
.cs-sh{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:22px 16px 6px 24px;flex:none}
.cs-sh h3{margin:0;font-size:19px;font-weight:800;letter-spacing:-.035em}
.cs-sh p{margin:3px 0 0;color:var(--ad-m)}
.cs-x{display:grid;place-items:center;width:42px;height:42px;margin-top:-8px;border:0;border-radius:99px;background:none;flex:none}.cs-x:hover{background:var(--ad-f)}
.cs-sb{padding:12px 24px 8px;overflow-y:auto;overscroll-behavior:contain;min-height:0}
.cs-sf{padding:12px 24px calc(22px + env(safe-area-inset-bottom));flex:none}
.cs-go{display:flex;align-items:center;justify-content:center;width:100%;min-height:52px;border:0;border-radius:99px;background:#d24417;color:#fff!important;font-size:14.5px!important;font-weight:700!important;transition:background .2s,scale .15s,opacity .2s}
.cs-go:hover{background:#b5390f}.cs-go:active{scale:.98}.cs-go:disabled{opacity:.5;pointer-events:none}
.cs-go.is-ok{background:#177245}.cs-go.is-ok:hover{background:#115c37}
.cs-two{display:grid;grid-template-columns:1fr 1fr;gap:3px;padding:3px;margin-bottom:18px;border-radius:99px;background:var(--ad-f)}
.cs-two label{position:relative;display:flex;align-items:center;justify-content:center;gap:7px;min-height:44px;border-radius:99px;color:var(--ad-m);font-weight:700;cursor:pointer;transition:background .2s,color .2s}
.cs-two input,.cs-sw input{position:absolute;opacity:0;width:1px;height:1px}
.cs-two label:has(:checked){background:var(--ad-s);color:var(--ad-ok);box-shadow:0 1px 5px rgba(20,10,5,.13)}
.cs-two label:last-child:has(:checked){color:var(--ad-od)}
.dark .cs-two label:has(:checked){background:#34343a}
.cs-two label:has(:focus-visible),.cs-sw:has(:focus-visible){outline:2px solid var(--ad-o);outline-offset:2px}
.cs-amt{display:flex;align-items:center;justify-content:center;gap:2px;margin:4px 0 12px;font-size:40px;font-weight:800;letter-spacing:-.05em}
.cs-amt input{width:4ch;max-width:260px;min-width:2ch;padding:0!important;border:0!important;background:none!important;box-shadow:none!important;outline:0!important;color:var(--ad-i);font:inherit;letter-spacing:inherit;text-align:left}
.cs-amt input::placeholder{color:var(--ad-m);opacity:.5}
.cs-quick{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:7px;margin-bottom:14px}
.cs-quick button{min-height:42px;padding:0 2px;border:1px solid var(--ad-l);border-radius:14px;background:none;font-weight:650;font-size:12.5px;transition:border-color .2s}
.cs-quick button:hover{border-color:var(--ad-o);color:var(--ad-od)}
.cs-new{display:flex;justify-content:space-between;gap:12px;margin-bottom:16px;padding:13px 16px;border-radius:16px;background:var(--ad-peach);color:var(--ad-brown);font-weight:600}
.cs-new.is-bad{background:var(--ad-ot);color:var(--ad-od)}
.cs-new b{font-weight:800}
.cs-f{display:block;margin-bottom:14px;min-width:0}
.cs-f>span{display:block;margin-bottom:6px;font-size:12.5px;font-weight:600}
.cs-f :is(input:not([type=checkbox]),select,textarea){display:block;width:100%;height:48px;padding:0 15px;border:1px solid var(--ad-l)!important;border-radius:15px;background:var(--ad-s)!important;color:var(--ad-i);font-size:16px;box-shadow:none!important;outline:0!important;transition:border-color .2s}
.dark .cs-sheet{color-scheme:dark}
.cs-f textarea{height:auto!important;min-height:92px;padding:12px 15px!important;resize:vertical}
.cs-f input[type=datetime-local]{-webkit-appearance:none;appearance:none;min-width:0;text-align:left}
.cs-f :is(input,select,textarea):focus{border-color:var(--ad-o)!important}
.cs-f small{display:block;margin-top:5px;color:var(--ad-m);font-size:12px}
.cs-f small.is-bad,.cs-bad{color:var(--ad-od);font-weight:600}
.cs-bad{margin:0 0 12px}
.cs-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 14px}
.cs-sub{grid-column:1/-1;margin:8px 0 12px;padding-top:16px;border-top:1px solid var(--ad-l);font-size:13.5px;font-weight:700}
.cs-sub small{display:block;color:var(--ad-m);font-size:12px;font-weight:500}
.cs-sw{position:relative;display:flex;align-items:center;justify-content:space-between;gap:12px;min-height:48px;margin-bottom:14px;padding:0 14px;border:1px solid var(--ad-l);border-radius:15px;font-weight:600;cursor:pointer}
.cs-sw i{position:relative;width:42px;height:25px;flex:none;border-radius:99px;background:var(--ad-l);transition:background .2s}
.cs-sw i::after{content:"";position:absolute;left:3px;top:3px;width:19px;height:19px;border-radius:50%;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.25);transition:translate .2s var(--ad-ease)}
.cs-sw input:checked+i{background:#177245}.cs-sw input:checked+i::after{translate:17px 0}
.cs-toast{position:fixed;left:50%;bottom:calc(26px + var(--ad-bar,0px) + env(safe-area-inset-bottom));translate:-50% 0;z-index:90;padding:12px 20px;border-radius:99px;background:#241712;color:#fff;font-weight:600;animation:cs-fade .2s both}
@media(max-width:1179px){.cs-cols{grid-template-columns:minmax(0,1fr)}.cs-side{grid-template-columns:repeat(2,minmax(0,1fr));align-items:start}.cs-facts{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:699px){
.cs,.cs-side{gap:12px}.cs-side{grid-template-columns:minmax(0,1fr)}
.cs-top{grid-template-columns:minmax(0,1fr);gap:20px;padding:22px 20px 20px;border-radius:26px}.cs-top::before{width:250px;height:250px;right:-120px;top:-110px}.cs-top::after{right:40px;width:130px;height:130px;bottom:-92px}
.cs-face{width:58px;height:58px;border-radius:20px;font-size:19px}.cs-id{gap:14px;align-items:flex-start}.cs-id h2{font-size:20px;padding-right:44px}.cs-copy{display:flex!important;margin:0}
.cs-bal{text-align:left}.cs-bal b{font-size:35px}
.cs-acts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}.cs-act{width:100%;padding:0 10px;min-height:48px}.cs-acts form:last-child{grid-column:1/-1}
.cs-facts{gap:10px}.cs-fact{display:block;padding:14px;border-radius:20px}.cs-fact i{width:36px;height:36px;border-radius:12px;margin-bottom:10px}.cs-fact b{font-size:16px}
.cs-card{padding:16px;border-radius:22px}.cs-tabs{width:100%}.cs-tabs button{flex:1}
.cs-sheet,.cs-sheet.is-wide{width:100%;margin:auto 0 0;max-height:calc(var(--vh,100dvh) - 24px);border-radius:28px 28px 0 0;bottom:var(--kb,0px)}.cs-sheet[open]{animation-name:cs-rise}
.cs-sh{padding:20px 12px 4px 20px}.cs-sb{padding:12px 20px 6px}.cs-sf{padding:10px 20px calc(18px + env(safe-area-inset-bottom))}}
@keyframes cs-rise{from{translate:0 100%}}
@media(max-width:419px){.cs-grid{grid-template-columns:minmax(0,1fr)}}
@media(prefers-reduced-motion:reduce){.cs *,.cs-in,.cs-sheet,.cs-sheet::backdrop{animation:none!important;transition:none!important}}
</style>

<div class="cs">
    @if (session('error'))<div class="cs-say is-bad" role="alert">{{ $cIcon('ban') }}<span>{{ session('error') }}</span></div>@endif

    {{-- ───────── Who ───────── --}}
    <section class="cs-top cs-in {{ $u['suspended'] ? 'is-off' : '' }}">
        <div class="cs-id">
            <span class="cs-face" aria-hidden="true">{{ $cFace }}</span>
            <div>
                <h2>{{ $u['name'] }}</h2>
                <button type="button" class="cs-copy" data-copy="{{ $u['email'] }}" title="{{ __('Copy email') }}"><span>{{ $u['email'] }}</span>{{ $cIcon('copy') }}</button>
                @if ($u['phone'])<button type="button" class="cs-copy" data-copy="{{ $u['phone'] }}" title="{{ __('Copy phone number') }}"><span>{{ $u['phone'] }}</span>{{ $cIcon('copy') }}</button>@endif
            </div>
        </div>
        <div class="cs-bal"><small>{{ __('Wallet balance') }}</small><b>{{ $u['balance']['formatted'] }}</b></div>
        <div class="cs-acts">
            <button type="button" class="cs-act is-main" data-money="credit">{{ $cIcon('plus') }}{{ __('Add money') }}</button>
            <button type="button" class="cs-act" data-money="debit">{{ $cIcon('minus') }}{{ __('Remove money') }}</button>
            @unless ($u['suspended'])
                <form method="POST" action="{{ route('admin.customers.login-as', $u['id']) }}">@csrf
                    <button type="submit" class="cs-act" data-ask="{{ __('Open the store as :name? You can return to admin from the bar at the top.', ['name' => $cFirst]) }}">{{ $cIcon('eye') }}{{ __('Log in as :name', ['name' => \Illuminate\Support\Str::limit($cFirst, 16)]) }}</button>
                </form>
            @endunless
        </div>
    </section>

    @if ($u['suspended'])
        <div class="cs-say">{{ $cIcon('ban') }}<span>{{ __('Suspended since :day', ['day' => $cDay($u['suspended'], 'j M Y')]) }}<small>{{ $u['suspended_reason'] ?: __('No reason was written.') }}</small></span></div>
    @endif

    {{-- ───────── Numbers ───────── --}}
    <div class="cs-facts">
        <div class="cs-fact cs-in" style="--n:1"><i>{{ $cIcon('cash') }}</i><div><small>{{ __('Spent') }}</small><b>{{ $u['spent']['formatted'] }}</b></div></div>
        <div class="cs-fact cs-g cs-in" style="--n:2"><i>{{ $cIcon('wallet') }}</i><div><small>{{ __('Paid into wallet') }}</small><b>{{ $u['added']['formatted'] }}</b></div></div>
        <div class="cs-fact cs-n cs-in" style="--n:3"><i>{{ $cIcon('bag') }}</i><div><small>{{ __('Orders') }}</small><b>{{ number_format($cAll) }}</b></div></div>
        <div class="cs-fact cs-y cs-in" style="--n:4"><i>{{ $cIcon('gift') }}</i><div><small>{{ __('Friends invited') }}</small><b>{{ number_format($u['referred']) }}</b></div></div>
    </div>

    <div class="cs-cols">
        {{-- ───────── Activity ───────── --}}
        <section class="cs-card cs-in" style="--n:4">
            <div class="cs-tabs" role="tablist">
                <button type="button" role="tab" id="cs-t1" aria-controls="cs-p1" aria-selected="true">{{ __('Wallet') }}</button>
                <button type="button" role="tab" id="cs-t2" aria-controls="cs-p2" aria-selected="false" tabindex="-1">{{ __('Orders') }}</button>
            </div>

            <div id="cs-p1" role="tabpanel" aria-labelledby="cs-t1">
                <div class="cs-list">
                    @forelse ($ledger as $t)
                        <div class="cs-row">
                            <span class="cs-ic {{ $t['credit'] ? 'cs-g' : 'cs-n' }}">{{ $cIcon($t['credit'] ? 'plus' : 'minus') }}</span>
                            <span class="cs-t"><b>{{ $t['type'] }}</b><small>{{ $cDay($t['at']) }}{{ $t['note'] ? ' · ' . $t['note'] : '' }}</small></span>
                            <span class="cs-r"><b class="{{ $t['credit'] && $t['settled'] ? 'is-in' : '' }}">{{ $t['amount'] }}</b>@unless ($t['settled'])<span class="cs-tag is-wait">{{ $t['status'] }}</span>@endunless</span>
                        </div>
                    @empty
                        <p class="cs-none">{{ __('No money has moved in this wallet yet.') }}</p>
                    @endforelse
                </div>
            </div>

            <div id="cs-p2" role="tabpanel" aria-labelledby="cs-t2" hidden>
                @if ($cAll)
                    <div class="cs-chips">@foreach ($counts as $shop => $n)@if ($n)<span>{{ $shop }} <b>{{ number_format($n) }}</b></span>@endif @endforeach</div>
                @endif
                <div class="cs-list">
                    @forelse ($orders as $o)
                        <{{ $o['url'] ? 'a' : 'div' }} class="cs-row" @if ($o['url']) href="{{ $o['url'] }}" @endif>
                            <span class="cs-ic">{{ $cIcon($o['shop']) }}</span>
                            <span class="cs-t"><b>{{ $o['title'] }}</b><small>{{ $cDay($o['at']) }}</small></span>
                            <span class="cs-r"><b>{{ $o['amount'] }}</b><span class="cs-tag is-{{ $o['tone'] }}">{{ $o['status'] }}</span></span>
                        </{{ $o['url'] ? 'a' : 'div' }}>
                    @empty
                        <p class="cs-none">{{ __(':name has not bought anything yet.', ['name' => $cFirst]) }}</p>
                    @endforelse
                </div>
            </div>
        </section>

        <div class="cs-side">
            {{-- ───────── Details ───────── --}}
            <section class="cs-card cs-in" style="--n:5">
                <div class="cs-h"><h3>{{ __('Details') }}</h3><button type="button" class="cs-link" data-open="cs-edit">{{ $cIcon('edit') }}{{ __('Edit') }}</button></div>
                <dl class="cs-dl">
                    <div><dt>{{ __('Customer ID') }}</dt><dd>{{ $u['id'] }}</dd></div>
                    <div><dt>{{ __('Joined') }}</dt><dd>{{ $cDay($u['joined'], 'j M Y') }}</dd></div>
                    <div><dt>{{ __('Email') }}</dt><dd><span class="cs-tag {{ $u['verified'] ? 'is-ok' : 'is-wait' }}">{{ $u['verified'] ? __('Verified') : __('Not verified') }}</span></dd></div>
                    <div><dt>{{ __('Bank account') }}</dt><dd>@if ($u['va_number']){{ $u['va_number'] }}<br><span style="font-weight:500;color:var(--ad-m)">{{ implode(', ', array_filter([$u['va_bank'], $u['va_name']])) }}</span>@else — @endif</dd></div>
                    <div><dt>{{ __('Referral code') }}</dt><dd>{{ $u['ref_code'] ?: '—' }}</dd></div>
                    <div><dt>{{ __('Invited by') }}</dt><dd>@if ($u['referrer'])<a href="{{ route('admin.customers.show', $u['referrer']->id) }}">{{ $u['referrer']->name }}</a>@else — @endif</dd></div>
                    <div><dt>{{ __('Earned from invites') }}</dt><dd>{{ $u['earned']['formatted'] }}</dd></div>
                </dl>
            </section>

            {{-- ───────── Account ───────── --}}
            <section class="cs-card cs-in" style="--n:6">
                <div class="cs-h" style="margin-bottom:0"><h3>{{ __('Account') }}</h3></div>
                <button type="button" class="cs-do" data-open="cs-pass"><span class="cs-ic cs-n">{{ $cIcon('key') }}</span><span><b>{{ __('New password') }}</b><small>{{ __('If they cannot log in') }}</small></span>{{ $cIcon('go') }}</button>
                @if ($u['suspended'])
                    <button type="button" class="cs-do" data-open="cs-ban"><span class="cs-ic cs-g">{{ $cIcon('tick') }}</span><span><b>{{ __('Let them back in') }}</b><small>{{ __('End the suspension') }}</small></span>{{ $cIcon('go') }}</button>
                @else
                    <button type="button" class="cs-do" data-open="cs-ban"><span class="cs-ic">{{ $cIcon('ban') }}</span><span><b>{{ __('Suspend') }}</b><small>{{ __('Stop them from using the site') }}</small></span>{{ $cIcon('go') }}</button>
                @endif
            </section>
        </div>
    </div>
</div>

{{-- ═════════ Money ═════════ --}}
<dialog class="cs-sheet" id="cs-money" aria-labelledby="cs-money-h">
    <form method="POST" action="{{ route('admin.customers.adjust', $u['id']) }}">
        @csrf
        <input type="hidden" name="_sheet" value="cs-money"><input type="hidden" name="once" value="{{ $once }}">
        <div class="cs-sh"><div><h3 id="cs-money-h">{{ __('Change balance') }}</h3><p>{{ $u['name'] }}</p></div><button type="button" class="cs-x" data-close aria-label="{{ __('Close') }}">{{ $cIcon('x') }}</button></div>
        <div class="cs-sb">
            <div class="cs-two">
                <label><input type="radio" name="direction" value="credit" @checked(old('direction', 'credit') !== 'debit')>{{ $cIcon('plus') }}{{ __('Add') }}</label>
                <label><input type="radio" name="direction" value="debit" @checked(old('direction') === 'debit')>{{ $cIcon('minus') }}{{ __('Remove') }}</label>
            </div>
            <label class="cs-amt">{{ $symbol }}<input id="cs-amount" name="amount" inputmode="decimal" autocomplete="off" maxlength="12" placeholder="0" value="{{ $cOpen === 'cs-money' ? old('amount') : '' }}" aria-label="{{ __('Amount') }}"></label>
            <div class="cs-quick">@foreach ([500, 1000, 5000, 10000] as $n)<button type="button" data-n="{{ $n }}">{{ $symbol }}{{ number_format($n) }}</button>@endforeach</div>
            <div class="cs-new" id="cs-new" aria-live="polite"><span>{{ __('New balance') }}</span><b>{{ $u['balance']['formatted'] }}</b></div>
            @if ($cOpen === 'cs-money')<p class="cs-bad" role="alert">{{ $errors->first() }}</p>@endif
            <label class="cs-f"><span>{{ __('Reason') }}</span><input name="note" maxlength="200" value="{{ $cOpen === 'cs-money' ? old('note') : '' }}" placeholder="{{ __('For example: refund for order') }}"><small>{{ __('The customer can see this in their transactions.') }}</small></label>
        </div>
        <div class="cs-sf"><button type="submit" class="cs-go" id="cs-apply" disabled>{{ __('Type an amount') }}</button></div>
    </form>
</dialog>

{{-- ═════════ Edit ═════════ --}}
@php
    $cVal = fn ($k, $v) => $cOpen === 'cs-edit' ? old($k) : $v;
    $cSpent = number_format($u['raw_spent'], 2, '.', ''); $cEarn = number_format($u['raw_earned'], 2, '.', '');
    $cBalNow = number_format($u['raw_balance'], 2, '.', '');
    // Keep a new wallet number the admin typed. If they did not touch it, always show the balance as it is now.
    $cBal = $cOpen === 'cs-edit' && old('wallet_balance') !== null && abs((float) old('wallet_balance') - (float) old('was_balance')) >= 0.01 ? old('wallet_balance') : $cBalNow;
    $cParts = [
        ['', '', [['name', __('Name'), 'text', $u['name'], 255, ''], ['email', __('Email'), 'email', $u['email'], 255, ''], ['phone', __('Phone'), 'tel', $u['phone'], 32, '']]],
        [__('Invites'), '', [['ref_code', __('Referral code'), 'text', $u['ref_code'], 12, ''], ['referred_by', __('Invited by'), 'number', $u['referred_by'], 0, __('The customer ID of the person who invited them')]]],
        [__('Bank account for top-ups'), __('Change this only if it is wrong. Payments use it to find the customer.'), [['va_account_number', __('Account number'), 'text', $u['va_number'], 20, ''], ['va_bank_name', __('Bank'), 'text', $u['va_bank'], 60, ''], ['va_account_name', __('Account name'), 'text', $u['va_name'], 255, '']]],
[__('Money'), __('Changing the wallet writes a line in their transactions, which they can see.'), [['wallet_balance', __('Wallet balance'), 'number', $cBal, 0, ''], ['total_spent', __('Total spent'), 'number', $cSpent, 0, ''], ['affiliate_earned', __('Earned from invites'), 'number', $cEarn, 0, '']]],
    ];
@endphp
<dialog class="cs-sheet is-wide" id="cs-edit" aria-labelledby="cs-edit-h">
    <form method="POST" action="{{ route('admin.customers.profile', $u['id']) }}">
        @csrf
        @method('PUT')
        <input type="hidden" name="_sheet" value="cs-edit"><input type="hidden" name="was_balance" value="{{ $cBalNow }}"><input type="hidden" name="was_spent" value="{{ $cVal('was_spent', $cSpent) }}"><input type="hidden" name="was_earned" value="{{ $cVal('was_earned', $cEarn) }}">
        <div class="cs-sh"><div><h3 id="cs-edit-h">{{ __('Edit details') }}</h3></div><button type="button" class="cs-x" data-close aria-label="{{ __('Close') }}">{{ $cIcon('x') }}</button></div>
        <div class="cs-sb"><div class="cs-grid">
            @foreach ($cParts as [$pTitle, $pHint, $pFields])
                @if ($pTitle)<div class="cs-sub">{{ $pTitle }}@if ($pHint)<small>{{ $pHint }}</small>@endif</div>@endif
                @foreach ($pFields as [$fName, $fLabel, $fType, $fValue, $fMax, $fHint])
                    <label class="cs-f"><span>{{ $fLabel }}</span>
                        <input name="{{ $fName }}" type="{{ $fType }}" value="{{ $fName === 'wallet_balance' ? $fValue : $cVal($fName, $fValue) }}" autocomplete="off" @if ($fType === 'number') step="any" min="0" @endif @if ($fMax) maxlength="{{ $fMax }}" @endif @if (in_array($fName, ['name', 'email'], true)) required @endif>
                        @if ($cOpen === 'cs-edit' && $errors->has($fName))<small class="is-bad" role="alert">{{ $errors->first($fName) }}</small>@elseif ($fHint)<small>{{ $fHint }}</small>@endif
                    </label>
                @endforeach
                @if ($loop->first)
                    <div class="cs-f"><span>&nbsp;</span><label class="cs-sw" style="margin:0">{{ __('Email verified') }}<input type="checkbox" name="verified" value="1" @checked($cVal('verified', $u['verified']))><i></i></label></div>
                @elseif ($loop->index === 1)
                    <label class="cs-sw" style="grid-column:1/-1">{{ __('Invite reward already paid') }}<input type="checkbox" name="referral_paid" value="1" @checked($cVal('referral_paid', $u['referral_paid']))><i></i></label>
                @endif
            @endforeach

            {{-- Every other column in the users table --}}
            @if ($more)<div class="cs-sub">{{ __('Everything else') }}</div>@endif
            @foreach ($more as $k => $c)
                @php $mVal = $cOpen === 'cs-edit' ? old("x.$k") : $c['value']; $mBad = $cOpen === 'cs-edit' && $errors->has("x.$k"); @endphp
                <input type="hidden" name="was[{{ $k }}]" value="{{ $cOpen === 'cs-edit' ? old("was.$k") : $c['value'] }}">
                @if ($c['kind'] === 'switch')
                    <div class="cs-f"><span>&nbsp;</span><input type="hidden" name="x[{{ $k }}]" value="0"><label class="cs-sw" style="margin:0">{{ $c['label'] }}<input type="checkbox" name="x[{{ $k }}]" value="1" @checked($mVal)><i></i></label></div>
                @else
                    <label class="cs-f" @if ($c['kind'] === 'long') style="grid-column:1/-1" @endif><span>{{ $c['label'] }}</span>
                        @if ($c['kind'] === 'long')<textarea name="x[{{ $k }}]" rows="3">{{ $mVal }}</textarea>
                        @elseif ($c['kind'] === 'pick')<select name="x[{{ $k }}]">@if ($c['empty'])<option value="">{{ __('None') }}</option>@endif @foreach ($c['options'] as $opt)<option value="{{ $opt }}" @selected((string) $mVal === $opt)>{{ \Illuminate\Support\Str::headline($opt) }}</option>@endforeach</select>
                        @else<input name="x[{{ $k }}]" type="{{ ['whole' => 'number', 'number' => 'number', 'time' => 'datetime-local', 'date' => 'date'][$c['kind']] ?? 'text' }}" value="{{ $mVal }}" autocomplete="off" @if ($c['kind'] === 'number') step="any" @endif @if ($c['max']) maxlength="{{ $c['max'] }}" @endif>@endif
                        @if ($mBad)<small class="is-bad" role="alert">{{ $errors->first("x.$k") }}</small>@endif
                    </label>
                @endif
            @endforeach
        </div></div>
        <div class="cs-sf"><button type="submit" class="cs-go">{{ __('Save changes') }}</button></div>
    </form>
</dialog>

{{-- ═════════ Password ═════════ --}}
<dialog class="cs-sheet" id="cs-pass" aria-labelledby="cs-pass-h">
    <form method="POST" action="{{ route('admin.customers.password', $u['id']) }}">
        @csrf
        <input type="hidden" name="_sheet" value="cs-pass"><input type="hidden" name="password_confirmation" id="cs-pw2">
        <div class="cs-sh"><div><h3 id="cs-pass-h">{{ __('New password') }}</h3><p>{{ __('For :name. Their old password stops working.', ['name' => $cFirst]) }}</p></div><button type="button" class="cs-x" data-close aria-label="{{ __('Close') }}">{{ $cIcon('x') }}</button></div>
        <div class="cs-sb">
            <label class="cs-f"><span>{{ __('Password') }}</span><input id="cs-pw" name="password" type="text" minlength="8" maxlength="72" required autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false">
                @if ($cOpen === 'cs-pass')<small class="is-bad" role="alert">{{ $errors->first() }}</small>@else<small>{{ __('At least 8 characters. Copy it before you save, because it is not shown again.') }}</small>@endif</label>
            <div class="cs-quick" style="grid-template-columns:1fr 1fr"><button type="button" id="cs-make">{{ __('Make a strong one') }}</button><button type="button" id="cs-pwcopy">{{ __('Copy') }}</button></div>
        </div>
        <div class="cs-sf"><button type="submit" class="cs-go">{{ __('Set this password') }}</button></div>
    </form>
</dialog>

{{-- ═════════ Suspend ═════════ --}}
<dialog class="cs-sheet" id="cs-ban" aria-labelledby="cs-ban-h">
    <form method="POST" action="{{ route('admin.customers.suspend', $u['id']) }}">
        @csrf
        <input type="hidden" name="_sheet" value="cs-ban"><input type="hidden" name="action" value="{{ $u['suspended'] ? 'unsuspend' : 'suspend' }}">
        <div class="cs-sh"><div><h3 id="cs-ban-h">{{ $u['suspended'] ? __('Let :name back in?', ['name' => $cFirst]) : __('Suspend :name?', ['name' => $cFirst]) }}</h3><p>{{ $u['suspended'] ? __('They can log in and buy again.') : __('They cannot log in until you let them back in. Their money stays in the wallet.') }}</p></div><button type="button" class="cs-x" data-close aria-label="{{ __('Close') }}">{{ $cIcon('x') }}</button></div>
        <div class="cs-sb">
            @unless ($u['suspended'])<label class="cs-f"><span>{{ __('Reason') }}</span><input name="reason" maxlength="255" placeholder="{{ __('Optional') }}"></label>@endunless
            @if ($cOpen === 'cs-ban')<p class="cs-bad" role="alert">{{ $errors->first() }}</p>@endif
        </div>
        <div class="cs-sf"><button type="submit" class="cs-go {{ $u['suspended'] ? 'is-ok' : '' }}">{{ $u['suspended'] ? __('Let them back in') : __('Suspend') }}</button></div>
    </form>
</dialog>

@push('scripts')
<script>window.CUS = {!! \Illuminate\Support\Js::from(['balance' => $u['balance']['amount'], 'symbol' => $symbol, 'decimals' => $decimals, 'open' => $cOpen]) !!};</script>
@verbatim
<script>
(function () {
    const D = window.CUS, $ = id => document.getElementById(id), all = (q, f) => document.querySelectorAll(q).forEach(f);
    const cash = n => D.symbol + n.toLocaleString('en-US', { minimumFractionDigits: D.decimals, maximumFractionDigits: D.decimals });
    const plain = n => D.symbol + n.toLocaleString('en-US', { maximumFractionDigits: 2 });

    // Sheets
    function open(id) { const s = $(id); if (s && !s.open) { fit(); s.showModal(); } }
    function fit() { const v = window.visualViewport; if (v) { const r = document.documentElement.style; r.setProperty('--vh', v.height + 'px'); r.setProperty('--kb', Math.max(0, innerHeight - v.height - v.offsetTop) + 'px'); } }
    if (window.visualViewport) { visualViewport.addEventListener('resize', fit); visualViewport.addEventListener('scroll', fit); }
    all('[data-open]', b => b.onclick = () => open(b.dataset.open));
    all('.cs-sheet', s => {
        let down = null; s.addEventListener('pointerdown', e => { down = e.target; }); s.addEventListener('click', e => { if (e.target === s && down === s) s.close(); });
        s.querySelector('[data-close]').onclick = () => s.close();
    });

    // One tap, one send
    all('.cs-sheet form, .cs-acts form', f => f.addEventListener('submit', e => {
        const b = f.querySelector('[type=submit]'); if (f.dataset.sent) return e.preventDefault();
        if (b.dataset.ask && !confirm(b.dataset.ask)) return e.preventDefault();
        f.dataset.sent = 1; b.style.opacity = .6; if (b.classList.contains('cs-go')) b.textContent = 'Please wait…';
    }));
    addEventListener('pageshow', e => { if (e.persisted) location.reload(); });

    // Tabs
    const tabs = [$('cs-t1'), $('cs-t2')];
    function pick(t) { tabs.forEach(x => { const on = x === t; x.setAttribute('aria-selected', on); x.tabIndex = on ? 0 : -1; $(x.getAttribute('aria-controls')).hidden = !on; }); }
    tabs.forEach((t, i) => { t.onclick = () => pick(t); t.onkeydown = e => { if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') { const n = tabs[1 - i]; pick(n); n.focus(); } }; });

    // Money: show the result before anything is sent
    const amount = $('cs-amount'), go = $('cs-apply'), box = $('cs-new'), dir = () => document.querySelector('[name=direction]:checked').value;
    function money() {
        let v = amount.value.replace(/[^\d.]/g, ''), p = v.indexOf('.'); if (p > -1) v = v.slice(0, p + 1) + v.slice(p + 1).replace(/\./g, '').slice(0, 2);
        if (v !== amount.value) amount.value = v; amount.style.width = Math.max(2, v.length + .6) + 'ch';
        const n = Math.round(parseFloat(v || 0) * 100) / 100, add = dir() === 'credit', after = Math.round((D.balance + (add ? n : -n)) * 100) / 100, low = after < 0;
        box.classList.toggle('is-bad', low); box.firstElementChild.textContent = low ? 'They only have' : 'New balance'; box.lastElementChild.textContent = cash(low ? D.balance : after);
        go.disabled = !(n > 0) || low; go.classList.toggle('is-ok', add); go.textContent = !(n > 0) ? 'Type an amount' : (add ? 'Add ' : 'Remove ') + plain(n);
    }
    amount.addEventListener('input', money); all('[name=direction]', r => r.addEventListener('change', money));
    all('.cs-quick [data-n]', b => b.onclick = () => { amount.value = b.dataset.n; money(); });
    all('[data-money]', b => b.onclick = () => { document.querySelector('[name=direction][value=' + b.dataset.money + ']').checked = true; money(); open('cs-money'); amount.focus(); });
    money();

    // Password
    const pw = $('cs-pw'), same = () => { $('cs-pw2').value = pw.value; }; pw.addEventListener('input', same); pw.form.addEventListener('submit', same);
    $('cs-make').onclick = () => { const set = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789'; let out = ''; while (out.length < 14) { const n = crypto.getRandomValues(new Uint8Array(1))[0]; if (n < 216) out += set[n % 54]; } pw.value = out; same(); };

    // Copy
    async function copy(text, from) {
        if (!text) return; let ok = true; try { await navigator.clipboard.writeText(text); } catch (e) { ok = false; }
        all('.cs-toast', x => x.remove()); const t = document.createElement('div'); t.className = 'cs-toast'; t.setAttribute('role', 'status'); t.textContent = ok ? 'Copied' : 'Press and hold to copy';
        (from.closest('dialog') || document.querySelector('.cs')).append(t); setTimeout(() => t.remove(), 1800);
    }
    all('[data-copy]', b => b.onclick = () => copy(b.dataset.copy, b)); $('cs-pwcopy').onclick = e => copy(pw.value, e.target);

    if (D.open && $(D.open)) { open(D.open); const e = $(D.open).querySelector('.is-bad'); if (e) e.scrollIntoView({ block: 'center' }); }
})();
</script>
@endverbatim
@endpush
@endsection