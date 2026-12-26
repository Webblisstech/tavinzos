<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $brand = config('app.name', 'Tavinzos');

        // The same cached settings the rest of the site uses.
        $set = \Illuminate\Support\Facades\Cache::remember('settings', 300, function () {
            try {
                return \Illuminate\Support\Facades\DB::table('settings')->get(['key', 'value', 'type'])
                    ->mapWithKeys(fn ($r) => [$r->key => match ($r->type) {
                        'int'   => (int) $r->value,
                        'float' => (float) $r->value,
                        'bool'  => filter_var($r->value, FILTER_VALIDATE_BOOL),
                        default => $r->value,
                    }])->all();
            } catch (\Throwable) {
                return [];
            }
        });
        $wa     = preg_replace('/\D+/', '', (string) ($set['support.whatsapp'] ?? '')) ?: '2348051531224';
        $group  = trim((string) ($set['support.group'] ?? ''));
        $symbol = (string) ($set['numbers.currency.symbol'] ?? '') ?: '₦';

        // Real figures only, counted from the database and kept for 10 minutes.
        $count = \Illuminate\Support\Facades\Cache::remember('landing:counts', 600, function () {
            $n = function (string $table, array $where = []) {
                try { return \Illuminate\Support\Facades\DB::table($table)->where($where)->count(); } catch (\Throwable) { return 0; }
            };
            return ['people' => $n('users'), 'codes' => $n('verifications', ['status' => 'completed'])];
        });
        $short = fn (int $n) => $n >= 1000000 ? floor($n / 100000) / 10 . 'M+' : ($n >= 10000 ? number_format(floor($n / 1000) * 1000) . '+' : ($n >= 1000 ? number_format(floor($n / 100) * 100) . '+' : number_format($n)));

        // A service is shown only when its page is live and it is switched on in admin.
        $live = fn (string $route, string $key = '') => \Illuminate\Support\Facades\Route::has($route) && ($key === '' || ($set[$key] ?? true));
        $all  = [
            'numbers'  => ['phone', __('Numbers'),    'numbers.index',    ''],
            'telegram' => ['plane', __('Telegram'),   'telegram.index',   'telegram.enabled'],
            'grow'     => ['grow',  __('Followers'),  'followers.index',  'followers.enabled'],
            'play'     => ['spark', __('Playground'), 'playground.index', 'playground.enabled'],
            'proxy'    => ['net',   __('Proxies'),    'proxies.index',    'proxies.enabled'],
        ];
        $on   = array_filter($all, fn ($s) => $live($s[2], $s[3]));
        $in   = auth()->check();
        $goTo = fn (string $k) => $in ? route($all[$k][2]) : route('register');
        $main = $in ? route('dashboard') : route('register');
        $mainText = $in ? __('Open dashboard') : __('Create free account');

        $file  = resource_path('brand-logos.php');
        $logos = is_file($file) ? require $file : [];
        $logo  = function (string $k, int $s = 20) use ($logos) {
            return isset($logos[$k]) ? new \Illuminate\Support\HtmlString('<svg class="ico" style="--s:' . $s . 'px" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="' . $logos[$k][2] . '"/></svg>') : '';
        };
        $names = ['whatsapp' => 'WhatsApp', 'telegram' => 'Telegram', 'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'facebook' => 'Facebook', 'google' => 'Google', 'snapchat' => 'Snapchat', 'discord' => 'Discord', 'signal' => 'Signal', 'youtube' => 'YouTube', 'spotify' => 'Spotify', 'paypal' => 'PayPal'];

        $arts = [
        'phone' => '<rect x="7.500" y="3" width="17" height="26" rx="5" fill="url(#wl-blue)"/><rect x="10" y="6.500" width="12" height="16.500" rx="2.500" fill="#fff"/><path d="M14.900 10.800l-1 8M18.600 10.800l-1 8M12.600 13.400h7.200M12.200 16.400h7.200" fill="none" stroke="#d24417" stroke-width="1.600" stroke-linecap="round"/><path d="M14.300 26h3.400" stroke="#fff" stroke-width="1.700" stroke-linecap="round"/>',
        'wallet' => '<path d="M7 9.5 20.5 4.3a2.2 2.2 0 0 1 3 2v4z" fill="#a8390f"/><rect x="3.5" y="8.5" width="25" height="19" rx="5" fill="url(#wl-green)"/><path d="M28.5 14.5H22a3.7 3.7 0 0 0 0 7.4h6.5z" fill="#fff"/><circle cx="22.4" cy="18.2" r="1.7" fill="#d24417"/>',
        'grow' => '<rect x="3.5" y="3.5" width="25" height="25" rx="7" fill="url(#wl-pink)"/><path d="M8.500 21.500l5-5.500 3.700 3.500 6.300-8" fill="none" stroke="#fff" stroke-width="2.600" stroke-linecap="round" stroke-linejoin="round"/><path d="M18.800 10.800l5-.3.200 5" fill="none" stroke="#fff" stroke-width="2.600" stroke-linecap="round" stroke-linejoin="round"/>',
        'spark' => '<path d="M18.500 6.500c1.200 6 3.500 8.300 9.500 9.500-6 1.200-8.300 3.500-9.500 9.500-1.200-6-3.500-8.300-9.500-9.500 6-1.200 8.300-3.500 9.500-9.500z" fill="url(#wl-amber)" stroke="url(#wl-amber)" stroke-width="1.500" stroke-linejoin="round"/><path d="M8.500 3.500c.6 2.900 1.600 3.900 4.500 4.500-2.900.6-3.900 1.600-4.500 4.500C7.900 9.600 6.900 8.600 4 8c2.900-.6 3.900-1.600 4.500-4.500zM8 20.500c.5 2.400 1.300 3.200 3.700 3.700-2.400.5-3.200 1.300-3.700 3.700-.5-2.400-1.300-3.200-3.700-3.700 2.400-.5 3.200-1.300 3.700-3.700z" fill="#ff9d6b"/>',
        'net' => '<rect x="4" y="5" width="24" height="10" rx="3.600" fill="url(#wl-blue)"/><rect x="4" y="17" width="24" height="10" rx="3.600" fill="#7a3a22"/><circle cx="9.300" cy="10" r="1.800" fill="#fff"/><circle cx="9.300" cy="22" r="1.800" fill="#fff"/><path d="M15 10h8M15 22h8" stroke="#fff" stroke-width="2.200" stroke-linecap="round"/>',
        'plane' => '<path d="M29 4 3.200 13.600a.7.7 0 0 0 0 1.300l7.600 2.900z" fill="#f7b79a"/><path d="M29 4 10.800 17.800l1.700 8.700z" fill="#8f2d0b"/><path d="M29 4 12.500 26.500l4.700-5z" fill="#e2693c"/><path d="M29 4 15 19.700l8.300 6.500a.8.8 0 0 0 1.300-.5z" fill="url(#wl-blue)"/>',
        ];
        $pic  = fn (string $k, int $s = 34) => new \Illuminate\Support\HtmlString('<svg class="ico" style="--s:' . $s . 'px" viewBox="0 0 32 32" fill="none" aria-hidden="true">' . $arts[$k] . '</svg>');
        $line = fn (string $d, int $s = 18) => new \Illuminate\Support\HtmlString('<svg class="ico" style="--s:' . $s . 'px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>');
        $mark = new \Illuminate\Support\HtmlString('<span class="wl-mark"><svg class="ico" style="--s:22px" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 16.500v-2M9 16.500v-5M13 16.500v-8" stroke="currentColor" stroke-width="2.400" stroke-linecap="round"/><circle cx="18" cy="6.500" r="3.400" fill="currentColor"/><path d="m16.700 6.500 1 1 1.600-1.900" stroke="#d24417" stroke-width="1.500" stroke-linecap="round" stroke-linejoin="round"/></svg></span>');
        $tick = '<path d="m5 12.500 4.500 4.500L19 7.500"/>';
        $about = __('Get a number for your code, send Telegram Stars, grow your page, make pictures and buy proxies. Add money once and use it for all of them.');
    @endphp
    <title>{{ $brand }}: {{ __('everything online, from one wallet') }}</title>
    <meta name="description" content="{{ $about }}">
    <meta property="og:title" content="{{ $brand }}">
    <meta property="og:description" content="{{ $about }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url('/') }}">
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#0f0f11" media="(prefers-color-scheme: dark)">
    <script>
        (function () {
            try { var t = localStorage.getItem('theme'); document.documentElement.classList.toggle('dark', t === 'dark' || (!t && matchMedia('(prefers-color-scheme: dark)').matches)); } catch (e) {}
        })();
    </script>

    @include('partials.head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">

    <style>
        :root { --o:#d24417; --o2:#b5390f; --od:#b53a13; --night:#2a1710; --peach:#fae8e0; --brown:#5b1e0b; --page:#fff; --s:#fff; --f:#f6f6f7; --l:#e9e9ec; --i:#18181b; --m:#5f5f68; --ok:#177245; --okt:#e4f4eb; --e:cubic-bezier(.2,.7,.2,1); }
        .dark { --od:#ff9166; --night:#1c1c20; --peach:#2a2320; --brown:#f8d9cc; --page:#0f0f11; --s:#19191c; --f:#1c1c20; --l:#2b2b30; --i:#f4f4f5; --m:#a8a8b2; --ok:#5cc795; --okt:#173226; }
        html { scroll-behavior:smooth; scroll-padding-top:76px; -webkit-text-size-adjust:100%; }
        body.wl { margin:0; background:var(--page); color:var(--i); font-family:'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif !important; font-size:14px; line-height:1.6; -webkit-font-smoothing:antialiased; overflow-x:hidden; }
        .wl *, .wl *::before, .wl *::after { box-sizing:border-box; }
        .wl :is(h1,h2,h3,p,ol,ul,dl,dd) { margin:0; padding:0; }
        .wl :is(ol,ul) { list-style:none; }
        .wl a { color:inherit; text-decoration:none; }
        .wl button { font:inherit; color:inherit; cursor:pointer; -webkit-tap-highlight-color:transparent; }
        .wl .ico { display:block; flex:none; width:var(--s) !important; height:var(--s) !important; max-width:none !important; }
        .wl :is(a,button,summary):focus-visible { outline:3px solid var(--o); outline-offset:3px; }
        .wl-in { width:100%; max-width:1200px; margin:0 auto; padding:0 24px; }
        .wl-h2 { font-size:clamp(23px, 3.300vw, 34px); font-weight:800; letter-spacing:-.04em; line-height:1.18; text-wrap:balance; }
        .wl-lead { max-width:34em; margin-top:10px !important; color:var(--m); }
        .wl-sec { padding:clamp(56px, 8vw, 96px) 0 0; }

        .wl-btn { display:inline-flex; align-items:center; justify-content:center; min-height:48px; padding:0 24px; border:1px solid transparent; border-radius:99px; font-size:14px; font-weight:700; white-space:nowrap; transition:background .2s, scale .15s; }
        .wl-btn:active { scale:.97; }
        .wl a.wl-btn.is-main { background:var(--o); color:#fff; } .wl a.wl-btn.is-main:hover { background:var(--o2); }
        .wl a.wl-btn.is-white { background:#fff; color:#a83410; } .wl a.wl-btn.is-white:hover { background:#fae8e0; }
        .wl a.wl-btn.is-clear { border-color:rgba(255,255,255,.32); color:#fff; } .wl a.wl-btn.is-clear:hover { background:rgba(255,255,255,.1); }
        .wl a.wl-btn.is-small { min-height:42px; padding:0 19px; font-size:13px; }

        /* top bar */
        .wl-nav { position:sticky; top:0; z-index:20; background:var(--page); }
        .wl-nav .wl-in { display:flex; align-items:center; gap:8px; height:70px; }
        .wl-logo { display:flex; align-items:center; gap:10px; margin-right:auto; font-size:18px; font-weight:800; letter-spacing:-.04em; }
        .wl .wl-logo { color:var(--od); }
        .wl-mark { display:grid; place-items:center; width:36px; height:36px; border-radius:11px; color:#fff; background:linear-gradient(145deg,#ee7444,#b5390f); flex:none; }
        .wl-links { display:flex; gap:4px; margin-right:12px; }
        .wl-links a { display:flex; align-items:center; min-height:42px; padding:0 13px; border-radius:99px; font-size:13.5px; font-weight:600; color:var(--m); }
        .wl-links a:hover { color:var(--i); background:var(--f); }
        .wl-round { display:grid; place-items:center; width:42px; height:42px; flex:none; padding:0; border:0; border-radius:50%; background:var(--f); }
        .wl .wl-login { display:flex; align-items:center; min-height:42px; padding:0 14px; font-size:13.5px; font-weight:700; }

        /* hero: the logo's rising bars, big */
        .wl-hero { position:relative; isolation:isolate; display:grid; grid-template-columns:minmax(0,1fr) 420px; gap:20px; overflow:hidden; border-radius:36px; background:var(--night); color:#fff; }
        .wl-say { align-self:center; padding:64px 0 60px 60px; }
        .wl-say h1 { max-width:10.5em; font-size:clamp(31px, 4.700vw, 55px); font-weight:800; letter-spacing:-.05em; line-height:1.06; text-wrap:balance; }
        .wl-say > p { max-width:31em; margin-top:18px; color:rgba(255,255,255,.8); font-size:clamp(14px, 1.300vw, 15.5px); }
        .wl-acts { display:flex; flex-wrap:wrap; gap:10px; margin-top:28px; }
        .wl-try { display:flex; flex-wrap:wrap; gap:7px; margin-top:40px; }
        .wl-try button { display:flex; align-items:center; gap:7px; min-height:44px; padding:0 15px 0 8px; border:0; border-radius:99px; background:rgba(255,255,255,.1); font-size:12.5px; font-weight:650; transition:background .2s, color .2s; }
        .wl-try button:hover { background:rgba(255,255,255,.18); }
        .wl-try button[aria-selected=true] { background:#fff; color:#2a1710; }
        .wl-try i { display:grid; place-items:center; width:30px; height:30px; border-radius:50%; background:#fff; }
        .wl-try button[aria-selected=true] i { background:#fae8e0; }
        .wl-stage { position:relative; min-height:560px; }
        .wl-bar { position:absolute; z-index:-1; bottom:-60px; width:112px; border-radius:60px; transform-origin:bottom; animation:wl-grow .9s var(--e) both; }
        .wl-bar:nth-child(1) { left:-34px; height:270px; background:#6d2c17; } .wl-bar:nth-child(2) { left:104px; height:440px; background:#a33812; animation-delay:.1s; } .wl-bar:nth-child(3) { left:242px; height:570px; background:#d24417; animation-delay:.2s; }
        .wl-dot { position:absolute; z-index:-1; right:-34px; top:-34px; width:128px; height:128px; border-radius:50%; background:#f08a63; animation:wl-pop .6s .55s var(--e) both; }
        @keyframes wl-grow { from { transform:scaleY(0); } } @keyframes wl-pop { from { transform:scale(0); } }

        /* phone */
        .wl-phone { position:absolute; left:50px; top:58px; width:292px; height:580px; padding:9px; border-radius:46px; background:#0d0604; box-shadow:0 0 0 1.5px rgba(255,255,255,.2), 0 40px 70px -20px rgba(0,0,0,.6); }
        .wl-glass { position:relative; height:100%; overflow:hidden; border-radius:38px; background:#fff; color:#18181b; font-size:12.5px; line-height:1.45; }
        .wl-glass::before { content:""; position:absolute; left:50%; top:9px; width:84px; height:23px; margin-left:-42px; border-radius:20px; background:#0d0604; }
        .wl-view { position:absolute; inset:0; padding:50px 15px 15px; visibility:hidden; opacity:0; transition:opacity .3s, visibility 0s .3s; }
        .wl-view.is-on { visibility:visible; opacity:1; transition:opacity .3s; }
        .wl-view h3 { margin-bottom:12px; font-size:17px; font-weight:800; letter-spacing:-.04em; }
        .wl-item { display:flex; align-items:center; gap:10px; padding:11px; border:1px solid #e9e9ec; border-radius:18px; }
        .wl-item + .wl-item, .wl-view .wl-gap { margin-top:9px; }
        .wl-item > span:nth-child(2) { flex:1; min-width:0; }
        .wl-item b { display:block; font-weight:700; } .wl-item small { display:block; overflow:hidden; font-size:11px; color:#5f5f68; text-overflow:ellipsis; white-space:nowrap; }
        .wl-face { display:grid; place-items:center; width:38px; height:38px; flex:none; border-radius:13px; background:var(--c,#fae8e0); color:var(--t,#b53a13); }
        .wl-tag { padding:3px 9px; border-radius:99px; background:#e4f4eb; color:#177245; font-size:10.5px; font-weight:700; white-space:nowrap; }
        .wl-code { padding:15px; border-radius:20px; background:#e4f4eb; }
        .wl-code small { font-size:11.5px; font-weight:600; color:#177245; }
        .wl-code b { display:flex; gap:5px; margin-top:7px; }
        .wl-code b i { display:grid; place-items:center; flex:1; height:42px; border-radius:11px; background:#fff; color:#177245; font-size:19px; font-weight:800; font-style:normal; }
        .is-on .wl-code b i { animation:wl-digit .3s var(--e) both; animation-delay:calc(.5s + var(--n) * .12s); }
        @keyframes wl-digit { from { opacity:0; transform:translateY(8px); } }
        .wl-pay { display:flex; align-items:center; justify-content:center; min-height:44px; border-radius:99px; background:#d24417; color:#fff; font-weight:700; }
        .wl-track { height:9px; margin-top:9px; overflow:hidden; border-radius:9px; background:#f0dcd3; } .wl-track i { display:block; width:72%; height:100%; border-radius:9px; background:#d24417; transform-origin:left; }
        .is-on .wl-track i { animation:wl-fill 1.300s .3s var(--e) both; } @keyframes wl-fill { from { transform:scaleX(0); } }
        .wl-soft { padding:14px; border-radius:20px; background:#fae8e0; color:#5b1e0b; } .wl-soft > b { display:block; font-size:18px; font-weight:800; letter-spacing:-.03em; } .wl-soft > small { font-size:11.5px; }
        .wl-two { display:grid; grid-template-columns:1fr 1fr; gap:8px; } .wl-two div { padding:11px 13px; border-radius:16px; background:#f6f6f7; } .wl-two small { display:block; font-size:11px; color:#5f5f68; } .wl-two b { font-size:15px; font-weight:800; }
        .wl-art { display:block; width:100% !important; height:auto !important; border-radius:20px; }
        .wl-kv div { display:flex; justify-content:space-between; gap:8px; padding:9px 0; border-top:1px solid #e9e9ec; } .wl-kv div:first-child { border:0; } .wl-kv dt { color:#5f5f68; } .wl-kv dd { font-weight:700; }

        /* apps */
        .wl-apps { display:grid; grid-template-columns:repeat(12, minmax(0,1fr)); gap:10px; margin-top:26px !important; }
        .wl-apps li { display:grid; justify-items:center; gap:7px; font-size:11.5px; font-weight:600; color:var(--m); text-align:center; }
        .wl-apps span { display:grid; place-items:center; width:48px; height:48px; border-radius:50%; background:var(--c); color:var(--t); }
        .dark .wl-apps span { box-shadow:0 0 0 1px var(--l); }

        /* services: each one shows what it really gives */
        .wl-bento { display:grid; grid-template-columns:repeat(6, minmax(0,1fr)); gap:14px; margin-top:32px; }
        .wl-box { position:relative; isolation:isolate; display:flex; flex-direction:column; grid-column:span 2; min-width:0; min-height:300px; overflow:hidden; padding:26px; border-radius:30px; background:var(--f); }
        .wl-box.is-big { grid-column:span 4; background:var(--peach); }
        .wl-box.is-plain { background:var(--s); box-shadow:inset 0 0 0 1px var(--l); }
        .wl-box.is-dark { background:var(--night); color:#fff; } .wl .wl-box.is-dark p { color:rgba(255,255,255,.78); }
        .wl-box.is-half { grid-column:span 3; }
        .wl-box h3 { margin-top:14px; font-size:19px; font-weight:800; letter-spacing:-.035em; }
        .wl-box p { max-width:27em; margin:5px 0 18px; color:var(--m); font-size:13.5px; }
        .wl-more { display:inline-flex; align-items:center; align-self:flex-start; min-height:42px; margin-top:auto; padding:0 18px; border-radius:99px; background:var(--s); font-size:13px; font-weight:700; }
        .wl .wl-more { color:var(--od); } .wl-more:hover { background:var(--o); } .wl .wl-more:hover { color:#fff; }
        .wl-more::after { content:""; position:absolute; inset:0; z-index:1; border-radius:30px; }
        .wl-box:not(.is-dark,.is-big) .wl-more { background:var(--peach); } .wl-box:not(.is-dark,.is-big) .wl-more:hover { background:var(--o); }
        .wl-box.is-dark .wl-more { background:rgba(255,255,255,.14); color:#fff; } .wl-box.is-dark .wl-more:hover { background:var(--o); }
        .wl-side { position:absolute; z-index:-1; }
        .wl-sms { right:30px; bottom:26px; display:grid; gap:9px; width:min(300px, 44%); }
        .wl-sms div { display:flex; align-items:center; gap:11px; padding:11px 14px 11px 11px; border-radius:20px; background:var(--s); font-size:12.5px; line-height:1.4; } .wl-sms div:nth-child(2) { margin-left:-34px; margin-right:34px; }
        .wl-sms small { display:block; color:var(--m); font-size:11.5px; } .wl-sms b { font-size:15px; font-weight:800; }
        .wl-star { right:-20px; top:-30px; color:#f5a524; opacity:.9; rotate:14deg; }
        .wl-pad { margin:auto 0; padding:20px 0; }
        .wl-pad .wl-track { background:var(--l); } .wl-pad small { display:flex; justify-content:space-between; font-size:12px; color:var(--m); } .wl-pad small b { color:var(--i); }
        .wl-addr { margin:auto 0; padding:2px 0 20px; } .wl-addr code { display:block; overflow:hidden; padding:12px 16px; border-radius:15px; background:var(--f); font:600 12px/1.500 ui-monospace, SFMono-Regular, Menlo, monospace; text-overflow:ellipsis; white-space:nowrap; }
        .wl-made { right:0; bottom:0; width:50%; } .wl-made .wl-art { border-radius:34px 0 0 0; }

        /* wallet and steps */
        .wl-how { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1fr); gap:clamp(32px, 6vw, 84px); align-items:center; }
        .wl-steps { counter-reset:n; margin-top:28px !important; }
        .wl-steps li { position:relative; counter-increment:n; padding:0 0 26px 56px; }
        .wl-steps li::before { content:counter(n); position:absolute; left:0; top:0; display:grid; place-items:center; width:38px; height:38px; border-radius:50%; background:var(--peach); color:var(--od); font-size:15px; font-weight:800; }
        .wl-steps li:not(:last-child)::after { content:""; position:absolute; left:18px; top:46px; bottom:8px; width:2px; border-radius:2px; background:var(--l); }
        .wl-steps li:last-child { padding-bottom:0; }
        .wl-steps h3 { padding-top:6px; font-size:16px; font-weight:700; letter-spacing:-.025em; } .wl-steps p { margin-top:2px; color:var(--m); font-size:13.5px; }
        .wl-wallet { position:relative; isolation:isolate; overflow:hidden; padding:28px; border-radius:32px; background:var(--night); color:#fff; }
        .wl-wallet::before { content:""; position:absolute; z-index:-1; right:-70px; top:-110px; width:250px; height:250px; border-radius:50%; background:#d24417; }
        .wl-wallet > small { font-size:13px; font-weight:600; opacity:.85; } .wl-wallet > b { display:block; margin:2px 0 24px; font-size:clamp(30px, 4vw, 40px); font-weight:800; letter-spacing:-.05em; line-height:1.2; }
        .wl-wallet li { display:flex; align-items:center; gap:12px; padding:11px 14px 11px 11px; border-radius:18px; background:rgba(255,255,255,.09); font-size:13px; font-weight:600; } .wl-wallet li + li { margin-top:7px; }
        .wl-wallet li i { display:grid; place-items:center; width:38px; height:38px; flex:none; border-radius:13px; background:#fff; } .wl-wallet li b { margin-left:auto; font-weight:700; white-space:nowrap; }
        .wl-wallet > p { margin-top:14px; font-size:12px; opacity:.7; }

        .wl-real { max-width:21em; margin:0 auto !important; font-size:clamp(23px, 3.700vw, 40px); font-weight:800; letter-spacing:-.045em; line-height:1.22; text-align:center; text-wrap:balance; } .wl-real span { display:block; } .wl-real span + span { margin-top:.12em; color:var(--od); }
        /* questions */
        .wl-ask { display:grid; grid-template-columns:minmax(0,.8fr) minmax(0,1.200fr); gap:clamp(28px, 6vw, 84px); align-items:start; }
        .wl-ask .wl-btn { margin-top:22px; }
        .wl a.wl-btn.is-wa { gap:9px; background:#157a3c; color:#fff; } .wl a.wl-btn.is-wa:hover { background:#11652f; }
        .wl-faq details { border-top:1px solid var(--l); } .wl-faq details:last-child { border-bottom:1px solid var(--l); }
        .wl-faq summary { display:flex; align-items:center; justify-content:space-between; gap:16px; min-height:62px; padding:12px 0; list-style:none; cursor:pointer; font-size:15px; font-weight:700; letter-spacing:-.02em; border-radius:8px; }
        .wl-faq summary::-webkit-details-marker { display:none; }
        .wl-faq summary .ico { color:var(--od); transition:rotate .25s var(--e); } .wl-faq details[open] summary .ico { rotate:45deg; }
        .wl-faq details p { max-width:42em; padding:0 40px 20px 0; color:var(--m); }

        .wl-end { position:relative; isolation:isolate; overflow:hidden; display:flex; align-items:center; justify-content:space-between; gap:28px; padding:52px 60px; border-radius:36px; background:#c93f12; color:#fff; }
        .wl-end p { margin-top:8px; color:rgba(255,255,255,.92); } .wl-end .wl-btn { flex:none; }
        .wl-foot { margin-top:clamp(48px, 7vw, 80px); padding:26px 0 calc(34px + env(safe-area-inset-bottom, 0px)); border-top:1px solid var(--l); color:var(--m); font-size:13px; }
        .wl-foot .wl-in { display:flex; align-items:center; flex-wrap:wrap; gap:8px 22px; } .wl-foot p { margin-right:auto; } .wl-foot a { display:flex; align-items:center; min-height:40px; font-weight:600; } .wl-foot a:hover { color:var(--od); }

        @media (max-width:1099px) {
            .wl-hero { grid-template-columns:minmax(0,1fr) 370px; } .wl-say { padding-left:40px; } .wl-phone { left:24px; }
            .wl-apps { grid-template-columns:repeat(6, minmax(0,1fr)); gap:20px 10px; }
            .wl-box, .wl-box.is-half { grid-column:span 3; } .wl-box.is-big { grid-column:1 / -1; }
        }
        @media (max-width:899px) {
            .wl-links { display:none; }
            .wl-hero { grid-template-columns:minmax(0,1fr); gap:0; } .wl-say { padding:44px 36px 0; } .wl-say h1 { max-width:12em; font-size:clamp(30px, 7.200vw, 46px); }
            .wl-try { margin-top:30px; }
            .wl-stage { width:370px; max-width:100%; min-height:470px; margin:14px auto 0; } .wl-phone { left:50%; top:26px; margin-left:-146px; } .wl-bar:nth-child(3) { height:470px; } .wl-bar:nth-child(2) { height:350px; } .wl-bar:nth-child(1) { height:220px; } .wl-dot { width:96px; height:96px; right:-40px; top:-14px; }
            .wl-how, .wl-ask { grid-template-columns:minmax(0,1fr); } .wl-wallet { order:2; }
            .wl-end { flex-direction:column; align-items:flex-start; padding:40px 36px; }
        }
        @media (max-width:599px) {
            .wl-in { padding:0 14px; } .wl-nav .wl-in { height:62px; } .wl .wl-login { display:none; }
            .wl-logo { font-size:17px; gap:9px; } .wl-mark { width:34px; height:34px; }
            .wl-hero { border-radius:28px; } .wl-say { padding:32px 20px 0; } .wl-say > p { margin-top:14px; }
            .wl-acts { margin-top:22px; } .wl-acts .wl-btn { flex:1 1 auto; padding:0 16px; }
            .wl-try { flex-wrap:nowrap; margin:26px -20px 0; padding:4px 20px; overflow-x:auto; scrollbar-width:none; } .wl-try::-webkit-scrollbar { display:none; } .wl-try button { flex:none; }
            .wl-apps { grid-template-columns:repeat(4, minmax(0,1fr)); gap:18px 6px; }
            .wl-bento { grid-template-columns:minmax(0,1fr); gap:11px; margin-top:24px; } .wl-box, .wl-box.is-half { grid-column:1; min-height:236px; padding:21px; border-radius:26px; } .wl-more::after { border-radius:26px; }
            .wl-sms { position:static; width:100%; margin:20px 0; } .wl-sms div:nth-child(2) { margin-left:26px; margin-right:0; } .wl-sms div:nth-child(1) { margin-right:26px; }
            .wl-box.is-pic { min-height:330px; } .wl-made { width:62%; }
            .wl-wallet { padding:22px 18px 18px; border-radius:28px; }
            .wl-end { padding:32px 22px; border-radius:28px; } .wl-end .wl-btn { width:100%; }
            .wl-foot p { width:100%; }
        }
        @media (max-width:359px) { .wl-phone { width:268px; margin-left:-134px; } .wl-say h1 { font-size:27px; } .wl a.wl-btn.is-small { padding:0 14px; } }
        @media (prefers-reduced-motion:reduce) { html { scroll-behavior:auto; } .wl *, .wl *::before { animation:none !important; transition:none !important; } }
    </style>
</head>
<body class="wl">
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
        <linearGradient id="wl-red" x1="0" y1="0" x2=".4" y2="1"><stop stop-color="#f0774a"/><stop offset="1" stop-color="#c93f12"/></linearGradient>
        <linearGradient id="wl-blue" x1="0" y1="0" x2=".4" y2="1"><stop stop-color="#f28c61"/><stop offset="1" stop-color="#d24417"/></linearGradient>
        <linearGradient id="wl-amber" x1="0" y1="0" x2=".4" y2="1"><stop stop-color="#ffb989"/><stop offset="1" stop-color="#e8773a"/></linearGradient>
        <linearGradient id="wl-green" x1="0" y1="0" x2=".4" y2="1"><stop stop-color="#f5a27a"/><stop offset="1" stop-color="#d24417"/></linearGradient>
        <linearGradient id="wl-pink" x1="0" y1="0" x2=".4" y2="1"><stop stop-color="#f58a5e"/><stop offset="1" stop-color="#c93f12"/></linearGradient>
        <symbol id="wl-lagos" viewBox="0 0 260 190">
            <rect width="260" height="190" fill="#f7a77f"/><rect y="78" width="260" height="60" fill="#f28c61"/><circle cx="176" cy="84" r="34" fill="#ffe0b8"/>
            <path d="M0 132V96h22v-22h20v30h16V62h26v44h14V84h22v48zM150 132v-26h18V92h16v40zM196 132v-36h20V78h18v28h26v26z" fill="#7a2c12"/>
            <path d="M0 128h260v62H0z" fill="#b5390f"/><path d="M130 134h90M150 146h54M120 158h96M160 170h44" stroke="#ffd2a6" stroke-width="4" stroke-linecap="round" opacity=".75"/>
            <path d="M34 156h58l-10 14H44z" fill="#2a1710"/><path d="M62 154v-30l22 26z" fill="#fff1e8"/>
        </symbol>
</defs></svg>

<header class="wl-nav">
    <div class="wl-in">
        <a href="{{ url('/') }}" class="wl-logo" aria-label="{{ $brand }}">{{ $mark }}<span>{{ $brand }}</span></a>
        <nav class="wl-links" aria-label="{{ __('On this page') }}">
            <a href="#services">{{ __('Services') }}</a><a href="#how">{{ __('How it works') }}</a><a href="#questions">{{ __('Questions') }}</a>
        </nav>
        <button type="button" class="wl-round" id="wl-theme" aria-label="{{ __('Dark mode on or off') }}">{{ $line('<path d="M20 14.200A8 8 0 1 1 9.800 4a6.500 6.500 0 0 0 10.200 10.200z"/>') }}</button>
        @unless ($in)<a href="{{ route('login') }}" class="wl-login">{{ __('Log in') }}</a>@endunless
        <a href="{{ $main }}" class="wl-btn is-main is-small">{{ $in ? __('Dashboard') : __('Sign up') }}</a>
    </div>
</header>

<main>
    <div class="wl-in">
        <section class="wl-hero">
            <div class="wl-say">
                <h1>{{ __('Everything online, from one wallet.') }}</h1>
                <p>{{ $about }}</p>
                <div class="wl-acts">
                    <a href="{{ $main }}" class="wl-btn is-white">{{ $mainText }}</a>
                    @unless ($in)<a href="{{ route('login') }}" class="wl-btn is-clear">{{ __('Log in') }}</a>@endunless
                </div>
                @if (count($on) > 1)
                    <div class="wl-try" id="wl-try" role="tablist" aria-label="{{ __('See each service on the phone') }}">
                        @foreach ($on as $k => $s)
                            <button type="button" role="tab" id="wl-t-{{ $k }}" aria-controls="wl-v-{{ $k }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" @if (! $loop->first) tabindex="-1" @endif><i>{{ $pic($s[0], 20) }}</i>{{ $s[1] }}</button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="wl-stage">
                <span class="wl-bar"></span><span class="wl-bar"></span><span class="wl-bar"></span><span class="wl-dot"></span>
                <div class="wl-phone"><div class="wl-glass">
                    @foreach ($on as $k => $s)
                        <div class="wl-view {{ $loop->first ? 'is-on' : '' }}" id="wl-v-{{ $k }}" role="tabpanel" aria-labelledby="wl-t-{{ $k }}">
                            @switch($k)
                                @case('numbers')
                                    <h3>{{ __('My numbers') }}</h3>
                                    <div class="wl-item"><span class="wl-face" style="--c:#25d366;--t:#fff">{{ $logo('whatsapp') }}</span><span><b>WhatsApp</b><small>+1 205 555 0142</small></span><span class="wl-tag">{{ __('Completed') }}</span></div>
                                    <div class="wl-code wl-gap"><small>{{ __('Your code') }}</small><b>@foreach ([4, 8, 2, 9, 1, 3] as $n => $d)<i style="--n:{{ $n }}">{{ $d }}</i>@endforeach</b></div>
                                    <div class="wl-item wl-gap"><span class="wl-face" style="--c:#ff0069;--t:#fff">{{ $logo('instagram') }}</span><span><b>Instagram</b><small>{{ __('Waiting for the code') }}</small></span></div>
                                    <div class="wl-item"><span class="wl-face" style="--c:#4285f4;--t:#fff">{{ $logo('google') }}</span><span><b>Google</b><small>{{ __('No code, money returned') }}</small></span></div>
                                    @break
                                @case('telegram')
                                    <h3>{{ __('Stars and Premium') }}</h3>
                                    <div class="wl-soft"><small>{{ __('Sending to') }}</small><b>@ada_ng</b></div>
                                    <div class="wl-two wl-gap"><div><small>{{ __('Stars') }}</small><b>500</b></div><div><small>{{ __('Login needed') }}</small><b>{{ __('No') }}</b></div></div>
                                    <div class="wl-pay wl-gap">{{ __('Send Stars') }}</div>
                                    <div class="wl-item wl-gap"><span class="wl-face" style="--c:#26a5e4;--t:#fff">{{ $logo('telegram') }}</span><span><b>{{ __('250 Stars') }}</b><small>@tunde</small></span><span class="wl-tag">{{ __('Delivered') }}</span></div>
                                    @break
                                @case('grow')
                                    <h3>{{ __('Grow followers') }}</h3>
                                    <div class="wl-item"><span class="wl-face" style="--c:#ff0069;--t:#fff">{{ $logo('instagram') }}</span><span><b>{{ __('1,000 followers') }}</b><small>instagram.com/ada.store</small></span></div>
                                    <div class="wl-soft wl-gap"><small>{{ __('Delivered so far') }}</small><b>720 {{ __('of') }} 1,000</b><div class="wl-track"><i></i></div></div>
                                    <div class="wl-two wl-gap"><div><small>{{ __('Started at') }}</small><b>1,250</b></div><div><small>{{ __('Now') }}</small><b>1,970</b></div></div>
                                    <div class="wl-item wl-gap"><span class="wl-face" style="--c:#000;--t:#fff">{{ $logo('tiktok') }}</span><span><b>{{ __('5,000 views') }}</b><small>{{ __('Video link') }}</small></span><span class="wl-tag">{{ __('Done') }}</span></div>
                                    @break
                                @case('play')
                                    <h3>{{ __('AI Playground') }}</h3>
                                    <div class="wl-soft"><small>{{ __('You type') }}</small><b style="font-size:14px;letter-spacing:-.01em;line-height:1.4">{{ __('A boat on the Lagos lagoon at sunset') }}</b></div>
                                    <svg class="wl-art wl-gap" viewBox="0 0 260 190" aria-hidden="true"><use href="#wl-lagos"/></svg>
                                    <div class="wl-pay wl-gap">{{ __('Download') }}</div>
                                    @break
                                @default
                                    <h3>{{ __('Your proxy is ready') }}</h3>
                                    <div class="wl-item"><span class="wl-face">{{ $line('<circle cx="12" cy="12" r="8.500"/><path d="M3.500 12h17M12 3.500c5 5 5 12 0 17M12 3.500c-5 5-5 12 0 17"/>', 20) }}</span><span><b>{{ __('Germany') }}</b><small>{{ __('30 days') }}</small></span><span class="wl-tag">{{ __('Active') }}</span></div>
                                    <dl class="wl-kv wl-gap"><div><dt>{{ __('Type') }}</dt><dd>SOCKS5</dd></div><div><dt>{{ __('Host') }}</dt><dd>203.0.113.24</dd></div><div><dt>{{ __('Port') }}</dt><dd>3013</dd></div><div><dt>{{ __('Username') }}</dt><dd>w1tHYq</dd></div></dl>
                                    <div class="wl-pay wl-gap">{{ __('Copy') }}</div>
                            @endswitch
                        </div>
                    @endforeach
                </div></div>
            </div>
        </section>
    </div>

    @if ($logos)
        <section class="wl-sec" style="padding-top:clamp(40px,5vw,60px)"><div class="wl-in">
            <h2 class="wl-h2" style="font-size:clamp(18px,2vw,21px);text-align:center">{{ __('Works with the apps you already use') }}</h2>
            <ul class="wl-apps">
                @foreach ($names as $k => $name)
                    @if (isset($logos[$k]))<li><span style="--c:{{ $logos[$k][0] }};--t:{{ $logos[$k][1] }}">{{ $logo($k, 22) }}</span>{{ $name }}</li>@endif
                @endforeach
            </ul>
        </div></section>
    @endif

    <section class="wl-sec" id="services"><div class="wl-in">
        <h2 class="wl-h2">{{ __('Pick what you need today') }}</h2>
        <p class="wl-lead">{{ __('You see the price before you pay, and the same balance works for every service.') }}</p>
        <div class="wl-bento">
            @if (isset($on['numbers']))
                <article class="wl-box is-big">
                    {{ $pic('phone', 44) }}
                    <h3>{{ __('Numbers for your codes') }}</h3>
                    <p>{{ __('Choose the app and the country, get a number, and the code shows on your screen. If no code comes, cancel and your money returns to your wallet.') }}</p>
                    <div class="wl-side wl-sms" aria-hidden="true">
                        <div><span class="wl-face" style="--c:#25d366;--t:#fff">{{ $logo('whatsapp') }}</span><span><small>{{ __('WhatsApp code') }}</small><b>482 913</b></span></div>
                        <div><span class="wl-face" style="--c:#26a5e4;--t:#fff">{{ $logo('telegram') }}</span><span><small>{{ __('Telegram code') }}</small><b>70 518</b></span></div>
                    </div>
                    <a class="wl-more" href="{{ $goTo('numbers') }}">{{ __('Get a number') }}</a>
                </article>
            @endif
            @if (isset($on['telegram']))
                <article class="wl-box is-dark">
                    <span class="wl-side wl-star">{{ $line('<path fill="currentColor" d="m12 3 2.700 5.700 6.300.8-4.600 4.300 1.200 6.200L12 17l-5.600 3 1.200-6.200L3 9.500l6.300-.8z"/>', 118) }}</span>
                    {{ $pic('plane', 44) }}
                    <h3>{{ __('Telegram Stars and Premium') }}</h3>
                    <p>{{ __('Send to yourself or a friend. All you need is the username, never a password.') }}</p>
                    <a class="wl-more" href="{{ $goTo('telegram') }}" style="margin-top:auto">{{ __('Send Stars') }}</a>
                </article>
            @endif
            @if (isset($on['grow']))
                <article class="wl-box is-plain">
                    {{ $pic('grow', 44) }}
                    <h3>{{ __('Followers, likes and views') }}</h3>
                    <p>{{ __('Paste your link and watch how many have been delivered.') }}</p>
                    <div class="wl-pad" aria-hidden="true"><small><span>{{ __('Delivered') }}</span><b>720 / 1,000</b></small><div class="wl-track"><i></i></div></div>
                    <a class="wl-more" href="{{ $goTo('grow') }}" style="margin-top:0">{{ __('Grow my page') }}</a>
                </article>
            @endif
            @if (isset($on['play']))
                <article class="wl-box is-pic">
                    <span class="wl-side wl-made" aria-hidden="true"><svg class="wl-art" viewBox="0 0 260 190"><use href="#wl-lagos"/></svg></span>
                    {{ $pic('spark', 44) }}
                    <h3>{{ __('AI Playground') }}</h3>
                    <p>{{ __('Type what you want and get a picture, a video or a voice.') }}</p>
                    <a class="wl-more" href="{{ $goTo('play') }}">{{ __('Make something') }}</a>
                </article>
            @endif
            @if (isset($on['proxy']))
                <article class="wl-box is-plain">
                    {{ $pic('net', 44) }}
                    <h3>{{ __('Proxies') }}</h3>
                    <p>{{ __('Browse from another country. Every order comes with steps for your phone or computer.') }}</p>
                    <div class="wl-addr" aria-hidden="true"><code>203.0.113.24:3013</code></div>
                    <a class="wl-more" style="margin-top:0" href="{{ $goTo('proxy') }}">{{ __('Buy a proxy') }}</a>
                </article>
            @endif
        </div>
    </div></section>

    @if ($count['people'] >= 100)
        <section class="wl-sec"><div class="wl-in">
            <p class="wl-real"><span>{{ __(':n people have joined :b.', ['n' => $short($count['people']), 'b' => $brand]) }}</span>@if ($count['codes'] >= 100)<span>{{ __(':n codes have been delivered.', ['n' => $short($count['codes'])]) }}</span>@endif</p>
        </div></section>
    @endif

    <section class="wl-sec" id="how"><div class="wl-in wl-how">
        <div class="wl-wallet" aria-hidden="true">
            <small>{{ __('Wallet balance') }}</small><b>{{ $symbol }}12,500</b>
            <ul>
                <li><i>{{ $pic('wallet', 24) }}</i>{{ __('Money added') }}<b>+{{ $symbol }}20,000</b></li>
                <li><i>{{ $pic('phone', 24) }}</i>{{ __('Number for WhatsApp') }}<b>−{{ $symbol }}1,450</b></li>
                <li><i>{{ $pic('phone', 24) }}</i>{{ __('No code, returned') }}<b>+{{ $symbol }}1,450</b></li>
                <li><i>{{ $pic('grow', 24) }}</i>{{ __('1,000 followers') }}<b>−{{ $symbol }}7,500</b></li>
            </ul>
            <p>{{ __('An example. Your own history looks like this.') }}</p>
        </div>
        <div>
            <h2 class="wl-h2">{{ __('Add money once, then just use it') }}</h2>
            <ol class="wl-steps">
                <li><h3>{{ __('Create your account') }}</h3><p>{{ __('It is free, and you can look around before you pay for anything.') }}</p></li>
                <li><h3>{{ __('Add money') }}</h3><p>{{ __('Your wallet page shows how to pay. Your balance updates by itself when the payment arrives.') }}</p></li>
                <li><h3>{{ __('Buy and get it') }}</h3><p>{{ __('What you buy shows on your screen and stays in My orders. If something cannot be delivered, the money goes back to your wallet.') }}</p></li>
            </ol>
        </div>
    </div></section>

    <section class="wl-sec" id="questions"><div class="wl-in wl-ask">
        <div>
            <h2 class="wl-h2">{{ __('Questions people ask') }}</h2>
            <p class="wl-lead">{{ __('Did not find yours? Send us a message on WhatsApp and we will help you.') }}</p>
            <a class="wl-btn is-wa" href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener">{{ $logo('whatsapp', 19) }}{{ __('Chat on WhatsApp') }}</a>
        </div>
        <div class="wl-faq">
            @foreach (array_filter([
                isset($on['numbers']) ? [__('What if my number gets no code?'), __('Cancel it when the short timer ends. The full price goes back to your wallet, and you can try another number.')] : null,
                [__('How do I add money?'), __('Open your wallet and tap Add funds. It shows the ways to pay that are open to you. Your balance updates by itself.')],
                isset($on['telegram']) ? [__('Do you need my Telegram password?'), __('No. Stars and Premium go to a username. Nobody from our team will ever ask for your password or login code.')] : null,
                isset($on['grow']) ? [__('Will my page get followers at once?'), __('Each service says how fast it is before you buy. Your order page shows how many have come and how many remain.')] : null,
                [__('Can I see where my money went?'), __('Yes. Every payment, purchase and refund is listed in Transactions, with the date and the balance after it.')],
            ]) as [$q, $a])
                <details><summary>{{ $q }}{{ $line('<path d="M12 5v14M5 12h14"/>', 20) }}</summary><p>{{ $a }}</p></details>
            @endforeach
        </div>
    </div></section>

    <section class="wl-sec"><div class="wl-in">
        <div class="wl-end">
            <div><h2 class="wl-h2">{{ $in ? __('Welcome back') : __('Start with a free account') }}</h2><p>{{ $in ? __('Your wallet and orders are waiting in your dashboard.') : __('Look around first. You pay only when you buy something.') }}</p></div>
            <a href="{{ $main }}" class="wl-btn is-white">{{ $mainText }}</a>
        </div>
    </div></section>
</main>

<footer class="wl-foot">
    <div class="wl-in">
        <p>&copy; {{ date('Y') }} {{ $brand }}</p>
        @if ($in)<a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>@else<a href="{{ route('login') }}">{{ __('Log in') }}</a><a href="{{ route('register') }}">{{ __('Sign up') }}</a>@endif
        @if (\Illuminate\Support\Facades\Route::has('support.index'))<a href="{{ route('support.index') }}">{{ __('Support') }}</a>@endif
        @if (preg_match('~^https://~i', $group))<a href="{{ $group }}" target="_blank" rel="noopener">{{ __('Our community') }}</a>@endif
        <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener">WhatsApp</a>
    </div>
</footer>

<script>
(function () {
    document.getElementById('wl-theme').addEventListener('click', function () {
        var dark = document.documentElement.classList.toggle('dark'); try { localStorage.setItem('theme', dark ? 'dark' : 'light'); } catch (e) {}
    });

    // The phone shows each service in turn, until somebody chooses one
    var bar = document.getElementById('wl-try'); if (!bar) return;
    var tabs = [].slice.call(bar.children), at = 0, timer = null, chosen = false, seen = true;
    function show(i, mine) {
        at = (i + tabs.length) % tabs.length;
        tabs.forEach(function (t, n) { var on = n === at; t.setAttribute('aria-selected', String(on)); t.tabIndex = on ? 0 : -1; document.getElementById(t.getAttribute('aria-controls')).classList.toggle('is-on', on); });
        var t = tabs[at]; if (bar.scrollWidth > bar.clientWidth) bar.scrollTo({ left: t.offsetLeft - bar.offsetLeft - 20, behavior: 'smooth' });
        if (mine) { chosen = true; stop(); }
    }
    function stop() { clearInterval(timer); timer = null; }
    function play() { if (!timer && !chosen && seen && !document.hidden && !matchMedia('(prefers-reduced-motion: reduce)').matches) timer = setInterval(function () { show(at + 1); }, 4500); }
    tabs.forEach(function (t, i) {
        t.addEventListener('click', function () { show(i, true); });
        t.addEventListener('keydown', function (e) { var d = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0; if (d) { e.preventDefault(); show(i + d, true); tabs[at].focus(); } });
    });
    var hero = document.querySelector('.wl-hero');
    hero.addEventListener('mouseenter', stop); hero.addEventListener('mouseleave', play); hero.addEventListener('focusin', stop);
    document.addEventListener('visibilitychange', function () { document.hidden ? stop() : play(); });
    if ('IntersectionObserver' in window) new IntersectionObserver(function (e) { seen = e[0].isIntersecting; seen ? play() : stop(); }, { threshold: .2 }).observe(hero); else play();
})();
</script>
<script src="https://blissbot.net/widget.js" data-key="wk_xfpvldtu8sic06qwpxlgtxkj4ad1" async></script>
@stack('scripts')
</body>
</html>