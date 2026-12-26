@extends('layouts.app')

@section('title', __('AI Playground'))

@section('content')
@php
    // Sizes are set inline so site-wide icon rules cannot shrink them.
    $line = fn (string $d, int $n = 16) => '<svg viewBox="0 0 24 24" width="' . $n . '" height="' . $n . '" style="display:block;flex-shrink:0;width:' . $n . 'px !important;height:' . $n . 'px !important;max-width:none !important" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
    $icons = [
        'image'      => '<rect x="3.500" y="4.500" width="17" height="15" rx="3.500"/><circle cx="9" cy="10" r="1.600"/><path d="m4.500 17.500 4.700-4.300 3 2.700 3.300-3.400 4.500 4.500"/>',
        'background' => '<circle cx="6.500" cy="7" r="2.600"/><circle cx="6.500" cy="17" r="2.600"/><path d="M8.600 8.500 20 17M8.600 15.500 20 7"/>',
        'video'      => '<rect x="3.500" y="6" width="12" height="12" rx="3"/><path d="m15.500 10.500 5-3v9l-5-3"/>',
        'voice'      => '<path d="M4 10v4M8 6.500v11M12 4v16M16 8v8M20 10.500v3"/>',
    ];
    $tools = array_filter([
        'image'      => $prices['image'] !== null || $prices['image_hd'] !== null ? __('Create picture') : null,
        'video'      => $prices['video'] !== null ? __('Image to video') : null,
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
    /* Tabs: swipe sideways on phones */
    .pg-tabs { display:flex; gap:7px; margin:0 -13px 13px; padding:0 13px; overflow-x:auto; scrollbar-width:none; }
    .pg-tabs::-webkit-scrollbar { display:none; }
    @media (min-width:640px) { .pg-tabs { flex-wrap:wrap; margin:0 0 13px; padding:0; } }
    .pg-tab { display:inline-flex; align-items:center; gap:7px; flex-shrink:0; height:38px; padding:0 14px 0 7px; border:1px solid var(--line); border-radius:19px; background:transparent; color:var(--muted); font-size:12.5px; font-weight:600; white-space:nowrap; transition:background .2s, color .2s, border-color .2s, transform .15s; }
    .pg-tab > span { display:grid; place-items:center; width:26px; height:26px; border-radius:50%; background:var(--bg); color:var(--accent); transition:background .2s, color .2s; }
    .pg-tab:active { transform:scale(.96); }
    .pg-tab[aria-pressed="true"] { border-color:transparent; background:var(--peach); color:var(--accent); font-weight:700; }
    .pg-tab[aria-pressed="true"] > span { background:var(--blue); color:#fff; }

    .pg-body, .pg-part { display:grid; grid-template-columns:minmax(0,1fr); gap:12px; }
    .pg-part { animation:pg-in .35s var(--ease); }
    .pg-two { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:9px; }
    .pg .pg-label { display:flex; align-items:baseline; justify-content:space-between; gap:8px; margin:0 0 5px 2px; font-size:12.5px; font-weight:700; letter-spacing:-.01em; line-height:1.4; color:var(--ink); }
    .pg-label small { font-size:11.5px; font-weight:500; letter-spacing:0; color:var(--muted); }
    .pg-top { display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:3px; }
    .pg .pg-top .pg-label { margin-bottom:0; }
    .pg-idea { display:inline-flex; align-items:center; gap:5px; height:34px; padding:0 4px; border:0; background:transparent; color:var(--accent); font-size:12px; font-weight:700; }

    /* Boxes. 16px typed text, so iPhones do not zoom */
    .pg textarea { display:block; width:100%; min-height:92px; margin:0; padding:11px 13px; border:1.5px solid var(--line); border-radius:15px; outline:0; background:var(--surface); box-shadow:none; color:var(--ink); font-family:inherit; font-size:16px !important; font-weight:500; line-height:1.5; resize:none; transition:border-color .2s, box-shadow .2s; }
    .pg textarea::placeholder { color:var(--muted); opacity:.85; font-size:13px; font-weight:400; }
    .pg textarea:focus { border-color:var(--blue); box-shadow:0 0 0 4px var(--blue-t); }
    .pg-box { display:flex; align-items:center; gap:9px; width:100%; min-width:0; min-height:48px; padding:6px 11px 6px 12px; border:1.5px solid var(--line); border-radius:15px; background:var(--surface); color:var(--ink); text-align:left; transition:border-color .2s, transform .15s; }
    .pg-box:hover { border-color:var(--blue); }
    .pg-box:active { transform:scale(.985); }
    .pg-box > span:nth-child(2) { flex:1; min-width:0; }
    .pg-box b { display:block; overflow:hidden; font-size:12.5px; font-weight:600; line-height:1.35; text-overflow:ellipsis; white-space:nowrap; }
    .pg-box small { display:block; overflow:hidden; font-size:11px; line-height:1.35; color:var(--muted); text-overflow:ellipsis; white-space:nowrap; }
    .pg-box > svg { color:var(--muted); }
    .pg-face { display:grid; place-items:center; width:30px; height:30px; flex-shrink:0; border-radius:50%; background:var(--peach); color:var(--accent); font-size:12px; font-weight:800; }
    .pg-face i { display:block; border:2px solid currentColor; border-radius:3px; }

    /* Photo */
    .pg-drop { position:relative; display:grid; place-items:center; align-content:center; gap:5px; min-height:158px; padding:14px; border:1.5px dashed color-mix(in srgb, var(--muted) 45%, transparent); border-radius:18px; background:var(--bg); text-align:center; cursor:pointer; overflow:hidden; transition:border-color .2s, background .2s; }
    .pg-drop:hover, .pg-drop.is-over, .pg-drop:focus-within { border-color:var(--blue); background:var(--blue-t); }
    .pg-drop.has-photo { min-height:0; border-style:solid; border-color:var(--line); background:var(--bg); }
    .pg-drop input { position:absolute; inset:0; width:100%; height:100%; opacity:0; cursor:pointer; font-size:16px; }
    .pg-drop-ico { display:grid; place-items:center; width:46px; height:46px; margin-bottom:3px; border-radius:50%; background:var(--blue); color:#fff; }
    .pg-drop b { font-size:13px; font-weight:700; }
    .pg-drop small { font-size:11.5px; color:var(--muted); }
    .pg .pg-drop img { display:block; max-width:100%; max-height:230px; border-radius:12px; background:none !important; opacity:1 !important; }
    .pg-swap { display:inline-flex; align-items:center; height:30px; margin-top:4px; padding:0 13px; border-radius:15px; background:var(--surface); box-shadow:inset 0 0 0 1px var(--line); font-size:11.5px; font-weight:700; color:var(--ink); }

    .pg-bad { padding:9px 13px; border-radius:14px; background:var(--blue-t); font-size:12.5px; font-weight:600; line-height:1.45; color:var(--accent); animation:pg-in .3s var(--ease); }
    /* Your pictures, to turn into video */
    .pg-strip { display:flex; gap:8px; margin:0 -13px; padding:3px 13px; overflow-x:auto; scrollbar-width:none; }
    .pg-strip::-webkit-scrollbar { display:none; }
    .pg-strip button { position:relative; flex:0 0 92px; height:92px; padding:0; border:0; border-radius:15px; background:var(--bg); overflow:hidden; box-shadow:0 0 0 1px var(--line); transition:transform .15s, box-shadow .2s; }
    .pg-strip button:active { transform:scale(.95); }
    .pg .pg-strip img { display:block; width:100%; height:100%; object-fit:cover; background:none !important; opacity:1 !important; }
    .pg-strip button[aria-pressed="true"] { box-shadow:0 0 0 2.5px var(--blue); }
    .pg-strip button[aria-pressed="true"]::after { content:"✓"; position:absolute; top:6px; right:6px; display:grid; place-items:center; width:21px; height:21px; border-radius:50%; background:var(--blue); color:#fff; font-size:12px; font-weight:800; }
    .pg-first { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:11px 11px 11px 14px; border-radius:15px; background:var(--bg); font-size:12px; line-height:1.45; }
    .pg-first button { flex-shrink:0; height:38px; padding:0 15px; border:0; border-radius:19px; background:var(--blue); color:#fff; font-size:12px; font-weight:700; }

    /* Charge */
    .pg-charge { display:flex; align-items:center; justify-content:space-between; gap:12px; min-height:54px; padding:8px 14px; border-radius:15px; background:var(--peach); color:var(--brown); }
    .pg-charge b { flex-shrink:0; font-size:19px; font-weight:800; }
    .pg-charge small { min-width:0; text-align:right; font-size:11.5px; font-weight:500; line-height:1.4; }
    .pg .pg-go { display:flex; align-items:center; justify-content:center; gap:8px; width:100%; height:50px; padding:0 20px; border:0; border-radius:25px; background:var(--blue); color:#fff; font-size:14px; font-weight:700; transition:background .25s, color .25s, transform .15s; }
    .pg .pg-go:hover { background:var(--blue-2); }
    .pg .pg-go:active { transform:scale(.98); }
    .pg .pg-go:disabled { background:var(--bg); color:var(--muted); box-shadow:inset 0 0 0 1px var(--line); cursor:not-allowed; transform:none; }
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
    .pg-item video { display:block; width:100%; max-height:440px; background:#000; }
    .pg-move { position:absolute; left:8px; top:8px; display:inline-flex; align-items:center; gap:5px; height:36px; padding:0 12px 0 10px; border:0; border-radius:18px; background:rgba(20,20,24,.72); color:#fff; font-size:11.5px; font-weight:700; }
    .pg-item audio { display:block; width:calc(100% - 16px); height:40px; margin:10px 8px 0; }
    .pg-note { display:grid; place-items:center; gap:8px; padding:14px; text-align:center; font-size:11.5px; line-height:1.45; color:var(--muted); }
    .pg-work { position:relative; display:grid; place-items:center; align-content:center; gap:10px; width:100%; aspect-ratio:1; background:linear-gradient(110deg, var(--bg) 35%, var(--peach) 50%, var(--bg) 65%) 0 0 / 260% 100%; animation:pg-load 1.5s linear infinite !important; font-size:12px; font-weight:600; color:var(--muted); }
    .is-wide .pg-work { aspect-ratio:auto; min-height:92px; padding:16px; text-align:center; }
    .pg-dots { display:flex; gap:5px; }
    .pg-dots i { width:8px; height:8px; border-radius:50%; background:var(--blue); animation:pg-dot 1s ease-in-out infinite !important; }
    .pg-dots i:nth-child(2) { animation-delay:.15s !important; } .pg-dots i:nth-child(3) { animation-delay:.3s !important; }
    /* Not made, or removed: one slim line instead of an empty square */
    .pg-slim { grid-column:1 / -1; display:flex; align-items:center; gap:11px; padding:10px 13px; border:1px solid var(--line); border-radius:18px; background:var(--surface); }
    .pg-slim > span:nth-child(2) { flex:1; min-width:0; }
    .pg-slim b { display:block; overflow:hidden; font-size:12.5px; font-weight:600; text-overflow:ellipsis; white-space:nowrap; }
    .pg-slim small { display:block; margin-top:1px; font-size:11.5px; line-height:1.4; color:var(--muted); }
    .pg-slim .pg-face { background:var(--bg); color:var(--muted); }
    .pg-none { padding:24px 18px; border:1px solid var(--line); border-radius:20px; background:var(--surface); text-align:center; font-size:12.5px; line-height:1.5; color:var(--muted); }
    .pg-none b { display:block; margin-bottom:2px; font-size:14px; color:var(--ink); }

    /* Slide-up list of choices */
    .pgs, .pgs * { box-sizing:border-box; }
    .pgs { position:fixed; inset:auto 0 0; width:100%; max-width:none; max-height:82vh; max-height:82dvh; margin:0; padding:0; border:0; border-radius:26px 26px 0 0; overflow:hidden; background:var(--bg); color:var(--ink); }
    .pgs[open] { display:flex; flex-direction:column; animation:pg-up .36s var(--ease); }
    .pgs::backdrop { background:rgba(8,8,12,.55); animation:pg-fade .25s ease; }
    @media (min-width:640px) { .pgs { inset:0; width:420px; height:max-content; margin:auto; border-radius:26px; } .pgs[open] { animation-name:pg-rise; } }
    .pgs-head { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:13px 14px 12px 18px; border-bottom:1px solid var(--line); background:var(--surface); }
    .pgs h2 { margin:0; outline:0; font-size:15px; font-weight:800; letter-spacing:-.02em; }
    .pgs button { font-family:inherit; cursor:pointer; -webkit-tap-highlight-color:transparent; }
    .pgs-x { display:grid; place-items:center; width:36px; height:36px; flex-shrink:0; border:0; border-radius:50%; background:var(--bg); color:var(--ink); }
    .pgs-body { min-height:0; padding:11px 14px calc(16px + env(safe-area-inset-bottom, 0px)); overflow-y:auto; overscroll-behavior:contain; }
    .pgs-row { display:flex; align-items:center; gap:11px; width:100%; min-width:0; margin-bottom:7px; padding:10px 14px 10px 11px; border:1.5px solid transparent; border-radius:17px; background:var(--surface); color:var(--ink); text-align:left; animation:pg-in .3s var(--ease) backwards; animation-delay:calc(var(--i) * 25ms); transition:transform .15s; }
    .pgs-row:active { transform:scale(.985); }
    .pgs-row[aria-pressed="true"] { border-color:var(--blue); }
    .pgs-row .pg-face { width:36px; height:36px; font-size:13.5px; }
    .pgs-row > span:nth-child(2) { flex:1; min-width:0; }
    .pgs-row b { display:block; font-size:13px; font-weight:600; line-height:1.4; }
    .pgs-row small { display:block; font-size:11.5px; line-height:1.4; color:var(--muted); }
    .pgs-row em { flex-shrink:0; font-size:13px; font-style:normal; font-weight:800; }
    .pgs button:focus-visible { outline:3px solid var(--accent); outline-offset:2px; }
    .pg button:focus-visible, .pg a:focus-visible { outline:3px solid var(--accent); outline-offset:2px; }
    @media (max-width:359px) { .pg-card { padding:11px 10px 12px; } .pg-tabs { margin:0 -10px 11px; padding:0 10px; } .pg-box { padding-left:9px; padding-right:8px; gap:7px; } }

    @keyframes pg-rise { from { opacity:0; transform:translateY(12px); } }
    @keyframes pg-in   { from { opacity:0; transform:translateY(-4px); } }
    @keyframes pg-up   { from { transform:translateY(100%); } }
    @keyframes pg-fade { from { opacity:0; } }
    @keyframes pg-load { from { background-position:100% 0; } to { background-position:-60% 0; } }
    @keyframes pg-dot  { 50% { transform:translateY(-6px); } }
    @media (prefers-reduced-motion: reduce) { .pg *, .pg-card, .pg-side, .pgs, .pgs * { animation:none !important; transition:none !important; } }

    /* Top card: same brown card and bars as the wallet */
    .tc { position:relative; isolation:isolate; grid-column:1 / -1; min-width:0; overflow:hidden; padding:17px 16px 16px; border-radius:22px; background:var(--night); color:#fff; }
    .tc .tc-t { max-width:17em; margin:0; padding-right:52px; color:#fff; font-size:17px; font-weight:800; line-height:1.3; letter-spacing:-.03em; text-wrap:balance; }
    .tc .tc-s { max-width:26em; margin:6px 0 0; padding-right:84px; color:rgba(255,255,255,.76); font-size:12.5px; line-height:1.5; }
    .tc .app-bars { right:-14px; bottom:-6px; width:118px !important; height:98px !important; max-width:none !important; }
    .tc .tc-f { display:flex; align-items:center; gap:9px; width:100%; height:46px; margin:14px 0 0; padding:0 16px; border:0; border-radius:23px; background:var(--surface); color:var(--muted); box-shadow:none; font-size:13px; font-weight:500; white-space:nowrap; text-align:left; cursor:pointer; }
    .tc .tc-f svg { color:var(--accent); }
    .dark .tc .tc-f { background:var(--page); box-shadow:0 0 0 1px var(--line); }
    @media (min-width:640px) { .tc { padding:23px 24px; border-radius:26px; } .tc .tc-t { font-size:20px; } .tc .tc-f { max-width:440px; } .tc .app-bars { right:18px; bottom:-26px; width:180px !important; height:150px !important; } }
</style>

<div class="pg">
    <a href="#pg-made" class="pg-hist">{!! $line('<circle cx="12" cy="12" r="9"/><path d="M12 7.5V12l3 2"/>', 15) !!}{{ __('History') }}</a>

    <section class="tc">
        <svg class="app-bars" viewBox="0 0 120 100" aria-hidden="true"><rect x="0" y="58" width="24" height="60" rx="12"/><rect x="32" y="36" width="24" height="80" rx="12"/><rect x="64" y="10" width="24" height="110" rx="12"/><circle class="app-bars-dot" cx="108" cy="8" r="17"/></svg>
        <p class="tc-t">{{ __('Type it, and watch it come to life.') }}</p>
        <p class="tc-s">{{ __('Create with words. No design skills needed.') }}</p>
    </section>

    @if (! $tools)
        <div class="pg-none">
            <b>{{ __('Not available right now') }}</b>
            {{ __('The Playground will be back soon. Please check again in a few minutes.') }}
        </div>
    @else
        <form class="pg-card" id="pg-form" novalidate>
            <div class="pg-tabs" role="group" aria-label="{{ __('Tool') }}">
                @foreach ($tools as $key => $name)
                    <button type="button" class="pg-tab" data-tool="{{ $key }}" aria-pressed="false"><span>{!! $line($icons[$key], 15) !!}</span>{{ $name }}</button>
                @endforeach
            </div>

            <div class="pg-body">
                {{-- Pictures --}}
                <div class="pg-part" data-part="image" hidden>
                    <div>
                        <div class="pg-top">
                            <label class="pg-label" for="pg-prompt">{{ __('Describe your picture') }}</label>
                            <button type="button" class="pg-idea" data-open="idea" aria-haspopup="dialog">{!! $line('<path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-3.600 10.800c.7.6 1.100 1.300 1.100 2.200h5c0-.9.4-1.600 1.100-2.200A6 6 0 0 0 12 3z"/>', 14) !!}{{ __('Get an idea') }}</button>
                        </div>
                        <textarea id="pg-prompt" maxlength="1000" placeholder="{{ __('Example: a cup of jollof rice on a wooden table, warm light') }}"></textarea>
                    </div>
                    <div class="pg-two">
                        <div>
                            <p class="pg-label" id="pg-l-size">{{ __('Shape') }}</p>
                            <button type="button" class="pg-box" data-open="size" aria-haspopup="dialog"></button>
                        </div>
                        <div>
                            <p class="pg-label" id="pg-l-quality">{{ __('Quality') }}</p>
                            <button type="button" class="pg-box" data-open="quality" aria-haspopup="dialog"></button>
                        </div>
                    </div>
                </div>

                {{-- Video: only from pictures made here --}}
                <div class="pg-part" data-part="video" hidden>
                    <div>
                        <p class="pg-label">{{ __('Choose one of your pictures') }}</p>
                        <div class="pg-strip" id="pg-strip" role="group" aria-label="{{ __('Your pictures') }}"></div>
                        <div class="pg-first" id="pg-first" hidden>
                            <span>{{ __('You need a picture first. Make one here, then bring it to life.') }}</span>
                            <button type="button" id="pg-first-go">{{ __('Create picture') }}</button>
                        </div>
                    </div>
                    <div>
                        <p class="pg-label">{{ __('Movement') }} <small>{{ __('About 5 seconds, no sound') }}</small></p>
                        <button type="button" class="pg-box" data-open="move" aria-haspopup="dialog"></button>
                    </div>
                    <div>
                        <label class="pg-label" for="pg-extra">{{ __('What should happen?') }} <small>{{ __('Optional') }}</small></label>
                        <textarea id="pg-extra" maxlength="500" style="min-height:70px" placeholder="{{ __('Example: steam rises from the rice') }}"></textarea>
                    </div>
                </div>

                {{-- Background --}}
                <div class="pg-part" data-part="background" hidden>
                    <div>
                        <p class="pg-label">{{ __('Your photo') }} <small>{{ __('JPG or PNG') }}</small></p>
                        <label class="pg-drop" id="pg-drop">
                            <input type="file" id="pg-photo" accept="image/jpeg,image/png,image/webp" aria-label="{{ __('Choose a photo') }}">
                            <span class="pg-drop-ico" data-empty>{!! $line('<path d="M12 5v14M5 12h14"/>', 21) !!}</span>
                            <b data-empty>{{ __('Choose a photo') }}</b>
                            <small data-empty>{{ __('Best with one clear thing: a person, a shoe, a car') }}</small>
                            <img id="pg-preview" alt="{{ __('Your photo') }}" hidden>
                            <span class="pg-swap" id="pg-swap" hidden>{{ __('Change photo') }}</span>
                        </label>
                    </div>
                </div>

                {{-- Voice --}}
                <div class="pg-part" data-part="voice" hidden>
                    <div>
                        <label class="pg-label" for="pg-say">{{ __('What should it say?') }} <small class="pg-num" id="pg-count"></small></label>
                        <textarea id="pg-say" maxlength="{{ $maxText }}" placeholder="{{ __('Type in English') }}"></textarea>
                    </div>
                    <div>
                            <p class="pg-label" id="pg-l-name">{{ __('Voice') }}</p>
                            <button type="button" class="pg-box" data-open="name" aria-haspopup="dialog"></button>
                        </div>
                    <div class="pg-two">
                        <div>
                            <p class="pg-label" id="pg-l-say">{{ __('Quality') }}</p>
                            <button type="button" class="pg-box" data-open="say" aria-haspopup="dialog"></button>
                        </div>
                        <div>
                            <p class="pg-label" id="pg-l-speed">{{ __('Speed') }}</p>
                            <button type="button" class="pg-box" data-open="speed" aria-haspopup="dialog"></button>
                        </div>
                    </div>
                </div>

                <p class="pg-bad" id="pg-bad" role="alert" hidden></p>
                <div>
                    <p class="pg-label">{{ __('Charge') }}</p>
                    <div class="pg-charge"><b class="pg-num" data-total></b><small data-note aria-live="polite"></small></div>
                </div>
                <button type="submit" class="pg-go" id="pg-go" disabled><span id="pg-go-text">{{ __('Create') }}</span></button>
                <a href="{{ route('wallet.index') }}" class="pg-go" id="pg-fund" hidden>{{ __('Add funds') }}</a>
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
<dialog class="pgs" id="pgs" aria-labelledby="pgs-title">
    <div class="pgs-head">
        <h2 id="pgs-title" tabindex="-1" autofocus></h2>
        <button type="button" class="pgs-x" id="pgs-x" aria-label="{{ __('Close') }}">{!! $line('<path d="M6 6l12 12M18 6 6 18"/>', 16) !!}</button>
    </div>
    <div class="pgs-body" id="pgs-body"></div>
</dialog>
<template id="pg-down-ico">{!! $line('<path d="m6 9 6 6 6-6"/>', 15) !!}</template>
<template id="pg-film-ico">{!! $line($icons['video'], 14) !!}</template>
<template id="pg-no-ico">{!! $line('<path d="M12 7.500v5.500M12 16.500v.2"/><circle cx="12" cy="12" r="9"/>', 16) !!}</template>
<template id="pg-save-ico">{!! $line($down, 17) !!}</template>
@endsection

@push('scripts')
@php
    $who    = fn (array $names) => collect($names)->map(fn ($name, $code) => ['v' => $code, 'name' => $name, 'sub' => in_array($name, $female, true) ? __('Female') : __('Male'), 'face' => mb_substr($name, 0, 1)])->values();
    $pgData = [
        'lists' => [
            'move' => ['title' => __('Movement'), 'rows' => collect([
                'calm' => [__('Gentle'), __('Small natural movement')], 'zoom' => [__('Zoom in'), __('Camera moves closer')], 'slide' => [__('Slide'), __('Camera moves left to right')],
                'orbit' => [__('Circle'), __('Camera goes around it')], 'lively' => [__('Lively'), __('More movement')],
            ])->only($moves)->map(fn ($m, $k) => ['v' => $k, 'name' => $m[0], 'sub' => $m[1], 'face' => mb_substr($m[0], 0, 1)])->values()],
            'size' => ['title' => __('Shape'), 'rows' => [
                ['v' => 'square_hd',      'name' => __('Square'), 'sub' => __('Logo'),      'shape' => [14, 14]],
                ['v' => 'portrait_4_3',   'name' => __('Post'),   'sub' => __('Instagram'),     'shape' => [12, 16]],
                ['v' => 'portrait_16_9',  'name' => __('Status'), 'sub' => __('Full phone'),   'shape' => [10, 17]],
                ['v' => 'landscape_16_9', 'name' => __('Wide'),   'sub' => __('Banner'),    'shape' => [18, 11]],
            ]],
            'quality' => ['title' => __('Quality'), 'rows' => [
                ['v' => 'image',    'name' => __('Fast'),   'sub' => __('Good for trying ideas'), 'price' => 'image',    'face' => '1'],
                ['v' => 'image_hd', 'name' => __('Better'), 'sub' => __('More detail'),           'price' => 'image_hd', 'face' => '2'],
            ]],
            'say' => ['title' => __('Quality'), 'rows' => [
                ['v' => 'voice',    'name' => __('Standard'), 'sub' => __('Clear'),               'price' => 'voice',    'face' => '1'],
                ['v' => 'voice_hd', 'name' => __('Natural'),  'sub' => __('Sounds more human'),   'price' => 'voice_hd', 'face' => '2'],
            ]],
            'speed' => ['title' => __('Speed'), 'rows' => [
                ['v' => '0.8', 'name' => __('Slow'), 'face' => '−'], ['v' => '1', 'name' => __('Normal'), 'face' => '='], ['v' => '1.2', 'name' => __('Fast'), 'face' => '+'],
            ]],
            'name_voice'    => ['title' => __('Voice'), 'rows' => $who($voices['voice'])],
            'name_voice_hd' => ['title' => __('Voice'), 'rows' => $who($voices['voice_hd'])],
            'idea' => ['title' => __('Ideas'), 'rows' => [
                ['v' => __('Flyer background for a birthday party, gold and black, balloons, empty space in the middle, no text'), 'name' => __('Flyer background'), 'face' => 'F'],
                ['v' => __('Simple logo of a lion head, flat design, orange on white'), 'name' => __('Logo'), 'face' => 'L'],
                ['v' => __('Product photo of a perfume bottle on black stone, soft light, water drops'), 'name' => __('Product photo'), 'face' => 'P'],
                ['v' => __('Plate of jollof rice and fried plantain on a dark table, restaurant menu photo, top view'), 'name' => __('Food menu'), 'face' => 'M'],
                ['v' => __('Lagos skyline at sunset, painted style, warm colours'), 'name' => __('Wallpaper'), 'face' => 'W'],
            ]],
        ],
        'prices' => $prices, 'balance' => $balance, 'symbol' => $symbol, 'made' => $made, 'max' => $maxText,
        'urls' => ['make' => route('playground.make'), 'status' => url('/playground/items')],
        't' => [
            'wallet' => __('Wallet: :p'), 'short' => __('You need :gap more in your wallet.'), 'needText' => __('Type what you want'), 'needPhoto' => __('Choose a photo'), 'needSay' => __('Type some text'), 'needPic' => __('Choose a picture'), 'animate' => __('Animate'), 'makingVideo' => __('Making your video. This can take a few minutes.'),
            'ruleVideo' => __('Works with pictures you made here. Do not use it to copy a real person.'),
            'create' => __('Create'), 'starting' => __('Starting…'), 'making' => __('Making it…'), 'long' => __('Still working…'), 'letters' => __(':n of :m'),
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
    var form = $('pg-form'), grid = $('pg-grid'), source = null;
    var pics = cfg.made.filter(isPic);
    function isPic(o) { return o.status === 'done' && o.tool.indexOf('image') === 0; }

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
        var wide = o.tool === 'voice' || o.tool === 'video', box = el('div', 'pg-item' + (wide ? ' is-wide' : ''));
        box.dataset.ref = o.ref; box.dataset.tool = o.tool;
        if (o.status === 'making') {
            var w = el('div', 'pg-work'), dots = el('div', 'pg-dots'); dots.append(el('i'), el('i'), el('i')); w.append(dots, el('span', null, o.tool === 'video' ? t.makingVideo : t.making)); box.append(w);
        } else if (o.status === 'done' && o.tool === 'video') {
            var v = el('video'); v.controls = true; v.playsInline = true; v.loop = true; v.preload = 'metadata'; v.src = o.url; box.append(v);
        } else if (o.status === 'done' && wide) {
            var a = el('audio'); a.controls = true; a.preload = 'none'; a.src = o.url; box.append(a);
        } else if (o.status === 'done') {
            var link = el('a', 'pg-pic'), img = el('img'); link.href = o.url; link.target = '_blank'; link.rel = 'noopener'; img.alt = o.label; img.loading = 'lazy';
            link.classList.add('is-wait');   // a moving placeholder until the picture has really arrived
            img.onload = function () { link.classList.remove('is-wait'); };
            img.onerror = function () { link.classList.remove('is-wait'); link.replaceChildren(el('span', 'pg-note', t.tapOpen)); };
            img.src = o.url + '?small=1'; link.append(img); box.append(link);
            if (o.tool.indexOf('image') === 0 && form && prices.video !== null) {
                var go = el('button', 'pg-move'); go.type = 'button'; go.append(document.importNode($('pg-film-ico').content, true), el('span', null, t.animate));
                go.addEventListener('click', function () { source = o.ref; setTool('video'); form.scrollIntoView({ block: 'start', behavior: 'smooth' }); }); box.append(go);
            }
        } else {   // not made, or removed after 30 days
            var slim = el('div', 'pg-slim'), face = el('span', 'pg-face'), say = el('span');
            slim.dataset.ref = o.ref; face.append(document.importNode($('pg-no-ico').content, true));
            say.append(el('b', null, o.label), el('small', null, o.status === 'expired' ? t.expired + ' · ' + o.at : (o.why || '') + ' ' + fill(t.back, { p: o.total }))); slim.append(face, say);
            return slim;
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
        if (isPic(o) && !pics.some(function (p) { return p.ref === o.ref; })) { pics.unshift(o); if (form) drawStrip(); }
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
    var sheet = $('pgs'); document.body.append(sheet);

    /* ── Choosing ── */
    var tool = null, pick = { size: 'square_hd', quality: prices.image !== null ? 'image' : 'image_hd', say: prices.voice !== null ? 'voice' : 'voice_hd', speed: '1' }, photo = null, busy = false, unsure = null;
    var bad = $('pg-bad'), words = { image: $('pg-prompt'), voice: $('pg-say'), video: $('pg-extra') };
    function sku() { return tool === 'image' ? pick.quality : tool === 'voice' ? pick.say : tool; }
    function text() { return words[tool] ? words[tool].value.trim() : ''; }
    function price(key, units) { return prices[key] === null || !units ? null : Math.floor((units * prices[key] + 999999) / 1000000) + prices.flat; }   // same whole-number sum as the server
    function units() { return tool === 'voice' ? Array.from(text()).length : tool === 'background' ? (photo ? 1 : 0) : tool === 'video' ? (source ? 1 : 0) : (Array.from(text()).length > 1 ? 1 : 0); }
    function oops(msg) { bad.textContent = msg || ''; bad.hidden = !msg; }

    function draw() {
        var n = units(), total = price(sku(), n), show = total !== null ? total : tool === 'voice' ? 0 : price(sku(), 1) || 0, short = total !== null && total > balance;
        form.querySelectorAll('[data-total]').forEach(function (x) { x.textContent = cash(show); });
        var note = short ? fill(t.short, { gap: cash(Math.ceil(total - balance)) }) : n ? fill(t.wallet, { p: cash(Math.floor(balance)) }) : tool === 'background' ? t.needPhoto : tool === 'video' ? t.needPic : tool === 'voice' ? t.needSay : t.needText;
        form.querySelectorAll('[data-note]').forEach(function (x) { x.textContent = note; });
        $('pg-go').disabled = busy || total === null; $('pg-go').hidden = short; $('pg-fund').hidden = !short;
        $('pg-go-text').textContent = busy ? t.starting : t.create;
        form.querySelectorAll('.pg-box').forEach(function (b) {
            var row = chosen(b.dataset.open); if (!row) return;
            var words = el('span'); words.append(el('b', null, row.name)); if (row.price || row.sub) words.append(el('small', 'pg-num', row.price ? cash(cost(row.price, n) || 0) : row.sub));
            b.replaceChildren(face(row), words, document.importNode($('pg-down-ico').content, true));
        });
        $('pg-count').textContent = fill(t.letters, { n: num(Array.from(words.voice.value.trim()).length), m: num(cfg.max) });
    }
    function drawStrip() {
        if (source && !pics.some(function (p) { return p.ref === source; })) source = null;
        $('pg-strip').replaceChildren.apply($('pg-strip'), pics.map(function (p) {
            var b = el('button'), img = el('img'); b.type = 'button'; b.setAttribute('aria-label', p.label); b.setAttribute('aria-pressed', p.ref === source ? 'true' : 'false');
            img.alt = ''; img.loading = 'lazy'; img.src = p.url + '?small=1'; b.append(img);
            b.addEventListener('click', function () { source = p.ref; oops(''); drawStrip(); draw(); });
            return b;
        }));
        $('pg-strip').hidden = !pics.length; $('pg-first').hidden = !!pics.length;
    }
    function setTool(k) {
        tool = k; oops('');
        form.querySelectorAll('.pg-tab').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.tool === k ? 'true' : 'false'); });
        form.querySelectorAll('[data-part]').forEach(function (p) { p.hidden = p.dataset.part !== k; });
        $('pg-rule').textContent = k === 'image' ? t.ruleImage : k === 'voice' ? t.ruleVoice : k === 'video' ? t.ruleVideo : t.ruleBack;
        if (k === 'video') drawStrip();
        var tab = form.querySelector('.pg-tab[aria-pressed="true"]'), row = tab.parentNode;
        if (row.scrollWidth > row.clientWidth) row.scrollTo({ left: tab.offsetLeft - row.offsetLeft - (row.clientWidth - tab.offsetWidth) / 2, behavior: 'smooth' });
        draw();
    }
    form.querySelectorAll('.pg-tab').forEach(function (b) { b.addEventListener('click', function () { setTool(b.dataset.tool); }); });
    /* ── Choices open in one slide-up list ── */
    var lists = cfg.lists;
    function listOf(key) { return key === 'name' ? 'name_' + pick.say : key; }
    function rowsOf(key) { return lists[listOf(key)].rows.filter(function (x) { return !x.price || prices[x.price] !== null; }); }   // only what is for sale
    function chosen(key) { key = listOf(key); var rows = lists[key] && lists[key].rows; if (!rows) return null; if (!pick[key]) pick[key] = rows[0].v; return rows.filter(function (x) { return x.v === pick[key]; })[0]; }
    function cost(key, n) { return price(key, key.indexOf('voice') === 0 ? Math.max(n, 1) : 1); }
    function face(row) {
        var f = el('span', 'pg-face', row.shape ? null : row.face);
        if (row.shape) { var i = el('i'); i.style.width = row.shape[0] + 'px'; i.style.height = row.shape[1] + 'px'; f.append(i); }
        return f;
    }
    function openList(key) {
        var list = lists[listOf(key)], n = units();
        $('pgs-title').textContent = list.title;
        $('pgs-body').replaceChildren.apply($('pgs-body'), rowsOf(key).map(function (row, i) {
            var b = el('button', 'pgs-row'), say = el('span'), idea = key === 'idea';
            b.type = 'button'; b.style.setProperty('--i', i); b.dataset.v = row.v;
            if (!idea) b.setAttribute('aria-pressed', row === chosen(key) ? 'true' : 'false');
            say.append(el('b', null, row.name)); if (idea || row.sub) say.append(el('small', null, idea ? row.v : row.sub));
            b.append(face(row), say); if (row.price) b.append(el('em', 'pg-num', cash(cost(row.price, n) || 0)));
            b.addEventListener('click', function () {
                if (idea) { words.image.value = row.v; oops(''); } else pick[listOf(key)] = row.v;
                sheet.close(); draw();
            });
            return b;
        }));
        sheet.showModal(); $('pgs-body').scrollTop = 0;
    }
    form.querySelectorAll('[data-open]').forEach(function (b) { b.addEventListener('click', function () { openList(b.dataset.open); }); });
    $('pgs-x').addEventListener('click', function () { sheet.close(); });
    sheet.addEventListener('click', function (e) { if (e.target === sheet) sheet.close(); });
    $('pg-first-go').addEventListener('click', function () { var b = form.querySelector('[data-tool="image"]'); if (b) b.click(); });
    [words.image, words.voice, words.video].forEach(function (w) { w.addEventListener('input', function () { oops(''); draw(); }); });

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
                $('pg-preview').src = seen; $('pg-preview').hidden = false; $('pg-swap').hidden = false; drop.classList.add('has-photo');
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
        if (tool === 'video') { order.source = source; order.move = pick.move; if (text()) order.text = text(); }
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
    // A link can open one tool directly: /playground?tool=video
    var want = new URLSearchParams(location.search).get('tool'), tabs = [].slice.call(form.querySelectorAll('.pg-tab'));
    setTool((tabs.filter(function (b) { return b.dataset.tool === want; })[0] || tabs[0]).dataset.tool);
})();
</script>
@endverbatim
@endpush