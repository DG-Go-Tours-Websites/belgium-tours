<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoginFailure extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['ip', 'email', 'stage'];
}
