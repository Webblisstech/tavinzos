@extends('layouts.app')

@section('title', $server['name'] ?? __('SMS Service'))

@section('content')
@php
    $server = $server ?? ['slug' => $tab === 'global' ? 'all' : 'usa-1', 'mode' => $tab, 'name' => $tab === 'global' ? __('All countries') : __('United States'), 'more' => false];
    $popular = ['WhatsApp', 'Facebook', 'Telegram', 'TikTok', 'Instagram', 'Google', 'Signal', 'Tinder', 'Fiverr'];
    $logos   = is_file($file = resource_path('brand-logos.php')) ? require $file : [];
    $wallet  = config('services.numbers.currency.symbol', '₦') . number_format((float) (auth()->user()->wallet_balance ?? 0), 2);

    // Sizes are set inline so site-wide icon rules cannot shrink them.
    $line = fn (string $d, int $n = 16) => '<svg viewBox="0 0 24 24" width="' . $n . '" height="' . $n . '" style="display:block;flex-shrink:0;width:' . $n . 'px !important;height:' . $n . 'px !important;max-width:none !important" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
    $down  = $line('<path d="m6 9 6 6 6-6"/>', 16);
    // The customer's own past numbers, newest first. The ones still open are shown as cards above the history.
    try {
        $history = \Illuminate\Support\Facades\DB::table('verifications')->where('user_id', auth()->id())->orderByDesc('id')->limit(100)->get()
            ->map(function ($v) {
                $price = (float) $v->price;
                $when  = \Illuminate\Support\Carbon::parse($v->created_at);
                [$tone, $label] = match (strtolower((string) $v->status)) {
                    'waiting'               => ['waiting', __('Waiting')],
                    'completed'             => ['completed', __('Completed')],
                    'cancelled', 'canceled' => ['cancelled', $v->refunded_at ? __('Refunded') : __('Cancelled')],
                    default                 => ['cancelled', ucfirst((string) $v->status)],
                };

                return [
                    'ref' => $v->reference, 'mode' => $v->gateway ?? null, 'service' => $v->service ?: __('Number'), 'country' => $v->country, 'number' => $v->phone_number, 'code' => $v->code,
                    'paid' => config('services.numbers.currency.symbol', '₦') . number_format($price, floor($price) == $price ? 0 : 2),
                    'tone' => $tone, 'label' => $label, 'owed' => $tone === 'cancelled' && $label === __('Cancelled'),
                    'again' => in_array($v->gateway ?? '', ['usa3', 'global2'], true) && $tone === 'completed' && $v->code && $when->getTimestamp() > time() - 432000,
                    'day' => $when->isToday() ? __('Today') : ($when->isYesterday() ? __('Yesterday') : $when->format('j M Y')), 'time' => $when->format('g:i A'),
                ];
            })->all();
    } catch (\Throwable $e) {
        report($e);
        $history = [];
    }
    $phone = '<rect x="6.500" y="2.500" width="11" height="19" rx="3"/><path d="M10.500 18h3"/>';
@endphp

<style>
    /* ── SMS numbers: phone first, colours come from the layout ── */
    .nm { position:relative; display:grid; grid-template-columns:minmax(0,1fr); gap:18px; color:var(--ink); }
    .nm, .nm *, .nms, .nms *, .nmd, .nmd * { box-sizing:border-box; }
    .nm [hidden], .nms [hidden], .nmd [hidden], .nm-toast[hidden] { display:none !important; }
    .nm p, .nm h2, .nms h2, .nmd h2, .nmd p { margin:0; }
    .nm a { text-decoration:none; }
    .nm button, .nms button, .nmd button { font-family:inherit; cursor:pointer; -webkit-tap-highlight-color:transparent; touch-action:manipulation; }
    .nm-num { font-variant-numeric:tabular-nums; letter-spacing:-.02em; }
    .nm-hist { position:absolute; top:-41px; right:0; display:inline-flex; align-items:center; gap:5px; height:32px; font-size:12.5px; font-weight:600; color:var(--accent); }
    @media (min-width:640px) { .nm { max-width:560px; margin:0 auto; } }
    @media (min-width:1024px) { .nm { grid-template-columns:minmax(0,1fr) 370px; gap:28px; align-items:start; max-width:990px; margin:0; } .nm-hist { display:none; } }

    .nm-card { min-width:0; padding:13px 13px 15px; border:1px solid var(--line); border-radius:24px; background:var(--surface); animation:nm-rise .5s var(--ease) backwards; }
    .nm-body { display:grid; grid-template-columns:minmax(0,1fr); gap:12px; }

    /* Which server this page sells from */
    .nm-srv { display:flex; align-items:center; gap:10px; margin:-1px 0 12px; padding:0 0 12px; border-bottom:1px solid var(--line); }
    .nm-srv > span { display:grid; place-items:center; flex:0 0 34px; width:34px; height:34px; border-radius:50%; background:var(--peach); color:var(--accent); overflow:hidden; font-size:11px; font-weight:800; }
    .nm-srv img { display:block; width:34px !important; height:34px !important; max-width:none; object-fit:cover; background:none !important; }
    .nm-srv div { flex:1; min-width:0; }
    .nm-srv b { display:block; font-size:14px; font-weight:700; letter-spacing:-.02em; line-height:1.3; }
    .nm-srv small { display:block; font-size:11.5px; line-height:1.4; color:var(--muted); }
    .nm .nm-srv a { flex:none; display:inline-flex; align-items:center; height:34px; padding:0 13px; border-radius:17px; background:var(--blue-t); color:var(--accent); font-size:12px; font-weight:700; white-space:nowrap; transition:transform .15s; }
    .nm .nm-srv a:active { transform:scale(.96); }

    .nm .nm-label { display:flex; align-items:baseline; justify-content:space-between; gap:8px; margin:0 0 5px 2px; font-size:12.5px; font-weight:700; letter-spacing:-.01em; line-height:1.4; color:var(--ink); }
    .nm-label small { font-size:11.5px; font-weight:500; letter-spacing:0; color:var(--muted); }

    /* Selection boxes */
    .nm-box { display:flex; align-items:center; gap:10px; width:100%; min-width:0; min-height:52px; padding:7px 12px 7px 11px; border:1.5px solid var(--line); border-radius:16px; background:var(--surface); color:var(--ink); text-align:left; transition:border-color .2s, transform .15s, opacity .2s; }
    .nm-box:hover:not(:disabled) { border-color:var(--blue); }
    .nm-box:active:not(:disabled) { transform:scale(.99); }
    .nm-box:disabled { background:var(--bg); cursor:not-allowed; }
    .nm-box.is-next { border-color:var(--blue); box-shadow:0 0 0 4px var(--blue-t); }
    .nm-box > svg { color:var(--muted); }
    .nm-box > .nm-in { flex:1; min-width:0; }
    .nm-box.is-new > .nm-in, .nm-box.is-new > .nm-face { animation:nm-in .35s var(--ease); }
    .nm-in b { display:block; overflow:hidden; font-size:13px; font-weight:600; line-height:1.4; text-overflow:ellipsis; white-space:nowrap; }
    .nm-in small { display:block; overflow:hidden; font-size:11.5px; line-height:1.35; color:var(--muted); text-overflow:ellipsis; white-space:nowrap; }
    .nm-in.is-empty b { font-weight:500; color:var(--muted); }
    .nm-face { display:grid; place-items:center; width:34px; height:34px; flex-shrink:0; border-radius:50%; background:var(--peach); color:var(--accent); font-size:13px; font-weight:800; overflow:hidden; }
    .nm-face.has-logo { box-shadow:inset 0 0 0 1px rgba(255,255,255,.16); }
    .nm-face img { display:block; width:100%; height:100%; object-fit:cover; background:none !important; }
    .nm-face img.is-ico { width:18px; height:18px; object-fit:contain; }
    .nm-tag { display:inline-block; margin-left:6px; padding:1px 8px; border-radius:9px; background:var(--mint-t); color:var(--mint); font-size:10.5px; font-weight:700; line-height:1.6; vertical-align:1px; }

    /* Popular: round logos */
    .nm-pops { display:flex; gap:2px; margin:9px -13px 0; padding:2px 9px; overflow-x:auto; scrollbar-width:none; }
    .nm-pops::-webkit-scrollbar { display:none; }
    .nm-pop { flex:0 0 62px; min-width:0; padding:3px 0; border:0; background:transparent; color:var(--muted); font-size:10.5px; font-weight:600; text-align:center; }
    .nm-pop .nm-face { position:relative; width:42px; height:42px; margin:0 auto 4px; overflow:visible; transition:transform .25s var(--ease); }
    .nm-pop .nm-face::after { content:""; position:absolute; inset:-3px; border:2px solid var(--blue); border-radius:50%; opacity:0; transform:scale(.85); transition:opacity .2s, transform .3s var(--ease); }
    .nm-pop:active .nm-face { transform:scale(.92); }
    .nm-pop[aria-pressed="true"] { color:var(--ink); font-weight:700; }
    .nm-pop[aria-pressed="true"] .nm-face::after { opacity:1; transform:none; }

    @media (min-width:640px) { .nm-pops { margin:9px 0 0; padding:3px 0 2px; } .nm-pop { flex:1 1 0; } }

    /* Charge */
    .nm-charge { display:flex; align-items:center; justify-content:space-between; gap:12px; min-height:54px; padding:8px 14px; border-radius:15px; background:var(--peach); color:var(--brown); }
    .nm-charge b { flex-shrink:0; font-size:19px; font-weight:800; }
    .nm-charge small { min-width:0; text-align:right; font-size:11.5px; font-weight:500; line-height:1.4; }
    .nm-go { display:flex; align-items:center; justify-content:center; gap:8px; width:100%; height:50px; padding:0 20px; border:0; border-radius:25px; background:var(--blue); color:#fff !important; font-size:14px; font-weight:700; transition:background .25s, transform .15s; }
    .nm-go:hover { background:var(--blue-2); }
    .nm-go:active { transform:scale(.98); }
    .nm-go:disabled { background:var(--bg); color:var(--muted) !important; box-shadow:inset 0 0 0 1px var(--line); cursor:not-allowed; transform:none; }
    .nm-bad { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:9px 10px 9px 14px; border-radius:15px; background:var(--blue-t); font-size:12.5px; font-weight:600; line-height:1.45; color:var(--accent); animation:nm-in .3s var(--ease); }
    .nm-bad a, .nm-bad button { flex-shrink:0; display:inline-flex; align-items:center; height:36px; padding:0 14px; border:0; border-radius:18px; background:var(--blue); color:#fff; font-size:12px; font-weight:700; }
    .nm-rule { font-size:11.5px; line-height:1.5; color:var(--muted); text-align:center; }

    /* My numbers */
    .nm-side { display:grid; grid-template-columns:minmax(0,1fr); gap:14px; min-width:0; scroll-margin-top:12px; }
    .nm-h { display:flex; align-items:baseline; justify-content:space-between; gap:10px; margin-bottom:8px; }
    .nm-h h2 { font-size:13.5px; font-weight:700; letter-spacing:-.01em; }
    .nm-h span { font-size:11.5px; font-weight:600; color:var(--muted); }
    .nm-stack { display:grid; grid-template-columns:minmax(0,1fr); gap:9px; }
    .nm-none { display:grid; justify-items:center; gap:9px; padding:24px 18px; border:1px solid var(--line); border-radius:20px; background:var(--surface); text-align:center; font-size:12.5px; line-height:1.5; color:var(--muted); }
    .nm-order { min-width:0; padding:12px; border:1px solid var(--line); border-radius:20px; background:var(--surface); animation:nm-in .4s var(--ease) backwards; }
    .nm-ohead { display:flex; align-items:center; justify-content:space-between; gap:8px; }
    .nm-owho { display:flex; align-items:center; gap:9px; min-width:0; font-size:12.5px; font-weight:600; }
    .nm-owho > span:last-child { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .nm-owho .nm-face { width:30px; height:30px; font-size:11px; }
    .nm-badge { flex-shrink:0; padding:3px 10px; border-radius:11px; background:var(--bg); color:var(--muted); font-size:11px; font-weight:700; }
    .nm-badge.waiting { background:rgba(245,165,36,.16); color:#92560a; }
    .dark .nm-badge.waiting { color:#fbbf24; }
    .nm-badge.completed { background:var(--mint-t); color:var(--mint); }
    .nm-line { display:flex; align-items:center; justify-content:space-between; gap:8px; margin-top:9px; padding:5px 5px 5px 13px; border-radius:14px; background:var(--bg); }
    .nm-mono { min-width:0; overflow:hidden; font-size:15px; font-weight:700; letter-spacing:.01em; font-variant-numeric:tabular-nums; text-overflow:ellipsis; white-space:nowrap; }
    .nm-copy { display:grid; place-items:center; width:36px; height:36px; flex-shrink:0; border:0; border-radius:50%; background:var(--surface); color:var(--accent); }
    .nm-copy:active { transform:scale(.9); }
    .nm-code { margin-top:9px; padding:9px 9px 9px 14px; border-radius:15px; background:var(--mint-t); animation:nm-pop .45s var(--ease); }
    .nm-code p { font-size:11.5px; font-weight:600; color:var(--mint); }
    .nm-code .nm-mono { font-size:22px; font-weight:800; letter-spacing:.1em; color:var(--mint); }
    .nm-meta { display:flex; justify-content:space-between; gap:8px; margin-top:8px; padding:0 2px; font-size:11px; color:var(--muted); }
    .nm-cancel { width:100%; height:40px; margin-top:9px; border:1px solid var(--line); border-radius:20px; background:transparent; color:var(--ink); font-size:12.5px; font-weight:700; }
    .nm-cancel:disabled { border-color:transparent; background:var(--bg); color:var(--muted); cursor:default; }
    .nm-cancel.is-claim { border-color:var(--blue); background:var(--blue); color:#fff; }
    .nm-onote { margin-top:6px !important; text-align:center; font-size:11.5px; line-height:1.45; color:var(--muted); }
    .nm-onote:empty { display:none; }
    .nm h2, .nms h2, .nmd h2 { color:var(--ink) !important; }
    .nm-now { display:grid; gap:3px; margin-top:9px; padding:10px 13px; border-radius:15px; background:var(--peach); color:var(--brown); font-size:12px; line-height:1.5; }
    .nm-now b { font-size:12.5px; font-weight:800; }
    .nm-more { display:flex; align-items:center; justify-content:center; height:42px; border:1px solid var(--line); border-radius:21px; font-size:12.5px; font-weight:700; color:var(--accent); }

    /* History: tap a number to see its code */
    .nm-past { border:1px solid var(--line); border-radius:20px; background:var(--surface); overflow:hidden; }
    .nm-past details + details { border-top:1px solid var(--line); }
    .nm-past summary { display:flex; align-items:center; gap:10px; min-height:58px; padding:8px 12px; cursor:pointer; list-style:none; -webkit-tap-highlight-color:transparent; }
    .nm-past summary::-webkit-details-marker { display:none; }
    .nm-past summary:focus-visible { outline:3px solid var(--accent); outline-offset:-3px; border-radius:20px; }
    .nm-past details[open] summary { background:var(--bg); }
    .nm-hw { flex:1; min-width:0; }
    .nm-hw b, .nm-hw small { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .nm-hw b { font-size:12.5px; font-weight:700; }
    .nm-hw small { margin-top:1px; font-size:11.5px; color:var(--muted); font-variant-numeric:tabular-nums; }
    .nm-hr { display:grid; justify-items:end; gap:3px; flex-shrink:0; font-size:12.5px; font-weight:700; font-variant-numeric:tabular-nums; }
    .nm-hr .nm-badge { padding:2px 8px; font-size:10.5px; }
    .nm-hd { padding:3px 12px 13px; background:var(--bg); }
    .nm-hd .nm-line { margin-top:0; background:var(--surface); }
    .nm-hd .nm-copy { background:var(--bg); }
    .nm-hd .nm-code { margin-bottom:9px; margin-top:0; animation:none; }
    .nm-hd .nm-code .nm-line { background:transparent; }
    .nm-hd .nm-code .nm-copy { background:var(--surface); }
    .nm-hd .nm-meta { flex-wrap:wrap; }
    .nm-hd .nm-more { margin-top:10px; background:var(--surface); }
    .nm-hmore { display:block; width:100%; height:44px; border:0; border-top:1px solid var(--line); background:transparent; color:var(--accent); font-size:12.5px; font-weight:700; }

    /* How it works: closed until tapped */
    .nm-how { border:1px solid var(--line); border-radius:20px; background:var(--surface); overflow:hidden; }
    .nm-how summary { display:flex; align-items:center; gap:10px; min-height:52px; padding:0 14px 0 11px; font-size:12.5px; font-weight:700; cursor:pointer; list-style:none; }
    .nm-how summary::-webkit-details-marker { display:none; }
    .nm-how summary > span:nth-child(2) { flex:1; }
    .nm-how summary > svg { color:var(--muted); transition:transform .25s var(--ease); }
    .nm-how[open] summary > svg { transform:rotate(180deg); }
    .nm-how ol { display:grid; gap:9px; margin:0; padding:2px 14px 15px; list-style:none; counter-reset:n; }
    .nm-how li { display:flex; gap:10px; font-size:12.5px; line-height:1.5; color:var(--muted); counter-increment:n; }
    .nm-how li::before { content:counter(n); display:grid; place-items:center; width:21px; height:21px; flex-shrink:0; border-radius:50%; background:var(--peach); color:var(--accent); font-size:11px; font-weight:800; }
    .nm-how iframe { display:block; width:100%; aspect-ratio:16/9; margin-bottom:13px; border:0; background:var(--bg); }

    /* Slide-up list */
    .nms { position:fixed; inset:auto 0 0; width:100%; max-width:none; height:calc(100vh - 34px); height:calc(100dvh - 34px); max-height:none; margin:0; padding:0; border:0; border-radius:26px 26px 0 0; overflow:hidden; background:var(--bg); color:var(--ink); }
    .nms.is-short { height:auto; max-height:82vh; max-height:82dvh; }
    .nms[open] { display:flex; flex-direction:column; animation:nm-up .38s var(--ease); }
    .nms::backdrop, .nmd::backdrop { background:rgba(8,8,12,.55); animation:nm-fade .25s ease; }
    @media (min-width:640px) { .nms { inset:0; width:460px; height:min(640px, 86vh); margin:auto; border-radius:26px; } .nms.is-short { height:max-content; } .nms[open] { animation-name:nm-rise; } }
    .nms-head { padding:13px 14px 12px; border-bottom:1px solid var(--line); background:var(--surface); }
    .nms-title { display:flex; align-items:center; justify-content:space-between; gap:10px; }
    .nms h2 { min-width:0; overflow:hidden; outline:0; padding-left:4px; font-size:15px; font-weight:800; letter-spacing:-.02em; text-overflow:ellipsis; white-space:nowrap; }
    .nms-x { display:grid; place-items:center; width:36px; height:36px; flex-shrink:0; border:0; border-radius:50%; background:var(--bg); color:var(--ink); }
    .nms-find { display:flex; align-items:center; gap:9px; height:46px; margin-top:9px; padding:0 6px 0 15px; border:1.5px solid transparent; border-radius:23px; background:var(--bg); color:var(--muted); transition:border-color .2s; }
    .nms-find:focus-within { border-color:var(--blue); }
    .nms .nms-find input { flex:1; min-width:0; height:100%; margin:0; padding:0; border:0; outline:0; background:transparent; box-shadow:none; color:var(--ink); font-size:16px; font-weight:500; -webkit-appearance:none; appearance:none; }
    .nms .nms-find input::placeholder { color:var(--muted); opacity:.85; font-size:13.5px; font-weight:400; }
    .nms .nms-find input::-webkit-search-cancel-button { display:none; }
    .nms-clear { height:34px; padding:0 12px; border:0; border-radius:17px; background:var(--surface); color:var(--ink); font-size:12px; font-weight:700; }
    .nms-body { flex:1; min-height:0; padding:10px 14px calc(18px + env(safe-area-inset-bottom, 0px)); overflow-y:auto; overscroll-behavior:contain; }
    .nms-row { display:flex; align-items:center; gap:11px; width:100%; min-width:0; min-height:54px; margin-bottom:6px; padding:8px 14px 8px 10px; border:1.5px solid transparent; border-radius:17px; background:var(--surface); color:var(--ink); text-align:left; animation:nm-in .3s var(--ease) backwards; animation-delay:calc(var(--i, 0) * 20ms); transition:transform .15s; }
    .nms-row:active { transform:scale(.985); }
    .nms-row[aria-pressed="true"] { border-color:var(--blue); }
    .nms-row > .nm-in { flex:1; min-width:0; }
    .nms-row em { flex-shrink:0; font-size:13px; font-style:normal; font-weight:800; }
    .nms-row em small { margin-right:4px; font-size:11px; font-weight:500; color:var(--muted); }
    .nms-more { display:block; width:100%; height:42px; border:0; background:transparent; color:var(--accent); font-size:12.5px; font-weight:700; }
    .nms-none { padding:26px 18px !important; text-align:center; font-size:12.5px; line-height:1.5; color:var(--muted); }
    .nm-ghost { display:block; width:62%; height:13px; border-radius:7px; background:linear-gradient(100deg, var(--line) 35%, var(--surface) 50%, var(--line) 65%) 0 0 / 260% 100%; animation:nm-load 1.2s linear infinite !important; }

    /* Confirm */
    .nmd { position:fixed; inset:auto 0 0; width:100%; max-width:none; margin:0; padding:10px 18px calc(16px + env(safe-area-inset-bottom, 0px)); border:0; border-radius:26px 26px 0 0; background:var(--surface); color:var(--ink); }
    .nmd::before { content:""; display:block; width:44px; height:5px; margin:0 auto 14px; border-radius:5px; background:var(--line); }
    .nmd[open] { animation:nm-up .36s var(--ease); }
    @media (min-width:640px) { .nmd { inset:0; width:370px; height:max-content; margin:auto; padding:22px 20px 14px; border-radius:26px; } .nmd::before { display:none; } .nmd[open] { animation-name:nm-rise; } }
    .nmd-ico { display:grid; place-items:center; width:56px; height:56px; margin:0 auto 10px; border-radius:50%; background:var(--blue-t); color:var(--accent); }
    .nmd h2 { text-align:center; font-size:16.5px; font-weight:800; letter-spacing:-.025em; }
    .nmd > p { margin-top:4px; text-align:center; font-size:12.5px; line-height:1.5; color:var(--muted); }
    .nmd ol { display:grid; gap:10px; margin:14px 0 0; padding:0; list-style:none; counter-reset:n; }
    .nmd li { display:flex; gap:10px; font-size:12.5px; line-height:1.5; color:var(--muted); counter-increment:n; }
    .nmd li::before { content:counter(n); display:grid; place-items:center; width:21px; height:21px; flex-shrink:0; border-radius:50%; background:var(--peach); color:var(--accent); font-size:11px; font-weight:800; }
    .nmd li b { color:var(--ink); font-weight:700; }
    .nmd .nm-line, .nmd .nm-code { margin-top:14px; }
    .nmd.is-tall { max-height:calc(100vh - 20px); max-height:calc(100dvh - 20px); overflow-y:auto; overscroll-behavior:contain; }
    .nmd dl { margin:13px 0 0; padding:2px 14px; border-radius:16px; background:var(--bg); font-size:12.5px; }
    .nmd dl div { display:flex; justify-content:space-between; gap:16px; padding:9px 0; }
    .nmd dl div + div { border-top:1px solid var(--line); }
    .nmd dt { color:var(--muted); }
    .nmd dd { min-width:0; margin:0; font-weight:700; text-align:right; overflow-wrap:anywhere; }
    .nmd .nm-go { margin-top:14px; }
    .nmd-back { display:block; width:100%; height:44px; margin-top:3px; border:0; background:transparent; color:var(--muted); font-size:13px; font-weight:700; }

    .nm-toast { position:fixed; left:50%; bottom:calc(var(--tabbar) + env(safe-area-inset-bottom, 0px) + 14px); z-index:210; width:max-content; max-width:calc(100% - 32px); padding:12px 18px; border-radius:22px; background:#18181b; color:#fff; font-size:12.5px; font-weight:600; text-align:center; transform:translateX(-50%); box-shadow:0 0 0 1px rgba(255,255,255,.1), 0 18px 40px -12px rgba(0,0,0,.5); animation:nm-toast .3s var(--ease); }
    .nm-toast.is-error { background:var(--blue-2); }
    @media (min-width:1024px) { .nm-toast { bottom:26px; } }

    .nm button:focus-visible, .nm a:focus-visible, .nm summary:focus-visible, .nms button:focus-visible, .nmd button:focus-visible { outline:3px solid var(--accent); outline-offset:2px; }
    @media (max-width:359px) { .nm-card { padding:11px 10px 12px; } .nm-pops { margin:9px -10px 0; padding:2px 6px; } }

    @keyframes nm-rise  { from { opacity:0; transform:translateY(12px); } }
    @keyframes nm-in    { from { opacity:0; transform:translateY(-4px); } }
    @keyframes nm-up    { from { transform:translateY(100%); } }
    @keyframes nm-fade  { from { opacity:0; } }
    @keyframes nm-pop   { from { opacity:0; transform:scale(.9); } 60% { transform:scale(1.03); } }
    @keyframes nm-toast { from { opacity:0; transform:translate(-50%, 12px); } }
    @keyframes nm-load  { from { background-position:100% 0; } to { background-position:-60% 0; } }
    @media (prefers-reduced-motion: reduce) { .nm *, .nm-card, .nms, .nms *, .nmd, .nm-toast { animation:none !important; transition:none !important; } }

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

@include('partials.banners', ['class' => 'mb-4'])

<div class="nm">
    <a href="#my-numbers" class="nm-hist">{!! $line($phone, 15) !!}{{ __('My numbers') }}</a>

    <section class="tc">
        <svg class="app-bars" viewBox="0 0 120 100" aria-hidden="true"><rect x="0" y="58" width="24" height="60" rx="12"/><rect x="32" y="36" width="24" height="80" rx="12"/><rect x="64" y="10" width="24" height="110" rx="12"/><circle class="app-bars-dot" cx="108" cy="8" r="17"/></svg>
        <p class="tc-t">{{ __('Pick a service, get a number, receive your code.') }}</p>
        <button type="button" class="tc-f" id="nm-search" aria-haspopup="dialog">{!! $line('<circle cx="11" cy="11" r="6.500"/><path d="m16 16 4.500 4.500"/>', 18) !!}{{ __('Search all services') }}</button>
    </section>

    <section class="nm-card">
        <div class="nm-srv">
            <span>@if (str_starts_with($server['mode'], 'global')){!! $line('<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.500 2.700 3.800 5.700 3.800 9s-1.300 6.300-3.800 9c-2.500-2.700-3.800-5.700-3.800-9S9.500 5.700 12 3z"/>', 18) !!}@else<img src="https://flagcdn.com/w80/us.png" alt="" onerror="this.replaceWith('US')">@endif</span>
            <div><b>{{ $server['name'] }}</b><small>{{ str_starts_with($server['mode'], 'global') ? __('Pick any country') : __('United States numbers') }}</small></div>
            @if ($server['more'])<a href="{{ route('numbers.index') }}">{{ __('Change server') }}</a>@endif
        </div>

        <div class="nm-body">
            @if ($usaError)<p id="err-usa" class="nm-bad" hidden><span>{{ $usaError }}</span>@if ($server['more'])<a href="{{ route('numbers.index') }}">{{ __('Try another server') }}</a>@endif</p>@endif
            @if ($countryError)<p id="err-global" class="nm-bad" hidden><span>{{ $countryError }}</span>@if ($server['more'])<a href="{{ route('numbers.index') }}">{{ __('Try another server') }}</a>@endif</p>@endif

            <div id="country-step" hidden>
                <p class="nm-label" id="l-country">{{ __('Country') }}</p>
                <button type="button" class="nm-box" id="box-country" aria-labelledby="l-country in-country" aria-haspopup="dialog"><span class="nm-face" id="face-country"></span><span class="nm-in" id="in-country"></span>{!! $down !!}</button>
            </div>

            <div>
                <p class="nm-label" id="l-service">{{ __('Service') }} <small id="service-count"></small></p>
                <button type="button" class="nm-box" id="box-service" aria-labelledby="l-service in-service" aria-haspopup="dialog"><span class="nm-face" id="face-service"></span><span class="nm-in" id="in-service"></span>{!! $down !!}</button>
                <div class="nm-pops" role="group" aria-label="{{ __('Popular services') }}">
                    @foreach ($popular as $name)
                        <button type="button" class="nm-pop" data-popular="{{ $name }}" aria-pressed="false">{{ $name }}</button>
                    @endforeach
                </div>
            </div>

            <div>
                <p class="nm-label" id="l-price">{{ __('Price') }} <small id="price-count"></small></p>
                <button type="button" class="nm-box" id="box-price" aria-labelledby="l-price in-price" aria-haspopup="dialog" disabled><span class="nm-face">{!! $line('<path d="M4 12.500V5.500A1.500 1.500 0 0 1 5.500 4h7l7.500 7.500a1.500 1.500 0 0 1 0 2.100l-5.900 5.900a1.500 1.500 0 0 1-2.100 0z"/><path d="M8.500 8.500v.1"/>', 17) !!}</span><span class="nm-in nm-num" id="in-price"></span>{!! $down !!}</button>
            </div>

            <div class="nm-bad" id="buy-error" role="alert" hidden>
                <span id="buy-error-text"></span>
                <a id="buy-error-action" href="{{ Route::has('wallet.index') ? route('wallet.index') : '#' }}" hidden>{{ __('Add funds') }}</a>
                <button type="button" id="buy-error-reload" hidden>{{ __('Reload') }}</button>
            </div>

            <div>
                <p class="nm-label">{{ __('Charge') }}</p>
                <div class="nm-charge"><b class="nm-num" id="total"></b><small>{{ __('Wallet:') }} <span class="nm-num" data-wallet-balance>{{ $wallet }}</span></small></div>
            </div>
            <button type="button" class="nm-go" id="buy" disabled><span id="buy-label"></span></button>
            <p class="nm-rule">{{ __('No code? Cancel and get a full refund.') }}</p>
        </div>
    </section>

    <div class="nm-side" id="my-numbers">
        <section>
            <div class="nm-h"><h2>{{ __('My numbers') }}</h2><span id="orders-count"></span></div>
            <div id="orders-empty" class="nm-none"><span class="nm-face">{!! $line($phone, 18) !!}</span>{{ __('Your number and its code will show up here.') }}</div>
            <div id="orders-stack" class="nm-stack" hidden></div>
        </section>

        <section id="history" hidden>
            <div class="nm-h"><h2>{{ __('Number history') }}</h2><span id="history-count"></span></div>
            <div class="nm-past" id="history-list"></div>
        </section>
        <a id="orders-more" class="nm-more" hidden href="{{ Route::has('orders.index') ? route('orders.index') : '#' }}"><span id="orders-more-text"></span></a>

        <details class="nm-how">
            <summary><span class="nm-face">?</span><span>{{ __('How it works') }}</span>{!! $down !!}</summary>
            @if ($tutorial)
                <iframe src="{{ $tutorial }}" title="{{ __('How it works') }}" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; clipboard-write; encrypted-media; picture-in-picture" allowfullscreen></iframe>
            @endif
            <ol>
                @if ($server['more'])<li>{{ __('Choose a server. If a service is not on one, try another.') }}</li>@endif
                @if (str_starts_with($server['mode'], 'global'))<li>{{ __('Choose the country.') }}</li>@endif
                <li>{{ __('Choose the app you need the code for.') }}</li>
                <li>{{ __('Pick a price and buy the number.') }}</li>
                <li>{{ __('Type the number in the app and ask for the code. It shows under My numbers.') }}</li>
                <li>{{ __('Log in straight away, then set your own PIN and email in the app.') }}</li>
                <li>{{ __('No code? Wait for the timer, then cancel for a full refund.') }}</li>
            </ol>
        </details>
    </div>
</div>

<dialog class="nms" id="sheet" aria-labelledby="sheet-title">
    <div class="nms-head">
        <div class="nms-title"><h2 id="sheet-title" tabindex="-1" autofocus></h2><button type="button" class="nms-x" id="sheet-x" aria-label="{{ __('Close') }}">{!! $line('<path d="M6 6l12 12M18 6 6 18"/>', 16) !!}</button></div>
        <div class="nms-find" id="sheet-find">
            {!! $line('<circle cx="11" cy="11" r="6.500"/><path d="m16 16 4.500 4.500"/>', 18) !!}
            <input id="sheet-q" type="search" autocomplete="off" autocapitalize="none" autocorrect="off" spellcheck="false" enterkeyhint="search" aria-label="{{ __('Search') }}">
            <button type="button" class="nms-clear" id="sheet-clear" hidden>{{ __('Clear') }}</button>
        </div>
    </div>
    <div class="nms-body" id="sheet-body"></div>
</dialog>

<dialog class="nmd" id="confirm-buy" aria-labelledby="cb-title">
    <div class="nmd-ico">{!! $line($phone, 26) !!}</div>
    <h2 id="cb-title">{{ __('Check before you pay') }}</h2>
    <p>{{ __('This number gets one code. Be ready to log in as soon as you pay. No code? Cancel for a full refund.') }}</p>
    <dl>
        <div><dt>{{ __('Service') }}</dt><dd id="cb-service"></dd></div>
        <div><dt>{{ __('Country') }}</dt><dd id="cb-pool"></dd></div>
        <div><dt>{{ __('Total') }}</dt><dd class="nm-num" id="cb-price"></dd></div>
    </dl>
    <button type="button" class="nm-go" id="cb-confirm"></button>
    <button type="button" class="nmd-back" id="cb-back">{{ __('Go back') }}</button>
</dialog>

<dialog class="nmd is-tall" id="rules" aria-labelledby="ru-title">
    <h2 id="ru-title" tabindex="-1" autofocus>{{ __('Log in now') }}</h2>
    <p id="ru-lead"></p>
    <div class="nm-line" id="ru-line"><span class="nm-mono" id="ru-num"></span></div>
    <div class="nm-code" id="ru-codebox" role="status" hidden><p>{{ __('Your code') }}</p><div class="nm-line" id="ru-codeline" style="margin:4px 0 0;padding:0;background:transparent"><span class="nm-mono" id="ru-code"></span></div></div>
    <ol>
        <li><span><b>{{ __('Use it straight away.') }}</b> {{ __('It works for a short time only. Do not keep it for later.') }}</span></li>
        <li><span><b>{{ __('Type the code as soon as it shows.') }}</b> {{ in_array($server['mode'], ['usa3', 'global2'], true) ? __('A second code may not come.') : __('This number gets one code. It will not get another.') }}</span></li>
        <li><span><b>{{ __('Set your own PIN and email in the app.') }}</b> {{ __('Do it right after you log in, so you can get back in without this number.') }}</span></li>
        <li><span><b>{{ __('Do not log out.') }}</b> {{ in_array($server['mode'], ['usa3', 'global2'], true) ? __('The app may ask for a new code, and this number may not get it.') : __('The app may ask for a new code, and this number cannot get it.') }}</span></li>
        <li><span><b>{{ __('Do not use it for your bank or main account.') }}</b> {{ __('The number is not yours to keep.') }}</span></li>
    </ol>
    <button type="button" class="nm-go" id="ru-ok">{{ __('I understand') }}</button>
</dialog>

<dialog class="nmd" id="again" aria-labelledby="ag-title">
    <div class="nmd-ico">{!! $line('<path d="M20 11.500A8 8 0 1 0 18 17"/><path d="M20.500 5.500v6h-6"/>', 26) !!}</div>
    <h2 id="ag-title">{{ __('Get another code?') }}</h2>
    <p id="ag-how">{{ __('First ask for a new code in the app. Then we wait for it on the same number.') }}</p>
    <dl>
        <div><dt>{{ __('Number') }}</dt><dd class="nm-num" id="ag-num"></dd></div>
        <div><dt>{{ __('Total') }}</dt><dd class="nm-num" id="ag-price"></dd></div>
    </dl>
    <button type="button" class="nm-go" id="ag-ok"></button>
    <button type="button" class="nmd-back" id="ag-x">{{ __('Go back') }}</button>
</dialog>

<div id="toast" class="nm-toast" role="status" aria-live="polite" hidden></div>
<template id="search-ico">{!! $line('<circle cx="11" cy="11" r="6.500"/><path d="m16 16 4.500 4.500"/>', 16) !!}</template>
<template id="globe-ico">{!! $line('<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.500 2.700 3.800 5.700 3.800 9s-1.300 6.300-3.800 9c-2.500-2.700-3.800-5.700-3.800-9S9.500 5.700 12 3z"/>', 17) !!}</template>
@endsection

@push('scripts')
@php
    $nmData = [
        'tab' => $tab, 'mode' => $server['mode'], 'slug' => $server['slug'], 'server' => $server['name'], 'pollUsa' => $pollUsa, 'pollGlobal' => $pollGlobal, 'cancelLock' => $cancelLock,
        'countries' => $countries, 'usaServices' => $usaServices, 'orders' => $orders, 'history' => $history, 'logos' => $logos,
        'zero' => config('services.numbers.currency.symbol', '₦') . '0',
        'routes' => [
            'globalServices' => url('/numbers/services'), 'globalPrices' => route('numbers.prices'),
            'purchase' => route('numbers.store'), 'order' => url('/numbers/order'), 'again' => Route::has('numbers.resend'),
        ],
    ];
@endphp
<script>window.NUMBERS = {{ \Illuminate\Support\Js::from($nmData) }};</script>
@verbatim
<script>
(function () {
    const cfg  = window.NUMBERS;
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const $    = (id) => document.getElementById(id);
    const show = (node, on) => { if (node) node.hidden = !on; };
    const n    = (v) => Number(v).toLocaleString();
    const sheet = $('sheet'), modal = $('confirm-buy');

    const rules = $('rules');
    let rulesFor = null;   // the order the rules are open for

    document.body.append(sheet, modal, rules, $('toast'));   // above the bottom nav on iPhones

    function el(tag, cls, text) {
        const node = document.createElement(tag);
        if (cls) node.className = cls;
        if (text != null) node.textContent = text;
        return node;
    }

    /* ═══════════════ Network ═══════════════ */

    async function api(url, options = {}) {
        const res = await fetch(url, {
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
            },
            ...options,
        });

        let body = {};
        try { body = await res.json(); } catch (e) { /* empty or HTML body */ }

        const ok = res.ok && body.success !== false;

        if (!ok) {
            console.error('API', res.status, url, body);
            const framework = !body.message ||
                /^too many attempts/i.test(body.message) ||
                /^unauthenticated/i.test(body.message);

            if (framework) {
                body.message = ({
                    401: 'Please sign in again.',
                    403: 'You do not have access to that.',
                    419: 'Your session expired. Reload the page and try again.',
                    429: 'Going a bit fast — wait a few seconds and try again.',
                    500: 'Something broke on our side. Try again in a moment.',
                    503: 'This service is temporarily unavailable. Please try again shortly.',
                })[res.status] || ('Request failed (HTTP ' + res.status + ').');
            }
        }

        return { ok, status: res.status, body };
    }

    window.addEventListener('unhandledrejection', (e) => {
        console.error('Unhandled', e.reason);
        toast('Something went wrong — please try again', 'error');
    });

    let toastTimer;
    function toast(message, tone = 'ok') {
        const t = $('toast'), home = rules.open ? rules : document.body;
        if (t.parentNode !== home) home.append(t);   // an open popup would cover it
        t.textContent = message;
        t.className = 'nm-toast' + (tone === 'error' ? ' is-error' : '');
        show(t, true);
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => show(t, false), 3600);
    }

    function setBalance(money) {
        if (!money) return;
        document.querySelectorAll('#wallet-balance, [data-wallet-balance]').forEach((node) => { node.textContent = money.formatted; });
    }

    /* ═══════════════ Pictures ═══════════════ */

    function flag(iso, name) {
        const box = el('span', 'nm-face');
        if (!iso) { box.textContent = (name || '?').slice(0, 2).toUpperCase(); return box; }
        const img = document.createElement('img');
        img.src = 'https://flagcdn.com/w80/' + iso + '.png'; img.alt = ''; img.loading = 'lazy';
        img.onerror = () => { box.textContent = (name || '?').slice(0, 2).toUpperCase(); };
        box.append(img);
        return box;
    }

    // Our own logos first, then the icon library, then a letter.
    const noIcon = {};
    function face(name) {
        const box = el('span', 'nm-face'), words = (name || '').toLowerCase().split(/[^a-z0-9]+/).filter(Boolean);
        const key = words[0] === 'x' ? 'twitter' : words.find((w) => Object.prototype.hasOwnProperty.call(cfg.logos, w));
        const letter = (name || '?').slice(0, 1).toUpperCase();
        if (key && cfg.logos[key]) {
            const [back, front, path] = cfg.logos[key], ns = 'http://www.w3.org/2000/svg', svg = document.createElementNS(ns, 'svg'), p = document.createElementNS(ns, 'path');
            svg.setAttribute('viewBox', '0 0 24 24'); svg.setAttribute('aria-hidden', 'true'); svg.setAttribute('fill', 'currentColor');
            ['width', 'height'].forEach((d) => svg.style.setProperty(d, '52%', 'important'));
            p.setAttribute('d', path); svg.append(p); box.append(svg);
            box.classList.add('has-logo'); box.style.background = back; box.style.color = front;
            return box;
        }
        const slug = words[0] || '';
        if (slug.length < 2 || noIcon[slug]) { box.textContent = letter; return box; }
        const img = document.createElement('img');
        img.className = 'is-ico'; img.alt = ''; img.loading = 'lazy';
        img.onerror = () => { noIcon[slug] = true; box.textContent = letter; };
        img.src = 'https://cdn.simpleicons.org/' + slug;
        box.append(img);
        return box;
    }

    /* ═══════════════ State ═══════════════ */

    let source = cfg.tab, country = null, service = null, options = [], pick = null;
    let globalList = [], buying = false, unsure = false, loads = 0, asks = 0;

    // The USA pool lists a service once per price. Group them: the prices become the choices.
    const groups = new Map();
    (cfg.usaServices || []).forEach((s) => { const k = (s.name || '').trim(); if (!groups.has(k)) groups.set(k, []); groups.get(k).push(s); });
    const usaList = Array.from(groups, ([name, entries]) => { entries.sort((a, b) => a.price.amount - b.price.amount); return { name, entries, price: entries[0].price }; });
    const list = () => (source === 'usa' ? usaList : globalList);

    /* ═══════════════ The three boxes ═══════════════ */

    function fill(id, title, sub, empty, tag) {
        const node = $('in-' + id), b = el('b', null, title);
        if (tag) b.append(el('span', 'nm-tag', tag));
        node.replaceChildren(b); if (sub) node.append(el('small', null, sub));
        node.classList.toggle('is-empty', !!empty);
    }
    function setFace(id, node) { node.id = 'face-' + id; $('face-' + id).replaceWith(node); }
    function plain(tpl) { const f = el('span', 'nm-face'); f.append(document.importNode($(tpl).content, true)); return f; }
    function flash(id) { const b = $('box-' + id); b.classList.remove('is-new'); void b.offsetWidth; b.classList.add('is-new'); }
    function loading(id) { $('in-' + id).replaceChildren(el('span', 'nm-ghost')); $('in-' + id).classList.remove('is-empty'); }

    function stock(o) { return o.available != null ? n(o.available) + ' in stock' : 'Ready to use'; }

    function draw() {
        $('total').textContent = pick ? pick.price.formatted : cfg.zero;
        const buy = $('buy');
        buy.disabled = !pick || buying || unsure;
        $('buy-label').textContent = buying ? 'Buying…' : pick ? 'Buy number' : source === 'global' && !country ? 'Choose a country' : !service ? 'Choose a service' : 'Choose a price';
        // A soft ring shows the next box to tap.
        const next = source === 'global' && !country ? 'country' : !service ? 'service' : null;
        ['country', 'service'].forEach((k) => $('box-' + k).classList.toggle('is-next', k === next && !$('box-' + k).disabled));
        document.querySelectorAll('.nm-pop').forEach((p) => p.setAttribute('aria-pressed', service && sameName(service.name, p.dataset.popular) ? 'true' : 'false'));
    }
    function sameName(a, b) { a = a.toLowerCase(); b = b.toLowerCase(); return a === b || a.startsWith(b + ' '); }

    function clearService() {
        service = null; asks++;
        setFace('service', plain('search-ico'));
        const count = list().length;
        fill('service', count ? 'Choose a service' : source === 'global' && !country ? 'Choose a country first' : 'No services right now', null, true);
        $('service-count').textContent = count ? n(count) + ' available' : '';
        $('box-service').disabled = !count;
        clearPrice();
    }
    function clearPrice(message) {
        options = []; pick = null;
        fill('price', message || 'Choose a service first', null, true);
        $('box-price').disabled = true; $('price-count').textContent = '';
        draw();
    }
    function setPrice(o) {
        pick = o;
        fill('price', o.price.formatted, stock(o), false, options.length > 1 && o === options[0] ? 'Lowest' : null);
        flash('price'); draw();
    }
    function setOptions(rows) {
        options = rows;
        if (!rows.length) return clearPrice('No prices right now');
        $('box-price').disabled = rows.length < 2;
        $('price-count').textContent = rows.length > 1 ? n(rows.length) + ' options' : '';
        setPrice(rows[0]);
    }

    function setTab(name) {
        source = name; country = null; globalList = []; loads++;
        show($('country-step'), name === 'global');
        ['usa', 'global'].forEach((k) => { if ($('err-' + k)) show($('err-' + k), name === k); });
        setFace('country', plain('globe-ico')); fill('country', 'Choose a country', n((cfg.countries || []).length) + ' countries', true);
        $('box-country').disabled = !(cfg.countries || []).length;
        error(''); clearService();
    }

    async function setCountry(c) {
        const mine = ++loads;
        country = c; globalList = []; error('');
        setFace('country', flag(c.iso, c.name)); fill('country', c.name); flash('country');
        clearService(); loading('service');
        let res = null;
        try { res = await api(cfg.routes.globalServices + '/' + encodeURIComponent(c.id) + '?server=' + encodeURIComponent(cfg.slug)); } catch (e) { console.error('services', e); }
        if (mine !== loads) return;   // they already chose another country
        if (!res || !res.ok) { clearService(); fill('service', 'Could not load services', null, true); return error(res ? res.body.message : 'Could not reach the server. Check your connection.'); }
        globalList = res.body.data || [];
        clearService();
    }

    function setService(s) {
        service = s; error('');
        setFace('service', face(s.name)); fill('service', s.name); flash('service');
        if (source === 'usa') return setOptions(s.entries.map((e) => ({ code: e.code, price: e.price, available: e.available })));
        loadPrices();
    }

    async function loadPrices(keepError) {
        const mine = ++asks;
        clearPrice(); loading('price'); $('buy-label').textContent = 'Getting prices…';
        let res = null;
        try { res = await api(cfg.routes.globalPrices, { method: 'POST', body: JSON.stringify({ country: Number(country.id), service: service.code, server: cfg.slug }) }); } catch (e) { console.error('prices', e); }
        if (mine !== asks) return;
        if (!res || !res.ok) { clearPrice('No prices right now'); if (!keepError) error(res ? res.body.message : 'Could not reach the server. Check your connection.'); return; }
        setOptions(res.body.data || []);
    }

    function error(message, action) {
        $('buy-error-text').textContent = message || '';
        show($('buy-error'), !!message);
        show($('buy-error-action'), action === 'funds'); show($('buy-error-reload'), action === 'reload');
    }

    /* ═══════════════ Slide-up list ═══════════════ */

    const q = $('sheet-q'), body = $('sheet-body');
    let make = null, all = [];

    function openSheet(title, rows, rowFor, placeholder) {
        all = rows; make = rowFor; q.value = '';
        $('sheet-title').textContent = title;
        show($('sheet-find'), !!placeholder); q.placeholder = placeholder || '';
        sheet.classList.toggle('is-short', !placeholder);
        find(); sheet.showModal(); body.scrollTop = 0;
    }
    function find() {
        const w = q.value.trim().toLowerCase(), starts = [], has = [];
        show($('sheet-clear'), !!q.value);
        all.forEach((r) => { const name = (r.name || '').toLowerCase(); if (!w || name.startsWith(w)) starts.push(r); else if (name.includes(w)) has.push(r); });
        const rows = starts.concat(has);
        body.replaceChildren(); more(rows, 0);
        if (!rows.length) body.append(el('p', 'nms-none', 'Nothing matches "' + q.value.trim() + '".'));
        body.scrollTop = 0;
    }
    function more(rows, from) {
        body.append(...rows.slice(from, from + 60).map((r, i) => { const b = make(r); b.style.setProperty('--i', Math.min(i, 10)); return b; }));
        if (rows.length > from + 60) {
            const b = el('button', 'nms-more', 'Show more'); b.type = 'button';
            b.addEventListener('click', () => { b.remove(); more(rows, from + 60); }); body.append(b);
        }
    }
    function row(pic, title, sub, end, on, act, tag) {
        const b = el('button', 'nms-row'), text = el('span', 'nm-in'), t = el('b', null, title);
        b.type = 'button'; b.setAttribute('aria-pressed', on ? 'true' : 'false');
        if (tag) t.append(el('span', 'nm-tag', tag));
        text.append(t); if (sub) text.append(el('small', null, sub));
        b.append(pic, text); if (end) b.append(end);
        b.addEventListener('click', () => { sheet.close(); act(); });
        return b;
    }

    $('box-country').addEventListener('click', openCountries);
    function openCountries() {
        openSheet('Country', cfg.countries || [], (c) => row(flag(c.iso, c.name), c.name, null, null, country === c, () => setCountry(c)), 'Search countries');
    }
    // The search in the top card opens the services, or the countries when none is chosen yet
    $('nm-search').addEventListener('click', () => { const s = $('box-service'); (s.disabled ? $('box-country') : s).click(); });
    $('box-service').addEventListener('click', () => {
        openSheet(source === 'global' ? country.name : cfg.server, list(), (s) => {
            let end = null;
            if (s.price) { end = el('em', 'nm-num'); if (s.entries && s.entries.length > 1) end.append(el('small', null, 'from ')); end.append(s.price.formatted); }
            return row(face(s.name), s.name, null, end, service === s, () => setService(s));
        }, 'Search services');
    });
    $('box-price').addEventListener('click', () => {
        openSheet('Price', options, (o) => row(el('span', 'nm-face nm-num', String(options.indexOf(o) + 1)), o.price.formatted, stock(o), null, pick === o, () => { error(''); setPrice(o); }, o === options[0] ? 'Lowest' : null));
        body.append(el('p', 'nm-rule nms-none', 'Higher prices usually come from fresher numbers.'));
    });
    $('sheet-x').addEventListener('click', () => sheet.close());
    sheet.addEventListener('click', (e) => { if (e.target === sheet) sheet.close(); });
    $('sheet-clear').addEventListener('click', () => { q.value = ''; q.focus(); find(); });
    q.addEventListener('input', find);
    q.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); q.blur(); } });

    document.querySelectorAll('.nm-pop').forEach((chip) => {
        chip.prepend(face(chip.dataset.popular));
        chip.addEventListener('click', () => {
            if (buying) return;
            if (source === 'global' && !country) { toast('Choose a country first'); return openCountries(); }
            const want = chip.dataset.popular.toLowerCase(), rows = list();
            if (!rows.length) return toast('Services are still loading. One moment.', 'error');
            const hit = rows.find((s) => s.name.toLowerCase() === want) || rows.find((s) => s.name.toLowerCase().startsWith(want)) || rows.find((s) => s.name.toLowerCase().includes(want));
            if (!hit) return toast(chip.dataset.popular + ' is not available here right now', 'error');
            setService(hit);
        });
    });
    setTab(cfg.tab);

    /* ═══════════════ My numbers ═══════════════
       Every number bought stays on screen with its own timer. */

    const stack = $('orders-stack'), oEmpty = $('orders-empty'), oCount = $('orders-count');
    const orders = new Map();
    const VISIBLE = 3;

    function waiting() {
        let w = 0;
        orders.forEach((o) => { if (o.data.status === 'Waiting') w++; });
        return w;
    }

    function syncPanel() {
        show(oEmpty, orders.size === 0);
        show(stack, orders.size > 0);

        const w = waiting();
        oCount.textContent = w ? w + ' waiting' : '';

        let hidden = 0;
        Array.from(stack.children).forEach((card, i) => {
            const over = i >= VISIBLE;
            card.hidden = over;
            if (over) hidden++;
        });

        show($('orders-more'), orders.size > 0 || (cfg.history || []).length > 0);
        $('orders-more-text').textContent = hidden ? hidden + ' more. View all' : 'View all orders';
    }

    function copyButton(read, aria) {
        const b = el('button', 'nm-copy');
        b.type = 'button';
        b.setAttribute('aria-label', aria);
        b.innerHTML = '<svg width="15" height="15" style="width:15px !important;height:15px !important" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2.5"/><path d="M5 15H4.5A1.5 1.5 0 0 1 3 13.5v-9A1.5 1.5 0 0 1 4.5 3h9A1.5 1.5 0 0 1 15 4.5V5"/></svg>';
        b.addEventListener('click', async () => {
            const text = read().trim();
            if (!text || text === '—') return;
            try { await navigator.clipboard.writeText(text); toast('Copied'); }
            catch (e) { toast('Could not copy', 'error'); }
        });
        return b;
    }

    function buildCard(d) {
        const card = el('article', 'nm-order');

        const head = el('div', 'nm-ohead');
        const who = el('div', 'nm-owho');
        const fslot = el('span');
        const title = el('span');
        who.append(fslot, title);
        const status = el('span', 'nm-badge');
        head.append(who, status);

        const numBox = el('div', 'nm-line');
        const num = el('span', 'nm-mono', d.number || '—');
        numBox.append(num, copyButton(() => num.textContent, 'Copy number'));

        const codeBox = el('div', 'nm-code');
        codeBox.hidden = true;
        const codeRow = el('div', 'nm-line');
        codeRow.style.cssText = 'margin:4px 0 0;padding:0;background:transparent';
        const code = el('span', 'nm-mono');
        codeRow.append(code, copyButton(() => code.textContent, 'Copy code'));
        codeBox.append(el('p', null, 'Your code'), codeRow);

        const meta = el('div', 'nm-meta');
        const ref = el('span', null, d.ref);
        const paid = el('span', null, d.charged ? d.charged.formatted : '—');
        meta.append(ref, paid);

        const now = el('div', 'nm-now');
        const nowHead = el('b');
        const nowText = el('span');
        now.append(nowHead, nowText);

        const cancel = el('button', 'nm-cancel');
        cancel.type = 'button';
        cancel.addEventListener('click', () => (canAsk(d) ? askAgain(d, cancel) : cancelOrder(d.ref)));

        const note = el('p', 'nm-onote');

        card.append(head, numBox, codeBox, now, meta, cancel, note);
        return { card, fslot, title, status, num, codeBox, code, now, nowHead, nowText, paid, cancel, note };
    }

    /* Only All countries 2 and USA Server 3 can ask the same number for one more code */
    const canAsk = (d) => cfg.routes.again && (d.mode === 'global2' || d.mode === 'usa3') && d.status === 'Completed' && !!d.code;

    function paint(entry) {
        const d = entry.data, nd = entry.nodes;

        nd.title.textContent = (d.service || '') + (d.country ? ' · ' + d.country : '');
        nd.num.textContent = d.number || '—';
        nd.paid.textContent = d.charged ? d.charged.formatted : '—';

        if (!nd.fslot.firstChild) {
            nd.fslot.replaceChildren(face(d.service));
        }

        const tone = { Waiting: 'waiting', Completed: 'completed', Cancelled: 'cancelled' }[d.status] || 'waiting';
        nd.status.className = 'nm-badge ' + tone;
        nd.status.textContent = d.status;

        if (d.code) {
            nd.code.textContent = d.code;
            nd.codeBox.hidden = false;
        }

        // The login rule stays on the card: while waiting, and for an hour after the code.
        const fresh = d.status === 'Completed' && !!d.code && Date.now() / 1000 - d.bought_at < 3600;
        nd.now.hidden = d.status !== 'Waiting' && !fresh;
        nd.nowHead.textContent = fresh ? 'Type the code and log in now' : 'Log in now, do not wait';
        nd.nowText.textContent = fresh
            ? 'Then set your own PIN and email in the app, and do not log out. ' + (canAsk(d) ? 'A second code may not come.' : 'This number will not get another code.')
            : 'Type this number in ' + (d.service || 'the app') + ' and ask for the code. It works for a short time only.';
        // An old number that is being switched on for another code
        if (d.status === 'Waiting' && d.wake && d.wake > Date.now() / 1000) {
            nd.nowHead.textContent = 'The number is waking up';
            nd.nowText.textContent = 'It is ready by ' + new Date(d.wake * 1000).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }) + '. Ask for the new code in ' + (d.service || 'the app') + ' only after that.';
        }
        if (rulesFor === d.ref) paintRules(d);

        nd.cancel.classList.remove('is-claim');

        // A cancel is in flight: the button stays locked no matter what the
        // once-a-second repaint thinks. This is what stops a double cancel.
        if (entry.busy) {
            nd.cancel.disabled = true;
            nd.cancel.textContent = 'Cancelling…';
            nd.note.textContent = 'Please wait — do not refresh.';
            return;
        }

        if (d.status === 'Completed') {
            const waits = Array.from(orders.values()).some((o) => o.data.status === 'Waiting' && o.data.number === d.number);
            nd.cancel.disabled = !canAsk(d) || waits || entry.asking;
            nd.cancel.textContent = entry.asking ? 'Checking…' : canAsk(d) && !waits ? 'Get another code' : 'Code received';
            nd.note.textContent = '';
        } else if (d.status === 'Cancelled') {
            if (d.refunded) {
                nd.cancel.disabled = true;
                nd.cancel.textContent = 'Refunded';
                nd.note.textContent = 'This number was cancelled and your refund was credited.';
            } else {
                nd.cancel.disabled = false;
                nd.cancel.classList.add('is-claim');
                nd.cancel.textContent = 'Claim refund';
                nd.note.textContent = 'This number was cancelled by the network. Claim your refund.';
            }
        } else {
            const left = cfg.cancelLock - Math.floor(Date.now() / 1000 - d.bought_at);
            nd.cancel.disabled = left > 0;
            nd.cancel.textContent = left > 0 ? 'Cancel in ' + left + 's' : 'Cancel and refund';
            nd.note.textContent = left > 0 ? '' : 'No code yet? Cancel for a full refund.';
        }
    }

    /* One more code on the same number: first the price, then a clear yes */
    let agreed = null;
    async function askAgain(d, button) {
        const entry = orders.get(d.ref); if ((entry && entry.asking) || button.disabled) return;
        const text = button.textContent, lock = (on) => { if (entry) { entry.asking = on; paint(entry); } else { button.disabled = on; button.textContent = on ? 'Checking…' : text; } };
        const go = async (expect) => {
            lock(true); let res = null;
            try { res = await api(cfg.routes.order + '/' + encodeURIComponent(d.ref) + '/resend', { method: 'POST', body: JSON.stringify(expect === undefined ? {} : { expect }) }); } catch (e) { console.error('resend', e); }
            lock(false);
            if (!res || !res.ok) { toast(res ? res.body.message || 'Could not ask for a new code' : 'No answer. Reload and check My numbers before you try again.', 'error'); return null; }
            return res.body.data;
        };
        const offer = await go(); if (!offer || !offer.ask) return;
        $('ag-how').textContent = d.mode === 'usa3' ? 'We switch the number on first. Its card tells you when to ask for the new code in the app.' : 'First ask for a new code in the app. Then we wait for it on the same number.';
        $('ag-num').textContent = d.number || '—';
        $('ag-price').textContent = offer.free ? 'Free' : offer.price.formatted;
        $('ag-ok').textContent = offer.free ? 'Wait for a new code' : 'Pay ' + offer.price.formatted;
        agreed = async () => {
            const o = await go(offer.price.amount); if (!o || !o.ref) return;
            upsert(o); setBalance(o.balance); orders.forEach(paint); toast('Waiting for the new code');
            $('my-numbers').scrollIntoView({ behavior: 'smooth', block: 'start' });
        };
        $('again').showModal();
    }
    $('ag-ok').addEventListener('click', () => { const act = agreed; agreed = null; $('again').close(); if (act) act(); });
    $('ag-x').addEventListener('click', () => $('again').close());
    $('again').addEventListener('click', (e) => { if (e.target === $('again')) $('again').close(); });

    /* The rules open once, right after a number is bought. If the code comes while they are open, it shows there too. */
    function paintRules(d) {
        const app = d.service || 'the app';
        $('ru-num').textContent = d.number || '—';
        $('ru-code').textContent = d.code || '';
        show($('ru-codebox'), !!d.code);
        $('ru-lead').textContent = d.code ? 'Your code is here. Type it in ' + app + ' now.'
            : d.status === 'Cancelled' ? 'This number was cancelled. Close this to see your refund.'
            : 'Your number is ready. Type it in ' + app + ' and ask for the code.';
    }

    function openRules(d) {
        rulesFor = d.ref;
        paintRules(d);
        if (!rules.open) rules.showModal();
        rules.scrollTop = 0;
    }

    $('ru-line').append(copyButton(() => $('ru-num').textContent, 'Copy number'));
    $('ru-codeline').append(copyButton(() => $('ru-code').textContent, 'Copy code'));
    $('ru-ok').addEventListener('click', () => rules.close());
    rules.addEventListener('close', () => {
        rulesFor = null;
        if (window.innerWidth < 1024) $('my-numbers').scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    function upsert(d) {
        let entry = orders.get(d.ref);
        if (entry) {
            entry.data = Object.assign(entry.data, d);
        } else {
            entry = { data: d, nodes: buildCard(d), nextPoll: 0, busy: false };
            orders.set(d.ref, entry);
            stack.prepend(entry.nodes.card);
        }
        paint(entry);
        syncPanel();
        return entry;
    }

    (cfg.orders || []).slice().reverse().forEach(upsert);
    syncPanel();

    /* ═══════════════ Number history ═══════════════
       Every number bought before, without the ones already shown as cards above. */
    (function () {
        const past = (cfg.history || []).filter((h) => !orders.has(h.ref)), list = $('history-list'), STEP = 5;
        let shown = 0;
        if (!past.length) return;

        function detail(h) {
            const box = el('div', 'nm-hd');
            if (h.code) {
                const c = el('div', 'nm-code'), row = el('div', 'nm-line');
                row.style.cssText = 'margin:4px 0 0;padding:0';
                row.append(el('span', 'nm-mono', h.code), copyButton(() => h.code, 'Copy code'));
                c.append(el('p', null, 'Your code'), row); box.append(c);
            }
            if (h.number) { const row = el('div', 'nm-line'); row.append(el('span', 'nm-mono', h.number), copyButton(() => h.number, 'Copy number')); box.append(row); }
            const meta = el('div', 'nm-meta'); meta.append(el('span', null, h.ref), el('span', null, h.day + ', ' + h.time)); box.append(meta);
            if (h.again && cfg.routes.again) { const b = el('button', 'nm-cancel', 'Get another code'); b.type = 'button'; b.addEventListener('click', () => askAgain(h, b)); box.append(b); }
            // Something is still to be done for this one: the Orders page has the button.
            const url = $('orders-more').getAttribute('href');
            if ((h.owed || h.tone === 'waiting') && url !== '#') { const a = el('a', 'nm-more', h.owed ? 'Check refund in Orders' : 'Open in Orders'); a.href = url; box.append(a); }
            return box;
        }

        function more() {
            const old = list.querySelector('.nm-hmore'); if (old) old.remove();
            past.slice(shown, shown + (shown ? 2 * STEP : STEP)).forEach((h) => {
                const d = el('details'), s = el('summary'), who = el('span', 'nm-hw'), right = el('span', 'nm-hr');
                who.append(el('b', null, h.service + (h.country ? ' · ' + h.country : '')), el('small', null, h.day + ' · ' + (h.number || h.time)));
                right.append(el('span', null, h.paid), el('span', 'nm-badge ' + h.tone, h.label));
                s.append(face(h.service), who, right); d.append(s);
                d.addEventListener('toggle', () => { if (d.open && d.children.length === 1) d.append(detail(h)); });
                list.append(d);
            });
            shown = Math.min(past.length, shown + (shown ? 2 * STEP : STEP));
            if (shown < past.length) { const b = el('button', 'nm-hmore', 'Show more'); b.type = 'button'; b.addEventListener('click', more); list.append(b); }
        }

        $('history-count').textContent = past.length === 1 ? '1 number' : past.length > 99 ? 'Last 100' : past.length + ' numbers';
        show($('history'), true);
        more();
    })();

    let sweeping = false;

    function gap(mode) {
        const base = (mode === 'usa' ? cfg.pollUsa : mode === 'usa2' || mode === 'usa3' || mode === 'global2' ? 5 : cfg.pollGlobal) * 1000;
        return Math.max(base, waiting() * 1300);
    }

    setInterval(async () => {
        if (sweeping) return;
        sweeping = true;
        try {
            const now = Date.now();
            for (const [ref, entry] of orders) {
                if (entry.busy || entry.data.status !== 'Waiting' || now < entry.nextPoll) {
                    paint(entry);
                    continue;
                }
                entry.nextPoll = now + gap(entry.data.mode);
                await pollOne(ref);
            }
        } finally {
            sweeping = false;
        }
    }, 1000);

    async function pollOne(ref) {
        const entry = orders.get(ref);
        if (!entry) return;

        const { ok, body } = await api(cfg.routes.order + '/' + encodeURIComponent(ref));
        if (!ok || entry.busy) return;

        const d = body.data || {};
        const had = entry.data.code;

        entry.data.status = d.status || entry.data.status;
        entry.data.code = d.code || entry.data.code;
        entry.data.number = d.number || entry.data.number;
        if (d.refunded) entry.data.refunded = true;

        paint(entry);
        syncPanel();

        if (d.code && !had && rulesFor !== ref) toast('Code for ' + (entry.data.service || ref) + ': ' + d.code);
    }

    async function cancelOrder(ref) {
        const entry = orders.get(ref);
        // Second click while the first is running: ignored outright.
        if (!entry || entry.busy) return;

        entry.busy = true;
        paint(entry);

        let res;
        try {
            res = await api(cfg.routes.order + '/' + encodeURIComponent(ref) + '/cancel', { method: 'POST' });
        } catch (e) {
            entry.busy = false;
            paint(entry);
            return toast('Could not reach the server. Check your connection.', 'error');
        }

        entry.busy = false;
        const { ok, body } = res;
        const d = body.data || {};

        if (ok && d.outcome === 'code_received') {
            entry.data.status = 'Completed';
            entry.data.code = d.code;
            paint(entry);
            syncPanel();
            return toast('Code arrived: ' + d.code);
        }

        if (!ok) {
            paint(entry);
            return toast(body.message || 'Could not cancel', 'error');
        }

        entry.data.status = 'Cancelled';
        entry.data.refunded = true;
        paint(entry);
        syncPanel();
        setBalance(d.balance);
        toast(d.refund ? 'Refunded ' + d.refund.formatted : 'Refunded');
    }

    /* ═══════════════ Buy ═══════════════ */

    $('buy').addEventListener('click', () => {
        if (!pick || buying || unsure) return;
        $('cb-service').textContent = service.name;
        $('cb-pool').textContent = source === 'global' ? country.name : 'United States';
        $('cb-price').textContent = pick.price.formatted;
        $('cb-confirm').textContent = 'Pay ' + pick.price.formatted;
        modal.showModal();
    });
    $('cb-back').addEventListener('click', () => modal.close());
    modal.addEventListener('click', (e) => { if (e.target === modal) modal.close(); });
    $('buy-error-reload').addEventListener('click', () => window.location.reload());

    $('cb-confirm').addEventListener('click', async () => {
        // One purchase at a time from this page, whatever gets tapped.
        if (!pick || buying || unsure) return;
        buying = true; modal.close(); error(''); draw();

        const global = source === 'global';
        const payload = global ? { mode: cfg.mode, quote: pick.quote, service_name: service.name } : { mode: cfg.mode, code: pick.code, expect: pick.price.amount };
        let res = null;
        try { res = await api(cfg.routes.purchase, { method: 'POST', body: JSON.stringify(payload) }); } catch (e) { console.error('purchase', e); }
        buying = false;

        // No clear answer: the number may have been bought. Do not let them pay twice by tapping again.
        if (!res || (!res.ok && res.status >= 500 && !res.body.code)) {
            unsure = true; draw();
            return error('We did not get an answer. Reload and check My numbers before you try again.', 'reload');
        }
        draw();

        if (!res.ok) {
            const message = res.body.message || 'Could not buy this number.';
            if (res.body.code === 'INSUFFICIENT_FUNDS') return error(message, 'funds');
            if (res.body.code === 'PRICE_CHANGED') return error(message, 'reload');
            error(message);
            if (global) loadPrices(true);
            return;
        }
        if (!res.body.data || !res.body.data.ref) {
            console.error('purchase: unexpected response', res.body); unsure = true; draw();
            return error('The order did not come back properly. Reload and check My numbers.', 'reload');
        }

        try { const entry = upsert(res.body.data); setBalance(res.body.data.balance); openRules(entry.data); }
        catch (e) { console.error('render order', e); toast('Number bought. Reload to see it.', 'error'); }
        if (global) loadPrices(true);   // a price offer works once, so fetch new ones
    });
})();
</script>
@endverbatim
@endpush