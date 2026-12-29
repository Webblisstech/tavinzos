@extends('layouts.admin')

@section('title', __('Websites'))

@section('header')
    <div class="wa-h"><div><h2>{{ __('Websites') }}</h2><p>{{ __('Add ready-made websites, set your price, and look after orders.') }}</p></div><button type="button" id="wa-new">{{ __('Add a website') }}</button></div>
@endsection

@section('content')
<style>
.wa-h{display:flex;align-items:center;justify-content:space-between;gap:12px}.wa-h h2{margin:0;font-size:24px;font-weight:800;letter-spacing:-.04em;line-height:1.2;color:var(--ad-i)}.wa-h p{margin:3px 0 0;font-size:13px;color:var(--ad-m)}.wa-h button{flex:none;height:42px;padding:0 17px;border:0;border-radius:21px;background:var(--ad-o);color:#fff;font:inherit;font-size:13px;font-weight:700;cursor:pointer}
.wa,.wae{color:var(--ad-i);font-size:13px;line-height:1.5}.wa *,.wae *{box-sizing:border-box}.wa [hidden],.wae [hidden]{display:none!important}.wa :is(p,h3),.wae :is(p,h3){margin:0}.wa button,.wae button{font:inherit;cursor:pointer;-webkit-tap-highlight-color:transparent}
:is(.wa,.wae,.wa-h) :is(button,input,textarea,a):focus-visible{outline:2px solid var(--ad-o);outline-offset:2px}
@keyframes wa-in{from{opacity:0;translate:0 12px}}
.wa-top{display:grid;grid-template-columns:repeat(3,1fr);padding:18px 6px;border-radius:24px;background:var(--ad-night);color:#fff;animation:wa-in .4s var(--ad-ease) both}.wa-top div{min-width:0;padding:0 14px}.wa-top div+div{border-left:1px solid rgba(255,255,255,.14)}.wa-top b{display:block;overflow:hidden;font-size:20px;font-weight:800;letter-spacing:-.03em;text-overflow:ellipsis;white-space:nowrap}.wa-top small{font-size:12px;color:rgba(255,255,255,.72)}
.wa-tabs{display:flex;gap:7px;margin:16px 0 12px}.wa-tabs button{height:40px;padding:0 17px;border:1.5px solid var(--ad-l);border-radius:20px;background:var(--ad-s);color:var(--ad-i);font-size:13px;font-weight:700}.wa-tabs button[aria-pressed=true]{border-color:var(--ad-o);background:var(--ad-o);color:#fff}
.wa-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,310px),1fr));gap:11px}
.wa-card{display:flex;gap:13px;min-width:0;padding:12px;border:1px solid var(--ad-l);border-radius:21px;background:var(--ad-s)}.wa-card>img,.wa-card>i{flex:none;display:block;width:92px;height:92px;max-width:none;border-radius:14px;background:var(--ad-ot);object-fit:cover;object-position:top}.wa-card>div{flex:1;min-width:0}.wa-card b{display:block;overflow:hidden;font-size:14px;font-weight:700;text-overflow:ellipsis;white-space:nowrap}.wa-card small{display:block;overflow:hidden;font-size:12px;color:var(--ad-m);text-overflow:ellipsis;white-space:nowrap}
.wa-act{display:flex;gap:7px;margin-top:9px}.wa-act button{height:34px;padding:0 13px;border:0;border-radius:17px;background:var(--ad-f);color:var(--ad-i);font-size:12.5px;font-weight:700}.wa-act .is-main{background:var(--ad-ot);color:var(--ad-od)}.wa-act .is-live{background:var(--ad-okt);color:var(--ad-ok)}
.wa-ord{margin-bottom:10px;padding:15px 16px;border:1px solid var(--ad-l);border-radius:21px;background:var(--ad-s)}.wa-ord.is-late{border-color:var(--ad-warn)}.wa-o1{display:flex;gap:12px;align-items:flex-start}.wa-o1>div{flex:1;min-width:0}.wa-o1 b{display:block;font-size:14px;font-weight:700;overflow-wrap:anywhere}.wa-o1 small{font-size:12px;color:var(--ad-m);overflow-wrap:anywhere}
.wa-tag{flex:none;padding:3px 11px;border-radius:12px;background:var(--ad-f);color:var(--ad-m);font-size:12px;font-weight:700}.is-waiting .wa-tag{background:var(--ad-ot);color:var(--ad-od)}.is-processing .wa-tag{background:var(--ad-warnt);color:var(--ad-warn)}.is-done .wa-tag{background:var(--ad-okt);color:var(--ad-ok)}
.wa-dl{display:grid;gap:5px;margin:11px 0 0;padding:11px 14px;border-radius:15px;background:var(--ad-f)}.wa-dl div{display:flex;gap:12px}.wa-dl dt{flex:0 0 84px;color:var(--ad-m)}.wa-dl dd{min-width:0;margin:0;font-weight:600;overflow-wrap:anywhere;white-space:pre-line}.wa-dl a{color:var(--ad-od)}
.wa-none{padding:34px 22px;border:1.5px dashed var(--ad-l);border-radius:22px;text-align:center;color:var(--ad-m)}.wa-none b{display:block;margin-bottom:3px;font-size:15px;color:var(--ad-i)}
.wae{position:fixed;inset:0 0 0 auto;width:min(560px,100%);max-width:none;height:100%;max-height:none;margin:0 0 0 auto;padding:0;border:0;background:var(--ad-s)}.wae[open]{display:flex;flex-direction:column;animation:wa-in .25s var(--ad-ease)}.wae::backdrop{background:rgba(20,10,6,.55)}.wae.is-small{inset:0;width:min(420px,calc(100% - 28px));height:max-content;max-height:90vh;margin:auto;border-radius:26px}
.wae-top{display:flex;align-items:center;gap:10px;flex:none;padding:calc(14px + env(safe-area-inset-top,0px)) 14px 12px 18px;border-bottom:1px solid var(--ad-l)}.wae-top h3{flex:1;min-width:0;font-size:17px;font-weight:800;letter-spacing:-.03em;color:var(--ad-i)}.wae-top button{height:38px;padding:0 15px;border:0;border-radius:19px;background:var(--ad-f);color:var(--ad-i);font-size:13px;font-weight:700}
.wae-body{flex:1;min-height:0;padding:16px 18px;overflow-y:auto;overscroll-behavior:contain}.wae-foot{flex:none;padding:12px 18px calc(14px + env(safe-area-inset-bottom,0px));border-top:1px solid var(--ad-l)}
.wa-f{display:block;margin:0 0 15px}.wa-f>b{display:flex;justify-content:space-between;gap:8px;margin-bottom:6px;font-size:13px;font-weight:700}.wa-f>b small{font-weight:500;color:var(--ad-m)}.wa-f>small{display:block;margin-top:5px;font-size:12px;color:var(--ad-m)}
.wae .wa-inp{display:block;width:100%;height:46px;margin:0;padding:0 14px;border:1.5px solid var(--ad-l);border-radius:14px;background:var(--ad-s);color:var(--ad-i);font:inherit;font-size:16px;box-shadow:none}.wae textarea.wa-inp{height:auto;min-height:96px;padding:11px 14px;line-height:1.5;resize:vertical}@media(min-width:640px){.wae .wa-inp{font-size:14px}}
.wa-two{display:grid;grid-template-columns:1fr 1fr;gap:0 11px}.wa-pics{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}.wa-pic{position:relative;overflow:hidden;aspect-ratio:4/3;border-radius:14px;background:var(--ad-f)}.wa-pic img{display:block;width:100%;height:100%;max-width:none;object-fit:cover;object-position:top}.wa-pic button{position:absolute;right:5px;top:5px;height:28px;padding:0 10px;border:0;border-radius:14px;background:rgba(20,10,6,.78);color:#fff;font-size:11.5px;font-weight:700}.wa-pic em{position:absolute;left:5px;bottom:5px;padding:2px 8px;border-radius:9px;background:var(--ad-o);color:#fff;font-size:10.5px;font-style:normal;font-weight:700}
.wa-add{display:grid;place-items:center;aspect-ratio:4/3;border:1.5px dashed var(--ad-l);border-radius:14px;background:none;color:var(--ad-od);font-size:12.5px!important;font-weight:700!important}.wa-file{display:flex;align-items:center;gap:11px;padding:11px 13px;border:1.5px dashed var(--ad-l);border-radius:16px}.wa-file div{flex:1;min-width:0}.wa-file b{display:block;overflow:hidden;font-weight:700;text-overflow:ellipsis;white-space:nowrap}.wa-file small{font-size:12px;color:var(--ad-m)}.wa-file button{flex:none;height:36px;padding:0 14px;border:0;border-radius:18px;background:var(--ad-ot);color:var(--ad-od);font-size:12.5px;font-weight:700}
.wa-bar{height:6px;margin-top:9px;overflow:hidden;border-radius:3px;background:var(--ad-f)}.wa-bar i{display:block;width:0;height:100%;background:var(--ad-o);transition:width .3s}
.wa-on{display:flex;align-items:center;gap:12px;margin:0;padding:13px 14px;border-radius:16px;background:var(--ad-f);cursor:pointer}.wa-on span{flex:1}.wa-on b{display:block;font-weight:700}.wa-on small{font-size:12px;color:var(--ad-m)}.wa-on input{flex:none;width:22px!important;height:22px!important;margin:0;accent-color:var(--ad-o)}
.wa-go{display:block;width:100%;min-height:48px;border:0;border-radius:24px;background:var(--ad-o);color:#fff;font-size:14px!important;font-weight:700!important}.wa-go:disabled{opacity:.6;cursor:progress}.wa-del{display:block;width:100%;height:42px;margin-top:6px;border:0;background:none;color:var(--ad-m);font-size:13px!important;font-weight:600!important}.wa-say{margin-bottom:10px!important;padding:11px 14px;border-radius:14px;background:var(--ad-warnt);color:var(--ad-warn);font-weight:650}
@media(max-width:480px){.wa-top div{padding:0 11px}.wa-top b{font-size:17px}.wa-h p{display:none}}@media(prefers-reduced-motion:reduce){.wa *,.wae{animation:none!important;transition:none!important}}
</style>

<div class="wa">
    <div class="wa-top"><div><b>{{ number_format($stats['open']) }}</b><small>{{ __('to set up') }}</small></div><div><b>{{ number_format($stats['sold']) }}</b><small>{{ __('sold') }}</small></div><div><b>{{ $stats['money'] }}</b><small>{{ __('earned') }}</small></div></div>
    <div class="wa-tabs"><button type="button" data-tab="sites">{{ __('Websites') }} {{ $sites->count() ?: '' }}</button><button type="button" data-tab="orders">{{ __('Orders') }} {{ $orders->count() ?: '' }}</button></div>
    <div id="wa-sites" class="wa-grid"></div>
    <div id="wa-orders" hidden></div>
</div>
<dialog class="wae" id="wa-box" aria-labelledby="wa-bt"><div class="wae-top"><h3 id="wa-bt" tabindex="-1" autofocus></h3><button type="button" id="wa-x">{{ __('Close') }}</button></div><div class="wae-body" id="wa-bb"></div><div class="wae-foot" id="wa-bf"></div></dialog>

<script>window.WA = {{ \Illuminate\Support\Js::from(['sites' => $sites, 'orders' => $orders, 'symbol' => $symbol, 'piece' => $piece, 'csrf' => csrf_token(), 'save' => route('admin.websites.save'), 'picture' => route('admin.websites.picture'), 'upload' => route('admin.websites.upload'), 'base' => url('/admin/websites')]) }};</script>
@verbatim
<script>
(() => {
    const $ = (id) => document.getElementById(id), box = $('wa-box'), bb = $('wa-bb'), bf = $('wa-bf');
    const el = (tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text !== undefined && text !== null) n.textContent = text; return n; };
    const button = (cls, text, act) => { const b = el('button', cls, text); b.type = 'button'; b.addEventListener('click', act); return b; }, cash = (n) => WA.symbol + Number(n).toLocaleString('en-US'), mb = (n) => (n < 1048576 ? Math.max(1, Math.round(n / 1024)) + ' KB' : (n / 1048576).toFixed(1) + ' MB');
    async function post(url, data) {
        const form = data instanceof FormData, r = await fetch(url, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': WA.csrf, ...(form ? {} : { 'Content-Type': 'application/json' }) }, body: form ? data : JSON.stringify(data || {}) }).catch(() => null);
        if (!r) return { lost: true, message: 'Could not reach the server. Check your connection.' };
        const b = await r.json().catch(() => ({}));
        if (r.status === 401 || r.status === 419) return { message: 'You were signed out. Reload the page and log in.' };
        if (r.status === 413) return { big: true, message: 'Your hosting refused the upload because it is too big.' };
        return r.ok ? { ...b, ok: true } : { lost: r.status >= 502, message: b.errors ? Object.values(b.errors)[0][0] : b.message || 'That did not work. Please try again.' };
    }
    const say = (t) => { bf.querySelector('.wa-say')?.remove(); if (t) { const p = el('p', 'wa-say', t); p.setAttribute('role', 'alert'); bf.prepend(p); } };
    let dirty = false, sending = false;
    function open(title, small) { $('wa-bt').textContent = title; box.classList.toggle('is-small', !!small); bb.replaceChildren(); bf.replaceChildren(); dirty = false; if (!box.open) box.showModal(); bb.scrollTop = 0; }
    function shut() { if (sending) return say('The file is still uploading. Wait for it to finish.'); if (dirty && !window.confirm('Close without saving?')) return; dirty = false; box.close(); }
    $('wa-x').addEventListener('click', shut); box.addEventListener('cancel', (e) => { e.preventDefault(); shut(); });
    addEventListener('beforeunload', (e) => { if (sending || dirty) e.preventDefault(); });
    const again = (tab) => { dirty = sending = false; location.hash = tab; location.reload(); };

    /* ── Lists ── */
    function show(tab) { ['sites', 'orders'].forEach((t) => { $('wa-' + t).hidden = t !== tab; document.querySelector('[data-tab=' + t + ']').setAttribute('aria-pressed', t === tab); }); }
    document.querySelectorAll('[data-tab]').forEach((b) => b.addEventListener('click', () => { show(b.dataset.tab); history.replaceState(null, '', '#' + b.dataset.tab); }));
    show(location.hash === '#orders' ? 'orders' : 'sites');
    const none = (a, b) => { const n = el('div', 'wa-none'); n.append(el('b', null, a), b); return n; };
    if (!WA.sites.length) $('wa-sites').append(none('No websites yet', 'Press Add a website to put up the first one.'));
    WA.sites.forEach((s) => {
        const c = el('article', 'wa-card'), d = el('div'), a = el('div', 'wa-act'); let pic = el('i'); if (s.pictures[0]) { pic = el('img'); pic.src = s.pictures[0].url; pic.alt = ''; }
        const price = [s.file_price && cash(s.file_price) + ' files', s.setup_price && cash(s.setup_price) + ' setup'].filter(Boolean).join(', ') || 'No price yet';
        d.append(el('b', null, s.name), el('small', null, price), el('small', null, s.lost ? 'Its file is missing. Upload it again.' : s.sold ? s.sold + ' sold, ' + s.money : 'None sold yet'));
        const on = button(s.active ? 'is-live' : '', s.active ? 'On sale' : 'Hidden', async () => { on.disabled = true; const r = await post(WA.base + '/' + s.id + '/toggle'); on.disabled = false; if (!r.ok) { open(s.name, true); bb.append(el('p', null, r.message)); return; } s.active = r.active; on.className = r.active ? 'is-live' : ''; on.textContent = r.active ? 'On sale' : 'Hidden'; });
        a.append(button('is-main', 'Edit', () => edit(s)), on); d.append(a); c.append(pic, d); $('wa-sites').append(c);
    });
    const WORD = { waiting: 'New', processing: 'Working on it', done: 'Done', refunded: 'Refunded' };
    if (!WA.orders.length) $('wa-orders').append(none('No orders yet', 'When a customer buys, it shows here.'));
    WA.orders.forEach((o) => {
        const c = el('article', 'wa-ord is-' + o.status + (o.late ? ' is-late' : '')), t = el('div', 'wa-o1'), d = el('div'), dl = el('dl', 'wa-dl'), a = el('div', 'wa-act');
        d.append(el('b', null, (o.kind === 'setup' ? 'Set up: ' : 'Files: ') + o.name), el('small', null, o.total + ', ' + o.user + ', ' + o.at + (o.late ? '. This one is late.' : ''))); t.append(d, el('span', 'wa-tag', WORD[o.status] || o.status));
        [['Email', o.email], ['Name on it', o.business], ['Address', o.domain], ['Contact', o.contact], ['Notes', o.notes], ['Online at', o.live], ['Your message', o.reply], ['Downloads', o.kind === 'files' ? String(o.downloads) : ''], ['Order', o.ref]].filter((r) => r[1]).forEach(([k, v]) => { const x = el('div'), dd = el('dd'); if (k === 'Online at' && /^https?:/.test(v)) { const l = el('a', null, v); l.href = v; l.target = '_blank'; l.rel = 'noopener noreferrer'; dd.append(l); } else dd.textContent = v; x.append(el('dt', null, k), dd); dl.append(x); });
        if (o.status === 'waiting') a.append(button('is-main', 'Start', () => act(o, 'start')));
        if (o.status === 'waiting' || o.status === 'processing') a.append(button(o.status === 'processing' ? 'is-main' : '', 'It is online', () => act(o, 'finish')));
        if (o.kind === 'setup' && o.status !== 'refunded') a.append(button('', 'Message', () => act(o, 'reply')));
        if (o.status !== 'refunded') a.append(button('', 'Refund', () => act(o, 'refund')));
        c.append(t, dl); if (a.children.length) { a.style.flexWrap = 'wrap'; c.append(a); } $('wa-orders').append(c);
    });

    function act(o, to) {
        const W = { start: ['Start on this one?', 'The customer can no longer cancel it by themselves.', 'Start'], finish: ['Is it online?', 'We email the customer that it is ready.', 'Yes, it is online'], refund: ['Refund ' + o.total + '?', 'All the money goes back to the wallet of ' + o.user + '. This cannot be undone.' + (o.kind === 'files' && o.downloads ? ' They already downloaded the files.' : ''), 'Refund ' + o.total], reply: ['Message to the customer', 'They see it on their order.', 'Save message'] }[to];
        open(W[0], true); const p = el('p', null, W[1]); p.style.marginBottom = '14px'; bb.append(p); let live = null;
        if (to === 'finish') { live = field('Address of the website', { ph: 'https://', max: 300 }); bb.append(live.box); }
        const msg = field('Message to the customer', { area: 1, max: 1000, opt: to !== 'reply', val: o.reply }); bb.append(msg.box);
        const go = button('wa-go', W[2], async () => { if (go.disabled) return; go.disabled = true; say(''); const r = await post(WA.base + '/order/' + o.ref, { to, live: live ? live.i.value.trim() : null, reply: msg.i.value.trim() || null }); if (!r.ok) { go.disabled = false; return say(r.message); } if (r.told === false) alert('It is saved, but the email could not be sent. Please tell the customer yourself.'); again('orders'); });
        bf.append(go);
    }
    function field(name, o) {
        const l = el('label', 'wa-f'), b = el('b', null, name), i = el(o.area ? 'textarea' : 'input', 'wa-inp'); if (o.opt) b.append(el('small', null, 'Optional')); i.maxLength = o.max || 80; i.placeholder = o.ph || ''; i.value = o.val ?? ''; if (o.num) { i.inputMode = 'numeric'; } if (o.list) i.setAttribute('list', o.list);
        i.addEventListener('input', () => { dirty = true; }); l.append(b, i); if (o.hint) l.append(el('small', null, o.hint)); return { box: l, i };
    }

    /* ── Add or change a website ── */
    async function small(file) {   // a phone photo becomes a light picture before it goes up
        const url = URL.createObjectURL(file);
        try { const m = await new Promise((ok, no) => { const x = new Image(); x.onload = () => ok(x); x.onerror = no; x.src = url; }), k = Math.min(1, 1500 / m.naturalWidth, 4000 / m.naturalHeight), c = document.createElement('canvas'); c.width = Math.round(m.naturalWidth * k); c.height = Math.round(m.naturalHeight * k); const g = c.getContext('2d'); g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height); g.drawImage(m, 0, 0, c.width, c.height); return await new Promise((ok) => c.toBlob(ok, 'image/jpeg', .86)); }
        catch (e) { return null; } finally { URL.revokeObjectURL(url); }
    }
    function edit(s) {
        const n = !s; s = s || { pictures: [], setup_days: 3, active: true }; open(n ? 'Add a website' : 'Edit website');
        const F = {}, put = (k, name, o, to) => { F[k] = field(name, { val: s[k], ...o }); (to || bb).append(F[k].box); }, num = (k) => { const v = F[k].i.value.replace(/[^\d]/g, ''); return v ? parseInt(v, 10) : null; };
        let pics = [...s.pictures], file = s.file ? { file: s.file, name: s.file_name, size: s.file_size } : null;
        put('name', 'Name', { ph: 'Restaurant with online orders' }); put('category', 'Kind of website', { ph: 'Restaurant', max: 40, list: 'wa-kinds' });
        const dl = el('datalist'); dl.id = 'wa-kinds'; [...new Set([...WA.sites.map((x) => x.category), 'Restaurant', 'Online shop', 'Salon', 'School', 'Church', 'Hotel', 'Real estate', 'Portfolio', 'Company', 'Blog'])].forEach((k) => { const o = el('option'); o.value = k; dl.append(o); }); bb.append(dl);
        put('short', 'One line about it', { opt: 1, max: 140, ph: 'Menu, table booking and WhatsApp orders' });

        const pb = el('div', 'wa-f'), pt = el('b', null, 'Pictures'), grid = el('div', 'wa-pics'), pick = el('input'); pt.append(el('small', null, 'Up to 6. The first one is the cover.')); pick.type = 'file'; pick.accept = 'image/png,image/jpeg,image/webp'; pick.multiple = true; pick.hidden = true;
        const draw = () => { grid.replaceChildren(...pics.map((p, i) => { const x = el('div', 'wa-pic'), m = el('img'); m.src = p.url; m.alt = ''; x.append(m, button('', 'Remove', () => { pics.splice(i, 1); dirty = true; draw(); })); if (!i) x.append(el('em', null, 'Cover')); return x; })); if (pics.length < 6) grid.append(button('wa-add', 'Add', () => pick.click())); };
        pick.addEventListener('change', async () => { const list = [...pick.files]; pick.value = ''; say(''); for (const f of list) { if (pics.length >= 6) break; grid.lastChild.textContent = 'Adding…'; const b = await small(f); if (!b) { say('That picture cannot be opened. Use a JPG or PNG.'); continue; } const d = new FormData(); d.append('picture', b, 'p.jpg'); const r = await post(WA.picture, d); if (!r.ok) { say(r.message); break; } pics.push({ name: r.name, url: r.url }); dirty = true; draw(); } draw(); });
        pb.append(pt, grid, pick); bb.append(pb); draw();

        put('demo_url', 'Demo address', { opt: 1, max: 300, ph: 'https://', hint: 'Customers try the website here before they pay.' });
        const two = el('div', 'wa-two'); put('file_price', 'Price for the files', { num: 1, opt: 1, max: 11, ph: '25000' }, two); put('setup_price', 'Price to set it up', { num: 1, opt: 1, max: 11, ph: '60000' }, two); put('setup_days', 'Days to set it up', { num: 1, max: 2 }, two); put('stock', 'How many to sell', { num: 1, opt: 1, max: 6, ph: 'No limit' }, two); bb.append(two);

        const fb = el('div', 'wa-f'), line = el('div', 'wa-file'), fd = el('div'), fn = el('b'), fs = el('small'), bar = el('div', 'wa-bar'), fill = el('i'), zip = el('input'); bar.append(fill); bar.hidden = true; zip.type = 'file'; zip.accept = '.zip,application/zip'; zip.hidden = true;
        const fbtn = button('', '', () => zip.click()), fdraw = () => { fn.textContent = file ? file.name : 'No file yet'; fs.textContent = file ? mb(file.size) : 'One .zip with the whole website'; fbtn.textContent = file ? 'Replace' : 'Choose zip'; }; fd.append(fn, fs); line.append(fd, fbtn); fb.append(el('b', null, 'Website file'), line, bar, el('small', null, 'Customers get it after they pay. When you replace it, everyone who bought it can download the new one.'), zip); bb.append(fb); fdraw();
        zip.addEventListener('change', async () => {
            const f = zip.files[0]; zip.value = ''; if (!f || sending) return; if (!/\.zip$/i.test(f.name)) return say('Choose a .zip file.');
            say(''); sending = true; dirty = true; fbtn.disabled = go.disabled = true; bar.hidden = false; const uid = Array.from(crypto.getRandomValues(new Uint8Array(12)), (x) => x.toString(16).padStart(2, '0')).join(''); let at = 0, miss = 0, r = null, piece = WA.piece;
            while (miss < 6) { const d = new FormData(); d.append('uid', uid); d.append('at', at); d.append('total', f.size); d.append('piece', f.slice(at, at + piece), 'piece.bin'); r = await post(WA.upload, d); if (r.ok) { miss = r.at === at ? miss + 1 : 0; at = r.at; fn.textContent = f.name; fs.textContent = Math.floor(at / f.size * 100) + '% of ' + mb(f.size); fill.style.width = at / f.size * 100 + '%'; if (r.file) break; } else if (r.big && piece > 100000) piece = Math.floor(piece / 2);   // the server takes smaller pieces
                else if (r.lost) { miss++; fs.textContent = 'Connection lost, trying again…'; await new Promise((ok) => setTimeout(ok, 1500 * miss)); } else break; }
            sending = false; fbtn.disabled = go.disabled = false; bar.hidden = true; fill.style.width = 0; if (r && r.file) file = { file: r.file, name: f.name, size: f.size }; else say((r && r.message) || 'The upload stopped. Please try again.'); fdraw();
        });

        put('includes', 'What is inside', { opt: 1, area: 1, max: 3000, ph: 'Home, menu and contact pages\nAdmin panel\nWorks on phones', hint: 'One thing on each line.' }); put('about', 'More about it', { opt: 1, area: 1, max: 5000, hint: 'Say what hosting it needs, like PHP 8 and MySQL.' });
        const on = el('label', 'wa-on'), ot = el('span'), oi = el('input'); oi.type = 'checkbox'; oi.checked = !!s.active; ot.append(el('b', null, 'On sale'), el('small', null, 'Turn off to keep it hidden')); on.append(ot, oi); oi.addEventListener('change', () => { dirty = true; }); bb.append(on);

        const go = button('wa-go', 'Save', async () => {
            if (go.disabled) return; const v = (k) => F[k].i.value.trim() || null; if (!v('name')) return say('Type a name.'); if (!v('category')) return say('Type the kind of website.');
            go.disabled = true; say(''); const r = await post(WA.save, { id: s.id || null, name: v('name'), category: v('category'), short: v('short'), about: v('about'), includes: v('includes'), demo_url: v('demo_url'), pictures: pics.map((p) => p.name), file_price: num('file_price'), setup_price: num('setup_price'), setup_days: num('setup_days'), stock: num('stock'), file: file && file.file, file_name: file && file.name, active: oi.checked });
            if (r.ok) return again('sites'); go.disabled = false; say(r.message);
        }); bf.append(go);
        if (!n && !s.sold) bf.append(button('wa-del', 'Delete this website', async function () { if (!this.dataset.sure) { this.dataset.sure = 1; this.textContent = 'Tap again to delete it'; return; } const r = await post(WA.base + '/' + s.id + '/remove'); if (r.ok) again('sites'); else say(r.message); }));
        dirty = false;
    }
    $('wa-new').addEventListener('click', () => edit(null));
})();
</script>
@endverbatim
@endsection