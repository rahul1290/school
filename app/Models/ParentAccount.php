<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class ParentAccount extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'mobile',
        'pin_hash',
        'parent_name',
        'device_name',
        'last_login_at',
        'is_active',
    ];

    protected $hidden = [
        'pin_hash',
    ];

    protected $casts = [
        'last_login_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function hasPin(): bool
    {
        return ! empty($this->pin_hash);
    }
}
