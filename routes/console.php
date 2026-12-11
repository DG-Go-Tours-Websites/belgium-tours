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
        app(\App\Services\History\History::class)->track('settings', 'security', fn () => \App\Models\Setting::put('sec_login_path', null));
        $this->info('The login page is back at '.\App\Support\SecuritySettings::loginUrl());
    } elseif ($action === 'unblock' && $value) {
        $value === 'all'
            ? \App\Models\IpBlock::pluck('ip')->each(fn ($ip) => $guard->unblock($ip))
            : $guard->unblock($value);
        $this->info('Unblocked.');
    } elseif ($action === 'disable-2fa' && $value && ($user = \App\Models\AdminUser::where('email', $value)->first())) {
        app(\App\Services\History\History::class)->track('admin_user', $user, function () use ($user) {
            $user->clearTwoFactor();
            $user->passkeys()->delete();
        });
        $this->info("Two-factor and passkeys removed for {$user->email}.");
    } elseif ($action === 'optional-2fa') {
        app(\App\Services\History\History::class)->track('settings', 'security', fn () => \App\Models\Setting::put('sec_require_2fa', '0'));
        $this->info('Two-factor is now optional.');
    } else {
        $this->error('Use: status | reset-login | unblock <ip|all> | disable-2fa <email> | optional-2fa');

        return 1;
    }

    return 0;
})->purpose('Recover access to the admin sign-in');

// Trash is emptied of anything older than 60 days. Needs the scheduler cron (docs/reference/DEPLOYMENT.md).
Artisan::command('history:purge-trash', function () {
    $count = app(\App\Services\History\Trash::class)->purgeExpired();
    $this->info("Permanently deleted $count item(s) that were in Trash for more than ".\App\Services\History\Trash::KEEP_DAYS.' days.');
})->purpose('Permanently delete items that have been in Trash for more than 60 days');

\Illuminate\Support\Facades\Schedule::command('history:purge-trash')->dailyAt('03:15');
