@extends('layouts.auth-card')

@section('title', __('Confirm your email'))

@section('content')
    @php $sent = session('status') === 'verification-link-sent'; @endphp

    <div class="au-ico {{ $sent ? 'is-ok' : '' }}" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5.500" width="18" height="13.500" rx="3"/><path d="m4 8 8 5.500L20 8"/></svg></div>
    <h1 class="au-in" style="--i:0">{{ __($sent ? 'We sent it again' : 'Check your email') }}</h1>
    <p class="au-sub au-in" style="--i:1">{{ __('Open the link we sent you to start using your account.') }}</p>
    @if (auth()->user()?->email)
        <p class="au-tip au-in" style="--i:2;text-align:center" @if ($sent) role="status" @endif>{{ __('Sent to') }} <b style="overflow-wrap:anywhere">{{ auth()->user()->email }}</b><br>{{ __('Not there? Look in your spam folder.') }}</p>
    @endif

    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <div class="au-in" style="--i:3"><button type="submit" class="au-btn" data-wait="{{ $sent ? 60 : 0 }}"><i aria-hidden="true"></i><span>{{ __('Send the email again') }}</span></button></div>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="au-foot au-in" style="--i:4;margin-top:12px">
        @csrf
        <button type="submit" class="au-plain">{{ __('Log out') }}</button>
    </form>
@endsection