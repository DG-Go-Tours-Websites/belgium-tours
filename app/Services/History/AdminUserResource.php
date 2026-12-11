<?php

namespace App\Services\History;

use App\Models\AdminUser;

/** Accounts and sign-in security: logged, never restored. Passwords and two-factor secrets are never stored. */
class AdminUserResource extends Resource
{
    public string $type = 'admin_user';

    public string $area = 'Admin users';

    public string $typeLabel = 'Admin user';

    public bool $restorable = false;

    public function find(?string $id): ?AdminUser
    {
        return $id === null ? null : AdminUser::find($id);
    }

    public function id(mixed $record): string
    {
        return (string) $record->id;
    }

    public function title(mixed $record): string
    {
        return $record->name;
    }

    public function secrets(): array
    {
        return ['password', 'authenticator_secret', 'recovery_codes'];
    }

    public function label(string $field): string
    {
        return ['two_factor' => 'Two-factor sign-in', 'authenticator_secret' => 'Authenticator secret'][$field] ?? parent::label($field);
    }

    public function snapshot(mixed $record): array
    {
        $raw = $record->getAttributes();

        return [
            'name' => $record->name, 'email' => $record->email, 'role' => $record->role,
            'password' => $raw['password'] ?? null,
            'two_factor' => $record->hasTwoFactor() ? 'On' : 'Off',
            'authenticator_secret' => $raw['two_factor_secret'] ?? null,
            'recovery_codes' => $record->two_factor_recovery_codes ? json_encode($record->two_factor_recovery_codes) : null,
            'passkeys' => $record->passkeys()->orderBy('id')->pluck('name')->all(),
        ];
    }
}
