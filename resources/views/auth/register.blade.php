<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Create account') }} · {{ config('app.name', 'Tavinzos') }}</title>

    {{-- Before-paint theme guard --}}
    <script>
        (function () {
            var t = null;
            try { t = localStorage.getItem('theme'); } catch (e) {}
            var dark = t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', dark);
        })();
    </script>

    @if (view()->exists('partials.head'))
        @include('partials.head')
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @php
        // Pre-filled from a ?ref= link or cookie.
        $prefRef = old('ref', request('ref', request()->cookie('ref') ?? ''));

        // The Google button appears only when its route and client ID are set up.
        $googleRoute = config('services.google.client_id') && \Illuminate\Support\Facades\Route::has('google.redirect')
            ? 'google.redirect' : null;

        // The Cloudflare check appears only when a site key is configured.
        $turnstileKey = config('services.turnstile.key');
    @endphp

    <style>
        /* Self-contained: no Tailwind rebuild needed */
        .au { --brand:#d24417; --brand-2:#b5390f; --brand-text:#bc3c10; --bg:#fbf9f7; --card:#fff; --field:#fdfbfa;
              --ink:#1f1512; --muted:#6f625c; --line:#e6dbd4; --glow:rgba(210,68,23,.13);
              --ease:cubic-bezier(.2,.8,.2,1); }
        .dark .au { color-scheme:dark; --brand-text:#ff9166; --bg:#140d0a; --card:#201612; --field:#291d18;
                    --ink:#f6ede8; --muted:#b7a69c; --line:#43332b; --glow:rgba(210,68,23,.24); }

        body.au { margin:0; background:var(--bg); color:var(--ink); -webkit-font-smoothing:antialiased;
                  font-family:'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; }
        .au *, .au *::before, .au *::after { box-sizing:border-box; }
        .au a { text-decoration:none; }
        .au h1, .au b, .au p, .au a, .au label, .au span, .au input, .au button { font-family:inherit; }

        .au-page { position:relative; isolation:isolate; overflow:hidden; min-height:100vh; min-height:100dvh;
                   display:flex; flex-direction:column; align-items:center; justify-content:center;
                   padding:40px 16px calc(40px + env(safe-area-inset-bottom)); }

        /* Drifting background glow */
        .au-glow { position:absolute; z-index:-1; width:460px; height:460px; border-radius:50%; pointer-events:none;
                   background:radial-gradient(circle, var(--glow), transparent 68%); }
        .au-glow.a { top:-150px; left:-130px; animation:au-drift 16s ease-in-out infinite alternate; }
        .au-glow.b { bottom:-170px; right:-140px; animation:au-drift 20s ease-in-out infinite alternate-reverse; }

        /* Logo */
        .au-logo { display:flex; align-items:center; gap:10px; margin-bottom:22px; color:var(--brand-text); animation:au-rise .6s var(--ease) backwards; }
        .au-mark { display:grid; place-items:center; width:42px; height:42px; border-radius:13px; color:#fff;
                   background:linear-gradient(145deg, #ee7444, #b5390f); box-shadow:0 14px 26px -12px rgba(210,68,23,.7); }
        .au-mark svg { width:25px !important; height:25px !important; }
        .au-mark .bar { transform-box:fill-box; transform-origin:bottom; animation:au-bar .5s var(--ease) backwards; }
        .au-mark .bar:nth-of-type(1) { animation-delay:.35s; }
        .au-mark .bar:nth-of-type(2) { animation-delay:.45s; }
        .au-mark .bar:nth-of-type(3) { animation-delay:.55s; }
        .au-mark .dot { transform-box:fill-box; transform-origin:center; animation:au-pop .5s cubic-bezier(.3,1.6,.5,1) .7s backwards; }
        .au-logo b { font-size:22px; font-weight:800; letter-spacing:-.035em; line-height:1; }

        /* Card */
        .au-card { width:100%; max-width:400px; padding:30px 24px 26px; border:1px solid var(--line); border-radius:26px;
                   background:var(--card); box-shadow:0 30px 60px -36px rgba(42,23,16,.28); animation:au-card .7s var(--ease) .08s backwards; }
        .au-card h1 { margin:0; text-align:center; font-size:24px; font-weight:700; letter-spacing:-.025em; line-height:1.1; color:var(--ink); }
        .au-sub { margin:6px 0 22px; text-align:center; font-size:13.5px; color:var(--muted); }

        /* Staggered entrance */
        .au-in { animation:au-rise .55s var(--ease) backwards; animation-delay:calc(.18s + var(--i, 0) * .06s); }

        .au-status { margin:0 0 20px; padding:12px 14px; border-radius:12px; font-size:13px; font-weight:500; text-align:center;
                     background:rgba(22,163,74,.1); color:#166534; }
        .dark .au-status { color:#86efac; }

        .au-google { display:flex; align-items:center; justify-content:center; gap:10px; height:46px; border:1px solid var(--line); border-radius:999px;
                     background:var(--card); color:var(--ink); font-size:14px; font-weight:500; transition:border-color .2s, box-shadow .2s, transform .15s; }
        .au-google:hover { border-color:#c2b1a7; box-shadow:0 10px 20px -14px rgba(42,23,16,.4); transform:translateY(-1px); }
        .au-google:active { transform:scale(.985); }
        .au-google svg { width:18px; height:18px; }
        .au-or { display:flex; align-items:center; gap:12px; margin:18px 0; font-size:12.5px; color:var(--muted); }
        .au-or::before, .au-or::after { content:""; flex:1; height:1px; background:var(--line); }

        /* Fields */
        .au-field { margin-bottom:14px; }
        .au-field > label { display:block; margin-bottom:6px; font-size:13px; font-weight:500; color:var(--ink); }
        .au-field > label small { float:right; font-size:11.5px; font-weight:400; line-height:1.7; color:var(--muted); }
        .au .au-box input.is-code { text-transform:uppercase; letter-spacing:.06em; }
        .au .au-box input.is-code::placeholder { text-transform:none; letter-spacing:0; }
        .au-box { position:relative; display:block; }
        .au-lead { position:absolute; left:14px; top:50%; width:18px; height:18px; margin-top:-9px; color:var(--muted); pointer-events:none;
                   transition:color .2s, transform .35s cubic-bezier(.3,1.6,.5,1); }
        .au .au-box input { display:block; width:100%; height:46px; margin:0; padding:0 14px 0 42px; border:1px solid var(--line); border-radius:16px; outline:0;
                            background:var(--field); color:var(--ink); font-family:inherit; font-size:16px; font-weight:500; line-height:1.2; box-shadow:none;
                            transition:border-color .2s, box-shadow .2s, background .2s; }
        .au .au-box input.has-eye { padding-right:48px; }
        .au .au-box input::placeholder { font-size:14px; color:var(--muted); opacity:.75; font-weight:400; }
        .au .au-box input:focus { border-color:var(--brand); background:var(--card); box-shadow:0 0 0 4px rgba(210,68,23,.13); }
        .au-box:focus-within .au-lead { color:var(--brand-text); transform:scale(1.12); }
        .au .au-box input:-webkit-autofill { -webkit-text-fill-color:var(--ink); -webkit-box-shadow:0 0 0 60px var(--field) inset; caret-color:var(--ink); }
        .au .au-box input:-webkit-autofill:focus { -webkit-box-shadow:0 0 0 60px var(--card) inset, 0 0 0 4px rgba(210,68,23,.13); }
        .au-field.has-error .au-box { animation:au-shake .45s ease .7s; }
        .au .au-field.has-error input { border-color:var(--brand); }
        .au-error { margin:6px 0 0; font-size:12px; font-weight:500; color:var(--brand-text); }

        .au-eye { position:absolute; right:1px; top:1px; display:grid; place-items:center; width:44px; height:44px; padding:0; border:0; border-radius:11px;
                  background:transparent; color:var(--muted); cursor:pointer; transition:color .2s; }
        .au-eye:hover { color:var(--ink); }
        .au-eye svg { width:19px; height:19px; }
        .au-eye .slash { stroke-dasharray:26; stroke-dashoffset:26; transition:stroke-dashoffset .28s var(--ease); }
        .au-eye[aria-pressed="true"] .slash { stroke-dashoffset:0; }

        .au-row { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px 16px; margin-bottom:18px; font-size:13px; }
        .au-row label { display:inline-flex; align-items:center; gap:9px; min-height:32px; color:var(--muted); cursor:pointer; }
        .au .au-row input { width:16px; height:16px; margin:0; accent-color:var(--brand); color:var(--brand); cursor:pointer; }
        .au-link { color:var(--brand-text); font-weight:600; text-underline-offset:3px; }
        .au-link:hover { text-decoration:underline; }

        .au-check { margin-bottom:20px; min-height:65px; }

        /* Button */
        .au-btn { position:relative; overflow:hidden; display:flex; align-items:center; justify-content:center; gap:10px; width:100%; height:48px; border:0; border-radius:999px;
                  background:var(--brand); color:#fff; font-family:inherit; font-size:14.5px; font-weight:600; line-height:1; cursor:pointer;
                  box-shadow:0 18px 30px -16px rgba(210,68,23,.75); transition:background .2s, transform .15s, box-shadow .2s; }
        .au-btn::after { content:""; position:absolute; top:0; bottom:0; left:-45%; width:32%; transform:skewX(-20deg);
                         background:linear-gradient(90deg, transparent, rgba(255,255,255,.32), transparent); animation:au-shine .9s ease-out 1.1s; }
        .au-btn:hover { background:var(--brand-2); transform:translateY(-1px); box-shadow:0 22px 34px -16px rgba(210,68,23,.85); }
        .au-btn:active { transform:scale(.985); }
        .au-btn:disabled { cursor:wait; transform:none; opacity:.88; }
        .au-btn i { display:none; width:19px; height:19px; border-radius:50%; border:2.5px solid rgba(255,255,255,.4); border-top-color:#fff; animation:au-spin .7s linear infinite; }
        .au-btn.is-busy i { display:block; }

        .au-foot { margin:20px 0 0; text-align:center; font-size:13px; color:var(--muted); }
        .au a:focus-visible, .au button:focus-visible, .au-row input:focus-visible { outline:3px solid var(--brand-text); outline-offset:3px; }

        @media (max-width:374px) { .au-card { padding:26px 18px 22px; } .au-card h1 { font-size:22px; } }
        /* Phones keep 16px typed text: below that, iPhones zoom the page on tap */
        @media (hover:hover) and (pointer:fine) { .au .au-box input { font-size:14px; } }

        @keyframes au-rise  { from { opacity:0; transform:translateY(14px); } }
        @keyframes au-card  { from { opacity:0; transform:translateY(26px) scale(.975); } }
        @keyframes au-bar   { from { transform:scaleY(0); } }
        @keyframes au-pop   { from { opacity:0; transform:scale(0); } }
        @keyframes au-drift { to { transform:translate(80px, 60px) scale(1.15); } }
        @keyframes au-shine { to { left:120%; } }
        @keyframes au-spin  { to { transform:rotate(360deg); } }
        @keyframes au-shake { 20% { transform:translateX(-7px); } 40% { transform:translateX(6px); } 60% { transform:translateX(-4px); } 80% { transform:translateX(2px); } }
        @media (prefers-reduced-motion: reduce) {
            .au *, .au *::before, .au *::after { animation:none !important; transition:none !important; }
        }
    </style>
</head>

<body class="au">
<main class="au-page">
    <span class="au-glow a" aria-hidden="true"></span>
    <span class="au-glow b" aria-hidden="true"></span>

    <div class="au-logo">
        <span class="au-mark">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path class="bar" d="M5 16.5v-2" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
                <path class="bar" d="M9 16.5v-5" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
                <path class="bar" d="M13 16.5v-8" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
                <g class="dot"><circle cx="18" cy="6.5" r="3.4" fill="currentColor"/><path d="m16.7 6.5 1 1 1.6-1.9" stroke="#D24417" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></g>
            </svg>
        </span>
        <b>{{ config('app.name', 'Tavinzos') }}</b>
    </div>

    <div class="au-card">
        <h1 class="au-in" style="--i:0">{{ __('Create account') }}</h1>
        <p class="au-sub au-in" style="--i:1">{{ __('Get started in a minute') }}</p>

        @if (session('status'))
            <div class="au-status" role="status">{{ session('status') }}</div>
        @endif

        @if ($googleRoute)
            <a href="{{ route($googleRoute) }}" class="au-google au-in" style="--i:2">
                <svg viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.7 1.2 9.2 3.6l6.9-6.9C35.9 2.4 30.5 0 24 0 14.6 0 6.5 5.4 2.6 13.2l8 6.2C12.4 13.7 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M47 24.6c0-1.6-.2-3.1-.4-4.6H24v9h12.9c-.6 3-2.2 5.5-4.8 7.2l7.7 6C44.4 38 47 31.8 47 24.6z"/><path fill="#FBBC05" d="M10.5 28.6a14.5 14.5 0 0 1 0-9.2l-8-6.2a24 24 0 0 0 0 21.6l8-6.2z"/><path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.7-6c-2.2 1.4-4.9 2.3-8.2 2.3-6.3 0-11.6-4.2-13.5-9.9l-8 6.2C6.5 42.6 14.6 48 24 48z"/></svg>
                {{ __('Sign up with Google') }}
            </a>
            <div class="au-or au-in" style="--i:3">{{ __('or continue with email') }}</div>
        @endif

        <form method="POST" action="{{ route('register') }}" id="register-form">
            @csrf

            <div class="au-field au-in {{ $errors->has('name') ? 'has-error' : '' }}" style="--i:4">
                <label for="name">{{ __('Name') }}</label>
                <span class="au-box">
                    <input id="name" name="name" value="{{ old('name') }}" type="text" required autocomplete="name"
                           @if ($errors->has('name')) aria-invalid="true" aria-describedby="name-error" @endif>
                    <svg class="au-lead" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4.5 20.5c.8-4 3.8-6 7.5-6s6.7 2 7.5 6"/></svg>
                </span>
                @error('name')<p class="au-error" id="name-error">{{ $message }}</p>@enderror
            </div>

            <div class="au-field au-in {{ $errors->has('username') ? 'has-error' : '' }}" style="--i:5">
                <label for="username"><small>{{ __('optional') }}</small>{{ __('Username') }}</label>
                <span class="au-box">
                    <input id="username" name="username" value="{{ old('username') }}" type="text" maxlength="40" autocomplete="username" autocapitalize="none" spellcheck="false"
                           @if ($errors->has('username')) aria-invalid="true" aria-describedby="username-error" @endif>
                    <svg class="au-lead" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M16 8v5.200a2.600 2.600 0 0 0 5.200 0V12a9.200 9.200 0 1 0-3.700 7.400"/></svg>
                </span>
                @error('username')<p class="au-error" id="username-error">{{ $message }}</p>@enderror
            </div>

            <div class="au-field au-in {{ $errors->has('email') ? 'has-error' : '' }}" style="--i:6">
                <label for="email">{{ __('Email address') }}</label>
                <span class="au-box">
                    <input id="email" name="email" value="{{ old('email') }}" type="email" required autocomplete="email" autocapitalize="none" placeholder="you@example.com"
                           @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
                    <svg class="au-lead" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m3.500 7.500 8.500 6 8.500-6"/></svg>
                </span>
                @error('email')<p class="au-error" id="email-error">{{ $message }}</p>@enderror
            </div>

            <div class="au-field au-in {{ $errors->has('phone') ? 'has-error' : '' }}" style="--i:7">
                <label for="phone">{{ __('Phone number') }}</label>
                <span class="au-box">
                    <input id="phone" name="phone" value="{{ old('phone') }}" type="tel" required autocomplete="tel" inputmode="tel" placeholder="08012345678"
                           @if ($errors->has('phone')) aria-invalid="true" aria-describedby="phone-error" @endif>
                    <svg class="au-lead" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6.500" y="2.500" width="11" height="19" rx="2.5"/><path d="M10.500 18.500h3"/></svg>
                </span>
                @error('phone')<p class="au-error" id="phone-error">{{ $message }}</p>@enderror
            </div>

            <div class="au-field au-in {{ $errors->has('password') ? 'has-error' : '' }}" style="--i:8">
                <label for="password">{{ __('Password') }}</label>
                <span class="au-box">
                    <input id="password" name="password" type="password" class="has-eye" required autocomplete="new-password"
                           @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
                    <svg class="au-lead" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2.5"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 15v1.500"/></svg>
                    <button type="button" class="au-eye" data-toggle="password" aria-pressed="false" aria-label="{{ __('Show password') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.500-7 10-7 10 7 10 7-3.500 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/><path class="slash" d="M3.500 3.500l17 17"/></svg>
                    </button>
                </span>
                @error('password')<p class="au-error" id="password-error">{{ $message }}</p>@enderror
            </div>

            <div class="au-field au-in {{ $errors->has('password_confirmation') ? 'has-error' : '' }}" style="--i:9">
                <label for="password_confirmation">{{ __('Confirm password') }}</label>
                <span class="au-box">
                    <input id="password_confirmation" name="password_confirmation" type="password" class="has-eye" required autocomplete="new-password"
                           @if ($errors->has('password_confirmation')) aria-invalid="true" aria-describedby="password_confirmation-error" @endif>
                    <svg class="au-lead" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2.5"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 15v1.500"/></svg>
                    <button type="button" class="au-eye" data-toggle="password_confirmation" aria-pressed="false" aria-label="{{ __('Show password') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.500-7 10-7 10 7 10 7-3.500 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/><path class="slash" d="M3.500 3.500l17 17"/></svg>
                    </button>
                </span>
                @error('password_confirmation')<p class="au-error" id="password_confirmation-error">{{ $message }}</p>@enderror
                <p class="au-error" id="pw-match" role="status" hidden>{{ __('Passwords do not match.') }}</p>
            </div>

            <div class="au-field au-in {{ $errors->has('ref') ? 'has-error' : '' }}" style="--i:10">
                <label for="ref"><small>{{ __('optional') }}</small>{{ __('Referral code') }}</label>
                <span class="au-box">
                    <input id="ref" name="ref" value="{{ $prefRef }}" type="text" class="is-code" maxlength="12" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="{{ __('e.g. AB12CD') }}"
                           @if ($errors->has('ref')) aria-invalid="true" aria-describedby="ref-error" @endif>
                    <svg class="au-lead" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3.500" y="8" width="17" height="4.500" rx="1.200"/><path d="M5 12.500V20h14v-7.500M12 8v12M12 8S10.500 3.500 8 3.500a2.200 2.200 0 0 0 0 4.500zM12 8s1.500-4.500 4-4.500a2.200 2.200 0 0 1 0 4.500z"/></svg>
                </span>
                @error('ref')<p class="au-error" id="ref-error">{{ $message }}</p>@enderror
            </div>

            @if ($turnstileKey)
                <div class="au-check au-in" style="--i:11">
                    <div class="cf-turnstile" id="cf-check" data-sitekey="{{ $turnstileKey }}" data-size="flexible"></div>
                    @error('cf-turnstile-response')<p class="au-error">{{ $message }}</p>@enderror
                </div>
                <script>
                    document.getElementById('cf-check').dataset.theme =
                        document.documentElement.classList.contains('dark') ? 'dark' : 'light';
                </script>
                <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
            @endif

            <div class="au-in" style="--i:11">
                <button type="submit" class="au-btn" id="register-btn"><i aria-hidden="true"></i><span>{{ __('Create account') }}</span></button>
            </div>
        </form>

        <p class="au-foot au-in" style="--i:12">
            {{ __('Already have an account?') }}
            <a href="{{ route('login') }}" class="au-link">{{ __('Sign in') }}</a>
        </p>
    </div>
</main>

<script>
    (function () {
        document.querySelectorAll('[data-toggle]').forEach(function (eye) {
            var input = document.getElementById(eye.dataset.toggle);
            eye.addEventListener('click', function () {
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                eye.setAttribute('aria-pressed', show ? 'true' : 'false');
            });
        });

        // Tell them the passwords differ before the form is sent
        var pw = document.getElementById('password');
        var again = document.getElementById('password_confirmation');
        var note = document.getElementById('pw-match');
        function match() {
            var bad = again.value !== '' && again.value !== pw.value;
            again.setCustomValidity(bad ? note.textContent : '');
            note.hidden = !bad || (document.activeElement === again && again.value.length < pw.value.length);
        }
        [pw, again].forEach(function (n) { n.addEventListener('input', match); n.addEventListener('blur', match); });

        // Spinner, and no double submits
        var btn = document.getElementById('register-btn');
        function busy(on) { btn.disabled = on; btn.classList.toggle('is-busy', on); }
        document.getElementById('register-form').addEventListener('submit', function () { busy(true); });
        window.addEventListener('pageshow', function () { busy(false); });   // coming back with the Back button
    })();
</script>
</body>
</html>