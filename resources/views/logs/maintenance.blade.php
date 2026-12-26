@extends('layouts.app')

@section('title', __('Under maintenance'))

@section('content')
<style>
    /* Colours come from layouts/app.blade.php, in light and dark. */
    .mt { max-width:520px; margin:0 auto; overflow:hidden; border:1px solid var(--line); border-radius:26px; background:var(--surface); color:var(--ink); }
    .mt-top { position:relative; isolation:isolate; overflow:hidden; height:132px; background:var(--night); }
    .mt-top .app-bars { right:-8px; bottom:-12px; }
    .mt-body { position:relative; padding:0 20px 22px; }
    .mt-ico { position:relative; z-index:1; display:grid; place-items:center; width:62px; height:62px; margin:-31px 0 14px; border-radius:50%; background:var(--blue); color:#fff; box-shadow:0 0 0 5px var(--surface); }
    .mt h2 { margin:0; color:var(--ink); font-size:20px; font-weight:800; line-height:1.25; letter-spacing:-.03em; }
    .mt p { margin:6px 0 0; color:var(--muted); font-size:13.5px; line-height:1.6; }
    .mt-go { display:flex; flex-direction:column; gap:8px; margin-top:20px; }
    .mt-go a { display:flex; align-items:center; justify-content:center; flex:1; min-height:48px; padding:0 18px; border:1px solid transparent; border-radius:999px; font-size:13.5px; font-weight:700; text-decoration:none; transition:background .2s, border-color .2s; }
    .mt-go a:focus-visible { outline:3px solid var(--accent); outline-offset:2px; }
    .mt-main { background:var(--blue); color:#fff; }
    .mt-main:hover { background:var(--blue-2); }
    .mt-back { color:var(--ink); }
    .mt-go .mt-back { border-color:var(--line); }
    .mt-go .mt-back:hover { border-color:var(--accent); color:var(--accent); }
    @media (min-width:640px) { .mt { margin-top:24px; } .mt-body { padding:0 28px 28px; } .mt-go { flex-direction:row; } }
</style>

<div class="mt">
    <div class="mt-top" aria-hidden="true">
        <svg class="app-bars" viewBox="0 0 120 100" style="width:156px !important;height:130px !important;max-width:none !important"><rect x="0" y="58" width="24" height="60" rx="12"/><rect x="32" y="36" width="24" height="80" rx="12"/><rect x="64" y="10" width="24" height="110" rx="12"/><circle class="app-bars-dot" cx="108" cy="8" r="17"/></svg>
    </div>
    <div class="mt-body">
        <div class="mt-ico" aria-hidden="true">
            <svg width="28" height="28" viewBox="0 0 24 24" style="width:28px !important;height:28px !important" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
        </div>
        <h2>{{ __('The store is under maintenance') }}</h2>
        <p>{{ __("We're making some improvements to the account store. It'll be back shortly — thanks for your patience.") }}</p>
        <div class="mt-go">
            <a href="{{ route('numbers.index') }}" class="mt-main">{{ __('Buy a number instead') }}</a>
            <a href="{{ route('dashboard') }}" class="mt-back">{{ __('Back to dashboard') }}</a>
        </div>
    </div>
</div>
@endsection