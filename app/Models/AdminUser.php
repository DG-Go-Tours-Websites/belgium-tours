<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

class AdminUser extends Authenticatable
{
    protected $fillable = ['name', 'email', 'password', 'role'];

    public const ROLES = ['admin' => 'Admin', 'editor' => 'Editor'];

    protected $attributes = ['role' => 'admin'];

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function passkeys(): HasMany
    {
        return $this->hasMany(Passkey::class);
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null;
    }

    /** Eight one-time codes. Only their hashes are kept, so they can be shown this once and never again. */
    public function newRecoveryCodes(): array
    {
        $codes = array_map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)), range(1, 8));
        $this->two_factor_recovery_codes = array_map(fn ($c) => hash('sha256', $c), $codes);
        $this->save();

        return $codes;
    }

    public function useRecoveryCode(string $code): bool
    {
        $hash = hash('sha256', Str::lower(trim($code)));
        $left = $this->two_factor_recovery_codes ?? [];
        if (! in_array($hash, $left, true)) {
            return false;
        }
        $this->two_factor_recovery_codes = array_values(array_diff($left, [$hash]));
        $this->save();

        return true;
    }

    public function clearTwoFactor(): void
    {
        $this->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
        ])->save();
    }
}
