<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailVerificationOtp extends Model
{
    protected $fillable = ['user_id', 'email', 'code_hash', 'expires_at', 'sent_at', 'attempts'];

    protected $casts = [
        'expires_at' => 'datetime',
        'sent_at' => 'datetime',
    ];
}
