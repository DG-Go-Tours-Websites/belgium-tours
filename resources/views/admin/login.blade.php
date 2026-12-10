@extends('layouts.admin-guest')
@section('title', 'Admin login')

@section('content')
<h1 class="text-3xl">Admin login</h1>
<p class="mt-1 text-slate">{{ config('gotour.admin_name') }}</p>
<form method="POST" action="{{ \App\Support\SecuritySettings::loginUrl() }}" class="mt-6 space-y-4">
    @csrf
    @if($errors->any())<p role="alert" class="rounded-lg bg-red-50 p-3 text-sm font-semibold text-red-900">{{ $errors->first() }}</p>@endif
    <x-admin.input name="email" type="email" label="Email" :required="true" autocomplete="username webauthn" autofocus />
    <x-admin.input name="password" type="password" label="Password" :required="true" autocomplete="current-password" />
    <x-button type="submit" class="w-full">Log in</x-button>
</form>

{{-- Shown by passkeys.js only in browsers that support passkeys --}}
<div class="mt-4" data-passkey-login data-options="{{ \App\Support\SecuritySettings::loginUrl('/passkey/options') }}" data-verify="{{ \App\Support\SecuritySettings::loginUrl('/passkey') }}" hidden>
    <x-button variant="outline" class="w-full !rounded-[0.7rem]" data-passkey-button>Sign in with a passkey</x-button>
    <p class="mt-2 text-sm font-semibold text-red-900" role="alert" data-passkey-error></p>
</div>
@endsection
