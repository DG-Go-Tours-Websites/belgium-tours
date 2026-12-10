<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') | {{ config('gotour.admin_name') }}</title>
    @php $adminFavicon = \App\Models\Setting::get('favicon'); @endphp
    @if($adminFavicon)<link rel="icon" href="{{ asset($adminFavicon) }}">@else<link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="48x48 32x32"><link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32.png') }}?v=2"><link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon-192.png') }}?v=2"><link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=2">@endif
    @vite(['resources/css/admin.css', 'resources/js/passkeys.js'])
</head>
<body class="admin-login grid min-h-screen place-items-center p-4">
<main class="w-full max-w-sm rounded-[1.75rem] bg-paper p-8 shadow-lift">
    @yield('content')
</main>
</body>
</html>
