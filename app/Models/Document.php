<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    protected $fillable = ['registration_id', 'type', 'path', 'original_name', 'mime_type', 'verification_status', 'review_note', 'reviewed_by', 'reviewed_at'];
    protected $casts = ['reviewed_at' => 'datetime'];
    public function registration() { return $this->belongsTo(Registration::class); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }
}
