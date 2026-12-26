@extends('layouts.app')

@section('title', __('AI Playground'))

@section('content')
@php
    // Sizes are set inline so site-wide icon rules cannot shrink them.
    $line = fn (string $d, int $n = 16) => '<svg viewBox="0 0 24 24" width="' . $n . '" height="' . $n . '" style="display:block;flex-shrink:0;width:' . $n . 'px !important;height:' . $n . 'px !important;max-width:none !important" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
    $icons = [
        'image'      => '<rect x="3.500" y="4.500" width="17" height="15" rx="3.500"/><circle cx="9" cy="10" r="1.600"/><path d="m4.500 17.500 4.700-4.300 3 2.700 3.300-3.400 4.500 4.500"/>',
        'background' => '<circle cx="6.500" cy="7" r="2.600"/><circle cx="6.500" cy="17" r="2.600"/><path d="M8.600 8.500 20 17M8.600 15.500 20 7"/>',
        'voice'      => '<path d="M4 10v4M8 6.500v11M12 4v16M16 8v8M20 10.500v3"/>',
    ];
    $tools = array_filter([
        'image'      => $prices['image'] !== null || $prices['image_hd'] !== null ? __('Create picture') : null,
        'background' => $prices['background'] !== null ? __('Remove background') : null,
        'voice'      => $prices['voice'] !== null || $prices['voice_hd'] !== null ? __('Text to voice') : null,
    ]);
    $down = '<path d="M12 4v11M7 10.500l5 5 5-5M5 20h14"/>';
@endphp

<style>
    /* ── AI Playground: phone first, colours come from the layout ── */
    .pg { position:relative; display:grid; grid-template-columns:minmax(0,1fr); gap:18px; color:var(--ink); }
    .pg, .pg * { box-sizing:border-box; }
    .pg [hidden] { display:none !important; }
    .pg p, .pg h2 { margin:0; }
    .pg a { text-decoration:none; }
    .pg button { font-family:inherit; cursor:pointer; -webkit-tap-highlight-color:transparent; touch-action:manipulation; }
    .pg-num { font-variant-numeric:tabular-nums; letter-spacing:-.02em; }
    .pg-hist { position:absolute; top:-41px; right:0; display:inline-flex; align-items:center; gap:5px; height:32px; font-size:12.5px; font-weight:600; color:var(--accent); }
    @media (max-width:1023px) { .app-wa { display:none; } }
    @media (min-width:640px) { .pg { max-width:560px; margin:0 auto; } }
    @media (min-width:1024px) { .pg { grid-template-columns:minmax(0,1fr) 360px; gap:28px; align-items:start; max-width:980px; margin:0; } .pg-hist { display:none; } }

    .pg-card { min-width:0; padding:13px 13px 15px; border:1px solid var(--line); border-radius:24px; background:var(--surface); animation:pg-rise .5s var(--ease) backwards; }
    .pg-tabs { display:flex; gap:7px; margin:0 -13px 13px; padding:0 13px; overflow-x:auto; scrollbar-width:none; }
    .pg-tabs::-webkit-scrollbar { display:none; }
    .pg-tab { display:inline-flex; align-items:center; gap:7px; flex-shrink:0; height:40px; padding:0 15px 0 12px; border:1px solid var(--line); border-radius:20px; background:transparent; color:var(--muted); font-size:12.5px; font-weight:600; white-space:nowrap; transition:background .2s, color .2s, border-color .2s, transform .15s; }
    .pg-tab:active { transform:scale(.96); }
    .pg-tab[aria-pressed="true"] { border-color:transparent; background:var(--peach); color:var(--accent); font-weight:700; }

    .pg-body { display:grid; grid-template-columns:minmax(0,1fr); gap:13px; }
    .pg-part { display:grid; grid-template-columns:minmax(0,1fr); gap:13px; animation:pg-in .35s var(--ease); }
    .pg .pg-label { display:flex; align-items:baseline; justify-content:space-between; gap:8px; margin:0 0 6px 2px; font-size:12.5px; font-weight:700; letter-spacing:-.01em; line-height:1.4; color:var(--ink); }
    .pg-label small { font-size:11.5px; font-weight:500; letter-spacing:0; color:var(--muted); }
    /* 16px typed text, so iPhones do not zoom */
    .pg textarea { display:block; width:100%; min-height:104px; margin:0; padding:11px 13px; border:1.5px solid var(--line); border-radius:16px; outline:0; background:var(--surface); box-shadow:none; color:var(--ink); font:500 16px/1.5 inherit; font-family:inherit; resize:vertical; transition:border-color .2s, box-shadow .2s; }
    .pg textarea::placeholder { color:var(--muted); opacity:.85; font-size:13.5px; }
    .pg textarea:focus { border-color:var(--blue); box-shadow:0 0 0 4px var(--blue-t); }
    .pg-ideas { display:flex; gap:6px; margin:7px -13px 0; padding:0 13px; overflow-x:auto; scrollbar-width:none; }
    .pg-ideas::-webkit-scrollbar { display:none; }
    .pg-ideas button { flex-shrink:0; height:34px; padding:0 13px; border:1px solid var(--line); border-radius:17px; background:transparent; color:var(--ink); font-size:12px; font-weight:500; }

    /* Choices */
    .pg-pick { display:grid; grid-auto-flow:column; grid-auto-columns:minmax(0,1fr); gap:7px; }
    .pg-pick button { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:5px; min-width:0; min-height:46px; padding:7px 4px; border:1.5px solid var(--line); border-radius:15px; background:transparent; color:var(--ink); font-size:12px; font-weight:600; line-height:1.25; transition:border-color .2s, background .2s, transform .15s; }
    .pg-pick button:active { transform:scale(.96); }
    .pg-pick button[aria-pressed="true"] { border-color:var(--blue); background:var(--blue-t); font-weight:700; }
    .pg-pick small { font-size:11px; font-weight:500; color:var(--muted); }
    .pg-pick i { display:block; border:2px solid currentColor; border-radius:4px; opacity:.75; }
    .pg-voices { grid-auto-flow:row; grid-template-columns:repeat(4, minmax(0,1fr)); }
    .pg-voices button { min-height:44px; }

    /* Photo */
    .pg-drop { position:relative; display:grid; place-items:center; gap:6px; min-height:168px; padding:18px; border:2px dashed var(--line); border-radius:20px; background:var(--bg); text-align:center; cursor:pointer; overflow:hidden; transition:border-color .2s, background .2s; }
    .pg-drop:hover, .pg-drop.is-over, .pg-drop:focus-within { border-color:var(--blue); background:var(--blue-t); }
    .pg-drop input { position:absolute; inset:0; width:100%; height:100%; opacity:0; cursor:pointer; font-size:16px; }
    .pg-drop-ico { display:grid; place-items:center; width:48px; height:48px; border-radius:50%; background:var(--peach); color:var(--accent); }
    .pg-drop b { font-size:13px; font-weight:700; }
    .pg-drop small { font-size:11.5px; color:var(--muted); }
    .pg-drop img { max-width:100%; max-height:240px; border-radius:12px; }

    .pg-bad { padding:9px 13px; border-radius:14px; background:var(--blue-t); font-size:12.5px; font-weight:600; line-height:1.45; color:var(--accent); animation:pg-in .3s var(--ease); }
    .pg .pg-go { display:flex; align-items:center; justify-content:space-between; gap:12px; width:100%; min-height:56px; padding:7px 7px 7px 20px; border:0; border-radius:28px; background:var(--blue); color:#fff; text-align:left; transition:background .25s, transform .15s; }
    .pg .pg-go:hover { background:var(--blue-2); }
    .pg .pg-go:active { transform:scale(.98); }
    .pg .pg-go:disabled { background:var(--bg); color:var(--muted); box-shadow:inset 0 0 0 1px var(--line); cursor:not-allowed; transform:none; }
    .pg-go b { display:block; font-size:17px; font-weight:800; line-height:1.25; }
    .pg-go small { display:block; font-size:11.5px; font-weight:500; line-height:1.35; }
    .pg-go > span:last-child { display:inline-flex; align-items:center; gap:6px; flex-shrink:0; height:42px; padding:0 18px; border-radius:21px; background:rgba(255,255,255,.18); font-size:13.5px; font-weight:700; }
    .pg-go:disabled > span:last-child { background:var(--surface); }
    .pg-rule { font-size:11.5px; line-height:1.5; color:var(--muted); text-align:center; }

    /* What was made */
    .pg-side { min-width:0; scroll-margin-top:12px; animation:pg-rise .5s var(--ease) .1s backwards; }
    .pg .pg-h { margin:0 0 8px; font-size:13.5px; font-weight:700; letter-spacing:-.01em; }
    .pg-grid { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:9px; }
    .pg-item { position:relative; display:flex; flex-direction:column; min-width:0; border:1px solid var(--line); border-radius:18px; background:var(--surface); overflow:hidden; animation:pg-in .4s var(--ease) backwards; }
    .pg-item.is-wide { grid-column:1 / -1; }
    .pg-pic { display:grid; place-items:center; width:100%; aspect-ratio:1; border:0; background:var(--bg); overflow:hidden; color:var(--muted); }
    /* Site-wide picture styles must not colour or hide these */
    .pg .pg-pic img { display:block; width:100%; height:100%; margin:0; object-fit:cover; border-radius:0 !important; background:none !important; opacity:1 !important; filter:none !important; box-shadow:none !important; animation:none !important; }
    .pg .pg-pic::before, .pg .pg-pic::after { content:none !important; }
    .pg .pg-pic.is-wait { background:linear-gradient(110deg, var(--bg) 35%, var(--peach) 50%, var(--bg) 65%) 0 0 / 260% 100%; animation:pg-load 1.5s linear infinite !important; }
    .pg .pg-pic.is-wait img { visibility:hidden; }
    /* Squares behind see-through pictures */
    .pg-item[data-tool="background"] a.pg-pic:not(.is-wait) { background:repeating-conic-gradient(#e9e9ec 0 25%, #fff 0 50%) 0 0 / 18px 18px; }
    .pg .pg-item[data-tool="background"] .pg-pic img { object-fit:contain; }
    .pg-foot { display:flex; align-items:center; gap:8px; padding:8px 8px 8px 12px; }
    .pg-foot span { flex:1; min-width:0; }
    .pg-foot b, .pg-foot small { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .pg-foot b { font-size:12px; font-weight:600; }
    .pg-foot small { margin-top:1px; font-size:11px; color:var(--muted); }
    .pg-save { display:grid; place-items:center; width:36px; height:36px; flex-shrink:0; border-radius:50%; background:var(--peach); color:var(--accent); }
    .pg-item audio { display:block; width:calc(100% - 16px); height:40px; margin:10px 8px 0; }
    .pg-note { display:grid; place-items:center; gap:8px; padding:14px; text-align:center; font-size:11.5px; line-height:1.45; color:var(--muted); }
    .pg-work { position:relative; display:grid; place-items:center; align-content:center; gap:10px; width:100%; aspect-ratio:1; background:linear-gradient(110deg, var(--bg) 35%, var(--peach) 50%, var(--bg) 65%) 0 0 / 260% 100%; animation:pg-load 1.5s linear infinite !important; font-size:12px; font-weight:600; color:var(--muted); }
    .is-wide .pg-work { aspect-ratio:auto; min-height:64px; }
    .pg-dots { display:flex; gap:5px; }
    .pg-dots i { width:8px; height:8px; border-radius:50%; background:var(--blue); animation:pg-dot 1s ease-in-out infinite !important; }
    .pg-dots i:nth-child(2) { animation-delay:.15s !important; } .pg-dots i:nth-child(3) { animation-delay:.3s !important; }
    .pg-none { padding:26px 18px; border:1px solid var(--line); border-radius:20px; background:var(--surface); text-align:center; font-size:12.5px; line-height:1.5; color:var(--muted); }
    .pg-none b { display:block; margin-bottom:2px; font-size:14px; color:var(--ink); }
    .pg button:focus-visible, .pg a:focus-visible { outline:3px solid var(--accent); outline-offset:2px; }
    @media (max-width:359px) { .pg-card { padding:11px 10px 12px; } .pg-tabs, .pg-ideas { margin-left:-10px; margin-right:-10px; padding:0 10px; } .pg .pg-go { padding-left:15px; } .pg-go > span:last-child { padding:0 13px; } }

    @keyframes pg-rise { from { opacity:0; transform:translateY(12px); } }
    @keyframes pg-in   { from { opacity:0; transform:translateY(-4px); } }
    @keyframes pg-load { from { background-position:100% 0; } to { background-position:-60% 0; } }
    @keyframes pg-dot  { 50% { transform:translateY(-6px); } }
    @media (prefers-reduced-motion: reduce) { .pg *, .pg-card, .pg-side { animation:none !important; transition:none !important; } }
</style>

<div class="pg">
    <a href="#pg-made" class="pg-hist">{!! $line('<circle cx="12" cy="12" r="9"/><path d="M12 7.5V12l3 2"/>', 15) !!}{{ __('History') }}</a>

    @if (! $tools)
        <div class="pg-none">
            <b>{{ __('Not available right now') }}</b>
            {{ __('The Playground will be back soon. Please check again in a few minutes.') }}
        </div>
    @else
        <form class="pg-card" id="pg-form" novalidate>
            <div class="pg-tabs" role="group" aria-label="{{ __('Tool') }}">
                @foreach ($tools as $key => $name)
                    <button type="button" class="pg-tab" data-tool="{{ $key }}" aria-pressed="false">{!! $line($icons[$key], 17) !!}{{ $name }}</button>
                @endforeach
            </div>

            <div class="pg-body">
                {{-- Pictures --}}
                <div class="pg-part" data-part="image" hidden>
                    <div>
                        <label class="pg-label" for="pg-prompt">{{ __('What should it look like?') }}</label>
                        <textarea id="pg-prompt" maxlength="1000" placeholder="{{ __('Example: a cup of jollof rice on a wooden table, warm light') }}"></textarea>
                        <div class="pg-ideas" id="pg-ideas" role="group" aria-label="{{ __('Ideas') }}">
                            <button type="button" data-idea="{{ __('Flyer background for a birthday party, gold and black, balloons, empty space in the middle, no text') }}">{{ __('Flyer background') }}</button>
                            <button type="button" data-idea="{{ __('Simple logo of a lion head, flat design, orange on white') }}">{{ __('Logo') }}</button>
                            <button type="button" data-idea="{{ __('Product photo of a perfume bottle on black stone, soft light, water drops') }}">{{ __('Product photo') }}</button>
                            <button type="button" data-idea="{{ __('Lagos skyline at sunset, painted style, warm colours') }}">{{ __('Wallpaper') }}</button>
                        </div>
                    </div>
                    <div>
                        <p class="pg-label">{{ __('Shape') }}</p>
                        <div class="pg-pick" data-pick="size">
                            <button type="button" data-v="square_hd"><i style="width:18px;height:18px"></i>{{ __('Square') }}</button>
                            <button type="button" data-v="portrait_4_3"><i style="width:15px;height:20px"></i>{{ __('Post') }}</button>
                            <button type="button" data-v="portrait_16_9"><i style="width:12px;height:21px"></i>{{ __('Status') }}</button>
                            <button type="button" data-v="landscape_16_9"><i style="width:24px;height:14px"></i>{{ __('Wide') }}</button>
                        </div>
                    </div>
                    @if ($prices['image'] !== null && $prices['image_hd'] !== null)
                        <div>
                            <p class="pg-label">{{ __('Quality') }}</p>
                            <div class="pg-pick" data-pick="quality">
                                <button type="button" data-v="image">{{ __('Fast') }}<small class="pg-num" data-price="image"></small></button>
                                <button type="button" data-v="image_hd">{{ __('Better') }}<small class="pg-num" data-price="image_hd"></small></button>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Background --}}
                <div class="pg-part" data-part="background" hidden>
                    <div>
                        <p class="pg-label">{{ __('Your photo') }} <small>{{ __('JPG or PNG') }}</small></p>
                        <label class="pg-drop" id="pg-drop">
                            <input type="file" id="pg-photo" accept="image/jpeg,image/png,image/webp" aria-label="{{ __('Choose a photo') }}">
                            <span class="pg-drop-ico" data-empty>{!! $line('<path d="M12 16V5M7 9.500l5-5 5 5M5 19.500h14"/>', 21) !!}</span>
                            <b data-empty>{{ __('Tap to choose a photo') }}</b>
                            <small data-empty>{{ __('People, products, cars, anything') }}</small>
                            <img id="pg-preview" alt="{{ __('Your photo') }}" hidden>
                            <small id="pg-swap" hidden>{{ __('Tap to change') }}</small>
                        </label>
                    </div>
                </div>

                {{-- Voice --}}
                <div class="pg-part" data-part="voice" hidden>
                    <div>
                        <label class="pg-label" for="pg-say">{{ __('What should it say?') }} <small class="pg-num" id="pg-count"></small></label>
                        <textarea id="pg-say" maxlength="{{ $maxText }}" placeholder="{{ __('Type in English') }}"></textarea>
                    </div>
                    @if ($prices['voice'] !== null && $prices['voice_hd'] !== null)
                        <div>
                            <p class="pg-label">{{ __('Quality') }}</p>
                            <div class="pg-pick" data-pick="say">
                                <button type="button" data-v="voice">{{ __('Standard') }}<small class="pg-num" data-price="voice"></small></button>
                                <button type="button" data-v="voice_hd">{{ __('Natural') }}<small class="pg-num" data-price="voice_hd"></small></button>
                            </div>
                        </div>
                    @endif
                    @foreach ($voices as $kind => $names)
                        <div data-voices="{{ $kind }}" hidden>
                            <p class="pg-label">{{ __('Voice') }}</p>
                            <div class="pg-pick pg-voices" data-pick="name_{{ $kind }}">
                                @foreach ($names as $code => $name)
                                    <button type="button" data-v="{{ $code }}">{{ $name }}<small>{{ in_array($name, $female, true) ? __('Female') : __('Male') }}</small></button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                    <div>
                        <p class="pg-label">{{ __('Speed') }}</p>
                        <div class="pg-pick" data-pick="speed">
                            <button type="button" data-v="0.8">{{ __('Slow') }}</button>
                            <button type="button" data-v="1">{{ __('Normal') }}</button>
                            <button type="button" data-v="1.2">{{ __('Fast') }}</button>
                        </div>
                    </div>
                </div>

                <p class="pg-bad" id="pg-bad" role="alert" hidden></p>
                <button type="submit" class="pg-go" id="pg-go" disabled>
                    <span><b class="pg-num" data-total></b><small data-note aria-live="polite"></small></span>
                    <span id="pg-go-text">{{ __('Create') }}</span>
                </button>
                <a href="{{ route('wallet.index') }}" class="pg-go" id="pg-fund" hidden>
                    <span><b class="pg-num" data-total></b><small data-note></small></span>
                    <span>{{ __('Add funds') }}</span>
                </a>
                <p class="pg-rule" id="pg-rule"></p>
            </div>
        </form>
    @endif

    <section class="pg-side" id="pg-made">
        <h2 class="pg-h">{{ __('What you made') }}</h2>
        <div class="pg-grid" id="pg-grid"></div>
        <p class="pg-none" id="pg-empty" hidden>{{ __('Nothing here yet. Your pictures and voices will show up here.') }}</p>
        <p class="pg-rule" id="pg-keep" style="margin-top:9px" hidden>{{ __('Files are removed after 30 days, so download what you want to keep.') }}</p>
    </section>
</div>
<template id="pg-save-ico">{!! $line($down, 17) !!}</template>
@endsection

@push('scripts')
@php
    $pgData = [
        'prices' => $prices, 'balance' => $balance, 'symbol' => $symbol, 'made' => $made, 'max' => $maxText,
        'urls' => ['make' => route('playground.make'), 'status' => url('/playground/items')],
        't' => [
            'wallet' => __('Wallet: :p'), 'short' => __('You need :gap more in your wallet.'), 'needText' => __('Type what you want'), 'needPhoto' => __('Choose a photo'), 'needSay' => __('Type some text'),
            'create' => __('Create'), 'starting' => __('Starting…'), 'making' => __('Making it…'), 'long' => __('Still working…'), 'letters' => __(':n of :m letters'),
            'ruleImage' => __('Do not make nude pictures, fake receipts or IDs, or pictures of real people without their permission.'),
            'ruleBack' => __('Your photo is only used to make this. It is not saved on our site.'),
            'ruleVoice' => __('Do not use it to pretend to be another person or company.'),
            'back' => __('Your :p is back in your wallet.'), 'expired' => __('File removed after 30 days'), 'save' => __('Download'), 'tapOpen' => __('Tap to open your picture'),
            'net' => __('No connection. Tap again; you will not be charged twice.'), 'oops' => __('Something went wrong. Please try again.'), 'slow' => __('Too many tries. Please wait a minute.'),
            'session' => __('Your session expired. Reload the page and try again.'), 'badPhoto' => __('This file could not be opened. Please use a JPG or PNG photo.'), 'big' => __('This photo is too big. Please use a smaller one.'),
        ],
    ];
@endphp
<script>window.PLAY = {{ \Illuminate\Support\Js::from($pgData) }};</script>
@verbatim
<script>
(function () {
    var cfg = window.PLAY, t = cfg.t, balance = cfg.balance, prices = cfg.prices;
    var $ = function (id) { return document.getElementById(id); };
    var form = $('pg-form'), grid = $('pg-grid');

    function num(n) { return Number(n).toLocaleString('en-US'); }
    function cash(n) { return cfg.symbol + num(n); }
    function fill(s, map) { return s.replace(/:(\w+)/g, function (m, k) { return k in map ? map[k] : m; }); }
    function el(tag, cls, text) { var n = document.createElement(tag); if (cls) n.className = cls; if (text != null) n.textContent = text; return n; }
    function call(url, body) {
        return fetch(url, { method: body ? 'POST' : 'GET', credentials: 'same-origin', body: body || undefined,
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content } })
            .then(function (res) { return res.json().catch(function () { return {}; }).then(function (json) { return { http: res.status, ok: res.ok && json.success, json: json }; }); });
    }
    function setBalance(b) {
        if (!b) return;
        balance = b.amount;
        document.querySelectorAll('[data-wallet-balance]').forEach(function (n) { n.textContent = b.formatted; });
    }

    /* ── What you made ── */
    function card(o) {
        var wide = o.tool === 'voice', box = el('div', 'pg-item' + (wide ? ' is-wide' : ''));
        box.dataset.ref = o.ref; box.dataset.tool = o.tool;
        if (o.status === 'making') {
            var w = el('div', 'pg-work'), dots = el('div', 'pg-dots'); dots.append(el('i'), el('i'), el('i')); w.append(dots, el('span', null, t.making)); box.append(w);
        } else if (o.status === 'done' && wide) {
            var a = el('audio'); a.controls = true; a.preload = 'none'; a.src = o.url; box.append(a);
        } else if (o.status === 'done') {
            var link = el('a', 'pg-pic'), img = el('img'); link.href = o.url; link.target = '_blank'; link.rel = 'noopener'; img.alt = o.label; img.loading = 'lazy';
            link.classList.add('is-wait');   // a moving placeholder until the picture has really arrived
            img.onload = function () { link.classList.remove('is-wait'); };
            img.onerror = function () { link.classList.remove('is-wait'); link.replaceChildren(el('span', 'pg-note', t.tapOpen)); };
            img.src = o.url + '?small=1'; link.append(img); box.append(link);
        } else {
            var note = el('div', wide ? 'pg-note' : 'pg-pic'); note.append(el('span', wide ? null : 'pg-note', o.status === 'expired' ? t.expired : (o.why || '') + ' ' + fill(t.back, { p: o.total }))); box.append(note);
        }
        var foot = el('div', 'pg-foot'), text = el('span'); text.append(el('b', null, o.label), el('small', 'pg-num', o.total + ' · ' + o.at)); foot.append(text);
        if (o.status === 'done') {
            var s = el('a', 'pg-save'); s.href = o.url + '?save=1'; s.setAttribute('aria-label', t.save); s.title = t.save; s.append(document.importNode($('pg-save-ico').content, true)); foot.append(s);
        }
        box.append(foot);
        return box;
    }
    function empty() { $('pg-empty').hidden = !!grid.children.length; $('pg-keep').hidden = !grid.children.length; }
    function put(o) {
        var old = grid.querySelector('[data-ref="' + o.ref + '"]'), now = card(o);
        if (old) old.replaceWith(now); else grid.prepend(now);
        empty(); return now;
    }
    function watch(ref) {
        var tries = 0;
        (function look() {
            var wait = tries < 20 ? 2500 : 8000;
            if (tries++ > 120) return;
            setTimeout(function () {
                if (document.hidden) { tries--; return look(); }
                call(cfg.urls.status + '/' + encodeURIComponent(ref)).then(function (r) {
                    if (!r.ok) return r.http === 404 || r.http === 401 ? null : look();
                    if (r.json.data.item.status !== 'making') { put(r.json.data.item); setBalance(r.json.data.balance); if (form) draw(); return; }
                    if (tries === 12) { var s = grid.querySelector('[data-ref="' + ref + '"] .pg-work span'); if (s) s.textContent = t.long; }
                    look();
                }).catch(look);
            }, wait);
        })();
    }
    cfg.made.forEach(function (o) { grid.append(card(o)); if (o.status === 'making') watch(o.ref); });
    empty();
    if (!form) return;

    /* ── Choosing ── */
    var tool = null, pick = { size: 'square_hd', quality: prices.image !== null ? 'image' : 'image_hd', say: prices.voice !== null ? 'voice' : 'voice_hd', speed: '1' }, photo = null, busy = false, unsure = null;
    var bad = $('pg-bad'), words = { image: $('pg-prompt'), voice: $('pg-say') };
    function sku() { return tool === 'image' ? pick.quality : tool === 'voice' ? pick.say : tool; }
    function text() { return words[tool] ? words[tool].value.trim() : ''; }
    function price(key, units) { return prices[key] === null || !units ? null : Math.floor((units * prices[key] + 999999) / 1000000) + prices.flat; }   // same whole-number sum as the server
    function units() { return tool === 'voice' ? Array.from(text()).length : tool === 'background' ? (photo ? 1 : 0) : (Array.from(text()).length > 1 ? 1 : 0); }
    function oops(msg) { bad.textContent = msg || ''; bad.hidden = !msg; }

    function draw() {
        var n = units(), total = price(sku(), n), show = total !== null ? total : tool === 'voice' ? 0 : price(sku(), 1) || 0, short = total !== null && total > balance;
        form.querySelectorAll('[data-total]').forEach(function (x) { x.textContent = cash(show); });
        var note = short ? fill(t.short, { gap: cash(Math.ceil(total - balance)) }) : n ? fill(t.wallet, { p: cash(Math.floor(balance)) }) : tool === 'background' ? t.needPhoto : tool === 'voice' ? t.needSay : t.needText;
        form.querySelectorAll('[data-note]').forEach(function (x) { x.textContent = note; });
        $('pg-go').disabled = busy || total === null; $('pg-go').hidden = short; $('pg-fund').hidden = !short;
        $('pg-go-text').textContent = busy ? t.starting : t.create;
        form.querySelectorAll('[data-price]').forEach(function (x) { var k = x.dataset.price, v = k.indexOf('voice') === 0; x.textContent = cash(price(k, v ? Math.max(n, 1) : 1) || 0); });
        form.querySelectorAll('[data-voices]').forEach(function (x) { x.hidden = x.dataset.voices !== pick.say; });
        $('pg-count').textContent = fill(t.letters, { n: num(Array.from(words.voice.value.trim()).length), m: num(cfg.max) });
    }
    function setTool(k) {
        tool = k; oops('');
        form.querySelectorAll('.pg-tab').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.tool === k ? 'true' : 'false'); });
        form.querySelectorAll('[data-part]').forEach(function (p) { p.hidden = p.dataset.part !== k; });
        $('pg-rule').textContent = k === 'image' ? t.ruleImage : k === 'voice' ? t.ruleVoice : t.ruleBack;
        draw();
    }
    form.querySelectorAll('.pg-tab').forEach(function (b) { b.addEventListener('click', function () { setTool(b.dataset.tool); }); });
    form.querySelectorAll('[data-pick]').forEach(function (group) {
        var key = group.dataset.pick, all = group.querySelectorAll('button');
        if (!pick[key]) pick[key] = all[0].dataset.v;
        function mark() { all.forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.v === pick[key] ? 'true' : 'false'); }); }
        all.forEach(function (b) { b.addEventListener('click', function () { pick[key] = b.dataset.v; mark(); draw(); }); }); mark();
    });
    $('pg-ideas').addEventListener('click', function (e) { var b = e.target.closest('[data-idea]'); if (b) { words.image.value = b.dataset.idea; oops(''); draw(); } });
    [words.image, words.voice].forEach(function (w) { w.addEventListener('input', function () { oops(''); draw(); }); });

    /* Photo: made smaller on the phone first, so it uploads fast */
    var drop = $('pg-drop'), seen = null, reads = 0;
    function usePhoto(file) {
        if (!file) return;
        var mine = ++reads, url = URL.createObjectURL(file), img = new Image();
        oops('');
        img.onerror = function () { URL.revokeObjectURL(url); if (mine === reads) oops(t.badPhoto); };
        img.onload = function () {
            var s = Math.min(1, 2048 / Math.max(img.naturalWidth, img.naturalHeight)), c = el('canvas');
            c.width = Math.max(1, Math.round(img.naturalWidth * s)); c.height = Math.max(1, Math.round(img.naturalHeight * s));
            var g = c.getContext('2d'); g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height); g.drawImage(img, 0, 0, c.width, c.height);
            URL.revokeObjectURL(url);
            c.toBlob(function (blob) {
                if (mine !== reads) return;
                if (!blob) return oops(t.badPhoto);
                if (blob.size > 8000000) return oops(t.big);
                photo = blob; if (seen) URL.revokeObjectURL(seen); seen = URL.createObjectURL(blob);
                $('pg-preview').src = seen; $('pg-preview').hidden = false; $('pg-swap').hidden = false;
                drop.querySelectorAll('[data-empty]').forEach(function (n) { n.hidden = true; }); draw();
            }, 'image/jpeg', .92);
        };
        img.src = url;
    }
    $('pg-photo').addEventListener('change', function () { usePhoto(this.files[0]); this.value = ''; });
    ['dragover', 'dragleave', 'drop'].forEach(function (n) { drop.addEventListener(n, function (e) { e.preventDefault(); drop.classList.toggle('is-over', n === 'dragover'); if (n === 'drop') usePhoto(e.dataTransfer.files[0]); }); });

    /* ── Making ── */
    function id() { var a = new Uint8Array(16); crypto.getRandomValues(a); return Array.prototype.map.call(a, function (x) { return ('0' + x.toString(16)).slice(-2); }).join(''); }
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var n = units(), total = price(sku(), n);
        if (busy || total === null || total > balance) return;
        var order = { tool: sku(), expected: total };
        if (tool === 'image') { order.text = text(); order.size = pick.size; }
        if (tool === 'voice') { order.text = text(); order.voice = pick['name_' + pick.say]; order.speed = pick.speed; }
        var same = JSON.stringify([order, tool === 'background' ? photo.size + '/' + reads : 0]);
        // The last try had no answer and nothing changed: use its id again, so it can never be paid twice.
        order.request_id = unsure && unsure.same === same ? unsure.id : id();
        var body = new FormData(); Object.keys(order).forEach(function (k) { body.append(k, order[k]); });
        if (tool === 'background') body.append('photo', photo, 'photo.jpg');
        busy = true; oops(''); draw();
        call(cfg.urls.make, body).then(function (r) {
            busy = false;
            if (r.http >= 500 && !r.json.code) throw new Error('server');
            unsure = r.json.code === 'IN_PROGRESS' ? { same: same, id: order.request_id } : null;
            if (r.ok) {
                var o = r.json.data.item, box = put(o); setBalance(r.json.data.balance); draw();
                if (o.status === 'making') watch(o.ref);
                box.scrollIntoView({ block: 'center', behavior: 'smooth' });
                return;
            }
            var j = r.json, first = j.errors ? j.errors[Object.keys(j.errors)[0]][0] : null;
            if (j.code === 'PRICE_CHANGED') prices = j.data.prices;
            oops(r.http === 419 || r.http === 401 ? t.session : r.http === 413 ? t.big : r.http === 429 && !j.code ? t.slow : first || j.message || t.oops); draw();
        }).catch(function () { busy = false; unsure = { same: same, id: order.request_id }; oops(t.net); draw(); });
    });
    setTool(form.querySelector('.pg-tab').dataset.tool);
})();
</script>
@endverbatim
@endpush