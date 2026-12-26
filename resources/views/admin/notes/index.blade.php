@extends('layouts.admin')

@section('title', __('Notes'))

@section('header')
    <div>
        <h2 class="text-[22px] font-bold leading-tight tracking-[-0.035em] text-ink-900 dark:text-ink-50">{{ __('Notes') }}</h2>
        <p class="mt-1 text-[13px] text-ink-600 dark:text-ink-400">{{ __('Shared by all admins. Customers never see this.') }}</p>
    </div>
@endsection

@section('content')
<style>
.nt{--o:#d24417;--od:#b53a13;--ot:#fbeae4;--s:#fff;--l:#e8e8ea;--i:#17171a;--m:#66666e;--f:#f6f6f7;--ok:#1d7a50;color:var(--i);font-size:13px;line-height:1.5}
.dark .nt{--o:#e8602f;--od:#f07a4e;--ot:#3a2219;--s:#1a1a1d;--l:#303036;--i:#f3f3f5;--m:#a3a3ad;--f:#242428;--ok:#5cc795}
.nt{scroll-margin-top:76px}
.nt *{box-sizing:border-box}
.nt [hidden]{display:none!important}
.nt svg{width:16px!important;height:16px!important;min-width:16px;flex:none;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.nt button{font:inherit;color:inherit;cursor:pointer;-webkit-tap-highlight-color:transparent}
.nt :is(button,input,textarea):focus-visible{outline:2px solid var(--o);outline-offset:2px}
.nt-grid{display:grid;grid-template-columns:320px minmax(0,1fr);gap:16px;align-items:start}
.nt-top{display:flex;gap:8px}
.nt-find{position:relative;flex:1;min-width:0}
.nt-find svg{position:absolute;left:13px;top:14px;color:var(--m)}
.nt-find input{width:100%;height:44px;border:1px solid var(--l);border-radius:14px;background:var(--s);color:var(--i);padding:0 12px 0 37px;font-size:16px;box-shadow:none}
.nt-new{display:inline-flex;align-items:center;gap:6px;height:44px;padding:0 16px;border:0;border-radius:99px;background:var(--o);color:#fff!important;font-weight:700!important;white-space:nowrap;transition:transform .15s}
.nt-new:active{transform:scale(.96)}
.dark .nt-new{background:#c9481f}
.nt-tabs{display:flex;gap:6px;margin:12px 0}
.nt-tab{min-height:36px;padding:0 13px;border:1px solid var(--l);border-radius:99px;background:var(--s);font-size:12.5px!important;font-weight:600!important;color:var(--m)!important}
.nt-tab[aria-pressed=true]{background:var(--ot);border-color:var(--o);color:var(--od)!important}
.nt-side{min-width:0}
.nt-list{display:grid;grid-template-columns:minmax(0,1fr);gap:8px}
.nt-row{display:block;width:100%;text-align:left;border:1px solid var(--l);border-radius:16px;background:var(--s);padding:12px 14px;transition:border-color .15s,transform .15s;animation:nt-in .3s both}
.nt-row:active{transform:scale(.985)}
.nt-row[aria-current=true]{border-color:var(--o);background:var(--ot)}
.nt-row b{display:flex;align-items:center;gap:7px;font-size:13.5px;font-weight:700}
.nt-row b span:last-of-type{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0;flex:1}
.nt-row b svg{color:var(--o)}
.nt-row p{margin:3px 0 0;color:var(--m);font-size:12.5px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;overflow-wrap:anywhere}
.nt-row small{display:block;margin-top:6px;color:var(--m);font-size:11.5px}
.nt-dot{width:9px;height:9px;border-radius:50%;flex:none}
.nt-none{border:1px dashed var(--l);border-radius:16px;padding:26px 16px;text-align:center;color:var(--m)}
.nt-pad{border:1px solid var(--l);border-radius:20px;background:var(--s);overflow:hidden;position:sticky;top:84px}
.nt-bar{display:flex;align-items:center;gap:6px;padding:9px 10px 9px 16px;border-bottom:1px solid var(--l)}
.nt-state{flex:1;min-width:0;display:flex;align-items:center;gap:6px;font-size:12px;color:var(--m)}
.nt-state[data-s=saved]{color:var(--ok)}.nt-state[data-s=bad]{color:var(--od);font-weight:600}
.nt-ic{display:grid;place-items:center;width:40px;height:40px;border:0;border-radius:12px;background:transparent;color:var(--m)!important;flex:none}
.nt-ic:hover{background:var(--f)}
.nt-ic[aria-pressed=true]{background:var(--ot);color:var(--o)!important}
.nt-back{display:none;margin-left:-8px}
.nt-title{display:block;width:100%;border:0!important;background:transparent;color:var(--i);font-size:18px;font-weight:700;letter-spacing:-.02em;padding:16px 18px 4px;box-shadow:none!important;outline:0!important}
.nt-body{display:block;width:100%;min-height:max(320px,calc(100dvh - 400px));border:0!important;background:transparent;color:var(--i);font-size:14px;line-height:1.65;padding:6px 18px 18px;resize:none;box-shadow:none!important;outline:0!important}
.nt ::placeholder{color:var(--m);opacity:.75}
.nt-foot{display:flex;align-items:center;flex-wrap:wrap;gap:2px;padding:8px 12px;border-top:1px solid var(--l)}
.nt-c{display:grid;place-items:center;width:34px;height:38px;border:0;background:transparent;border-radius:10px;padding:0}
.nt-c i{width:18px;height:18px;border-radius:50%;border:1px solid rgba(0,0,0,.12)}
.nt-c[data-c=none] i{border:1.5px dashed var(--m)}
.nt-c[aria-checked=true] i{box-shadow:0 0 0 2px var(--s),0 0 0 4px var(--o)}
.nt-by{margin-left:auto;font-size:11.5px;color:var(--m);padding:0 6px}
.nt-msg{margin:12px 14px 0;padding:12px 14px;border-radius:14px;background:var(--ot);color:var(--od);font-size:12.5px}
.nt-msg div{display:flex;flex-wrap:wrap;gap:8px;margin-top:9px}
.nt-btn{min-height:38px;padding:0 14px;border-radius:99px;border:1px solid var(--l);background:var(--s);font-size:12.5px!important;font-weight:700!important;color:var(--i)!important}
.nt-btn.is-main{background:var(--o);border-color:var(--o);color:#fff!important}
.dark .nt-btn.is-main{background:#c9481f}
.nt-hold{display:grid;justify-items:center;gap:10px;text-align:center;padding:70px 24px;color:var(--m)}
.nt-hold span{display:grid;place-items:center;width:58px;height:58px;border-radius:20px;background:var(--ot);color:var(--o)}
.nt-hold span svg{width:26px!important;height:26px!important}
.nt-hold b{color:var(--i);font-size:15px}
.nt-toast{position:fixed;left:50%;bottom:calc(24px + var(--ad-bar,0px) + env(safe-area-inset-bottom));transform:translateX(-50%);z-index:90;display:flex;align-items:center;gap:14px;max-width:calc(100vw - 32px);background:#241712;color:#fff;border-radius:99px;padding:8px 10px 8px 18px;box-shadow:0 10px 30px rgba(0,0,0,.25);animation:nt-in .25s both}
.nt-toast button{border:0;background:transparent;color:#ffb394;font-weight:700;min-height:36px;padding:0 10px}
@keyframes nt-in{from{opacity:0;translate:0 8px}}
@media(max-width:899px){.nt-grid{grid-template-columns:minmax(0,1fr)}.nt-pad{display:none;position:static}.nt.is-open .nt-pad{display:block;animation:nt-in .25s both}.nt.is-open .nt-side{display:none}.nt-back{display:grid}.nt-bar{padding-left:10px}.nt-body{font-size:16px}}
@media(prefers-reduced-motion:reduce){.nt *{animation:none!important;transition:none!important}}
</style>

<div class="nt" id="nt">
    <div class="nt-grid">
        <div class="nt-side">
            <div class="nt-top">
                <label class="nt-find">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.500-3.500"/></svg>
                    <input id="nt-q" type="search" placeholder="{{ __('Search notes') }}" aria-label="{{ __('Search notes') }}" autocomplete="off">
                </label>
                <button type="button" class="nt-new" data-new>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>{{ __('New') }}
                </button>
            </div>
            <div class="nt-tabs" id="nt-tabs">
                <button type="button" class="nt-tab" data-tab="all" aria-pressed="true"></button>
                <button type="button" class="nt-tab" data-tab="pinned" aria-pressed="false"></button>
                <button type="button" class="nt-tab" data-tab="deleted" aria-pressed="false"></button>
            </div>
            <div class="nt-list" id="nt-list"></div>
        </div>

        <div class="nt-pad">
            <div class="nt-hold" id="nt-hold">
                <span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h10l4 4v12H5zM9 10h6M9 14h6"/></svg></span>
                <b>{{ __('Pick a note or write a new one') }}</b>
                <button type="button" class="nt-new" data-new>{{ __('New note') }}</button>
            </div>
            <div id="nt-edit" hidden>
                <div class="nt-bar">
                    <button type="button" class="nt-ic nt-back" id="nt-back" aria-label="{{ __('Back to notes') }}"><svg viewBox="0 0 24 24"><path d="m15 5-7 7 7 7"/></svg></button>
                    <span class="nt-state" id="nt-state" role="status"></span>
                    <button type="button" class="nt-ic" id="nt-pin" aria-label="{{ __('Pin to top') }}" title="{{ __('Pin to top') }}"><svg viewBox="0 0 24 24"><path d="M9 4h6l-1 6 4 4H6l4-4zM12 14v6"/></svg></button>
                    <button type="button" class="nt-ic" id="nt-copy" aria-label="{{ __('Copy note') }}" title="{{ __('Copy note') }}"><svg viewBox="0 0 24 24"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 0 1 2-2h8"/></svg></button>
                    <button type="button" class="nt-ic" id="nt-del" aria-label="{{ __('Delete note') }}" title="{{ __('Delete note') }}"><svg viewBox="0 0 24 24"><path d="M5 7h14M10 7V4h4v3M7 7l1 13h8l1-13"/></svg></button>
                </div>
                <div class="nt-msg" id="nt-msg" role="alert" hidden></div>
                <input class="nt-title" id="nt-title" maxlength="150" placeholder="{{ __('Title') }}" aria-label="{{ __('Title') }}" autocomplete="off">
                <textarea class="nt-body" id="nt-body" maxlength="50000" placeholder="{{ __('Write anything here. It saves by itself.') }}" aria-label="{{ __('Note') }}"></textarea>
                <div class="nt-foot">
                    <span id="nt-colors" role="radiogroup" aria-label="{{ __('Colour') }}" style="display:flex"></span>
                    <span class="nt-by" id="nt-by"></span>
                </div>
            </div>
        </div>
    </div>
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
    const HEX = { none: 'transparent', orange: '#e0602f', green: '#2f9e6b', blue: '#3b7dd8', yellow: '#e2b11c', red: '#d03b3b' };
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
    function drawList() {
        const L = lists(), q = $('nt-q').value.trim().toLowerCase(), box = $('nt-list');
        document.querySelectorAll('.nt-tab').forEach(t => {
            const k = t.dataset.tab; t.textContent = { all: 'All', pinned: 'Pinned', deleted: 'Deleted' }[k] + ' ' + L[k].length;
            t.setAttribute('aria-pressed', k === tab);
        });
        const show = L[tab].filter(n => !q || (n.title + '\n' + n.body).toLowerCase().includes(q));
        if (!show.length) {
            box.replaceChildren(el('div', 'nt-none', q ? 'No note matches your search.' : { all: 'No notes yet. Tap New to write the first one.', pinned: 'No pinned notes. Open a note and tap the pin.', deleted: 'Nothing deleted.' }[tab]));
            return;
        }
        box.replaceChildren(...show.map(n => {
            const b = el('button', 'nt-row'), h = el('b'); b.type = 'button'; b.dataset.uid = n.uid; b.style.animationDelay = '0s';
            if (n.uid === open) { b.setAttribute('aria-current', 'true'); }
            if (n.color !== 'none') { const d = el('span', 'nt-dot'); d.style.background = HEX[n.color]; h.append(d); }
            const lines = n.body.split('\n').filter(x => x.trim());
            h.append(el('span', '', n.title || (lines[0] || 'New note').slice(0, 80)));
            if (n.pinned) h.insertAdjacentHTML('beforeend', '<svg viewBox="0 0 24 24" aria-label="Pinned"><path d="M9 4h6l-1 6 4 4H6l4-4zM12 14v6"/></svg>');
            const part = (n.title ? lines : lines.slice(1)).join(' ').slice(0, 160); b.append(h);
            if (part) b.append(el('p', '', part));
            b.append(el('small', '', W(n.uid).dirty ? 'Not saved yet' : ago(n.at))); b.onclick = () => { if (n.uid !== open) { save(open); leave(); } show_(n.uid); }; return b;
        }));
    }

    // ───────────── One note ─────────────
    function state() {
        const s = $('nt-state'), n = notes.get(open); if (!n) return; const w = W(open);
        const [k, t] = n.deleted ? ['', 'Deleted'] : n.locked ? ['bad', 'Cannot be opened'] : w.stop ? ['bad', 'Not saved'] : w.tries ? ['bad', 'Not saved. Trying again…'] : w.busy || w.dirty ? ['', 'Saving…'] : n.version ? ['saved', 'Saved'] : ['', 'New note'];
        s.dataset.s = k; if (s.textContent !== t) s.textContent = t;
        $('nt-by').textContent = n.version ? [n.by, ago(n.at)].filter(Boolean).join(' · ') : '';
    }
    function message(text, buttons) {
        const m = $('nt-msg'); m.hidden = !text; if (!text) return; m.replaceChildren(el('span', '', text));
        if (buttons && buttons.length) { const d = el('div'); buttons.forEach(([t, f, main]) => { const b = el('button', 'nt-btn' + (main ? ' is-main' : ''), t); b.type = 'button'; b.onclick = f; d.append(b); }); m.append(d); }
    }
    function drawNote() {
        const n = notes.get(open); $('nt-hold').hidden = !!n; $('nt-edit').hidden = !n; root.classList.toggle('is-open', !!n);
        if (!n) return; const off = n.deleted || n.locked;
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
        const was = open; open = uid; drawNote(); drawList();
        if (uid && !quiet && innerWidth < 900) { if (!was) history.pushState({ nt: 1 }, ''); root.scrollIntoView({ block: 'start' }); }
    }
    // Leaving a note that never got any words just forgets it.
    function leave() { const n = notes.get(open); if (n && !n.version && !n.title && !n.body && !W(open).busy) { clearTimeout(W(open).timer); notes.delete(open); work.delete(open); } }
    function add() {
        leave(); const uid = uuid(); tab = 'all'; $('nt-q').value = '';
        notes.set(uid, { uid, title: '', body: '', color: 'none', pinned: false, version: 0, by: null, at: Date.now() / 1000, deleted: false, locked: false });
        show_(uid); $('nt-title').focus();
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
        root.append(t); toastTimer = setTimeout(() => t.remove(), label ? 7000 : 2200);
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
        notes.set(uid, r.note); tab = 'all'; drawNote(); drawList(); toast('Note restored');
    }
    async function erase(uid) {
        if (!confirm('Delete this note for good? It cannot be brought back.')) return;
        const r = await send(D.url.erase, { uid }); if (!r.success) return toast(why(r));
        notes.delete(uid); work.delete(uid); shut(); toast('Deleted for good');
    }
    async function copy() {
        const n = notes.get(open), text = [n.title, n.body].filter(Boolean).join('\n\n');
        try { await navigator.clipboard.writeText(text); toast('Copied'); }
        catch (e) { $('nt-body').focus(); $('nt-body').select(); toast(document.execCommand('copy') ? 'Copied' : 'Press and hold to copy'); }
    }
    function shut() { if (history.state && history.state.nt) history.back(); else { leave(); show_(null); } }

    // ───────────── Taps and typing ─────────────
    D.colors.forEach(c => { const b = el('button', 'nt-c'), i = el('i'); b.type = 'button'; b.dataset.c = c; b.setAttribute('role', 'radio'); b.setAttribute('aria-label', c === 'none' ? 'No colour' : c); i.style.background = c === 'none' ? 'var(--f)' : HEX[c]; b.append(i);
        b.onclick = () => { notes.get(open).color = c; touch(open, 200); drawNote(); drawList(); }; $('nt-colors').append(b); });
    const typed = () => { const n = notes.get(open); if (!n || n.deleted || n.locked) return; n.title = $('nt-title').value; n.body = $('nt-body').value; touch(open, 800); };
    $('nt-title').addEventListener('input', typed); $('nt-body').addEventListener('input', typed);
    $('nt-title').addEventListener('keydown', e => { if (e.key === 'Enter' && !e.isComposing) { e.preventDefault(); $('nt-body').focus(); } });
    document.querySelectorAll('[data-new]').forEach(b => b.onclick = add);
    $('nt-tabs').onclick = e => { const t = e.target.closest('[data-tab]'); if (t) { tab = t.dataset.tab; drawList(); } };
    $('nt-q').addEventListener('input', drawList);
    $('nt-pin').onclick = () => { const n = notes.get(open); n.pinned = !n.pinned; touch(open, 0); drawNote(); drawList(); };
    $('nt-del').onclick = () => remove(open); $('nt-copy').onclick = copy; $('nt-back').onclick = shut;
    addEventListener('popstate', () => { if (open) { save(open); leave(); show_(null); } });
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