@extends('layouts.app')

@section('title', __('Proxies'))

@section('content')
@php
    // Sizes are set inline so site-wide icon rules cannot shrink them.
    $line  = fn (string $d, int $n = 16) => '<svg viewBox="0 0 24 24" width="' . $n . '" height="' . $n . '" style="display:block;flex-shrink:0;width:' . $n . 'px !important;height:' . $n . 'px !important;max-width:none !important" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
    $down  = $line('<path d="m6 9 6 6 6-6"/>', 16);
    $globe = '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.500 2.700 3.800 5.700 3.800 9s-1.300 6.300-3.800 9c-2.500-2.700-3.800-5.700-3.800-9S9.500 5.700 12 3z"/>';
    $icons = [
        'mobile'      => '<rect x="6.500" y="2.500" width="11" height="19" rx="3"/><path d="M10.500 18h3"/>',
        'residential' => '<path d="m3.500 11 8.500-7.500 8.500 7.500"/><path d="M5.500 9.500V18A2.500 2.500 0 0 0 8 20.500h8a2.500 2.500 0 0 0 2.500-2.500V9.500"/>',
        'server'      => '<rect x="3.500" y="4" width="17" height="7" rx="2.500"/><rect x="3.500" y="13" width="17" height="7" rx="2.500"/><path d="M7.500 7.500h.1M7.500 16.500h.1"/>',
        'globe'       => $globe,
        'copy'        => '<rect x="9" y="9" width="11" height="11" rx="2.500"/><path d="M5 15h-.500A1.500 1.500 0 0 1 3 13.500v-9A1.500 1.500 0 0 1 4.500 3h9A1.500 1.500 0 0 1 15 4.500V5"/>',
    ];
    $boxes = ['product' => __('Proxy type'), 'plan' => __('Plan'), 'country' => __('Country'), 'type' => __('Connection'), 'item' => __('Address')];
@endphp

<style>
    /* ── Proxies: phone first, colours come from the layout ── */
    .px { display:grid; grid-template-columns:minmax(0,1fr); gap:16px; color:var(--ink); }
    .px, .px *, .pxs, .pxs * { box-sizing:border-box; }
    .px [hidden], .pxs [hidden], .px-toast[hidden] { display:none !important; }
    .px p, .px h2, .pxs p, .pxs h2 { margin:0; }
    .px button, .pxs button { font-family:inherit; cursor:pointer; -webkit-tap-highlight-color:transparent; touch-action:manipulation; }
    .px-num { font-variant-numeric:tabular-nums; letter-spacing:-.02em; }
    @media (min-width:640px) { .px { max-width:560px; margin:0 auto; } }
    @media (min-width:1024px) { .px { grid-template-columns:minmax(0,1fr) 380px; gap:26px; align-items:start; max-width:990px; margin:0; } }

    .px-card { display:grid; grid-template-columns:minmax(0,1fr); gap:12px; min-width:0; padding:15px 13px; border:1px solid var(--line); border-radius:24px; background:var(--surface); animation:px-rise .5s var(--ease) backwards; }
    .px .px-label { display:flex; align-items:baseline; justify-content:space-between; gap:8px; margin:0 0 5px 2px; font-size:12.5px; font-weight:700; letter-spacing:-.01em; line-height:1.4; }
    .px-label small { font-size:11.5px; font-weight:500; letter-spacing:0; color:var(--muted); }

    .px-box { display:flex; align-items:center; gap:10px; width:100%; min-width:0; min-height:52px; padding:7px 12px 7px 11px; border:1.5px solid var(--line); border-radius:16px; background:var(--surface); color:var(--ink); text-align:left; transition:border-color .2s, transform .15s, box-shadow .2s; }
    .px-box:hover:not(:disabled) { border-color:var(--blue); }
    .px-box:active:not(:disabled) { transform:scale(.99); }
    .px-box:disabled { background:var(--bg); cursor:not-allowed; }
    .px-box.is-next { border-color:var(--blue); box-shadow:0 0 0 4px var(--blue-t); }
    .px-box > svg { color:var(--muted); }
    .px-in { flex:1; min-width:0; }
    .px-in b { display:block; overflow:hidden; font-size:13px; font-weight:600; line-height:1.4; text-overflow:ellipsis; white-space:nowrap; }
    .px-in small { display:block; overflow:hidden; font-size:11.5px; line-height:1.4; color:var(--muted); text-overflow:ellipsis; white-space:nowrap; }
    .px-in.is-empty b { font-weight:500; color:var(--muted); }
    .px-face { display:grid; place-items:center; width:34px; height:34px; flex-shrink:0; border-radius:50%; background:var(--peach); color:var(--accent); font-size:12px; font-weight:800; overflow:hidden; }
    .px-face img { display:block; width:100%; height:100%; object-fit:cover; background:none !important; }
    .px-ghost { display:block; width:58%; height:13px; border-radius:7px; background:linear-gradient(100deg, var(--line) 35%, var(--surface) 50%, var(--line) 65%) 0 0 / 260% 100%; animation:px-load 1.2s linear infinite; }

    .px-qty { display:flex; align-items:center; justify-content:space-between; height:52px; padding:0 7px; border:1.5px solid var(--line); border-radius:16px; }
    .px-qty button { display:grid; place-items:center; width:38px; height:38px; border:0; border-radius:50%; background:var(--peach); color:var(--accent); transition:transform .15s; }
    .px-qty button:active { transform:scale(.9); }
    .px-qty button:disabled { background:var(--bg); color:var(--muted); cursor:default; }
    .px-qty b { font-size:16px; font-weight:800; }

    .px-charge { display:flex; align-items:center; justify-content:space-between; gap:12px; min-height:54px; padding:8px 14px; border-radius:15px; background:var(--peach); color:var(--brown); }
    .px-charge b { flex-shrink:0; font-size:19px; font-weight:800; }
    .px-charge small { min-width:0; text-align:right; font-size:11.5px; font-weight:500; line-height:1.4; }
    .px-go { display:flex; align-items:center; justify-content:center; gap:8px; width:100%; height:50px; padding:0 20px; border:0; border-radius:25px; background:var(--blue); color:#fff !important; font-size:14px; font-weight:700; text-decoration:none; transition:background .25s, transform .15s; }
    .px-go:hover { background:var(--blue-2); }
    .px-go:active { transform:scale(.98); }
    .px-go:disabled { background:var(--bg); color:var(--muted) !important; box-shadow:inset 0 0 0 1px var(--line); cursor:not-allowed; transform:none; }
    .px-go.is-soft { background:var(--bg); color:var(--ink) !important; }
    .px-bad { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:9px 10px 9px 14px; border-radius:15px; background:var(--blue-t); font-size:12.5px; font-weight:600; line-height:1.45; color:var(--accent); animation:px-in .3s var(--ease); }
    .px-bad a, .px-bad button { flex-shrink:0; display:inline-flex; align-items:center; height:36px; padding:0 14px; border:0; border-radius:18px; background:var(--blue); color:#fff; font-size:12px; font-weight:700; text-decoration:none; }
    .px-rule { font-size:11.5px; line-height:1.5; color:var(--muted); text-align:center; }

    .px-h { margin:0 0 8px 2px !important; font-size:13.5px; font-weight:700; letter-spacing:-.01em; }
    .px-list { border:1px solid var(--line); border-radius:22px; background:var(--surface); overflow:hidden; }
    .px-row { display:flex; align-items:center; gap:11px; width:100%; min-width:0; min-height:62px; padding:10px 13px 10px 12px; border:0; background:transparent; color:var(--ink); text-align:left; animation:px-in .32s var(--ease) backwards; transition:background .2s; }
    .px-row + .px-row { border-top:1px solid var(--line); }
    .px-row:active { background:var(--bg); }
    .px-end { display:grid; justify-items:end; gap:3px; flex-shrink:0; }
    .px-end b { font-size:13px; font-weight:700; }
    .px-pill { padding:1px 8px; border-radius:10px; background:var(--bg); color:var(--muted); font-size:10.5px; font-weight:700; line-height:1.65; white-space:nowrap; }
    .px-pill.active { background:var(--mint-t); color:var(--mint); }
    .px-pill.open { background:rgba(245,165,36,.16); color:#92560a; }
    .dark .px-pill.open { color:#fbbf24; }
    .px-none { display:grid; justify-items:center; gap:4px; padding:30px 18px; text-align:center; font-size:12.5px; line-height:1.5; color:var(--muted); }
    .px-none .px-face { width:48px; height:48px; margin-bottom:6px; }
    .px-none b { font-size:13.5px; font-weight:700; color:var(--ink); }

    /* Slide-up card */
    .pxs { position:fixed; inset:auto 0 0; width:100%; max-width:none; max-height:90vh; max-height:90dvh; margin:0; padding:0; border:0; border-radius:26px 26px 0 0; overflow:hidden; background:var(--surface); color:var(--ink); }
    .pxs[open] { display:flex; flex-direction:column; animation:px-up .36s var(--ease); }
    .pxs.is-tall { height:90vh; height:90dvh; }
    .pxs::backdrop { background:rgba(8,8,12,.55); animation:px-fade .25s ease; }
    @media (min-width:640px) { .pxs { inset:0; width:430px; height:max-content; max-height:86vh; margin:auto; border-radius:26px; } .pxs.is-tall { height:min(620px, 86vh); } .pxs[open] { animation-name:px-rise; } }
    .pxs-head { flex-shrink:0; padding:14px 14px 10px 18px; }
    .pxs-top { display:flex; align-items:center; justify-content:space-between; gap:10px; }
    .pxs h2 { min-width:0; outline:0; font-size:15px; font-weight:800; letter-spacing:-.02em; line-height:1.35; overflow-wrap:anywhere; }
    .pxs-x { display:grid; place-items:center; width:36px; height:36px; flex-shrink:0; border:0; border-radius:50%; background:var(--bg); color:var(--ink); }
    .pxs .pxs-q { display:block; width:calc(100% + 4px); height:46px; margin:9px 0 0 -4px; padding:0 16px; border:1.5px solid transparent; border-radius:23px; outline:0; background:var(--bg); box-shadow:none; color:var(--ink); font-family:inherit; font-size:16px; -webkit-appearance:none; appearance:none; }
    .pxs .pxs-q:focus { border-color:var(--blue); }
    .pxs-q::placeholder { font-size:13.5px; color:var(--muted); }
    .pxs-body { flex:1; min-height:0; padding:2px 14px calc(16px + env(safe-area-inset-bottom, 0px)); overflow-y:auto; overscroll-behavior:contain; }
    .pxs-pick { display:flex; align-items:center; gap:11px; width:100%; min-width:0; min-height:54px; margin-bottom:7px; padding:8px 14px 8px 10px; border:1.5px solid var(--line); border-radius:17px; background:transparent; color:var(--ink); text-align:left; }
    .pxs-pick[aria-pressed="true"] { border-color:var(--blue); background:var(--blue-t); }
    .pxs-pick:disabled { opacity:.5; cursor:not-allowed; }
    .pxs-pick em { flex-shrink:0; font-size:13px; font-style:normal; font-weight:800; }
    .pxs-more { width:100%; height:42px; border:0; background:transparent; color:var(--accent); font-size:12.5px; font-weight:700; }

    .pxs dl { margin:0 0 12px; padding:2px 14px; border-radius:16px; background:var(--bg); font-size:12.5px; }
    .pxs dl div { display:flex; align-items:center; justify-content:space-between; gap:16px; min-height:40px; padding:5px 0; }
    .pxs dl div + div { border-top:1px solid var(--line); }
    .pxs dt { flex-shrink:0; color:var(--muted); }
    .pxs dd { min-width:0; margin:0; font-weight:700; text-align:right; overflow-wrap:anywhere; }
    .px-secret { display:flex; align-items:center; gap:8px; margin-bottom:7px; padding:7px 7px 7px 14px; border-radius:15px; background:var(--mint-t); }
    .px-secret code { flex:1; min-width:0; font-family:ui-monospace, SFMono-Regular, Menlo, monospace; font-size:12px; font-weight:600; line-height:1.5; color:var(--ink); overflow-wrap:anywhere; background:none; }
    .px-secret button { display:grid; place-items:center; width:36px; height:36px; flex-shrink:0; border:0; border-radius:50%; background:var(--surface); color:var(--accent); }
    .px-sub { margin:2px 0 7px 2px !important; font-size:12.5px; font-weight:700; }
    .px-note { margin-bottom:10px !important; padding:11px 14px; border-radius:15px; background:rgba(245,165,36,.14); color:#92560a; font-size:12.5px; font-weight:600; line-height:1.45; }
    .dark .px-note { color:#fbbf24; }
    .px-acts { display:grid; gap:8px; margin-top:10px; }

    .px-toast { position:fixed; left:50%; bottom:calc(var(--tabbar) + env(safe-area-inset-bottom, 0px) + 14px); z-index:210; width:max-content; max-width:calc(100% - 32px); padding:12px 18px; border-radius:22px; background:#18181b; color:#fff; font-size:12.5px; font-weight:600; text-align:center; transform:translateX(-50%); box-shadow:0 0 0 1px rgba(255,255,255,.1), 0 18px 40px -12px rgba(0,0,0,.5); animation:px-toast .3s var(--ease); }
    .px button:focus-visible, .px a:focus-visible, .pxs button:focus-visible { outline:3px solid var(--accent); outline-offset:-2px; }

    @keyframes px-rise  { from { opacity:0; transform:translateY(12px); } }
    @keyframes px-in    { from { opacity:0; transform:translateY(-4px); } }
    @keyframes px-up    { from { transform:translateY(100%); } }
    @keyframes px-fade  { from { opacity:0; } }
    @keyframes px-toast { from { opacity:0; transform:translate(-50%, 12px); } }
    @keyframes px-load  { from { background-position:100% 0; } to { background-position:-60% 0; } }
    @media (prefers-reduced-motion: reduce) { .px *, .pxs, .pxs *, .px-toast { animation:none !important; transition:none !important; } }
</style>

<div class="px">
    @if ($open)
        <section class="px-card" id="px-form">
            @foreach ($boxes as $key => $label)
                <div id="px-step-{{ $key }}" @if (! in_array($key, ['product', 'plan'], true)) hidden @endif>
                    <p class="px-label" id="px-l-{{ $key }}">{{ $label }}</p>
                    <button type="button" class="px-box" id="px-{{ $key }}" aria-labelledby="px-l-{{ $key }} px-in-{{ $key }}" aria-haspopup="dialog" disabled><span class="px-in" id="px-in-{{ $key }}"></span>{!! $down !!}</button>
                </div>
            @endforeach

            <div id="px-step-qty" hidden>
                <p class="px-label">{{ __('How many') }} <small id="px-left"></small></p>
                <div class="px-qty">
                    <button type="button" id="px-less" aria-label="{{ __('One less') }}">{!! $line('<path d="M6 12h12"/>', 17) !!}</button>
                    <b class="px-num" id="px-n" aria-live="polite">1</b>
                    <button type="button" id="px-plus" aria-label="{{ __('One more') }}">{!! $line('<path d="M12 6v12M6 12h12"/>', 17) !!}</button>
                </div>
            </div>

            <div class="px-bad" id="px-bad" role="alert" hidden><span></span><a href="{{ Route::has('wallet.index') ? route('wallet.index') : '#' }}" hidden>{{ __('Add funds') }}</a><button type="button" hidden>{{ __('Try again') }}</button></div>

            <div>
                <p class="px-label">{{ __('Charge') }}</p>
                <div class="px-charge"><b class="px-num" id="px-total"></b><small>{{ __('Wallet:') }} <span class="px-num" data-wallet-balance>{{ $symbol . number_format($balance, 2) }}</span></small></div>
            </div>
            <button type="button" class="px-go" id="px-buy" disabled></button>
            <p class="px-rule">{{ __('Ready to use at once. For lawful use only.') }}</p>
        </section>
    @else
        <section class="px-card"><div class="px-none"><span class="px-face">{!! $line($globe, 22) !!}</span><b>{{ __('Proxies are closed right now') }}</b>{{ __('Please check again later. The ones you bought are still here.') }}</div></section>
    @endif

    <section>
        <h2 class="px-h">{{ __('My proxies') }}</h2>
        <div class="px-list" id="px-list"></div>
    </section>
</div>

<dialog class="pxs" id="px-sheet" aria-labelledby="px-title">
    <div class="pxs-head">
        <div class="pxs-top"><h2 id="px-title" tabindex="-1" autofocus></h2><button type="button" class="pxs-x" id="px-x" aria-label="{{ __('Close') }}">{!! $line('<path d="M6 6l12 12M18 6 6 18"/>', 16) !!}</button></div>
        <input type="search" class="pxs-q" id="px-q" placeholder="{{ __('Search') }}" aria-label="{{ __('Search') }}" autocomplete="off" autocorrect="off" spellcheck="false" hidden>
    </div>
    <div class="pxs-body" id="px-body"></div>
</dialog>
<div id="px-toast" class="px-toast" role="status" aria-live="polite" hidden></div>
@foreach ($icons as $key => $path)<template data-px="{{ $key }}">{!! $line($path, $key === 'copy' ? 15 : 17) !!}</template>@endforeach
@endsection

@push('scripts')
<script>window.PROXIES = {{ \Illuminate\Support\Js::from(['open' => $open, 'balance' => $balance, 'symbol' => $symbol, 'orders' => $orders, 'base' => url('/proxies')]) }};</script>
@verbatim
<script>
(function () {
    const cfg = window.PROXIES, $ = (id) => document.getElementById(id), csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const sheet = $('px-sheet'), body = $('px-body'), q = $('px-q');
    let orders = cfg.orders || [], balance = cfg.balance;
    document.body.append(sheet, $('px-toast'));   // above the bottom nav on iPhones

    function el(tag, cls, text) { const n = document.createElement(tag); if (cls) n.className = cls; if (text != null) n.textContent = text; return n; }
    function button(cls, text, act) { const b = el('button', cls, text); b.type = 'button'; b.addEventListener('click', act); return b; }
    const num = (v) => Number(v).toLocaleString('en-US'), cash = (v) => cfg.symbol + num(v);
    const icon = (name) => document.importNode((document.querySelector('template[data-px="' + name + '"]') || document.querySelector('template[data-px="globe"]')).content, true);

    let toastTimer;
    function toast(text) {
        const t = $('px-toast'); t.textContent = text; t.hidden = false; (sheet.open ? sheet : document.body).append(t);
        clearTimeout(toastTimer); toastTimer = setTimeout(() => { t.hidden = true; }, 2400);
    }
    async function copy(text) { try { await navigator.clipboard.writeText(text); toast('Copied'); } catch (e) { toast('Could not copy. Press and hold the text.'); } }

    async function call(path, data) {
        const opt = { headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' } };
        if (data) { opt.method = 'POST'; opt.body = JSON.stringify(data); }
        try {
            const res = await fetch(cfg.base + path, opt), json = await res.json().catch(() => null);
            const said = json && (json.code || json.success);
            return { ok: res.ok && !!said, http: res.status, code: json && json.code, clear: !!said || [419, 422, 429].includes(res.status), data: json && json.data,
                message: res.status === 419 ? 'Your session expired. Reload the page.' : res.status === 429 && !(json && json.code) ? 'Too many tries. Please wait a minute.' : (json && json.message) || 'Something went wrong. Please try again.' };
        } catch (e) { return { ok: false, clear: false, message: 'No connection. Please try again.' }; }
    }

    /* ── Pictures ── */

    function face(name, code) {
        const f = el('span', 'px-face');
        if (code) { const i = el('img'); i.alt = ''; i.loading = 'lazy'; i.src = 'https://flagcdn.com/w80/' + code.toLowerCase() + '.png'; i.onerror = () => f.replaceChildren(code.toUpperCase()); f.append(i); }
        else f.append(icon(name));
        return f;
    }
    const picOf = (s) => /mobile|cell/.test(s) ? 'mobile' : /resid/.test(s) ? 'residential' : /ipv4|data|server|isp/.test(s) ? 'server' : 'globe';
    let places = null; try { places = new Intl.DisplayNames(['en'], { type: 'region' }); } catch (e) { /* old browser: show the code */ }
    const placeName = (c) => { try { return (places && places.of(c)) || c; } catch (e) { return c; } };

    /* ── Slide-up card ── */

    function openSheet(title, search) {
        $('px-title').textContent = title; q.hidden = !search; q.value = ''; q.placeholder = search || '';
        sheet.classList.toggle('is-tall', !!search); body.replaceChildren();
        if (!sheet.open) sheet.showModal(); body.scrollTop = 0;
    }
    $('px-x').addEventListener('click', () => sheet.close());
    sheet.addEventListener('click', (e) => { if (e.target === sheet) sheet.close(); });
    let onSearch = null;
    q.addEventListener('input', () => { if (onSearch) onSearch(q.value.trim().toLowerCase()); });
    sheet.addEventListener('close', () => { onSearch = null; clearInterval(poll); poll = null; shown = null; });

    function choice(pic, title, sub, end, on, off, act) {
        const b = button('pxs-pick', null, () => { sheet.close(); act(); }), t = el('span', 'px-in'); b.setAttribute('aria-pressed', on ? 'true' : 'false'); b.disabled = off;
        t.append(el('b', null, title)); if (sub) t.append(el('small', null, sub)); if (pic) b.append(pic); b.append(t); if (end) b.append(el('em', 'px-num', end));
        return b;
    }

    /* ── My proxies ── */

    const WORDS = { active: 'Active', ended: 'Ended', open: 'Checking', refunded: 'Refunded' };
    function left(o) {
        if (!o.ends || o.status !== 'active') return '';
        const h = (o.ends - Date.now() / 1000) / 3600;
        return h <= 0 ? 'Ended' : h < 1 ? 'Ends within the hour' : h < 48 ? 'Ends in ' + Math.floor(h) + (Math.floor(h) === 1 ? ' hour' : ' hours') : 'Ends in ' + Math.floor(h / 24) + ' days';
    }
    function drawOrders() {
        const list = $('px-list');
        if (!orders.length) { const n = el('div', 'px-none'), f = face('globe'); n.append(f, el('b', null, 'No proxies yet'), 'What you buy will show up here.'); return list.replaceChildren(n); }
        list.replaceChildren(...orders.map((o) => {
            const b = button('px-row', null, () => openOrder(o.ref)), t = el('span', 'px-in'), e = el('span', 'px-end');
            t.append(el('b', null, (o.quantity > 1 ? o.quantity + ' × ' : '') + o.label), el('small', null, [o.plan, left(o) || o.at].join(' · ')));
            e.append(el('b', 'px-num', o.total), el('span', 'px-pill ' + o.status, WORDS[o.status])); b.append(face('server', o.country), t, e); return b;
        }));
    }
    function keep(o) { const i = orders.findIndex((x) => x.ref === o.ref); if (i < 0) orders.unshift(o); else orders[i] = o; drawOrders(); }
    function setBalance(b) { if (!b) return; balance = b.amount; document.querySelectorAll('#wallet-balance, [data-wallet-balance]').forEach((n) => { n.textContent = b.formatted; }); }

    let shown = null, poll = null;
    async function openOrder(ref, ready) {
        const first = orders.find((o) => o.ref === ref); shown = ref;
        openSheet(first ? first.label : 'Your order'); body.append(el('span', 'px-ghost'));
        if (ready) paint(ready); else await load(ref);
    }
    async function load(ref) {
        const r = await call('/orders/' + encodeURIComponent(ref)); if (shown !== ref) return;
        if (!r.ok) { if (!poll) body.replaceChildren(el('p', 'px-note', r.message), button('px-go is-soft', 'Try again', () => load(ref))); return; }
        paint(r.data);
    }
    function paint(d) {
        const o = d.order, dl = el('dl'), out = [], acts = el('div', 'px-acts'); keep(o); setBalance(d.balance); $('px-title').textContent = o.label;
        const row = (a, b) => { const x = el('div'); x.append(el('dt', null, a), el('dd', null, b)); dl.append(x); };
        if (o.status === 'open') out.push(el('p', 'px-note', 'We did not get a clear answer yet, so we are checking. You will get your proxies or your money back. Please do not order again.'));
        if (o.status === 'refunded') out.push(el('p', 'px-note', 'This order could not be completed. Your ' + o.total + ' is back in your wallet.'));
        if (d.proxies.length) {
            out.push(el('p', 'px-sub', d.proxies.length > 1 ? 'Your proxies' : 'Your proxy'));
            d.proxies.forEach((p) => { const s = el('div', 'px-secret'), b = button(null, null, () => copy(p.line)); b.setAttribute('aria-label', 'Copy'); b.append(icon('copy')); s.append(el('code', null, p.line), b); out.push(s); });
            const p = d.proxies[0].part;
            if (d.proxies.length === 1 && p) [['Type', p.protocol && String(p.protocol).toUpperCase()], ['Host', p.host], ['Port', p.port], ['Username', p.username], ['Password', p.password]].forEach(([a, b]) => { if (b != null && b !== '') row(a, String(b)); });
            if (d.proxies.length > 1) acts.append(button('px-go', 'Copy all', () => copy(d.proxies.map((x) => x.line).join('\n'))));
        } else if (o.status === 'active' || o.status === 'ended') out.push(el('p', 'px-note', 'We could not open this one. Please contact support with the reference below.'));
        row('Plan', (o.quantity > 1 ? o.quantity + ' × ' : '') + o.plan); if (left(o)) row('Time left', left(o).replace(/^Ends (in|within) /, '')); row('Paid', o.total); row('Bought', o.at); row('Reference', o.ref);
        out.push(dl, acts); body.replaceChildren(...out);
        clearInterval(poll); poll = null; if (o.status === 'open') poll = setInterval(() => { if (!document.hidden) load(o.ref); }, 6000);
    }
    drawOrders();
    if (!cfg.open) return;

    /* ── Choosing ── */

    let cats = [], plans = [], countries = [], cat = null, plan = null, country = null, type = null, item = null, itemPlace = '', itemPage = 0, qty = 1, turn = 0, busy = false, unsure = false, tap = null, again = null;
    const step = (k, on) => { $('px-step-' + k).hidden = !on; };
    function fill(k, title, sub, empty, pic) {
        const n = $('px-in-' + k), box = $('px-' + k), old = box.querySelector('.px-face'); if (old) old.remove(); if (pic) box.prepend(pic);
        n.replaceChildren(el('b', null, title)); if (sub) n.append(el('small', null, sub)); n.classList.toggle('is-empty', !!empty);
    }
    function wait(k) { const b = $('px-' + k), old = b.querySelector('.px-face'); if (old) old.remove(); b.disabled = true; $('px-in-' + k).replaceChildren(el('span', 'px-ghost')); }
    const stock = (n) => n === null || n === undefined ? '' : n > 0 ? num(n) + ' in stock' : 'Sold out';

    const types = () => cat && cat.type ? (cat.country ? (country ? country.types : []) : (plan ? plan.types : [])) : [];
    function each() {
        if (!cat || !plan) return null;
        if (cat.item) return item ? item.price : null;
        if (cat.country) return country && (!cat.type || type) ? (country.price || plan.price) : null;
        return cat.type ? (type ? type.price : null) : plan.price;
    }
    function most() { const s = type ? type.stock : plan ? plan.stock : null; return Math.max(1, Math.min(cat ? cat.max : 1, s === null || s === undefined ? 100 : s)); }

    function bad(text, link, retry) { const b = $('px-bad'); b.firstChild.textContent = text || ''; b.hidden = !text; b.querySelector('a').hidden = link !== 'funds'; again = retry || null; b.querySelector('button').hidden = !retry; }
    $('px-bad').querySelector('button').addEventListener('click', () => { const f = again; bad(''); if (f) f(); });

    function draw() {
        const p = each(), next = !cat ? 'product' : !plan ? 'plan' : cat.country && !country ? 'country' : cat.type && !type ? 'type' : cat.item && !item ? 'item' : null;
        qty = Math.min(qty, most()); step('qty', !!cat && cat.max > 1 && p !== null); $('px-n').textContent = qty; $('px-less').disabled = qty < 2 || busy; $('px-plus').disabled = qty >= most() || busy;
        $('px-left').textContent = p !== null ? stock(type ? type.stock : plan.stock) : '';
        $('px-total').textContent = cash(p === null ? 0 : p * qty);
        ['product', 'plan', 'country', 'type', 'item'].forEach((k) => $('px-' + k).classList.toggle('is-next', k === next && !$('px-' + k).disabled));
        const b = $('px-buy'); b.disabled = p === null || busy || unsure;
        b.textContent = busy ? 'Buying…' : { product: 'Choose a proxy type', plan: 'Choose a plan', country: 'Choose a country', type: 'Choose a connection', item: 'Choose an address' }[next] || (p === null ? 'Not available' : 'Buy ' + (qty > 1 ? num(qty) + ' proxies' : 'proxy'));
        tap = null;   // a different choice is a different order
    }
    function clearFrom(k) {
        const o = ['plan', 'country', 'type', 'item'], i = o.indexOf(k);
        if (i <= 0) { plan = null; plans = []; } if (i <= 1) { country = null; countries = []; } if (i <= 2) type = null; if (i <= 3) item = null;
        step('country', !!cat && cat.country); step('type', !!cat && cat.type); step('item', !!cat && cat.item);
        if (i <= 0) { fill('plan', cat ? 'Choose a plan' : 'Choose a proxy type first', null, true); $('px-plan').disabled = true; }
        if (i <= 1) { fill('country', plan ? 'Choose a country' : 'Choose a plan first', null, true); $('px-country').disabled = true; }
        if (i <= 2) { fill('type', 'Choose a connection', null, true); $('px-type').disabled = !types().length; }
        fill('item', 'Choose an address', null, true); $('px-item').disabled = !(cat && cat.item && plan);
    }

    async function start() {
        cat = null; clearFrom('plan'); wait('product'); draw();
        const r = await call('/catalog'); $('px-product').disabled = false;
        if (!r.ok || !r.data.length) { fill('product', 'Nothing to show', null, true); $('px-product').disabled = true; draw(); return bad(r.ok ? 'No proxies are on sale right now.' : r.message, null, start); }
        cats = r.data; fill('product', 'Choose a proxy type', null, true); draw(); if (cats.length === 1) setCat(cats[0]);
    }
    async function setCat(c) {
        const mine = ++turn; cat = c; qty = 1; bad(''); clearFrom('plan'); fill('product', c.name, null, false, face(picOf(c.section))); wait('plan'); draw();
        const r = await call('/catalog/' + c.id + '/plans'); if (mine !== turn) return;
        if (!r.ok) { fill('plan', 'Could not load', null, true); return bad(r.message, null, () => setCat(c)); }
        plans = r.data; $('px-plan').disabled = !plans.length; fill('plan', plans.length ? 'Choose a plan' : 'Sold out', null, true); draw(); if (plans.length === 1 && plans[0].stock !== 0) setPlan(plans[0]);
    }
    async function setPlan(p) {
        const mine = ++turn; plan = p; bad(''); clearFrom('country'); fill('plan', p.name, stock(p.stock)); draw();
        if (!cat.country) { if (types().filter((t) => t.stock !== 0).length === 1) setType(types().find((t) => t.stock !== 0)); return; }
        wait('country'); const r = await call('/catalog/' + cat.id + '/plans/' + p.id + '/countries'); if (mine !== turn) return;
        if (!r.ok) { fill('country', 'Could not load', null, true); return bad(r.message, null, () => setPlan(p)); }
        countries = r.data; $('px-country').disabled = !countries.length; fill('country', countries.length ? 'Choose a country' : 'Sold out', null, true); draw();
    }
    function setCountry(c) { country = c; bad(''); clearFrom('type'); fill('country', c.name, null, false, face('globe', c.code)); draw(); const on = types().filter((t) => t.stock !== 0); if (on.length === 1) setType(on[0]); }
    function setType(t) { type = t; bad(''); fill('type', t.name, stock(t.stock)); draw(); }
    function setItem(i, place, page) { item = i; itemPlace = place; itemPage = page; bad(''); fill('item', [i.city, placeName(i.country)].filter(Boolean).join(', '), i.isp, false, face('globe', i.country)); draw(); }

    $('px-product').addEventListener('click', () => {
        openSheet('Proxy type', cats.length > 8 ? 'Search' : '');
        const show = (w) => body.replaceChildren(...cats.filter((c) => !w || c.name.toLowerCase().includes(w)).map((c) => choice(face(picOf(c.section)), c.name, c.unit === 'gb' ? 'Sold by traffic' : 'Sold by time', null, cat === c, false, () => setCat(c)))); show(''); onSearch = show;
    });
    $('px-plan').addEventListener('click', () => { openSheet('Plan'); body.append(...plans.map((p) => choice(null, p.name, stock(p.stock), p.price ? (p.types.length > 1 ? 'from ' : '') + cash(p.price) : null, plan === p, p.stock === 0, () => setPlan(p)))); });
    $('px-country').addEventListener('click', () => {
        openSheet('Country', 'Search countries');
        const show = (w) => { const rows = countries.filter((c) => c.name.toLowerCase().includes(w)); body.replaceChildren(...rows.map((c) => choice(face('globe', c.code), c.name, null, c.price ? cash(c.price) : null, country === c, !c.types.some((t) => t.stock !== 0) && cat.type, () => setCountry(c)))); if (!rows.length) body.append(el('p', 'px-none', 'No country matches.')); };
        show(''); onSearch = show;
    });
    $('px-type').addEventListener('click', () => { openSheet('Connection'); body.append(...types().map((t) => choice(null, t.name, stock(t.stock), t.price ? cash(t.price) : null, type === t, t.stock === 0, () => setType(t)))); });

    // Addresses sold one by one. Typing a country name asks the server for that country.
    const CODES = 'AE AL AR AT AU AZ BA BD BE BG BR CA CH CL CN CO CY CZ DE DK DZ EE EG ES FI FR GB GE GH GR HK HR HU ID IE IL IN IS IT JP KE KR KZ LT LU LV MA MD MX MY NG NL NO NZ PE PH PK PL PT RO RS SA SE SG SI SK TH TN TR TW UA US UZ VN ZA'.split(' ');
    $('px-item').addEventListener('click', () => {
        openSheet('Address', 'Type a country'); let place = '', page = 0, run = 0;
        async function more() {
            const mine = ++run, ghost = el('span', 'px-ghost'); body.append(ghost);
            const r = await call('/catalog/' + cat.id + '/items?page=' + page + (place ? '&country=' + place : '')); ghost.remove(); if (mine !== run || !sheet.open) return;
            if (!r.ok) return body.append(el('p', 'px-none', r.message));
            const at = page; body.append(...r.data.filter((i) => i.price).map((i) => choice(face('globe', i.country), [i.city, placeName(i.country)].filter(Boolean).join(', '), i.isp, cash(i.price), item && item.id === i.id, false, () => setItem(i, place, at))));
            if (!r.data.length) body.append(el('p', 'px-none', page ? 'That is all of them.' : 'None here right now.'));
            if (r.data.length === 50) body.append(button('pxs-more', 'Show more', (e) => { e.target.remove(); page++; more(); }));
        }
        let timer; onSearch = (w) => { clearTimeout(timer); timer = setTimeout(() => { const hit = w ? CODES.find((c) => c.toLowerCase() === w || placeName(c).toLowerCase().startsWith(w)) || '' : ''; if (hit === place) return; place = hit; page = 0; body.replaceChildren(); more(); }, 350); };
        more();
    });
    $('px-less').addEventListener('click', () => { if (qty > 1) { qty--; draw(); } });
    $('px-plus').addEventListener('click', () => { if (qty < most()) { qty++; draw(); } });

    /* ── Buying ── */

    $('px-buy').addEventListener('click', () => {
        const p = each(); if (p === null || busy || unsure) return;
        if (balance < p * qty) return bad('You need ' + cash(Math.ceil(p * qty - balance)) + ' more in your wallet.', 'funds');
        openSheet('Check before you pay'); const dl = el('dl'), row = (a, b) => { const x = el('div'); x.append(el('dt', null, a), el('dd', null, b)); dl.append(x); };
        row('Proxy', cat.name); row('Plan', plan.name); if (country) row('Country', country.name); if (type) row('Connection', type.name); if (item) row('Address', [item.city, placeName(item.country)].filter(Boolean).join(', ')); row('How many', num(qty)); row('Total', cash(p * qty));
        const acts = el('div', 'px-acts'); acts.append(button('px-go', 'Pay ' + cash(p * qty), pay), button('px-go is-soft', 'Go back', () => sheet.close()));
        body.append(dl, el('p', 'px-rule', 'Proxies cannot be returned once they are delivered.'), acts);
    });

    async function pay() {
        const p = each(); if (p === null || busy || unsure) return;   // one order at a time, whatever gets tapped
        busy = true; tap = tap || (window.crypto && crypto.randomUUID ? crypto.randomUUID() : 'px-' + Date.now() + '-' + Math.random().toString(36).slice(2, 12)); const id = tap; sheet.close(); bad(''); draw(); tap = id;
        const send = () => call('/buy', { category: cat.id, plan: plan.id, country: country ? country.id : null, type: type ? type.key : null, item: item ? item.id : null, place: item ? itemPlace || null : null, page: item ? itemPage : null, quantity: qty, expected: p * qty, request_id: id });
        let r = await send();
        if (!r.clear) { await new Promise((ok) => setTimeout(ok, 2500)); r = await send(); }   // the same order number: never a second charge
        busy = false;
        if (r.ok) { draw(); setBalance(r.data.balance); keep(r.data.order); return openOrder(r.data.order.ref, r.data); }
        if (!r.clear) { unsure = true; draw(); return bad('We did not get an answer. Reload and check My proxies before you try again.'); }
        draw(); if (r.code !== 'IN_PROGRESS') tap = null;
        if (r.code === 'INSUFFICIENT_FUNDS') return bad(r.message, 'funds');
        bad(r.message); if (r.code === 'PRICE_CHANGED' || r.code === 'NOT_AVAILABLE') { const m = r.message; await setCat(cat); bad(m); }
    }
    start();
})();
</script>
@endverbatim
@endpush