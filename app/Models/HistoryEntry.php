<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One line of the admin history. Written by App\Services\History\History only; it can never be edited or deleted. */
class HistoryEntry extends Model
{
    public const UPDATED_AT = null;

    public const ACTIONS = ['created' => 'Added', 'updated' => 'Changed', 'deleted' => 'Deleted', 'restored' => 'Restored', 'purged' => 'Deleted permanently', 'login' => 'Logged in'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['before' => 'array', 'after' => 'array', 'changed' => 'array', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('History entries cannot be edited.'));
        static::deleting(fn () => throw new \LogicException('History entries cannot be deleted.'));
    }
}
