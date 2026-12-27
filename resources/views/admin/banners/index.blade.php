@extends('layouts.admin')

@section('title', __('Banners'))

@section('header')
    <div class="bn-h">
        <h2>{{ __('Banners') }}</h2>
        <p>{{ __('Pictures that slide at the top of your customer pages.') }}</p>
    </div>
@endsection

@php
    $bnSvg = [
        'picture' => '<rect x="3.500" y="5" width="17" height="14" rx="3"/><circle cx="8.500" cy="10" r="1.500"/><path d="m4 17 5-4.500 3.500 3 3-2.500 4.500 4"/>',
        'plus'    => '<path d="M12 5v14M5 12h14"/>', 'up' => '<path d="m6 15 6-6 6 6"/>', 'down' => '<path d="m6 9 6 6 6-6"/>',
        'edit'    => '<path d="M4.500 19.500 5.500 15 16 4.500l3.500 3.500L9 18.500z"/>', 'bin' => '<path d="M5 7h14M10 7V4.500h4V7M7 7l.8 12.500h8.400L17 7"/>',
        'bang'    => '<path d="M12 7v6.500M12 17v.1"/>', 'link' => '<path d="M10 14a4 4 0 0 0 5.700 0l3-3A4 4 0 0 0 13 5.300l-1 1M14 10a4 4 0 0 0-5.700 0l-3 3A4 4 0 0 0 11 18.700l1-1"/>',
    ];
    $bnIcon = fn ($n) => new \Illuminate\Support\HtmlString('<svg viewBox="0 0 24 24" aria-hidden="true">' . $bnSvg[$n] . '</svg>');
    $bnOn   = $banners->filter(fn ($b) => (bool) $b->active)->count();
    // Editing and moving need the "update" line in the routes file.
    $bnCan  = \Illuminate\Support\Facades\Route::has('admin.banners.update');
@endphp

@section('content')
<style>
.bn-h h2{margin:0;font-size:24px;font-weight:800;letter-spacing:-.04em;line-height:1.2;color:var(--ad-i)}
.bn-h p{margin:3px 0 0;font-size:13px;color:var(--ad-m)}
.bn,.bn-sheet{color:var(--ad-i);font-size:13px;line-height:1.5}
.bn *,.bn-sheet *{box-sizing:border-box}.bn [hidden]{display:none!important}.bn :is(p,h3,ol),.bn-sheet :is(p,h3){margin:0;padding:0}.bn i{font-style:normal}
.bn svg,.bn-sheet svg{width:18px!important;height:18px!important;min-width:18px;max-width:none!important;flex:none;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
.bn button,.bn-sheet button{font:inherit;color:inherit;cursor:pointer;-webkit-tap-highlight-color:transparent}
.bn :is(a,button):focus-visible,.bn-sheet button:focus-visible,.bn-sw input:focus-visible+i,.bn-drop:focus-within{outline:2px solid var(--ad-o);outline-offset:2px}
@keyframes bn-in{from{opacity:0;translate:0 14px}}
@keyframes bn-fill{from{scale:0 1}}
@keyframes bn-pop{0%{scale:.92;opacity:0}70%{scale:1.020}}
@keyframes bn-rise{from{translate:0 100%}}
.bn-bad{display:flex;align-items:center;gap:11px;margin-bottom:14px;padding:13px 16px;border-radius:18px;background:var(--ad-ot);color:var(--ad-od);font-weight:650;animation:bn-in .4s var(--ad-ease) both}
/* what customers see now */
.bn-top{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.750fr);align-items:center;gap:30px;padding:26px 26px 26px 32px;border-radius:26px;background:var(--ad-night);color:#fff;animation:bn-in .45s var(--ad-ease) both}
.bn-top small{font-size:12.5px;font-weight:600;color:rgba(255,255,255,.82)}
.bn-top b.bn-n{display:block;font-size:clamp(34px,4.200vw,50px);font-weight:800;letter-spacing:-.05em;line-height:1.1}
.bn-top p{margin-top:6px;color:rgba(255,255,255,.82)}
.bn-show{position:relative;overflow:hidden;aspect-ratio:3/1;border-radius:20px;background:#48332a}
.bn-show img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:0;translate:5% 0;transition:opacity .6s,translate .8s var(--ad-ease)}
.bn-show img.is-on{opacity:1;translate:0}
.bn-show>span{position:absolute;inset:0;display:grid;place-items:center;align-content:center;gap:6px;padding:0 20px;text-align:center;color:rgba(255,255,255,.85);font-weight:600}
.bn-dots{display:flex;gap:6px;margin-top:12px}
.bn-dots button{position:relative;flex:1;max-width:64px;height:28px;padding:0;border:0;background:none}
.bn-dots button::before,.bn-dots button.is-on::after{content:"";position:absolute;left:0;right:0;top:12px;height:4px;border-radius:9px;background:rgba(255,255,255,.28)}
.bn-dots button.is-on::after{background:#f08a63;transform-origin:left;animation:bn-fill 4s linear both}
.bn-dots.is-still button.is-on::after{animation:none}
/* columns */
.bn-cols{display:grid;grid-template-columns:minmax(0,350px) minmax(0,1fr);gap:16px;align-items:start;margin-top:16px}
.bn-card{padding:20px 22px 22px;border:1px solid var(--ad-l);border-radius:24px;background:var(--ad-s);animation:bn-in .45s calc(var(--n)*80ms) var(--ad-ease) both}
.bn-card h3{font-size:16px;font-weight:750;letter-spacing:-.025em}.bn-card h3+p{margin-top:1px;color:var(--ad-m)}
.bn-drop{position:relative;display:grid;place-items:center;align-content:center;gap:3px;aspect-ratio:3/1;min-height:128px;width:100%;margin-top:14px;overflow:hidden;border:2px dashed var(--ad-od);border-radius:20px;background:var(--ad-ot);color:var(--ad-od);text-align:center;cursor:pointer;transition:scale .2s var(--ad-ease),background .2s}
.bn-drop:hover svg{translate:0 -3px}.bn-drop svg{width:28px!important;height:28px!important;transition:translate .25s var(--ad-ease)}
.bn-drop.is-over{scale:1.020}.bn-drop b{font-size:14px;font-weight:750}.bn-drop small{font-size:12px;font-weight:600}
.bn-drop input{position:absolute;inset:0;width:100%;height:100%;opacity:0;cursor:pointer;font-size:0}
.bn-drop img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;pointer-events:none;animation:bn-pop .4s var(--ad-ease) both}
.bn-drop.has-pic{min-height:0;border-style:solid;border-color:transparent}
.bn-drop.has-pic em{display:block}.bn-drop em{display:none;position:absolute;right:10px;bottom:10px;padding:6px 13px;border-radius:99px;background:rgba(36,20,13,.88);color:#fff;font-size:12px;font-style:normal;font-weight:700;pointer-events:none}
.bn-say{margin-top:9px!important;color:var(--ad-m);font-size:12.5px}.bn-say.is-bad{color:var(--ad-od);font-weight:650}
.bn-f{display:block;margin-top:14px}.bn-f span{display:block;margin-bottom:6px;font-weight:650}.bn-f span small{color:var(--ad-m);font-size:12.5px;font-weight:500}
.bn-f input{display:block;width:100%;height:48px;padding:0 15px;border:1px solid var(--ad-l)!important;border-radius:15px;background:var(--ad-s)!important;color:var(--ad-i);font-size:16px;box-shadow:none!important;outline:0!important;transition:border-color .2s}
.bn-f input:focus{border-color:var(--ad-o)!important}.bn-f input::placeholder{color:var(--ad-m);opacity:1;font-size:14px}
.bn-go{display:block;width:100%;min-height:50px;margin-top:16px;border:0;border-radius:99px;background:#d24417;color:#fff!important;font-size:14px!important;font-weight:700!important;transition:background .2s,scale .15s,opacity .2s}
.bn-go:hover{background:#b93a12}.bn-go:active{scale:.98}
/* the list, in the order customers see */
.bn-list{display:grid;gap:10px;margin-top:14px!important;list-style:none}
.bn-row{display:grid;grid-template-columns:auto 168px minmax(0,1fr) auto;align-items:center;gap:13px;padding:10px 14px 10px 8px;border:1px solid var(--ad-l);border-radius:20px;background:var(--ad-s);transition:background .2s}
.bn-row.is-off{background:var(--ad-f);border-color:transparent}
.bn-pic{position:relative;display:block;aspect-ratio:3/1;overflow:hidden;border-radius:13px;background:var(--ad-l)}
.bn-pic img{display:block;width:100%;height:100%;object-fit:cover;transition:filter .3s,opacity .3s,scale .4s var(--ad-ease)}
.bn-row:hover .bn-pic img{scale:1.040}.is-off .bn-pic img{filter:grayscale(1);opacity:.45}
.bn-move{display:grid}.bn-move button{display:grid;place-items:center;width:38px;height:32px;border:0;border-radius:11px;background:none;color:var(--ad-m);transition:background .2s,color .2s}
.bn-move button:hover{background:var(--ad-ot);color:var(--ad-od)}.bn-row:first-child .bn-move button:first-child,.bn-row:last-child .bn-move button:last-child{opacity:.25;pointer-events:none}
.bn-t{min-width:0}.bn-t :is(b,small){display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.bn-t b{display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:2;white-space:normal;font-size:13.5px;font-weight:700;line-height:1.35}.bn-t small{color:var(--ad-m);font-size:12px}
.bn-act{display:flex;align-items:center;gap:4px}
.bn-ic{display:grid;place-items:center;width:42px;height:42px;border:0;border-radius:50%;background:none;color:var(--ad-m)!important;transition:background .2s,color .2s}
.bn-ic:hover{background:var(--ad-ot);color:var(--ad-od)!important}
.bn-sw{position:relative;display:block;width:48px;height:29px;margin-left:6px;flex:none}
.bn-sw input{position:absolute;inset:0;width:100%;height:100%;margin:0;opacity:0;cursor:pointer}
.bn-sw i{position:absolute;inset:0;border-radius:99px;background:#a9a2a0;pointer-events:none;transition:background .25s}.dark .bn-sw i{background:#55555d}
.bn-sw i::after{content:"";position:absolute;left:3px;top:3px;width:23px;height:23px;border-radius:50%;background:#fff;box-shadow:0 1px 4px rgba(0,0,0,.28);transition:translate .28s var(--ad-ease)}
.bn-sw input:checked+i{background:#177245}.bn-sw input:checked+i::after{translate:19px 0}
.bn-none{display:grid;justify-items:center;gap:3px;padding:46px 16px;text-align:center;color:var(--ad-m)}.bn-none i{display:grid;place-items:center;width:60px;height:60px;margin-bottom:8px;border-radius:21px;background:var(--ad-ot);color:var(--ad-od);rotate:-6deg}.bn-none svg{width:27px!important;height:27px!important}.bn-none b{color:var(--ad-i);font-size:16px}
/* edit and delete */
.bn-sheet{width:min(430px,calc(100vw - 32px));max-height:calc(var(--vh,100dvh) - 32px);margin:auto;padding:24px 24px 16px;border:0;border-radius:28px;background:var(--ad-s);overflow-y:auto;overscroll-behavior:contain}
.bn-sheet[open]{animation:bn-in .3s var(--ad-ease) both}.bn-sheet::backdrop{background:rgba(12,8,6,.55)}
.bn-sheet h3{margin-bottom:14px;font-size:19px;font-weight:800;letter-spacing:-.03em}.bn-sheet p{margin-top:12px;color:var(--ad-m)}
.bn-no{display:block;width:100%;min-height:46px;margin-top:4px;border:0;border-radius:99px;background:none;color:var(--ad-m)!important;font-weight:700!important}
.bn-toast{position:fixed;left:50%;bottom:calc(26px + var(--ad-bar,0px) + env(safe-area-inset-bottom));translate:-50% 0;z-index:90;max-width:calc(100vw - 32px);padding:12px 20px;border-radius:99px;background:#241712;color:#fff;font-weight:600;animation:bn-in .2s both}
@media(max-width:1179px){.bn-cols{grid-template-columns:minmax(0,1fr)}}
@media(max-width:699px){.bn-h h2{font-size:22px}.bn-top{grid-template-columns:minmax(0,1fr);gap:18px;padding:20px;border-radius:24px}.bn-top>div:first-child{order:2}.bn-top b.bn-n{font-size:34px}.bn-show{border-radius:16px}
.bn-card{padding:18px 16px;border-radius:22px}.bn-row{grid-template-columns:minmax(0,1fr) auto;gap:7px 10px;padding:10px 12px 8px 10px}.bn-pic{grid-column:1/-1}.bn-row>.bn-t{grid-column:1/-1;grid-row:2;padding:0 4px}.bn-row>:first-child{grid-row:3}.bn-act{grid-column:2;grid-row:3}.bn-move{display:flex;margin-left:-4px}.bn-move button{width:42px;height:42px;border-radius:50%}
.bn-sheet{width:100%;max-width:none;margin:auto 0 0;bottom:var(--kb,0px);padding:22px 20px calc(12px + env(safe-area-inset-bottom));border-radius:28px 28px 0 0}.bn-sheet[open]{animation-name:bn-rise}}
@media(prefers-reduced-motion:reduce){.bn *,.bn *::after,.bn-sheet{animation:none!important;transition:none!important}}
</style>

<div class="bn">
    @if ($errors->any())<div class="bn-bad" role="alert">{{ $bnIcon('bang') }}{{ $errors->first() }}</div>@endif

    <section class="bn-top">
        <div>
            <small>{{ __('Customers see') }}</small>
            <b class="bn-n" id="bn-n"></b>
            <p id="bn-hid"></p>
        </div>
        <div>
            <div class="bn-show" id="bn-show"></div>
            <div class="bn-dots" id="bn-dots"></div>
        </div>
    </section>

    <div class="bn-cols">
        <form class="bn-card" style="--n:1" method="POST" action="{{ route('admin.banners.store') }}" enctype="multipart/form-data" id="bn-form">
            @csrf
            <h3>{{ __('Add a banner') }}</h3>
            <p>{{ __('A wide picture is best, such as 1200 × 400.') }}</p>
            <label class="bn-drop" id="bn-drop">
                {{ $bnIcon('picture') }}<b>{{ __('Choose a picture') }}</b><small>{{ __('JPG, PNG, WebP or GIF') }}</small>
                <input type="file" name="image" id="bn-file" accept="image/jpeg,image/png,image/webp,image/gif" aria-label="{{ __('Choose a picture') }}">
                <em>{{ __('Change') }}</em>
            </label>
            <p class="bn-say" id="bn-say" role="status" hidden></p>
            <label class="bn-f"><span>{{ __('Name') }} <small>{{ __('(optional)') }}</small></span><input name="title" value="{{ old('title') }}" maxlength="120" placeholder="{{ __('Such as: December promo') }}"></label>
            <label class="bn-f"><span>{{ __('Opens this link') }} <small>{{ __('(optional)') }}</small></span><input name="link" value="{{ old('link') }}" maxlength="500" inputmode="url" autocapitalize="off" autocomplete="off" spellcheck="false" placeholder="https://"></label>
            <button type="submit" class="bn-go">{{ __('Add banner') }}</button>
        </form>

        <section class="bn-card" style="--n:2">
            <h3>{{ __('Your banners') }}</h3>
            <p>{{ __('The first one shows first.') }}@if ($bnCan && $banners->count() > 1) {{ __('Use the arrows to move them.') }}@endif</p>
            @if ($banners->isEmpty())
                <div class="bn-none"><i>{{ $bnIcon('picture') }}</i><b>{{ __('No banners yet') }}</b><span>{{ __('Add your first picture and it will show here.') }}</span></div>
            @else
                <ol class="bn-list" id="bn-list">
                    @foreach ($banners as $b)
                        @php $bnName = $b->title ?: __('Banner without a name'); @endphp
                        <li class="bn-row {{ $b->active ? '' : 'is-off' }}" data-id="{{ $b->id }}" data-title="{{ $b->title }}" data-link="{{ $b->link }}">
                            @if ($bnCan)<span class="bn-move"><button type="button" data-move="up" aria-label="{{ __('Move up') }}: {{ $bnName }}">{{ $bnIcon('up') }}</button><button type="button" data-move="down" aria-label="{{ __('Move down') }}: {{ $bnName }}">{{ $bnIcon('down') }}</button></span>@else<span></span>@endif
                            <span class="bn-pic"><img src="{{ route('media.show', $b->image) }}" alt="{{ $b->title }}" loading="lazy"></span>
                            <span class="bn-t"><b>{{ $bnName }}</b><small>{{ $b->link ? preg_replace('~^https?://(www\.)?~i', '', $b->link) : __('No link') }}</small></span>
                            <span class="bn-act">
                                @if ($bnCan)<button type="button" class="bn-ic" data-edit aria-label="{{ __('Edit') }}: {{ $bnName }}">{{ $bnIcon('edit') }}</button>@endif
                                <button type="button" class="bn-ic" data-del="{{ route('admin.banners.destroy', $b->id) }}" aria-label="{{ __('Delete') }}: {{ $bnName }}">{{ $bnIcon('bin') }}</button>
                                <span class="bn-sw"><input type="checkbox" role="switch" autocomplete="off" data-show="{{ route('admin.banners.toggle', $b->id) }}" aria-label="{{ __('Show to customers') }}: {{ $bnName }}" @checked($b->active)><i></i></span>
                            </span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>
</div>

@if ($bnCan)
<dialog class="bn-sheet" id="bn-edit" aria-labelledby="bn-edit-h">
    <form method="POST">
        @csrf
        <h3 id="bn-edit-h">{{ __('Edit banner') }}</h3>
        <span class="bn-pic"><img alt=""></span>
        <label class="bn-f"><span>{{ __('Name') }}</span><input name="title" maxlength="120"></label>
        <label class="bn-f"><span>{{ __('Opens this link') }}</span><input name="link" maxlength="500" inputmode="url" autocapitalize="off" autocomplete="off" spellcheck="false" placeholder="https://"></label>
        <p class="bn-say is-bad" role="alert" hidden></p>
        <button type="submit" class="bn-go">{{ __('Save') }}</button>
        <button type="button" class="bn-no">{{ __('Go back') }}</button>
    </form>
</dialog>
@endif
<dialog class="bn-sheet" id="bn-del" aria-labelledby="bn-del-h">
    <form method="POST">
        @csrf
        <h3 id="bn-del-h">{{ __('Delete this banner?') }}</h3>
        <span class="bn-pic"><img alt=""></span>
        <p>{{ __('The picture is removed for good. To only take it off for a while, turn off its switch instead.') }}</p>
        <button type="submit" class="bn-go">{{ __('Yes, delete') }}</button>
        <button type="button" class="bn-no">{{ __('Go back') }}</button>
    </form>
</dialog>

@push('scripts')
<script>window.BN = {{ \Illuminate\Support\Js::from(['csrf' => csrf_token(), 'update' => $bnCan ? route('admin.banners.update', '__ID__') : null]) }};</script>
@verbatim
<script>
(function () {
    const $ = id => document.getElementById(id), list = $('bn-list'), rows = () => list ? [...list.children] : [], calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const link = id => BN.update.replace('__ID__', id);
    function toast(text) { document.querySelectorAll('.bn-toast').forEach(t => t.remove()); const t = document.createElement('div'); t.className = 'bn-toast'; t.setAttribute('role', 'status'); t.textContent = text; document.querySelector('.bn').append(t); setTimeout(() => t.remove(), 2600); }
    async function send(url, data) {
        const res = await fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': BN.csrf }, body: JSON.stringify(data) });
        const body = await res.json().catch(() => null); if (!res.ok || !body || body.ok !== true) throw res.status;
    }
    const failed = e => toast(e === 419 || e === 401 ? 'You were signed out. Reload the page.' : 'Not saved. Please try again.');

    /* ── What customers see: the visible ones, sliding in order ── */
    const show = $('bn-show'), dots = $('bn-dots'); let at = 0, timer = 0;
    function go(i) { const pics = show.querySelectorAll('img'); if (!pics.length) return; at = (i + pics.length) % pics.length; pics.forEach((p, n) => p.classList.toggle('is-on', n === at)); [...dots.children].forEach((d, n) => { d.classList.toggle('is-on', n === at); d.setAttribute('aria-current', n === at); }); clearTimeout(timer); if (pics.length > 1 && !calm) timer = setTimeout(() => go(at + 1), 4000); }
    function draw() {
        const all = rows(), on = all.filter(r => !r.classList.contains('is-off')), off = all.length - on.length;
        $('bn-n').textContent = on.length + (on.length === 1 ? ' banner' : ' banners');
        $('bn-hid').textContent = off ? off + ' hidden' : on.length > 1 ? 'They change every few seconds.' : on.length ? 'Add another and they will slide.' : 'Nothing is showing right now.';
        show.replaceChildren(...on.map(r => { const i = document.createElement('img'); i.src = r.querySelector('img').src; i.alt = r.dataset.title || ''; return i; }));
        if (!on.length) { const s = document.createElement('span'); s.textContent = all.length ? 'All your banners are hidden' : 'Your banner will show here'; show.append(s); }
        dots.replaceChildren(...(on.length > 1 ? on.map((r, n) => { const b = document.createElement('button'); b.type = 'button'; b.setAttribute('aria-label', 'Show banner ' + (n + 1)); b.onclick = () => go(n); return b; }) : [])); dots.classList.toggle('is-still', calm);
        requestAnimationFrame(() => go(0));
    }
    draw();

    /* ── Show or hide ── */
    if (list) list.addEventListener('change', async e => {
        const c = e.target, row = c.closest('.bn-row'), on = c.checked; if (!c.dataset.show) return; if (c.dataset.busy) { c.checked = !on; return; }
        c.dataset.busy = 1; row.classList.toggle('is-off', !on); draw();
        try { await send(c.dataset.show, { show: on }); toast(on ? 'Customers can see it' : 'Hidden from customers'); } catch (x) { c.checked = !on; row.classList.toggle('is-off', on); draw(); failed(x); }
        delete c.dataset.busy;
    });

    /* ── Move: the two rows slide past each other ── */
    let moving = false;
    function swap(row, up) {
        const other = up ? row.previousElementSibling : row.nextElementSibling; if (!other) return false; const both = [row, other], was = both.map(r => r.getBoundingClientRect().top);
        up ? other.before(row) : other.after(row); if (!calm) both.forEach((r, i) => r.animate([{ translate: '0 ' + (was[i] - r.getBoundingClientRect().top) + 'px' }, { translate: '0 0' }], { duration: 320, easing: 'cubic-bezier(.2,.8,.2,1)' })); draw(); return true;
    }
    if (list) list.addEventListener('click', async e => {
        const m = e.target.closest('[data-move]'), row = e.target.closest('.bn-row');
        if (m) { const up = m.dataset.move === 'up'; if (moving || !swap(row, up)) return; moving = true; m.focus({ preventScroll: true }); try { await send(link(row.dataset.id), { move: m.dataset.move }); } catch (x) { swap(row, !up); failed(x); } moving = false; return; }
        const edit = e.target.closest('[data-edit]'), del = e.target.closest('[data-del]'); if (!edit && !del) return;
        const d = $(edit ? 'bn-edit' : 'bn-del'), f = d.querySelector('form'); d.querySelector('img').src = row.querySelector('img').src; f.action = edit ? link(row.dataset.id) : del.dataset.del;
        if (edit) { f.elements.title.value = row.dataset.title; f.elements.link.value = row.dataset.link; f.querySelector('.bn-say').hidden = true; } fit(); d.showModal(); d.querySelector('.bn-no').focus({ preventScroll: true });
    });
    const fit = () => { const v = window.visualViewport; if (v) { const s = document.documentElement.style; s.setProperty('--vh', v.height + 'px'); s.setProperty('--kb', Math.max(0, innerHeight - v.height - v.offsetTop) + 'px'); } };
    if (window.visualViewport) { visualViewport.addEventListener('resize', fit); visualViewport.addEventListener('scroll', fit); }

    // "tavinzos.com" becomes "https://tavinzos.com"
    function goodLink(i) { let v = i.value.trim(); if (v && !/^[a-z][a-z0-9+.-]*:/i.test(v)) v = 'https://' + v.replace(/^\/+/, ''); i.value = v; if (!v) return true; try { const u = new URL(v); return /^https?:$/.test(u.protocol) && (u.hostname.includes('.') || u.hostname === 'localhost'); } catch (e) { return false; } }
    document.querySelectorAll('.bn-sheet').forEach(d => {
        let sent = false, down = null; d.querySelector('.bn-no').onclick = () => d.close(); d.addEventListener('pointerdown', e => { down = e.target; }); d.addEventListener('click', e => { if (e.target === d && down === d) d.close(); });
        d.querySelector('form').addEventListener('submit', e => { const f = e.target, l = f.elements.link; if (sent) return e.preventDefault(); if (l && !goodLink(l)) { e.preventDefault(); const s = f.querySelector('.bn-say'); s.textContent = 'That link does not look right. It should look like https://tavinzos.com/numbers'; s.hidden = false; l.focus(); return; } sent = true; f.querySelector('.bn-go').textContent = 'One moment…'; });
    });

    /* ── Choose a picture: shown at once, and big photos are made smaller so they load fast ── */
    const form = $('bn-form'), file = $('bn-file'), drop = $('bn-drop'), say = $('bn-say'); let busy = null, sent = false, pick = 0;
    function tell(text, bad) { say.textContent = text; say.hidden = !text; say.classList.toggle('is-bad', !!bad); }
    function clear() { drop.classList.remove('has-pic'); drop.querySelectorAll('img').forEach(i => i.remove()); file.value = ''; }
    async function choose() {
        const f = file.files[0], me = ++pick; if (!f) { clear(); tell(''); return; }
        if (!/^image\/(jpeg|png|webp|gif)$/.test(f.type)) { clear(); return tell('Choose a JPG, PNG, WebP or GIF picture.', true); }
        const url = URL.createObjectURL(f), img = new Image(); img.src = url;
        try { await img.decode(); } catch (e) { if (me === pick) { clear(); tell('This picture could not be opened. Try another one.', true); } return; }
        if (me !== pick) return; const w = img.naturalWidth, h = img.naturalHeight, shape = w / h;
        drop.querySelectorAll('img').forEach(i => i.remove()); img.alt = ''; drop.prepend(img); drop.classList.add('has-pic');
        if ((w > 1800 || f.size > 1500000) && f.type !== 'image/gif') {
            const k = Math.min(1, 1800 / w), c = document.createElement('canvas'); c.width = Math.round(w * k); c.height = Math.round(h * k); const x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.drawImage(img, 0, 0, c.width, c.height);
            const small = await new Promise(r => c.toBlob(r, 'image/jpeg', .87)); if (me !== pick) return;
            if (small && small.size < f.size) { try { const t = new DataTransfer(); t.items.add(new File([small], f.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' })); file.files = t.files; } catch (e) { /* the original is sent */ } }
        }
        if (file.files[0].size > 4194304) { clear(); return tell('This picture is too big. The most is 4 MB.', true); }
        tell(w < 700 ? 'This picture is small, so it may look blurry.' : shape < 2.6 ? 'The top and bottom are cut to fit. This is how it will look.' : shape > 3.5 ? 'The sides are cut to fit. This is how it will look.' : 'Good size. This is how it will look.');
    }
    file.addEventListener('change', () => { busy = choose(); });
    ['dragover', 'dragenter'].forEach(n => drop.addEventListener(n, () => drop.classList.add('is-over'))); ['dragleave', 'drop'].forEach(n => drop.addEventListener(n, () => drop.classList.remove('is-over')));
    form.addEventListener('submit', async e => {
        e.preventDefault(); if (sent) return; sent = true; const b = form.querySelector('.bn-go'); b.style.opacity = .7; b.textContent = 'Uploading…'; await busy;
        const stop = (text, el) => { tell(text, true); el.focus(); sent = false; b.style.opacity = ''; b.textContent = 'Add banner'; };
        if (!file.files.length) return stop('Choose a picture first.', file); if (!goodLink(form.elements.link)) return stop('That link does not look right. It should look like https://tavinzos.com/numbers', form.elements.link);
        form.submit();
    });
    addEventListener('pageshow', e => { if (e.persisted) location.reload(); });
})();
</script>
@endverbatim
@endpush
@endsection