<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\History\History;
use App\Mail\SecurityAlert;
use App\Models\IpBlock;
use App\Models\LoginFailure;
use App\Models\Setting;
use App\Services\Security\LoginGuard;
use App\Services\Security\ThreatNetwork;
use App\Support\SecuritySettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\IpUtils;

/** Admin > Security: brute-force limits, alert address, custom login URL, required two-factor and the threat network. */
class SecurityController extends Controller
{
    public function edit(Request $request)
    {
        $key = SecuritySettings::networkKey();

        return view('admin.security', [
            'yourIp' => $request->ip(),
            'keyHint' => $key ? '••••••••'.substr($key, -4) : null,
            'alertTo' => SecuritySettings::alertEmails(),
            'blocks' => IpBlock::active()->latest('updated_at')->get(),
            'failures' => LoginFailure::latest('id')->limit(15)->get(),
            'mailIsLog' => in_array(config('mail.default'), ['log', 'array'], true),
        ]);
    }

    public static function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password'],
            'max_attempts' => ['required', 'integer', 'min:3', 'max:20'],
            'window_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'block_minutes' => ['required', 'integer', 'min:5', 'max:43200'],
            'alert_email' => ['nullable', 'string', 'max:500', function ($attr, $value, $fail) {
                foreach (array_filter(array_map('trim', explode(',', $value))) as $email) {
                    filter_var($email, FILTER_VALIDATE_EMAIL) || $fail("\"$email\" is not an email address.");
                }
            }],
            'trusted_ips' => ['nullable', 'string', 'max:1000', function ($attr, $value, $fail) {
                foreach (array_filter(preg_split('/[\s,]+/', $value)) as $entry) {
                    [$ip, $bits] = array_pad(explode('/', $entry, 2), 2, null);
                    $ok = filter_var($ip, FILTER_VALIDATE_IP) !== false
                        && ($bits === null || (ctype_digit($bits) && $bits >= 8 && $bits <= (str_contains($ip, ':') ? 128 : 32)));
                    $ok || $fail("\"$entry\" is not an IP address or range.");
                }
            }],
            'login_path' => ['nullable', 'string', 'regex:/^[a-z0-9][a-z0-9-]{3,39}$/', function ($attr, $value, $fail) {
                $taken = collect(Route::getRoutes()->getRoutes())->map(fn ($r) => explode('/', $r->uri())[0])->all();
                if (in_array($value, $taken, true) || in_array($value, ['wp-admin', 'wp-login'], true) || file_exists(public_path($value))) {
                    $fail('That address is already used by the website. Choose another.');
                }
            }],
            'abuse_key' => ['nullable', 'string', 'max:200'],
            'abuse_threshold' => ['required', 'integer', 'min:25', 'max:100'],
        ];
    }

    public function update(Request $request)
    {
        $data = $request->validate(self::rules(), [
            'current_password.required' => 'Enter your password to save security settings.',
            'current_password.current_password' => 'That password is not correct.',
            'login_path.regex' => 'The login address needs 4 to 40 characters: lowercase letters, numbers and dashes.',
        ]);

        // Never let the person saving demand two-factor from themselves without having it.
        if ($request->boolean('require_2fa') && ! $request->user()->hasTwoFactor()) {
            return back()->withInput()->withErrors(['require_2fa' => 'Turn on two-factor for your own account first (My sign-in security).']);
        }

        app(History::class)->track('settings', 'security', fn () => $this->persist($request, $data));

        $message = 'Security settings saved.';
        if (SecuritySettings::loginPath()) {
            $message .= ' Your login page is now '.SecuritySettings::loginUrl().' . Bookmark it: /admin/login no longer works.';
        }
        if (! empty($data['trusted_ips']) && ! IpUtils::checkIp((string) $request->ip(), SecuritySettings::trustedIps())) {
            $message .= ' Note: your own address ('.$request->ip().') is not on the trusted list.';
        }

        return back()->with('status', $message);
    }

    private function persist(Request $request, array $data): void
    {
        foreach (['max_attempts', 'window_minutes', 'block_minutes', 'abuse_threshold'] as $field) {
            Setting::put('sec_'.$field, (string) $data[$field]);
        }
        Setting::put('sec_alert_email', $data['alert_email'] ?? null);
        Setting::put('sec_trusted_ips', $data['trusted_ips'] ?? null);
        Setting::put('sec_login_path', $data['login_path'] ?? null);
        Setting::put('sec_require_2fa', $request->boolean('require_2fa') ? '1' : '0');
        Setting::put('sec_abuse_check', $request->boolean('abuse_check') ? '1' : '0');
        Setting::put('sec_abuse_report', $request->boolean('abuse_report') ? '1' : '0');
        if ($request->boolean('abuse_key_remove')) {
            Setting::put('sec_abuse_key', null);
        } elseif (filled($data['abuse_key'] ?? null)) {
            Setting::put('sec_abuse_key', Crypt::encryptString(preg_replace('/\s+/', '', $data['abuse_key'])));
        }
    }

    public function testAlert(Request $request)
    {
        $to = SecuritySettings::alertEmails();
        if ($to === []) {
            return back()->withErrors(['alert' => 'Add an alert email address and save first.']);
        }
        try {
            Mail::to($to)->send(new SecurityAlert((string) $request->ip(), 0, now(), ['this is only a test']));
        } catch (\Throwable $e) {
            return back()->withErrors(['alert' => 'The email could not be sent: '.mb_substr($e->getMessage(), 0, 160)]);
        }

        return back()->with('status', 'Test alert sent to '.implode(', ', $to).'.');
    }

    public function testNetwork(Request $request, ThreatNetwork $network)
    {
        $key = SecuritySettings::networkKey();
        if (! $key) {
            return back()->withErrors(['network' => 'Add and save an AbuseIPDB API key first.']);
        }
        // A documentation address stands in, so that nobody's real address is sent by a test.
        $result = $network->ask('192.0.2.1', $key);

        return $result['error']
            ? back()->withErrors(['network' => $result['error']])
            : back()->with('status', 'AbuseIPDB accepted the key.');
    }

    public function unblock(IpBlock $block, LoginGuard $guard)
    {
        $guard->unblock($block->ip);
        app(History::class)->event('Settings', 'Unblocked IP address '.$block->ip);

        return back()->with('status', $block->ip.' is unblocked.');
    }
}
