<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentProfile extends Model
{
    protected $fillable = ['registration_id', 'nik', 'birth_place', 'birth_date', 'gender', 'religion', 'address', 'origin_school', 'average_score'];
    protected $casts = ['birth_date' => 'date'];
    public function registration() { return $this->belongsTo(Registration::class); }
}
