@extends('layouts.admin')

@section('title', __('Settings'))

@section('header')
    <div class="st-h">
        <h2>{{ __('Settings') }}</h2>
        <p>{{ __('Prices, payments, shops and how your site looks.') }}</p>
    </div>
@endsection

@php
    // Where each group sits in the menu. A new group that is not listed here still shows, under "More".
    $stMenu = [
        __('Your site') => ['Site', 'Theme', 'Popup', 'Support', 'Access'],
        __('Money')     => ['Currency', 'Payments', 'Wallet', 'Referral'],
        __('Shops')     => ['Pricing', 'Numbers', 'Telegram', 'Followers', 'Playground', 'Proxies'],
        __('Keys')      => ['Gateways'],
    ];
    $stMenu[__('More')] = array_values(array_diff(array_keys($groups), array_merge(...array_values($stMenu))));
    $stMenu = array_filter(array_map(fn ($list) => array_values(array_intersect($list, array_keys($groups))), $stMenu));

    $stAbout = [
        'Site' => __('Your name and the videos that help customers.'), 'Theme' => __('Colours, font and corners.'), 'Popup' => __('A message every visitor sees.'),
        'Support' => __('How customers reach you, and your group.'), 'Access' => __('Open or close parts of the site.'), 'Currency' => __('The money your site uses, and your dollar rate.'),
        'Payments' => __('How customers add money.'), 'Wallet' => __('The smallest and biggest amounts.'), 'Referral' => __('What people earn when they invite others.'),
        'Pricing' => __('Your profit on numbers.'), 'Numbers' => __('Which numbers you sell and the cancel timer.'), 'Telegram' => __('Stars and Premium.'),
        'Followers' => __('Followers, likes and views.'), 'Playground' => __('Pictures, voice and video.'), 'Proxies' => __('Proxies and your profit on them.'), 'Gateways' => __('Private keys. Never send them to anyone.'),
    ];
    $stName = ['Pricing' => __('Numbers profit'), 'Gateways' => __('Private keys'), 'Popup' => __('Announcement'), 'Site' => __('Site name')];
    $stSvg  = [
        'Site' => '<path d="M4 9.500 5.500 5h13L20 9.500M5 12v7.500h14V12M4 9.500a2.700 2.700 0 0 0 5.300 0 2.700 2.700 0 0 0 5.400 0 2.700 2.700 0 0 0 5.300 0"/>',
        'Theme' => '<path d="M12 4a8 8 0 1 0 0 16c1.500 0 2-1 1.500-2.200-.6-1.500.4-2.800 2-2.800H17a3 3 0 0 0 3-3c0-4.400-3.600-8-8-8z"/><path d="M8 11h.1M11 8h.1M15 8.500h.1"/>',
        'Popup' => '<path d="M4 10v4h3l7 4V6l-7 4zM17.500 9.500a4 4 0 0 1 0 5"/>',
        'Support' => '<path d="M5 5h14v10.500h-7L8 19v-3.500H5z"/>',
        'Access' => '<rect x="5" y="11" width="14" height="9" rx="2.500"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'Currency' => '<circle cx="12" cy="12" r="8"/><path d="M9.500 16V8l5 8V8M8 11h8M8 13.500h8"/>',
        'Payments' => '<rect x="3.500" y="6" width="17" height="12.500" rx="2.500"/><path d="M3.500 10.500h17M7 15h3"/>',
        'Wallet' => '<path d="M18 8V5.500H6A2 2 0 0 0 6 9.500h13.500V19H6a2 2 0 0 1-2-2V7.500M16 14.200h.1"/>',
        'Referral' => '<circle cx="9" cy="8.500" r="3.200"/><path d="M3.500 19a5.500 5.500 0 0 1 11 0M18 8v6M15 11h6"/>',
        'Pricing' => '<path d="M4 12.500V5.500A1.500 1.500 0 0 1 5.500 4h7l7.500 7.500a1.500 1.500 0 0 1 0 2.100l-5.900 5.900a1.500 1.500 0 0 1-2.100 0z"/><path d="M8.500 8.500h.1"/>',
        'Numbers' => '<rect x="6.500" y="2.500" width="11" height="19" rx="3"/><path d="M10.500 18h3"/>',
        'Telegram' => '<path d="M21 4 3 11.200l5.800 2.200L18 6.500l-7 8.200V20l3-3.400 3.600 2.600z"/>',
        'Followers' => '<path d="m4 16 5.500-5.500 3.500 3.500L20 7M15 7h5v5"/>',
        'Playground' => '<path d="M11 4l1.800 5.200L18 11l-5.200 1.800L11 18l-1.800-5.200L4 11l5.200-1.800zM18.500 16v4M16.500 18h4"/>',
        'Proxies' => '<rect x="4" y="4.500" width="16" height="6" rx="2"/><rect x="4" y="13.500" width="16" height="6" rx="2"/><path d="M8 7.500h.1M8 16.500h.1"/>',
        'Gateways' => '<circle cx="8.500" cy="15.500" r="4"/><path d="m11.500 12.500 8-8M16 8l2.500 2.500"/>',
        'other' => '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
        'search' => '<circle cx="11" cy="11" r="6.500"/><path d="m20 20-4.200-4.200"/>', 'tick' => '<path d="m5 12.500 4.500 4.500L19 7.500"/>', 'bang' => '<path d="M12 7v6.500M12 17v.1"/>', 'x' => '<path d="m7 7 10 10M17 7 7 17"/>',
        'copy' => '<rect x="9" y="9" width="11" height="11" rx="2.500"/><path d="M5 15H4.500A1.500 1.500 0 0 1 3 13.500v-9A1.500 1.500 0 0 1 4.500 3h9A1.500 1.500 0 0 1 15 4.500V5"/>',
    ];
    $stIcon  = fn ($n) => new \Illuminate\Support\HtmlString('<svg viewBox="0 0 24 24" aria-hidden="true">' . ($stSvg[$n] ?? $stSvg['other']) . '</svg>');
    $stField = fn ($key) => str_replace('.', '__', $key);
    $stBack  = $errors->any();   // the form came back: show what was typed, not what is saved
    $stOpen  = collect($groups)->search(fn ($fields) => collect($fields)->contains(fn ($f) => $errors->has($stField($f['key']))));
    $stFirst = array_values($stMenu)[0][0];
@endphp

@section('content')
<style>
.st-h h2{margin:0;font-size:24px;font-weight:800;letter-spacing:-.04em;line-height:1.2;color:var(--ad-i)}
.st-h p{margin:3px 0 0;font-size:13px;color:var(--ad-m)}
.st{color:var(--ad-i);font-size:13px;line-height:1.5}
.st *{box-sizing:border-box}.st [hidden]{display:none!important}
.st :is(p,h3,h4,dl,dd){margin:0}
.st svg{width:18px!important;height:18px!important;min-width:18px;max-width:none!important;flex:none;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
.st button{font:inherit;color:inherit;cursor:pointer;-webkit-tap-highlight-color:transparent}
.st :is(a,button):focus-visible,.st .st-sw input:focus-visible+i{outline:2px solid var(--ad-o);outline-offset:2px}
@keyframes st-in{from{opacity:0;translate:0 12px}}
@keyframes st-up{from{opacity:0;translate:0 26px}}
@keyframes st-pop{0%{scale:.4;opacity:0}70%{scale:1.120}}
.st-say{display:flex;align-items:center;gap:11px;margin-bottom:16px;padding:13px 16px;border-radius:18px;font-weight:650;animation:st-in .4s var(--ad-ease) both}
.st-say.is-ok{background:var(--ad-okt);color:var(--ad-ok)}.st-say.is-bad{background:var(--ad-ot);color:var(--ad-od)}
.st-say i{display:grid;place-items:center;width:28px;height:28px;flex:none;border-radius:50%;background:currentColor;animation:st-pop .5s .15s var(--ad-ease) both}
.st-say i svg{width:15px!important;height:15px!important;min-width:15px;stroke-width:2.800;color:var(--ad-s)}
.st-cols{display:grid;grid-template-columns:236px minmax(0,1fr);gap:28px;align-items:start}
/* menu */
.st-menu{position:sticky;top:86px;max-height:calc(100dvh - 106px);overflow-y:auto;overscroll-behavior:contain;scrollbar-width:none;padding:2px}
.st-menu::-webkit-scrollbar{display:none}
.st-find{position:relative;display:block;margin-bottom:14px}
.st-find>svg{position:absolute;left:14px;top:13px;color:var(--ad-m);pointer-events:none}
.st-find input{width:100%;height:44px;padding:0 14px 0 41px;border:1px solid transparent!important;border-radius:99px;background:var(--ad-f)!important;color:var(--ad-i);font-size:16px;box-shadow:none!important;outline:0!important;transition:border-color .2s,background .2s}
.st-find input::-webkit-search-cancel-button{display:none}
.st-find input:focus{border-color:var(--ad-o)!important;background:var(--ad-s)!important}
.st-find input::placeholder{color:var(--ad-m);opacity:1;font-size:13.5px}
.st-menu h4{margin:14px 0 4px;padding:0 12px;color:var(--ad-m);font-size:12px;font-weight:650}
.st-menu h4:first-of-type{margin-top:0}
.st-tab{display:flex;align-items:center;gap:11px;width:100%;min-height:42px;padding:0 12px;border:0;border-radius:14px;background:none;font-size:13.5px!important;font-weight:600!important;text-align:left;white-space:nowrap;transition:background .2s,color .2s}
.st-tab svg{color:var(--ad-m);transition:color .2s,scale .25s var(--ad-ease)}
.st-tab:hover{background:var(--ad-f)}.st-tab:hover svg{scale:1.120}
.st-tab[aria-selected=true]{background:var(--ad-ot);color:var(--ad-od)}.st-tab[aria-selected=true] svg{color:inherit}
.st-tab b{margin-left:auto;width:8px;height:8px;border-radius:50%;background:var(--ad-o);animation:st-pop .35s var(--ad-ease) both}
/* panel */
.st-main{min-width:0}
.st-panel>*{animation:st-in .38s var(--ad-ease) both}
.st-ph{display:flex;align-items:center;gap:15px;margin-bottom:18px}
.st-ph i{display:grid;place-items:center;width:52px;height:52px;flex:none;border-radius:18px;background:var(--ad-night);color:#fff}
.st-ph i svg{width:24px!important;height:24px!important}
.st-ph h3{font-size:19px;font-weight:800;letter-spacing:-.03em;line-height:1.25}
.st-ph p{color:var(--ad-m)}
.st-box{border:1px solid var(--ad-l);border-radius:24px;background:var(--ad-s);overflow:hidden;animation-delay:.05s}
.st-row{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.150fr);align-items:center;gap:8px 28px;padding:16px 20px;border-top:1px solid var(--ad-l);transition:background .25s}
.st-row:first-child,.st-row.is-first{border-top:0}
.st-row.is-wide{grid-template-columns:minmax(0,1fr)}
.st-row.is-on{grid-template-columns:minmax(0,1fr) auto;cursor:pointer}
.st-row.is-hit{background:var(--ad-ot)}
.st-row label b,.st-row .st-l b{display:block;font-size:13.5px;font-weight:700;letter-spacing:-.01em}
.st-row small{display:block;margin-top:1px;color:var(--ad-m);font-size:12.5px;line-height:1.45}
.st-row .st-err{color:var(--ad-od);font-weight:650}
.st-in{display:block;width:100%;min-height:46px;padding:0 15px;border:1px solid var(--ad-l)!important;border-radius:15px;background:var(--ad-s)!important;color:var(--ad-i);font-size:16px;font-weight:550;box-shadow:none!important;outline:0!important;transition:border-color .2s,background .2s}
.st-in:focus{border-color:var(--ad-o)!important}
.st-in.is-bad{border-color:var(--ad-o)!important;background:var(--ad-ot)!important}
.st-in::placeholder{color:var(--ad-m);opacity:1;font-size:14px}
textarea.st-in{padding:12px 15px;line-height:1.55;resize:vertical}
select.st-in{appearance:none;padding-right:40px;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23888' stroke-width='2.200' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E")!important;background-repeat:no-repeat!important;background-position:right 14px center!important;background-size:16px!important}
.st-pick{display:flex;gap:3px;padding:3px;border-radius:15px;background:var(--ad-f)}
.st-pick label{position:relative;flex:1;min-width:0}
.st-pick input{position:absolute;inset:0;width:100%;height:100%;margin:0;opacity:0;cursor:pointer}
.st-pick span{display:grid;place-items:center;min-height:42px;padding:0 8px;border-radius:12px;color:var(--ad-m);font-weight:650;text-align:center;transition:background .2s,color .2s}
.st-pick input:checked+span{background:var(--ad-s);color:var(--ad-od);box-shadow:0 1px 4px rgba(20,10,5,.12)}.dark .st-pick input:checked+span{background:var(--ad-ot)}
.st-pick input:focus-visible+span{outline:2px solid var(--ad-o)}
.st-sw{position:relative;display:block;width:52px;height:31px;flex:none}
.st-sw input{position:absolute;inset:0;width:100%;height:100%;margin:0;opacity:0;cursor:pointer}
.st-sw i{position:absolute;inset:0;border-radius:99px;background:var(--ad-l);pointer-events:none;transition:background .25s}
.st-sw i::after{content:"";position:absolute;left:3px;top:3px;width:25px;height:25px;border-radius:50%;background:#fff;box-shadow:0 1px 4px rgba(0,0,0,.28);transition:translate .28s var(--ad-ease),width .2s}
.st-sw input:checked+i{background:#177245}.st-sw input:checked+i::after{translate:21px 0}
.st-sw input:active+i::after{width:29px}.st-sw input:checked:active+i::after{translate:17px 0}
.st-col{display:flex;gap:8px}.st-col input[type=color]{width:56px;height:46px;flex:none;padding:5px;border:1px solid var(--ad-l)!important;border-radius:15px;background:var(--ad-s);cursor:pointer}
.st-col input[type=color]::-webkit-color-swatch-wrapper{padding:0}.st-col input[type=color]::-webkit-color-swatch{border:0;border-radius:10px}
.st-set{display:inline-flex;align-items:center;gap:5px;margin-top:5px;padding:2px 9px;border-radius:99px;background:var(--ad-okt);color:var(--ad-ok);font-size:11.5px;font-weight:700}
.st-set.is-no{background:var(--ad-f);color:var(--ad-m)}
/* cards inside a panel */
.st-card{margin-bottom:14px;padding:18px 20px;border-radius:24px;background:var(--ad-peach);color:var(--ad-i)}
.st-card h4{display:flex;align-items:center;justify-content:space-between;gap:10px;font-size:14px;font-weight:750}
.st-card h4 .st-set{margin:0}.st-card h4 .st-set.is-no{background:var(--ad-s)}
.st-card dl{margin-top:9px}
.st-card dl>div{display:flex;align-items:center;justify-content:space-between;gap:16px;min-height:40px;padding:4px 0}
.st-card dl>div+div{border-top:1px solid color-mix(in srgb,var(--ad-i) 10%,transparent)}
.st-card dt{flex:none;opacity:.8}.st-card dd{display:flex;align-items:center;gap:8px;min-width:0;font-weight:650;text-align:right;overflow-wrap:anywhere;font-variant-numeric:tabular-nums}
.st-card dd em{padding:1px 8px;border-radius:99px;background:var(--ad-okt);color:var(--ad-ok);font-size:12px;font-style:normal;font-weight:700;white-space:nowrap}
.st-card dd em.is-0{background:var(--ad-ot);color:var(--ad-od)}
.st-card>p{margin-top:9px;font-size:12.5px;opacity:.85}
.st-copy{display:grid;place-items:center;width:38px;height:38px;flex:none;border:0;border-radius:50%;background:var(--ad-s)}
.st-none{padding:56px 20px;text-align:center;color:var(--ad-m)}.st-none b{display:block;color:var(--ad-i);font-size:16px}
/* save bar */
.st-bar{position:sticky;z-index:30;bottom:calc(16px + var(--ad-bar,0px));display:flex;align-items:center;justify-content:space-between;gap:14px;width:min(520px,100%);margin:18px auto 0;padding:8px 8px 8px 22px;border-radius:99px;background:#2a1710;color:#fff;box-shadow:0 14px 34px rgba(30,12,4,.3);animation:st-up .4s var(--ad-ease) both}
.dark .st-bar{background:#2b2b30}
.st-bar>span{font-weight:650;min-width:0}.st-bar div{display:flex;gap:4px;flex:none}
.st-bar button{min-height:44px;padding:0 18px;border:0;border-radius:99px;background:none;font-weight:700!important;transition:background .2s,scale .15s}
.st-bar button:active{scale:.96}.st-bar button:hover{background:rgba(255,255,255,.12)}
.st-bar .st-save{padding:0 24px;background:#d24417}.st-bar .st-save:hover{background:#b93a12}
.st-toast{position:fixed;left:50%;bottom:calc(96px + var(--ad-bar,0px));translate:-50% 0;z-index:90;padding:12px 20px;border-radius:99px;background:#241712;color:#fff;font-weight:600;animation:st-in .2s both}
@media(max-width:1179px){.st-cols{grid-template-columns:206px minmax(0,1fr);gap:20px}.st-row{grid-template-columns:minmax(0,1fr)}}
@media(max-width:899px){
.st{--gut:24px}.st-cols{grid-template-columns:minmax(0,1fr);gap:16px}
.st-menu{position:static;max-height:none;overflow:visible;padding:0}.st-find{margin-bottom:12px}.st-menu h4{display:none}
.st-tabs{display:flex;gap:8px;margin:0 calc(var(--gut)*-1);padding:2px var(--gut);overflow-x:auto;scrollbar-width:none}.st-tabs::-webkit-scrollbar{display:none}
.st-tab{width:auto;flex:none;min-height:44px;padding:0 15px 0 12px;gap:8px;border:1px solid var(--ad-l);border-radius:99px;background:var(--ad-s)}
.st-tab[aria-selected=true]{border-color:#d24417;background:#d24417;color:#fff}.st-tab b{margin-left:2px}.st-tab[aria-selected=true] b{background:#fff}}
@media(max-width:639px){.st{--gut:16px}.st-h h2{font-size:22px}.st-row{padding:15px 16px}.st-box,.st-card{border-radius:22px}.st-card{padding:16px}.st-ph i{width:46px;height:46px;border-radius:16px}.st-ph h3{font-size:18px}.st-bar{padding-left:18px}.st-bar button{padding:0 13px}.st-bar .st-save{padding:0 20px}.st-card dl>div.is-price{flex-wrap:wrap;gap:0 10px;padding:7px 0}}
@media(prefers-reduced-motion:reduce){.st *,.st *::after{animation:none!important;transition:none!important}}
@media(max-width:359px){.st-pick span{padding-left:4px!important;padding-right:4px!important;font-size:11.5px!important;letter-spacing:-.02em}.st-pick label{flex:1 1 auto!important}}
</style>

<div class="st">
    @if (session('status'))<div class="st-say is-ok" role="status"><i>{{ $stIcon('tick') }}</i>{{ session('status') }}</div>@endif
    @if ($stBack)<div class="st-say is-bad" role="alert"><i>{{ $stIcon('bang') }}</i><span>{{ __('Nothing was saved yet. Fix the box marked in orange, then save again.') }}@if (collect($groups)->flatten(1)->contains('type', 'secret')) {{ __('If you typed a new key, type it again.') }}@endif</span></div>@endif

    <form method="POST" action="{{ route('admin.settings.update') }}" id="st-form" class="st-cols" novalidate autocomplete="off">
        @csrf
        @method('PUT')

        <div class="st-menu">
            <label class="st-find">{{ $stIcon('search') }}<input type="search" id="st-q" placeholder="{{ __('Find a setting') }}" aria-label="{{ __('Find a setting') }}" autocapitalize="off" spellcheck="false"></label>
            <div class="st-tabs" role="tablist" aria-label="{{ __('Settings') }}">
                @foreach ($stMenu as $head => $list)
                    <h4 role="presentation">{{ $head }}</h4>
                    @foreach ($list as $group)
                        <button type="button" role="tab" class="st-tab" id="st-t-{{ \Illuminate\Support\Str::slug($group) }}" data-tab="{{ \Illuminate\Support\Str::slug($group) }}" aria-controls="st-{{ \Illuminate\Support\Str::slug($group) }}" aria-selected="{{ $group === $stFirst ? 'true' : 'false' }}">{{ $stIcon($group) }}{{ $stName[$group] ?? __($group) }}</button>
                    @endforeach
                @endforeach
            </div>
        </div>

        <div class="st-main">
            @foreach ($stMenu as $list)
                @foreach ($list as $group)
                    <section class="st-panel" role="tabpanel" id="st-{{ \Illuminate\Support\Str::slug($group) }}" data-panel="{{ \Illuminate\Support\Str::slug($group) }}" aria-labelledby="st-t-{{ \Illuminate\Support\Str::slug($group) }}" @if ($group !== $stFirst) hidden @endif>
                        <div class="st-ph"><i>{{ $stIcon($group) }}</i><div><h3>{{ $stName[$group] ?? __($group) }}</h3><p>{{ $stAbout[$group] ?? '' }}</p></div></div>

                        @if ($group === 'Payments')
                            {{-- Shown only. The key itself is never on this page. --}}
                            <div class="st-card" data-extra>
                                <h4>WebBlissPay<span class="st-set {{ $gateway['has_secret'] && $gateway['base'] ? '' : 'is-no' }}">{{ $gateway['has_secret'] && $gateway['base'] ? __('Connected') : __('Not set up') }}</span></h4>
                                <dl>
                                    <div><dt>{{ __('Address') }}</dt><dd>{{ $gateway['base'] ?: '—' }}</dd></div>
                                    <div><dt>{{ __('Webhook') }}</dt><dd><span>{{ $gateway['webhook'] }}</span><button type="button" class="st-copy" data-copy="{{ $gateway['webhook'] }}" aria-label="{{ __('Copy webhook address') }}">{{ $stIcon('copy') }}</button></dd></div>
                                </dl>
                                <p>{{ __('Paste the webhook address in your payment dashboard, so wallets update by themselves.') }}</p>
                            </div>
                            <div class="st-card" data-extra>
                                <h4>SwiftKash<span class="st-set {{ $swiftkash['ready'] ? '' : 'is-no' }}">{{ $swiftkash['ready'] ? __('Connected') : __('Not set up') }}</span></h4>
                                <dl>
                                    <div><dt>{{ __('Webhook secret') }}</dt><dd>{{ $swiftkash['signed'] ? __('Saved') : __('Not set') }}</dd></div>
                                    <div><dt>{{ __('Webhook') }}</dt><dd><span>{{ $swiftkash['webhook'] }}</span><button type="button" class="st-copy" data-copy="{{ $swiftkash['webhook'] }}" aria-label="{{ __('Copy webhook address') }}">{{ $stIcon('copy') }}</button></dd></div>
                                </dl>
                                <p>{{ __('Paste the webhook address under Developers in SwiftKash. The two secrets go in Private keys.') }}</p>
                            </div>
                        @endif

                        @if ($group === 'Telegram')
                            {{-- What customers will pay with the numbers typed below, before saving --}}
                            <div class="st-card" data-extra>
                                <h4>{{ __('What customers will pay') }}<span class="st-set {{ $telegram['connected'] ? '' : 'is-no' }}">{{ $telegram['connected'] ? __('Key saved') : __('Not set up') }}</span></h4>
                                <dl id="tg-check"></dl>
                                <p id="tg-check-note"></p>
                            </div>
                        @endif

                        <div class="st-box">
                            @foreach ($groups[$group] as $f)
                                @php
                                    $name = $stField($f['key']);
                                    $val  = $stBack && $f['type'] !== 'secret' ? old($name, $f['value']) : $f['value'];
                                    $bad  = $errors->first($name);
                                    $opts = str_starts_with($f['input'], 'select:') ? explode(',', substr($f['input'], 7)) : [];
                                @endphp
                                @if ($f['input'] === 'toggle')
                                    <label class="st-row is-on" data-row>
                                        <span class="st-l"><b>{{ $f['label'] }}</b><small>{{ $f['hint'] }}</small></span>
                                        <span class="st-sw"><input type="hidden" name="{{ $name }}" value="0"><input type="checkbox" role="switch" name="{{ $name }}" value="1" @checked(filter_var($val, FILTER_VALIDATE_BOOL))><i></i></span>
                                    </label>
                                @else
                                    <div class="st-row {{ $f['input'] === 'textarea' ? 'is-wide' : '' }}" data-row>
                                        <{{ $opts && count($opts) < 4 ? 'span class=st-l id=l-' . $name : 'label for=' . $name }}><b>{{ $f['label'] }}</b><small>{{ $f['hint'] }}</small>
                                            @if ($f['input'] === 'secret')<span class="st-set {{ ($f['is_set'] ?? false) ? '' : 'is-no' }}">{{ ($f['is_set'] ?? false) ? __('Saved') : __('Not set') }}</span>@endif
                                        </{{ $opts && count($opts) < 4 ? 'span' : 'label' }}>
                                        <div>
                                            @if ($opts && count($opts) < 4)
                                                <div class="st-pick" role="radiogroup" aria-labelledby="l-{{ $name }}">
                                                    @foreach ($opts as $opt)<label><input type="radio" name="{{ $name }}" value="{{ $opt }}" @checked((string) $val === $opt)><span>{{ ['webbliss' => 'WebBlissPay', 'swiftkash' => 'SwiftKash'][$opt] ?? __(ucfirst($opt)) }}</span></label>@endforeach
                                                </div>
                                            @elseif ($opts)
                                                <select id="{{ $name }}" name="{{ $name }}" class="st-in {{ $bad ? 'is-bad' : '' }}">
                                                    @unless (in_array((string) $val, $opts, true))<option value="{{ $val }}" selected>{{ (string) $val !== '' ? $val : __('Not chosen') }}</option>@endunless
                                                    @foreach ($opts as $opt)<option value="{{ $opt }}" @selected((string) $val === $opt)>{{ ucfirst($opt) }}</option>@endforeach
                                                </select>
                                            @elseif ($f['input'] === 'color')
                                                @php $hex = preg_match('/^#?[0-9a-fA-F]{6}$/', (string) $val) ? '#' . strtoupper(ltrim((string) $val, '#')) : ''; @endphp
                                                <div class="st-col" data-color><input type="color" value="{{ $hex ?: '#D24417' }}" aria-label="{{ $f['label'] }}"><input id="{{ $name }}" name="{{ $name }}" value="{{ $stBack ? $val : $hex }}" placeholder="{{ __('Not chosen') }}" maxlength="7" autocapitalize="characters" spellcheck="false" class="st-in {{ $bad ? 'is-bad' : '' }}"></div>
                                            @elseif ($f['input'] === 'textarea')
                                                <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $f['key'] === 'followers.notes' ? 12 : 4 }}" class="st-in"
                                                    @if ($f['key'] === 'followers.notes') placeholder="# TikTok: Nigerian Services&#10;Starts in 0-5 minutes.&#10;Average time: 2 hours&#10;&#10;# all&#10;Keep your account public until it is done." @endif>{{ $val }}</textarea>
                                            @elseif ($f['input'] === 'secret')
                                                <input id="{{ $name }}" name="{{ $name }}" type="password" autocomplete="new-password" data-secret placeholder="{{ ($f['is_set'] ?? false) ? __('Leave blank to keep it') : __('Paste the key') }}" class="st-in">
                                            @else
                                                <input id="{{ $name }}" name="{{ $name }}" type="text" @if ($f['input'] === 'number') inputmode="{{ $f['type'] === 'int' ? 'numeric' : 'decimal' }}" data-number="{{ $f['type'] }}" @endif value="{{ $val }}" class="st-in {{ $bad ? 'is-bad' : '' }}">
                                            @endif
                                            <small class="st-err" role="alert" @if (! $bad) hidden @endif>{{ $bad }}</small>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </section>
                @endforeach
            @endforeach

            <div class="st-none" id="st-none" hidden><b>{{ __('No setting like that') }}</b>{{ __('Try another word, such as "price" or "dollar".') }}</div>

            <div class="st-bar" id="st-bar" hidden>
                <span id="st-count" aria-live="polite"></span>
                <div><button type="button" id="st-undo">{{ __('Undo') }}</button><button type="submit" class="st-save">{{ __('Save') }}</button></div>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>window.SET = {{ \Illuminate\Support\Js::from(['telegram' => $telegram, 'open' => $stOpen ? \Illuminate\Support\Str::slug($stOpen) : null, 'back' => $stBack, 'typed' => $stBack ? array_values(array_filter(array_keys((array) old()), fn ($k) => is_string($k) && $k[0] !== '_')) : []]) }};</script>
@verbatim
<script>
(function () {
    const $ = id => document.getElementById(id), form = $('st-form'), tabs = [...form.querySelectorAll('.st-tab')], panels = [...form.querySelectorAll('.st-panel')], q = $('st-q');
    const calm = matchMedia('(prefers-reduced-motion: reduce)').matches, by = n => form.elements[n];

    /* ── Tabs ── */
    let now = tabs[0].dataset.tab;
    function open(slug, keep) {
        const t = tabs.find(x => x.dataset.tab === slug) || tabs[0]; now = t.dataset.tab;
        tabs.forEach(x => { x.setAttribute('aria-selected', x === t); x.tabIndex = x === t ? 0 : -1; }); panels.forEach(p => { p.hidden = p.dataset.panel !== now; });
        const strip = t.parentElement; if (strip.scrollWidth > strip.clientWidth) strip.scrollTo({ left: t.offsetLeft - (strip.clientWidth - t.offsetWidth) / 2, behavior: calm || !keep ? 'auto' : 'smooth' });
        if (keep) { try { sessionStorage.setItem('st-tab', now); } catch (e) {} }
    }
    tabs.forEach((t, i) => {
        t.onclick = () => { if (q.value) { q.value = ''; find(); } open(t.dataset.tab, true); if (form.getBoundingClientRect().top < 0) form.scrollIntoView({ behavior: calm ? 'auto' : 'smooth' }); };
        t.onkeydown = e => { const d = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 }[e.key]; if (d) { e.preventDefault(); const n = tabs[(i + d + tabs.length) % tabs.length]; n.click(); n.focus(); } };
    });
    let last = null; try { last = sessionStorage.getItem('st-tab'); } catch (e) {}
    open(SET.open || last || now);

    /* ── Find a setting: rows from every group, together ── */
    function find() {
        const words = q.value.toLowerCase().split(/\s+/).filter(Boolean); let any = false;
        panels.forEach(p => {
            let hit = false; const title = p.querySelector('h3').textContent.toLowerCase(), first = [];
            p.querySelectorAll('[data-row]').forEach(r => { const text = title + ' ' + r.textContent.toLowerCase(), on = words.every(w => text.includes(w)); r.hidden = words.length > 0 && !on; r.classList.remove('is-first'); if (!r.hidden) { hit = true; first.push(r); } });
            if (first[0]) first[0].classList.add('is-first'); p.querySelectorAll('[data-extra]').forEach(x => { x.hidden = words.length > 0; });
            if (words.length) p.hidden = !hit; any = any || hit; p.style.marginBottom = words.length ? '26px' : '';
        });
        $('st-none').hidden = !words.length || any; if (!words.length) open(now); else tabs.forEach(t => t.setAttribute('aria-selected', 'false'));
    }
    q.addEventListener('input', find); q.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); if (e.key === 'Escape') { q.value = ''; find(); } });

    /* ── What changed ── */
    const names = [...new Set([...form.elements].filter(e => e.name && !e.name.startsWith('_')).map(e => e.name))];
    const read = n => { const e = by(n); if (e instanceof RadioNodeList) { const box = [...e].find(x => x.type === 'checkbox'); return box ? (box.checked ? '1' : '0') : e.value; } return e.value; };
    const was = {}; names.forEach(n => { was[n] = read(n); }); let sent = false, changed = [];
    const one = n => { const e = by(n); return e instanceof RadioNodeList ? e[e.length - 1] : e; };
    function check() {
        changed = names.filter(n => read(n) !== was[n] || SET.typed.includes(n)); const n = changed.length, mark = {};
        changed.forEach(x => { mark[one(x).closest('.st-panel').dataset.panel] = 1; });
        tabs.forEach(t => { const dot = t.querySelector('b'); if (mark[t.dataset.tab] && !dot) t.append(document.createElement('b')); else if (!mark[t.dataset.tab] && dot) dot.remove(); });
        $('st-bar').hidden = !n && !SET.back; $('st-count').textContent = n ? n + (n === 1 ? ' change' : ' changes') : 'Not saved yet';
    }
    function put(n, v) { const e = by(n); if (e instanceof RadioNodeList) [...e].forEach(x => { if (x.type === 'checkbox') x.checked = v === '1'; if (x.type === 'radio') x.checked = x.value === v; }); else { e.value = v; const c = e.closest('[data-color]'); if (c && /^#[0-9a-f]{6}$/i.test(v)) c.firstElementChild.value = v; wrong(e); } }
    $('st-undo').onclick = () => { if (SET.back) { sent = true; location.href = location.pathname; return; } changed.forEach(n => put(n, was[n])); check(); price(); };
    form.addEventListener('input', e => { if (e.target === q) return; if (e.target.classList.contains('is-bad')) wrong(e.target); check(); }); form.addEventListener('change', check);

    /* ── Save: numbers are checked first, so a slip never reaches the shop ── */
    function wrong(e) {
        let say = ''; const v = e.value.replace(/[, ]/g, '');
        if (e.dataset.number && !(e.dataset.number === 'int' ? /^\d{1,9}$/ : /^(\d{1,12}(\.\d{1,8})?|\.\d{1,8})$/).test(v)) say = e.dataset.number === 'int' ? 'Type a whole number, 0 or more.' : 'Type a number, 0 or more.';
        if (e.closest('[data-color]') && e.value.trim() && !/^#[0-9a-f]{6}$/i.test(e.value.trim())) say = 'Type a colour like #D24417.';
        const small = e.closest('.st-row').querySelector('.st-err'); if (small) { small.textContent = say; small.hidden = !say; } e.classList.toggle('is-bad', !!say); return !!say;
    }
    form.addEventListener('submit', e => {
        if (sent) return e.preventDefault();
        const bad = [...form.querySelectorAll('[data-number], [data-color] .st-in')].filter(x => changed.includes(x.name) && wrong(x));
        if (bad.length) { e.preventDefault(); if (q.value) { q.value = ''; find(); } open(bad[0].closest('.st-panel').dataset.panel, true); bad[0].scrollIntoView({ block: 'center', behavior: calm ? 'auto' : 'smooth' }); bad[0].focus({ preventScroll: true }); return; }
        if (!changed.length) return e.preventDefault();
        // Send only what changed, so nothing else can be touched by this save
        [...form.elements].forEach(x => { if (x.name && !x.name.startsWith('_') && !changed.includes(x.name)) x.disabled = true; });
        sent = true; const b = form.querySelector('.st-save'); b.textContent = 'Saving…'; b.style.opacity = .7;
    });
    addEventListener('beforeunload', e => { if (changed.length && !sent) e.preventDefault(); });
    addEventListener('pageshow', e => { if (e.persisted) { sent = true; location.reload(); } });

    /* ── Colours ── */
    form.querySelectorAll('[data-color]').forEach(c => {
        const [pick, hex] = c.children;
        pick.addEventListener('input', () => { hex.value = pick.value.toUpperCase(); wrong(hex); });
        hex.addEventListener('input', () => { let v = hex.value.trim(); if (/^[0-9a-f]{6}$/i.test(v)) hex.value = v = '#' + v; if (/^#[0-9a-f]{6}$/i.test(v)) pick.value = v; });
    });

    /* ── Telegram: cost, customer price and profit while typing ── */
    const tg = SET.telegram, list = $('tg-check'), note = $('tg-check-note');
    const num = n => { const v = by(n) ? parseFloat(read(n).replace(/[, ]/g, '')) : 0; return isFinite(v) && v > 0 ? v : 0; };
    const cash = n => (n < 0 ? '-' : '') + tg.symbol + Math.abs(n).toLocaleString('en-US');
    function price() {
        if (!list || !by('telegram__markup_mode')) return;
        const rate = num('telegram__usd_rate') || num('numbers__currency__usd_rate') || 1600, flat = read('telegram__markup_mode') === 'flat', add = num('telegram__markup_value');
        const rows = [['100 Stars', 1, 100], ['1,000 Stars', 1, 1000], ['10,000 Stars', 1, 10000], ['Premium, 3 months', 2, 1]].filter(r => tg.costs[r[1]]);
        list.replaceChildren(...rows.map(r => {
            const cost = Math.ceil(tg.costs[r[1]] * r[2] * rate), sell = flat ? cost + Math.ceil(add) : Math.ceil(tg.costs[r[1]] * r[2] * rate * (1 + add / 100) - 1e-6);
            const row = document.createElement('div'), a = document.createElement('dt'), b = document.createElement('dd'), s = document.createElement('span'), p = document.createElement('em');
            row.className = 'is-price'; a.textContent = r[0]; s.textContent = cash(sell); p.textContent = '+' + cash(sell - cost) + ' profit'; p.className = sell > cost ? '' : 'is-0'; b.append(s, p); row.append(a, b); return row;
        }));
        note.textContent = !rows.length ? 'Save your key, open the Telegram page once, then come back to see prices here.'
            : add <= 0 ? 'Profit is 0, so you would sell at cost.'
            : flat && add < 100 ? 'You chose flat: that is only ' + cash(add) + ' profit on every order. Did you mean percent?'
            : !flat && add >= 200 ? 'You chose percent: ' + add + '% is very high. Did you mean flat?'
            : 'Based on 1 USD = ' + cash(rate) + '. It changes while you type.';
    }
    form.addEventListener('input', price); form.addEventListener('change', price); price();

    form.querySelectorAll('[data-copy]').forEach(b => b.onclick = async () => {
        let ok = true; try { await navigator.clipboard.writeText(b.dataset.copy); } catch (e) { ok = false; }
        const t = document.createElement('div'); t.className = 'st-toast'; t.setAttribute('role', 'status'); t.textContent = ok ? 'Copied' : 'Press and hold to copy'; document.querySelector('.st').append(t); setTimeout(() => t.remove(), 1800);
    });
    check(); if (SET.back) { const b = form.querySelector('.is-bad'); if (b) b.scrollIntoView({ block: 'center' }); }
})();
</script>
@endverbatim
@endpush
@endsection