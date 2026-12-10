@extends('layouts.admin')
@section('title', 'Security')
@section('heading', 'Security')

@section('content')
@php $s = \App\Support\SecuritySettings::class; @endphp
<div class="max-w-3xl space-y-6">
    @if($alertTo === [])
        <p class="rounded-xl bg-red-50 p-4 text-sm text-red-900">No alert email is set, so nobody is told when an address is blocked.</p>
    @elseif($mailIsLog)
        <p class="rounded-xl bg-red-50 p-4 text-sm text-red-900">This server is not set up to send email (MAIL_MAILER is "{{ config('mail.default') }}"), so alerts are only written to the log. Add the SMTP details to the server's .env file.</p>
    @endif

    <form method="POST" action="{{ route('admin.security.update') }}" class="space-y-6">
        @csrf @method('PUT')

        <section class="space-y-4 rounded-2xl bg-paper p-6 shadow-card" aria-labelledby="sec-brute">
            <h2 id="sec-brute" class="text-xl">Brute-force protection</h2>
            <p class="text-sm text-slate">An address with too many failed sign-ins is shut out of the sign-in screens for a while. The public website and its forms are never blocked.</p>
            <div class="grid gap-4 sm:grid-cols-3">
                <x-admin.input name="max_attempts" type="number" label="Failed attempts" :value="$s::maxAttempts()" :required="true" min="3" max="20" />
                <x-admin.input name="window_minutes" type="number" label="Within (minutes)" :value="$s::windowMinutes()" :required="true" min="1" max="1440" />
                <x-admin.input name="block_minutes" type="number" label="Block for (minutes)" :value="$s::blockMinutes()" :required="true" min="5" max="43200" />
            </div>
            <x-admin.input name="alert_email" label="Send alerts to" :value="\App\Models\Setting::get('sec_alert_email')" help="One or more addresses, separated by commas. Blank uses the inquiry notification email from Settings." />
            <x-admin.textarea name="trusted_ips" label="Never block these addresses (optional)" :value="\App\Models\Setting::get('sec_trusted_ips')" :rows="2" help="IP addresses or ranges such as 203.0.113.0/24, one per line. The site sees your address as {{ $yourIp }}." />
        </section>

        <section class="space-y-4 rounded-2xl bg-paper p-6 shadow-card" aria-labelledby="sec-login">
            <h2 id="sec-login" class="text-xl">Sign-in</h2>
            <x-admin.input name="login_path" label="Custom login address (optional)" :value="$s::loginPath()" autocomplete="off" placeholder="for example: staff-door"
                help="Your login page becomes {{ url('/') }}/your-word and /admin/login stops existing. Write it down. Leave blank for the standard address." />
            <x-admin.check name="require_2fa" label="Every admin must use two-factor sign-in" :checked="$s::requireTwoFactor()" />
            <p class="text-sm text-slate">New passwords need at least 12 characters with upper and lower case letters, a number and a symbol, must not contain the person's name, and must not appear in known password leaks.</p>
        </section>

        <section class="space-y-4 rounded-2xl bg-paper p-6 shadow-card" aria-labelledby="sec-network">
            <h2 id="sec-network" class="text-xl">Shared threat network (AbuseIPDB)</h2>
            <p class="text-sm text-slate">AbuseIPDB is a list of attacking addresses reported by many websites. Create a free account at <strong>abuseipdb.com</strong>, make an API key and paste it here. Only the IP address of someone using the sign-in screens is sent to it.</p>
            <div>
                <label for="a-abuse_key" class="mb-1 block text-sm font-semibold">API key</label>
                <input id="a-abuse_key" name="abuse_key" type="password" autocomplete="new-password" value="" placeholder="{{ $keyHint ?: 'Paste your key' }}"
                       class="block min-h-11 w-full rounded-xl border-2 border-slate/30 bg-white px-3.5 py-2 focus:border-ink focus:outline-none">
                <p class="mt-1 text-xs text-slate">@if($keyHint)A key is saved ({{ $keyHint }}). Leave blank to keep it.@else Stored encrypted and never shown again.@endif</p>
                @if($keyHint)<label class="mt-2 inline-flex items-center gap-2 text-sm"><input type="checkbox" name="abuse_key_remove" value="1"> Remove the saved key</label>@endif
            </div>
            <x-admin.check name="abuse_check" label="Block addresses the network rates as dangerous" :checked="\App\Models\Setting::get('sec_abuse_check') === '1'" />
            <x-admin.check name="abuse_report" label="Report addresses that attack this site" :checked="\App\Models\Setting::get('sec_abuse_report') === '1'" />
            <x-admin.input name="abuse_threshold" type="number" label="Danger score that blocks (25 to 100)" :value="$s::networkThreshold()" :required="true" min="25" max="100" class="max-w-xs" help="75 is a sensible value. Lower blocks more, including some innocent visitors." />
        </section>

        <section class="space-y-3 rounded-2xl bg-paper p-6 shadow-card">
            @include('admin.partials.confirm-password', ['id' => 'pw-security'])
            <x-button type="submit">Save security settings</x-button>
        </section>
    </form>

    <section class="flex flex-wrap gap-3 rounded-2xl bg-paper p-6 shadow-card">
        <form method="POST" action="{{ route('admin.security.test-alert') }}">@csrf<x-button type="submit" variant="outline">Send a test alert</x-button></form>
        <form method="POST" action="{{ route('admin.security.test-network') }}">@csrf<x-button type="submit" variant="outline">Test the AbuseIPDB key</x-button></form>
    </section>

    <section class="space-y-3 rounded-2xl bg-paper p-6 shadow-card" aria-labelledby="sec-blocks">
        <h2 id="sec-blocks" class="text-xl">Blocked addresses</h2>
        @forelse($blocks as $block)
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate/20 pt-3">
                <p><strong class="font-mono">{{ $block->ip }}</strong> <span class="text-sm text-slate">{{ $block->reason }}, until {{ $block->blocked_until->format('j M H:i T') }}</span></p>
                <form method="POST" action="{{ route('admin.security.unblock', $block) }}">@csrf @method('DELETE')<x-button type="submit" variant="outline" size="sm">Unblock</x-button></form>
            </div>
        @empty
            <p class="text-sm text-slate">Nothing is blocked.</p>
        @endforelse
    </section>

    <section class="space-y-3 rounded-2xl bg-paper p-6 shadow-card" aria-labelledby="sec-failures">
        <h2 id="sec-failures" class="text-xl">Recent failed sign-ins</h2>
        @if($failures->isEmpty())
            <p class="text-sm text-slate">Nothing yet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead><tr><th class="p-2">When</th><th class="p-2">IP address</th><th class="p-2">Email tried</th><th class="p-2">Step</th></tr></thead>
                    <tbody>@foreach($failures as $f)<tr class="border-t border-slate/20"><td class="p-2">{{ $f->created_at->diffForHumans() }}</td><td class="p-2 font-mono">{{ $f->ip }}</td><td class="p-2 break-all">{{ $f->email }}</td><td class="p-2">{{ $f->stage }}</td></tr>@endforeach</tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection
