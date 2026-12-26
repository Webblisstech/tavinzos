@extends('layouts.admin')

@section('title', __('Notes'))

@section('header')
    <div class="nt-h">
        <h2>{{ __('Notes') }}</h2>
        <p>{{ __('Shared by all admins. Customers never see this.') }}</p>
    </div>
@endsection

@section('content')
<style>
.nt-h h2{margin:0;font-size:24px;font-weight:800;letter-spacing:-.04em;line-height:1.2;color:var(--ad-i,#18181b)}
.nt-h p{margin:3px 0 0;font-size:13px;color:var(--ad-m,#63636c)}
.dark .nt-h h2{color:var(--ad-i,#f4f4f5)}.dark .nt-h p{color:var(--ad-m,#a3a3ad)}
.nt{--o:#d24417;--od:#b53a13;--ot:#fbeae4;--s:#fff;--l:#e9e9ec;--i:#18181b;--m:#62626b;--f:#f5f5f6;--ok:#177245;--e:cubic-bezier(.2,.7,.2,1);color:var(--i);font-size:13px;line-height:1.5;scroll-margin-top:76px}
.dark .nt{--o:#e8602f;--od:#ff9166;--ot:#38231b;--s:#19191c;--l:#2d2d33;--i:#f4f4f5;--m:#a8a8b2;--f:#232327;--ok:#5cc795}
/* note colours: c = paper, d = dot */
.nt [data-c]{--c:var(--s);--b:var(--l);--d:var(--s)}
.nt [data-c=orange]{--c:#fdece4;--b:#fdece4;--d:#e0602f}.nt [data-c=green]{--c:#e5f5eb;--b:#e5f5eb;--d:#2f9e6b}.nt [data-c=blue]{--c:#e6f0fb;--b:#e6f0fb;--d:#3b7dd8}.nt [data-c=yellow]{--c:#fdf3d3;--b:#fdf3d3;--d:#e2b11c}.nt [data-c=red]{--c:#fce6e7;--b:#fce6e7;--d:#d03b3b}
.dark .nt [data-c=orange]{--c:#38231b;--b:#38231b}.dark .nt [data-c=green]{--c:#1a2f25;--b:#1a2f25}.dark .nt [data-c=blue]{--c:#1b2a3d;--b:#1b2a3d}.dark .nt [data-c=yellow]{--c:#352c15;--b:#352c15}.dark .nt [data-c=red]{--c:#3a2022;--b:#3a2022}
.nt *{box-sizing:border-box}
.nt [hidden]{display:none!important}
.nt svg{width:18px!important;height:18px!important;min-width:18px;flex:none;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
.nt button{font:inherit;color:inherit;cursor:pointer;-webkit-tap-highlight-color:transparent}
.nt :is(button,input):focus-visible{outline:2px solid var(--o);outline-offset:2px}
/* search and tabs */
.nt-top{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px}
.nt-find{position:relative;flex:1;max-width:420px;min-width:0}
.nt-find svg{position:absolute;left:15px;top:13px;color:var(--m);pointer-events:none}
.nt-find input{display:block;width:100%;height:44px;border:1px solid transparent!important;border-radius:99px;background:var(--f)!important;color:var(--i);padding:0 16px 0 42px;font-size:16px;box-shadow:none!important;outline:0!important;transition:border-color .2s,background .2s}
.nt-find input:focus{border-color:var(--o)!important;background:var(--s)!important}
.nt-tabs{display:flex;gap:2px;padding:3px;border-radius:99px;background:var(--f);flex:none}
.nt-tab{display:flex;align-items:center;justify-content:center;gap:6px;min-height:38px;padding:0 15px;border:0;border-radius:99px;background:none;font-size:12.5px!important;font-weight:600!important;color:var(--m)!important;transition:background .2s,color .2s}
.nt-tab span{font-size:11.5px;opacity:.75}
.nt-tab[aria-pressed=true]{background:var(--s);color:var(--od)!important;box-shadow:0 1px 4px rgba(20,10,5,.12)}
.dark .nt-tab[aria-pressed=true]{background:var(--ot)}
/* the board */
.nt-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(236px,1fr));gap:14px}
.nt-card{position:relative;display:flex;flex-direction:column;height:204px;min-width:0;padding:17px 18px 9px;border:1px solid var(--b);border-radius:22px;background:var(--c);overflow:hidden;transition:translate .22s var(--e),box-shadow .22s}
.nt-list.is-first .nt-card,.nt-list.is-first .nt-add{animation:nt-in .42s var(--e) both;animation-delay:calc(var(--n)*32ms)}
@media(hover:hover){.nt-card:hover{translate:0 -3px;box-shadow:0 14px 28px -18px rgba(50,20,8,.45)}}
.nt-card:active{translate:0 0;scale:.985}
.nt-open{position:absolute;inset:0;z-index:1;border:0;border-radius:21px;background:none;outline-offset:-3px!important}
.nt-card h3{margin:0 0 5px;font-size:14.5px;font-weight:700;letter-spacing:-.02em;line-height:1.35;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;overflow-wrap:anywhere;flex:none}
.nt-card p{margin:0;flex:0 1 auto;min-height:0;font-size:13px;line-height:1.55;white-space:pre-line;overflow:hidden;overflow-wrap:anywhere;-webkit-mask-image:linear-gradient(#000 calc(100% - 26px),transparent);mask-image:linear-gradient(#000 calc(100% - 26px),transparent);padding-bottom:26px}
.nt-end{position:relative;z-index:2;display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:auto;min-height:40px;flex:none;color:var(--m);font-size:11.5px;pointer-events:none}
.nt-end span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.nt-end button{position:relative;pointer-events:auto;flex:none}
.nt-pin{display:grid;place-items:center;width:38px;height:38px;margin-right:-10px;border:0;border-radius:99px;background:none;color:var(--m)!important;transition:background .2s,color .2s}
.nt-pin:hover{background:rgba(120,80,60,.12)}
.nt-pin[aria-pressed=true]{color:var(--od)!important}
.nt-pin[aria-pressed=true] svg{fill:currentColor}
.nt-add{display:grid;place-items:center;align-content:center;gap:10px;height:204px;border:1.5px dashed var(--l);border-radius:22px;background:none;color:var(--m)!important;font-size:13px!important;font-weight:600!important;transition:border-color .2s,color .2s,background .2s}
.nt-add i,.nt-none i{display:grid;place-items:center;width:46px;height:46px;border-radius:99px;background:var(--ot);color:var(--od);transition:transform .3s var(--e)}
.nt-add:hover{border-color:var(--o);color:var(--od)!important}.nt-add:hover i{transform:rotate(90deg)}
.nt-none{grid-column:1/-1;display:grid;justify-items:center;gap:6px;padding:64px 20px;text-align:center;color:var(--m)}
.nt-none i{width:62px;height:62px;margin-bottom:8px;border-radius:22px;rotate:-6deg}
.nt-none i svg{width:28px!important;height:28px!important}
.nt-none b{color:var(--i);font-size:16px;font-weight:700;letter-spacing:-.02em}
.nt-none .nt-btn{margin-top:12px}
.nt-fab{display:none}
/* buttons */
.nt-btn{display:inline-flex;align-items:center;justify-content:center;min-height:40px;padding:0 18px;border-radius:99px;border:1px solid var(--l);background:var(--s);font-size:13px!important;font-weight:700!important;color:var(--i)!important;transition:scale .15s}
.nt-btn:active{scale:.96}
.nt-btn.is-main{background:#d24417;border-color:#d24417;color:#fff!important}
/* writing sheet */
.nt-sheet{width:min(700px,calc(100vw - 48px));height:min(680px,calc(100dvh - 72px));max-width:none;max-height:none;margin:auto;padding:0;border:0;border-radius:26px;background:var(--s);color:var(--i);overflow:hidden;box-shadow:0 30px 80px -20px rgba(20,8,2,.5)}
.nt-sheet::backdrop{background:rgba(26,13,7,.45);animation:nt-fade .25s both}
.nt-sheet[open]{display:flex;flex-direction:column;animation:nt-up .3s var(--e) both}
.nt-in{display:flex;flex-direction:column;flex:1;min-height:0;--paper:var(--c);background:var(--c);transition:background .25s}
.nt-bar{display:flex;align-items:center;gap:2px;padding:12px 12px 4px 26px;flex:none}
.nt-state{flex:1;min-width:0;font-size:12px;color:var(--m);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.nt-state b{font-weight:600}
.nt-state[data-s=saved] b{color:var(--ok)}.nt-state[data-s=bad] b{color:var(--od)}
.nt-ic{display:grid;place-items:center;width:42px;height:42px;border:0;border-radius:99px;background:none;color:var(--i)!important;flex:none;transition:background .2s}
.nt-ic:hover{background:rgba(120,80,60,.12)}
.nt-ic[aria-pressed=true]{color:var(--od)!important}.nt-ic[aria-pressed=true] svg{fill:currentColor}
.nt-title{display:block;width:100%;flex:none;border:0!important;background:none!important;color:var(--i);font-size:22px;font-weight:800;letter-spacing:-.035em;padding:8px 26px 4px;box-shadow:none!important;outline:0!important}
.nt-body{display:block;width:100%;flex:1;min-height:0;border:0!important;background:none!important;color:var(--i);font-size:15px;line-height:1.7;padding:6px 26px 20px;resize:none;box-shadow:none!important;outline:0!important;overscroll-behavior:contain}
.nt ::placeholder{color:var(--m);opacity:.8}
.nt-foot{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:10px 16px 14px 18px;flex:none}
.nt-cs{display:flex}
.nt-c{display:grid;place-items:center;width:36px;height:40px;border:0;background:none;padding:0;border-radius:12px}
.nt-c i{width:22px;height:22px;border-radius:50%;background:var(--d,var(--s));transition:box-shadow .2s,scale .2s var(--e)}
.nt-c[data-c=none] i{border:1.5px solid var(--m)}
.nt-c[aria-checked=true] i{scale:.82;box-shadow:0 0 0 3px var(--paper,var(--s)),0 0 0 5px var(--i)}
.nt-msg{margin:8px 20px 6px;padding:13px 16px;border-radius:16px;background:var(--s);border:1px solid var(--l);font-size:13px;flex:none}
.nt-msg div{display:flex;flex-wrap:wrap;gap:8px;margin-top:10px}
.nt-toast{position:fixed;left:50%;bottom:calc(26px + var(--ad-bar,0px) + env(safe-area-inset-bottom));transform:translateX(-50%);z-index:90;display:flex;align-items:center;gap:10px;max-width:calc(100vw - 32px);background:#241712;color:#fff;border-radius:99px;padding:6px 8px 6px 20px;min-height:46px;font-weight:600;white-space:nowrap;box-shadow:0 14px 34px -8px rgba(0,0,0,.4);animation:nt-in .25s var(--e) both}
.dark .nt-toast{background:#34343a}
.nt-sheet .nt-toast{bottom:84px}
.nt-toast button{border:0;background:none;color:#ffb394;font-weight:700;min-height:36px;padding:0 12px}
@keyframes nt-in{from{opacity:0;translate:0 12px}}
@keyframes nt-up{from{opacity:0;translate:0 26px;scale:.98}}
@keyframes nt-fade{from{opacity:0}}
@media(max-width:699px){
.nt-h h2{font-size:22px}
.nt-top{flex-direction:column;align-items:stretch;gap:10px;margin-bottom:14px}.nt-find{max-width:none;flex:none}.nt-tab{flex:1;padding:0 6px}
.nt-list{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;padding-bottom:70px}
.nt-card{height:182px;padding:14px 15px 6px;border-radius:20px}.nt-card h3{font-size:14px}.nt-card p{font-size:12.5px}
.nt-add{display:none}
.nt-fab{position:fixed;right:18px;bottom:calc(18px + var(--ad-bar,0px) + env(safe-area-inset-bottom));z-index:30;display:grid;place-items:center;width:58px;height:58px;border:0;border-radius:20px;background:#d24417;color:#fff!important;box-shadow:0 14px 26px -8px rgba(210,68,23,.65);transition:scale .15s;animation:nt-in .4s .15s var(--e) both}
.nt-fab:active{scale:.93}.nt-fab svg{width:24px!important;height:24px!important}
.nt-sheet{position:fixed;inset:var(--vt,0px) 0 auto 0;width:100%;height:var(--vh,100dvh);margin:0;border-radius:0}
.nt-sheet[open]{animation-name:nt-slide}
.nt-bar{padding:calc(8px + env(safe-area-inset-top)) 6px 2px 20px}.nt-title{padding:8px 20px 4px;font-size:21px}.nt-body{padding:6px 20px 16px;font-size:16px}
.nt-foot{padding:8px 14px calc(10px + env(safe-area-inset-bottom)) 12px}.nt-msg{margin:6px 14px}
}
@keyframes nt-slide{from{translate:0 60px;opacity:0}}
@media(max-width:349px){.nt-list{grid-template-columns:minmax(0,1fr)}.nt-card{height:auto;min-height:120px;max-height:182px}.nt-c{width:31px}}
@media(prefers-reduced-motion:reduce){.nt *,.nt-sheet::backdrop{animation:none!important;transition:none!important}}
</style>

<div class="nt" id="nt">
    <div class="nt-top">
        <label class="nt-find">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.500"/><path d="m20 20-4.200-4.200"/></svg>
            <input id="nt-q" type="search" placeholder="{{ __('Search notes') }}" aria-label="{{ __('Search notes') }}" autocomplete="off">
        </label>
        <div class="nt-tabs" id="nt-tabs">
            <button type="button" class="nt-tab" data-tab="all" aria-pressed="true"></button>
            <button type="button" class="nt-tab" data-tab="pinned" aria-pressed="false"></button>
            <button type="button" class="nt-tab" data-tab="deleted" aria-pressed="false"></button>
        </div>
    </div>

    <div class="nt-list is-first" id="nt-list"></div>

    <button type="button" class="nt-fab" data-new aria-label="{{ __('Write a note') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></button>

    {{-- Writing sheet: a window on a computer, the full screen on a phone --}}
    <dialog class="nt-sheet" id="nt-sheet" aria-label="{{ __('Note') }}">
        <div class="nt-in" id="nt-in" data-c="none" tabindex="-1" style="outline:0">
            <div class="nt-bar">
                <span class="nt-state" id="nt-state" role="status"><b id="nt-say"></b><span id="nt-by"></span></span>
                <button type="button" class="nt-ic" id="nt-pin" aria-label="{{ __('Pin to top') }}" title="{{ __('Pin to top') }}"><svg viewBox="0 0 24 24"><path d="M9 4h6l-1 6 4 4H6l4-4zM12 14v6"/></svg></button>
                <button type="button" class="nt-ic" id="nt-copy" aria-label="{{ __('Copy note') }}" title="{{ __('Copy note') }}"><svg viewBox="0 0 24 24"><rect x="9" y="9" width="11" height="11" rx="2.500"/><path d="M5 15V6.500A2.500 2.500 0 0 1 7.500 4H15"/></svg></button>
                <button type="button" class="nt-ic" id="nt-del" aria-label="{{ __('Delete note') }}" title="{{ __('Delete note') }}"><svg viewBox="0 0 24 24"><path d="M5 7h14M10 7V4h4v3M7 7l1 13h8l1-13"/></svg></button>
                <button type="button" class="nt-ic" id="nt-x" aria-label="{{ __('Close') }}" title="{{ __('Close') }}"><svg viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
            </div>
            <div class="nt-msg" id="nt-msg" role="alert" hidden></div>
            <input class="nt-title" id="nt-title" maxlength="150" placeholder="{{ __('Title') }}" aria-label="{{ __('Title') }}" autocomplete="off">
            <textarea class="nt-body" id="nt-body" maxlength="50000" placeholder="{{ __('Write anything here. It saves by itself.') }}" aria-label="{{ __('Note') }}"></textarea>
            <div class="nt-foot">
                <span class="nt-cs" id="nt-colors" role="radiogroup" aria-label="{{ __('Colour') }}"></span>
                <button type="button" class="nt-btn is-main" id="nt-done" style="margin-left:auto">{{ __('Done') }}</button>
            </div>
        </div>
    </dialog>
</div>

@push('scripts')
<script>
window.NT = {!! \Illuminate\Support\Js::from([
    'notes' => $notes, 'colors' => $colors, 'token' => csrf_token(),
    'url' => ['save' => route('admin.notes.save'), 'remove' => route('admin.notes.remove'), 'restore' => route('admin.notes.restore'), 'erase' => route('admin.notes.erase')],
]) !!};
</script>
@verbatim
<script>
(function () {
    const D = window.NT, $ = id => document.getElementById(id), root = $('nt');
    const ICON = { pin: '<path d="M9 4h6l-1 6 4 4H6l4-4zM12 14v6"/>', plus: '<path d="M12 5v14M5 12h14"/>', note: '<path d="M5 4h10l4 4v12H5zM9 10h6M9 14h6"/>', find: '<circle cx="11" cy="11" r="6.500"/><path d="m20 20-4.200-4.200"/>', bin: '<path d="M5 7h14M10 7V4h4v3M7 7l1 13h8l1-13"/>' };
    const art = k => '<svg viewBox="0 0 24 24" aria-hidden="true">' + ICON[k] + '</svg>', sheet = $('nt-sheet');
    const uuid = () => { const a = crypto.getRandomValues(new Uint8Array(16)); return [...a].map(x => x.toString(16).padStart(2, '0')).join(''); };
    const EDITOR = uuid();
    const notes = new Map(D.notes.map(n => [n.uid, n]));
    // Per note: dirty = has words not saved yet, busy = a save is on its way, stop = waiting for the admin to decide.
    const work = new Map(), W = id => { if (!work.has(id)) work.set(id, { dirty: false, busy: false, stop: null, tries: 0, timer: 0, isNew: false }); return work.get(id); };
    let tab = 'all', open = null, toastTimer = 0;

    const el = (tag, cls, text) => { const e = document.createElement(tag); if (cls) e.className = cls; if (text !== undefined) e.textContent = text; return e; };
    const ago = t => {
        if (!t) return ''; const s = Math.max(0, Date.now() / 1000 - t);
        if (s < 60) return 'Just now'; if (s < 3600) return Math.floor(s / 60) + ' min ago'; if (s < 86400) return Math.floor(s / 3600) + ' hr ago';
        return new Date(t * 1000).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
    };

    async function send(url, data, last) {
        let res;
        try { res = await fetch(url, { method: 'POST', credentials: 'same-origin', keepalive: !!last, headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': D.token }, body: JSON.stringify(data) }); }
        catch (e) { return { code: 'NET' }; }
        if (res.status === 401 || res.status === 419 || res.redirected) return { code: 'OUT' };
        if (res.status === 429 || res.status >= 500) return { code: 'NET' };
        try { const j = await res.json(); return j.success || j.code ? j : { code: 'BAD', message: j.message }; } catch (e) { return { code: 'NET' }; }
    }

    // ───────────── List ─────────────
    const lists = () => {
        const all = [...notes.values()].sort((a, b) => b.pinned - a.pinned || (b.at || 0) - (a.at || 0));
        return { all: all.filter(n => !n.deleted), pinned: all.filter(n => !n.deleted && n.pinned), deleted: all.filter(n => n.deleted) };
    };
    function empty(icon, title, text, btn) {
        const d = el('div', 'nt-none'), i = el('i'); i.innerHTML = art(icon); d.append(i, el('b', '', title), el('span', '', text));
        if (btn) { const b = el('button', 'nt-btn is-main', 'Write a note'); b.type = 'button'; b.onclick = add; d.append(b); } return d;
    }
    function card(n, i) {
        const c = el('div', 'nt-card'), b = el('button', 'nt-open'), foot = el('div', 'nt-end'), lines = n.body.trim().split('\n');
        const title = n.title || (lines[0] || 'New note').slice(0, 90), text = (n.title ? lines : lines.slice(1)).join('\n').trim().slice(0, 420);
        c.dataset.c = n.color; c.dataset.uid = n.uid; c.style.setProperty('--n', Math.min(i, 14));
        b.type = 'button'; b.setAttribute('aria-label', title); b.onclick = () => show_(n.uid);
        c.append(b, el('h3', '', title)); if (text) c.append(el('p', '', text));
        foot.append(el('span', '', W(n.uid).stop || W(n.uid).tries ? 'Not saved' : ago(n.at)));
        if (n.deleted) { const r = el('button', 'nt-btn', 'Restore'); r.type = 'button'; r.style.cssText = 'min-height:34px;padding:0 13px;font-size:12px!important'; r.onclick = () => restore(n.uid); foot.append(r); }
        else if (!n.locked) { const p = el('button', 'nt-pin'); p.type = 'button'; p.innerHTML = art('pin'); p.setAttribute('aria-pressed', n.pinned); p.setAttribute('aria-label', n.pinned ? 'Unpin' : 'Pin to top'); p.onclick = () => { n.pinned = !n.pinned; touch(n.uid, 0); drawList(); }; foot.append(p); }
        c.append(foot); return c;
    }
    function drawList() {
        const L = lists(), q = $('nt-q').value.trim().toLowerCase(), box = $('nt-list');
        document.querySelectorAll('.nt-tab').forEach(t => {
            const k = t.dataset.tab; t.replaceChildren({ all: 'All', pinned: 'Pinned', deleted: 'Deleted' }[k], el('span', '', L[k].length));
            t.setAttribute('aria-pressed', k === tab);
        });
        const show = L[tab].filter(n => !q || (n.title + '\n' + n.body).toLowerCase().includes(q));
        if (!show.length) return box.replaceChildren(q ? empty('find', 'Nothing found', 'No note has those words.') : tab === 'all' ? empty('note', 'No notes yet', 'Save ideas, contacts and things to do.', true)
            : tab === 'pinned' ? empty('pin', 'No pinned notes', 'Tap the pin on a note to keep it at the top.') : empty('bin', 'Nothing deleted', 'Deleted notes stay here until you remove them.'));
        const cards = show.map((n, i) => card(n, i + 1));
        if (tab === 'all' && !q) { const a = el('button', 'nt-add'), i = el('i'); a.type = 'button'; a.style.setProperty('--n', 0); i.innerHTML = art('plus'); a.append(i, 'Write a note'); a.onclick = add; cards.unshift(a); }
        const held = document.activeElement && document.activeElement.closest('.nt-card'), pin = held && document.activeElement.classList.contains('nt-pin');
        box.replaceChildren(...cards);
        if (held) { const c = box.querySelector('[data-uid="' + held.dataset.uid + '"] ' + (pin ? '.nt-pin' : '.nt-open')); if (c) c.focus({ preventScroll: true }); }
    }

    // ───────────── One note ─────────────
    function state() {
        const s = $('nt-state'), n = notes.get(open); if (!n) return; const w = W(open);
        const [k, t] = n.deleted ? ['', 'Deleted'] : n.locked ? ['bad', 'Cannot be opened'] : w.stop ? ['bad', 'Not saved'] : w.tries ? ['bad', 'Not saved. Trying again…'] : w.busy || w.dirty ? ['', 'Saving…'] : n.version ? ['saved', 'Saved'] : ['', 'New note'];
        s.dataset.s = k; if ($('nt-say').textContent !== t) $('nt-say').textContent = t;
        $('nt-by').textContent = n.version ? [n.by, ago(n.at)].filter(Boolean).map(x => ' · ' + x).join('') : '';
    }
    function message(text, buttons) {
        const m = $('nt-msg'); m.hidden = !text; if (!text) return; m.replaceChildren(el('span', '', text));
        if (buttons && buttons.length) { const d = el('div'); buttons.forEach(([t, f, main]) => { const b = el('button', 'nt-btn' + (main ? ' is-main' : ''), t); b.type = 'button'; b.onclick = f; d.append(b); }); m.append(d); }
    }
    function drawNote() {
        const n = notes.get(open); if (!n) { if (sheet.open) sheet.close(); return; }
        if (!sheet.open) { fit(); sheet.showModal(); $('nt-body').scrollTop = 0; } $('nt-in').dataset.c = n.color; const off = n.deleted || n.locked;
        if ($('nt-title').value !== n.title) $('nt-title').value = n.title;
        if ($('nt-body').value !== n.body) $('nt-body').value = n.body;
        $('nt-title').readOnly = $('nt-body').readOnly = off;
        $('nt-pin').hidden = off; $('nt-del').hidden = n.deleted; $('nt-pin').setAttribute('aria-pressed', n.pinned); $('nt-copy').hidden = n.locked;
        $('nt-colors').hidden = off;
        $('nt-colors').querySelectorAll('button').forEach(b => b.setAttribute('aria-checked', b.dataset.c === n.color));
        const w = W(open);
        if (n.deleted) message('This note is deleted.', [['Restore', () => restore(n.uid), true], ['Delete for good', () => erase(n.uid)]]);
        else if (n.locked) message('This note was saved with a different APP_KEY, so its words cannot be read.');
        else if (w.stop) w.stop(); else message('');
        state();
    }
    function show_(uid, quiet) {
        const was = open; open = uid; $('nt-list').classList.remove('is-first'); drawNote(); drawList();
        if (uid && !was && !quiet) { history.pushState({ nt: 1 }, ''); if (!notes.get(uid).title && !notes.get(uid).body) $('nt-title').focus(); else $('nt-in').focus({ preventScroll: true }); }
        if (!uid && was) { const c = document.querySelector('[data-uid="' + was + '"] .nt-open'); if (c) c.focus({ preventScroll: true }); }
    }
    // Phones: keep the sheet above the keyboard
    function fit() { const v = window.visualViewport; if (v) { sheet.style.setProperty('--vh', v.height + 'px'); sheet.style.setProperty('--vt', v.offsetTop + 'px'); } }
    if (window.visualViewport) { visualViewport.addEventListener('resize', fit); visualViewport.addEventListener('scroll', fit); }
    // Leaving a note that never got any words just forgets it.
    function leave() { const n = notes.get(open); if (n && !n.version && !n.title && !n.body && !W(open).busy) { clearTimeout(W(open).timer); notes.delete(open); work.delete(open); } }
    function add() {
        leave(); const uid = uuid(); tab = 'all'; $('nt-q').value = '';
        notes.set(uid, { uid, title: '', body: '', color: 'none', pinned: false, version: 0, by: null, at: Date.now() / 1000, deleted: false, locked: false });
        show_(uid);
    }

    // ───────────── Saving ─────────────
    function touch(uid, wait) {
        const w = W(uid); w.dirty = true; if (w.stop) { state(); return; }
        clearTimeout(w.timer); w.timer = setTimeout(() => save(uid), wait); state();
    }
    async function save(uid, last) {
        const n = notes.get(uid), w = W(uid); if (!n || w.busy || !w.dirty || w.stop || n.deleted || n.locked) return;
        if (!n.version && !n.title.trim() && !n.body.trim()) { w.dirty = false; if (uid === open) state(); return; }
        clearTimeout(w.timer); w.busy = true; w.dirty = false; if (uid === open) state();
        const r = await send(D.url.save, { uid, editor: EDITOR, version: n.version, title: n.title, body: n.body, color: n.color, pinned: n.pinned }, last);
        w.busy = false;
        if (r.success) {
            w.tries = 0; n.version = r.note.version; n.by = r.note.by; n.at = r.note.at;
            if (w.dirty) touch(uid, 300);
        } else {
            w.dirty = true;
            if (r.code === 'NET') { w.tries++; w.timer = setTimeout(() => save(uid), Math.min(30000, 2000 * w.tries)); }
            else {
                w.tries = 0;
                w.stop = r.code === 'OUT' ? () => message('You have been logged out. Copy your words first, then log in again.', [['Copy note', copy, true]])
                    : r.code === 'CHANGED' ? () => message((r.note.by || 'Someone else') + ' changed this note while you were writing.', [
                        ['Use mine', () => { w.stop = null; n.version = r.note.version; touch(uid, 0); drawNote(); }, true],
                        ['Use theirs', () => { Object.assign(n, r.note); w.stop = null; w.dirty = false; drawNote(); drawList(); }],
                        ['Keep both', () => { const id = uuid(); notes.set(id, Object.assign({}, n, { uid: id, version: 0, title: ((n.title || 'Note').slice(0, 143) + ' (mine)') })); Object.assign(n, r.note); w.stop = null; w.dirty = false; show_(id, true); touch(id, 0); }]])
                    : r.code === 'GONE' ? () => message(r.message, [['Save as a new note', () => { const id = uuid(); notes.set(id, Object.assign({}, n, { uid: id, version: 0 })); notes.delete(uid); work.delete(uid); show_(id, true); touch(id, 0); }, true]])
                    : () => message(r.message || 'This could not be saved.', [['Try again', () => { w.stop = null; touch(uid, 0); drawNote(); }, true], ['Copy note', copy]]);
                if (uid === open) w.stop();
            }
        }
        if (uid === open) state(); drawList();
    }

    // ───────────── Delete, restore, copy ─────────────
    function toast(text, label, fn) {
        document.querySelectorAll('.nt-toast').forEach(x => x.remove()); clearTimeout(toastTimer);
        const t = el('div', 'nt-toast'); t.setAttribute('role', 'status'); t.append(el('span', '', text)); if (label) { const b = el('button', '', label); b.type = 'button'; b.onclick = () => { t.remove(); fn(); }; t.append(b); } else t.style.paddingRight = '18px';
        (sheet.open ? sheet : root).append(t); toastTimer = setTimeout(() => t.remove(), label ? 7000 : 2200);
    }
    const why = r => r.code === 'OUT' ? 'You have been logged out. Please log in again.' : r.code === 'NET' ? 'No connection. Please try again.' : r.message || 'That did not work.';
    async function remove(uid) {
        const n = notes.get(uid), w = W(uid);
        if (!n.version && !w.busy) { clearTimeout(w.timer); notes.delete(uid); work.delete(uid); return shut(); }
        if (w.busy || w.dirty) { clearTimeout(w.timer); if (!w.busy) await save(uid); while (w.busy) await new Promise(f => setTimeout(f, 80)); if (w.dirty && !w.stop) return toast('Not saved yet, so it was not deleted.'); clearTimeout(w.timer); }
        const r = await send(D.url.remove, { uid }); if (!r.success) return toast(why(r));
        n.deleted = true; w.dirty = false; w.stop = null; if (open === uid) shut(); else drawList(); toast('Note deleted', 'Undo', () => restore(uid));
    }
    async function restore(uid) {
        const r = await send(D.url.restore, { uid }); if (!r.success) return toast(why(r));
        notes.set(uid, r.note); if (open === uid) drawNote(); drawList(); toast('Note restored');
    }
    async function erase(uid) {
        if (!confirm('Delete this note for good? It cannot be brought back.')) return;
        const r = await send(D.url.erase, { uid }); if (!r.success) return toast(why(r));
        notes.delete(uid); work.delete(uid); if (open === uid) shut(); drawList(); toast('Deleted for good');
    }
    async function copy() {
        const n = notes.get(open), text = [n.title, n.body].filter(Boolean).join('\n\n');
        try { await navigator.clipboard.writeText(text); toast('Copied'); }
        catch (e) { $('nt-body').focus(); $('nt-body').select(); toast(document.execCommand('copy') ? 'Copied' : 'Press and hold to copy'); }
    }
    function away() { if (!open) return; save(open); leave(); show_(null); }
    function shut() { const back = history.state && history.state.nt; away(); if (back) history.back(); }

    // ───────────── Taps and typing ─────────────
    D.colors.forEach(c => { const b = el('button', 'nt-c'), i = el('i'); b.type = 'button'; b.dataset.c = c; b.setAttribute('role', 'radio'); b.setAttribute('aria-label', c === 'none' ? 'No colour' : c); b.append(i);
        b.onclick = () => { notes.get(open).color = c; touch(open, 200); drawNote(); drawList(); }; $('nt-colors').append(b); });
    const typed = () => { const n = notes.get(open); if (!n || n.deleted || n.locked) return; n.title = $('nt-title').value; n.body = $('nt-body').value; touch(open, 800); };
    $('nt-title').addEventListener('input', typed); $('nt-body').addEventListener('input', typed);
    $('nt-title').addEventListener('keydown', e => { if (e.key === 'Enter' && !e.isComposing) { e.preventDefault(); $('nt-body').focus(); } });
    document.querySelectorAll('[data-new]').forEach(b => b.onclick = add);
    $('nt-tabs').onclick = e => { const t = e.target.closest('[data-tab]'); if (t) { tab = t.dataset.tab; $('nt-list').classList.add('is-first'); drawList(); } };
    $('nt-q').addEventListener('input', () => { $('nt-list').classList.remove('is-first'); drawList(); });
    $('nt-pin').onclick = () => { const n = notes.get(open); n.pinned = !n.pinned; touch(open, 0); drawNote(); drawList(); };
    $('nt-del').onclick = () => remove(open); $('nt-copy').onclick = copy; $('nt-x').onclick = $('nt-done').onclick = shut;
    addEventListener('popstate', away);
    sheet.addEventListener('cancel', e => { e.preventDefault(); shut(); });
    let pressed = null; sheet.addEventListener('pointerdown', e => { pressed = e.target; }); sheet.addEventListener('click', e => { if (e.target === sheet && pressed === sheet) shut(); });
    const flush = () => work.forEach((w, uid) => { if (w.dirty) save(uid, (notes.get(uid) || {}).body?.length < 12000); });
    document.addEventListener('visibilitychange', () => { if (document.hidden) flush(); });
    addEventListener('online', flush);
    addEventListener('beforeunload', e => { flush(); if ([...work.values()].some(w => w.dirty || w.busy)) { e.preventDefault(); e.returnValue = ''; } });
    if (history.state && history.state.nt) history.replaceState(null, '');
    drawList(); drawNote();
    // Opened from "Write a note"
    if (new URLSearchParams(location.search).has('new')) { history.replaceState(null, '', location.pathname); add(); }
})();
</script>
@endverbatim
@endpush
@endsection