@extends('layouts.admin')
@section('title', $user->exists ? 'Edit admin' : 'Add admin')
@section('heading', $user->exists ? 'Edit admin' : 'Add admin')

@section('content')
<form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="max-w-lg space-y-4 rounded-2xl bg-paper p-6 shadow-card">
    @csrf
    @if($user->exists)@method('PUT')@endif
    <x-admin.input name="name" label="Name" :value="$user->name" :required="true" />
    <x-admin.input name="email" type="email" label="Email" :value="$user->email" :required="true" />
    <x-admin.input name="password" type="password" label="{{ $user->exists ? 'New password (leave blank to keep)' : 'Password' }}" :required="! $user->exists" autocomplete="new-password" help="At least 12 characters with upper and lower case letters, a number and a symbol. Not your name or email." />
    <x-admin.input name="password_confirmation" type="password" label="Repeat password" autocomplete="new-password" />
    <div class="flex gap-3"><x-button type="submit">Save</x-button><x-button :href="route('admin.users.index')" variant="outline">Cancel</x-button></div>
</form>
@if($user->exists && ! $user->is(auth()->user()) && ($user->hasTwoFactor() || $user->passkeys()->exists()))
    <form method="POST" action="{{ route('admin.users.reset-two-factor', $user) }}" class="mt-6 max-w-lg space-y-3 rounded-2xl bg-paper p-6 shadow-card">
        @csrf
        <h2 class="text-xl">Lost phone or device?</h2>
        <p class="text-sm text-slate">Removes this person's authenticator app and passkeys. They then sign in with their password and set them up again.</p>
        @include('admin.partials.confirm-password', ['id' => 'pw-reset'])
        <x-button type="submit" variant="outline">Reset two-factor and passkeys</x-button>
    </form>
@endif
@endsection
