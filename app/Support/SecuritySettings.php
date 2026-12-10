<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\HttpFoundation\IpUtils;

/** Everything on Admin > Security, with its default. Stored in the settings table. */
class SecuritySettings
{
    public static function maxAttempts(): int
    {
        return max(3, (int) Setting::get('sec_max_attempts', 5));
    }

    public static function windowMinutes(): int
    {
        return max(1, (int) Setting::get('sec_window_minutes', 15));
    }

    public static function blockMinutes(): int
    {
        return max(1, (int) Setting::get('sec_block_minutes', 60));
    }

    /** Where alerts go: the address set on the Security screen, otherwise the inquiry notification addresses. */
    public static function alertEmails(): array
    {
        $raw = Setting::get('sec_alert_email') ?: Setting::get('notification_emails', '');

        return array_values(array_filter(array_map('trim', explode(',', (string) $raw)), fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));
    }

    /** Addresses that are never blocked (single IPs or CIDR ranges). */
    public static function trustedIps(): array
    {
        return array_values(array_filter(preg_split('/[\s,]+/', (string) Setting::get('sec_trusted_ips', ''))));
    }

    public static function trusted(string $ip): bool
    {
        $list = self::trustedIps();

        return $list !== [] && IpUtils::checkIp($ip, $list);
    }

    /** The secret sign-in address, or null for the standard /admin/login. */
    public static function loginPath(): ?string
    {
        return Setting::get('sec_login_path') ?: null;
    }

    public static function loginUrl(string $suffix = ''): string
    {
        return url((self::loginPath() ?? 'admin/login').$suffix);
    }

    public static function requireTwoFactor(): bool
    {
        return Setting::get('sec_require_2fa') === '1';
    }

    public static function networkKey(): ?string
    {
        $stored = Setting::get('sec_abuse_key');
        if (! $stored) {
            return null;
        }

        try {
            return Crypt::decryptString($stored);
        } catch (\Throwable) {
            return null; // APP_KEY changed: the key has to be pasted again
        }
    }

    public static function networkCheck(): bool
    {
        return Setting::get('sec_abuse_check') === '1' && self::networkKey() !== null;
    }

    public static function networkReport(): bool
    {
        return Setting::get('sec_abuse_report') === '1' && self::networkKey() !== null;
    }

    public static function networkThreshold(): int
    {
        return min(100, max(25, (int) Setting::get('sec_abuse_threshold', 75)));
    }
}
