@extends('layouts.app')

@section('title', __('Messages'))

@push('head')
{{-- The chat page stays calm: no community popup, and nothing sits on top of the Send button --}}
<script>window.quietPage = true;</script>
<style>
.app-wa,#aistaff-chat-widget{display:none!important}
@if ($chat)
.app-heading,.app-foot{display:none!important}
.app-content.app-page{padding-bottom:26px;animation:none;transform:none}
@media(max-width:1023px){.app-top,.app-tabs{display:none!important}}
@endif
.ch{display:grid;grid-template-columns:minmax(0,1fr);gap:14px;color:var(--ink);font-size:13px;line-height:1.45}
.ch *{box-sizing:border-box}.ch :is(p,h2,ul){margin:0}.ch ul{padding:0;list-style:none}.ch a{color:inherit;text-decoration:none}.ch :is(button,input,textarea){font-family:inherit}.ch [hidden]{display:none!important}
.ch :is(a,button,summary,textarea,input):focus-visible{outline:2px solid var(--accent);outline-offset:2px}
.ch svg,.ch-pic svg,.ch-see svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}

/* Your chats */
.ch-find{display:block;width:100%;height:42px;margin:0 0 10px;padding:0 16px;border:1px solid var(--line);border-radius:99px;background:var(--surface);color:var(--ink);font-size:16px;box-shadow:none}
.ch-list{border:1px solid var(--line);border-radius:18px;background:var(--surface);overflow:hidden}
.ch-list a{display:flex;align-items:center;gap:11px;min-height:62px;padding:9px 13px}.ch-list li+li a{border-top:1px solid var(--line)}.ch-list a:hover{background:var(--bg)}.ch-list a:focus-visible{outline-offset:-2px}.ch-list a[aria-current]{background:var(--blue-t)}
.ch-face{display:grid;place-items:center;width:38px;height:38px;flex:none;border-radius:50%;background:var(--peach);color:var(--brown);font-size:13.5px;font-weight:800}
.ch-text{flex:1;min-width:0}.ch-text :is(b,small){display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.ch-text b{font-size:13px;font-weight:700}.ch-text small{color:var(--muted);font-size:12px}
.ch-list .is-new small{color:var(--ink);font-weight:700}.ch-when{flex:none;display:grid;justify-items:end;gap:5px;color:var(--muted);font-size:11.5px}.ch-when i{width:9px;height:9px;border-radius:50%;background:var(--blue)}

/* The open chat: the whole screen on a phone */
.ch-box{position:relative;display:flex;flex-direction:column;min-width:0;background:var(--bg);overflow:hidden}
.ch-top{display:flex;align-items:center;gap:9px;flex:none;padding:8px 10px;border-bottom:1px solid var(--line);background:var(--surface)}.ch-top>div{flex:1;min-width:0}
.ch-top :is(h2,small){overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.ch-top h2{font-size:14px;font-weight:800;letter-spacing:-.015em;line-height:1.3}.ch-top small{display:block;color:var(--muted);font-size:11.5px}.ch-top small.is-on{color:var(--mint);font-weight:700}
.ch-ico{display:grid;place-items:center;width:40px;height:40px;flex:none;padding:0;border:0;border-radius:50%;background:none;color:var(--ink);cursor:pointer}.ch-ico:hover{background:var(--bg)}
.ch-back-money{min-height:34px;padding:0 13px;flex:none;border:1px solid var(--line);border-radius:99px;background:var(--surface);color:var(--ink);font-size:12px;font-weight:700;cursor:pointer}.ch-back-money:hover{border-color:var(--accent);color:var(--accent)}
.ch-rule{flex:none;background:var(--peach);color:var(--brown);font-size:12px}.ch-rule summary{display:flex;align-items:center;gap:8px;min-height:34px;padding:5px 14px;font-weight:600;cursor:pointer;list-style:none}.ch-rule summary::-webkit-details-marker{display:none}.ch-rule summary:focus-visible{outline-offset:-2px}.ch-rule svg{width:15px;height:15px;flex:none}.ch-rule summary svg:last-child{margin-left:auto;transition:transform .2s}.ch-rule[open] summary svg:last-child{transform:rotate(180deg)}.ch-rule p{padding:0 14px 10px 37px}
.ch-mid{position:relative;flex:1;min-height:0}
.ch-msgs{display:flex;flex-direction:column;height:100%;padding:12px 12px 14px;overflow:hidden auto;overscroll-behavior:contain}.ch-msgs:focus-visible{outline-offset:-3px}.ch-msgs>:first-child{margin-top:auto}
.ch-day{align-self:center;margin:12px 0 8px;padding:3px 11px;border-radius:99px;background:var(--surface);color:var(--muted);font-size:11px;font-weight:600}
.ch-more{align-self:center;min-height:34px;margin-bottom:6px;padding:0 14px;border:1px solid var(--line);border-radius:99px;background:var(--surface);color:var(--ink);font-size:12px;font-weight:700;cursor:pointer}
.ch-start{margin:auto!important;padding:20px;text-align:center;color:var(--muted)}.ch-start b{display:block;color:var(--ink);font-size:14px}

.ch-row{display:flex;align-items:center;gap:4px;margin-top:8px;touch-action:pan-y}.ch-row.is-next{margin-top:2px}.ch-row.is-me{flex-direction:row-reverse}.ch-row.is-team{justify-content:center}
.ch-m{position:relative;max-width:min(80%,440px);padding:7px 11px;border-radius:16px;background:var(--surface);font-size:13.5px;line-height:1.42;box-shadow:0 1px 1px rgba(20,10,5,.05)}
.dark .ch-m{background:#26262b;box-shadow:none}
.ch-body{white-space:pre-wrap;overflow-wrap:anywhere}.ch-m .ch-at{float:right;display:inline-flex;align-items:center;gap:3px;margin:6px 0 -2px 10px;color:var(--muted);font-size:10.5px;font-variant-numeric:tabular-nums;line-height:1.3}.ch-at svg{width:14px;height:14px;stroke-width:2.2}
.is-me .ch-m{background:var(--blue);color:#fff}.is-me .ch-at{color:rgba(255,255,255,.88)}
.is-them:not(.is-next) .ch-m{border-top-left-radius:5px}.is-me:not(.is-next) .ch-m{border-top-right-radius:5px}
.is-team .ch-m{max-width:92%;background:var(--mint-t);box-shadow:none}.is-team .ch-m>b{display:block;color:var(--mint);font-size:11.5px}
.ch-row.is-found .ch-m{animation:ch-found 1.4s}@keyframes ch-found{0%,60%{box-shadow:0 0 0 3px var(--accent)}}
.ch-q{display:block;width:100%;margin:1px 0 6px;padding:5px 9px;border:0;border-left:3px solid var(--accent);border-radius:7px;background:var(--bg);color:inherit;text-align:left;font-size:12px;line-height:1.35;cursor:pointer}.ch-q b{display:block;font-size:11.5px}.ch-q span{display:block;max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.dark .ch-q{background:rgba(255,255,255,.07)}.is-me .ch-q{border-left-color:#fff;background:rgba(0,0,0,.16)}
.ch-m.has-pic{width:min(72%,270px);padding:4px}.ch-img{display:block;width:100%;max-height:330px;padding:0;border:0;border-radius:13px;background:var(--line);overflow:hidden;cursor:zoom-in}.ch-img img{display:block;width:100%;height:100%;object-fit:cover}.has-pic .ch-body{padding:6px 7px 3px}.has-pic .ch-q{margin:0 0 4px}
.ch-m.has-pic.no-text{padding:0;background:none}.has-pic.no-text .ch-img{border-radius:15px}.has-pic.no-text .ch-at{position:absolute;right:10px;bottom:10px;margin:0;padding:2px 7px;border-radius:99px;background:rgba(0,0,0,.6);color:#fff}
.ch-m.has-voice{width:min(78%,280px)}.ch-v{display:flex;align-items:center;gap:9px}.ch-v>button{display:grid;place-items:center;width:36px;height:36px;flex:none;padding:0;border:0;border-radius:50%;background:var(--blue);color:#fff;cursor:pointer}.is-me .ch-v>button{background:#fff;color:var(--blue-2)}.ch-v>button svg{width:16px;height:16px;fill:currentColor;stroke:none}
.ch-wave{position:relative;display:flex;align-items:center;gap:1.5px;flex:1;min-width:0;height:30px}.ch-wave i{flex:1;min-width:1px;border-radius:2px;background:currentColor;opacity:.32}.ch-wave i.on{opacity:1}.ch-wave input{position:absolute;inset:0;width:100%;height:100%;margin:0;opacity:0;cursor:pointer}.ch-wave:has(input:focus-visible){outline:2px solid currentColor;outline-offset:2px;border-radius:4px}
.ch-v .ch-fast{width:auto;min-width:34px;height:24px;padding:0 6px;border-radius:99px;background:var(--bg);color:var(--ink);font-size:11px;font-weight:800}.is-me .ch-v .ch-fast{background:rgba(0,0,0,.18);color:#fff}.ch-len{float:left;margin:5px 0 -2px 45px;font-size:10.5px;font-variant-numeric:tabular-nums;opacity:.9}
.ch-dots{display:flex;gap:4px;padding:12px 13px!important}.ch-dots i{width:6px;height:6px;border-radius:50%;background:var(--muted);animation:ch-dot 1.2s infinite}.ch-dots i:nth-child(2){animation-delay:.15s}.ch-dots i:nth-child(3){animation-delay:.3s}@keyframes ch-dot{0%,60%,100%{opacity:.35}30%{opacity:1;transform:translateY(-3px)}}
.ch-lost{display:flex;justify-content:flex-end;gap:6px;margin-top:3px;color:#b91c1c;font-size:12px;font-weight:600}.dark .ch-lost{color:#fca5a5}.ch-lost button{padding:3px 4px;border:0;background:none;color:inherit;font-size:12px;font-weight:800;text-decoration:underline;cursor:pointer}
.ch-dot{width:30px;height:30px;color:var(--muted);opacity:0}.ch-dot svg{width:17px;height:17px}.ch-row:hover .ch-dot,.ch-dot:focus-visible,.ch-dot[aria-expanded=true]{opacity:1}@media(hover:none){.ch-dot{display:none}}
.ch-menu{position:absolute;z-index:5;display:grid;min-width:150px;padding:5px;border:1px solid var(--line);border-radius:14px;background:var(--surface);box-shadow:0 12px 32px rgba(20,10,5,.2)}.ch-menu :is(button,a){display:flex;align-items:center;gap:10px;min-height:40px;padding:0 11px;border:0;border-radius:10px;background:none;color:var(--ink);font-size:13px;font-weight:600;cursor:pointer}.ch-menu :is(button,a):hover{background:var(--bg)}.ch-menu svg{width:17px;height:17px}
.ch-down{position:absolute;right:12px;bottom:12px;display:grid;place-items:center;width:40px;height:40px;padding:0;border:1px solid var(--line);border-radius:50%;background:var(--surface);color:var(--ink);box-shadow:0 4px 14px rgba(20,10,5,.14);cursor:pointer}.ch-down b{position:absolute;top:-7px;right:-3px;min-width:19px;height:19px;padding:0 5px;border-radius:10px;background:var(--blue);color:#fff;font-size:11px;line-height:19px}.ch-down b:empty{display:none}

/* Writing */
.ch-err{display:flex;align-items:center;gap:8px;flex:none;padding:7px 6px 7px 14px;background:#fdecec;color:#b91c1c;font-size:12.5px;font-weight:600}.dark .ch-err{background:#3a1d1f;color:#fca5a5}.ch-err span{flex:1}.ch-err .ch-ico{width:32px;height:32px;color:inherit}.ch-err svg{width:15px;height:15px}
.ch-fastr{display:flex;gap:7px;flex:none;padding:0 12px 9px;overflow-x:auto;scrollbar-width:none}.ch-fastr::-webkit-scrollbar{display:none}.ch-fastr button{flex:none;min-height:34px;padding:0 13px;border:1px solid var(--line);border-radius:99px;background:var(--surface);color:var(--ink);font-size:12.5px;font-weight:600;cursor:pointer}.ch-fastr button:hover{border-color:var(--accent);color:var(--accent)}
.ch-foot{flex:none;padding:8px 8px calc(8px + env(safe-area-inset-bottom,0px));border-top:1px solid var(--line);background:var(--surface)}.is-key .ch-foot{padding-bottom:8px}
.ch-to{display:flex;align-items:center;gap:6px;margin:0 0 8px 4px;padding-left:10px;border-left:3px solid var(--accent)}.ch-to div{flex:1;min-width:0;font-size:12px}.ch-to :is(b,span){display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.ch-to b{color:var(--accent)}.ch-to span{color:var(--muted)}.ch-to svg{width:16px;height:16px}
.ch-send{display:flex;align-items:flex-end;gap:6px;margin:0}
.ch-send textarea{flex:1;min-width:0;height:40px;max-height:120px;margin:0;padding:8px 15px;border:1px solid var(--line);border-radius:20px;background:var(--bg);color:var(--ink);font-size:16px;line-height:1.4;resize:none;box-shadow:none}.ch-send textarea:focus{border-color:var(--accent);outline:0}.ch-send textarea::placeholder{color:var(--muted)}
.ch-go{display:grid;place-items:center;width:40px;height:40px;flex:none;padding:0;border:0;border-radius:50%;background:var(--blue);color:#fff;cursor:pointer}.ch-go:hover{background:var(--blue-2)}.ch-go[disabled]{opacity:.5}
.ch-rec{display:flex;align-items:center;gap:8px}.ch-rec .ch-wave{height:40px;padding:6px 12px;border-radius:20px;background:var(--bg);color:var(--accent);overflow:hidden}.ch-rec .ch-wave i{opacity:1}.ch-rec.is-done .ch-wave i:not(.on){opacity:.35}
.ch-clock{display:flex;align-items:center;gap:6px;min-width:44px;font-weight:700;font-variant-numeric:tabular-nums}.ch-clock::before{content:"";width:8px;height:8px;border-radius:50%;background:#dc2626;animation:ch-rec 1.2s infinite}.is-done .ch-clock::before{display:none}@keyframes ch-rec{50%{opacity:.25}}
.ch-shut{flex:none;padding:16px;border-top:1px solid var(--line);background:var(--surface);text-align:center;color:var(--muted);font-weight:600}
.ch-none{display:grid;place-content:center;min-height:240px;padding:40px 20px;border:1px dashed var(--line);border-radius:18px;text-align:center;color:var(--muted)}.ch-none b{color:var(--ink);font-size:14px}
.ch-drop{position:absolute;inset:8px;z-index:6;display:grid;place-items:center;border:2px dashed var(--accent);border-radius:16px;background:var(--blue-t);color:var(--accent);font-size:15px;font-weight:800;pointer-events:none}

/* Photos: before sending, and full screen */
.ch-pics{display:flex;gap:10px;overflow-x:auto}.ch-pics>div{position:relative;flex:0 0 auto;max-width:100%}.ch-pics img{display:block;max-width:100%;height:min(300px,42vh);object-fit:contain;border-radius:14px;background:var(--bg)}.ch-pics>div:only-child{margin:0 auto}.ch-pics>div:not(:only-child) img{height:170px}
.ch-pics button{position:absolute;top:7px;right:7px;display:grid;place-items:center;width:34px;height:34px;padding:0;border:0;border-radius:50%;background:rgba(0,0,0,.62);color:#fff}.ch-pics button svg{width:15px;height:15px}
.ch-see{width:100vw;max-width:none;height:100vh;height:100dvh;max-height:none;margin:0;padding:0;border:0;background:#0b0b0d;color:#fff}.ch-see[open]{display:grid;place-items:center}.ch-see img{max-width:100vw;max-height:100vh;max-height:100dvh;object-fit:contain}
.ch-see nav{position:absolute;top:calc(10px + env(safe-area-inset-top,0px));right:12px;display:flex;gap:8px}.ch-see nav :is(a,button){display:grid;place-items:center;width:44px;height:44px;padding:0;border:0;border-radius:50%;background:rgba(0,0,0,.6);color:#fff;cursor:pointer}.ch-see :focus-visible{outline:2px solid #fff;outline-offset:2px}

/* Refund */
.ch-orders{display:grid;gap:8px;margin:0;padding:0;border:0}.ch-orders legend{margin-bottom:8px;padding:0;font-weight:700}
.ch-orders label{position:relative;display:block;padding:12px 14px 12px 44px;border:1px solid var(--line);border-radius:14px;cursor:pointer}.ch-orders label:has(:checked){border-color:var(--accent);background:var(--blue-t)}.ch-orders label:has(:focus-visible){outline:2px solid var(--accent);outline-offset:2px}
.ch-orders input{position:absolute;left:14px;top:14px;width:18px;height:18px;margin:0;accent-color:var(--blue)}.ch-orders b{display:block;overflow-wrap:anywhere}.ch-orders small{display:block;color:var(--muted);font-size:12px}
.ch-sums{display:grid;gap:7px;margin-top:16px!important;padding:14px 16px;border-radius:14px;background:var(--bg)}.ch-sums>div{display:flex;justify-content:space-between;gap:12px}.ch-sums dd{margin:0;font-weight:700;font-variant-numeric:tabular-nums}.ch-sums .is-all{padding-top:8px;border-top:1px solid var(--line);font-size:14.5px;font-weight:800}

@media(max-width:1023px){
.ch-box{position:fixed;left:0;right:0;top:var(--y,0px);z-index:50;height:100vh;height:var(--h,100dvh)}.ch-top{padding-top:calc(8px + env(safe-area-inset-top,0px))}.ch-back{margin:0 -4px 0 -6px}
.ch.is-open .ch-side,.ch:not(.is-open) .ch-none.is-pick{display:none}}
@media(min-width:1024px){
.ch{grid-template-columns:300px minmax(0,1fr);align-items:start}.ch.is-empty{grid-template-columns:minmax(0,1fr)}.ch-side{max-height:calc(100dvh - 120px);overflow-y:auto}
.ch-box{height:calc(100dvh - 120px);min-height:380px;border:1px solid var(--line);border-radius:18px}.ch-back{display:none}.ch-top{padding-left:14px}.ch-msgs{padding:16px 20px}.ch-send textarea,.ch-find{font-size:13.5px}}
@media(prefers-reduced-motion:reduce){.ch *{animation:none!important;transition:none!important}}
</style>
@endpush

@section('content')
@include('seller._style')
@if ($errors->any())<div class="sv"><div class="sv-no" role="alert" style="margin:0 0 14px!important">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div></div>@endif

<div class="ch {{ $chat ? 'is-open' : '' }} {{ $chats->isEmpty() && ! $chat ? 'is-empty' : '' }}">
    {{-- ───────── Your chats ───────── --}}
    @if ($chats->isNotEmpty())
        <nav class="ch-side" aria-label="{{ __('Your chats') }}">
            @if ($chats->count() > 6)<input type="search" class="ch-find" id="ch-find" placeholder="{{ __('Search chats') }}" aria-label="{{ __('Search chats') }}" autocomplete="off">@endif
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
        <section class="ch-box" id="ch" data-id="{{ auth()->id() }}-{{ $chat->id }}" data-media="{{ route('chats.media', $chat->id) }}" data-typing="{{ route('chats.typing', $chat->id) }}" data-send="{{ route('chats.send', $chat->id) }}" data-get="{{ route('chats.messages', $chat->id) }}" data-me="{{ $chat->side }}">
            <header class="ch-top">
                <a href="{{ route('chats.index') }}" class="ch-ico ch-back" aria-label="{{ __('All messages') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg></a>
                <span class="ch-face" aria-hidden="true">{{ mb_strtoupper(mb_substr($chat->with, 0, 1)) }}</span>
                <div><h2>{{ $chat->with }}</h2><small id="ch-sub">{{ $chat->product_name ? __('About') . ' ' . $chat->product_name . ($chat->product_price ? ', ' . \App\Support\SellerMoney::format((float) $chat->product_price) : '') : __('Seller') }}{{ $orders ? ', ' . $orders . ' ' . ($orders === 1 ? __('order') : __('orders')) : '' }}</small></div>
                @if ($refunds->isNotEmpty())<button type="button" class="ch-back-money" id="ch-refund">{{ __('Refund') }}</button>@endif
                <button type="button" class="ch-ico" id="ch-report" aria-label="{{ __('Report this chat') }}" title="{{ __('Report this chat') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 21V4M6 5h11.500l-2.500 4 2.500 4H6"/></svg></button>
            </header>
            <details class="ch-rule">
                <summary><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>{{ __('Keep the chat and payment here') }}<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></summary>
                <p>@if ($chat->side === 'seller'){{ __('Do not ask the buyer to use WhatsApp or any other app, or your shop can be closed. This includes photos and voice notes.') }}
                @else{{ __('If the seller asks for WhatsApp or another way to pay, report it. Never send a password.') }}@endif
                {{ __('Our team can read, see and hear this chat.') }}</p>
            </details>
            <div class="ch-mid">
                <div class="ch-msgs" id="ch-msgs" tabindex="0" role="log" aria-label="{{ __('Messages') }}"></div>
                <button type="button" class="ch-down" id="ch-down" aria-label="{{ __('Go to the newest message') }}" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg><b></b></button>
            </div>
            <div class="ch-err" id="ch-err" role="alert" hidden><span></span><button type="button" class="ch-ico" aria-label="{{ __('Close') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button></div>
            @if ($chat->closed && ! ($chat->side === 'seller' && ! $chat->chat_rules_at))
                <p class="ch-shut">{{ $chat->closed }}</p>
            @else
                <div class="ch-fastr" id="ch-quick" hidden></div>
                <div class="ch-foot">
                    <div class="ch-to" id="ch-to" hidden><div><b></b><span></span></div><button type="button" class="ch-ico" aria-label="{{ __('Do not reply to this message') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button></div>
                    <form class="ch-send" id="ch-form">
                        <button type="button" class="ch-ico" id="ch-add" aria-label="{{ __('Send a photo') }}" title="{{ __('Send a photo') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="8.500" cy="9.500" r="1.500"/><path d="m4 18 5.500-5 3.500 3 3-2.500 5 4.500"/></svg></button>
                        <input type="file" id="ch-file" accept="image/*" multiple hidden>
                        <textarea id="ch-text" rows="1" maxlength="1000" placeholder="{{ __('Message') }}" aria-label="{{ __('Write a message') }}"></textarea>
                        <button type="button" class="ch-go" id="ch-mic" aria-label="{{ __('Record a voice note') }}" title="{{ __('Record a voice note') }}" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5.500 11.500a6.500 6.500 0 0 0 13 0M12 18v3"/></svg></button>
                        <button type="submit" class="ch-go" id="ch-go" aria-label="{{ __('Send') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5M6 11l6-6 6 6"/></svg></button>
                    </form>
                    <div class="ch-rec" id="ch-rec" hidden>
                        <button type="button" class="ch-ico" data-do="bin" aria-label="{{ __('Delete the recording') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6.500 7l1 13h9l1-13"/></svg></button>
                        <span class="ch-clock" role="timer">0:00</span>
                        <div class="ch-wave" aria-hidden="true"></div>
                        <button type="button" class="ch-ico" data-do="stop" aria-label="{{ __('Stop and listen') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6.500" y="6.500" width="11" height="11" rx="2.500" fill="currentColor"/></svg></button>
                        <button type="button" class="ch-go" data-do="send" aria-label="{{ __('Send the voice note') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5M6 11l6-6 6 6"/></svg></button>
                    </div>
                </div>
            @endif
            <div class="ch-drop" id="ch-drop" hidden>{{ __('Drop the photo here') }}</div>
        </section>

        <dialog class="sv sv-dlg" id="ch-pic" aria-labelledby="ch-pic-h" style="max-width:460px">
            <header><h3 id="ch-pic-h">{{ __('Send photo') }}</h3><button type="button" class="sv-x" data-shut aria-label="{{ __('Close') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button></header>
            <form method="dialog" id="ch-pic-form">
                <div class="sv-body">
                    <p class="sv-no" id="ch-pic-err" role="alert" hidden></p>
                    <div class="ch-pics" id="ch-pics"></div>
                    <label class="sv-f" style="margin-top:14px"><span>{{ __('Add words') }} <i>{{ __('optional') }}</i></span><input type="text" id="ch-cap" maxlength="1000" autocomplete="off"></label>
                </div>
                <footer><button type="submit" class="sv-go">{{ __('Send') }}</button></footer>
            </form>
        </dialog>
        <dialog class="ch-see" id="ch-see" aria-label="{{ __('Photo') }}"><img alt="{{ __('Photo') }}"><nav><a download="photo.jpg" aria-label="{{ __('Save photo') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v11M7 11l5 5 5-5M5 20h14"/></svg></a><button type="button" aria-label="{{ __('Close') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button></nav></dialog>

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

@push('scripts')
@if ($chats->count() > 6)
<script>
document.getElementById('ch-find').addEventListener('input', function () {
    var q = this.value.trim().toLowerCase();
    document.querySelectorAll('.ch-list li').forEach(function (li) { li.hidden = q !== '' && li.textContent.toLowerCase().indexOf(q) < 0; });
});
</script>
@endif
@if ($chat)
<script>
window.chatPage = {{ \Illuminate\Support\Js::from(['messages' => $messages, 'seen' => (int) ($chat->side === 'buyer' ? $chat->seller_seen_id : $chat->buyer_seen_id), 'name' => $chat->with, 't' => [
    'team' => __('Our team'), 'you' => __('You'), 'more' => __('Earlier messages'), 'start' => __('Say hello'), 'hint' => $chat->side === 'buyer' ? __('Ask anything about the product before you buy.') : __('Tell the buyer how you can help.'),
    'photo' => __('Photo'), 'voice' => __('Voice note'), 'reply' => __('Reply'), 'copy' => __('Copy'), 'save' => __('Save photo'), 'options' => __('Message options'), 'writing' => __('writing…'), 'play' => __('Play'), 'pause' => __('Pause'), 'place' => __('Place in the voice note'), 'speed' => __('Speed'), 'remove' => __('Remove'),
    'sent' => __('Sent'), 'seen' => __('Seen'), 'sending' => __('Sending'), 'notsent' => __('Not sent.'), 'again' => __('Try again'),
    'lost' => __('Not sent. Check your connection and try again.'), 'fast' => __('You are sending too fast. Wait a moment.'), 'old' => __('This page is too old. Refresh it and send again.'), 'big' => __('This file is too big.'), 'broken' => __('Something went wrong here. Try again.'),
    'badphoto' => __('This picture could not be opened. Try another one.'), 'five' => __('You can send 5 photos at a time.'), 'nomic' => __('Allow the microphone for this site in your browser settings, then try again.'), 'badmic' => __('No microphone was found.'), 'short' => __('That was too short. Record a little longer.'), 'send1' => __('Send photo'), 'send2' => __('Send photos'),
], 'quick' => $chat->side === 'buyer' ? [__('Is it still available?'), __('How do I log in?'), __('Does it come with a guarantee?')] : [__('Yes, it is available.'), __('Let me check that for you.'), __('You get it as soon as you pay.')]]) }};
</script>
@verbatim
<script>
(function () {
    const P = window.chatPage, T = P.t, $ = (id) => document.getElementById(id), root = $('ch'), log = $('ch-msgs'), form = $('ch-form'), text = $('ch-text');
    const me = root.dataset.me, csrf = document.querySelector('meta[name="csrf-token"]').content, FULL = 60, LONGEST = 120, KEY = 'ch-draft-' + root.dataset.id;
    let list = P.messages, seen = P.seen, more = list.length >= FULL, waiting = [], typing = false, fresh = 0;

    const ICON = { play: '<path d="M8 5.500v13l11-6.500z"/>', pause: '<path d="M7 5h3.500v14H7zM13.500 5H17v14h-3.500z"/>', stop: '<rect x="6.500" y="6.500" width="11" height="11" rx="2.500" fill="currentColor"/>', one: '<path d="m5 12.500 4.500 4.500L19 7.500"/>', two: '<path d="m1.500 12.500 4.500 4.500L15.500 7.500M11 15.500l1.500 1.500L22 7.500"/>', clock: '<circle cx="12" cy="12" r="8"/><path d="M12 8v4l2.500 2"/>',
        dots: '<path d="M5 12h.01M12 12h.01M19 12h.01" stroke-width="3"/>', reply: '<path d="M10 7 5 12l5 5M5 12h9a5 5 0 0 1 5 5v1"/>', copy: '<rect x="9" y="9" width="11" height="11" rx="2.500"/><path d="M15 5.500A1.500 1.500 0 0 0 13.500 4h-8A1.500 1.500 0 0 0 4 5.500v8A1.500 1.500 0 0 0 5.500 15"/>', save: '<path d="M12 4v11M7 11l5 5 5-5M5 20h14"/>', x: '<path d="m6 6 12 12M18 6 6 18"/>' };
    const svg = (k) => { const t = document.createElement('template'); t.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true">' + ICON[k] + '</svg>'; return t.content.firstChild; };
    // Messages are always written as plain text, never as HTML.
    const make = (tag, cls, txt) => { const n = document.createElement(tag); if (cls) n.className = cls; if (txt != null) n.textContent = txt; if (tag === 'button') n.type = 'button'; return n; };
    const press = (cls, icon, label, fn) => { const b = make('button', cls); b.append(svg(icon)); b.setAttribute('aria-label', label); b.onclick = fn; return b; };
    const code = () => Array.from(crypto.getRandomValues(new Uint8Array(12)), (x) => x.toString(16).padStart(2, '0')).join('');
    const clock = (s) => Math.floor(s / 60) + ':' + String(Math.floor(s % 60)).padStart(2, '0');
    const who = (from) => (from === me ? T.you : from === 'admin' || from === 'system' ? T.team : P.name);
    const brief = (m) => m.body || (m.type === 'photo' ? T.photo : m.type === 'voice' ? T.voice : '');
    const lastId = () => (list.length ? list[list.length - 1].id : 0);
    const atEnd = () => log.scrollHeight - log.scrollTop - log.clientHeight < 90;
    const err = $('ch-err'), say = (t) => { err.firstElementChild.textContent = t || ''; err.hidden = !t; };
    err.lastElementChild.onclick = () => say('');

    /* ── One player for every voice note ── */
    const sound = new Audio(); let now = null, speed = 1;
    const paint = (v, part) => { v.bars.forEach((b, i) => b.classList.toggle('on', i / v.bars.length < part)); };
    function face(v, on) { v.button.replaceChildren(svg(on ? 'pause' : 'play')); v.button.setAttribute('aria-label', on ? T.pause : T.play); if (v.fast) v.fast.hidden = !on && now !== v; }
    function tick() { if (!now) return; const at = Math.min(sound.currentTime, now.long); paint(now, at / now.long); now.clock(at); if (now.range) now.range.value = at / now.long * 100; if (!sound.paused) requestAnimationFrame(tick); }
    function rest() { if (!now) return; const v = now; now = null; sound.pause(); face(v, false); paint(v, 0); v.clock(v.long); if (v.range) v.range.value = 0; }
    function toggle(v) {
        if (now === v) return sound.paused ? sound.play() : sound.pause();
        rest(); now = v; sound.src = v.url; sound.playbackRate = speed;
        sound.play().catch(() => { if (now === v) { rest(); say(T.broken); } });
    }
    sound.addEventListener('play', () => { sound.playbackRate = speed; if (now) face(now, true); tick(); });
    sound.addEventListener('pause', () => { if (now) face(now, false); });
    sound.addEventListener('ended', rest);
    const bars = (wave) => (wave || '').padEnd(1, '3').split('').map((d) => { const i = make('i'); i.style.height = 12 + d * 9.500 + '%'; return i; });

    function voice(m) {
        const box = make('div', 'ch-v'), w = make('div', 'ch-wave'), len = make('span', 'ch-len', clock(m.s || 0)), v = { url: m.url, long: Math.max(1, m.s || 1), bars: bars(m.wave || '3'.repeat(40)), clock: (s) => { len.textContent = clock(s); } };
        v.button = press('', 'play', T.play, () => toggle(v));
        v.range = make('input'); v.range.type = 'range'; v.range.max = 100; v.range.value = 0; v.range.setAttribute('aria-label', T.place);
        v.range.oninput = () => { const to = v.range.value / 100 * v.long; if (now !== v) toggle(v); sound.currentTime = to; tick(); };
        v.fast = make('button', 'ch-fast', speed + '×'); v.fast.hidden = true; v.fast.setAttribute('aria-label', T.speed);
        v.fast.onclick = () => { speed = speed === 1 ? 1.5 : speed === 1.5 ? 2 : 1; sound.playbackRate = speed; log.querySelectorAll('.ch-fast').forEach((b) => { b.textContent = speed + '×'; }); };
        w.append(...v.bars, v.range); box.append(v.button, w, v.fast);
        return [box, len];
    }

    /* ── Messages on screen. Each is built once and kept, so a photo or voice note is never loaded again ── */
    const made = new Map(), local = new Map();
    function build(m) {
        const mine = m.from === me, team = m.from === 'admin' || m.from === 'system', row = make('div', 'ch-row ' + (mine ? 'is-me' : team ? 'is-team' : 'is-them')), b = make('div', 'ch-m');
        if (local.has(m.nonce)) m = Object.assign({}, m, { url: local.get(m.nonce) });
        if (m.from === 'admin') b.append(make('b', '', T.team));
        if (m.reply) { const q = make('button', 'ch-q'); q.append(make('b', '', who(m.reply.from)), make('span', '', brief(m.reply))); q.onclick = () => find(m.reply.id); b.append(q); }
        if (m.type === 'photo') {
            const p = make('button', 'ch-img'), i = make('img'); i.alt = T.photo; i.src = m.url; i.decoding = 'async';
            if (m.w && m.h) p.style.aspectRatio = m.w + '/' + Math.min(m.h, m.w * 1.35); p.append(i); p.onclick = () => see(m.url); b.append(p); b.classList.add('has-pic'); if (!m.body) b.classList.add('no-text');
        }
        if (m.type === 'voice') { b.classList.add('has-voice'); b.append(...voice(m)); }
        const at = make('span', 'ch-at', m.time || ''), body = make('div', 'ch-body', m.body); body.append(at);
        if (m.type === 'voice' || (m.type === 'photo' && !m.body)) b.append(at); else b.append(body);
        row.append(b); row.at = at;
        if (m.id) {
            row.dataset.id = m.id;
            if (form && !team) { const d = press('ch-ico ch-dot', 'dots', T.options, (e) => { e.stopPropagation(); menu(m, row, d); }); row.append(d); swipe(row, b, m); }
            b.addEventListener('click', (e) => { if (matchMedia('(hover:none)').matches && form && !team && !e.target.closest('button,input')) { e.stopPropagation(); menu(m, row); } });
        }
        return row;
    }
    function tickMark(row, state) {
        if (row.state === state) return; row.state = state; row.at.querySelector('svg')?.remove();
        const s = svg({ sending: 'clock', failed: 'clock', sent: 'one', seen: 'two' }[state]); s.removeAttribute('aria-hidden'); s.setAttribute('role', 'img'); s.setAttribute('aria-label', T[state === 'failed' ? 'notsent' : state]); row.at.append(s);
    }
    function draw(stick) {
        const from = log.scrollHeight - log.scrollTop, out = []; let day = '', last = '';
        if (more) { const b = make('button', 'ch-more', T.more); b.onclick = earlier; out.push(b); }
        if (!list.length && !waiting.length) { const s = make('div', 'ch-start'); s.append(make('b', '', T.start), T.hint); out.push(s); }
        const put = (m, key) => {
            if (m.day && m.day !== day) { out.push(make('div', 'ch-day', day = m.day)); last = ''; }
            let row = made.get(key); if (!row) made.set(key, row = build(m));
            row.classList.toggle('is-next', last === m.from); last = m.from; out.push(row); return row;
        };
        list.forEach((m) => { const row = put(m, m.id); if (m.from === me) tickMark(row, seen >= m.id ? 'seen' : 'sent'); });
        waiting.forEach((m) => { tickMark(put(m, m.nonce), m.state); if (m.state === 'failed') { const l = make('div', 'ch-lost', T.notsent), a = make('button', '', T.again), d = make('button', '', T.remove); a.onclick = again; d.onclick = () => { drop(m); draw(true); }; l.append(a, d); out.push(l); } });
        if (typing) { const r = make('div', 'ch-row is-them'), d = make('div', 'ch-m ch-dots'); d.append(make('i'), make('i'), make('i')); r.append(d); out.push(r); }
        log.replaceChildren(...out); log.scrollTop = stick ? log.scrollHeight : log.scrollHeight - from; quick(); jump();
    }
    function add(news) { const have = new Set(list.map((m) => m.id)); news = news.filter((m) => !have.has(m.id)); news.forEach((m) => { waiting = waiting.filter((w) => w.nonce !== m.nonce || m.from !== me); }); if (news.length) list = list.concat(news).sort((a, b) => a.id - b.id); return news; }
    async function earlier(e) {
        e.currentTarget.disabled = true;
        try { const d = await (await fetch(root.dataset.get + '?before=' + list[0].id, { headers: { Accept: 'application/json' } })).json(); more = d.messages.length >= FULL; list = d.messages.concat(list); } catch (x) {}
        draw(false);
    }
    function find(id) { const row = made.get(id); if (!row || !row.isConnected) return; row.scrollIntoView({ block: 'center' }); row.classList.remove('is-found'); void row.offsetWidth; row.classList.add('is-found'); }
    const down = $('ch-down');
    function jump() { const end = atEnd(); if (end) fresh = 0; down.hidden = end; down.lastElementChild.textContent = fresh || ''; }
    log.addEventListener('scroll', () => { jump(); shutMenu(); }, { passive: true });
    down.onclick = () => { log.scrollTop = log.scrollHeight; };

    /* ── Full-screen photo ── */
    const view = $('ch-see');
    function see(url) { view.querySelector('img').src = url; view.querySelector('a').href = url; view.showModal(); }
    view.addEventListener('click', (e) => { if (!e.target.closest('a')) view.close(); });

    /* ── Reply, copy, save ── */
    let open = null, answer = null;
    function shutMenu() { if (!open) return; open.box.remove(); open.by?.setAttribute('aria-expanded', 'false'); open = null; }
    function menu(m, row, by) {
        const same = open && open.row === row; shutMenu(); if (same) return;
        const box = make('div', 'ch-menu'), item = (icon, label, fn) => { const b = make('button', '', label); b.prepend(svg(icon)); b.onclick = () => { shutMenu(); fn(); }; box.append(b); };
        item('reply', T.reply, () => reply(m));
        if (m.body) item('copy', T.copy, () => { navigator.clipboard?.writeText(m.body).catch(() => {}); });
        if (m.type === 'photo') { const a = make('a', '', T.save); a.href = m.url; a.download = 'photo.jpg'; a.prepend(svg('save')); a.onclick = () => setTimeout(shutMenu); box.append(a); }
        const mid = log.parentElement, r = row.querySelector('.ch-m').getBoundingClientRect(), p = mid.getBoundingClientRect(); mid.append(box);
        const under = r.bottom - p.top + 4, fits = under + box.offsetHeight < p.height; box.style.top = Math.max(6, fits ? under : r.top - p.top - box.offsetHeight - 4) + 'px';
        box.style.left = Math.max(8, Math.min(m.from === me ? r.right - p.left - box.offsetWidth : r.left - p.left, p.width - box.offsetWidth - 8)) + 'px';
        open = { box, row, by }; by?.setAttribute('aria-expanded', 'true'); if (by) box.firstChild.focus();
    }
    document.addEventListener('click', (e) => { if (open && !open.box.contains(e.target)) shutMenu(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && open) { const b = open.by; shutMenu(); b?.focus(); } });
    function swipe(row, b, m) {
        let x = null, y = 0, far = 0;
        row.addEventListener('touchstart', (e) => { if (e.target.closest('input')) return; x = e.touches[0].clientX; y = e.touches[0].clientY; far = 0; }, { passive: true });
        row.addEventListener('touchmove', (e) => { if (x === null) return; const dx = e.touches[0].clientX - x, dy = Math.abs(e.touches[0].clientY - y); if (dy > 24 && far < 12) { x = null; b.style.transform = ''; return; } far = Math.max(0, Math.min(64, dx - 10)); b.style.transform = far ? 'translateX(' + far + 'px)' : ''; }, { passive: true });
        const end = () => { if (x !== null && far > 44) reply(m); x = null; b.style.transform = ''; };
        row.addEventListener('touchend', end); row.addEventListener('touchcancel', () => { x = null; b.style.transform = ''; });
    }
    function reply(m) {
        const bar = $('ch-to'); answer = m ? { id: m.id, from: m.from, type: m.type, body: (m.body || '').slice(0, 90) } : null; bar.hidden = !m;
        if (m) { bar.querySelector('b').textContent = who(m.from); bar.querySelector('span').textContent = brief(m); text.focus(); }
    }

    /* ── Look for new messages: every 4 seconds, slower when quiet, never in a hidden tab ── */
    let timer = 0, idle = 0, looking = false; const sub = $('ch-sub'), about = sub.textContent;
    async function look() {
        clearTimeout(timer); if (document.hidden || looking) return; looking = true;
        try {
            const r = await fetch(root.dataset.get + '?after=' + lastId(), { headers: { Accept: 'application/json' } });
            if (r.ok) {
                const d = await r.json(), stick = atEnd(), news = add(d.messages), was = seen + '-' + typing; seen = d.seen; typing = !!d.typing;
                sub.textContent = typing ? T.writing : about; sub.classList.toggle('is-on', typing);
                if (!stick) fresh += news.filter((m) => m.from !== me).length;
                if (news.length || was !== seen + '-' + typing) draw(stick);
                idle = news.length || typing ? 0 : idle + 1;
                if (!d.open && form && !waiting.length && !tape) return location.reload();
            } else if (r.status === 401 || r.status === 404) return;
        } catch (x) { idle++; } finally { looking = false; }
        clearTimeout(timer); timer = setTimeout(look, typing ? 2500 : idle > 30 ? 12000 : 4000);
    }
    document.addEventListener('visibilitychange', () => { idle = 0; look(); });

    /* ── Sending: shown at once, sent one after another ── */
    let sending = false;
    function drop(m) { waiting = waiting.filter((w) => w !== m); made.delete(m.nonce); }
    function queue(m) {
        m = Object.assign({ from: me, type: 'text', body: '', nonce: code(), state: 'sending', reply: answer }, m);
        if (m.url) local.set(m.nonce, m.url);
        waiting.push(m); reply(null); again();          // anything that failed before goes first, in order
    }
    function again() { waiting.forEach((w) => { w.state = 'sending'; }); say(''); draw(true); run(); }
    async function run() {
        if (sending) return; sending = true;
        while (waiting.length && waiting[0].state === 'sending') {
            const m = waiting[0]; let r = null, d = {};
            try {
                const head = { Accept: 'application/json', 'X-CSRF-TOKEN': csrf };
                if (m.blob) {
                    const f = new FormData(); f.append('type', m.type); f.append('nonce', m.nonce); f.append('file', m.blob, m.name); if (m.body) f.append('body', m.body); if (m.reply) f.append('reply_to', m.reply.id);
                    if (m.type === 'voice') { f.append('seconds', m.s); f.append('wave', m.wave); }
                    r = await fetch(root.dataset.media, { method: 'POST', headers: head, body: f });
                } else r = await fetch(root.dataset.send, { method: 'POST', headers: Object.assign({ 'Content-Type': 'application/json' }, head), body: JSON.stringify({ body: m.body, nonce: m.nonce, reply_to: m.reply ? m.reply.id : null }) });
                d = await r.json().catch(() => ({}));
            } catch (x) { r = null; }
            // The same message keeps its code when it is tried again, so it is never sent twice.
            if (r && r.ok && d.message_sent) { drop(m); add([d.message_sent]); draw(true); idle = 0; continue; }
            if (r && [403, 413, 422].includes(r.status)) {
                drop(m); draw(true); const why = r.status === 413 ? T.big : d.message || T.broken;
                if (m.type === 'photo') { reply(m.reply && { ...m.reply }); showPics([m], m.body, why); }
                else { say(why); if (m.type === 'text' && !text.value) { text.value = m.body; if (m.reply) reply(m.reply); fit(); } }
                continue;
            }
            waiting.forEach((w) => { w.state = 'failed'; }); draw(true);
            say(!r ? T.lost : r.status === 429 ? d.message && !/too many/i.test(d.message) ? d.message : T.fast : r.status === 419 ? T.old : T.broken);
        }
        sending = false; look();
    }
    addEventListener('beforeunload', (e) => { if (waiting.length || tape) e.preventDefault(); });

    let tape = null, fit = () => {}, showPics = () => {};
    function quick() {
        const q = $('ch-quick'); if (!q) return; const end = list[list.length - 1];
        q.hidden = !!(text.value || waiting.length || tape || (me === 'buyer' ? end : !end || end.from !== 'buyer'));
    }

    if (form) {
        const mic = $('ch-mic'), go = $('ch-go'), canRecord = !!(window.MediaRecorder && navigator.mediaDevices && navigator.mediaDevices.getUserMedia);
        P.quick.forEach((t) => { const b = make('button', '', t); b.onclick = () => queue({ body: t }); $('ch-quick').append(b); });
        fit = () => { text.style.height = '40px'; if (text.value) text.style.height = Math.min(text.scrollHeight + 2, 120) + 'px'; const empty = !text.value.trim(); mic.hidden = !canRecord || !empty; go.hidden = canRecord && empty; quick(); };
        try { text.value = localStorage.getItem(KEY) || ''; } catch (x) {}
        let told = 0;
        text.addEventListener('input', () => {
            say(''); fit(); try { text.value ? localStorage.setItem(KEY, text.value) : localStorage.removeItem(KEY); } catch (x) {}
            if (text.value && Date.now() - told > 4500) { told = Date.now(); fetch(root.dataset.typing, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf } }).catch(() => {}); }
        });
        text.addEventListener('keydown', (e) => { if (e.key === 'Enter' && !e.shiftKey && !e.isComposing && matchMedia('(hover:hover)').matches) { e.preventDefault(); form.requestSubmit(); } });
        form.addEventListener('submit', (e) => { e.preventDefault(); const body = text.value.trim(); if (!body) return; text.value = ''; try { localStorage.removeItem(KEY); } catch (x) {} queue({ body }); fit(); text.focus({ preventScroll: true }); });
        $('ch-to').lastElementChild.onclick = () => reply(null);

        /* Photos: made smaller on the phone first, so they send fast */
        const file = $('ch-file'), pic = $('ch-pic'), pics = $('ch-pics'), cap = $('ch-cap'), picErr = $('ch-pic-err'); let chosen = [];
        async function smaller(f) {
            const url = URL.createObjectURL(f), i = new Image(); i.src = url;
            try {
                await i.decode(); const k = Math.min(1, 1600 / Math.max(i.naturalWidth, i.naturalHeight)), c = document.createElement('canvas'); c.width = Math.max(1, Math.round(i.naturalWidth * k)); c.height = Math.max(1, Math.round(i.naturalHeight * k));
                const x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.drawImage(i, 0, 0, c.width, c.height);
                const blob = await new Promise((ok) => c.toBlob(ok, 'image/jpeg', .84)); if (!blob) throw 0;
                return { type: 'photo', blob, name: 'photo.jpg', url: URL.createObjectURL(blob), w: c.width, h: c.height };
            } finally { URL.revokeObjectURL(url); }
        }
        function layPics() {
            pics.replaceChildren(...chosen.map((p, n) => { const d = make('div'), i = make('img'); i.src = p.url; i.alt = T.photo + ' ' + (n + 1); d.append(i); if (chosen.length > 1) d.append(press('', 'x', T.remove, () => { chosen.splice(n, 1); layPics(); })); return d; }));
            $('ch-pic-h').textContent = chosen.length > 1 ? T.send2 : T.send1;
        }
        showPics = (list, words, why) => { chosen = list; cap.value = words || ''; picErr.textContent = why || ''; picErr.hidden = !why; layPics(); if (!pic.open) pic.showModal(); };
        async function take(files) {
            files = Array.from(files).filter((f) => f.type.startsWith('image/') || /\.(heic|heif|jpe?g|png|webp)$/i.test(f.name)); if (!files.length || pic.open) return;
            say(files.length > 5 ? T.five : ''); const got = [];
            for (const f of files.slice(0, 5)) { try { got.push(await smaller(f)); } catch (x) { say(T.badphoto); } }
            if (got.length) { showPics(got, text.value); }
        }
        $('ch-add').onclick = () => file.click();
        file.onchange = () => { take(file.files).finally(() => { file.value = ''; }); };
        pic.querySelector('[data-shut]').onclick = () => pic.close();
        $('ch-pic-form').addEventListener('submit', (e) => {
            e.preventDefault(); if (!chosen.length) return; pic.close(); const words = cap.value.trim();
            if (text.value.trim() && words) { text.value = ''; try { localStorage.removeItem(KEY); } catch (x) {} }
            chosen.forEach((p, n) => queue({ type: 'photo', blob: p.blob, name: p.name, url: p.url, w: p.w, h: p.h, body: n ? '' : words })); chosen = []; fit();
        });
        text.addEventListener('paste', (e) => { const f = Array.from(e.clipboardData.files); if (f.length) { e.preventDefault(); take(f); } });
        let over = 0; const has = (e) => e.dataTransfer && Array.from(e.dataTransfer.types).includes('Files');
        root.addEventListener('dragenter', (e) => { if (has(e)) { e.preventDefault(); over++; $('ch-drop').hidden = false; } });
        root.addEventListener('dragover', (e) => { if (has(e)) e.preventDefault(); });
        root.addEventListener('dragleave', (e) => { if (has(e) && --over <= 0) { over = 0; $('ch-drop').hidden = true; } });
        root.addEventListener('drop', (e) => { if (has(e)) { e.preventDefault(); over = 0; $('ch-drop').hidden = true; take(e.dataTransfer.files); } });

        /* Voice notes */
        const rec = $('ch-rec'), recClock = rec.querySelector('.ch-clock'), recWave = rec.querySelector('.ch-wave'), stopB = rec.querySelector('[data-do=stop]');
        // MP4 first: iPhones and Android phones can both play it.
        const kind = canRecord ? ['audio/mp4;codecs=mp4a.40.2', 'audio/mp4', 'audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus'].find((k) => MediaRecorder.isTypeSupported(k)) || '' : '';
        function end() { if (!tape) return; if (now === tape.v) rest(); clearInterval(tape.timer); tape.stream.getTracks().forEach((t) => t.stop()); tape.ctx?.close().catch(() => {}); if (tape.url && !tape.kept) URL.revokeObjectURL(tape.url); tape = null; rec.hidden = true; form.hidden = false; fit(); }
        function shape(a, n) { const top = Math.max(.02, a.slice().sort((x, y) => x - y)[Math.floor(a.length * .93)] || 0); return Array.from({ length: n }, (_, i) => { const s = a.slice(Math.floor(i * a.length / n), Math.max(Math.floor(i * a.length / n) + 1, Math.floor((i + 1) * a.length / n))); return Math.min(9, Math.round(Math.max(...s, 0) / top * 9)); }).join(''); }
        function stop() {
            const t = tape; if (t.done) return t.done;
            t.long = (performance.now() - t.from) / 1000; clearInterval(t.timer);
            t.done = new Promise((ok) => { t.mr.onstop = ok; if (t.mr.state === 'inactive') ok(); else t.mr.stop(); }).then(() => {
                t.stream.getTracks().forEach((x) => x.stop()); t.blob = new Blob(t.parts, { type: (t.mr.mimeType || kind).split(';')[0] }); t.url = URL.createObjectURL(t.blob); t.s = Math.max(1, Math.min(LONGEST, Math.round(t.long))); t.wave = shape(t.levels, 40);
            }); return t.done;
        }
        mic.onclick = async () => {
            if (tape || mic.disabled) return; say(''); rest(); mic.disabled = true; let stream;
            try { stream = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true } }); }
            catch (x) { say(x.name === 'NotFoundError' ? T.badmic : T.nomic); return; } finally { mic.disabled = false; }
            const t = tape = { stream, parts: [], levels: [], mr: new MediaRecorder(stream, Object.assign({ audioBitsPerSecond: 32000 }, kind ? { mimeType: kind } : {})) };
            t.mr.ondataavailable = (e) => { if (e.data.size) t.parts.push(e.data); };
            stream.getTracks()[0].onended = () => { if (tape === t && !t.done) review(); };
            let meter = () => .3; try { t.ctx = new (window.AudioContext || window.webkitAudioContext)(); const a = t.ctx.createAnalyser(), buf = new Uint8Array(512); a.fftSize = 512; t.ctx.createMediaStreamSource(stream).connect(a); meter = () => { a.getByteTimeDomainData(buf); let m = 0; for (const b of buf) m = Math.max(m, Math.abs(b - 128)); return m / 128; }; } catch (x) {}
            t.mr.start(500); t.from = performance.now(); recWave.replaceChildren(); recClock.textContent = '0:00'; stopB.replaceChildren(svg('stop')); rec.classList.remove('is-done'); form.hidden = true; rec.hidden = false; quick(); rec.querySelector('[data-do=send]').focus({ preventScroll: true });
            t.timer = setInterval(() => {
                const s = (performance.now() - t.from) / 1000; t.levels.push(meter()); recClock.textContent = clock(Math.min(s, LONGEST));
                recWave.replaceChildren(...bars(t.levels.slice(-44).map((l) => Math.min(9, Math.round(l * 16))).join('').padStart(44, '0')));
                if (s >= LONGEST) review();
            }, 100);
        };
        async function review() {
            const t = tape; if (!t || t.v) return; await stop(); if (tape !== t) return;
            rec.classList.add('is-done'); const b = bars(t.wave); recWave.replaceChildren(...b); recClock.textContent = clock(t.s);
            t.v = { url: t.url, long: t.s, bars: b, button: stopB, clock: (s) => { recClock.textContent = clock(s); } }; face(t.v, false);
        }
        rec.addEventListener('click', async (e) => {
            const what = e.target.closest('[data-do]')?.dataset.do, t = tape; if (!what || !t) return;
            if (what === 'bin') return end();
            if (what === 'stop') return t.v ? toggle(t.v) : review();
            if (t.going) return; t.going = true; await stop(); if (tape !== t) return;
            if (t.long < .8 || !t.blob.size) { end(); return say(T.short); }
            t.kept = true; const ext = /mp4/.test(t.blob.type) ? 'm4a' : /ogg/.test(t.blob.type) ? 'ogg' : 'webm', m = { type: 'voice', blob: t.blob, name: 'voice.' + ext, url: t.url, s: t.s, wave: t.wave }; end(); queue(m);
        });
        fit();
    }

    /* On a phone the chat is always exactly the part of the screen above the keyboard */
    const vv = window.visualViewport;
    if (vv) { const size = () => { const stick = atEnd(); root.style.setProperty('--h', vv.height + 'px'); root.style.setProperty('--y', vv.offsetTop + 'px'); root.classList.toggle('is-key', innerHeight - vv.height > 120); if (stick) log.scrollTop = log.scrollHeight; }; vv.addEventListener('resize', size); vv.addEventListener('scroll', size); size(); }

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
@endif
@endpush