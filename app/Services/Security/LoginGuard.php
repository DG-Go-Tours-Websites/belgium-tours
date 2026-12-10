<?php

namespace App\Services\Security;

use App\Mail\SecurityAlert;
use App\Models\IpBlock;
use App\Models\LoginFailure;
use App\Support\SecuritySettings;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Brute-force protection for the admin sign-in (password, two-factor code and passkey). It never touches the public
 * site or the enquiry forms.
 */
class LoginGuard
{
    public function __construct(private ThreatNetwork $network) {}

    /** Why this address may not use the sign-in screens, or null when it may. */
    public function blockReason(string $ip, bool $askNetwork = false): ?string
    {
        if (SecuritySettings::trusted($ip)) {
            return null;
        }
        if (IpBlock::active()->where('ip', $ip)->exists()) {
            return 'Too many failed sign-in attempts from your network. Try again later.';
        }
        if ($askNetwork && ($score = $this->network->score($ip)) !== null && $score >= SecuritySettings::networkThreshold()) {
            return 'Sign-in is not available from this network.';
        }

        return null;
    }

    /** Records one failed attempt and blocks the address when it reaches the limit. */
    public function failed(string $ip, ?string $email, string $stage): void
    {
        LoginFailure::create(['ip' => $ip, 'email' => $email ? mb_substr(mb_strtolower($email), 0, 190) : null, 'stage' => $stage]);
        LoginFailure::where('created_at', '<', now()->subDays(30))->delete();

        if (SecuritySettings::trusted($ip)) {
            return;
        }

        $recent = LoginFailure::where('ip', $ip)->where('created_at', '>=', now()->subMinutes(SecuritySettings::windowMinutes()));
        $count = (clone $recent)->count();
        if ($count < SecuritySettings::maxAttempts() || IpBlock::active()->where('ip', $ip)->exists()) {
            return;
        }

        $emails = (clone $recent)->whereNotNull('email')->distinct()->pluck('email')->take(5)->all();
        $block = IpBlock::firstOrNew(['ip' => $ip]);
        $block->fill([
            'reason' => "$count failed sign-in attempts",
            'attempts' => $count,
            'times_blocked' => $block->exists ? $block->times_blocked + 1 : 1,
            'blocked_until' => now()->addMinutes(SecuritySettings::blockMinutes()),
        ])->save();

        $this->alert($block, $emails);
        $this->network->report($ip, $count);
    }

    /** A successful sign-in forgets that person's earlier mistakes from this address. */
    public function succeeded(string $ip, string $email): void
    {
        LoginFailure::where('ip', $ip)->where('email', mb_strtolower($email))->delete();
    }

    public function unblock(string $ip): void
    {
        IpBlock::where('ip', $ip)->delete();
        LoginFailure::where('ip', $ip)->delete();
    }

    private function alert(IpBlock $block, array $emails): void
    {
        $to = SecuritySettings::alertEmails();
        if ($to === []) {
            Log::warning('Admin sign-in blocked for '.$block->ip.' but no alert email address is set.');

            return;
        }

        try {
            Mail::to($to)->send(new SecurityAlert($block->ip, $block->attempts, $block->blocked_until, $emails));
        } catch (\Throwable $e) {
            Log::error('Could not email the security alert for '.$block->ip.': '.$e->getMessage());
        }
    }
}
