@extends('layouts.app')

@section('title', __('Transactions'))

@section('content')
@php
    $logos = is_file($file = resource_path('brand-logos.php')) ? require $file : [];

    // Sizes are set inline so site-wide icon rules cannot shrink them.
    $svg  = fn (string $d, int $n, string $how) => '<svg viewBox="0 0 24 24" width="' . $n . '" height="' . $n . '" style="display:block;flex-shrink:0;width:' . $n . 'px !important;height:' . $n . 'px !important;max-width:none !important" ' . $how . ' aria-hidden="true">' . $d . '</svg>';
    $line = fn (string $d, int $n = 16) => $svg($d, $n, 'fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"');
    $down = $line('<path d="m6 9 6 6 6-6"/>', 16);
    $tick = $line('<path d="m5 12.500 4.500 4.500L19 7.500"/>', 17);

    $types = ['all' => __('All transactions'), 'in' => __('Money in'), 'out' => __('Money out'), 'topup' => __('Top-ups'), 'purchase' => __('Purchases'), 'refund' => __('Refunds')];
    $dates = ['all' => __('Any time'), 'today' => __('Today'), '7' => __('Last 7 days'), '30' => __('Last 30 days'), 'month' => __('This month')];
    $picks = ['type' => [__('Type'), $types, $type], 'date' => [__('Date'), $dates, $date]];
    $address = fn (array $with = []) => route('transactions.index', array_filter($with + ['type' => $type, 'date' => $date, 'q' => $search], fn ($v) => $v !== 'all' && $v !== ''));
    $filtered = $type !== 'all' || $date !== 'all' || $search !== '';

    $arrow = ['in' => '<path d="M12 5v14M6 13l6 6 6-6"/>', 'out' => '<path d="M12 19V5M6 11l6-6 6 6"/>', 'back' => '<path d="M4 8v5h5"/><path d="M4.500 13A8 8 0 1 0 7 6.300L4 9"/>', 'bag' => '<path d="M6.500 8h11l1.200 10.400A2.300 2.300 0 0 1 16.400 21H7.600a2.300 2.300 0 0 1-2.300-2.600z"/><path d="M9 10.500V7a3 3 0 0 1 6 0v3.500"/>'];
    $kinds = [
        'topup'    => [__('Wallet top-up'), 'in'],
        'purchase' => [__('Purchase'), 'bag'],
        'refund'   => [__('Refund'), 'back'],
        'reversal' => [__('Refund'), 'back'],
        'adjust'   => [__('Adjustment'), null],
    ];

    // Name, icon and logo for each row, worked out once.
    $items = collect($tx)->map(function ($t) use ($kinds, $logos) {
        [$name, $icon] = $kinds[$t['type']] ?? [ucfirst(str_replace(['_', '-'], ' ', (string) $t['type'])), null];
        $logo = null;
        if (in_array($t['type'], ['purchase', 'refund', 'reversal'], true)) {
            foreach (preg_split('/[^a-z0-9]+/', mb_strtolower((string) $t['note']), -1, PREG_SPLIT_NO_EMPTY) as $word) {
                // "line" and "signal" are also ordinary words, so they never pick a logo.
                if (isset($logos[$word]) && ! in_array($word, ['line', 'signal', 'wise', 'steam'], true)) { $logo = $word; break; }
            }
        }

        return $t + ['name' => $name ?: __('Transaction'), 'icon' => $icon ?? ($t['credit'] ? 'in' : 'out'), 'logo' => $logo];
    });
@endphp

<style>
    /* ── Transactions: phone first, colours come from the layout ── */
    .tr { display:grid; grid-template-columns:minmax(0,1fr); gap:12px; color:var(--ink); }
    .tr, .tr *, .trs, .trs * { box-sizing:border-box; }
    .tr [hidden], .trs [hidden], .tr-toast[hidden] { display:none !important; }
    .tr p, .trs p, .trs h2 { margin:0; }
    .tr a, .trs a { text-decoration:none; }
    .tr button, .trs button { font-family:inherit; cursor:pointer; -webkit-tap-highlight-color:transparent; touch-action:manipulation; }
    .tr-num { font-variant-numeric:tabular-nums; letter-spacing:-.02em; }
    @media (min-width:640px) { .tr { max-width:640px; margin:0 auto; } }

    /* Balance */
    .tr-top { position:relative; isolation:isolate; overflow:hidden; padding:17px 17px 14px; border-radius:24px; background:var(--night); color:#fff; animation:tr-rise .5s var(--ease) backwards; }
    .tr-top::before { content:""; position:absolute; z-index:-1; width:170px; height:170px; right:-60px; top:-86px; border-radius:50%; background:var(--blue); opacity:.9; animation:tr-float 8s ease-in-out infinite; }
    .tr-main { display:flex; align-items:center; justify-content:space-between; gap:12px; }
    .tr-main > div { min-width:0; }
    .tr-top small { display:block; font-size:12px; font-weight:500; line-height:1.4; color:rgba(255,255,255,.72); }
    .tr-main b { display:block; font-size:clamp(24px, 7.6vw, 30px); font-weight:800; line-height:1.3; overflow-wrap:anywhere; }
    .tr-add { display:inline-flex; align-items:center; flex-shrink:0; height:38px; padding:0 15px; border-radius:19px; background:#fff; color:#b3390f !important; font-size:12.5px; font-weight:700; transition:transform .15s; }
    .tr-add:active { transform:scale(.96); }
    .tr-two { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:8px; margin-top:12px; }
    .tr-two div { display:flex; align-items:center; gap:9px; min-width:0; padding:9px 11px 9px 9px; border-radius:15px; background:rgba(255,255,255,.1); }
    .tr-two i { display:grid; place-items:center; width:30px; height:30px; flex-shrink:0; border-radius:50%; background:rgba(255,255,255,.14); }
    .tr-two span { min-width:0; }
    .tr-two b { display:block; overflow:hidden; font-size:13px; font-weight:700; line-height:1.4; text-overflow:ellipsis; white-space:nowrap; }
    .tr-two small { font-size:11px; }

    /* Search and the two selection boxes */
    .tr-find { display:flex; align-items:center; gap:9px; height:46px; margin:0; padding:0 6px 0 15px; border:1.5px solid var(--line); border-radius:23px; background:var(--surface); color:var(--muted); transition:border-color .2s, box-shadow .2s; }
    .tr-find:focus-within { border-color:var(--blue); box-shadow:0 0 0 4px var(--blue-t); }
    .tr .tr-find input[type="search"] { flex:1; min-width:0; height:100%; margin:0; padding:0; border:0; outline:0; background:transparent; box-shadow:none; color:var(--ink); font-size:16px; font-weight:500; -webkit-appearance:none; appearance:none; }
    .tr .tr-find input::placeholder { color:var(--muted); opacity:.85; font-size:13.5px; font-weight:400; }
    .tr .tr-find input::-webkit-search-cancel-button { display:none; }
    .tr-find button, .tr-find a { display:inline-flex; align-items:center; height:34px; padding:0 13px; border:0; border-radius:17px; background:var(--bg); color:var(--ink); font-size:12px; font-weight:700; }
    .tr-pair { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:9px; }
    .tr-box { display:flex; align-items:center; gap:8px; width:100%; min-width:0; height:50px; padding:0 12px 0 14px; border:1.5px solid var(--line); border-radius:16px; background:var(--surface); color:var(--ink); text-align:left; transition:border-color .2s, transform .15s; }
    .tr-box:active { transform:scale(.98); }
    .tr-box.is-on { border-color:var(--blue); }
    .tr-box > svg { color:var(--muted); }
    .tr-box span { flex:1; min-width:0; }
    .tr-box small { display:block; font-size:11px; line-height:1.3; color:var(--muted); }
    .tr-box b { display:block; overflow:hidden; font-size:13px; font-weight:600; line-height:1.35; text-overflow:ellipsis; white-space:nowrap; }

    /* List */
    .tr-list { transition:opacity .2s; }
    .tr-list.is-busy { opacity:.45; pointer-events:none; }
    .tr-day { margin:8px 2px 7px !important; font-size:12.5px; font-weight:700; }
    .tr-day:first-child { margin-top:2px !important; }
    .tr-group { border:1px solid var(--line); border-radius:22px; background:var(--surface); overflow:hidden; }
    .tr-group + .tr-day { margin-top:14px !important; }
    .tr-row { display:flex; align-items:center; gap:11px; width:100%; min-width:0; min-height:60px; padding:9px 13px 9px 12px; border:0; background:transparent; color:var(--ink); text-align:left; animation:tr-in .32s var(--ease) backwards; animation-delay:calc(var(--i, 0) * 22ms); transition:background .2s; }
    .tr-row + .tr-row { border-top:1px solid var(--line); }
    .tr-row:active { background:var(--bg); }
    @media (hover:hover) { .tr-row:hover { background:var(--bg); } }
    .tr-face { display:grid; place-items:center; width:38px; height:38px; flex-shrink:0; border-radius:50%; background:var(--peach); color:var(--accent); }
    .tr-face.is-in { background:var(--mint-t); color:var(--mint); }
    .tr-face.has-logo { box-shadow:inset 0 0 0 1px rgba(255,255,255,.16); }
    .tr-text { flex:1; min-width:0; }
    .tr-text b { display:block; overflow:hidden; font-size:13px; font-weight:600; line-height:1.4; text-overflow:ellipsis; white-space:nowrap; }
    .tr-text small { display:block; overflow:hidden; margin-top:1px; font-size:11.5px; line-height:1.4; color:var(--muted); text-overflow:ellipsis; white-space:nowrap; }
    .tr-end { display:grid; justify-items:end; gap:2px; flex-shrink:0; }
    .tr-end b { font-size:13px; font-weight:700; }
    .tr-end b.is-in { color:var(--mint); }
    .tr-end small { font-size:11px; color:var(--muted); }
    .tr-pill { padding:1px 8px; border-radius:10px; background:rgba(245,165,36,.16); color:#92560a; font-size:10.5px; font-weight:700; line-height:1.65; white-space:nowrap; }
    .dark .tr-pill { color:#fbbf24; }
    .tr-pill.is-ok { background:var(--mint-t); color:var(--mint); }

    .tr-none { display:grid; justify-items:center; gap:5px; padding:38px 20px; border:1px solid var(--line); border-radius:22px; background:var(--surface); text-align:center; font-size:12.5px; line-height:1.5; color:var(--muted); }
    .tr-none .tr-face { width:52px; height:52px; margin-bottom:5px; }
    .tr-none b { font-size:14px; font-weight:700; color:var(--ink); }
    .tr-go { display:flex; align-items:center; justify-content:center; height:42px; margin-top:9px; padding:0 20px; border:0; border-radius:21px; background:var(--blue); color:#fff !important; font-size:12.5px; font-weight:700; }

    .tr-pages { display:grid; grid-template-columns:1fr auto 1fr; align-items:center; gap:10px; }
    .tr-pages a { display:inline-flex; align-items:center; justify-content:center; height:42px; padding:0 18px; border:1px solid var(--line); border-radius:21px; background:var(--surface); color:var(--accent); font-size:12.5px; font-weight:700; }
    .tr-pages a:first-child { justify-self:start; }
    .tr-pages a:last-child { justify-self:end; }
    .tr-pages small { grid-column:2; font-size:12px; font-weight:600; color:var(--muted); }

    /* Slide-up card */
    .trs { position:fixed; inset:auto 0 0; width:100%; max-width:none; max-height:88vh; max-height:88dvh; margin:0; padding:9px 16px calc(16px + env(safe-area-inset-bottom, 0px)); border:0; border-radius:26px 26px 0 0; overflow-y:auto; overscroll-behavior:contain; background:var(--surface); color:var(--ink); }
    .trs::before { content:""; display:block; width:44px; height:5px; margin:0 auto 10px; border-radius:5px; background:var(--line); }
    .trs[open] { animation:tr-up .36s var(--ease); }
    .trs::backdrop { background:rgba(8,8,12,.55); animation:tr-fade .25s ease; }
    @media (min-width:640px) { .trs { inset:0; width:390px; height:max-content; margin:auto; padding-top:16px; border-radius:26px; } .trs::before { display:none; } .trs[open] { animation-name:tr-rise; } }
    .trs-top { display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:10px; }
    .trs h2 { min-width:0; outline:0; font-size:15px; font-weight:800; letter-spacing:-.02em; }
    .trs-x { display:grid; place-items:center; width:36px; height:36px; flex-shrink:0; border:0; border-radius:50%; background:var(--bg); color:var(--ink); }
    .trs-pick { display:flex; align-items:center; justify-content:space-between; gap:10px; min-height:50px; margin-bottom:7px; padding:0 15px; border:1.5px solid var(--line); border-radius:16px; color:var(--ink) !important; font-size:13px; font-weight:600; }
    .trs-pick svg { color:var(--accent); }
    .trs-pick[aria-current] { border-color:var(--blue); background:var(--blue-t); }
    .trs-sum { display:grid; justify-items:center; gap:3px; margin:0 0 13px; text-align:center; }
    .trs-sum .tr-face { width:50px; height:50px; margin-bottom:5px; }
    .trs-sum b { font-size:24px; font-weight:800; line-height:1.3; overflow-wrap:anywhere; }
    .trs-sum b.is-in { color:var(--mint); }
    .trs dl { margin:0; padding:2px 6px 2px 14px; border-radius:16px; background:var(--bg); font-size:12.5px; }
    .trs dl div { display:flex; align-items:center; justify-content:space-between; gap:14px; min-height:42px; padding:5px 0; }
    .trs dl div + div { border-top:1px solid var(--line); }
    .trs dt { flex-shrink:0; color:var(--muted); }
    .trs dd { display:flex; align-items:center; gap:7px; min-width:0; margin:0; padding-right:8px; font-weight:700; text-align:right; }
    .trs dd > span { min-width:0; overflow-wrap:anywhere; }
    .trs dd.has-copy { padding-right:0; }
    .tr-copy { display:grid; place-items:center; width:34px; height:34px; flex-shrink:0; border:0; border-radius:50%; background:var(--surface); color:var(--accent); }
    .tr-copy:active { transform:scale(.9); }

    .tr-toast { position:fixed; left:50%; bottom:calc(var(--tabbar) + env(safe-area-inset-bottom, 0px) + 14px); z-index:210; width:max-content; max-width:calc(100% - 32px); padding:12px 18px; border-radius:22px; background:#18181b; color:#fff; font-size:12.5px; font-weight:600; text-align:center; transform:translateX(-50%); box-shadow:0 0 0 1px rgba(255,255,255,.1), 0 18px 40px -12px rgba(0,0,0,.5); animation:tr-toast .3s var(--ease); }

    .tr button:focus-visible, .tr a:focus-visible, .trs button:focus-visible, .trs a:focus-visible { outline:3px solid var(--accent); outline-offset:-3px; }

    @keyframes tr-rise  { from { opacity:0; transform:translateY(12px); } }
    @keyframes tr-in    { from { opacity:0; transform:translateY(6px); } }
    @keyframes tr-up    { from { transform:translateY(100%); } }
    @keyframes tr-fade  { from { opacity:0; } }
    @keyframes tr-float { 50% { transform:translate(-7px, 8px); } }
    @keyframes tr-toast { from { opacity:0; transform:translate(-50%, 12px); } }
    @media (prefers-reduced-motion: reduce) { .tr *, .tr *::before, .trs, .tr-toast { animation:none !important; transition:none !important; } }
</style>

<div class="tr">
    <section class="tr-top">
        <div class="tr-main">
            <div><small>{{ __('Wallet balance') }}</small><b class="tr-num" data-wallet-balance>{{ $balance }}</b></div>
            @if (\Illuminate\Support\Facades\Route::has('wallet.index'))<a href="{{ route('wallet.index') }}" class="tr-add" data-nav>{{ __('Add funds') }}</a>@endif
        </div>
        <div class="tr-two">
            <div><i>{!! $line($arrow['in'], 15) !!}</i><span><small>{{ __('Added') }}</small><b class="tr-num">{{ $in }}</b></span></div>
            <div><i>{!! $line($arrow['out'], 15) !!}</i><span><small>{{ __('Spent') }}</small><b class="tr-num">{{ $out }}</b></span></div>
        </div>
    </section>

    <form class="tr-find" method="get" action="{{ route('transactions.index') }}" role="search">
        {!! $line('<circle cx="11" cy="11" r="6.500"/><path d="m16 16 4.500 4.500"/>', 18) !!}
        <input type="search" name="q" value="{{ $search }}" maxlength="60" autocomplete="off" autocapitalize="none" autocorrect="off" spellcheck="false" enterkeyhint="search" placeholder="{{ __('Search reference or details') }}" aria-label="{{ __('Search transactions') }}">
        @if ($type !== 'all')<input type="hidden" name="type" value="{{ $type }}">@endif
        @if ($date !== 'all')<input type="hidden" name="date" value="{{ $date }}">@endif
        <button type="submit" id="tr-submit" @if ($search !== '') hidden @endif>{{ __('Search') }}</button>
        @if ($search !== '')<a href="{{ $address(['q' => '']) }}" id="tr-clear">{{ __('Clear') }}</a>@endif
    </form>

    <div class="tr-pair">
        @foreach ($picks as $key => [$label, $choices, $now])
            <button type="button" class="tr-box {{ $now !== 'all' ? 'is-on' : '' }}" data-sheet="tr-{{ $key }}" aria-haspopup="dialog"><span><small>{{ $label }}</small><b>{{ $choices[$now] }}</b></span>{!! $down !!}</button>
        @endforeach
    </div>

    <div class="tr-list" id="tr-list">
        @php $day = null; @endphp
        @foreach ($items as $i => $t)
            @if ($t['day'] !== $day)
                @if ($day !== null)</div>@endif
                @php $day = $t['day']; @endphp
                <p class="tr-day">{{ $day }}</p>
                <div class="tr-group">
            @endif
            <button type="button" class="tr-row" data-i="{{ $i }}" style="--i:{{ min($i, 12) }}" aria-haspopup="dialog">
                @if ($t['logo'])
                    <span class="tr-face has-logo" style="background:{{ $logos[$t['logo']][0] }};color:{{ $logos[$t['logo']][1] }}">{!! $svg('<path d="' . $logos[$t['logo']][2] . '"/>', 20, 'fill="currentColor"') !!}</span>
                @else
                    <span class="tr-face {{ $t['credit'] ? 'is-in' : '' }}">{!! $line($arrow[$t['icon']], 18) !!}</span>
                @endif
                <span class="tr-text"><b>{{ $t['name'] }}</b><small>{{ $t['time'] }} · {{ $t['note'] ?: $t['ref'] }}</small></span>
                <span class="tr-end"><b class="tr-num {{ $t['credit'] && $t['settled'] ? 'is-in' : '' }}">{{ $t['amount'] }}</b>@if (! $t['settled'])<span class="tr-pill">{{ $t['status'] }}</span>@elseif ($t['balance'])<small class="tr-num">{{ __('Bal') }} {{ $t['balance'] }}</small>@endif</span>
            </button>
        @endforeach
        @if ($day !== null)
            </div>
        @else
            <div class="tr-none">
                <span class="tr-face">{!! $line('<path d="M7 5 3.500 8.500 7 12"/><path d="M3.500 8.500H17"/><path d="m17 19 3.500-3.500L17 12"/><path d="M20.500 15.500H7"/>', 22) !!}</span>
                @if ($filtered)
                    <b>{{ __('Nothing found') }}</b>{{ __('Try another word, type or date.') }}
                    <a href="{{ route('transactions.index') }}" class="tr-go" data-nav>{{ __('Clear filters') }}</a>
                @else
                    <b>{{ __('No transactions yet') }}</b>{{ __('Money you add and spend will show up here.') }}
                    @if (\Illuminate\Support\Facades\Route::has('wallet.index'))<a href="{{ route('wallet.index') }}" class="tr-go" data-nav>{{ __('Add funds') }}</a>@endif
                @endif
            </div>
        @endif
    </div>

    @if ($paginator->hasPages())
        <nav class="tr-pages" aria-label="{{ __('Pages') }}">
            @if (! $paginator->onFirstPage())<a href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('Newer') }}</a>@else<span></span>@endif
            <small class="tr-num">{{ __('Page :a of :b', ['a' => $paginator->currentPage(), 'b' => $paginator->lastPage()]) }}</small>
            @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('Older') }}</a>@else<span></span>@endif
        </nav>
    @endif
</div>

@foreach ($picks as $key => [$label, $choices, $now])
    <dialog class="trs" id="tr-{{ $key }}" aria-labelledby="trh-{{ $key }}">
        <div class="trs-top"><h2 id="trh-{{ $key }}" tabindex="-1" autofocus>{{ $label }}</h2><button type="button" class="trs-x" aria-label="{{ __('Close') }}">{!! $line('<path d="M6 6l12 12M18 6 6 18"/>', 16) !!}</button></div>
        @foreach ($choices as $value => $name)
            <a href="{{ $address([$key => (string) $value]) }}" class="trs-pick" @if ((string) $value === $now) aria-current="true" @endif>{{ $name }}@if ((string) $value === $now){!! $tick !!}@endif</a>
        @endforeach
    </dialog>
@endforeach

<dialog class="trs" id="tr-one" aria-labelledby="tr-name">
    <div class="trs-top"><h2 id="tr-name" tabindex="-1" autofocus></h2><button type="button" class="trs-x" aria-label="{{ __('Close') }}">{!! $line('<path d="M6 6l12 12M18 6 6 18"/>', 16) !!}</button></div>
    <div class="trs-sum" id="tr-sum"></div>
    <dl id="tr-dl"></dl>
</dialog>

<div id="tr-toast" class="tr-toast" role="status" aria-live="polite" hidden></div>
<template id="tr-copy-ico">{!! $line('<rect x="9" y="9" width="11" height="11" rx="2.500"/><path d="M5 15h-.500A1.500 1.500 0 0 1 3 13.500v-9A1.500 1.500 0 0 1 4.500 3h9A1.500 1.500 0 0 1 15 4.500V5"/>', 15) !!}</template>
@endsection

@push('scripts')
<script>window.WALLET_LOG = {{ \Illuminate\Support\Js::from($items->values()->all()) }};</script>
@verbatim
<script>
(function () {
    const rows = window.WALLET_LOG || [], $ = (id) => document.getElementById(id), list = $('tr-list'), one = $('tr-one');
    const sheets = [...document.querySelectorAll('.trs')];
    document.body.append(...sheets, $('tr-toast'));   // above the bottom nav on iPhones

    function el(tag, cls, text) { const n = document.createElement(tag); if (cls) n.className = cls; if (text != null) n.textContent = text; return n; }

    let toastTimer;
    function toast(text) {
        const t = $('tr-toast'); t.textContent = text; t.hidden = false;
        (one.open ? one : document.body).append(t);
        clearTimeout(toastTimer); toastTimer = setTimeout(() => { t.hidden = true; }, 2200);
    }

    sheets.forEach((s) => {
        s.querySelector('.trs-x').addEventListener('click', () => s.close());
        s.addEventListener('click', (e) => { if (e.target === s) s.close(); });
    });
    document.querySelectorAll('.tr-box').forEach((b) => b.addEventListener('click', () => $(b.dataset.sheet).showModal()));

    // Fade the list while the next one loads.
    const busy = () => list.classList.add('is-busy');
    document.querySelectorAll('.trs-pick').forEach((a) => a.addEventListener('click', (e) => {
        if (e.metaKey || e.ctrlKey || e.shiftKey) return;
        if (a.hasAttribute('aria-current')) e.preventDefault(); else busy();
        a.closest('dialog').close();
    }));
    document.querySelectorAll('.tr-pages a').forEach((a) => a.addEventListener('click', busy));
    document.querySelector('.tr-find').addEventListener('submit', busy);
    window.addEventListener('pageshow', () => list.classList.remove('is-busy'));   // back button

    // Clear turns back into Search as soon as the word changes.
    const q = document.querySelector('.tr-find [name="q"]'), first = q.value;
    q.addEventListener('input', () => { if ($('tr-clear')) { const same = q.value === first; $('tr-clear').hidden = !same; $('tr-submit').hidden = same; } });

    function line(name, value, node, copy) {
        const d = el('div'), dd = el('dd'); dd.append(node || el('span', null, value));
        if (copy) {
            const b = el('button', 'tr-copy'); b.type = 'button'; b.setAttribute('aria-label', 'Copy ' + name.toLowerCase());
            b.append(document.importNode($('tr-copy-ico').content, true));
            b.addEventListener('click', async () => { try { await navigator.clipboard.writeText(value); toast('Copied'); } catch (e) { toast('Could not copy'); } });
            dd.classList.add('has-copy'); dd.append(b);
        }
        d.append(el('dt', null, name), dd); return d;
    }

    list.addEventListener('click', (e) => {
        const b = e.target.closest('.tr-row'), t = b && rows[Number(b.dataset.i)];
        if (!t) return;
        $('tr-name').textContent = t.name;
        $('tr-sum').replaceChildren(b.querySelector('.tr-face').cloneNode(true), el('b', 'tr-num' + (t.credit && t.settled ? ' is-in' : ''), t.amount));
        const out = [line('Status', '', el('span', 'tr-pill' + (t.settled ? ' is-ok' : ''), t.status))];
        if (t.note) out.push(line('Details', t.note));
        out.push(line('Date', t.when));
        if (t.balance) out.push(line('Balance after', t.balance));
        out.push(line('Reference', t.ref, null, true));
        $('tr-dl').replaceChildren(...out);
        one.showModal(); one.scrollTop = 0;
    });
})();
</script>
@endverbatim
@endpush