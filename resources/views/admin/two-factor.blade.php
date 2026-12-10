@extends('layouts.admin-guest')
@section('title', 'Two-factor sign-in')

@section('content')
<h1>Enter your code</h1>
<p class="gate-lead">Open your authenticator app and type the 6-digit code. Lost your phone? Type one of your recovery codes.</p>
<form method="POST" action="{{ route('admin.two-factor.attempt') }}" class="space-y-4">
    @csrf
    @if($errors->any())<p role="alert" class="gate-error">{{ $errors->first() }}</p>@endif
    <x-admin.input name="code" label="Code" :required="true" autocomplete="one-time-code" autofocus />
    <button type="submit" class="gate-button">Verify</button>
</form>
@endsection
