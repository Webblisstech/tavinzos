{{-- The look shared by the small account pages: forgot, reset, confirm and verify. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') | {{ config('app.name', 'Tavinzos') }}</title>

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

    <style>
        /* Self-contained: no Tailwind rebuild needed */
        .au { --brand:#d24417; --brand-2:#b5390f; --brand-text:#bc3c10; --bg:#ffffff; --card:#fff; --field:#ffffff;
              --ink:#18181b; --muted:#63636c; --line:#e1e1e5; --glow:transparent;
              --ease:cubic-bezier(.2,.8,.2,1); }
        .dark .au { color-scheme:dark; --brand-text:#ff9166; --bg:#0f0f11; --card:#19191c; --field:#222226;
                    --ink:#f4f4f5; --muted:#a3a3ad; --line:#36363c; --glow:transparent; }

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
                   background:var(--card); box-shadow:0 30px 60px -36px rgba(15,15,20,.28); animation:au-card .7s var(--ease) .08s backwards; }
        .au-card h1 { margin:0; text-align:center; font-size:24px; font-weight:700; letter-spacing:-.025em; line-height:1.1; color:var(--ink); }
        .au-sub { margin:6px 0 22px; text-align:center; font-size:13.5px; color:var(--muted); }

        /* Staggered entrance */
        .au-in { animation:au-rise .55s var(--ease) backwards; animation-delay:calc(.18s + var(--i, 0) * .06s); }

        .au-status { margin:0 0 20px; padding:12px 14px; border-radius:12px; font-size:13px; font-weight:500; text-align:center;
                     background:rgba(22,163,74,.1); color:#166534; }
        .dark .au-status { color:#86efac; }

        /* Fields */
        .au-field { margin-bottom:14px; }
        .au-field > label { display:block; margin-bottom:6px; font-size:13px; font-weight:500; color:var(--ink); }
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

        .au-link { color:var(--brand-text); font-weight:600; text-underline-offset:3px; }
        .au-link:hover { text-decoration:underline; }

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
        .au a:focus-visible, .au button:focus-visible { outline:3px solid var(--brand-text); outline-offset:3px; }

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

        /* The round picture on top of the card */
        .au-ico { position:relative; display:grid; place-items:center; width:64px; height:64px; margin:0 auto 16px; border-radius:50%; background:#fae8e0; color:#bc3c10; animation:au-pop .55s cubic-bezier(.3,1.5,.5,1) .3s backwards; }
        .dark .au-ico { background:#38231b; color:#ff9166; }
        .au-ico svg { display:block; width:29px !important; height:29px !important; }
        .au-ico.is-ok { background:rgba(13,132,86,.12); color:#0d8456; }
        .dark .au-ico.is-ok { background:rgba(74,222,159,.14); color:#4ade9f; }
        .au-ico .draw { stroke-dasharray:60; animation:au-draw .8s var(--ease) .65s backwards; }
        .au-card h1 { text-wrap:balance; } .au-sub { line-height:1.55; text-wrap:balance; }
        .au-tip { margin:0 0 18px; padding:12px 14px; border-radius:14px; background:#f6f6f7; color:var(--muted); font-size:12.5px; line-height:1.55; }
        .dark .au-tip { background:#222226; }
        .au-tip b { color:var(--ink); font-weight:600; }
        .au-back { display:inline-flex; align-items:center; gap:6px; min-height:36px; }
        .au-back svg { width:15px !important; height:15px !important; transition:transform .2s; }
        .au-back:hover svg { transform:translateX(-3px); }
        .au-plain { min-height:40px; padding:0 12px; border:0; background:transparent; color:var(--muted); font-size:13px; font-weight:600; cursor:pointer; }
        .au-plain:hover { color:var(--brand-text); }

        /* What a new password needs, ticked while typing */
        .au-rules { display:grid; gap:5px; margin:-4px 0 14px; padding:0; list-style:none; font-size:12.5px; color:var(--muted); }
        .au-rules li { display:flex; align-items:center; gap:8px; transition:color .2s; }
        .au-rules i { display:grid; place-items:center; flex:none; width:16px; height:16px; border:1.5px solid var(--line); border-radius:50%; color:transparent; transition:background .2s, border-color .2s; }
        .au-rules svg { width:9px !important; height:9px !important; }
        .au-rules .is-ok { color:#0d8456; } .dark .au-rules .is-ok { color:#4ade9f; }
        .au-rules .is-ok i { border-color:#0d8456; background:#0d8456; color:#fff; }

        @keyframes au-draw { from { stroke-dashoffset:60; } }
    </style>
</head>

<body class="au">
<main class="au-page">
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
        @yield('content')
    </div>
</main>

<script>
    (function () {
        // Show or hide a password
        document.querySelectorAll('[data-toggle]').forEach(function (eye) {
            eye.addEventListener('click', function () {
                var pw = document.getElementById(eye.dataset.toggle), show = pw.type === 'password';
                pw.type = show ? 'text' : 'password';
                eye.setAttribute('aria-pressed', show ? 'true' : 'false');
            });
        });

        // Ticks for the new password. The server still checks it again.
        var pw = document.getElementById('password'), again = document.getElementById('password_confirmation');
        var tests = { size: function () { return pw.value.length >= 8; }, same: function () { return pw.value !== '' && pw.value === again.value; } };
        function rules() { document.querySelectorAll('[data-rule]').forEach(function (li) { li.classList.toggle('is-ok', tests[li.dataset.rule]()); }); }
        if (pw && again) { pw.addEventListener('input', rules); again.addEventListener('input', rules); rules(); }

        // Spinner, and no double submits. After an email was sent, the button waits before it can send another.
        document.querySelectorAll('.au form').forEach(function (form) {
            var btn = form.querySelector('.au-btn'); if (!btn) return;
            var word = btn.querySelector('span'), text = word.textContent, left = Number(btn.dataset.wait || 0);
            function busy(on) { btn.disabled = on || left > 0; btn.classList.toggle('is-busy', on); }
            (function tick() {
                word.textContent = left > 0 ? text + ' (' + left + ')' : text;
                btn.disabled = left > 0;
                if (left > 0) { left--; setTimeout(tick, 1000); }
            })();
            form.addEventListener('submit', function (e) { if (btn.disabled) return e.preventDefault(); busy(true); });
            window.addEventListener('pageshow', function (e) { if (e.persisted) busy(false); });
        });
    })();
</script>
</body>
</html>