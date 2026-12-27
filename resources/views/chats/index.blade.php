@extends('layouts.app')

@section('title', __('Messages'))

@push('head')
{{-- The chat page stays calm: no community popup, and nothing sits on top of the Send button --}}
<script>window.quietPage = true;</script>
<style>
.app-wa,#aistaff-chat-widget{display:none!important}
@if ($chat)
.app-heading,.app-foot{display:none!important}
.app-content.app-page{padding-bottom:calc(var(--tabbar) + 12px + env(safe-area-inset-bottom,0px))}
@media(min-width:1024px){.app-content.app-page{padding-bottom:26px}}
@endif
.ch{display:grid;grid-template-columns:minmax(0,1fr);gap:16px;color:var(--ink);font-size:13.5px;line-height:1.5}
.ch *{box-sizing:border-box}.ch :is(p,h2,ul){margin:0}.ch ul{padding:0;list-style:none}.ch a{color:inherit;text-decoration:none}
.ch :is(a,button,textarea,select):focus-visible{outline:2px solid var(--accent);outline-offset:-2px}
.ch-list{border:1px solid var(--line);border-radius:20px;background:var(--surface);overflow:hidden}
.ch-list a{display:flex;align-items:center;gap:12px;min-height:68px;padding:11px 14px}.ch-list li+li a{border-top:1px solid var(--line)}.ch-list a:hover{background:var(--bg)}.ch-list a[aria-current]{background:var(--blue-t)}
.ch-face{display:grid;place-items:center;width:42px;height:42px;flex:none;border-radius:50%;background:var(--peach);color:var(--brown);font-size:14px;font-weight:800}
.ch-text{flex:1;min-width:0}.ch-text b,.ch-text small{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.ch-text b{font-weight:700}.ch-text small{color:var(--muted);font-size:12.5px}
.ch-list .is-new small{color:var(--ink);font-weight:700}.ch-when{flex:none;display:grid;justify-items:end;gap:5px;color:var(--muted);font-size:12px}.ch-when i{width:10px;height:10px;border-radius:50%;background:var(--blue)}
.ch-box{display:flex;flex-direction:column;min-width:0;height:calc(100vh - 86px - var(--tabbar));height:calc(100dvh - 86px - var(--tabbar) - env(safe-area-inset-bottom,0px));min-height:320px;border:1px solid var(--line);border-radius:20px;background:var(--surface);overflow:hidden}
.ch-top{display:flex;align-items:center;gap:10px;flex:none;padding:10px 10px 10px 8px;border-bottom:1px solid var(--line)}.ch-top h2{font-size:15px;font-weight:800;letter-spacing:-.02em;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.ch-top small{display:block;color:var(--muted);font-size:12.5px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ch-ico{display:grid;place-items:center;width:42px;height:42px;flex:none;padding:0;border:0;border-radius:50%;background:none;color:var(--ink);cursor:pointer}.ch-ico:hover{background:var(--bg)}.ch-ico svg{width:19px;height:19px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.ch-back-money{min-height:40px;padding:0 15px;flex:none;border:1px solid var(--line);border-radius:99px;background:var(--surface);color:var(--ink);font-family:inherit;font-size:13px;font-weight:700;cursor:pointer}.ch-back-money:hover{border-color:var(--accent);color:var(--accent)}
.ch-orders{display:grid;gap:8px;margin:0;padding:0;border:0}.ch-orders legend{margin-bottom:8px;padding:0;font-weight:700}
.ch-orders label{position:relative;display:block;padding:13px 15px 13px 46px;border:1px solid var(--line);border-radius:16px;cursor:pointer}.ch-orders label:has(:checked){border-color:var(--accent);background:var(--blue-t)}.ch-orders label:has(:focus-visible){outline:2px solid var(--accent);outline-offset:2px}
.ch-orders input{position:absolute;left:15px;top:16px;width:18px;height:18px;margin:0;accent-color:var(--blue)}.ch-orders b{display:block;overflow-wrap:anywhere}.ch-orders small{display:block;color:var(--muted);font-size:12.5px}
.ch-sums{display:grid;gap:7px;margin-top:16px!important;padding:14px 16px;border-radius:16px;background:var(--bg)}.ch-sums>div{display:flex;justify-content:space-between;gap:12px}.ch-sums dd{margin:0;font-weight:700;font-variant-numeric:tabular-nums}.ch-sums .is-all{padding-top:8px;border-top:1px solid var(--line);font-size:15px;font-weight:800}
.ch-rule{flex:none;padding:9px 14px;background:var(--peach);color:var(--brown);font-size:12.5px;font-weight:500}
.ch-msgs{display:flex;flex-direction:column;gap:3px;flex:1;min-height:0;padding:14px;overflow-y:auto;overscroll-behavior:contain}
.ch-msgs>:first-child{margin-top:auto}
.ch-day{align-self:center;margin:10px 0 6px;color:var(--muted);font-size:12px;font-weight:600}
.ch-m{max-width:min(82%,460px);padding:9px 13px;border-radius:18px;background:var(--bg);font-size:14px;white-space:pre-wrap;overflow-wrap:anywhere}.ch-m small{float:right;margin:6px 0 -3px 12px;color:var(--muted);font-size:11px;font-variant-numeric:tabular-nums}
.dark .ch-m{background:#26262b}
.ch-m.is-me{align-self:flex-end;background:var(--blue);color:#fff;border-bottom-right-radius:6px}.ch-m.is-me small{color:rgba(255,255,255,.85)}.ch-m.is-them{align-self:flex-start;border-bottom-left-radius:6px}
.ch-m.is-team{align-self:center;max-width:92%;background:var(--mint-t);color:var(--ink)}.ch-m.is-team b{display:block;color:var(--mint);font-size:12px}
.ch-seen{align-self:flex-end;color:var(--muted);font-size:12px}.ch-more{align-self:center;min-height:36px;padding:0 14px;border:1px solid var(--line);border-radius:99px;background:var(--surface);color:var(--ink);font-size:12.5px;font-weight:700;cursor:pointer}
.ch-start{margin:auto;padding:20px;text-align:center;color:var(--muted)}.ch-start b{display:block;color:var(--ink);font-size:15px}
.ch-err{flex:none;padding:10px 14px;background:rgba(220,38,38,.09);color:#b91c1c;font-weight:600}.dark .ch-err{color:#fca5a5}.ch-err[hidden]{display:none}
.ch-send{display:flex;align-items:flex-end;gap:8px;flex:none;margin:0;padding:10px;border-top:1px solid var(--line)}
.ch-send textarea{flex:1;min-width:0;height:46px;max-height:130px;margin:0;padding:11px 16px;border:1px solid var(--line);border-radius:23px;background:var(--bg);color:var(--ink);font-size:16px;line-height:1.4;resize:none;box-shadow:none}.ch-send textarea:focus{border-color:var(--accent);outline:0}.ch-send textarea::placeholder{color:var(--muted)}
.ch-send button{display:grid;place-items:center;width:46px;height:46px;flex:none;padding:0;border:0;border-radius:50%;background:var(--blue);color:#fff;cursor:pointer}.ch-send button:hover{background:var(--blue-2)}.ch-send button[disabled]{opacity:.5;cursor:default}.ch-send svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.ch-shut{flex:none;padding:16px;border-top:1px solid var(--line);text-align:center;color:var(--muted);font-weight:600}
.ch-none{display:grid;place-content:center;min-height:240px;padding:40px 20px;border:1px dashed var(--line);border-radius:20px;text-align:center;color:var(--muted)}.ch-none b{color:var(--ink);font-size:15px}
@media(max-width:1023px){.ch.is-open .ch-side{display:none}.ch:not(.is-open) .ch-none.is-pick{display:none}}
@media(min-width:1024px){.ch{grid-template-columns:320px minmax(0,1fr);align-items:start}.ch.is-empty{grid-template-columns:minmax(0,1fr)}.ch-side{max-height:calc(100dvh - 120px);overflow-y:auto;border-radius:20px}.ch-box{height:calc(100dvh - 120px)}.ch-back{display:none}.ch-top{padding-left:14px}.ch-send textarea{font-size:14px}}
</style>
@endpush

@section('content')
@include('seller._style')
@if ($errors->any())<div class="sv"><div class="sv-no" role="alert" style="margin:0 0 14px!important">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div></div>@endif

<div class="ch {{ $chat ? 'is-open' : '' }} {{ $chats->isEmpty() && ! $chat ? 'is-empty' : '' }}">
    {{-- ───────── Your chats ───────── --}}
    @if ($chats->isNotEmpty())
        <nav class="ch-side" aria-label="{{ __('Your chats') }}">
            <ul class="ch-list">
                @foreach ($chats as $c)
                    @php $chNew = $c->unread && ! ($chat && $chat->id === $c->id); $chAt = \Illuminate\Support\Carbon::parse($c->last_at); @endphp
                    <li><a href="{{ route('chats.show', $c->id) }}" class="{{ $chNew ? 'is-new' : '' }}" @if ($chat && $chat->id === $c->id) aria-current="true" @endif>
                        <span class="ch-face" aria-hidden="true">{{ mb_strtoupper(mb_substr($c->with, 0, 1)) }}</span>
                        <span class="ch-text"><b>{{ $c->with }}</b><small>{{ $c->last_sender === $c->side ? __('You:') . ' ' : ($c->last_sender === 'admin' ? __('Our team:') . ' ' : '') }}{{ $c->last_text }}</small></span>
                        <span class="ch-when">{{ $chAt->isToday() ? $chAt->format('H:i') : $chAt->format('j M') }}@if ($chNew)<i title="{{ __('New') }}"></i>@endif</span>
                    </a></li>
                @endforeach
            </ul>
        </nav>
    @elseif (! $chat)
        <div class="ch-none"><b>{{ __('No messages yet') }}</b><span>{{ __('Open a product from another seller and press "Ask the seller".') }}</span></div>
    @endif

    {{-- ───────── The open chat ───────── --}}
    @if ($chat)
        <section class="ch-box" id="ch" data-send="{{ route('chats.send', $chat->id) }}" data-get="{{ route('chats.messages', $chat->id) }}" data-me="{{ $chat->side }}">
            <header class="ch-top">
                <a href="{{ route('chats.index') }}" class="ch-ico ch-back" aria-label="{{ __('All messages') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg></a>
                <span class="ch-face" aria-hidden="true">{{ mb_strtoupper(mb_substr($chat->with, 0, 1)) }}</span>
                <div style="flex:1;min-width:0"><h2>{{ $chat->with }}</h2><small>{{ $chat->product_name ? __('About') . ' ' . $chat->product_name : __('Seller') }}{{ $orders ? ', ' . $orders . ' ' . ($orders === 1 ? __('order') : __('orders')) : '' }}</small></div>
                @if ($refunds->isNotEmpty())<button type="button" class="ch-back-money" id="ch-refund">{{ __('Refund') }}</button>@endif
                <button type="button" class="ch-ico" id="ch-report" aria-label="{{ __('Report this chat') }}" title="{{ __('Report this chat') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 21V4M6 5h11.500l-2.500 4 2.500 4H6"/></svg></button>
            </header>
            <p class="ch-rule">
                @if ($chat->side === 'seller'){{ __('Keep the chat and payment here. Do not ask the buyer to use WhatsApp or any other app, or your shop can be closed.') }}
                @else{{ __('Stay here to be protected. If the seller asks for WhatsApp or another way to pay, report it. Never send a password.') }}@endif
                {{ __('Our team can read this chat.') }}
            </p>
            <div class="ch-msgs" id="ch-msgs" tabindex="0" role="log" aria-label="{{ __('Messages') }}"></div>
            <div class="ch-err" id="ch-err" role="alert" hidden></div>
            @if ($chat->closed && ! ($chat->side === 'seller' && ! $chat->chat_rules_at))
                <p class="ch-shut">{{ $chat->closed }}</p>
            @else
                <form class="ch-send" id="ch-form">
                    <textarea id="ch-text" rows="1" maxlength="1000" placeholder="{{ __('Write a message') }}" aria-label="{{ __('Write a message') }}" enterkeyhint="send"></textarea>
                    <button type="submit" aria-label="{{ __('Send') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5M6 11l6-6 6 6"/></svg></button>
                </form>
            @endif
        </section>

        <dialog class="sv sv-dlg" id="ch-report-box" aria-labelledby="ch-report-h" style="max-width:440px">
            <header><h3 id="ch-report-h">{{ __('Report this chat') }}</h3><button type="button" class="sv-x" data-shut aria-label="{{ __('Close') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button></header>
            <form method="POST" action="{{ route('chats.report', $chat->id) }}">
                @csrf
                <div class="sv-body"><div class="sv-form">
                    <label class="sv-f w"><span>{{ __('What is wrong?') }}</span><select name="reason">@foreach ($reasons as $k => $t)<option value="{{ $k }}">{{ __($t) }}</option>@endforeach</select></label>
                    <label class="sv-f w"><span>{{ __('Tell us more') }} <i>{{ __('optional') }}</i></span><textarea name="note" rows="3" maxlength="500"></textarea></label>
                    @if ($chat->side === 'buyer')<p class="w" style="color:var(--muted)">{{ __('For your money back on an order, use') }} <a href="{{ route('seller.reports') }}" style="color:var(--accent);font-weight:700">{{ __('Report a problem') }}</a>.</p>@endif
                </div></div>
                <footer><button type="submit" class="sv-go">{{ __('Send report') }}</button></footer>
            </form>
        </dialog>
        @if ($refunds->isNotEmpty())
        <dialog class="sv sv-dlg" id="ch-refund-box" aria-labelledby="ch-refund-h" style="max-width:460px">
            <header><h3 id="ch-refund-h">{{ __('Refund') }} {{ $chat->with }}</h3><button type="button" class="sv-x" data-shut aria-label="{{ __('Close') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button></header>
            <form method="POST" action="{{ route('chats.refund', $chat->id) }}">
                @csrf
                <div class="sv-body">
                    <fieldset class="ch-orders">
                        <legend>{{ __('Which order?') }}</legend>
                        @foreach ($refunds as $o)
                            <label><input type="radio" name="order" value="{{ $o->id }}" required @checked($loop->first)
                                data-net="{{ \App\Support\SellerMoney::format((float) $o->net) }}" data-fee="{{ \App\Support\SellerMoney::format((float) $o->fee) }}" data-all="{{ \App\Support\SellerMoney::format((float) $o->gross) }}">
                                <b>{{ $o->product_name }}</b><small>{{ $o->quantity }} {{ __('for') }} {{ \App\Support\SellerMoney::format((float) $o->gross) }}, {{ \Illuminate\Support\Carbon::parse($o->created_at)->format('j M, H:i') }}, {{ __('order') }} {{ $o->reference }}{{ $o->status === 'disputed' ? '. ' . __('The buyer reported this one.') : '' }}</small></label>
                        @endforeach
                    </fieldset>
                    <dl class="ch-sums" aria-live="polite">
                        <div><dt>{{ __('From your balance') }}</dt><dd data-sum="net"></dd></div>
                        <div><dt>{{ __('Our fee, given back') }}</dt><dd data-sum="fee"></dd></div>
                        <div class="is-all"><dt>{{ __('The buyer gets') }}</dt><dd data-sum="all"></dd></div>
                    </dl>
                    <label class="sv-tick" style="margin-top:14px"><input type="checkbox" name="sure" value="1" required><span>{{ __('I understand this cannot be undone. The buyer has already seen these accounts or codes, so I will not sell them again.') }}</span></label>
                </div>
                <footer><button type="submit" class="sv-go">{{ __('Refund') }} <span data-sum="all" style="margin-left:5px"></span></button></footer>
            </form>
        </dialog>
        @endif
        @if ($chat->side === 'seller') @include('chats._rule', ['seller' => (object) ['status' => $chat->seller_status, 'chat_rules_at' => $chat->chat_rules_at]]) @endif
    @elseif ($chats->isNotEmpty())
        <div class="ch-none is-pick"><b>{{ __('Pick a chat') }}</b><span>{{ __('Your messages open here.') }}</span></div>
    @endif
</div>
@endsection

@if ($chat)
@push('scripts')
<script>
window.chatPage = {{ \Illuminate\Support\Js::from(['messages' => $messages, 'seen' => (int) ($chat->side === 'buyer' ? $chat->seller_seen_id : $chat->buyer_seen_id), 't' => [
    'team' => __('Our team'), 'seen' => __('Seen'), 'more' => __('Earlier messages'), 'start' => __('Say hello'), 'hint' => $chat->side === 'buyer' ? __('Ask anything about the product before you buy.') : __('Tell the buyer how you can help.'),
    'lost' => __('Not sent. Check your connection and press Send again.'), 'fast' => __('You are sending too fast. Wait a moment.'), 'old' => __('This page is too old. Refresh it and send again.'),
]]) }};
</script>
@verbatim
<script>
(function () {
    const P = window.chatPage, T = P.t, $ = (id) => document.getElementById(id), root = $('ch'), log = $('ch-msgs'), form = $('ch-form'), text = $('ch-text'), err = $('ch-err');
    const me = root.dataset.me, csrf = document.querySelector('meta[name="csrf-token"]').content, FULL = 60;
    let list = P.messages, seen = P.seen, more = list.length >= FULL;
    const make = (tag, cls, txt) => { const n = document.createElement(tag); if (cls) n.className = cls; if (txt != null) n.textContent = txt; return n; };
    const lastId = () => (list.length ? list[list.length - 1].id : 0);
    const atEnd = () => log.scrollHeight - log.scrollTop - log.clientHeight < 90;

    // Messages are always written as plain text, never as HTML.
    function draw(stick) {
        const from = log.scrollHeight - log.scrollTop; let day = '';
        const out = [];
        if (more) { const b = make('button', 'ch-more', T.more); b.type = 'button'; b.onclick = earlier; out.push(b); }
        if (!list.length) { const s = make('div', 'ch-start'); s.append(make('b', '', T.start), T.hint); out.push(s); }
        list.forEach((m) => {
            if (m.day !== day) out.push(make('div', 'ch-day', day = m.day));
            const n = make('div', 'ch-m ' + (m.from === me ? 'is-me' : m.from === 'admin' || m.from === 'system' ? 'is-team' : 'is-them'));
            if (m.from === 'admin') n.append(make('b', '', T.team));
            n.append(m.body, make('small', '', m.time)); out.push(n);
        });
        const end = list[list.length - 1]; if (end && end.from === me && seen >= end.id) out.push(make('div', 'ch-seen', T.seen));
        log.replaceChildren(...out);
        log.scrollTop = stick ? log.scrollHeight : log.scrollHeight - from;
    }
    function add(news) { const have = new Set(list.map((m) => m.id)); news = news.filter((m) => !have.has(m.id)); if (news.length) list = list.concat(news).sort((a, b) => a.id - b.id); return news.length; }
    async function earlier(e) {
        e.currentTarget.disabled = true;
        try { const d = await (await fetch(root.dataset.get + '?before=' + list[0].id, { headers: { Accept: 'application/json' } })).json(); more = d.messages.length >= FULL; list = d.messages.concat(list); } catch (x) {}
        draw(false);
    }

    // Look for new messages: every 4 seconds while busy, slower when quiet, never in a hidden tab.
    let timer = 0, quiet = 0, looking = false;
    async function look() {
        clearTimeout(timer);
        if (document.hidden || looking) return;
        looking = true;
        try {
            const r = await fetch(root.dataset.get + '?after=' + lastId(), { headers: { Accept: 'application/json' } });
            if (r.ok) {
                const d = await r.json(), stick = atEnd(), n = add(d.messages), was = seen; seen = d.seen;
                if (n || was !== seen) draw(stick);
                quiet = n ? 0 : quiet + 1;
                if (!d.open && form) return location.reload();
            } else if (r.status === 401 || r.status === 404) return;
        } catch (x) { quiet++; } finally { looking = false; }
        timer = setTimeout(look, quiet > 30 ? 12000 : 4000);
    }
    document.addEventListener('visibilitychange', () => { quiet = 0; look(); });

    if (form) {
        const say = (t) => { err.textContent = t || ''; err.hidden = !t; };
        const fit = () => { text.style.height = '46px'; text.style.height = Math.min(text.scrollHeight + 2, 130) + 'px'; };
        let nonce = null, busy = false;
        text.addEventListener('input', () => { nonce = null; say(''); fit(); });
        text.addEventListener('keydown', (e) => { if (e.key === 'Enter' && !e.shiftKey && !e.isComposing && matchMedia('(hover:hover)').matches) { e.preventDefault(); form.requestSubmit(); } });
        form.addEventListener('submit', async (e) => {
            e.preventDefault(); const body = text.value.trim(); if (!body || busy) return;
            // The same message keeps its code when it is tried again, so it is never sent twice.
            nonce = nonce || Array.from(crypto.getRandomValues(new Uint8Array(12)), (x) => x.toString(16).padStart(2, '0')).join('');
            busy = true; const b = form.querySelector('button'); b.disabled = true; say('');
            try {
                const r = await fetch(root.dataset.send, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify({ body, nonce }) });
                const d = await r.json().catch(() => ({}));
                if (r.ok && d.message_sent) { nonce = null; if (text.value.trim() === body) text.value = ''; fit(); add([d.message_sent]); draw(true); quiet = 0; look(); }
                else say(r.status === 429 ? T.fast : r.status === 419 ? T.old : d.message || T.lost);
            } catch (x) { say(T.lost); }
            busy = false; b.disabled = false; text.focus({ preventScroll: true });
        });
    }
    const box = $('ch-report-box');
    $('ch-report').onclick = () => box.showModal(); box.querySelector('[data-shut]').onclick = () => box.close();
    const pay = $('ch-refund-box');
    if (pay) {
        const sum = () => { const o = pay.querySelector('[name=order]:checked'); pay.querySelectorAll('[data-sum]').forEach((n) => { n.textContent = o ? o.dataset[n.dataset.sum] : ''; }); };
        $('ch-refund').onclick = () => { sum(); pay.showModal(); }; pay.querySelector('[data-shut]').onclick = () => pay.close(); pay.addEventListener('change', sum);
    }
    draw(true); timer = setTimeout(look, 4000);
})();
</script>
@endverbatim
@endpush
@endif