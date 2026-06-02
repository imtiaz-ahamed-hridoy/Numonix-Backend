<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserCookieSetting extends Model
{
    protected $fillable = [
        'user_id',
        'essential_cookies',
        'analytics_cookies',
    ];

    protected $casts = [
        'essential_cookies' => 'boolean',
        'analytics_cookies' => 'boolean',
    ];
}
