<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    /** Send the customer to Google. */
    public function redirect()
    {
        return Socialite::driver('google')->redirect();
    }

    /** Google sends them back here. */
    public function callback(Request $request): RedirectResponse
    {
        if ($request->has('error')) {
            return $this->back(__('Google sign-in was cancelled.'));
        }

        try {
            $google = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            Log::warning('Google sign-in failed', ['type' => get_class($e), 'error' => $e->getMessage()]);

            return $this->back(__('Google sign-in failed. Please try again.'));
        }

        $raw      = $google->getRaw();
        $email    = Str::lower(trim((string) $google->getEmail()));
        $verified = filter_var($raw['email_verified'] ?? $raw['verified_email'] ?? false, FILTER_VALIDATE_BOOL);

        if (! $google->getId() || $email === '' || ! $verified) {
            return $this->back(__('Your Google email is not verified.'));
        }

        // 1. Already linked to this Google account.
        $user = User::where('google_id', $google->getId())->first();

        // 2. Same email, not linked yet.
        if (! $user && ($existing = User::where('email', $email)->first())) {
            // Link only when the site has already proved who owns that email.
            // Otherwise someone could register a victim's email first, wait for
            // them to use Google, and share the account and its wallet.
            if (! $existing->email_verified_at || $existing->google_id) {
                return $this->back(__('An account with this email already exists. Please sign in with your password.'));
            }

            $existing->forceFill(['google_id' => $google->getId()])->save();
            $user = $existing;
        }

        // 3. New customer.
        if (! $user) {
            $user = $this->register($google->getId(), $email, (string) $google->getName());
        }

        // If your normal login blocks banned or suspended users, add the same check here.

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(Route::has('dashboard') ? route('dashboard') : url('/'));
    }

    private function register(string $googleId, string $email, string $name): User
    {
        $data = [
            'name'              => $name !== '' ? $name : Str::before($email, '@'),
            'email'             => $email,
            'google_id'         => $googleId,
            'email_verified_at' => now(),
            // Random: they can set their own later with "Forgot password".
            'password'          => Hash::make(Str::random(40)),
        ];

        if (Schema::hasColumn('users', 'username')) {
            $data['username'] = $this->freeUsername($email);
        }

        $user = new User();
        $user->forceFill($data)->save();

        event(new Registered($user));

        return $user;
    }

    private function freeUsername(string $email): string
    {
        $base = Str::limit(Str::slug(Str::before($email, '@'), ''), 20, '') ?: 'user';
        $name = $base;

        while (User::where('username', $name)->exists()) {
            $name = $base . random_int(1000, 999999);
        }

        return $name;
    }

    private function back(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['login' => $message]);
    }
}