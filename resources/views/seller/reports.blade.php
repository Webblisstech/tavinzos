@extends('layouts.app')

@section('title', __('Report a problem'))

@section('content')
@include('seller._style')
<div class="sv" style="max-width:720px">
    <div class="sv-h"><p>{{ __('Orders you bought from other sellers, while their money is still held. If the seller is wrong, you get your money back in your wallet.') }}</p></div>
    @if ($errors->any())<div class="sv-no" role="alert">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

    <div class="sv-sec">
        @if ($orders->isEmpty())
            <div class="sv-empty"><b>{{ __('Nothing to report') }}</b>{{ __('Recent orders from other sellers show here. For anything else, contact support.') }}</div>
        @else
            <ul class="sv-list">
                @foreach ($orders as $o)
                    <li>
                        <div class="sv-who"><b>{{ $o->product_name }}</b><small>{{ $o->quantity }} {{ __('from') }} {{ $o->shop_name }}, {{ \App\Support\SellerMoney::format((float) $o->total) }}, {{ __('order') }} {{ $o->reference }}</small><small><a href="{{ route('chats.order', $o->id) }}" style="color:var(--accent);font-weight:700">{{ __('Message the seller') }}</a></small>@if ($o->answer)<small>{{ __('Our answer:') }} {{ $o->answer }}</small>@endif</div>
                        @if ($o->report)
                            <span class="sv-tag {{ ['refunded' => 'is-ok', 'closed' => ''][$o->report] ?? 'is-wait' }}">{{ ['refunded' => __('Money returned'), 'closed' => __('Closed, no refund')][$o->report] ?? __('We are checking') }}</span>
                        @else
                            <small style="color:var(--muted)">{{ __('until') }} {{ \Illuminate\Support\Carbon::parse($o->release_at)->format('j M, H:i') }}</small>
                            <details style="flex:1 0 100%" @if ((string) request()->query('order') === (string) $o->id) open @endif><summary>{{ __('Something is wrong') }}</summary>
                                <form method="POST" action="{{ route('seller.report', $o->id) }}" class="sv-form" style="margin-top:12px">
                                    @csrf
                                    <label class="sv-f w"><span>{{ __('What happened?') }}</span><select name="reason" required>@foreach ($reasons as $k => $r)<option value="{{ $k }}">{{ __($r) }}</option>@endforeach</select></label>
                                    <label class="sv-f w"><span>{{ __('Tell us more') }}</span><textarea name="details" rows="3" minlength="10" maxlength="1000" required></textarea><small>{{ __('Do not write a password here.') }}</small></label>
                                    <button type="submit" class="sv-go w">{{ __('Send report') }}</button>
                                </form>
                            </details>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@endsection