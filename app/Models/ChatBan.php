<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatBan extends Model
{
    protected $fillable = [
        'ip_address',
        'channel_slug',
        'reason',
        'expires_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}