@extends('layouts.app')

@section('title', __('SMS Service'))

@section('content')
@php
    // Sizes are set inline so site-wide icon rules cannot shrink them.
    $line = fn (string $d, int $n = 16) => '<svg viewBox="0 0 24 24" width="' . $n . '" height="' . $n . '" style="display:block;flex-shrink:0;width:' . $n . 'px !important;height:' . $n . 'px !important;max-width:none !important" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
    $go    = $line('<path d="m9 6 6 6-6 6"/>', 17);
    $globe = '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.500 2.700 3.800 5.700 3.800 9s-1.300 6.300-3.800 9c-2.500-2.700-3.800-5.700-3.800-9S9.500 5.700 12 3z"/>';
@endphp

<style>
    .ns { display:grid; grid-template-columns:minmax(0,1fr); gap:16px; max-width:560px; margin:0 auto; color:var(--ink); }
    .ns, .ns * { box-sizing:border-box; }
    .ns p, .ns h2 { margin:0; }
    .ns a { color:inherit; text-decoration:none; -webkit-tap-highlight-color:transparent; }

    /* Same brown card and bars as the wallet */
    .ns-top { position:relative; isolation:isolate; overflow:hidden; padding:18px 16px 20px; border-radius:22px; background:var(--night); color:#fff; }
    .ns .ns-top h2 { margin:0; padding-right:96px; color:#fff !important; font-size:18px; font-weight:800; line-height:1.3; letter-spacing:-.03em; }
    .ns .ns-top p { max-width:28em; margin:6px 0 0; text-wrap:balance; padding-right:84px; color:rgba(255,255,255,.76); font-size:12.5px; line-height:1.5; }
    .ns-top .app-bars { right:-14px; bottom:-6px; width:118px !important; height:98px !important; max-width:none !important; }
    .ns-top .app-bars rect { transform-box:fill-box; transform-origin:bottom; animation:ns-grow .7s var(--ease) backwards; }
    .ns-top .app-bars rect:nth-child(2) { animation-delay:.08s; }
    .ns-top .app-bars rect:nth-child(3) { animation-delay:.16s; }

    .ns-list { display:grid; gap:9px; }
    .ns .ns-row { display:flex; align-items:center; gap:12px; min-height:68px; padding:11px 13px 11px 12px; border:1.5px solid var(--line); border-radius:20px; background:var(--surface); transition:border-color .2s, transform .15s; animation:ns-rise .45s var(--ease) backwards; animation-delay:calc(var(--i) * 60ms); }
    .ns .ns-row:hover, .ns .ns-row:focus-visible { border-color:var(--blue); }
    .ns .ns-row:active { transform:scale(.985); }
    .ns .ns-row:focus-visible { outline:3px solid var(--blue-t); outline-offset:1px; }
    .ns-ico { display:grid; place-items:center; flex:0 0 42px; width:42px; height:42px; overflow:hidden; border-radius:50%; background:var(--peach); color:var(--accent); font-size:12px; font-weight:800; }
    .ns-ico img { display:block; width:42px !important; height:42px !important; max-width:none; object-fit:cover; background:none !important; }
    .ns-in { flex:1; min-width:0; }
    .ns-in b { display:block; font-size:14px; font-weight:700; line-height:1.35; letter-spacing:-.02em; }
    .ns-in small { display:block; margin-top:1px; font-size:12px; line-height:1.45; color:var(--muted); overflow-wrap:anywhere; }
    .ns-go { flex:none; color:var(--muted); transition:transform .2s, color .2s; }
    .ns-row:hover .ns-go { color:var(--accent); transform:translateX(3px); }

    .ns-h { display:flex; align-items:center; justify-content:space-between; gap:10px; min-height:32px; margin:0 2px 6px; }
    .ns .ns-h h2 { font-size:14.5px; font-weight:800; letter-spacing:-.02em; color:var(--ink); }
    .ns .ns-h a { padding:7px 0; font-size:12.5px; font-weight:600; color:var(--accent); }
    .ns-wait { flex:none; display:inline-flex; align-items:center; gap:6px; height:26px; padding:0 10px; border-radius:13px; background:var(--peach); color:var(--accent); font-size:11.5px; font-weight:700; }
    .ns-wait i { width:6px; height:6px; border-radius:50%; background:currentColor; animation:ns-blink 1.4s ease-in-out infinite; }
    .ns-num { font-variant-numeric:tabular-nums; }
    .ns .ns-tip { padding:0 2px; font-size:12px; line-height:1.55; color:var(--muted); }

    @media (min-width:640px) { .ns-top { padding:24px; border-radius:26px; } .ns .ns-top h2 { font-size:21px; } .ns-top .app-bars { right:18px; bottom:-26px; width:170px !important; height:142px !important; } }
    @keyframes ns-rise  { from { opacity:0; transform:translateY(12px); } }
    @keyframes ns-grow  { from { transform:scaleY(.15); } }
    @keyframes ns-blink { 50% { opacity:.25; } }
    @media (prefers-reduced-motion:reduce) { .ns *, .ns .ns-row { animation:none !important; transition:none !important; } }
</style>

@include('partials.banners', ['class' => 'mb-4'])

<div class="ns">
    <section class="ns-top">
        <svg class="app-bars" viewBox="0 0 120 100" aria-hidden="true"><rect x="0" y="58" width="24" height="60" rx="12"/><rect x="32" y="36" width="24" height="80" rx="12"/><rect x="64" y="10" width="24" height="110" rx="12"/><circle class="app-bars-dot" cx="108" cy="8" r="17"/></svg>
        <h2>{{ __('Where should your number come from?') }}</h2>
        <p>{{ __('Pick a server to see its services and prices.') }}</p>
    </section>

    @if ($orders->isNotEmpty())
        <section>
            <div class="ns-h"><h2>{{ __('Waiting for a code') }}</h2></div>
            <div class="ns-list">
                @foreach ($orders as $i => $o)
                    <a class="ns-row" style="--i:{{ min($i, 6) }}" href="{{ route('numbers.index', ['server' => $o['server']]) }}#my-numbers">
                        <span class="ns-in"><b class="ns-num">{{ preg_match('/^\d/', (string) $o['number']) ? '+' . $o['number'] : $o['number'] }}</b><small>{{ $o['service'] }}</small></span>
                        <span class="ns-wait"><i></i>{{ __('Open') }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section>
        <div class="ns-h"><h2>{{ __('Servers') }}</h2>@if (Route::has('orders.index'))<a href="{{ route('orders.index') }}">{{ __('My past numbers') }}</a>@endif</div>
        <div class="ns-list">
            @foreach ($servers as $i => $s)
                <a class="ns-row" style="--i:{{ $i + 1 }}" href="{{ route('numbers.index', ['server' => $s['slug']]) }}">
                    <span class="ns-ico">@if ($s['global']){!! $line($globe, 21) !!}@else<img src="https://flagcdn.com/w80/us.png" alt="" onerror="this.replaceWith('US')">@endif</span>
                    <span class="ns-in">
                        <b>{{ $s['name'] }}</b>
                        <small>@if ($s['count'] && $s['global']){{ __('Numbers from :n countries', ['n' => number_format($s['count'])]) }}@elseif ($s['count']){{ __(':n services, from :price', ['n' => number_format($s['count']), 'price' => $s['from']]) }}@else{{ $s['about'] }}@endif</small>
                    </span>
                    <span class="ns-go">{!! $go !!}</span>
                </a>
            @endforeach
        </div>
    </section>

    <p class="ns-tip">{{ __('Prices and services are different on each server. If one has no numbers for your app, try another. No code? Cancel and get a full refund.') }}</p>
</div>
@endsection