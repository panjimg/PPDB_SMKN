<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ParentProfile extends Model
{
    protected $fillable = ['registration_id', 'guardian_name', 'guardian_relationship', 'guardian_phone', 'guardian_occupation'];
    public function registration() { return $this->belongsTo(Registration::class); }
}
