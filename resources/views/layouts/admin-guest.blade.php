<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') | {{ config('gotour.admin_name') }}</title>
    @php
        $adminFavicon = \App\Models\Setting::get('favicon');
        $uploadedLogo = \App\Models\Setting::get('logo');
    @endphp
    @if($adminFavicon)<link rel="icon" href="{{ asset($adminFavicon) }}">@else<link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="48x48 32x32"><link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32.png') }}?v=2"><link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon-192.png') }}?v=2"><link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=2">@endif
    <link rel="preload" href="{{ asset('fonts/bodoni-moda-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/manrope-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/admin.css', 'resources/js/passkeys.js'])
</head>
<body class="admin-login gate">
    {{-- A view of the Bruges Markt through the outline of a Flemish stepped gable --}}
    <div class="gate-scene">
        <img class="gate-brand {{ $uploadedLogo ? 'gate-brand-tint' : '' }}" src="{{ $uploadedLogo ? asset($uploadedLogo) : asset('images/logo-white.webp').'?v='.@filemtime(public_path('images/logo-white.webp')) }}" width="484" height="152" alt="">
        <div class="gate-house" aria-hidden="true">
            <div class="gate-rim"></div>
            <div class="gate-window">
                <img src="{{ asset('images/photos/hero-bruges-markt-1600.webp') }}"
                     srcset="{{ asset('images/photos/hero-bruges-markt-800.webp') }} 800w, {{ asset('images/photos/hero-bruges-markt-1600.webp') }} 1600w"
                     sizes="(max-width: 1023px) 40rem, 100rem" width="1600" height="900" alt="">
            </div>
        </div>
    </div>

    <div class="gate-desk">
        <main class="gate-form">
            <img class="gate-logo" src="{{ $uploadedLogo ? asset($uploadedLogo) : asset('images/logo.webp').'?v='.@filemtime(public_path('images/logo.webp')) }}" width="484" height="152" alt="{{ config('gotour.admin_name') }}">
            @yield('content')
        </main>
        <a class="gate-site" href="{{ route('home') }}">Go to the website</a>
    </div>
</body>
</html>
