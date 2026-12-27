@extends('layouts.auth-card')

@section('title', __('Set a new password'))

@section('content')
    <div class="au-ico" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2.5"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 15v1.500"/></svg></div>
    <h1 class="au-in" style="--i:0">{{ __('Set a new password') }}</h1>
    <p class="au-sub au-in" style="--i:1">{{ __('Choose one you have not used here before.') }}</p>

    <form method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="au-field au-in {{ $errors->has('email') ? 'has-error' : '' }}" style="--i:2">
            <label for="email">{{ __('Email') }}</label>
            <span class="au-box">
                <input id="email" name="email" type="email" value="{{ old('email', $request->email) }}" required autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="you@example.com"
                       @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
                <svg class="au-lead" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5.500" width="18" height="13.500" rx="3"/><path d="m4 8 8 5.500L20 8"/></svg>
            </span>
            @error('email')<p class="au-error" id="email-error" role="alert">{{ $message }}</p>@enderror
        </div>
        <div class="au-field au-in {{ $errors->has('password') ? 'has-error' : '' }}" style="--i:3">
            <label for="password">{{ __('New password') }}</label>
            <span class="au-box">
                <input id="password" name="password" type="password" class="has-eye" required autocomplete="new-password"
                       @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
                <svg class="au-lead" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2.5"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 15v1.500"/></svg>
                <button type="button" class="au-eye" data-toggle="password" aria-pressed="false" aria-label="{{ __('Show password') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.500-7 10-7 10 7 10 7-3.500 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/><path class="slash" d="M3.500 3.500l17 17"/></svg>
                </button>
            </span>
            @error('password')<p class="au-error" id="password-error" role="alert">{{ $message }}</p>@enderror
        </div>
        <div class="au-field au-in {{ $errors->has('password_confirmation') ? 'has-error' : '' }}" style="--i:4">
            <label for="password_confirmation">{{ __('Type it again') }}</label>
            <span class="au-box">
                <input id="password_confirmation" name="password_confirmation" type="password" class="has-eye" required autocomplete="new-password"
                       @if ($errors->has('password_confirmation')) aria-invalid="true" aria-describedby="password_confirmation-error" @endif>
                <svg class="au-lead" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2.5"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 15v1.500"/></svg>
                <button type="button" class="au-eye" data-toggle="password_confirmation" aria-pressed="false" aria-label="{{ __('Show password') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.500-7 10-7 10 7 10 7-3.500 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/><path class="slash" d="M3.500 3.500l17 17"/></svg>
                </button>
            </span>
            @error('password_confirmation')<p class="au-error" id="password_confirmation-error" role="alert">{{ $message }}</p>@enderror
        </div>
        <ul class="au-rules au-in" style="--i:5">
            <li data-rule="size"><i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.500 4.500 4.500L19 7.500"/></svg></i>{{ __('At least 8 characters') }}</li>
            <li data-rule="same"><i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.500 4.500 4.500L19 7.500"/></svg></i>{{ __('Both passwords are the same') }}</li>
        </ul>
        <div class="au-in" style="--i:6"><button type="submit" class="au-btn"><i aria-hidden="true"></i><span>{{ __('Save new password') }}</span></button></div>
    </form>

    <p class="au-foot au-in" style="--i:6"><a href="{{ route('login') }}" class="au-link au-back"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>{{ __('Back to sign in') }}</a></p>
@endsection