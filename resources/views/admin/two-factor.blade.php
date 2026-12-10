@extends('layouts.admin-guest')
@section('title', 'Two-factor sign-in')

@section('content')
<h1 class="text-3xl">Enter your code</h1>
<p class="mt-1 text-slate">Open your authenticator app and type the 6-digit code. Lost your phone? Type one of your recovery codes.</p>
<form method="POST" action="{{ route('admin.two-factor.attempt') }}" class="mt-6 space-y-4">
    @csrf
    @if($errors->any())<p role="alert" class="rounded-lg bg-red-50 p-3 text-sm font-semibold text-red-900">{{ $errors->first() }}</p>@endif
    <x-admin.input name="code" label="Code" :required="true" autocomplete="one-time-code" autofocus />
    <x-button type="submit" class="w-full">Verify</x-button>
</form>
@endsection
