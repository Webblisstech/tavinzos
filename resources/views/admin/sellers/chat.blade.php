@extends('layouts.admin')

@section('title', __('Chat'))

@php $scWhy = ['number' => __('phone or account number'), 'email' => __('email'), 'link' => __('link'), 'app' => __('another app'), 'pay' => __('paying outside')]; @endphp

@section('header')
    <div class="sc-h"><div><h2>{{ $chat->shop_name }}</h2><p>{{ __('with') }} {{ $chat->email }}</p></div><a href="{{ route('admin.sellers.index', ['tab' => 'chats']) }}">{{ __('All chats') }}</a></div>
@endsection

@push('head')
<style>
.sc-h{display:flex;align-items:flex-end;justify-content:space-between;gap:16px}.sc-h h2{margin:0;font-size:26px;font-weight:800;letter-spacing:-.04em;line-height:1.2}.sc-h p{margin:3px 0 0;font-size:13.5px;color:var(--ad-m);overflow-wrap:anywhere}
.sc-h a,.sc button{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:0 18px;border:1px solid var(--ad-l);border-radius:99px;background:var(--ad-s);color:var(--ad-i);font-family:inherit;font-size:13.5px;font-weight:700;text-decoration:none;white-space:nowrap;cursor:pointer}
.sc{max-width:820px;color:var(--ad-i);font-size:13.5px;line-height:1.5}.sc *{box-sizing:border-box}.sc p{margin:0}.sc form{margin:0}
.sc-say{margin-bottom:14px!important;padding:13px 16px;border-radius:16px;background:var(--ad-ot);color:var(--ad-od);font-weight:600}
.sc-log{display:flex;flex-direction:column;gap:8px;max-height:60vh;padding:18px;border:1px solid var(--ad-l);border-radius:22px;background:var(--ad-s);overflow-y:auto}
.sc-m{max-width:78%;padding:10px 14px;border-radius:16px;background:var(--ad-f);white-space:pre-wrap;overflow-wrap:anywhere}.sc-m small{display:block;color:var(--ad-m);font-size:12.5px;white-space:normal}
.sc-m.is-seller{align-self:flex-end;background:var(--ad-peach);color:var(--ad-brown)}.sc-m.is-seller small{color:inherit}.sc-m:is(.is-admin,.is-system){align-self:center;background:var(--ad-okt)}
.sc-m.is-blocked{border:1px dashed var(--ad-o);background:var(--ad-ot);color:var(--ad-od)}.sc-m.is-blocked small{color:inherit;font-weight:700}
.sc-m img{display:block;max-width:min(100%,280px);max-height:320px;margin-top:6px;border-radius:12px}.sc-m audio{display:block;width:280px;max-width:100%;height:40px;margin-top:6px}
.sc-row{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px}.sc-row form:first-child{display:flex;gap:8px;flex:1 1 320px}.sc .sc-row input[name=body]{flex:1;min-width:0;height:44px;padding:0 16px;border:1px solid transparent;border-radius:99px;background:var(--ad-f);color:var(--ad-i);font-size:16px;box-shadow:none}
.sc button.is-go{border-color:transparent;background:#d24417;color:#fff}
</style>
@endpush

@section('content')
<div class="sc">
    @if ($errors->any())<p class="sc-say" role="alert">{{ $errors->first() }}</p>@endif
    @if ($chat->reported_at)<p class="sc-say">{{ $chat->reported_by === 'seller' ? __('Reported by the seller:') : __('Reported by the buyer:') }} {{ __($why[$chat->report_reason] ?? '') }}{{ $chat->report_note ? '. ' . $chat->report_note : '' }}</p>@endif
    <div class="sc-log" id="sc-log" tabindex="0">
        @foreach ($messages as $m)
            <div class="sc-m is-{{ $m->sender }} {{ $m->status === 'blocked' ? 'is-blocked' : '' }}"><small>{{ ['seller' => $chat->shop_name, 'buyer' => __('Buyer'), 'admin' => __('Our team'), 'system' => __('Site')][$m->sender] }}, {{ \Illuminate\Support\Carbon::parse($m->created_at)->format('j M, H:i') }}{{ $m->status === 'blocked' ? '. ' . __('Stopped, not sent:') . ' ' . ($scWhy[$m->reason] ?? '') : '' }}</small>{{ $m->body }}@if ($m->file)<div style="white-space:normal">@php $scUrl = route('admin.sellers.chat.file', ['chat' => $chat->id, 'message' => $m->id]); @endphp @if ($m->type === 'photo')<a href="{{ $scUrl }}" target="_blank" rel="noopener"><img src="{{ $scUrl }}" alt="{{ __('Photo') }}" loading="lazy"></a>@else<audio controls preload="none" src="{{ $scUrl }}"></audio>@endif</div>@endif</div>
        @endforeach
    </div>
    <div class="sc-row">
        <form method="POST" action="{{ route('admin.sellers.chat.action', $chat->id) }}">@csrf<input name="body" maxlength="1000" placeholder="{{ __('Write to both as our team') }}" aria-label="{{ __('Message') }}" required><button name="do" value="write" class="is-go">{{ __('Send') }}</button></form>
        @if ($chat->reported_at)<form method="POST" action="{{ route('admin.sellers.chat.action', $chat->id) }}">@csrf<button name="do" value="handled">{{ __('Report is done') }}</button></form>@endif
        <form method="POST" action="{{ route('admin.sellers.chat.action', $chat->id) }}">@csrf<button name="do" value="{{ $chat->status === 'open' ? 'close' : 'open' }}">{{ $chat->status === 'open' ? __('Close chat') : __('Open chat again') }}</button></form>
    </div>
</div>
@endsection

@push('scripts')
<script>(function () { var l = document.getElementById('sc-log'); l.scrollTop = l.scrollHeight; })();</script>
@endpush