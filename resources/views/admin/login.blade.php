@extends('layouts.admin-guest')
@section('title', 'Admin login')

@section('content')
<h1>Welcome back</h1>
<p class="gate-lead">Sign in to manage trips, pages and inquiries.</p>
<form method="POST" action="{{ \App\Support\SecuritySettings::loginUrl() }}" class="space-y-4">
    @csrf
    @if($errors->any())<p role="alert" class="gate-error">{{ $errors->first() }}</p>@endif
    <x-admin.input name="email" type="email" label="Email" :required="true" autocomplete="username webauthn" autofocus />
    <x-admin.input name="password" type="password" label="Password" :required="true" autocomplete="current-password" />
    <button type="submit" class="gate-button">Log in</button>
</form>

{{-- Shown by passkeys.js only in browsers that support passkeys --}}
<div data-passkey-login data-options="{{ \App\Support\SecuritySettings::loginUrl('/passkey/options') }}" data-verify="{{ \App\Support\SecuritySettings::loginUrl('/passkey') }}" hidden>
    <p class="gate-or">or</p>
    <button type="button" class="gate-button gate-button-quiet" data-passkey-button>Sign in with a passkey</button>
    <p class="mt-2 text-sm font-semibold text-red-900" role="alert" data-passkey-error></p>
</div>
@endsection
