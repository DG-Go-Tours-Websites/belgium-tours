<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// The way back in when the admin sign-in locks you out. Needs server (SSH) access.
Artisan::command('admin:security {action : status, reset-login, unblock, disable-2fa or optional-2fa} {value? : IP address, "all", or an admin email}', function (string $action, ?string $value = null) {
    $guard = app(\App\Services\Security\LoginGuard::class);

    if ($action === 'status') {
        $this->line('Login page: '.\App\Support\SecuritySettings::loginUrl());
        $this->line('Two-factor required: '.(\App\Support\SecuritySettings::requireTwoFactor() ? 'yes' : 'no'));
        foreach (\App\Models\IpBlock::active()->get() as $block) {
            $this->line("Blocked: {$block->ip} until {$block->blocked_until}");
        }
    } elseif ($action === 'reset-login') {
        \App\Models\Setting::put('sec_login_path', null);
        $this->info('The login page is back at '.\App\Support\SecuritySettings::loginUrl());
    } elseif ($action === 'unblock' && $value) {
        $value === 'all'
            ? \App\Models\IpBlock::pluck('ip')->each(fn ($ip) => $guard->unblock($ip))
            : $guard->unblock($value);
        $this->info('Unblocked.');
    } elseif ($action === 'disable-2fa' && $value && ($user = \App\Models\AdminUser::where('email', $value)->first())) {
        $user->clearTwoFactor();
        $user->passkeys()->delete();
        $this->info("Two-factor and passkeys removed for {$user->email}.");
    } elseif ($action === 'optional-2fa') {
        \App\Models\Setting::put('sec_require_2fa', '0');
        $this->info('Two-factor is now optional.');
    } else {
        $this->error('Use: status | reset-login | unblock <ip|all> | disable-2fa <email> | optional-2fa');

        return 1;
    }

    return 0;
})->purpose('Recover access to the admin sign-in');
