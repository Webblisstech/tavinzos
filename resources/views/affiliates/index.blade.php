@extends('layouts.app')

@section('title', __('Refer & earn'))

@section('content')
@php
    $logos = is_file($file = resource_path('brand-logos.php')) ? require $file : [];

    // Sizes are set inline so site-wide icon rules cannot shrink them.
    $svg  = fn (string $d, int $n, string $how) => '<svg viewBox="0 0 24 24" width="' . $n . '" height="' . $n . '" style="display:block;flex-shrink:0;width:' . $n . 'px !important;height:' . $n . 'px !important;max-width:none !important" ' . $how . ' aria-hidden="true">' . $d . '</svg>';
    $line = fn (string $d, int $n = 16) => $svg($d, $n, 'fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"');
    $down = $line('<path d="m6 9 6 6 6-6"/>', 16);
    $copy = '<rect x="9" y="9" width="11" height="11" rx="2.500"/><path d="M5 15h-.500A1.500 1.500 0 0 1 3 13.500v-9A1.500 1.500 0 0 1 4.500 3h9A1.500 1.500 0 0 1 15 4.500V5"/>';
    $people = '<circle cx="9" cy="8" r="3.200"/><path d="M3.500 20a5.500 5.500 0 0 1 11 0"/><path d="M16 5.200a3.200 3.200 0 0 1 0 6M18.500 20a5.500 5.500 0 0 0-3-4.900"/>';
    $gift = '<rect x="3.500" y="8.500" width="17" height="4" rx="1.300"/><path d="M5 12.500V19a1.800 1.800 0 0 0 1.800 1.800h10.400A1.800 1.800 0 0 0 19 19v-6.500M12 8.500v12.300M12 8.500C10.500 4 6.500 3.200 6.500 6c0 2 2.500 2.500 5.500 2.500zM12 8.500C13.500 4 17.500 3.200 17.500 6c0 2-2.500 2.500-5.500 2.500z"/>';

    $say  = __('Join me on :app with my link:', ['app' => config('app.name')]);
    $u    = rawurlencode($refLink);
    $t    = rawurlencode($say);
    $apps = [
        'whatsapp' => ['WhatsApp', 'https://wa.me/?text=' . rawurlencode($say . ' ' . $refLink)],
        'telegram' => ['Telegram', "https://t.me/share/url?url=$u&text=$t"],
        'facebook' => ['Facebook', "https://www.facebook.com/sharer/sharer.php?u=$u"],
        'twitter'  => ['X', "https://twitter.com/intent/tweet?text=$t&url=$u"],
    ];
    $names = ['today' => __('Today'), '7' => __('Last 7 days'), '30' => __('Last 30 days'), 'all' => __('All time')];
    $lists = ['friends' => [__('Friends'), $friends, __('No friends yet'), __('Share your link. People who join will show up here.')], 'rewards' => [__('Rewards'), $rewards, __('No rewards yet'), __('What you earn will show up here.')]];
@endphp

<style>
    /* ── Refer & earn: phone first, colours come from the layout ── */
    .rf { display:grid; grid-template-columns:minmax(0,1fr); gap:14px; color:var(--ink); }
    .rf, .rf *, .rfs, .rfs * { box-sizing:border-box; }
    .rf [hidden], .rf-toast[hidden] { display:none !important; }
    .rf p, .rf h2, .rfs h2 { margin:0; }
    .rf a { text-decoration:none; }
    .rf button, .rfs button { font-family:inherit; cursor:pointer; -webkit-tap-highlight-color:transparent; touch-action:manipulation; }
    .rf-num { font-variant-numeric:tabular-nums; letter-spacing:-.02em; }
    .rf-col { display:grid; grid-template-columns:minmax(0,1fr); gap:14px; min-width:0; align-content:start; }
    @media (min-width:640px) { .rf { max-width:560px; margin:0 auto; } }
    @media (min-width:1024px) { .rf { grid-template-columns:minmax(0,1fr) 390px; gap:20px; align-items:start; max-width:990px; margin:0; } }

    /* Earned */
    .rf-top { position:relative; isolation:isolate; overflow:hidden; padding:18px 18px 16px; border-radius:24px; background:var(--night); color:#fff; animation:rf-rise .5s var(--ease) backwards; }
    .rf-top::before, .rf-top::after { content:""; position:absolute; z-index:-1; border-radius:50%; background:var(--blue); }
    .rf-top::before { width:150px; height:150px; right:-46px; top:-58px; opacity:.9; animation:rf-float 7s ease-in-out infinite; }
    .rf-top::after { width:74px; height:74px; right:66px; top:-38px; opacity:.35; animation:rf-float 9s ease-in-out infinite reverse; }
    .rf-gift { position:absolute; right:22px; top:19px; color:#fff; }
    .rf-top small { display:block; font-size:12px; font-weight:500; color:rgba(255,255,255,.72); }
    .rf-top > b { display:block; margin-top:2px; font-size:clamp(25px, 8vw, 31px); font-weight:800; line-height:1.25; overflow-wrap:anywhere; }
    .rf-deal { margin-top:12px !important; padding:9px 13px; border-radius:14px; background:rgba(255,255,255,.1); font-size:12.5px; font-weight:500; line-height:1.5; }
    .rf-deal strong { font-weight:800; color:#ffb394; }

    .rf-card { min-width:0; padding:14px; border:1px solid var(--line); border-radius:24px; background:var(--surface); animation:rf-rise .5s .06s var(--ease) backwards; }
    .rf .rf-label { display:flex; align-items:baseline; justify-content:space-between; gap:8px; margin:0 0 6px 2px; font-size:12.5px; font-weight:700; letter-spacing:-.01em; line-height:1.4; }
    .rf-label small { font-size:11.5px; font-weight:500; letter-spacing:0; color:var(--muted); }

    /* Link */
    .rf-link { display:flex; align-items:center; gap:10px; width:100%; min-width:0; height:52px; padding:0 8px 0 15px; border:1.5px dashed var(--blue); border-radius:17px; background:var(--blue-t); color:var(--ink); text-align:left; transition:transform .15s; }
    .rf-link:active { transform:scale(.99); }
    .rf-link b { flex:1; min-width:0; overflow:hidden; font-size:13px; font-weight:600; text-overflow:ellipsis; white-space:nowrap; }
    .rf-link span { display:grid; place-items:center; width:36px; height:36px; flex-shrink:0; border-radius:50%; background:var(--surface); color:var(--accent); }
    .rf-go { display:flex; align-items:center; justify-content:center; gap:8px; width:100%; height:48px; margin-top:10px; border:0; border-radius:24px; background:var(--blue); color:#fff; font-size:13.5px; font-weight:700; transition:background .25s, transform .15s; }
    .rf-go:hover { background:var(--blue-2); }
    .rf-go:active { transform:scale(.98); }
    .rf-go.is-done { background:var(--mint); }
    .dark .rf-go.is-done { color:#0f0f11; }
    .rf-apps { display:flex; justify-content:space-around; gap:4px; margin-top:14px; }
    .rf-app { display:block; flex:1; min-width:0; padding:0; border:0; background:transparent; color:var(--muted); font-size:11px; font-weight:600; text-align:center; }
    .rf-app span { display:grid; place-items:center; width:44px; height:44px; margin:0 auto 5px; border-radius:50%; background:var(--peach); color:var(--accent); box-shadow:inset 0 0 0 1px rgba(255,255,255,.14); transition:transform .25s var(--ease); }
    .rf-app:active span { transform:scale(.9); }
    @media (hover:hover) { .rf-app:hover span { transform:translateY(-3px); } }

    /* Results */
    .rf-box { display:flex; align-items:center; gap:8px; width:100%; min-width:0; height:50px; padding:0 13px 0 15px; border:1.5px solid var(--line); border-radius:16px; background:var(--surface); color:var(--ink); text-align:left; font-size:13px; font-weight:600; transition:border-color .2s, transform .15s; }
    .rf-box:hover { border-color:var(--blue); }
    .rf-box:active { transform:scale(.99); }
    .rf-box b { flex:1; min-width:0; font-weight:600; }
    .rf-box > svg { color:var(--muted); }
    .rf-nums { display:grid; grid-template-columns:repeat(3, minmax(0,1fr)); gap:8px; margin-top:9px; }
    .rf-nums div { min-width:0; padding:11px 12px; border-radius:16px; background:var(--bg); }
    .rf-nums div.is-main { display:flex; align-items:center; justify-content:space-between; gap:10px; grid-column:1 / -1; padding:11px 15px; background:var(--peach); color:var(--brown); }
    .rf-nums b { display:block; overflow:hidden; font-size:17px; font-weight:800; line-height:1.3; text-overflow:ellipsis; white-space:nowrap; }
    .rf-nums small { display:block; font-size:11.5px; line-height:1.35; color:var(--muted); }
    .rf-nums .is-main small { font-size:12.5px; font-weight:600; color:inherit; }
    .rf-nums .is-main b { font-size:19px; }
    .rf-nums.is-new b { animation:rf-in .35s var(--ease); }

    /* Friends and rewards */
    .rf-tabs { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:4px; margin-bottom:4px; padding:4px; border-radius:22px; background:var(--bg); }
    .rf-tab { height:38px; border:0; border-radius:19px; background:transparent; color:var(--muted); font-size:12.5px; font-weight:600; transition:background .25s, color .2s, box-shadow .25s; }
    .rf-tab[aria-selected="true"] { background:var(--surface); color:var(--ink); font-weight:700; box-shadow:0 0 0 1px var(--line), 0 6px 14px -8px rgba(15,15,20,.35); }
    .rf-row { display:flex; align-items:center; gap:11px; min-height:56px; padding:8px 2px; animation:rf-in .32s var(--ease) backwards; animation-delay:calc(var(--i, 0) * 24ms); }
    .rf-row + .rf-row { border-top:1px solid var(--line); }
    .rf-face { display:grid; place-items:center; width:36px; height:36px; flex-shrink:0; border-radius:50%; background:var(--peach); color:var(--accent); font-size:13px; font-weight:800; }
    .rf-in { flex:1; min-width:0; }
    .rf-in b { display:block; overflow:hidden; font-size:13px; font-weight:600; line-height:1.4; text-overflow:ellipsis; white-space:nowrap; }
    .rf-in small { display:block; font-size:11.5px; line-height:1.4; color:var(--muted); }
    .rf-row > strong { flex-shrink:0; font-size:13px; font-weight:800; color:var(--mint); }
    .rf-more { width:100%; height:42px; margin-top:6px; border:1px solid var(--line); border-radius:21px; background:transparent; color:var(--accent); font-size:12.5px; font-weight:700; }
    .rf-none { display:grid; justify-items:center; gap:3px; padding:26px 14px 18px; text-align:center; font-size:12.5px; line-height:1.5; color:var(--muted); }
    .rf-none .rf-face { width:48px; height:48px; margin-bottom:6px; }
    .rf-none b { font-size:13.5px; font-weight:700; color:var(--ink); }

    /* How it works */
    .rf-steps { display:grid; gap:10px; margin:0; padding:0; list-style:none; counter-reset:n; }
    .rf-steps li { display:flex; align-items:center; gap:11px; font-size:12.5px; line-height:1.45; color:var(--muted); counter-increment:n; }
    .rf-steps li::before { content:counter(n); display:grid; place-items:center; width:28px; height:28px; flex-shrink:0; border-radius:50%; background:var(--peach); color:var(--accent); font-size:12px; font-weight:800; }
    .rf-steps b { font-weight:700; color:var(--ink); }

    /* Slide-up choice */
    .rfs { position:fixed; inset:auto 0 0; width:100%; max-width:none; margin:0; padding:9px 16px calc(14px + env(safe-area-inset-bottom, 0px)); border:0; border-radius:26px 26px 0 0; background:var(--surface); color:var(--ink); }
    .rfs::before { content:""; display:block; width:44px; height:5px; margin:0 auto 10px; border-radius:5px; background:var(--line); }
    .rfs[open] { animation:rf-up .36s var(--ease); }
    .rfs::backdrop { background:rgba(8,8,12,.55); animation:rf-fade .25s ease; }
    @media (min-width:640px) { .rfs { inset:0; width:360px; height:max-content; margin:auto; padding-top:16px; border-radius:26px; } .rfs::before { display:none; } .rfs[open] { animation-name:rf-rise; } }
    .rfs-top { display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:10px; }
    .rfs h2 { outline:0; font-size:15px; font-weight:800; letter-spacing:-.02em; }
    .rfs-x { display:grid; place-items:center; width:36px; height:36px; flex-shrink:0; border:0; border-radius:50%; background:var(--bg); color:var(--ink); }
    .rfs-pick { display:flex; align-items:center; justify-content:space-between; gap:10px; width:100%; min-height:50px; margin-bottom:7px; padding:0 15px; border:1.5px solid var(--line); border-radius:16px; background:transparent; color:var(--ink); font-size:13px; font-weight:600; text-align:left; }
    .rfs-pick small { font-size:12px; font-weight:700; color:var(--muted); }
    .rfs-pick[aria-pressed="true"] { border-color:var(--blue); background:var(--blue-t); }

    .rf-toast { position:fixed; left:50%; bottom:calc(var(--tabbar) + env(safe-area-inset-bottom, 0px) + 14px); z-index:210; width:max-content; max-width:calc(100% - 32px); padding:12px 18px; border-radius:22px; background:#18181b; color:#fff; font-size:12.5px; font-weight:600; text-align:center; transform:translateX(-50%); box-shadow:0 0 0 1px rgba(255,255,255,.1), 0 18px 40px -12px rgba(0,0,0,.5); animation:rf-toast .3s var(--ease); }

    .rf button:focus-visible, .rf a:focus-visible, .rfs button:focus-visible { outline:3px solid var(--accent); outline-offset:2px; }

    @keyframes rf-rise  { from { opacity:0; transform:translateY(12px); } }
    @keyframes rf-in    { from { opacity:0; transform:translateY(-4px); } }
    @keyframes rf-up    { from { transform:translateY(100%); } }
    @keyframes rf-fade  { from { opacity:0; } }
    @keyframes rf-float { 50% { transform:translate(-7px, 8px); } }
    @keyframes rf-toast { from { opacity:0; transform:translate(-50%, 12px); } }
    @media (prefers-reduced-motion: reduce) { .rf *, .rf *::before, .rf *::after, .rfs, .rf-toast { animation:none !important; transition:none !important; } }
</style>

<div class="rf">
    <div class="rf-col">
        <section class="rf-top">
            <span class="rf-gift">{!! $line($gift, 30) !!}</span>
            <small>{{ __('Total earned') }}</small>
            <b class="rf-num">{{ $earned }}</b>
            <p class="rf-deal">
                @if (! $reward['on'])
                    {{ __('Referral rewards are paused right now.') }}
                @elseif ($reward['earn'])
                    {{ __('Get') }} <strong class="rf-num">{{ $reward['earn'] }}</strong> {{ __('when a friend you invite spends') }} <strong class="rf-num">{{ $reward['spend'] }}</strong>
                @else
                    {{ __('Invite friends and earn when they spend.') }}
                @endif
            </p>
        </section>

        <section class="rf-card">
            <p class="rf-label">{{ __('Your link') }} <small>{{ __('Code:') }} {{ $refCode }}</small></p>
            <button type="button" class="rf-link" data-copy aria-label="{{ __('Copy your link') }}"><b>{{ preg_replace('~^https?://~', '', $refLink) }}</b><span>{!! $line($copy, 16) !!}</span></button>
            <button type="button" class="rf-go" data-copy id="rf-copy">{{ __('Copy link') }}</button>
            <div class="rf-apps">
                @foreach ($apps as $key => [$name, $url])
                    <a class="rf-app" href="{{ $url }}" target="_blank" rel="noopener noreferrer">
                        @if (isset($logos[$key]))
                            <span style="background:{{ $logos[$key][0] }};color:{{ $logos[$key][1] }}">{!! $svg('<path d="' . $logos[$key][2] . '"/>', 21, 'fill="currentColor"') !!}</span>
                        @else
                            <span>{{ mb_substr($name, 0, 1) }}</span>
                        @endif
                        {{ $name }}
                    </a>
                @endforeach
                <button type="button" class="rf-app" id="rf-share" hidden><span>{!! $line('<path d="M12 15V4m0 0L8 8m4-4 4 4M5 12.500V18a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-5.500"/>', 19) !!}</span>{{ __('More') }}</button>
            </div>
        </section>

        <section class="rf-card">
            <p class="rf-label" id="rf-l">{{ __('Results') }}</p>
            <button type="button" class="rf-box" id="rf-period" aria-haspopup="dialog" aria-labelledby="rf-l rf-pname"><b id="rf-pname"></b>{!! $down !!}</button>
            <div class="rf-nums" id="rf-nums" aria-live="polite">
                <div class="is-main"><small>{{ __('Earned') }}</small><b class="rf-num" data-n="earned"></b></div>
                <div><b class="rf-num" data-n="people"></b><small>{{ __('Visitors') }}</small></div>
                <div><b class="rf-num" data-n="joined"></b><small>{{ __('Joined') }}</small></div>
                <div><b class="rf-num" data-n="rewards"></b><small>{{ __('Rewards') }}</small></div>
            </div>
        </section>
    </div>

    <div class="rf-col">
        <section class="rf-card">
            <div class="rf-tabs" role="tablist">
                @foreach ($lists as $key => [$label])
                    <button type="button" role="tab" class="rf-tab" data-list="{{ $key }}" aria-selected="{{ $key === 'friends' ? 'true' : 'false' }}">{{ $label }}</button>
                @endforeach
            </div>
            @foreach ($lists as $key => [$label, $rows, $none, $tip])
                <div data-panel="{{ $key }}" @if ($key !== 'friends') hidden @endif>
                    @foreach ($rows as $i => $r)
                        <div class="rf-row" style="--i:{{ min($i, 8) }}" @if ($i >= 6) hidden @endif>
                            <span class="rf-face">{{ mb_strtoupper(mb_substr($r['name'], 0, 1)) }}</span>
                            <span class="rf-in"><b>{{ $r['name'] }}</b><small>{{ $key === 'friends' ? __('Joined') . ' ' : '' }}{{ $r['at'] }}</small></span>
                            @if (isset($r['amount']))<strong class="rf-num">+{{ $r['amount'] }}</strong>@endif
                        </div>
                    @endforeach
                    @if (count($rows) > 6)<button type="button" class="rf-more">{{ __('Show more') }}</button>@endif
                    @if (! count($rows))<div class="rf-none"><span class="rf-face">{!! $line($key === 'friends' ? $people : $gift, 21) !!}</span><b>{{ $none }}</b>{{ $tip }}</div>@endif
                </div>
            @endforeach
        </section>

        <section class="rf-card">
            <p class="rf-label" style="margin-bottom:11px">{{ __('How it works') }}</p>
            <ol class="rf-steps">
                <li><span><b>{{ __('Share your link') }}</b> {{ __('with friends or on your status.') }}</span></li>
                <li><span><b>{{ __('They join') }}</b> {{ __('by opening your link and signing up.') }}</span></li>
                <li><span><b>{{ __('You earn') }}</b> @if ($reward['earn']){{ __('when a friend has spent :amount here.', ['amount' => $reward['spend']]) }}@else{{ __('when they spend here.') }}@endif</span></li>
            </ol>
        </section>
    </div>
</div>

<dialog class="rfs" id="rf-sheet" aria-labelledby="rfs-title">
    <div class="rfs-top"><h2 id="rfs-title" tabindex="-1" autofocus>{{ __('Choose a time') }}</h2><button type="button" class="rfs-x" aria-label="{{ __('Close') }}">{!! $line('<path d="M6 6l12 12M18 6 6 18"/>', 16) !!}</button></div>
    @foreach ($names as $key => $name)
        <button type="button" class="rfs-pick" data-period="{{ $key }}" aria-pressed="false">{{ $name }}<small class="rf-num">{{ $periods[$key]['earned'] }}</small></button>
    @endforeach
</dialog>

<div id="rf-toast" class="rf-toast" role="status" aria-live="polite" hidden></div>
@endsection

@push('scripts')
<script>window.REFER = {{ \Illuminate\Support\Js::from(['link' => $refLink, 'say' => $say, 'names' => $names, 'periods' => $periods]) }};</script>
@verbatim
<script>
(function () {
    const cfg = window.REFER, $ = (id) => document.getElementById(id), sheet = $('rf-sheet');
    document.body.append(sheet, $('rf-toast'));   // above the bottom nav on iPhones

    let toastTimer, doneTimer;
    function toast(text) {
        const t = $('rf-toast'); t.textContent = text; t.hidden = false;
        clearTimeout(toastTimer); toastTimer = setTimeout(() => { t.hidden = true; }, 2400);
    }

    /* ── Copy and share ── */

    async function put(text) {
        try { await navigator.clipboard.writeText(text); return true; } catch (e) { /* older phones: try the old way */ }
        const box = document.createElement('textarea');
        box.value = text; box.readOnly = true; box.style.cssText = 'position:fixed;top:0;left:0;opacity:0;font-size:16px';
        document.body.append(box); box.select(); box.setSelectionRange(0, text.length);
        let ok = false; try { ok = document.execCommand('copy'); } catch (e) { /* not allowed */ }
        box.remove(); return ok;
    }
    const copyBtn = $('rf-copy'), copyText = copyBtn.textContent;
    document.querySelectorAll('.rf [data-copy]').forEach((b) => b.addEventListener('click', async () => {
        if (!await put(cfg.link)) return toast('Could not copy. Press and hold the link.');
        copyBtn.classList.add('is-done'); copyBtn.textContent = 'Copied';
        clearTimeout(doneTimer); doneTimer = setTimeout(() => { copyBtn.classList.remove('is-done'); copyBtn.textContent = copyText; }, 1800);
    }));
    if (navigator.share) {
        $('rf-share').hidden = false;
        $('rf-share').addEventListener('click', () => { navigator.share({ text: cfg.say, url: cfg.link }).catch(() => { /* closed without sharing */ }); });
    }

    /* ── Results ── */

    function setPeriod(key) {
        const p = cfg.periods[key], nums = $('rf-nums');
        $('rf-pname').textContent = cfg.names[key];
        nums.querySelectorAll('[data-n]').forEach((n) => { const v = p[n.dataset.n]; n.textContent = typeof v === 'number' ? v.toLocaleString() : v; });
        nums.classList.remove('is-new'); void nums.offsetWidth; nums.classList.add('is-new');
        sheet.querySelectorAll('.rfs-pick').forEach((b) => b.setAttribute('aria-pressed', b.dataset.period === key ? 'true' : 'false'));
    }
    $('rf-period').addEventListener('click', () => sheet.showModal());
    sheet.querySelector('.rfs-x').addEventListener('click', () => sheet.close());
    sheet.addEventListener('click', (e) => { if (e.target === sheet) sheet.close(); });
    sheet.querySelectorAll('.rfs-pick').forEach((b) => b.addEventListener('click', () => { sheet.close(); setPeriod(b.dataset.period); }));
    setPeriod('30');

    /* ── Friends and rewards ── */

    document.querySelectorAll('.rf-tab').forEach((t) => t.addEventListener('click', () => {
        document.querySelectorAll('.rf-tab').forEach((x) => x.setAttribute('aria-selected', x === t ? 'true' : 'false'));
        document.querySelectorAll('.rf [data-panel]').forEach((p) => { p.hidden = p.dataset.panel !== t.dataset.list; });
    }));
    document.querySelectorAll('.rf-more').forEach((b) => b.addEventListener('click', () => {
        b.parentNode.querySelectorAll('.rf-row[hidden]').forEach((r) => { r.hidden = false; }); b.remove();
    }));
})();
</script>
@endverbatim
@endpush