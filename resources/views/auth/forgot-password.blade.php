@extends('layouts.auth-card')

@section('title', __('Forgot password'))

@section('content')
    @if (session('status'))
    <div class="au-ico is-ok" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5.500" width="18" height="13.500" rx="3"/><path d="m4 8 8 5.500L20 8"/></svg></div>
    <h1 class="au-in" style="--i:0">{{ __('Check your email') }}</h1>
    <p class="au-sub au-in" style="--i:1">{{ __('We sent you a link to set a new password.') }}</p>
        <p class="au-tip au-in" style="--i:2" role="status"><b>{{ __('No email yet?') }}</b> {{ __('Wait a minute and look in your spam folder. Then you can send it again here.') }}</p>
    @else
    <div class="au-ico" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="15.500" r="4.500"/><path class="draw" d="m11.500 12.500 8.500-8.500M16 8l3 3"/></svg></div>
    <h1 class="au-in" style="--i:0">{{ __('Forgot your password?') }}</h1>
    <p class="au-sub au-in" style="--i:1">{{ __('Type your email and we will send you a link to set a new one.') }}</p>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <div class="au-field au-in {{ $errors->has('email') ? 'has-error' : '' }}" style="--i:3">
            <label for="email">{{ __('Email') }}</label>
            <span class="au-box">
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="you@example.com"
                       @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
                <svg class="au-lead" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5.500" width="18" height="13.500" rx="3"/><path d="m4 8 8 5.500L20 8"/></svg>
            </span>
            @error('email')<p class="au-error" id="email-error" role="alert">{{ $message }}</p>@enderror
        </div>
        <div class="au-in" style="--i:4"><button type="submit" class="au-btn" data-wait="{{ session('status') ? 60 : 0 }}"><i aria-hidden="true"></i><span>{{ __(session('status') ? 'Send again' : 'Send me the link') }}</span></button></div>
    </form>

    <p class="au-foot au-in" style="--i:6"><a href="{{ route('login') }}" class="au-link au-back"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>{{ __('Back to sign in') }}</a></p>
@endsection