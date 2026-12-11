<?php

namespace App\Services\History;

use App\Http\Controllers\Admin\GhlController;
use App\Http\Controllers\Admin\RecaptchaController;
use App\Http\Controllers\Admin\SecurityController;
use App\Http\Controllers\Admin\SettingController;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The settings screens. The "record" is the screen name. Keys, tokens and secrets are only compared, never stored,
 * and are never restored.
 */
class SettingsResource extends Resource
{
    public string $type = 'settings';

    public string $area = 'Settings';

    public string $typeLabel = 'Settings';

    private const GROUPS = ['general' => 'Site settings', 'ghl' => 'GoHighLevel', 'recaptcha' => 'reCAPTCHA', 'sheets' => 'Google Sheets', 'security' => 'Security'];

    private const SECRETS = ['ghl_api_token', 'recaptcha_secret_key', 'sheet_webhook_url', 'sheet_secret', 'sec_abuse_key'];

    private const FILES = ['logo', 'favicon', 'default_social_image'];

    public static function keys(string $group): array
    {
        return match ($group) {
            'general' => array_merge(SettingController::TEXT, self::FILES),
            'ghl' => ['ghl_location_id', 'ghl_enabled', 'ghl_api_token'],
            'recaptcha' => ['recaptcha_site_key', 'recaptcha_enabled', 'recaptcha_secret_key'],
            'sheets' => ['sheet_enabled', 'sheet_webhook_url', 'sheet_secret'],
            'security' => ['sec_max_attempts', 'sec_window_minutes', 'sec_block_minutes', 'sec_alert_email', 'sec_trusted_ips', 'sec_login_path', 'sec_require_2fa', 'sec_abuse_check', 'sec_abuse_report', 'sec_abuse_threshold', 'sec_abuse_key'],
            default => [],
        };
    }

    public function find(?string $id): ?string
    {
        return isset(self::GROUPS[$id]) ? $id : null;
    }

    public function id(mixed $record): string
    {
        return $record;
    }

    public function title(mixed $record): string
    {
        return self::GROUPS[$record];
    }

    public function secrets(): array
    {
        return self::SECRETS;
    }

    public function fixed(): array
    {
        return self::SECRETS;
    }

    public function label(string $field): string
    {
        return [
            'ghl_api_token' => 'API token', 'ghl_location_id' => 'Location ID', 'ghl_enabled' => 'Send to GoHighLevel',
            'recaptcha_site_key' => 'Site key', 'recaptcha_secret_key' => 'Secret key', 'recaptcha_enabled' => 'Use reCAPTCHA',
            'sheet_enabled' => 'Send to Google Sheets', 'sheet_webhook_url' => 'Web app URL', 'sheet_secret' => 'Shared secret',
            'sec_abuse_key' => 'AbuseIPDB key', 'gtm_id' => 'Tag Manager ID',
        ][$field] ?? Str::headline(preg_replace('/^sec_/', '', $field));
    }

    public function snapshot(mixed $record): array
    {
        Cache::forget('settings.all');
        $values = [];
        foreach (self::keys($record) as $key) {
            $value = Setting::get($key);
            // Compare what a secret says, not its ciphertext (which differs every time it is encrypted).
            if ($value !== null && in_array($key, self::SECRETS, true)) {
                try {
                    $value = Crypt::decryptString(preg_replace('/^enc:/', '', $value));
                } catch (\Throwable) {
                    // an older plain value
                }
            }
            $values[$key] = $value === null ? null : (string) $value;
        }

        return $values;
    }

    public function usable(array &$version): array
    {
        return $this->checkImages($version, self::FILES);
    }

    public function restore(mixed $record, array $version, array $fields, array $input): void
    {
        $this->usable($version);
        $chosen = array_values(array_filter($fields, fn ($f) => array_key_exists($f, $version) && in_array($f, self::keys($record), true) && ! in_array($f, self::SECRETS, true)));
        $values = array_intersect_key($version, array_flip($chosen));
        $this->validate($record, $values, $input);

        foreach ($values as $key => $value) {
            Setting::put($key, $value === null ? null : (string) $value);
        }
        if ($record === 'ghl') {
            Cache::forget('ghl.field_ids.'.Setting::get('ghl_location_id'));
        }
    }

    /** The same rules as the screen's own save, for the values being put back. Empty values mean "use the default". */
    private function validate(string $group, array $values, array $input): void
    {
        $names = match ($group) {
            'ghl' => ['ghl_location_id' => 'location_id'],
            'recaptcha' => ['recaptcha_site_key' => 'site_key'],
            default => [],
        };
        $rules = match ($group) {
            'general' => SettingController::rules(),
            'ghl' => GhlController::rules(),
            'recaptcha' => RecaptchaController::rules(),
            'security' => SecurityController::rules(),
            default => [],
        };
        $data = [];
        foreach ($values as $key => $value) {
            if (filled($value)) {
                $data[$names[$key] ?? ($group === 'security' ? substr($key, 4) : $key)] = $value;
            }
        }
        $check = array_intersect_key($rules, $data);
        if ($group === 'security') {
            $data['current_password'] = $input['current_password'] ?? '';
            $check['current_password'] = $rules['current_password'];
            if (($data['require_2fa'] ?? null) === '1' && ! auth()->user()->hasTwoFactor()) {
                throw ValidationException::withMessages(['require_2fa' => 'Turn on two-factor for your own account first (My sign-in security).']);
            }
        }

        Validator::make($data, $check, ['current_password.*' => 'Enter your password to restore security settings.'])->validate();
    }
}
