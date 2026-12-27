@extends('layouts.app')

@section('title', __('Sell'))

@section('content')
@include('seller._style')
@php $svRefused = $seller && $seller->status === 'refused'; @endphp

<div class="sv" style="max-width:640px">
    <div class="sv-h">
        <p>{{ __('List accounts you created, or codes and licences you own. You keep') }} {{ rtrim(rtrim(number_format(100 - $rules->fee_percent, 2), '0'), '.') }}% {{ __('of every sale.') }}</p>
    </div>

    @if ($errors->any())<div class="sv-no" role="alert">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

    @if ($seller && $seller->status === 'pending')
        <div class="sv-page"><b style="font-size:16px">{{ __('We are checking your application') }}</b><p style="margin-top:4px;color:var(--muted)">{{ __('Come back here to see the answer. You can add products as soon as you are approved.') }}</p></div>
    @elseif ($seller && $seller->status === 'stopped')
        <div class="sv-page"><b style="font-size:16px">{{ __('Your selling is stopped') }}</b><p style="margin-top:4px;color:var(--muted)">{{ $seller->note }}</p><p style="margin-top:8px;color:var(--muted)">{{ __('Contact support if you think this is a mistake.') }}</p></div>
    @else
        @if ($svRefused)<p class="sv-no">{{ __('Your last application was refused:') }} {{ $seller->note }} {{ __('You can correct it and send it again.') }}</p>@endif
        <p class="sv-tip">{{ __('Every product is checked before it goes on sale. After a sale your money is held for') }} {{ $rules->hold_days }} {{ $rules->hold_days == 1 ? __('day') : __('days') }}, {{ __('then you can withdraw it to your bank.') }}</p>

        <form method="POST" action="{{ route('seller.apply') }}" class="sv-page sv-form" data-once>
            @csrf
            <label class="sv-f w"><span>{{ __('Shop name') }}</span><input name="shop_name" value="{{ old('shop_name', $seller->shop_name ?? '') }}" maxlength="60" required><small>{{ __('Buyers see this name.') }}</small></label>
            <label class="sv-f"><span>{{ __('Your full name') }}</span><input name="full_name" value="{{ old('full_name', $seller->full_name ?? '') }}" autocomplete="name" required><small>{{ __('As it is on your bank account.') }}</small></label>
            <label class="sv-f"><span>{{ __('Phone number') }}</span><input name="phone" type="tel" value="{{ old('phone', $seller->phone ?? '') }}" autocomplete="tel" required></label>
            <label class="sv-f w"><span>{{ __('What will you sell, and where does it come from?') }}</span><textarea name="about" rows="4" minlength="20" maxlength="1000" required>{{ old('about', $seller->about ?? '') }}</textarea></label>
            <label class="sv-tick w"><input type="checkbox" name="agree" value="1" required><span>{{ __('I will only sell accounts I created myself and codes I own. I will never sell hacked, stolen or other people\'s logins. I will chat with buyers only on this site, never on WhatsApp or any other app. If I break this, I lose my shop, buyers get their money back and my details may be given to the police.') }}</span></label>
            <button type="submit" class="sv-go w">{{ __('Send application') }}</button>
        </form>
    @endif
</div>
@endsection

@push('scripts')
<script>document.querySelectorAll('form[data-once]').forEach(function (f) { f.addEventListener('submit', function () { f.querySelector('[type=submit]').disabled = true; }); });</script>
@endpush