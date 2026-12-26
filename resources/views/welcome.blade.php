<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ffffff">
    @php
        $brand = config('app.name', 'Tavinzos');
        $wa    = '2348051531224';

        // Real figures only — counted from the database, cached for 10 minutes.
        // Anything that can't be counted is simply not shown.
        $stats = \Illuminate\Support\Facades\Cache::remember('landing:stats', 600, function () {
            $count = function (callable $q) { try { return (int) $q(); } catch (\Throwable) { return 0; } };
            return [
                'users'  => $count(fn () => \Illuminate\Support\Facades\DB::table('users')->count()),
                'codes'  => $count(fn () => \Illuminate\Support\Facades\DB::table('verifications')->where('status', 'completed')->count()),
                'orders' => $count(fn () => \Illuminate\Support\Facades\DB::table('log_orders')->where('status', 'delivered')->count()),
            ];
        });
        $nice = function (int $n) {
            if ($n >= 1000000) return floor($n / 100000) / 10 . 'M+';
            if ($n >= 10000)   return floor($n / 1000) . 'K+';
            if ($n >= 1000)    return number_format(floor($n / 100) * 100) . '+';
            return number_format($n);
        };
        $statRows = array_values(array_filter([
            $stats['users']  > 0 ? [$nice($stats['users']),  __('Registered users'),   'var(--blue)']  : null,
            $stats['codes']  > 0 ? [$nice($stats['codes']),  __('Codes delivered'),    'var(--green)'] : null,
            $stats['orders'] > 0 ? [$nice($stats['orders']), __('Account orders'),     'var(--pink)']  : null,
            ['200+', __('Countries'), 'var(--coral)'],
        ]));
        $services = ['whatsapp' => 'WhatsApp', 'telegram' => 'Telegram', 'instagram' => 'Instagram', 'facebook' => 'Facebook',
                     'tiktok' => 'TikTok', 'google' => 'Google', 'x' => 'X', 'snapchat' => 'Snapchat', 'discord' => 'Discord',
                     'signal' => 'Signal', 'tinder' => 'Tinder', 'paypal' => 'PayPal'];
    @endphp
    <title>{{ $brand }} — {{ __('SMS verification & accounts, made simple') }}</title>
    <meta name="description" content="{{ __('Rent virtual numbers to receive OTP codes and buy ready-made accounts. One wallet, one dashboard, instant delivery.') }}">

    <script>
        (function () {
            var t = localStorage.getItem('theme');
            var dark = t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', dark);
        })();
    </script>

    @include('partials.head')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">

    <style>
        :root { --blue:#3b78f0; --blue-2:#2f62d8; --green:#57c25c; --pink:#ea6fb4; --coral:#ec5c3d; --violet:#8b5cf6; --amber:#f5a524; --night:#121a2e;
                --bg:#ffffff; --bg-2:#f4f6fb; --ink:#0f172a; --muted:#64748b; --line:#e7eaf2; --card:#ffffff; --ease:cubic-bezier(.2,.7,.2,1);
                --font:'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; }
        .dark { --bg:#0b1020; --bg-2:#0f1529; --ink:#e8ebf3; --muted:#959db3; --line:#222a40; --card:#11182b; }
        *, *::before, *::after { box-sizing:border-box; }
        html { scroll-behavior:smooth; }
        body { margin:0; background:var(--bg); color:var(--ink); font-family:var(--font) !important; -webkit-font-smoothing:antialiased; overflow-x:hidden; }
        body, button, input { font-family:var(--font) !important; }
        a { color:inherit; text-decoration:none; }
        img { max-width:100%; }
        .lp-wrap { width:100%; max-width:1200px; margin:0 auto; padding:0 18px; }
        @media (min-width:640px) { .lp-wrap { padding:0 28px; } }
        .lp-num { font-variant-numeric:tabular-nums; letter-spacing:-.02em; }

        /* Buttons */
        .lp-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; height:48px; padding:0 22px; border-radius:999px;
                  font-size:13.5px; font-weight:800; white-space:nowrap; transition:transform .2s var(--ease), box-shadow .2s, background .2s; }
        .lp-btn:active { transform:scale(.97); }
        .lp-btn svg { width:16px; height:16px; }
        .lp-btn.main { background:var(--blue); color:#fff; box-shadow:0 14px 28px -14px rgba(59,120,240,.85); }
        .lp-btn.main:hover { background:var(--blue-2); transform:translateY(-1px); }
        .lp-btn.ghost { border:1px solid var(--line); background:var(--card); color:var(--ink); }
        .lp-btn.ghost:hover { border-color:var(--blue); color:var(--blue); }
        .lp-btn.white { background:#fff; color:var(--blue); box-shadow:0 14px 28px -14px rgba(0,0,0,.4); }
        .lp-btn.sm { height:40px; padding:0 16px; font-size:12.5px; }

        /* ── Nav ── */
        .lp-nav { position:sticky; top:0; z-index:50; background:color-mix(in srgb, var(--bg) 82%, transparent); backdrop-filter:blur(14px);
                  border-bottom:1px solid transparent; transition:border-color .3s, box-shadow .3s; }
        .lp-nav.is-scrolled { border-color:var(--line); box-shadow:0 10px 30px -24px rgba(15,23,42,.4); }
        .lp-nav-in { display:flex; align-items:center; justify-content:space-between; gap:12px; height:66px; }
        .lp-links { display:none; gap:28px; font-size:13px; font-weight:700; color:var(--muted); }
        .lp-links a:hover { color:var(--ink); }
        @media (min-width:960px) { .lp-links { display:flex; } }
        .lp-nav-cta { display:flex; align-items:center; gap:8px; }
        .lp-login { display:none; }
        @media (min-width:640px) { .lp-login { display:inline-flex; } }
        .lp-burger { display:grid; place-items:center; width:40px; height:40px; border:1px solid var(--line); border-radius:999px; background:var(--card); color:var(--ink); cursor:pointer; }
        .lp-burger svg { width:18px; height:18px; }
        @media (min-width:960px) { .lp-burger { display:none; } }
        .lp-menu { display:grid; gap:4px; padding:10px 18px 18px; border-top:1px solid var(--line); background:var(--bg); }
        .lp-menu[hidden] { display:none; }
        .lp-menu a { display:flex; align-items:center; height:44px; padding:0 12px; border-radius:12px; font-size:14px; font-weight:700; }
        .lp-menu a:hover { background:var(--bg-2); }
        .lp-menu .lp-btn { margin-top:8px; }
        @media (min-width:960px) { .lp-menu { display:none !important; } }

        /* ── Hero ── */
        .lp-hero { position:relative; overflow:hidden; padding:40px 0 56px; }
        @media (min-width:960px) { .lp-hero { padding:72px 0 88px; } }
        .lp-blob { position:absolute; border-radius:999px; filter:blur(70px); opacity:.35; pointer-events:none; animation:lp-drift 16s ease-in-out infinite; }
        .lp-blob.a { width:420px; height:420px; right:-120px; top:-80px; background:var(--blue); }
        .lp-blob.b { width:300px; height:300px; left:-100px; top:240px; background:var(--pink); animation-duration:20s; animation-direction:reverse; }
        .lp-blob.c { width:260px; height:260px; right:22%; bottom:-120px; background:var(--green); animation-duration:18s; }
        .dark .lp-blob { opacity:.22; }
        .lp-hero-grid { position:relative; display:grid; gap:44px; align-items:center; grid-template-columns:minmax(0,1fr); }
        @media (min-width:960px) { .lp-hero-grid { grid-template-columns:minmax(0,1.05fr) minmax(0,.95fr); gap:40px; } }
        .lp-eyebrow { display:inline-flex; align-items:center; gap:8px; padding:6px 12px 6px 6px; border:1px solid var(--line); border-radius:999px; background:var(--card);
                      font-size:11.5px; font-weight:700; color:var(--muted); }
        .lp-eyebrow b { padding:3px 9px; border-radius:999px; background:var(--green); color:#fff; font-size:10px; font-weight:800; }
        .lp-hero h1 { margin:18px 0 0; font-size:clamp(34px, 8.6vw, 62px); line-height:1.03; font-weight:800; letter-spacing:-.04em; }
        .lp-hero h1 .hl { background:linear-gradient(100deg, var(--blue), var(--violet) 55%, var(--pink)); -webkit-background-clip:text; background-clip:text; color:transparent; }
        .lp-hero p.lead { max-width:520px; margin:18px 0 0; font-size:clamp(14px, 3.6vw, 16px); line-height:1.65; color:var(--muted); }
        .lp-hero-cta { display:flex; flex-wrap:wrap; gap:10px; margin-top:26px; }
        @media (max-width:420px) { .lp-hero-cta .lp-btn { flex:1 1 100%; } }
        .lp-trust { display:grid; grid-template-columns:repeat(3, minmax(0,1fr)); gap:10px; margin-top:30px; max-width:520px; }
        .lp-trust div { display:flex; align-items:center; gap:8px; min-width:0; font-size:11.5px; font-weight:700; color:var(--ink); }
        .lp-trust i { display:grid; place-items:center; width:28px; height:28px; flex-shrink:0; border-radius:9px; background:var(--c); color:#fff; }
        .lp-trust i svg { width:14px; height:14px; }
        .lp-trust span { overflow:hidden; text-overflow:ellipsis; }
        @media (max-width:420px) { .lp-trust { grid-template-columns:1fr; gap:8px; } }

        /* Phone mock */
        .lp-stage { position:relative; display:flex; justify-content:center; padding:10px 0; }
        .lp-phone { position:relative; width:min(300px, 82vw); padding:10px; border-radius:42px; background:var(--night);
                    box-shadow:0 40px 80px -30px rgba(15,23,42,.55), inset 0 0 0 2px rgba(255,255,255,.06); animation:lp-float 6s ease-in-out infinite; }
        .lp-screen { overflow:hidden; border-radius:33px; background:#f2f4f9; padding:16px 14px 18px; color:#0f172a; }
        .lp-notch { width:90px; height:22px; margin:-6px auto 12px; border-radius:0 0 14px 14px; background:var(--night); }
        .lp-s-head { display:flex; align-items:center; justify-content:space-between; font-size:13px; font-weight:800; }
        .lp-s-head span { width:28px; height:28px; border-radius:999px; background:linear-gradient(135deg, var(--blue), var(--violet)); }
        .lp-s-wallet { margin-top:12px; padding:13px; border-radius:18px; color:#fff; background:linear-gradient(120deg, #3b78f0, #2a4fc0); }
        .lp-s-wallet small { font-size:8.5px; font-weight:700; letter-spacing:.12em; opacity:.8; }
        .lp-s-wallet b { display:block; margin-top:3px; font-size:20px; font-weight:800; }
        .lp-s-tiles { display:grid; grid-template-columns:1fr 1fr; gap:7px; margin-top:9px; }
        .lp-s-tile { padding:10px; border-radius:14px; color:#fff; background:var(--c); }
        .lp-s-tile small { display:block; font-size:8.5px; font-weight:700; opacity:.9; }
        .lp-s-tile b { display:block; margin-top:8px; font-size:15px; font-weight:800; }
        .lp-s-row { display:flex; align-items:center; gap:8px; margin-top:7px; padding:9px; border-radius:13px; background:#fff; }
        .lp-s-row i { display:grid; place-items:center; width:26px; height:26px; border-radius:8px; background:var(--c); }
        .lp-s-row i img { width:14px; height:14px; }
        .lp-s-row div { flex:1; min-width:0; font-size:10px; font-weight:700; }
        .lp-s-row div small { display:block; font-size:8.5px; font-weight:500; color:#64748b; }
        .lp-s-row em { font-style:normal; font-size:10px; font-weight:800; color:var(--blue); letter-spacing:.08em; }

        .lp-float { position:absolute; display:flex; align-items:center; gap:9px; padding:10px 13px; border-radius:16px; background:var(--card);
                    border:1px solid var(--line); box-shadow:0 20px 40px -18px rgba(15,23,42,.35); font-size:11px; font-weight:700; color:var(--ink); white-space:nowrap; }
        .lp-float i { display:grid; place-items:center; width:28px; height:28px; border-radius:9px; background:var(--c); color:#fff; flex-shrink:0; }
        .lp-float i svg { width:14px; height:14px; }
        .lp-float small { display:block; font-size:9.5px; font-weight:600; color:var(--muted); }
        .lp-float.one { left:0; top:18%; animation:lp-float 7s ease-in-out infinite .4s; }
        .lp-float.two { right:0; bottom:16%; animation:lp-float 8s ease-in-out infinite 1s; }
        @media (max-width:520px) { .lp-float.one { left:-6px; top:6%; } .lp-float.two { right:-6px; bottom:4%; } .lp-float { padding:8px 10px; font-size:10px; } }

        /* ── Logo marquee ── */
        .lp-marquee { position:relative; overflow:hidden; padding:22px 0; border-block:1px solid var(--line); background:var(--bg-2);
                      -webkit-mask-image:linear-gradient(90deg, transparent, #000 10%, #000 90%, transparent); mask-image:linear-gradient(90deg, transparent, #000 10%, #000 90%, transparent); }
        .lp-track { display:flex; gap:12px; width:max-content; animation:lp-scroll 38s linear infinite; }
        .lp-marquee:hover .lp-track { animation-play-state:paused; }
        .lp-logo { display:inline-flex; align-items:center; gap:9px; height:46px; padding:0 18px 0 8px; border:1px solid var(--line); border-radius:999px;
                   background:var(--card); font-size:13px; font-weight:700; }
        .lp-logo i { display:grid; place-items:center; width:32px; height:32px; border-radius:999px; background:var(--bg-2); }
        .lp-logo img { width:17px; height:17px; }

        /* ── Sections ── */
        .lp-sec { padding:64px 0; }
        @media (min-width:960px) { .lp-sec { padding:96px 0; } }
        .lp-sec.alt { background:var(--bg-2); }
        .lp-head { max-width:620px; margin:0 auto 38px; text-align:center; }
        .lp-head small { display:inline-block; padding:5px 12px; border-radius:999px; background:color-mix(in srgb, var(--c, var(--blue)) 12%, transparent);
                         color:var(--c, var(--blue)); font-size:11px; font-weight:800; letter-spacing:.06em; text-transform:uppercase; }
        .lp-head h2 { margin:14px 0 0; font-size:clamp(26px, 6vw, 42px); line-height:1.1; font-weight:800; letter-spacing:-.035em; }
        .lp-head p { margin:12px auto 0; max-width:520px; font-size:clamp(13.5px, 3.4vw, 15px); line-height:1.6; color:var(--muted); }

        /* Stats */
        .lp-stats { display:grid; gap:10px; grid-template-columns:repeat(2, minmax(0,1fr)); }
        @media (min-width:768px) { .lp-stats { grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); } }
        .lp-stat { position:relative; overflow:hidden; padding:20px 18px; border-radius:22px; color:#fff; background:var(--c); box-shadow:0 18px 30px -20px var(--c); }
        .lp-stat::after { content:""; position:absolute; width:120px; height:120px; right:-40px; bottom:-60px; border-radius:999px; background:rgba(255,255,255,.14); }
        .lp-stat b { display:block; font-size:clamp(24px, 6vw, 34px); font-weight:800; }
        .lp-stat span { display:block; margin-top:4px; font-size:12px; font-weight:700; opacity:.9; }

        /* Services */
        .lp-svc { display:grid; gap:14px; grid-template-columns:minmax(0,1fr); }
        @media (min-width:768px) { .lp-svc { grid-template-columns:repeat(2, minmax(0,1fr)); } }
        .lp-svc-card { position:relative; overflow:hidden; padding:26px; border-radius:28px; color:#fff; background:var(--c); box-shadow:0 24px 44px -26px var(--c);
                       transition:transform .3s var(--ease); }
        .lp-svc-card:hover { transform:translateY(-4px); }
        .lp-svc-card::before { content:""; position:absolute; width:240px; height:240px; right:-80px; top:-110px; border-radius:999px; background:rgba(255,255,255,.14); }
        .lp-svc-card > * { position:relative; }
        .lp-svc-ico { display:grid; place-items:center; width:50px; height:50px; border-radius:16px; background:rgba(255,255,255,.2); }
        .lp-svc-ico svg { width:24px; height:24px; }
        .lp-svc-card h3 { margin:20px 0 0; font-size:22px; font-weight:800; letter-spacing:-.02em; color:#fff; }
        .lp-svc-card p { margin:8px 0 0; max-width:420px; font-size:13.5px; line-height:1.6; opacity:.9; }
        .lp-svc-card ul { display:flex; flex-wrap:wrap; gap:6px; margin:18px 0 0; padding:0; list-style:none; }
        .lp-svc-card li { padding:5px 11px; border-radius:999px; background:rgba(255,255,255,.2); font-size:11px; font-weight:700; }
        .lp-svc-card a.go { display:inline-flex; align-items:center; gap:6px; margin-top:22px; height:42px; padding:0 18px; border-radius:999px; background:#fff;
                            color:var(--c); font-size:12.5px; font-weight:800; transition:transform .2s var(--ease); }
        .lp-svc-card a.go:hover { transform:translateX(3px); }

        /* Steps */
        .lp-steps { display:grid; gap:14px; grid-template-columns:minmax(0,1fr); counter-reset:s; }
        @media (min-width:768px) { .lp-steps { grid-template-columns:repeat(3, minmax(0,1fr)); } }
        .lp-step { position:relative; padding:24px; border-radius:24px; background:var(--card); border:1px solid var(--line); transition:transform .3s var(--ease), box-shadow .3s; }
        .lp-step:hover { transform:translateY(-3px); box-shadow:0 20px 40px -26px rgba(15,23,42,.35); }
        .lp-step b.n { display:grid; place-items:center; width:44px; height:44px; border-radius:14px; background:var(--c); color:#fff; font-size:17px; font-weight:800;
                       box-shadow:0 12px 22px -12px var(--c); }
        .lp-step h3 { margin:18px 0 0; font-size:17px; font-weight:800; }
        .lp-step p { margin:6px 0 0; font-size:13px; line-height:1.6; color:var(--muted); }
        @media (min-width:768px) {
            .lp-step:not(:last-child)::after { content:""; position:absolute; top:46px; right:-14px; width:14px; height:2px; background:var(--line); }
        }

        /* Why */
        .lp-why { display:grid; gap:12px; grid-template-columns:minmax(0,1fr); }
        @media (min-width:640px) { .lp-why { grid-template-columns:repeat(2, minmax(0,1fr)); } }
        @media (min-width:1024px) { .lp-why { grid-template-columns:repeat(3, minmax(0,1fr)); } }
        .lp-why-card { display:flex; gap:14px; padding:20px; border-radius:22px; background:var(--card); border:1px solid var(--line); transition:transform .3s var(--ease), border-color .3s; }
        .lp-why-card:hover { transform:translateY(-3px); border-color:var(--c); }
        .lp-why-card i { display:grid; place-items:center; width:42px; height:42px; flex-shrink:0; border-radius:13px; background:var(--c); color:#fff; }
        .lp-why-card i svg { width:19px; height:19px; }
        .lp-why-card h3 { margin:0; font-size:15px; font-weight:800; }
        .lp-why-card p { margin:4px 0 0; font-size:12.5px; line-height:1.55; color:var(--muted); }

        /* Community band */
        .lp-community { display:grid; gap:18px; align-items:center; padding:26px; border-radius:28px; background:var(--card); border:1px solid var(--line); grid-template-columns:minmax(0,1fr); }
        @media (min-width:768px) { .lp-community { grid-template-columns:minmax(0,1fr) auto; padding:32px; } }
        .lp-community h3 { margin:0; font-size:clamp(19px, 4.6vw, 24px); font-weight:800; letter-spacing:-.02em; }
        .lp-community p { margin:6px 0 0; font-size:13.5px; line-height:1.6; color:var(--muted); }
        .lp-community .acts { display:flex; flex-wrap:wrap; gap:10px; }
        .lp-btn.wa { background:#25d366; color:#fff; box-shadow:0 14px 28px -14px rgba(37,211,102,.8); }
        .lp-btn.wa img { width:18px; height:18px; }

        /* CTA */
        .lp-cta { position:relative; overflow:hidden; padding:44px 24px; border-radius:32px; text-align:center; color:#fff;
                  background:linear-gradient(120deg, #3b78f0 0%, #6a5cf0 55%, #c94f97 100%); box-shadow:0 30px 60px -30px rgba(59,120,240,.8); }
        @media (min-width:768px) { .lp-cta { padding:64px 40px; } }
        .lp-cta::before, .lp-cta::after { content:""; position:absolute; border-radius:999px; background:rgba(255,255,255,.12); animation:lp-drift 14s ease-in-out infinite; }
        .lp-cta::before { width:260px; height:260px; left:-80px; top:-120px; }
        .lp-cta::after  { width:200px; height:200px; right:-60px; bottom:-100px; animation-direction:reverse; }
        .lp-cta > * { position:relative; }
        .lp-cta h2 { margin:0; font-size:clamp(26px, 6vw, 42px); font-weight:800; letter-spacing:-.035em; color:#fff; }
        .lp-cta p { max-width:460px; margin:12px auto 0; font-size:14.5px; line-height:1.6; opacity:.9; }
        .lp-cta .lp-btn { margin-top:26px; }

        /* FAQ */
        .lp-faq { display:grid; gap:10px; max-width:760px; margin:0 auto; }
        .lp-faq details { border:1px solid var(--line); border-radius:20px; background:var(--card); transition:border-color .2s, box-shadow .2s; }
        .lp-faq details[open] { border-color:var(--blue); box-shadow:0 14px 30px -24px rgba(59,120,240,.7); }
        .lp-faq summary { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:18px 20px; list-style:none; cursor:pointer; font-size:14.5px; font-weight:800; }
        .lp-faq summary::-webkit-details-marker { display:none; }
        .lp-faq summary i { display:grid; place-items:center; width:28px; height:28px; flex-shrink:0; border-radius:999px; background:var(--bg-2); color:var(--muted); transition:transform .3s var(--ease), background .2s, color .2s; }
        .lp-faq details[open] summary i { transform:rotate(45deg); background:var(--blue); color:#fff; }
        .lp-faq details p { margin:0; padding:0 20px 18px; font-size:13.5px; line-height:1.65; color:var(--muted); animation:lp-in .3s var(--ease); }

        /* Footer */
        .lp-foot { padding:40px 0 calc(28px + env(safe-area-inset-bottom, 0px)); border-top:1px solid var(--line); }
        .lp-foot-in { display:grid; gap:20px; grid-template-columns:minmax(0,1fr); align-items:center; text-align:center; }
        @media (min-width:768px) { .lp-foot-in { grid-template-columns:auto 1fr auto; text-align:left; } }
        .lp-foot-in > :first-child { justify-self:center; }
        @media (min-width:768px) { .lp-foot-in > :first-child { justify-self:start; } }
        .lp-foot p { margin:0; font-size:12px; color:var(--muted); }
        .lp-foot nav { display:flex; flex-wrap:wrap; justify-content:center; gap:18px; font-size:12.5px; font-weight:700; color:var(--muted); }
        .lp-foot nav a:hover { color:var(--blue); }

        /* Reveal on scroll */
        .lp-reveal { opacity:0; transform:translateY(22px); transition:opacity .7s var(--ease), transform .7s var(--ease); transition-delay:var(--d, 0s); }
        .lp-reveal.is-in { opacity:1; transform:none; }

        @keyframes lp-drift  { 0%,100% { transform:translate(0,0) scale(1); } 50% { transform:translate(30px,40px) scale(1.1); } }
        @keyframes lp-float  { 0%,100% { transform:translateY(0); } 50% { transform:translateY(-10px); } }
        @keyframes lp-scroll { to { transform:translateX(-50%); } }
        @keyframes lp-in     { from { opacity:0; transform:translateY(-4px); } }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation:none !important; transition:none !important; }
            .lp-reveal { opacity:1; transform:none; }
        }
    </style>
</head>
<body>

{{-- ═══════════════ Nav ═══════════════ --}}
<header class="lp-nav" id="lp-nav">
    <div class="lp-wrap lp-nav-in">
        <a href="{{ url('/') }}" aria-label="{{ $brand }}">@include('partials.logo', ['size' => 'md'])</a>
        <nav class="lp-links" aria-label="{{ __('Sections') }}">
            <a href="#services">{{ __('Services') }}</a>
            <a href="#how">{{ __('How it works') }}</a>
            <a href="#why">{{ __('Why us') }}</a>
            <a href="#faq">{{ __('FAQ') }}</a>
        </nav>
        <div class="lp-nav-cta">
            @auth
                <a href="{{ route('dashboard') }}" class="lp-btn main sm">{{ __('Dashboard') }}</a>
            @else
                <a href="{{ route('login') }}" class="lp-btn ghost sm lp-login">{{ __('Log in') }}</a>
                <a href="{{ route('register') }}" class="lp-btn main sm">{{ __('Sign up') }}</a>
            @endauth
            <button type="button" class="lp-burger" id="lp-burger" aria-expanded="false" aria-controls="lp-menu" aria-label="{{ __('Menu') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>
    </div>
    <div class="lp-menu" id="lp-menu" hidden>
        <a href="#services">{{ __('Services') }}</a>
        <a href="#how">{{ __('How it works') }}</a>
        <a href="#why">{{ __('Why us') }}</a>
        <a href="#faq">{{ __('FAQ') }}</a>
        @guest
            <a href="{{ route('login') }}" class="lp-btn ghost">{{ __('Log in') }}</a>
        @endguest
    </div>
</header>

{{-- ═══════════════ Hero ═══════════════ --}}
<section class="lp-hero">
    <span class="lp-blob a"></span><span class="lp-blob b"></span><span class="lp-blob c"></span>
    <div class="lp-wrap lp-hero-grid">
        <div>
            <span class="lp-eyebrow lp-reveal"><b>{{ __('NEW') }}</b>{{ __('USA numbers & 200+ countries') }}</span>
            <h1 class="lp-reveal" style="--d:.06s">{{ __('SMS verification,') }}<br><span class="hl">{{ __('made simple.') }}</span></h1>
            <p class="lead lp-reveal" style="--d:.12s">{{ __('Rent a virtual number to receive OTP codes for any app, and buy ready-made accounts delivered the instant you pay. One wallet, one dashboard.') }}</p>
            <div class="lp-hero-cta lp-reveal" style="--d:.18s">
                @auth
                    <a href="{{ route('dashboard') }}" class="lp-btn main">{{ __('Go to dashboard') }}
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
                @else
                    <a href="{{ route('register') }}" class="lp-btn main">{{ __('Get started free') }}
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
                    <a href="{{ route('login') }}" class="lp-btn ghost">{{ __('I have an account') }}</a>
                @endauth
            </div>
            <div class="lp-trust lp-reveal" style="--d:.24s">
                <div><i style="--c:var(--blue)"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M13 2 4.5 13.5H11l-1 8.5L19.5 10H13l1-8Z"/></svg></i><span>{{ __('Instant delivery') }}</span></div>
                <div><i style="--c:var(--green)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7v6h6"/><path d="M3 13a9 9 0 1 0 3-7.7L3 8"/></svg></i><span>{{ __('Refund if no code') }}</span></div>
                <div><i style="--c:var(--pink)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></i><span>{{ __('Open 24/7') }}</span></div>
            </div>
        </div>

        {{-- Phone mock in the app's own style --}}
        <div class="lp-stage lp-reveal" style="--d:.15s" aria-hidden="true">
            <div class="lp-phone">
                <div class="lp-screen">
                    <div class="lp-notch"></div>
                    <div class="lp-s-head">{{ __('Dashboard') }}<span></span></div>
                    <div class="lp-s-wallet"><small>{{ __('WALLET BALANCE') }}</small><b class="lp-num">₦12,450.00</b></div>
                    <div class="lp-s-tiles">
                        <div class="lp-s-tile" style="--c:var(--pink)"><small>{{ __('Spent') }}</small><b class="lp-num">₦8,200</b></div>
                        <div class="lp-s-tile" style="--c:var(--green)"><small>{{ __('Delivered') }}</small><b class="lp-num">96%</b></div>
                    </div>
                    <div class="lp-s-row"><i style="--c:#dcfce7"><img src="https://cdn.simpleicons.org/whatsapp" alt=""></i><div>WhatsApp · USA<small>+1 (205) 555-0142</small></div><em>482913</em></div>
                    <div class="lp-s-row"><i style="--c:#e0f2fe"><img src="https://cdn.simpleicons.org/telegram" alt=""></i><div>Telegram · UK<small>{{ __('Waiting for code…') }}</small></div></div>
                </div>
            </div>
            <div class="lp-float one"><i style="--c:var(--green)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg></i><div>{{ __('Code received') }}<small class="lp-num">482 913</small></div></div>
            <div class="lp-float two"><i style="--c:var(--blue)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7v6h6"/><path d="M3 13a9 9 0 1 0 3-7.7L3 8"/></svg></i><div>{{ __('No code?') }}<small>{{ __('Refunded instantly') }}</small></div></div>
        </div>
    </div>
</section>

{{-- ═══════════════ Logo marquee ═══════════════ --}}
<div class="lp-marquee" aria-label="{{ __('Supported services') }}">
    <div class="lp-track">
        @foreach ([1, 2] as $pass)
            @foreach ($services as $slug => $name)
                <span class="lp-logo" @if ($pass === 2) aria-hidden="true" @endif>
                    <i><img src="https://cdn.simpleicons.org/{{ $slug }}{{ in_array($slug, ['x', 'tiktok']) ? '/000000/ffffff' : '' }}" alt="" loading="lazy" onerror="this.style.display='none'"></i>{{ $name }}
                </span>
            @endforeach
        @endforeach
    </div>
</div>

{{-- ═══════════════ Real stats ═══════════════ --}}
<section class="lp-sec" style="padding-bottom:0">
    <div class="lp-wrap">
        <div class="lp-stats" style="--n: {{ count($statRows) }}">
            @foreach ($statRows as $i => [$value, $label, $c])
                <div class="lp-stat lp-reveal" style="--c: {{ $c }}; --d: {{ $i * 0.08 }}s"><b class="lp-num">{{ $value }}</b><span>{{ $label }}</span></div>
            @endforeach
        </div>
    </div>
</section>

{{-- ═══════════════ Services ═══════════════ --}}
<section id="services" class="lp-sec">
    <div class="lp-wrap">
        <div class="lp-head lp-reveal">
            <small>{{ __('Services') }}</small>
            <h2>{{ __('Everything you need, one wallet') }}</h2>
            <p>{{ __('Two core services, one balance. Buy, receive, done.') }}</p>
        </div>
        <div class="lp-svc">
            <div class="lp-svc-card lp-reveal" style="--c:var(--blue)">
                <span class="lp-svc-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 9h16M4 15h16M10 3 8 21M16 3l-2 18"/></svg></span>
                <h3>{{ __('Virtual numbers') }}</h3>
                <p>{{ __('Rent a number and receive the OTP code for WhatsApp, Telegram, Instagram and thousands of other services. USA numbers deliver fastest.') }}</p>
                <ul><li>{{ __('USA pool') }}</li><li>{{ __('200+ countries') }}</li><li>{{ __('Refund if no code') }}</li></ul>
                <a class="go" href="{{ auth()->check() ? route('numbers.index') : route('register') }}">{{ __('Buy a number') }} →</a>
            </div>
            <div class="lp-svc-card lp-reveal" style="--c:var(--pink); --d:.08s">
                <span class="lp-svc-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6.5 8h11l1.2 10.4A2.3 2.3 0 0 1 16.4 21H7.6a2.3 2.3 0 0 1-2.3-2.6z"/><path d="M9.5 11a2.5 2.5 0 0 0 5 0"/></svg></span>
                <h3>{{ __('Ready-made accounts') }}</h3>
                <p>{{ __('Social and email accounts delivered to your dashboard the instant you pay — login details ready to use, downloadable anytime.') }}</p>
                <ul><li>{{ __('Instant delivery') }}</li><li>{{ __('Preview before buying') }}</li><li>{{ __('.txt & PDF') }}</li></ul>
                <a class="go" href="{{ auth()->check() ? route('logs.index') : route('register') }}">{{ __('Browse accounts') }} →</a>
            </div>
        </div>
    </div>
</section>

{{-- ═══════════════ How it works ═══════════════ --}}
<section id="how" class="lp-sec alt">
    <div class="lp-wrap">
        <div class="lp-head lp-reveal" style="--c:var(--green)">
            <small>{{ __('How it works') }}</small>
            <h2>{{ __('Three steps. Under a minute.') }}</h2>
        </div>
        <div class="lp-steps">
            @foreach ([
                [__('Fund your wallet'),   __('Pay by card, or transfer to your own dedicated bank account — it reflects automatically.'), 'var(--blue)'],
                [__('Pick what you need'), __('Choose a country and service for a number, or browse ready-made accounts.'), 'var(--pink)'],
                [__('Get it instantly'),   __('Your code or account appears on your dashboard. No code? Cancel for a full refund.'), 'var(--green)'],
            ] as $i => [$t, $d, $c])
                <div class="lp-step lp-reveal" style="--c: {{ $c }}; --d: {{ $i * 0.1 }}s">
                    <b class="n">{{ $i + 1 }}</b>
                    <h3>{{ $t }}</h3>
                    <p>{{ $d }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ═══════════════ Why us ═══════════════ --}}
<section id="why" class="lp-sec">
    <div class="lp-wrap">
        <div class="lp-head lp-reveal" style="--c:var(--violet)">
            <small>{{ __('Why us') }}</small>
            <h2>{{ __('Built to just work') }}</h2>
        </div>
        <div class="lp-why">
            @foreach ([
                ['bolt',   __('Fast delivery'),  __('Codes and accounts arrive in seconds. USA numbers are the quickest.'), 'var(--blue)'],
                ['wallet', __('Clear pricing'),  __('You see the price before you buy. No hidden fees.'), 'var(--green)'],
                ['refund', __('Fair refunds'),   __('No code? Cancel the number and your money goes straight back to your wallet.'), 'var(--pink)'],
                ['lock',   __('Secure wallet'),  __('Fund by card or bank transfer. Every naira in and out is recorded in your history.'), 'var(--coral)'],
                ['clock',  __('Open 24/7'),      __('Buy any time, day or night — everything is automatic.'), 'var(--violet)'],
                ['chat',   __('Real support'),   __('Stuck? Message our team on WhatsApp and get help fast.'), 'var(--amber)'],
            ] as $i => [$icon, $t, $d, $c])
                <div class="lp-why-card lp-reveal" style="--c: {{ $c }}; --d: {{ ($i % 3) * 0.08 }}s">
                    <i>
                        @switch($icon)
                            @case('bolt')   <svg viewBox="0 0 24 24" fill="currentColor"><path d="M13 2 4.5 13.5H11l-1 8.5L19.5 10H13l1-8Z"/></svg> @break
                            @case('wallet') <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="5.5" width="19" height="13" rx="2.5"/><path d="M2.5 10h19"/></svg> @break
                            @case('refund') <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7v6h6"/><path d="M3 13a9 9 0 1 0 3-7.7L3 8"/></svg> @break
                            @case('lock')   <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg> @break
                            @case('clock')  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg> @break
                            @default        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z"/></svg>
                        @endswitch
                    </i>
                    <div><h3>{{ $t }}</h3><p>{{ $d }}</p></div>
                </div>
            @endforeach
        </div>

        {{-- Community / support band (in place of testimonials) --}}
        <div class="lp-community lp-reveal" style="margin-top:28px">
            <div>
                <h3>{{ __('Questions before you start?') }}</h3>
                <p>{{ __('Chat with our team on WhatsApp — we’ll help you pick the right number or account.') }}</p>
            </div>
            <div class="acts">
                <a class="lp-btn wa" href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener">
                    <img src="https://cdn.simpleicons.org/whatsapp/ffffff" alt="" onerror="this.style.display='none'">{{ __('Chat on WhatsApp') }}
                </a>
            </div>
        </div>
    </div>
</section>

{{-- ═══════════════ CTA ═══════════════ --}}
<section class="lp-sec alt">
    <div class="lp-wrap">
        <div class="lp-cta lp-reveal">
            <h2>{{ __('Ready to get started?') }}</h2>
            <p>{{ __('Create a free account and get your first number or account in minutes.') }}</p>
            <a href="{{ auth()->check() ? route('dashboard') : route('register') }}" class="lp-btn white">
                {{ auth()->check() ? __('Open dashboard') : __('Create your free account') }}
            </a>
        </div>
    </div>
</section>

{{-- ═══════════════ FAQ ═══════════════ --}}
<section id="faq" class="lp-sec">
    <div class="lp-wrap">
        <div class="lp-head lp-reveal" style="--c:var(--coral)">
            <small>{{ __('FAQ') }}</small>
            <h2>{{ __('Common questions') }}</h2>
        </div>
        <div class="lp-faq">
            @foreach ([
                [__('How fast do codes arrive?'), __('USA numbers usually deliver within seconds. Enter the number in the app, request the code, and it appears on your dashboard.')],
                [__('What if I don’t get a code?'), __('Cancel the number once the short timer ends and you get a full refund to your wallet. You only pay for numbers that deliver.')],
                [__('How are accounts delivered?'), __('Instantly. The login details show on screen after payment and stay in your orders page, where you can download them as .txt or PDF anytime.')],
                [__('How do I fund my wallet?'), __('Pay by card, bank transfer, USSD or QR — or transfer to your own dedicated bank account. Your balance updates automatically.')],
                [__('Is my money safe?'), __('Your balance only changes when you buy, top up or get a refund, and every movement is listed in your transaction history.')],
            ] as $i => [$q, $a])
                <details class="lp-reveal" style="--d: {{ $i * 0.05 }}s">
                    <summary>{{ $q }}<i><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></i></summary>
                    <p>{{ $a }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>

{{-- ═══════════════ Footer ═══════════════ --}}
<footer class="lp-foot">
    <div class="lp-wrap lp-foot-in">
        @include('partials.logo', ['size' => 'sm'])
        <p>&copy; {{ date('Y') }} {{ $brand }}. {{ __('All rights reserved.') }}</p>
        <nav>
            @auth
                <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
            @else
                <a href="{{ route('login') }}">{{ __('Log in') }}</a>
                <a href="{{ route('register') }}">{{ __('Sign up') }}</a>
            @endauth
            <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener">{{ __('WhatsApp') }}</a>
            @if (Route::has('support.index'))<a href="{{ route('support.index') }}">{{ __('Support') }}</a>@endif
        </nav>
    </div>
</footer>

<script>
(function () {
    // Nav shadow once you scroll
    var nav = document.getElementById('lp-nav');
    var onScroll = function () { nav.classList.toggle('is-scrolled', window.scrollY > 8); };
    window.addEventListener('scroll', onScroll, { passive: true }); onScroll();

    // Mobile menu
    var burger = document.getElementById('lp-burger'), menu = document.getElementById('lp-menu');
    burger.addEventListener('click', function () {
        var open = menu.hidden;
        menu.hidden = !open;
        burger.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    menu.querySelectorAll('a').forEach(function (a) { a.addEventListener('click', function () { menu.hidden = true; burger.setAttribute('aria-expanded', 'false'); }); });

    // Reveal sections as they scroll into view
    var items = document.querySelectorAll('.lp-reveal');
    if (!('IntersectionObserver' in window)) { items.forEach(function (n) { n.classList.add('is-in'); }); return; }
    var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); } });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    items.forEach(function (n) { io.observe(n); });
})();
</script>
<script src="https://blissbot.net/widget.js" data-key="wk_xfpvldtu8sic06qwpxlgtxkj4ad1" async></script>
@stack('scripts')
</body>
</html>