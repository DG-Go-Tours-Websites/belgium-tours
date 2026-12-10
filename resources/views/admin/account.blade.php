@extends('layouts.admin')
@section('title', 'My sign-in security')
@section('heading', 'My sign-in security')

@section('content')
<div class="max-w-3xl space-y-6">
    @if($codes)
        <section class="space-y-3 rounded-2xl bg-paper p-6 shadow-card" aria-labelledby="acc-codes">
            <h2 id="acc-codes" class="text-xl">Save your recovery codes</h2>
            <p class="text-sm">Each code works once if you lose your phone. They are shown <strong>only now</strong>, so copy them to a password manager or print them.</p>
            <ul class="grid gap-2 font-mono sm:grid-cols-2">@foreach($codes as $code)<li class="rounded-lg bg-sky-soft px-3 py-2">{{ $code }}</li>@endforeach</ul>
        </section>
    @endif

    <section class="space-y-4 rounded-2xl bg-paper p-6 shadow-card" aria-labelledby="acc-2fa">
        <h2 id="acc-2fa" class="text-xl">Two-factor sign-in (authenticator app)</h2>
        @if($user->hasTwoFactor())
            <p class="text-sm"><strong>On</strong> since {{ $user->two_factor_confirmed_at->format('j M Y') }}. Recovery codes left: {{ count($user->two_factor_recovery_codes ?? []) }}.</p>
            <form method="POST" action="{{ route('admin.account.recovery-codes') }}" class="space-y-3">
                @csrf
                @include('admin.partials.confirm-password', ['id' => 'pw-codes'])
                <x-button type="submit" variant="outline">Make new recovery codes</x-button>
            </form>
            <form method="POST" action="{{ route('admin.account.two-factor.disable') }}" class="space-y-3 border-t border-slate/20 pt-4">
                @csrf @method('DELETE')
                @include('admin.partials.confirm-password', ['id' => 'pw-disable'])
                <x-button type="submit" variant="outline">Turn two-factor off</x-button>
            </form>
        @elseif($secret)
            <p class="text-sm">1. In Google Authenticator, Microsoft Authenticator, 1Password or a similar app, add an account and scan this code.</p>
            <img src="{{ $qr }}" alt="QR code for your authenticator app" width="200" height="200" class="bg-white p-2">
            <p class="text-sm">Cannot scan? Enter this key by hand: <code class="break-all font-mono font-semibold">{{ trim(chunk_split($secret, 4, ' ')) }}</code></p>
            <form method="POST" action="{{ route('admin.account.two-factor.confirm') }}" class="space-y-3">
                @csrf @method('PUT')
                <x-admin.input name="code" label="2. Type the 6-digit code the app shows" :required="true" inputmode="numeric" autocomplete="one-time-code" class="max-w-xs" />
                <x-button type="submit">Turn two-factor on</x-button>
            </form>
        @else
            <p class="text-sm text-slate">After your password, you also type a 6-digit code from your phone. A stolen password alone is then useless.</p>
            <form method="POST" action="{{ route('admin.account.two-factor.start') }}" class="space-y-3">
                @csrf
                @include('admin.partials.confirm-password', ['id' => 'pw-start'])
                <x-button type="submit">Set up two-factor</x-button>
            </form>
        @endif
    </section>

    <section class="space-y-4 rounded-2xl bg-paper p-6 shadow-card" aria-labelledby="acc-passkeys">
        <h2 id="acc-passkeys" class="text-xl">Passkeys</h2>
        <p class="text-sm text-slate">Sign in with your fingerprint, face, device PIN or a security key, with no password to type. A passkey works only on the website address where you added it.</p>
        @if(filter_var(request()->getHost(), FILTER_VALIDATE_IP))<p class="rounded-lg bg-amber/30 p-3 text-sm">Passkeys do not work on a number address like {{ request()->getHost() }}. While developing, open the site as <strong>http://localhost:{{ request()->getPort() }}</strong> instead.</p>@endif
        @if($passkeys->isNotEmpty())
            <ul class="divide-y divide-slate/20">
                @foreach($passkeys as $passkey)
                    <li class="space-y-2 py-3">
                        <p><strong>{{ $passkey->name }}</strong> <span class="text-sm text-slate">added {{ $passkey->created_at->format('j M Y') }}, {{ $passkey->last_used_at ? 'last used '.$passkey->last_used_at->diffForHumans() : 'not used yet' }}</span></p>
                        <details>
                            <summary class="cursor-pointer text-sm font-semibold text-red-800 underline">Remove</summary>
                            <form method="POST" action="{{ route('admin.account.passkeys.destroy', $passkey->id) }}" class="mt-2 space-y-3">
                                @csrf @method('DELETE')
                                @include('admin.partials.confirm-password', ['id' => 'pw-remove-'.$passkey->id])
                                <x-button type="submit" variant="outline">Remove this passkey</x-button>
                            </form>
                        </details>
                    </li>
                @endforeach
            </ul>
        @endif
        <form class="space-y-3" data-passkey-register data-options="{{ route('admin.account.passkeys.options') }}" data-store="{{ route('admin.account.passkeys.store') }}">
            <x-admin.input name="name" label="Name for this passkey" :required="true" maxlength="80" placeholder="Office laptop" class="max-w-xs" />
            @include('admin.partials.confirm-password', ['id' => 'pw-passkey'])
            <x-button type="submit">Add a passkey</x-button>
            <p class="text-sm font-semibold text-red-900" role="alert" data-passkey-error></p>
        </form>
    </section>
</div>
@endsection
