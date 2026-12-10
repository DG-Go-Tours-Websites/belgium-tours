<!doctype html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #111C2B; line-height: 1.5;">
    <h2 style="margin: 0 0 12px;">An IP address was blocked</h2>
    <p>There were repeated failed sign-in attempts on the admin panel of {{ config('app.url') }}.</p>
    <table cellpadding="6" style="border-collapse: collapse;">
        <tr><td><strong>IP address</strong></td><td>{{ $ip }}</td></tr>
        <tr><td><strong>Failed attempts</strong></td><td>{{ $attempts }}</td></tr>
        <tr><td><strong>Blocked until</strong></td><td>{{ $until->format('Y-m-d H:i T') }}</td></tr>
        @if($emails)<tr><td><strong>Email addresses tried</strong></td><td>{{ implode(', ', $emails) }}</td></tr>@endif
    </table>
    <p>You do not need to do anything. If this was you or a colleague, another admin can lift the block under Admin &gt; Security.</p>
</body>
</html>
