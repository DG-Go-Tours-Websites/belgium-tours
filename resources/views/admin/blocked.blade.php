@extends('layouts.admin-guest')
@section('title', 'Sign-in unavailable')

@section('content')
<h1 class="text-3xl">Sign-in unavailable</h1>
<p class="mt-3 text-slate">{{ $reason }}</p>
@endsection
