@extends('layouts.app')

@section('title', __('Websites'))

@section('content')
@php
    // Sizes are set inline so site-wide icon rules cannot shrink them.
    $ico = fn (string $d, int $n = 16) => '<svg viewBox="0 0 24 24" width="' . $n . '" height="' . $n . '" style="display:block;flex-shrink:0;width:' . $n . 'px !important;height:' . $n . 'px !important;max-width:none !important" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
    $icons = [
        'site'  => '<rect x="3" y="4.500" width="18" height="15" rx="3"/><path d="M3 9.500h18M6.500 7h.1M9.500 7h.1"/>',
        'file'  => '<path d="M12 4v11m0 0-4-4m4 4 4-4M5 19.500h14"/>',
        'wand'  => '<path d="m4 20 11-11M14 4.500l.8 2.200 2.200.8-2.200.8-.8 2.200-.8-2.200-2.200-.8 2.200-.8zM19 13l.6 1.400 1.400.6-1.400.6-.6 1.400-.6-1.400-1.400-.6 1.400-.6z"/>',
        'eye'   => '<path d="M2.500 12S6 5.500 12 5.500 21.500 12 21.500 12 18 18.500 12 18.500 2.500 12 2.500 12z"/><circle cx="12" cy="12" r="3"/>',
        'tick'  => '<path d="m5 12.500 4.500 4.500L19 7.500"/>',
        'share' => '<path d="M12 15V4m0 0L8 8m4-4 4 4M5 13v5.500A1.500 1.500 0 0 0 6.500 20h11a1.500 1.500 0 0 0 1.500-1.500V13"/>',
        'out'   => '<path d="M9 5H6a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-3M13 4h7v7M20 4l-9 9"/>',
        'phone' => '<rect x="7" y="2.500" width="10" height="19" rx="2.500"/><path d="M11 18.500h2"/>',
        'pc'    => '<rect x="3" y="4" width="18" height="12.500" rx="2"/><path d="M8.500 20.500h7M12 16.500v4"/>',
        'go'    => '<path d="m9 6 6 6-6 6"/>',
        'x'     => '<path d="M6 6l12 12M18 6 6 18"/>',
    ];
    $cats = $sites->pluck('category')->unique()->values();
@endphp
<style>
    /* ── Websites: phone first, colours come from the layout ── */
    .ws { display:grid; grid-template-columns:minmax(0,1fr); gap:16px; color:var(--ink); }
    .ws, .ws *, .wss, .wss *, .wsd, .wsd * { box-sizing:border-box; }
    .ws [hidden], .wss [hidden], .ws-toast[hidden] { display:none !important; }
    .ws :is(p,h2,h3), .wss :is(p,h2,h3) { margin:0; }
    .ws button, .wss button, .wsd button { font-family:inherit; cursor:pointer; -webkit-tap-highlight-color:transparent; touch-action:manipulation; }
    @media (min-width:1024px) { .ws { gap:20px; } }

    /* Top card: a browser window that builds itself */
    .ws-top { position:relative; isolation:isolate; overflow:hidden; display:flex; align-items:center; min-height:136px; padding:18px 148px 18px 18px; border-radius:24px; background:var(--night); color:#fff; animation:ws-rise .5s var(--ease) backwards; }
    .ws-top b { display:block; font-size:17.5px; font-weight:800; letter-spacing:-.025em; line-height:1.3; }
    .ws .ws-top p { margin-top:5px; font-size:12.5px; line-height:1.5; color:rgba(255,255,255,.76); }
    .ws-win { position:absolute; z-index:-1; right:-12px; bottom:-14px; width:148px; height:122px; padding:8px; border-radius:15px 0 0 0; background:#fff; transform:rotate(-4deg); }
    .ws-win i { position:absolute; display:block; border-radius:5px; transform-origin:0 50%; animation:ws-build 7s var(--ease) infinite both; }
    .ws-win i:nth-child(-n+3) { top:9px; width:6px; height:6px; border-radius:50%; background:#e7b9a6; animation:none; } .ws-win i:nth-child(1) { left:10px; background:var(--blue); } .ws-win i:nth-child(2) { left:20px; } .ws-win i:nth-child(3) { left:30px; }
    .ws-win i:nth-child(4) { left:10px; top:24px; width:76px; height:36px; background:#d24417; }
    .ws-win i:nth-child(5) { left:92px; top:24px; width:44px; height:36px; background:#fae8e0; animation-delay:.25s; }
    .ws-win i:nth-child(6) { left:10px; top:67px; width:58px; height:7px; background:#2a1710; animation-delay:.5s; }
    .ws-win i:nth-child(7) { left:10px; top:79px; width:92px; height:5px; background:#ecdcd4; animation-delay:.65s; }
    .ws-win i:nth-child(8) { left:10px; top:90px; width:36px; height:22px; background:#f3b89f; animation-delay:.85s; }
    .ws-win i:nth-child(9) { left:51px; top:90px; width:36px; height:22px; background:#e98a62; animation-delay:1s; }
    .ws-win i:nth-child(10) { left:92px; top:90px; width:36px; height:22px; background:#f3b89f; animation-delay:1.15s; }
    @media (min-width:640px) { .ws-top { min-height:150px; padding:24px 250px 24px 26px; } .ws-top b { font-size:21px; } .ws .ws-top p { font-size:13.5px; } .ws-win { right:26px; transform:rotate(-4deg) scale(1.15); transform-origin:100% 100%; } }

    .ws-h { display:flex; align-items:baseline; justify-content:space-between; gap:10px; margin-bottom:9px; } .ws-h h2 { font-size:15px; font-weight:800; letter-spacing:-.02em; } .ws-h span { font-size:11.5px; font-weight:600; color:var(--muted); }
    .ws-cats { display:flex; gap:7px; margin:0 -16px 12px; padding:2px 16px; overflow-x:auto; scrollbar-width:none; } .ws-cats::-webkit-scrollbar { display:none; }
    .ws-cats button { flex:none; min-height:38px; padding:0 15px; border:1.5px solid var(--line); border-radius:19px; background:var(--surface); color:var(--ink); font-size:12.5px; font-weight:600; transition:background .2s, border-color .2s, color .2s; }
    .ws-cats button[aria-pressed="true"] { border-color:var(--blue); background:var(--blue); color:#fff; }

    .ws-grid { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:16px 11px; }
    @media (min-width:760px) { .ws-grid { grid-template-columns:repeat(3, minmax(0,1fr)); gap:22px 16px; } }
    @media (min-width:1280px) { .ws-grid { grid-template-columns:repeat(4, minmax(0,1fr)); } }
    .ws-item { display:block; width:100%; min-width:0; padding:0; border:0; background:none; color:var(--ink); text-align:left; animation:ws-rise .45s var(--ease) backwards; animation-delay:calc(var(--i, 0) * 45ms); }
    .ws-shot { position:relative; display:block; overflow:hidden; aspect-ratio:16/11.5; border:1px solid var(--line); border-radius:18px; background:var(--peach); }
    .ws-shot img { display:block; width:100%; height:100%; max-width:none; object-fit:cover; object-position:top; transition:transform .5s var(--ease); }
    .ws-item:active .ws-shot img { transform:scale(1.03); }
    @media (hover:hover) { .ws-item:hover .ws-shot img { transform:scale(1.04); } }
    .ws-few { position:absolute; left:8px; bottom:8px; padding:3px 9px; border-radius:11px; background:#2a1710; color:#fff; font-size:10.5px; font-weight:700; }
    .ws-item b { display:block; margin:9px 2px 0; overflow:hidden; font-size:13.5px; font-weight:700; letter-spacing:-.015em; line-height:1.35; text-overflow:ellipsis; white-space:nowrap; }
    .ws-item small { display:block; margin:1px 2px 0; overflow:hidden; font-size:11.5px; line-height:1.4; color:var(--muted); text-overflow:ellipsis; white-space:nowrap; }
    .ws-item em { display:block; margin:3px 2px 0; font-size:13.5px; font-style:normal; font-weight:800; letter-spacing:-.02em; color:var(--accent); }

    .ws-list { border:1px solid var(--line); border-radius:22px; background:var(--surface); overflow:hidden; }
    .ws-row { display:flex; align-items:center; gap:11px; width:100%; min-height:64px; padding:10px 13px; border:0; background:none; color:var(--ink); text-align:left; } .ws-row + .ws-row { border-top:1px solid var(--line); } .ws-row:active { background:var(--bg); }
    .ws-face { display:grid; place-items:center; width:38px; height:38px; flex-shrink:0; border-radius:13px; background:var(--peach); color:#a83410; }
    .ws-in { flex:1; min-width:0; } .ws-in b, .ws-in small { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; } .ws-in b { font-size:13px; font-weight:700; line-height:1.4; } .ws-in small { font-size:11.5px; line-height:1.45; color:var(--muted); }
    .ws-pill { flex-shrink:0; padding:2px 10px; border-radius:11px; background:var(--bg); color:var(--muted); font-size:11px; font-weight:700; line-height:1.6; white-space:nowrap; } .ws-pill.done { background:var(--mint-t); color:var(--mint); } .ws-pill.waiting, .ws-pill.processing { background:rgba(245,165,36,.16); color:#92560a; } .dark .ws-pill:is(.waiting,.processing) { color:#fbbf24; }
    .ws-none { display:grid; justify-items:center; gap:5px; padding:34px 20px; border:1px solid var(--line); border-radius:22px; background:var(--surface); text-align:center; font-size:12.5px; line-height:1.5; color:var(--muted); } .ws-none .ws-face { width:54px; height:54px; margin-bottom:6px; border-radius:19px; } .ws-none b { font-size:14px; color:var(--ink); }

    /* Slide-up card */
    .wss { position:fixed; inset:auto 0 0; width:100%; max-width:none; max-height:92vh; max-height:92dvh; margin:0; padding:0; border:0; border-radius:26px 26px 0 0; overflow:hidden; background:var(--surface); color:var(--ink); }
    .wss[open] { display:flex; flex-direction:column; animation:ws-up .36s var(--ease); } .wss::backdrop { background:rgba(8,8,12,.55); }
    @media (min-width:640px) { .wss { inset:0; width:500px; height:max-content; max-height:90vh; margin:auto; border-radius:26px; } .wss[open] { animation-name:ws-rise; } }
    .wss-top { display:flex; align-items:center; gap:8px; flex-shrink:0; padding:13px 13px 10px 18px; } .wss-top h2 { flex:1; min-width:0; outline:0; font-size:16px; font-weight:800; letter-spacing:-.025em; line-height:1.3; color:var(--ink) !important; overflow-wrap:anywhere; }
    .ws-round { display:grid; place-items:center; width:38px; height:38px; flex-shrink:0; padding:0; border:0; border-radius:50%; background:var(--bg); color:var(--ink); }
    .wss-body { flex:1; min-height:0; padding:2px 16px 16px; overflow-y:auto; overscroll-behavior:contain; font-size:13px; line-height:1.55; }
    .wss-foot { flex-shrink:0; padding:11px 16px calc(13px + env(safe-area-inset-bottom, 0px)); border-top:1px solid var(--line); }
    .ws-pics { display:flex; gap:9px; margin:0 -16px 14px; padding:0 16px; overflow-x:auto; scroll-snap-type:x mandatory; scroll-padding:0 16px; scrollbar-width:none; } .ws-pics::-webkit-scrollbar { display:none; }
    .ws-pics img { flex:0 0 88%; width:88%; max-width:none; height:auto; aspect-ratio:16/11; object-fit:cover; object-position:top; border:1px solid var(--line); border-radius:18px; background:var(--peach); scroll-snap-align:start; } .ws-pics img:only-child { flex-basis:100%; width:100%; }
    .ws-lead { font-size:13.5px; line-height:1.55; color:var(--muted); }
    .wss h3 { margin:18px 0 8px !important; font-size:13.5px; font-weight:800; letter-spacing:-.015em; color:var(--ink); }
    .ws-text { white-space:pre-line; overflow-wrap:anywhere; }
    .ws-ticks { display:grid; gap:8px; margin:0; padding:0; list-style:none; } .ws-ticks li { display:flex; gap:9px; overflow-wrap:anywhere; } .ws-ticks svg { margin-top:2px; color:var(--mint); }
    .ws-btn { display:flex; align-items:center; justify-content:center; gap:8px; width:100%; min-height:50px; padding:0 18px; border:0; border-radius:25px; background:var(--blue); color:#fff !important; font-size:14px; font-weight:700; text-decoration:none; transition:transform .15s, background .2s; } .ws-btn:active { transform:scale(.98); } .ws-btn:disabled { opacity:.6; cursor:progress; }
    .ws-btn.is-soft { min-height:44px; background:var(--bg); color:var(--ink) !important; font-size:13px; } .ws-btn.is-line { min-height:44px; margin-top:12px; border:1.5px solid var(--line); background:transparent; color:var(--accent) !important; font-size:13px; }
    .ws-pick { display:grid; gap:9px; } .ws-pick label { display:block; margin:0; cursor:pointer; } .ws-pick input { position:absolute; opacity:0; width:1px; height:1px; }
    .ws-pick label > span { display:flex; align-items:center; gap:11px; padding:12px 14px 12px 12px; border:1.5px solid var(--line); border-radius:19px; transition:border-color .2s, background .2s; } .ws-pick .ws-in b { white-space:normal; font-size:13.5px; } .ws-pick .ws-in small { white-space:normal; } .ws-pick em { flex-shrink:0; font-size:14px; font-style:normal; font-weight:800; letter-spacing:-.02em; }
    .ws-pick input:checked + span { border-color:var(--blue); background:var(--blue-t); } .ws-pick input:checked + span .ws-face { background:var(--blue); color:#fff; } .ws-pick input:focus-visible + span { outline:3px solid var(--accent); outline-offset:2px; }
    .ws-f { display:block; margin:0 0 12px; } .ws-f b { display:block; margin-bottom:6px; font-size:12.5px; font-weight:700; } .ws-f b small { font-size:11.5px; font-weight:500; color:var(--muted); }
    .wss .ws-f :is(input,textarea) { display:block; width:100%; height:48px; margin:0; padding:0 15px; border:1.5px solid var(--line); border-radius:16px; outline:0; background:var(--surface); box-shadow:none; color:var(--ink); font-family:inherit; font-size:16px; } .wss .ws-f textarea { height:auto; min-height:96px; padding:11px 15px; line-height:1.5; resize:vertical; } .wss .ws-f :is(input,textarea):focus { border-color:var(--blue); } .ws-f ::placeholder { font-size:13.5px; color:var(--muted); opacity:.85; }
    .ws-sum { margin:0 0 12px; padding:2px 15px; border-radius:18px; background:var(--bg); } .ws-sum div { display:flex; align-items:center; justify-content:space-between; gap:16px; min-height:42px; padding:6px 0; } .ws-sum div + div { border-top:1px solid var(--line); } .ws-sum dt { flex-shrink:0; color:var(--muted); } .ws-sum dd { min-width:0; margin:0; font-weight:700; text-align:right; overflow-wrap:anywhere; } .ws-sum dd a { color:var(--accent); }
    .ws-bad { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:10px !important; padding:10px 14px; border-radius:16px; background:var(--blue-t); color:var(--accent); font-size:12.5px; font-weight:600; line-height:1.45; } .ws-bad a { flex-shrink:0; padding:8px 14px; border-radius:17px; background:var(--blue); color:#fff; font-weight:700; text-decoration:none; }
    .ws-note { padding:11px 14px; border-radius:16px; background:var(--peach); color:#5a2b18; font-size:12.5px; line-height:1.5; overflow-wrap:anywhere; white-space:pre-line; }
    .ws-steps { display:grid; gap:0; margin:4px 0 16px; padding:0; list-style:none; } .ws-steps li { position:relative; display:flex; gap:12px; padding-bottom:16px; color:var(--muted); } .ws-steps li:last-child { padding-bottom:0; } .ws-steps li::before { content:""; position:absolute; left:12px; top:26px; bottom:0; width:2px; background:var(--line); } .ws-steps li:last-child::before { display:none; }
    .ws-steps i { display:grid; place-items:center; width:26px; height:26px; flex-shrink:0; border-radius:50%; background:var(--bg); } .ws-steps .is-on { color:var(--ink); } .ws-steps .is-on i { background:var(--mint-t); color:var(--mint); } .ws-steps b { display:block; font-size:13px; font-weight:700; line-height:26px; } .ws-steps small { display:block; font-size:12px; line-height:1.45; color:var(--muted); }
    .ws-ok { display:grid; justify-items:center; gap:3px; padding:6px 0 16px; text-align:center; color:var(--muted); font-size:12.5px; } .ws-ok i { display:grid; place-items:center; width:58px; height:58px; margin-bottom:8px; border-radius:50%; background:var(--mint-t); color:var(--mint); animation:ws-pop .5s var(--ease); } .ws-ok b { font-size:17px; font-weight:800; letter-spacing:-.02em; color:var(--ink); }
    .ws-gap { display:grid; gap:8px; }

    /* Trying a website */
    .wsd { position:fixed; inset:0; width:100%; max-width:none; height:100%; max-height:none; margin:0; padding:0; border:0; background:#1b100b; color:#fff; } .wsd[open] { display:flex; flex-direction:column; animation:ws-fade .2s; }
    .wsd-bar { display:flex; align-items:center; gap:8px; flex-shrink:0; padding:calc(9px + env(safe-area-inset-top, 0px)) 12px 9px 16px; } .wsd-bar b { flex:1; min-width:0; overflow:hidden; font-size:13.5px; font-weight:700; text-overflow:ellipsis; white-space:nowrap; }
    .wsd-bar :is(a,button) { display:grid; place-items:center; width:40px; height:40px; flex-shrink:0; padding:0; border:0; border-radius:50%; background:rgba(255,255,255,.12); color:#fff; } .wsd-bar button[aria-pressed="true"] { background:var(--blue); }
    .wsd-view { position:relative; flex:1; min-height:0; overflow:hidden; } .wsd-view iframe { position:absolute; top:0; left:50%; border:0; background:#fff; transform-origin:0 0; }

    .ws-toast { position:fixed; left:50%; bottom:calc(var(--tabbar, 60px) + env(safe-area-inset-bottom, 0px) + 14px); z-index:210; width:max-content; max-width:calc(100% - 32px); padding:12px 18px; border-radius:22px; background:#18181b; color:#fff; font-size:12.5px; font-weight:600; text-align:center; transform:translateX(-50%); }
    :is(.ws,.wss,.wsd) :is(button,a):focus-visible { outline:3px solid var(--accent); outline-offset:2px; }
    @keyframes ws-rise { from { opacity:0; transform:translateY(12px); } }
    @keyframes ws-up { from { transform:translateY(100%); } }
    @keyframes ws-fade { from { opacity:0; } }
    @keyframes ws-pop { from { opacity:0; transform:scale(.7); } 60% { transform:scale(1.06); } }
    @keyframes ws-build { 0% { opacity:0; transform:scaleX(0); } 10%, 90% { opacity:1; transform:none; } 97%, to { opacity:0; transform:none; } }
    @media (prefers-reduced-motion:reduce) { .ws *, .wss, .wss *, .wsd { animation:none !important; transition:none !important; } }
</style>

<div class="ws">
    <section class="ws-top">
        <div><b>{{ __('Your website, already built') }}</b><p>{{ __('Try it first. Then download it, or let us put it online for you.') }}</p></div>
        <div class="ws-win" aria-hidden="true">@for ($i = 0; $i < 10; $i++)<i></i>@endfor</div>
    </section>

    @if (session('error'))<p class="ws-bad" role="alert" style="margin:0 !important">{{ session('error') }}</p>@endif

    <section id="ws-mine" hidden>
        <div class="ws-h"><h2>{{ __('My websites') }}</h2><span id="ws-count"></span></div>
        <div class="ws-list" id="ws-orders"></div>
    </section>

    <section>
        @if ($sites->isEmpty())
            <div class="ws-none"><span class="ws-face">{!! $ico($icons['site'], 25) !!}</span><b>{{ __('New websites are on the way') }}</b>{{ __('Nothing is on sale yet. Please check again soon.') }}</div>
        @else
            <div class="ws-h"><h2>{{ __('Choose a website') }}</h2><span id="ws-n"></span></div>
            @if ($cats->count() > 1)
                <div class="ws-cats" role="group" aria-label="{{ __('Kind of website') }}"><button type="button" data-cat="" aria-pressed="true">{{ __('All') }}</button>@foreach ($cats as $c)<button type="button" data-cat="{{ $c }}" aria-pressed="false">{{ $c }}</button>@endforeach</div>
            @endif
            <div class="ws-grid">
                @foreach ($sites as $s)
                    <button type="button" class="ws-item" data-id="{{ $s['id'] }}" data-in="{{ $s['category'] }}" style="--i:{{ min($loop->index, 8) }}">
                        <span class="ws-shot"><img src="{{ $s['pictures'][0] ?? '' }}" alt="" loading="{{ $loop->index < 4 ? 'eager' : 'lazy' }}" decoding="async">@if ($s['left'] === 0)<span class="ws-few">{{ __('Sold out') }}</span>@elseif ($s['left'] !== null && $s['left'] <= 3)<span class="ws-few">{{ __('Only :n left', ['n' => $s['left']]) }}</span>@endif</span>
                        <b>{{ $s['name'] }}</b><small>{{ $s['short'] ?: $s['category'] }}</small><em>{{ count($s['prices']) > 1 ? __('From') . ' ' : '' }}{{ $symbol . number_format(min($s['prices'])) }}</em>
                    </button>
                @endforeach
            </div>
        @endif
    </section>
</div>

<dialog class="wss" id="ws-sheet" aria-labelledby="ws-title">
    <div class="wss-top"><h2 id="ws-title" tabindex="-1" autofocus></h2><button type="button" class="ws-round" id="ws-share" aria-label="{{ __('Share') }}">{!! $ico($icons['share'], 17) !!}</button><button type="button" class="ws-round" id="ws-x" aria-label="{{ __('Close') }}">{!! $ico($icons['x']) !!}</button></div>
    <div class="wss-body" id="ws-body"></div>
    <div class="wss-foot" id="ws-foot"></div>
</dialog>

<dialog class="wsd" id="ws-demo" aria-labelledby="ws-dname">
    <div class="wsd-bar"><b id="ws-dname"></b><button type="button" id="ws-dp" aria-label="{{ __('See it on a phone') }}">{!! $ico($icons['phone'], 18) !!}</button><button type="button" id="ws-dc" aria-label="{{ __('See it on a computer') }}">{!! $ico($icons['pc'], 18) !!}</button><a id="ws-do" target="_blank" rel="noopener noreferrer" aria-label="{{ __('Open in a new tab') }}">{!! $ico($icons['out'], 17) !!}</a><button type="button" id="ws-dx" aria-label="{{ __('Close') }}">{!! $ico($icons['x']) !!}</button></div>
    <div class="wsd-view" id="ws-view"></div>
</dialog>
<div class="ws-toast" id="ws-toast" role="status" hidden></div>
@endsection

@push('scripts')
<script>window.WS = {{ \Illuminate\Support\Js::from(['sites' => $sites, 'orders' => $orders, 'balance' => $balance, 'symbol' => $symbol, 'csrf' => csrf_token(), 'home' => route('websites.index'), 'buy' => route('websites.purchase'), 'order' => url('/websites/order'), 'funds' => Route::has('wallet.index') ? route('wallet.index') : null, 'support' => Route::has('support.index') ? route('support.index') : null, 'icons' => array_map(fn ($d) => $ico($d, 17), $icons)]) }};</script>
@verbatim
<script>
(() => {
    const $ = (id) => document.getElementById(id), sheet = $('ws-sheet'), body = $('ws-body'), foot = $('ws-foot');
    const el = (tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text !== undefined && text !== null) n.textContent = text; return n; };
    const icon = (name, cls) => { const s = el('span', cls || ''); s.innerHTML = WS.icons[name]; return s; };   // our own drawings only
    const cash = (n) => WS.symbol + Number(n).toLocaleString('en-US');
    const button = (cls, text, act) => { const b = el('button', cls, text); b.type = 'button'; b.addEventListener('click', act); return b; };
    let balance = WS.balance, orders = WS.orders, busy = false, tap = null, clock = null;

    function toast(text) { const t = $('ws-toast'); if (sheet.open) sheet.append(t); else document.body.append(t); t.textContent = text; t.hidden = false; clearTimeout(clock); clock = setTimeout(() => { t.hidden = true; }, 3500); }
    async function send(url, data) {
        const r = await fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': WS.csrf }, body: JSON.stringify(data || {}) }).catch(() => null);
        const b = r ? await r.json().catch(() => null) : null;
        if (r && (r.status === 401 || r.status === 419)) return { clear: true, message: 'You were signed out. Reload the page and log in.' };
        if (!b || r.status >= 500) return { clear: false, message: 'We did not get an answer. Reload and check My websites before you try again.' };
        return r.ok ? { ok: true, clear: true, ...b.data } : { clear: true, code: b.code, message: b.errors ? Object.values(b.errors)[0][0] : b.message || 'That did not work. Please try again.' };
    }
    function took(r) {
        balance = r.balance.amount; document.querySelectorAll('[data-wallet-balance]').forEach((n) => { n.textContent = r.balance.formatted; });
        const i = orders.findIndex((o) => o.ref === r.order.ref); if (i < 0) orders.unshift(r.order); else orders[i] = r.order; mine();
    }
    function open(title, share) { $('ws-title').textContent = title; $('ws-share').hidden = !share; body.replaceChildren(); foot.replaceChildren(); foot.hidden = false; body.scrollTop = 0; if (!sheet.open) sheet.showModal(); }
    const bad = (text, funds) => { foot.querySelector('.ws-bad')?.remove(); if (!text) return; const p = el('p', 'ws-bad'); p.setAttribute('role', 'alert'); p.append(el('span', null, text)); if (funds && WS.funds) { const a = el('a', null, 'Add funds'); a.href = WS.funds; p.append(a); } foot.prepend(p); };
    const table = (rows) => { const d = el('dl', 'ws-sum'); rows.filter((r) => r[1]).forEach(([a, b]) => { const x = el('div'), dd = el('dd'); dd.append(b); x.append(el('dt', null, a), dd); d.append(x); }); return d; };
    const link = (url, text, cls) => { const a = el('a', cls || '', text); if (/^https?:\/\//i.test(url)) a.href = url; a.target = '_blank'; a.rel = 'noopener noreferrer'; return a; };

    /* ── One website ── */
    const WAYS = { files: ['file', 'Download the files', (s) => 'You put it on your own hosting' + (s.size ? ', ' + s.size + ' MB zip' : '')], setup: ['wand', 'Set it up for me', (s) => 'Online with your name in about ' + s.days + (s.days === 1 ? ' day' : ' days')] };
    const owned = (s) => orders.find((o) => o.site === s.id && o.kind === 'files' && o.status === 'done');
    function look(s, kind) {
        open(s.name, true); tap = null;
        const pics = el('div', 'ws-pics'); s.pictures.forEach((u, i) => { const m = el('img'); m.src = u; m.alt = s.name + ', picture ' + (i + 1); m.loading = i ? 'lazy' : 'eager'; pics.append(m); }); body.append(pics);
        if (s.short) body.append(el('p', 'ws-lead', s.short));
        if (s.demo) { const b = button('ws-btn is-line', '', () => demo(s)); b.append(icon('eye'), 'Try the demo'); body.append(b); }
        if (s.left === 0) { foot.append(button('ws-btn', 'Sold out', () => {})); foot.firstChild.disabled = true; }
        else {
            const kinds = Object.keys(s.prices); let now = kinds.includes(kind) ? kind : kinds[0];
            body.append(el('h3', null, kinds.length > 1 ? 'How do you want it?' : 'What you get'));
            const pick = el('div', 'ws-pick'), go = button('ws-btn', '', () => { const o = now === 'files' && owned(s); o ? bought(o) : now === 'setup' ? about(s) : confirm(s, 'files', {}); });
            const draw = () => { go.textContent = now === 'files' && owned(s) ? 'You own this, open it' : 'Continue, ' + cash(s.prices[now]); };
            kinds.forEach((k) => { const l = el('label'), i = el('input'), x = el('span'), t = el('span', 'ws-in'), [ic, name, say] = WAYS[k]; i.type = 'radio'; i.name = 'ws-kind'; i.value = k; i.checked = k === now; i.addEventListener('change', () => { now = k; draw(); }); t.append(el('b', null, name), el('small', null, say(s))); x.append(icon(ic, 'ws-face'), t, el('em', null, cash(s.prices[k]))); l.append(i, x); pick.append(l); });
            body.append(pick); draw(); foot.append(go);
        }
        if (s.includes.length) { const u = el('ul', 'ws-ticks'); s.includes.forEach((t) => { const l = el('li'); l.append(icon('tick'), el('span', null, t)); u.append(l); }); body.append(el('h3', null, 'What is inside'), u); }
        if (s.about) body.append(el('h3', null, 'About this website'), el('p', 'ws-text', s.about));
        $('ws-share').onclick = async () => { const url = WS.home + '?w=' + encodeURIComponent(s.slug); try { if (navigator.share) return await navigator.share({ title: s.name, url }); await navigator.clipboard.writeText(url); toast('Link copied'); } catch (e) { if (e.name !== 'AbortError') toast(url); } };
    }

    /* ── What we need for a setup ── */
    const ASK = [['business', 'Name on the website', 'Ada Foods', 80, 1], ['contact', 'WhatsApp number or email', '0803 000 0000', 80, 1], ['domain', 'Website address you want', 'adafoods.com', 120, 0], ['notes', 'Anything we should know', 'Your colours, what you sell, your opening hours', 2000, 0]];
    function form(values) {
        const f = el('form'); f.noValidate = true; f.id = 'ws-form';
        ASK.forEach(([k, name, hint, max, must]) => { const l = el('label', 'ws-f'), b = el('b', null, name + ' '), i = el(k === 'notes' ? 'textarea' : 'input'); if (!must) b.append(el('small', null, 'Optional')); i.name = k; i.maxLength = max; i.placeholder = hint; i.value = values[k] || ''; if (k === 'domain') { i.autocapitalize = 'none'; i.spellcheck = false; } l.append(b, i); f.append(l); });
        f.append(el('p', 'ws-note', 'Do not type passwords here. If we need your hosting, we will ask you how to do it safely.'));
        return f;
    }
    const read = (f) => Object.fromEntries(ASK.map(([k]) => [k, f.elements[k].value.trim()]));
    const missing = (d) => (!d.business ? 'Type the name for the website.' : !d.contact ? 'Type a WhatsApp number or email, so we can reach you.' : '');
    const kept = {};
    function about(s) {
        open('Tell us about your website'); const f = form(kept); body.append(f);
        const next = () => { const d = Object.assign(kept, read(f)), m = missing(d); if (m) return bad(m); confirm(s, 'setup', { ...d }); };
        f.addEventListener('submit', (e) => { e.preventDefault(); next(); });
        const g = el('div', 'ws-gap'); g.append(button('ws-btn', 'Continue', next), button('ws-btn is-soft', 'Go back', () => { Object.assign(kept, read(f)); look(s, 'setup'); })); foot.append(g);
    }

    function confirm(s, kind, details) {
        open('Check before you pay'); const price = s.prices[kind]; tap = (crypto.randomUUID ? crypto.randomUUID() : 'ws-' + Date.now() + '-' + Math.random().toString(36).slice(2, 12));
        body.append(table([['Website', s.name], ['You get', kind === 'files' ? 'The files, to download' : 'Set up and online'], ['Name on it', details.business], ['Address', details.domain], ['We reach you on', details.contact], ['Wallet', cash(Math.floor(balance))], ['Total', cash(price)]]));
        body.append(el('p', 'ws-note', kind === 'files' ? 'Files can be downloaded at once, so they cannot be returned. Try the demo first if you are not sure.' : 'You can cancel and get all your money back until we start working on it.'));
        const pay = button('ws-btn', 'Pay ' + cash(price), async () => {
            if (busy) return; busy = true; pay.disabled = back.disabled = true; pay.textContent = 'Paying…'; bad('');
            const ask = () => send(WS.buy, { site: s.id, kind, expected: price, request_id: tap, ...details }); let r = await ask();
            if (!r.clear) { await new Promise((ok) => setTimeout(ok, 2500)); r = await ask(); }   // the same order number: never a second charge
            busy = false;
            if (r.ok) { took(r); return bought(r.order, true); }
            pay.textContent = 'Pay ' + cash(price); back.disabled = false; pay.disabled = !r.clear || ['GONE', 'SOLD_OUT', 'PRICE_CHANGED'].includes(r.code); bad(r.message, r.code === 'INSUFFICIENT_FUNDS');
        }), back = button('ws-btn is-soft', 'Go back', () => (kind === 'setup' ? about(s) : look(s, kind)));
        const g = el('div', 'ws-gap'); g.append(pay, back); foot.append(g);
        if (balance < price) { bad('You need ' + cash(Math.ceil(price - balance)) + ' more in your wallet.', true); pay.disabled = true; }
    }

    /* ── Bought ones ── */
    const SAY = { waiting: 'Waiting', processing: 'We are on it', refunded: 'Refunded' }, word = (o) => SAY[o.status] || (o.kind === 'files' ? 'Yours' : 'Online');
    function mine() {
        $('ws-mine').hidden = !orders.length; $('ws-count').textContent = orders.length > 1 ? orders.length + ' bought' : '';
        $('ws-orders').replaceChildren(...orders.map((o) => { const b = button('ws-row', '', () => bought(o)), t = el('span', 'ws-in'); t.append(el('b', null, (o.details && o.details.business) || o.name), el('small', null, (o.kind === 'files' ? 'Files' : o.name) + ', ' + o.at)); b.append(icon(o.kind === 'files' ? 'file' : 'site', 'ws-face'), t, el('span', 'ws-pill ' + o.status, word(o))); return b; }));
    }
    function bought(o, fresh) {
        open(fresh ? 'All done' : (o.details && o.details.business) || o.name);
        if (fresh) { const y = el('div', 'ws-ok'), i = el('i'); i.append(icon('tick')); y.append(i, el('b', null, o.kind === 'files' ? 'It is yours' : 'We have your order'), el('span', null, o.kind === 'files' ? 'Download it now, or any time from My websites.' : 'You can follow it here in My websites.')); body.append(y); }
        const open_ = o.status === 'waiting' || o.status === 'processing', g = el('div', 'ws-gap');
        if (o.kind === 'setup' && o.status !== 'refunded') {
            const at = { waiting: 1, processing: 2, done: 3 }[o.status], u = el('ol', 'ws-steps');
            [['Paid', o.at], ['We set it up', at === 1 ? 'We start soon. It takes about ' + o.days + (o.days === 1 ? ' day.' : ' days.') : ''], ['Online', at === 3 ? '' : 'We email you when it is ready.']].forEach(([a, b], n) => { const l = el('li', n < at ? 'is-on' : ''), i = el('i'), d = el('div'); if (n < at) i.append(icon(n === 1 && at === 2 ? 'wand' : 'tick')); d.append(el('b', null, a)); if (b) d.append(el('small', null, b)); l.append(i, d); u.append(l); }); body.append(u);
        }
        if (o.reply) body.append(el('h3', null, 'Message from us'), el('p', 'ws-note', o.reply), el('h3', null, 'Your order'));
        const d = o.details || {};
        body.append(table([['Website', o.name], ['Online at', o.live ? link(o.live, o.live.replace(/^https?:\/\//, '')) : null], ['Name on it', d.business], ['Address you want', o.live ? null : d.domain], ['We reach you on', d.contact], ['Your notes', d.notes], [o.status === 'refunded' ? 'Returned to wallet' : 'Paid', o.total], ['Order', o.ref]]));
        if (o.live) g.append(link(o.live, 'Open my website', 'ws-btn'));
        if (o.download) { const a = el('a', 'ws-btn' + (o.live ? ' is-soft' : '')); a.href = o.download; a.append(icon('file'), 'Download the files'); g.append(a); }
        if (open_) g.append(button('ws-btn', 'Change my details', () => change(o)));
        if (o.status === 'waiting') g.append(button('ws-btn is-soft', 'Cancel and refund ' + o.total, function () { if (this.dataset.sure) return cancel(o, this); this.dataset.sure = 1; this.textContent = 'Tap again to cancel it'; }));
        if (o.status === 'done' && !o.download && !o.live) { body.append(el('p', 'ws-note', 'The file is not here right now. Write to support and we will send it to you.')); }
        if (WS.support && !open_ && o.status !== 'refunded') { const a = el('a', 'ws-btn is-soft', 'I need help'); a.href = WS.support; g.append(a); }
        if (g.children.length) foot.append(g); else foot.hidden = true;
    }
    async function cancel(o, b) { if (busy) return; busy = true; b.disabled = true; b.textContent = 'Cancelling…'; const r = await send(WS.order + '/' + o.ref + '/cancel'); busy = false; if (r.ok) { took(r); bought(r.order); return toast('Cancelled. Your money is back in your wallet.'); } b.hidden = true; bad(r.message); }
    function change(o) {
        open('Change my details'); const f = form(o.details); body.append(f);
        const save = button('ws-btn', 'Save', async () => { const d = read(f), m = missing(d); if (m) return bad(m); if (busy) return; busy = true; save.disabled = true; const r = await send(WS.order + '/' + o.ref + '/details', d); busy = false; save.disabled = false; if (!r.ok) return bad(r.message); took(r); bought(r.order); toast('Saved'); });
        f.addEventListener('submit', (e) => { e.preventDefault(); save.click(); });
        const g = el('div', 'ws-gap'); g.append(save, button('ws-btn is-soft', 'Go back', () => bought(o))); foot.append(g);
    }

    /* ── Demo: real width, made small to fit ── */
    let wide = innerWidth > 800;
    function fit() {
        const v = $('ws-view'), f = v.firstChild; if (!f) return; const W = v.clientWidth, H = v.clientHeight, w = wide ? Math.max(1280, W) : Math.min(390, W), z = Math.min(1, W / w);
        Object.assign(f.style, { width: w + 'px', height: H / z + 'px', transform: 'scale(' + z + ') translateX(-50%)' }); $('ws-dp').setAttribute('aria-pressed', !wide); $('ws-dc').setAttribute('aria-pressed', wide);
    }
    function demo(s) {
        const f = el('iframe'), here = new URL(s.demo).origin === location.origin; f.title = s.name;
        f.setAttribute('sandbox', 'allow-scripts allow-forms allow-popups' + (here ? '' : ' allow-same-origin')); f.referrerPolicy = 'no-referrer'; f.src = s.demo;   // a demo can never move or read this page
        $('ws-dname').textContent = s.name; $('ws-do').href = s.demo; $('ws-view').replaceChildren(f); $('ws-demo').showModal(); fit();
    }
    $('ws-dp').addEventListener('click', () => { wide = false; fit(); }); $('ws-dc').addEventListener('click', () => { wide = true; fit(); }); $('ws-dx').addEventListener('click', () => $('ws-demo').close()); addEventListener('resize', fit);
    $('ws-demo').addEventListener('close', () => $('ws-view').replaceChildren());

    $('ws-x').addEventListener('click', () => sheet.close());
    sheet.addEventListener('click', (e) => { if (e.target === sheet && !busy) sheet.close(); });
    sheet.addEventListener('cancel', (e) => { if (busy) e.preventDefault(); });
    const items = [...document.querySelectorAll('.ws-item')], chips = [...document.querySelectorAll('[data-cat]')], count = () => { const n = items.filter((i) => !i.hidden).length; if ($('ws-n')) $('ws-n').textContent = n + (n === 1 ? ' website' : ' websites'); };
    items.forEach((i) => i.addEventListener('click', () => look(WS.sites.find((s) => s.id === Number(i.dataset.id)))));
    chips.forEach((c) => c.addEventListener('click', () => { chips.forEach((x) => x.setAttribute('aria-pressed', x === c)); items.forEach((i) => { i.hidden = !!c.dataset.cat && i.dataset.in !== c.dataset.cat; }); count(); }));
    mine(); count();
    const want = new URLSearchParams(location.search).get('w'), s = want && WS.sites.find((x) => x.slug === want); if (s) look(s);
})();
</script>
@endverbatim
@endpush