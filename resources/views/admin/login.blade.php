@extends('layouts.admin-guest')
@section('title', 'Admin login')

@section('content')
<h1>Welcome back</h1>
<p class="gate-lead">Sign in to the {{ config('gotour.admin_name') }} admin.</p>
<form method="POST" action="{{ \App\Support\SecuritySettings::loginUrl() }}" class="space-y-5">
    @csrf
    @if($errors->any())<p role="alert" class="gate-error">{{ $errors->first() }}</p>@endif
    <div>
        <label for="a-email" class="gate-label">Email</label>
        <div class="gate-field">
            @icon('mail', 'gate-icon')
            <input id="a-email" name="email" type="email" value="{{ old('email') }}" placeholder="you@example.com" required autofocus autocomplete="username webauthn">
        </div>
    </div>
    <div>
        <label for="a-password" class="gate-label">Password</label>
        <div class="gate-field">
            @icon('lock', 'gate-icon')
            <input id="a-password" name="password" type="password" placeholder="Your password" required autocomplete="current-password">
            {{-- Shown by passkeys.js: without JavaScript there is nothing for it to do --}}
            <button type="button" class="gate-eye" data-show-password="a-password" aria-label="Show password" aria-pressed="false" hidden>
                @icon('eye', 'gate-eye-show')@icon('eye-off', 'gate-eye-hide')
            </button>
        </div>
    </div>
    <label class="gate-check"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Keep me signed in</label>
    <button type="submit" class="gate-button">Sign in</button>
</form>

{{-- Shown by passkeys.js only in browsers that support passkeys --}}
<div data-passkey-login data-options="{{ \App\Support\SecuritySettings::loginUrl('/passkey/options') }}" data-verify="{{ \App\Support\SecuritySettings::loginUrl('/passkey') }}" hidden>
    <p class="gate-or">OR</p>
    <button type="button" class="gate-button gate-button-quiet" data-passkey-button>@icon('key', 'size-5') Sign in with a passkey</button>
    <p class="mt-2 text-sm font-semibold text-red-900" role="alert" data-passkey-error></p>
</div>
@endsection
