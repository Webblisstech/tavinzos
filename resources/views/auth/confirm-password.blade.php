@extends('layouts.auth-card')

@section('title', __('Confirm your password'))

@section('content')
    <div class="au-ico" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 5 5.500v6c0 4.500 3 7.800 7 9.500 4-1.700 7-5 7-9.500v-6z"/><path class="draw" d="m9 12 2.200 2.200L15.200 10"/></svg></div>
    <h1 class="au-in" style="--i:0">{{ __('Is it really you?') }}</h1>
    <p class="au-sub au-in" style="--i:1">{{ __('Type your password to open this page.') }}</p>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf
        <div class="au-field au-in {{ $errors->has('password') ? 'has-error' : '' }}" style="--i:2">
            <label for="password">{{ __('Password') }}</label>
            <span class="au-box">
                <input id="password" name="password" type="password" class="has-eye" required autocomplete="current-password" autofocus
                       @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
                <svg class="au-lead" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2.5"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 15v1.500"/></svg>
                <button type="button" class="au-eye" data-toggle="password" aria-pressed="false" aria-label="{{ __('Show password') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.500-7 10-7 10 7 10 7-3.500 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/><path class="slash" d="M3.500 3.500l17 17"/></svg>
                </button>
            </span>
            @error('password')<p class="au-error" id="password-error" role="alert">{{ $message }}</p>@enderror
        </div>
        <div class="au-in" style="--i:3"><button type="submit" class="au-btn"><i aria-hidden="true"></i><span>{{ __('Continue') }}</span></button></div>
    </form>

    @if (Route::has('dashboard'))
        <p class="au-foot au-in" style="--i:4"><a href="{{ route('dashboard') }}" class="au-link au-back"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>{{ __('Back to dashboard') }}</a></p>
    @endif
@endsection