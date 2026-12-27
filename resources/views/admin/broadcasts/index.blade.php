@extends('layouts.admin')

@section('title', __('Broadcast email'))

@section('header')
    <div class="be-h"><h2>{{ __('Broadcast email') }}</h2><p>{{ __('Write once, send to many customers.') }}</p></div>
@endsection

@section('content')
@php
    $beSay = ['sending' => __('Sending'), 'paused' => __('Paused'), 'done' => __('Finished'), 'stopped' => __('Stopped')];
    $beOff = $lastRun === null || time() - $lastRun > 300;
@endphp
<style>
.be-h h2{margin:0;font-size:24px;font-weight:800;letter-spacing:-.04em;line-height:1.2;color:var(--ad-i)}.be-h p{margin:3px 0 0;font-size:13px;color:var(--ad-m)}
.be,.be-ask{color:var(--ad-i);font-size:13px;line-height:1.5}.be *,.be-ask *{box-sizing:border-box}.be [hidden]{display:none!important}.be :is(p,h3),.be-ask :is(p,h3){margin:0}
.be button,.be-ask button{font:inherit;cursor:pointer;-webkit-tap-highlight-color:transparent}
.be :is(button,input,textarea):focus-visible,.be-ask button:focus-visible,.be-pick input:focus-visible+span{outline:2px solid var(--ad-o);outline-offset:2px}
@keyframes be-in{from{opacity:0;translate:0 12px}}
.be-warn{margin-bottom:14px;padding:14px 16px;border-radius:18px;background:var(--ad-warnt);color:var(--ad-warn);animation:be-in .4s var(--ad-ease) both}.be-warn b{display:block;font-size:13.5px}.be-warn code{display:block;margin-top:8px;padding:9px 11px;border-radius:11px;background:var(--ad-s);color:var(--ad-i);font-size:12px;overflow-wrap:anywhere;user-select:all}
.be-cols{display:grid;grid-template-columns:minmax(0,1fr);gap:16px}
@media(min-width:1100px){.be-cols{grid-template-columns:minmax(0,1fr) minmax(0,440px);align-items:start}.be-see{position:sticky;top:0}}
.be-card{min-width:0;padding:18px;border:1px solid var(--ad-l);border-radius:24px;background:var(--ad-s);animation:be-in .45s var(--ad-ease) both}
.be-card h3{font-size:15px;font-weight:800;letter-spacing:-.02em}
.be-f{display:block;margin-top:16px}.be-f:first-child{margin-top:0}.be-f>b{display:flex;justify-content:space-between;gap:8px;margin-bottom:6px;font-size:13px;font-weight:700}.be-f>b small{font-weight:500;color:var(--ad-m)}.be-f>small{display:block;margin-top:6px;font-size:12px;color:var(--ad-m)}
.be .be-inp{display:block;width:100%;height:46px;margin:0;padding:0 14px;border:1.5px solid var(--ad-l);border-radius:14px;background:var(--ad-s);color:var(--ad-i);font:inherit;font-size:16px;box-shadow:none;outline-offset:0}.be textarea.be-inp{height:auto;min-height:210px;padding:12px 14px;line-height:1.55;resize:vertical}
@media(min-width:640px){.be .be-inp{font-size:14px}}
.be-two{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,190px),1fr));gap:9px}
.be-tools{display:flex;flex-wrap:wrap;gap:7px;margin-top:8px}.be-tools button{height:34px;padding:0 13px;border:0;border-radius:17px;background:var(--ad-f);color:var(--ad-i);font-size:12.5px;font-weight:600}
.be-pick{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,215px),1fr));gap:8px}
.be-pick label{position:relative;display:block;margin:0;cursor:pointer}.be-pick input{position:absolute;opacity:0;width:1px;height:1px}
.be-pick span{display:flex;align-items:center;gap:10px;height:100%;min-height:58px;padding:9px 13px;border:1.5px solid var(--ad-l);border-radius:16px;transition:border-color .2s,background .2s}
.be-pick i{flex:1;min-width:0;font-style:normal;font-size:13.5px;font-weight:700;line-height:1.35}.be-pick small{display:block;font-size:11.5px;font-weight:500;color:var(--ad-m)}.be-pick em{font-style:normal;font-weight:800;font-variant-numeric:tabular-nums}
.be-pick input:checked+span{border-color:var(--ad-o);background:var(--ad-ot)}.be-pick input:checked+span em{color:var(--ad-od)}
.be-go{display:inline-flex;align-items:center;justify-content:center;width:100%;min-height:48px;margin-top:18px;padding:8px 18px;border:0;border-radius:24px;background:var(--ad-o);color:#fff;font-size:14px!important;font-weight:700!important;transition:transform .15s,opacity .2s}.be-go:active{transform:scale(.985)}.be button:disabled,.be-ask button:disabled{opacity:.6;cursor:progress}
.be-say{margin-top:12px!important;padding:11px 14px;border-radius:14px;background:var(--ad-ot);color:var(--ad-od);font-weight:650}.be-say.is-ok{background:var(--ad-okt);color:var(--ad-ok)}
.be-see iframe{display:block;width:100%;height:480px;margin-top:12px;border:1px solid var(--ad-l);border-radius:16px;background:#f6f6f7}
.be-test{display:flex;gap:8px;margin-top:12px}.be-test .be-inp{flex:1;min-width:0}.be-test button{flex:none;height:46px;padding:0 17px;border:0;border-radius:14px;background:var(--ad-night);color:#fff;font-weight:700}.dark .be-test button{background:var(--ad-f)}
.be-list{margin-top:26px}.be-list>h3{margin-bottom:9px;font-size:16px;font-weight:800;letter-spacing:-.02em}
.be-row{padding:15px 17px;margin-bottom:9px;border:1px solid var(--ad-l);border-radius:20px;background:var(--ad-s)}
.be-r1{display:flex;align-items:flex-start;gap:12px}.be-r1>div{flex:1;min-width:0}.be-r1 b{display:block;font-size:14px;font-weight:700;line-height:1.4;overflow-wrap:anywhere}.be-r1 small,.be-r2 small{font-size:12px;color:var(--ad-m)}
.be-tag{flex:none;padding:3px 11px;border-radius:12px;background:var(--ad-f);color:var(--ad-m);font-size:12px;font-weight:700}.is-sending .be-tag{background:var(--ad-ot);color:var(--ad-od)}.is-done .be-tag{background:var(--ad-okt);color:var(--ad-ok)}.is-paused .be-tag{background:var(--ad-warnt);color:var(--ad-warn)}
.be-bar{height:8px;margin:12px 0 8px;overflow:hidden;border-radius:4px;background:var(--ad-f)}.be-bar i{display:block;height:100%;border-radius:4px;background:var(--ad-o);transition:width .6s var(--ad-ease)}.is-done .be-bar i{background:var(--ad-ok)}
.be-r2{display:flex;flex-wrap:wrap;align-items:center;gap:8px 12px}.be-r2>small{flex:1 1 100%;font-variant-numeric:tabular-nums}.be-r2 form{margin:0}.be-r2 button{height:34px;padding:0 14px;border:0;border-radius:17px;background:var(--ad-f);color:var(--ad-i);font-size:12.5px;font-weight:700}.be-r2 .is-main{background:var(--ad-ot);color:var(--ad-od)}
.be-prob{margin-top:10px!important;padding:10px 13px;border-radius:13px;background:var(--ad-warnt);color:var(--ad-warn);font-size:12.5px;overflow-wrap:anywhere}
.be-none{padding:26px;border:1.5px dashed var(--ad-l);border-radius:20px;text-align:center;color:var(--ad-m)}
.be-ask{width:min(380px,calc(100vw - 28px));max-width:none;margin:auto;padding:24px 20px 16px;border:0;border-radius:26px;background:var(--ad-s);text-align:center}.be-ask[open]{animation:be-in .25s var(--ad-ease)}.be-ask::backdrop{background:rgba(20,10,6,.55)}.be-ask h3{font-size:18px;font-weight:800;letter-spacing:-.03em}.be-ask p{margin-top:7px;color:var(--ad-m)}.be-ask .is-back{width:100%;height:44px;margin-top:4px;border:0;background:none;color:var(--ad-m);font-weight:600}
@media(min-width:640px){.be-r2>small{flex:1 1 180px}}
@media(prefers-reduced-motion:reduce){.be *,.be-ask{animation:none!important;transition:none!important}}
</style>

<div class="be">
    @if (session('error'))<p class="be-say" role="alert" style="margin:0 0 14px!important">{{ session('error') }}</p>@endif
    @if (! $linkOk)<div class="be-warn"><b>{{ __('One line is missing in routes/api.php') }}</b>{{ __('Nothing can be sent until customers have a way to unsubscribe.') }}</div>@endif
    @if ($beOff)<div class="be-warn"><b>{{ __('The sender is not running') }}</b>{{ __('Emails wait until your hosting runs this every minute. Add it under Cron Jobs in cPanel:') }}<code>* * * * * cd {{ base_path() }} &amp;&amp; php artisan schedule:run &gt;/dev/null 2&gt;&amp;1</code></div>@endif

    <div class="be-cols">
        <form class="be-card" id="be-form" autocomplete="off" novalidate>
            <label class="be-f"><b>{{ __('Subject') }}</b><input class="be-inp" name="subject" maxlength="150" placeholder="{{ __('New numbers are in, {name}') }}"></label>
            <div class="be-f"><b><label for="be-body" style="margin:0">{{ __('Message') }}</label></b>
                <textarea class="be-inp" id="be-body" name="body" maxlength="20000" placeholder="{{ __("Hi {name},\n\nWrite your message here.") }}"></textarea>
                <div class="be-tools"><button type="button" data-add="name">{{ __('Add first name') }}</button><button type="button" data-add="bold">{{ __('Bold') }}</button><button type="button" data-add="list">{{ __('List') }}</button></div>
            </div>
            <div class="be-f"><b>{{ __('Button') }}<small>{{ __('Optional') }}</small></b>
                <div class="be-two"><input class="be-inp" name="button_text" maxlength="40" placeholder="{{ __('Words, like Buy now') }}" aria-label="{{ __('Button words') }}"><input class="be-inp" name="button_url" maxlength="500" inputmode="url" autocapitalize="none" placeholder="{{ url('/') }}" aria-label="{{ __('Button link') }}"></div>
            </div>
            <div class="be-f"><b id="be-who">{{ __('Who gets it') }}@if ($offs)<small>{{ trans_choice(':n person unsubscribed|:n people unsubscribed', $offs, ['n' => number_format($offs)]) }}</small>@endif</b>
                <div class="be-pick" role="radiogroup" aria-labelledby="be-who">
                    @foreach ($groups as $g)<label><input type="radio" name="audience" value="{{ $g['key'] }}" data-n="{{ $g['count'] }}" @checked($loop->first)><span><i>{{ $g['name'] }}<small>{{ $g['about'] }}</small></i><em>{{ number_format($g['count']) }}</em></span></label>@endforeach
                </div>
            </div>
            <div class="be-f"><b id="be-how">{{ __('How fast') }}</b>
                <div class="be-pick" role="radiogroup" aria-labelledby="be-how">
                    <label><input type="radio" name="speed" value="all" @checked($perHour === 0)><span><i>{{ __('All at once') }}<small>{{ __('For a mailing service with a big limit') }}</small></i></span></label>
                    <label><input type="radio" name="speed" value="slow" @checked($perHour !== 0)><span><i>{{ __('Slowly') }}<small>{{ __('For hosting mail with an hourly limit') }}</small></i></span></label>
                </div>
                <label id="be-slow" style="display:block;margin:12px 0 0"><b style="display:block;margin-bottom:6px;font-size:13px">{{ __('Emails each hour') }}</b><input class="be-inp" name="per_hour" inputmode="numeric" maxlength="6" value="{{ $perHour ?: 200 }}"></label>
                <small id="be-time"></small>
            </div>
            <p class="be-say" id="be-say" role="alert" hidden></p>
            <button type="submit" class="be-go" id="be-send"></button>
        </form>

        <section class="be-card be-see">
            <h3>{{ __('How it looks') }}</h3>
            <iframe id="be-view" sandbox="" title="{{ __('Preview of the email') }}"></iframe>
            <div class="be-test"><input class="be-inp" id="be-to" type="email" inputmode="email" autocapitalize="none" value="{{ $me }}" placeholder="you@example.com" aria-label="{{ __('Send a test to') }}"><button type="button" id="be-try">{{ __('Send test') }}</button></div>
            <p class="be-say" id="be-tsay" role="status" hidden></p>
        </section>
    </div>

    <section class="be-list">
        <h3>{{ __('Sent and sending') }}</h3>
        @forelse ($items as $b)
            <article class="be-row is-{{ $b['status'] }}" data-id="{{ $b['id'] }}" data-status="{{ $b['status'] }}">
                <div class="be-r1"><div><b>{{ $b['subject'] }}</b><small>{{ $b['group'] }}, {{ $b['when'] }}@if ($b['by']), {{ $b['by'] }}@endif</small></div><span class="be-tag">{{ $beSay[$b['status']] ?? $b['status'] }}</span></div>
                <div class="be-bar"><i style="width:{{ $b['percent'] }}%"></i></div>
                <div class="be-r2"><small data-words>{{ __(':a of :b sent', ['a' => number_format($b['sent']), 'b' => number_format($b['total'])]) }}@if ($b['failed']), {{ number_format($b['failed']) }} {{ __('failed') }}@endif</small>
                    @foreach (match (true) { $b['status'] === 'sending' => ['pause' => __('Pause'), 'stop' => __('Stop')], $b['status'] === 'paused' => ['resume' => __('Go on'), 'stop' => __('Stop')], $b['status'] === 'done' && $b['failed'] > 0 => ['retry' => __('Try failed ones again')], default => [] } as $to => $label)
                        <form method="POST" action="{{ route('admin.broadcasts.state', $b['id']) }}">@csrf<input type="hidden" name="to" value="{{ $to }}"><button @class(['is-main' => $to !== 'stop']) @if ($to === 'stop') data-sure @endif>{{ $label }}</button></form>
                    @endforeach
                </div>
                @if ($b['status'] === 'paused' && $b['problem'])<p class="be-prob"><b>{{ __('Paused because your mail server refused the emails.') }}</b> {{ $b['problem'] }}</p>@endif
            </article>
        @empty
            <div class="be-none">{{ __('Nothing sent yet.') }}</div>
        @endforelse
    </section>
</div>

<dialog class="be-ask" id="be-ask" aria-labelledby="be-q"><h3 id="be-q"></h3><p id="be-qs"></p><button type="button" class="be-go" id="be-yes"></button><button type="button" class="is-back" id="be-no">{{ __('Go back') }}</button></dialog>

<script>window.BE = {{ \Illuminate\Support\Js::from(['csrf' => csrf_token(), 'max' => $maxHour, 'preview' => route('admin.broadcasts.preview'), 'test' => route('admin.broadcasts.test'), 'store' => route('admin.broadcasts.store'), 'progress' => route('admin.broadcasts.progress')]) }};</script>
@verbatim
<script>
(() => {
    const $ = (id) => document.getElementById(id), form = $('be-form'), f = form.elements, n = (x) => Number(x).toLocaleString('en-US');
    const words = () => ({ subject: f.subject.value.trim(), body: f.body.value.trim(), button_text: f.button_text.value.trim(), button_url: f.button_url.value.trim() });
    async function post(url, data) {
        const r = await fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': BE.csrf }, body: JSON.stringify(data) }).catch(() => null);
        if (!r) return { ok: false, message: 'Could not reach the server. Check your connection.' };
        const b = await r.json().catch(() => ({}));
        if (r.status === 401 || r.status === 419) return { ok: false, message: 'You were signed out. Reload the page and log in.' };
        return r.ok ? { ok: true, ...b } : { ok: false, message: b.message || 'That did not work. Please try again.' };
    }
    const say = (id, text, good) => { $(id).textContent = text || ''; $(id).hidden = !text; $(id).classList.toggle('is-ok', !!good); };
    const newId = () => Array.from(crypto.getRandomValues(new Uint8Array(12)), (x) => x.toString(16).padStart(2, '0')).join('');
    let uid = newId(), busy = false, timer = null, ask = 0;

    /* A half-written email stays on this device */
    const KEY = 'be-draft', put = () => { try { localStorage.setItem(KEY, JSON.stringify(words())); } catch (e) {} };
    try { const d = JSON.parse(localStorage.getItem(KEY) || 'null'); if (d) Object.keys(words()).forEach((k) => { f[k].value = d[k] || ''; }); } catch (e) {}

    const people = () => Number(form.querySelector('[name=audience]:checked').dataset.n), fast = () => f.speed.value === 'all', rate = () => (fast() ? 0 : parseInt(f.per_hour.value.replace(/\D/g, ''), 10) || 0), okRate = () => fast() || (rate() >= 10 && rate() <= BE.max);
    function long(min) { return min < 60 ? 'about ' + Math.max(1, min) + ' min' : min < 2880 ? 'about ' + Math.round(min / 60) + ' hours' : 'about ' + Math.round(min / 1440) + ' days'; }
    function draw() {
        const p = people(), r = rate(); $('be-slow').hidden = fast();
        $('be-time').textContent = !okRate() ? 'Type a number from 10 to ' + n(BE.max) + '.' : p && fast() ? 'It starts within a minute and goes as fast as your mailing service takes them.' : p ? 'This will take ' + long(Math.ceil(p / r * 60)) + '. Ask your hosting for its hourly limit and stay below it.' : 'Nobody is in this group.';
        $('be-send').textContent = busy ? 'Starting…' : p === 1 ? 'Send to 1 customer' : 'Send to ' + n(p) + ' customers'; $('be-send').disabled = busy || !p;
    }
    async function view() { const mine = ++ask, r = await post(BE.preview, words()); if (mine === ask && r.html) $('be-view').srcdoc = r.html; }
    form.addEventListener('input', () => { put(); say('be-say'); draw(); clearTimeout(timer); timer = setTimeout(view, 450); });

    form.querySelectorAll('[data-add]').forEach((b) => b.addEventListener('click', () => {
        const t = f.body, a = t.selectionStart, z = t.selectionEnd, s = t.value.slice(a, z), k = b.dataset.add;
        const add = k === 'name' ? '{name}' : k === 'bold' ? '**' + (s || 'bold words') + '**' : (a && t.value[a - 1] !== '\n' ? '\n\n' : '') + (s || 'First\nSecond').split('\n').map((l) => '- ' + l).join('\n');
        t.setRangeText(add, a, z, 'end'); t.focus(); form.dispatchEvent(new Event('input'));
    }));

    function missing() { const w = words(); return !w.subject ? 'Type a subject.' : !w.body ? 'Type your message.' : !!w.button_text !== !!w.button_url ? 'The button needs both words and a link.' : ''; }

    $('be-try').addEventListener('click', async () => {
        const m = missing() || (!$('be-to').value.trim() ? 'Type the address for the test.' : ''); if (m) return say('be-tsay', m);
        $('be-try').disabled = true; say('be-tsay'); const r = await post(BE.test, { ...words(), to: $('be-to').value.trim() }); $('be-try').disabled = false; say('be-tsay', r.message, r.ok);
    });

    /* One window asks before anything that cannot be undone */
    let yes = null; const box = $('be-ask');
    function sure(q, text, go, act) { $('be-q').textContent = q; $('be-qs').textContent = text; $('be-yes').textContent = go; yes = act; box.showModal(); }
    $('be-yes').addEventListener('click', () => { box.close(); const act = yes; yes = null; if (act) act(); });
    $('be-no').addEventListener('click', () => box.close());

    form.addEventListener('submit', (e) => {
        e.preventDefault(); if (busy) return;
        const m = missing() || (!okRate() ? 'Emails each hour must be from 10 to ' + n(BE.max) + '.' : ''); if (m) return say('be-say', m);
        sure('Send to ' + n(people()) + (people() === 1 ? ' customer?' : ' customers?'), 'Emails that are already out cannot be taken back. Did you send yourself a test?', 'Yes, start sending', async () => {
            if (busy) return; busy = true; draw();
            const r = await post(BE.store, { ...words(), uid, audience: form.querySelector('[name=audience]:checked').value, per_hour: rate() });
            if (r.ok) { try { localStorage.removeItem(KEY); } catch (x) {} return location.reload(); }
            busy = false; draw(); say('be-say', r.message);   // the same uid stays, so trying again can never start it twice
        });
    });
    document.querySelectorAll('[data-sure]').forEach((b) => b.addEventListener('click', (e) => { e.preventDefault(); sure('Stop this broadcast?', 'The rest will never get it. Use Pause if you only want to wait.', 'Yes, stop it', () => b.form.submit()); }));

    /* Live progress */
    async function live() {
        if (!document.querySelector('[data-status=sending]')) return;
        if (!document.hidden) {
            const r = await fetch(BE.progress, { credentials: 'same-origin', headers: { Accept: 'application/json' } }).then((x) => (x.ok ? x.json() : null)).catch(() => null);
            for (const b of (r && r.items) || []) {
                const row = document.querySelector('[data-id="' + b.id + '"]'); if (!row) continue;
                if (b.status !== row.dataset.status && !words().body) return location.reload();
                row.querySelector('.be-bar i').style.width = b.percent + '%';
                row.querySelector('[data-words]').textContent = n(b.sent) + ' of ' + n(b.total) + ' sent' + (b.failed ? ', ' + n(b.failed) + ' failed' : '') + (b.minutes ? ', ' + long(b.minutes) + ' left' : '');
            }
        }
        setTimeout(live, 10000);
    }
    draw(); view(); live();
})();
</script>
@endverbatim
@endsection