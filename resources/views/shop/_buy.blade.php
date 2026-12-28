{{-- Buy sheet, cart and receipt. Needs $products from App\Support\Shop and $balance. Every product card on the page opens it. --}}
@php
    $mset = \Illuminate\Support\Facades\Cache::get('settings') ?: [];
    $mGroupUrl = trim((string) ($mset['support.group'] ?? ''));
    $mGroupLabel = trim((string) ($mset['support.group_label'] ?? '')) ?: __('Join our group');
    $lgCart = Route::has('logs.cart');
    $lgDays = (int) \App\Support\SellerMoney::rules()->hold_days;
    $lgIcon = fn (string $d) => new \Illuminate\Support\HtmlString('<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>');
@endphp
@include('shop._sheet')

{{-- ═══════════════ Buy modal ═══════════════ --}}
<div id="modal" class="lg lg-modal" hidden>
    <div class="lg-scrim" id="modal-scrim"></div>
    <div class="lg-sheet" role="dialog" aria-modal="true" aria-labelledby="m-name">
        <i class="lg-grab" aria-hidden="true"></i>
        <button type="button" id="m-close" class="lg-close" aria-label="{{ __('Close') }}">{{ $lgIcon('<path d="m6 6 12 12M18 6 6 18"/>') }}</button>

        <div class="lg-sheet-body">
            <div class="lg-hi">
                <span id="m-flag" class="lg-sheet-ico" aria-hidden="true"></span>
                <h3 id="m-name"></h3>
                <b id="m-price" class="lg-num"></b>
                <div class="lg-tags"><span id="m-stock"></span><span>{{ __('Instant delivery') }}</span><span id="m-rate" class="is-soft"></span></div>
            </div>
            <div class="lg-who" id="m-shop">
                <span id="m-face" aria-hidden="true"></span><div><b id="m-seller"></b><small id="m-sold"></small></div>
                <a id="m-ask" href="#">{{ __('Ask') }}</a><a id="m-visit" href="#">{{ __('View store') }}</a>
            </div>
            <div id="m-about"><p class="lg-label">{{ __('Description') }}</p><p id="m-instructions" class="lg-desc"></p></div>
            <div id="m-levels" class="lg-levels" role="group" aria-label="{{ __('Bulk prices') }}" hidden></div>

            <div id="m-mode" class="lg-seg" hidden>
                <button type="button" data-mode="select" class="mode-btn">{{ __('Pick accounts') }}</button>
                <button type="button" data-mode="quantity" class="mode-btn">{{ __('Just a quantity') }}</button>
            </div>

            <div id="m-previews" hidden>
                <p class="lg-label">{{ __('Choose accounts') }} <span id="m-preview-hint"></span></p>
                <div id="m-preview-list" class="lg-rows"></div>
            </div>

            <div id="m-qty-block">
                <p class="lg-label">{{ __('Quantity') }} <span id="m-max"></span></p>
                <div class="lg-stepper">
                    <button type="button" id="m-minus" aria-label="{{ __('Less') }}">−</button>
                    <input id="m-qty" type="number" min="1" value="1" inputmode="numeric">
                    <button type="button" id="m-plus" aria-label="{{ __('More') }}">+</button>
                </div>
            </div>

            <div class="lg-deliv">
                <label>
                    <input type="radio" name="m-delivery" value="screen" checked>
                    <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6.5" y="2.5" width="11" height="19" rx="2.5"/><path d="M10.5 18.5h3"/></svg>{{ __('Show on screen') }}</span>
                </label>
                <label>
                    <input type="radio" name="m-delivery" value="file">
                    <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4M5 21h14"/></svg>{{ __('Download file') }}</span>
                </label>
            </div>

            <p id="m-error" class="lg-error" hidden></p>
        </div>

        <div class="lg-sheet-foot">
            <p id="m-hint" class="lg-hint" role="status" hidden></p>
            <div class="lg-total"><span>{{ __('You pay') }}<span id="m-count"></span></span><b id="m-total" class="lg-num"></b></div>
            <p class="lg-purse" id="m-purse"><span>{{ __('From your wallet') }}</span><span><b data-wallet-balance>{{ $balance['formatted'] }}</b> <a href="{{ route('wallet.index') }}" id="m-fund" hidden>{{ __('Add funds') }}</a></span></p>
            <div class="lg-buttons"><button type="button" id="m-add" class="lg-soft" hidden>{{ __('Add to cart') }}</button><button type="button" id="m-buy" class="lg-cta"></button></div>
            <p class="lg-safe" id="m-safe" hidden>{{ $lgIcon('<path d="M12 3 5 6v5c0 4.500 3 8 7 10 4-2 7-5.500 7-10V6z"/><path d="m9 12 2.200 2.200L15 10.500"/>') }}<span>{{ __('We hold the money for') }} {{ $lgDays }} {{ $lgDays === 1 ? __('day') : __('days') }}. {{ __('If it does not work, report it in that time.') }}</span></p>
        </div>
    </div>
</div>

{{-- ═══════════════ Cart ═══════════════ --}}
@if ($lgCart)
<button type="button" id="cart-open" class="lg-fab" aria-label="{{ __('Open cart') }}" hidden>{{ $lgIcon('<path d="M3 5h2.200l2.300 10.500h9.800L19.500 8H6M9 19.500h.01M16 19.500h.01"/>') }}<b class="lg-badge" id="cart-count"></b></button>
<div id="cart" class="lg lg-modal" hidden>
    <div class="lg-scrim" id="cart-scrim"></div>
    <div class="lg-sheet is-wide" role="dialog" aria-modal="true" aria-labelledby="c-title">
        <div class="lg-sheet-head" style="align-items:center">
            <div style="min-width:0;flex:1"><h3 id="c-title" tabindex="-1" style="outline:0">{{ __('Your cart') }}</h3></div>
            <button type="button" id="c-close" class="lg-close" aria-label="{{ __('Close') }}">{{ $lgIcon('<path d="m6 6 12 12M18 6 6 18"/>') }}</button>
        </div>
        <div class="lg-sheet-body"><div id="c-lines"></div></div>
        <div class="lg-sheet-foot">
            <div class="lg-deliv is-foot">
                <label><input type="radio" name="c-delivery" value="screen" checked><span>{{ __('Show on screen') }}</span></label>
                <label><input type="radio" name="c-delivery" value="file"><span>{{ __('Download files') }}</span></label>
            </div>
            <p id="c-error" class="lg-error is-foot" role="alert" hidden></p>
            <div class="lg-total"><span>{{ __('Total') }}</span><b id="c-total" class="lg-num"></b></div>
            <button type="button" id="c-buy" class="lg-cta"></button>
        </div>
    </div>
</div>
@endif

{{-- ═══════════════ Receipt ═══════════════ --}}
<div id="receipt" class="lg lg-modal" hidden>
    <div class="lg-scrim" id="receipt-scrim"></div>
    <div class="lg-sheet is-wide" role="dialog" aria-modal="true" aria-labelledby="r-title">
        <div class="lg-sheet-head" style="align-items:center">
            <span class="lg-success">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
            </span>
            <div style="min-width:0;flex:1">
                <h3 id="r-title">{{ __('Order delivered') }}</h3>
                <p id="r-sub" class="lg-sheet-sub"></p>
            </div>
            <button type="button" id="r-close" class="lg-close" aria-label="{{ __('Close') }}">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <div class="lg-sheet-body">
            <p id="r-care" class="lg-care" style="margin:0 0 12px" hidden><span></span> <a href="{{ Route::has('seller.reports') ? route('seller.reports') : '#' }}">{{ __('Report a problem') }}</a> <span id="r-ask" hidden>{{ __('or') }} <a href="#">{{ __('message the seller') }}</a></span></p>
            <div id="r-items"></div>
            <div id="r-file" class="lg-file" hidden>
                <b>{{ __('Your accounts are ready') }}</b>
                <p>{{ __('Kept in your orders — download again anytime.') }}</p>
                <div class="lg-pair">
                    <a id="r-download" href="#" class="lg-ghost">{{ __('.txt file') }}</a>
                    <a id="r-download-pdf" href="#" class="lg-primary">{{ __('PDF') }}</a>
                </div>
            </div>
        </div>

        <div class="lg-sheet-foot">
            <div class="lg-pair">
                <button type="button" id="r-copy-all" class="lg-ghost">{{ __('Copy all') }}</button>
                <a id="r-orders" href="{{ Route::has('orders.index') ? route('orders.index', ['tab' => 'accounts']) : '#' }}" class="lg-primary">{{ __('My orders') }}</a>
            </div>
            @if ($mGroupUrl !== '')
                <a href="{{ $mGroupUrl }}" target="_blank" rel="noopener" class="lg-group">{{ $mGroupLabel }}</a>
            @endif
        </div>
    </div>
</div>

<div id="toast" class="lg lg-toast" role="status" aria-live="polite" hidden></div>

@push('scripts')
<script>
    window.LOGS = {
        user: @json(auth()->id()),
        balance: @json($balance['amount']),
        open: @json((string) request('buy')),
        site: @json((string) config('app.name', 'Tavinzos')),
        shop: @json($inShop ?? false),
        products: @json(collect($products)->values()),
        routes: {
            show:     @json(url('/services/item')),
            items:    @json(url('/services/item')),
            purchase: @json(route('logs.store')),
            download: @json(url('/services/download')),
            cart:     @json($lgCart ? route('logs.cart') : null),
            chat:     @json(Route::has('chats.index') ? url('/chats/product') : null),
        },
    };
</script>
@verbatim
<script>
(function () {
    const cfg  = window.LOGS;
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const $    = (id) => document.getElementById(id);
    const show = (node, on) => { if (node) node.hidden = !on; };
    const CHECK = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>';

    // Overlays live in <body>: inside the scrolling page iOS would trap them
    // under the bottom nav.
    ['modal', 'cart', 'cart-open', 'receipt', 'toast'].forEach((id) => { const n = $(id); if (n) document.body.appendChild(n); });

    function el(tag, cls, text) {
        const node = document.createElement(tag);
        if (cls) node.className = cls;
        if (text != null) node.textContent = text;
        return node;
    }

    const bySlug = new Map((cfg.products || []).map((p) => [p.slug, p]));
    // Bulk prices: [{ min, price: { amount, formatted } }], smallest quantity first.
    // The whole order gets the price of the highest level it reaches.
    const levelOf = (p, n) => (p.bulk || []).reduce((best, l) => (n >= l.min && l.price.amount < best.price.amount ? l : best), { min: 1, price: p.price });
    const unitOf  = (p, n) => levelOf(p, n).price.amount;
    // Keeps the same number of decimals as the listed price.
    const money  = (p, n) => p.price.formatted.replace(/\d[\d.,]*/, (m) => {
        const d = (m.match(/\.(\d{1,2})$/) || ['', ''])[1].length;
        return (unitOf(p, n) * n).toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: Math.max(d, 2) });
    });
    const ceilingOf = (p) => (p.pre_order && p.stock === 0 ? p.max : Math.min(p.max, p.stock));

    async function api(url, options = {}) {
        const res = await fetch(url, {
            headers: {
                'Accept': 'application/json', 'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest',
            },
            ...options,
        });
        let body = {};
        try { body = await res.json(); } catch (e) {}
        if (!(res.ok && body.success !== false) && !body.message) {
            body.message = res.status === 419 ? 'Your session expired. Reload and try again.'
                : res.status === 429 ? 'A purchase is already being processed. Please wait a moment.'
                : 'Request failed. Try again.';
        }
        return { ok: res.ok && body.success !== false, status: res.status, body };
    }

    /* One id per order. It is kept only while we do not know what happened
       (no connection, server error), so trying again can never buy twice. */
    let attempt = null;
    async function buyOnce(payload, url) {
        const same = JSON.stringify(payload);
        if (!attempt || attempt.same !== same) {
            const a = crypto.getRandomValues(new Uint8Array(16));
            attempt = { same, id: Array.from(a, (x) => x.toString(16).padStart(2, '0')).join(''), again: false };
        }
        const mine = attempt;
        const res = await api(url || cfg.routes.purchase, { method: 'POST', body: JSON.stringify({ ...payload, request_id: mine.id, again: mine.again }) });
        if (res.status >= 500) { res.body.message = 'We could not confirm this order. Tap Pay to check again; you will not be charged twice.'; return res; }
        if (res.body.code === 'IN_PROGRESS' || res.body.code === 'CHECKING') return res;   // the first tap is still running: keep its id
        attempt = null;
        // Bought the same thing a moment ago: the next tap means "yes, another one".
        if (res.body.code === 'DUPLICATE') buyOnceAgain(same);
        return res;
    }
    function buyOnceAgain(same) {
        const a = crypto.getRandomValues(new Uint8Array(16));
        attempt = { same, id: Array.from(a, (x) => x.toString(16).padStart(2, '0')).join(''), again: true };
    }
    const priceOf = (p, n) => Math.round(unitOf(p, n) * n * 100) / 100;

    // "Ask the seller" is shown only on products from a seller.
    function askLink(box, link, p) {
        const on = !!(cfg.routes.chat && p && p.seller);
        show(box, on);
        if (on) link.href = cfg.routes.chat + '/' + encodeURIComponent(p.slug);
    }

    let toastTimer;
    function toast(msg, tone = 'ok') {
        const t = $('toast');
        t.textContent = msg;
        t.className = 'lg lg-toast' + (tone === 'error' ? ' is-error' : '');
        show(t, true);
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => show(t, false), 3600);
    }

    function setBalance(m) {
        if (!m) return;
        if (m.amount != null) cfg.balance = m.amount;
        document.querySelectorAll('#wallet-balance, [data-wallet-balance]').forEach((n) => { n.textContent = m.formatted; });
    }

    function lockScroll(on) { document.body.style.overflow = on ? 'hidden' : ''; }

    /* ── Bulk prices (one per account) ─────────────────── */
    function drawLevels(prefix, p, n, pick) {
        const box = $(prefix + '-levels'), hint = $(prefix + '-hint'), top = ceilingOf(p);
        const levels = (p.bulk || []).filter((l) => l.min <= top);     // only what this order can reach
        show(box, levels.length > 0);
        if (!levels.length) return show(hint, false);

        const now = levelOf(p, n), next = levels.find((l) => l.min > n && l.price.amount < now.price.amount);
        box.replaceChildren(...[{ min: 1, price: p.price }, ...levels].map((l) => {
            const b = el('button', 'lg-level' + (l.min === now.min ? ' is-on' : ''));
            b.type = 'button'; b.disabled = !pick;
            b.append(el('small', null, l.min === 1 ? '1 to ' + (levels[0].min - 1) : l.min + ' or more'), el('b', 'lg-num', l.price.formatted));
            if (pick) b.addEventListener('click', () => pick(l.min));
            return b;
        }));

        const saved = (p.price.amount - now.price.amount) * n;
        const parts = [];
        if (saved > 0) parts.push('You save ' + p.price.formatted.replace(/\d[\d.,]*/, saved.toLocaleString('en-US', { maximumFractionDigits: 2 })) + '.');
        if (n > 0 && next) parts.push('Add ' + (next.min - n) + ' more to pay ' + next.price.formatted + ' each.');
        hint.textContent = parts.join(' ');
        show(hint, parts.length > 0);
    }

    /* ── Selectable account rows (one per account) ─────── */
    function renderRows(box, items, selected, max, onChange) {
        box.replaceChildren();
        const rows = [];
        items.forEach((it) => {
            const row = el('label', 'lg-row');
            const cb = document.createElement('input');
            cb.type = 'checkbox';
            const tick = el('span', 'lg-check'); tick.innerHTML = CHECK;
            const text = el('span', 'lg-row-text');
            text.append(el('b', null, it.label || 'Account'));
            if (it.preview) text.append(el('small', null, it.preview.replace(/^https?:\/\//, '')));
            row.append(cb, tick, text);

            if (it.preview) {
                const a = el('a', 'lg-peek', 'Preview ↗');
                a.href = it.preview; a.target = '_blank'; a.rel = 'noopener noreferrer';
                a.addEventListener('click', (e) => e.stopPropagation());
                row.append(a);
            }

            cb.addEventListener('change', () => {
                if (cb.checked && selected.size >= max) {
                    cb.checked = false;
                    toast('You can pick up to ' + max + ' per order', 'error');
                    return;
                }
                cb.checked ? selected.add(it.token) : selected.delete(it.token);
                row.classList.toggle('is-on', cb.checked);
                // At the cap, fade the rest so the limit is obvious.
                rows.forEach((r) => r.row.classList.toggle('is-off', selected.size >= max && !r.cb.checked));
                onChange();
            });
            rows.push({ row, cb });
            box.append(row);
        });
    }

    async function loadRows(box, product, selected, onChange, hintEl) {
        box.innerHTML = '<p class="lg-info-msg">Loading accounts…</p>';
        if (hintEl) hintEl.textContent = '';
        box.dataset.slug = product.slug;
        let res;
        try { res = await api(cfg.routes.items + '/' + encodeURIComponent(product.slug) + '/list'); }
        catch (e) { if (box.dataset.slug === product.slug) box.innerHTML = '<p class="lg-info-msg bad">Could not load accounts.</p>'; return; }
        if (box.dataset.slug !== product.slug) return;   // another product was opened meanwhile
        if (!res.ok) { box.replaceChildren(el('p', 'lg-info-msg bad', res.body.message || 'Unavailable')); return; }

        const items = res.body.data.items || [];
        if (!items.length) { box.innerHTML = '<p class="lg-info-msg">No accounts available right now.</p>'; return; }

        const max = Math.max(1, Number(res.body.data.max || product.max || items.length));
        if (hintEl) hintEl.textContent = items.length + ' available · up to ' + max;
        renderRows(box, items, selected, max, onChange);
    }

    /* ── Buy modal ──────────────────────────────────────────────── */
    let current = null;
    const modalTokens = new Set();
    let buyMode = 'quantity';
    let buying = false;

    function setMode(mode) {
        buyMode = mode;
        document.querySelectorAll('#modal .mode-btn').forEach((b) => b.classList.toggle('is-on', b.dataset.mode === mode));
        show($('m-previews'), mode === 'select');
        show($('m-qty-block'), mode === 'quantity');
        if (mode === 'quantity' && current) {
            const c = ceilingOf(current);
            $('m-qty').max = c;
            if ((parseInt($('m-qty').value, 10) || 1) > c) $('m-qty').value = c;
            $('m-max').textContent = 'Max ' + c;
        }
        recalc();
    }
    document.querySelectorAll('#modal .mode-btn').forEach((b) => b.addEventListener('click', () => setMode(b.dataset.mode)));

    function openModal(slug) {
        const p = bySlug.get(slug);
        if (!p) return;
        current = p;
        modalTokens.clear();

        $('m-name').textContent = p.name;
        $('m-stock').textContent = p.stock.toLocaleString() + ' available';
        show($('m-rate'), !!p.rating); $('m-rate').textContent = p.rating ? '★ ' + p.rating + ' (' + p.reviews + ')' : '';

        // Who sells it
        const s = p.shop, face = $('m-face'); face.replaceChildren();
        if (s && s.photo) { const i = document.createElement('img'); i.src = s.photo; i.alt = ''; face.append(i); } else face.textContent = (s ? s.letter : cfg.site.slice(0, 1)).toUpperCase();
        $('m-seller').textContent = s ? s.name : cfg.site;
        $('m-sold').textContent = s ? [s.sold ? s.sold.toLocaleString() + ' sold' : 'New seller', s.rating ? s.rating + ' stars' : ''].filter(Boolean).join(', ') : 'Our own stock' + (p.sold ? ', ' + p.sold.toLocaleString() + ' sold' : '');
        show($('m-visit'), !!s && !cfg.shop); if (s) $('m-visit').href = s.url;
        askLink($('m-ask'), $('m-ask'), p); show($('m-safe'), !!s);

        const fs = $('m-flag');
        fs.replaceChildren();
        // The same picture or logo as on the card
        const pic = document.querySelector('.pc[data-slug="' + CSS.escape(p.slug) + '"] .pc-pic');
        if (pic) fs.append(...[...pic.children].map((n) => n.cloneNode(true)));

        const about = [p.description, p.instructions].filter(Boolean).join('\n\n');
        $('m-instructions').textContent = about; show($('m-about'), !!about);

        const c = ceilingOf(p);
        $('m-qty').max = c;
        $('m-qty').value = 1;
        $('m-max').textContent = 'Max ' + c;
        show($('m-error'), false);

        if (p.has_previews || p.previewable) {
            show($('m-mode'), !p.previewable);      // some products can only be picked by hand
            setMode('select');
            loadRows($('m-preview-list'), p, modalTokens, recalc, $('m-preview-hint'));
        } else {
            show($('m-mode'), false);
            show($('m-previews'), false);
            show($('m-qty-block'), true);
            buyMode = 'quantity';
        }

        recalc();
        show($('modal'), true);
        lockScroll(true);
        document.querySelector('#modal .lg-sheet-body').scrollTop = 0; $('m-close').focus({ preventScroll: true });
    }

    function closeModal() { if (buying) return; show($('modal'), false); lockScroll(false); }

    function recalc() {
        if (!current) return;
        const btn = $('m-buy');
        let q;
        if (buyMode === 'select') {
            q = modalTokens.size;
            btn.disabled = q === 0 || buying;
            btn.textContent = q === 0 ? 'Choose accounts' : 'Pay ' + money(current, q);
        } else {
            const c = ceilingOf(current);
            q = parseInt($('m-qty').value, 10);
            if (isNaN(q) || q < 1) q = 1;
            if (q > c) q = c;
            if ($('m-qty').value !== '') $('m-qty').value = q;   // let the box be empty while typing
            btn.disabled = buying || c < 1;
            btn.textContent = 'Pay ' + money(current, q);
        }
        if (buying) btn.textContent = 'Processing…';
        if ($('m-add')) { show($('m-add'), !!cfg.routes.cart && !(current.pre_order && current.stock === 0)); $('m-add').disabled = btn.disabled; }
        $('m-total').textContent = money(current, q);
        $('m-price').textContent = levelOf(current, q).price.formatted;
        $('m-count').textContent = ', ' + q + (q === 1 ? ' item' : ' items');
        const short = priceOf(current, q) > cfg.balance + .001; $('m-purse').classList.toggle('is-short', short); show($('m-fund'), short);
        drawLevels('m', current, q, buyMode === 'quantity' && !buying ? (n) => { $('m-qty').value = n; recalc(); } : null);
    }

    document.querySelectorAll('[data-buy]').forEach((btn) => {
        btn.addEventListener('click', () => openModal(btn.dataset.buy));
    });
    $('m-close').addEventListener('click', closeModal);
    $('modal-scrim').addEventListener('click', closeModal);
    $('m-minus').addEventListener('click', () => { $('m-qty').value = Math.max(1, (parseInt($('m-qty').value, 10) || 1) - 1); recalc(); });
    $('m-plus').addEventListener('click',  () => { $('m-qty').value = (parseInt($('m-qty').value, 10) || 1) + 1; recalc(); });
    $('m-qty').addEventListener('input', recalc);
    $('m-qty').addEventListener('blur', () => { if ($('m-qty').value === '') { $('m-qty').value = 1; recalc(); } });

    $('m-buy').addEventListener('click', async () => {
        // One purchase at a time from this page, however fast the taps.
        if (!current || buying) return;
        if (buyMode === 'select' && modalTokens.size === 0) {
            $('m-error').textContent = 'Select at least one account, or switch to Just a quantity.';
            return show($('m-error'), true);
        }

        const delivery = document.querySelector('input[name="m-delivery"]:checked').value;
        const payload = buyMode === 'select'
            ? { slug: current.slug, tokens: [...modalTokens], delivery, expected: priceOf(current, modalTokens.size) }
            : { slug: current.slug, quantity: parseInt($('m-qty').value, 10) || 1, delivery, expected: priceOf(current, parseInt($('m-qty').value, 10) || 1) };

        buying = true;
        $('m-buy').classList.add('is-busy');
        show($('m-error'), false);
        recalc();

        let res = null;
        try { res = await buyOnce(payload); }
        catch (e) { /* handled below */ }
        finally { buying = false; $('m-buy').classList.remove('is-busy'); recalc(); }

        if (!res) { $('m-error').textContent = 'No connection. Tap Pay to try again; you will not be charged twice.'; return show($('m-error'), true); }
        if (!res.ok) { $('m-error').textContent = res.body.message || 'Purchase failed.'; return show($('m-error'), true); }

        setBalance(res.body.data.balance);
        show($('modal'), false);
        openReceipt(res.body.data, delivery, current);
    });

    /* ── Cart: kept on this device until it is paid ─────────────── */
    // slug -> a quantity, or the list of accounts that were picked by hand.
    const cart = new Map(), CART_KEY = 'lg-cart-' + (cfg.user || 0);
    let paying = false;
    const howMany = (v) => (Array.isArray(v) ? v.length : v);
    const inCart  = () => [...cart].map(([slug, v]) => ({ p: bySlug.get(slug), v, n: howMany(v) }));
    const plural  = (n, one) => n + ' ' + one + (n === 1 ? '' : 's');

    function readCart() {
        cart.clear();
        let saved = []; try { saved = JSON.parse(localStorage.getItem(CART_KEY)) || []; } catch (e) {}
        let changed = false;
        (Array.isArray(saved) ? saved : []).forEach(([slug, v]) => {
            const p = bySlug.get(slug), top = p ? ceilingOf(p) : 0;
            if (!p || top < 1 || !howMany(v)) { changed = true; return; }          // gone or sold out since
            const now = Array.isArray(v) ? v.slice(0, top) : Math.min(Math.max(1, Number(v) || 1), top);
            if (howMany(now) !== howMany(v)) changed = true;
            cart.set(slug, now);
        });
        return changed;
    }
    function saveCart() {
        try { localStorage.setItem(CART_KEY, JSON.stringify([...cart])); } catch (e) {}
        drawCart();
    }
    /* Adds a number of accounts, or accounts picked by hand. Says so, and never goes over the limit. */
    function addToCart(p, what) {
        const top = Math.min(ceilingOf(p), 500), had = cart.get(p.slug);
        if (!cart.has(p.slug) && cart.size >= 20) return toast('A cart holds up to 20 products. Check out first.', 'error'), false;
        let next;
        if (Array.isArray(what)) next = [...new Set([...(Array.isArray(had) ? had : []), ...what])];
        else if (Array.isArray(had)) return toast('You picked accounts of this one by hand. Open it to pick more.', 'error'), false;
        else next = (had || 0) + what;
        if (howMany(next) > top) return toast('You can take up to ' + top + ' of this one', 'error'), false;
        cart.set(p.slug, next); saveCart();
        toast('Added. ' + howMany(next) + ' in your cart');
        return true;
    }
    function drawCart() {
        if (!cfg.routes.cart) return;
        const rows = inCart(), count = rows.reduce((a, r) => a + r.n, 0);
        show($('cart-open'), count > 0); $('cart-count').textContent = count > 99 ? '99+' : count;
        $('cart-open').setAttribute('aria-label', 'Open cart, ' + plural(count, 'item'));
        document.querySelectorAll('[data-add]').forEach((b) => {
            const n = howMany(cart.get(b.dataset.add) || 0), s = b.querySelector('b');
            b.classList.toggle('is-in', n > 0); show(s, n > 0); s.textContent = n;
        });

        const lines = $('c-lines'); lines.replaceChildren();
        rows.forEach(({ p, v, n }) => {
            const line = el('div', 'lg-line'), act = el('div', 'lg-line-do'), unit = levelOf(p, n), off = unit.min > 1;
            const btn = (text, label, on, cls) => { const b = el('button', cls, text); b.type = 'button'; b.setAttribute('aria-label', label + ': ' + p.name); b.disabled = paying; b.addEventListener('click', on); return b; };
            const set = (x) => { x < 1 ? cart.delete(p.slug) : cart.set(p.slug, x); show($('c-error'), false); saveCart(); };
            const drop = btn('', 'Remove', () => set(0), 'is-drop'); drop.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M5 7h14M10 7V4.500h4V7M7 7l1 13h8l1-13"/></svg>';
            act.append(drop);
            if (Array.isArray(v)) act.append(el('span', null, String(n)));
            else {
                const less = btn('−', 'One less', () => set(n - 1)), more = btn('+', 'One more', () => set(n + 1));
                less.disabled = paying || n <= 1; more.disabled = paying || n >= Math.min(ceilingOf(p), 500);
                act.append(less, el('span', null, String(n)), more);
            }
            line.append(el('b', null, p.name), el('b', 'lg-num', money(p, n)), el('small', null, unit.price.formatted + ' each' + (off ? ', bulk price' : '') + (Array.isArray(v) ? ', picked by you' : '')), act);
            lines.append(line);
        });
        if (!rows.length) { const e = el('div', 'lg-empty'); e.append(el('b', null, 'Your cart is empty'), el('p', null, 'Press the cart button on a product to add it.')); lines.append(e); }

        const sum = cartTotal(rows), buy = $('c-buy');
        $('c-total').textContent = rows.length ? rows[0].p.price.formatted.replace(/\d[\d.,]*/, (m) => { const d = (m.match(/\.(\d{1,2})$/) || ['', ''])[1].length; return sum.toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: Math.max(d, 2) }); }) : '';
        buy.disabled = !rows.length || paying; buy.classList.toggle('is-busy', paying);
        buy.textContent = paying ? 'Processing…' : rows.length ? 'Pay for ' + plural(count, 'item') : 'Nothing to pay';
    }
    const cartTotal = (rows) => Math.round(rows.reduce((a, r) => a + priceOf(r.p, r.n), 0) * 100) / 100;

    if (cfg.routes.cart) {
        const openCart = () => { drawCart(); show($('c-error'), false); show($('cart'), true); lockScroll(true); $('c-title').focus({ preventScroll: true }); };
        const closeCart = () => { if (paying) return; show($('cart'), false); lockScroll(false); };
        $('cart-open').addEventListener('click', openCart);
        $('c-close').addEventListener('click', closeCart); $('cart-scrim').addEventListener('click', closeCart);
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && $('receipt').hidden) closeCart(); });

        // On a card: adds one. Products whose accounts are picked by hand open the list first.
        document.querySelectorAll('[data-add]').forEach((b) => b.addEventListener('click', () => { const p = bySlug.get(b.dataset.add); if (p) p.previewable ? openModal(p.slug) : addToCart(p, 1); }));
        $('m-add').addEventListener('click', () => { if (current && !buying && addToCart(current, buyMode === 'select' ? [...modalTokens] : parseInt($('m-qty').value, 10) || 1)) closeModal(); });

        $('c-buy').addEventListener('click', async () => {
            const rows = inCart(); if (!rows.length || paying) return;
            const delivery = document.querySelector('input[name="c-delivery"]:checked').value;
            paying = true; show($('c-error'), false); drawCart();
            let res = null;
            try { res = await buyOnce({ items: rows.map(({ p, v }) => (Array.isArray(v) ? { slug: p.slug, tokens: v } : { slug: p.slug, quantity: v })), expected: cartTotal(rows) }, cfg.routes.cart); }
            catch (e) { /* handled below */ }
            paying = false;
            if (!res || !res.ok) {
                drawCart(); $('c-error').textContent = res ? res.body.message || 'Purchase failed.' : 'No connection. Press Pay to try again; you will not be charged twice.';
                return show($('c-error'), true);
            }
            cart.clear(); saveCart(); setBalance(res.body.data.balance);
            show($('cart'), false); openCartReceipt(res.body.data, delivery);
        });
        // The same cart in another tab
        window.addEventListener('storage', (e) => { if (e.key === CART_KEY && !paying) { readCart(); drawCart(); } });
        if (readCart()) { saveCart(); toast('Your cart was updated: something in it sold out.'); } else drawCart();
    }

    function openCartReceipt(data, delivery) {
        const list = $('r-items'); list.replaceChildren(); show(list, true); show($('r-file'), false);
        receiptItems = data.orders.flatMap((o) => o.items);
        $('r-sub').textContent = plural(data.orders.length, 'product') + ', ' + data.total.formatted;
        show($('r-care'), !!data.days); show($('r-ask'), false);
        if (data.days) $('r-care').querySelector('span').textContent = 'Some of these came from other sellers. Check them now: you have ' + plural(data.days, 'day') + ' to report a problem and ask for your money back.';
        data.orders.forEach((o) => {
            const t = el('p', 'lg-got', o.product); t.append(el('small', null, o.quantity + ' for ' + o.total.formatted + (o.seller ? ', sold by ' + o.seller : ''))); list.append(t);
            if (delivery === 'file') {
                const pair = el('div', 'lg-pair'), url = cfg.routes.download + '/' + encodeURIComponent(o.ref);
                [['.txt file', url, 'lg-ghost'], ['PDF', url + '?format=pdf', 'lg-primary']].forEach(([text, href, cls]) => { const a = el('a', cls, text); a.href = href; pair.append(a); });
                list.append(pair);
            } else o.items.forEach((content, i) => list.append(accountBox(content, i)));
        });
        show($('receipt'), true); lockScroll(true);
    }

    /* ── Receipt ────────────────────────────────────────────────── */
    let receiptItems = [];

    function accountBox(content, i) {
        const box = el('div', 'lg-acc'), head = el('div', 'lg-acc-head'), copy = el('button', null, 'Copy');
        copy.type = 'button';
        copy.addEventListener('click', async () => {
            try { await navigator.clipboard.writeText(content); toast('Copied'); copy.textContent = 'Copied'; }
            catch (e) { toast('Could not copy', 'error'); }
        });
        head.append(el('span', null, 'Account ' + (i + 1)), copy); box.append(head, el('pre', null, content));
        return box;
    }

    function openReceipt(data, delivery, product) {
        receiptItems = data.items || [];
        $('r-sub').textContent = data.quantity + ' × ' + (data.product || 'Accounts') + ' · ' + data.total.formatted;
        const list = $('r-items');
        list.replaceChildren();
        show($('r-care'), !!data.seller);
        askLink($('r-ask'), $('r-ask').querySelector('a'), product);
        if (data.seller) $('r-care').querySelector('span').textContent = 'Sold by ' + data.seller.name + '. Check it now: you have ' + data.seller.days + (data.seller.days === 1 ? ' day' : ' days') + ' to report a problem and ask for your money back.';

        if (delivery === 'file') {
            show(list, false);
            show($('r-file'), true);
            const dl = cfg.routes.download + '/' + encodeURIComponent(data.ref);
            $('r-download').href = dl;
            $('r-download-pdf').href = dl + '?format=pdf';
        } else {
            show($('r-file'), false);
            show(list, true);
            receiptItems.forEach((content, i) => list.append(accountBox(content, i)));
        }
        show($('receipt'), true);
        lockScroll(true);
    }

    function closeReceipt() {
        show($('receipt'), false);
        lockScroll(false);
        setTimeout(() => window.location.reload(), 150);   // stock changed — keep counts honest
    }
    $('r-close').addEventListener('click', closeReceipt);
    $('receipt-scrim').addEventListener('click', closeReceipt);
    $('r-copy-all').addEventListener('click', async () => {
        if (!receiptItems.length) return;
        try { await navigator.clipboard.writeText(receiptItems.join('\n\n' + '─'.repeat(40) + '\n\n')); toast('All copied'); }
        catch (e) { toast('Could not copy', 'error'); }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        if (!$('receipt').hidden) return closeReceipt();
        closeModal();
    });

    // Opened from Home or a shared link: /logs?buy=product
    if (cfg.open) { if (bySlug.has(cfg.open)) openModal(cfg.open); else toast('That product just sold out', 'error'); history.replaceState(null, '', location.pathname); }
})();
</script>
@endverbatim
@endpush