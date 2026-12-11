<?php

namespace App\Models;

use App\Models\Concerns\Trashable;
use Illuminate\Database\Eloquent\Model;

class Media extends Model
{
    use Trashable;

    protected $table = 'media';

    protected $fillable = ['path', 'alt', 'width', 'height', 'variants'];

    protected function casts(): array
    {
        return ['variants' => 'array'];
    }
}
