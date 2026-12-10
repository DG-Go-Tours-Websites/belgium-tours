<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IpBlock extends Model
{
    protected $fillable = ['ip', 'reason', 'attempts', 'times_blocked', 'blocked_until'];

    protected function casts(): array
    {
        return ['blocked_until' => 'datetime'];
    }

    public function scopeActive($query)
    {
        return $query->where('blocked_until', '>', now());
    }
}
