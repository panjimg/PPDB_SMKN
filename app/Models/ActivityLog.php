<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $fillable = ['user_id', 'registration_id', 'action', 'details', 'ip_address'];
    protected $casts = ['details' => 'array'];
    public function user() { return $this->belongsTo(User::class); }
    public function registration() { return $this->belongsTo(Registration::class); }
}
