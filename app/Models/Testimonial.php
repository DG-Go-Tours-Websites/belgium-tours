<?php

namespace App\Models;

use App\Models\Concerns\Trashable;
use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    use Trashable;

    protected $fillable = ['name', 'location', 'quote', 'photo', 'photo_alt', 'is_placeholder', 'sort', 'active'];

    protected function casts(): array
    {
        return ['is_placeholder' => 'boolean', 'active' => 'boolean'];
    }

    public function scopeActive($q)
    {
        return $q->where('active', true)->orderBy('sort');
    }
}
