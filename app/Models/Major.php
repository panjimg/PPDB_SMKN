<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Major extends Model
{
    protected $fillable = ['name', 'code', 'quota', 'description', 'learning_points', 'career_prospects', 'facilities', 'accent_color', 'photo_alt', 'is_active'];

    protected $casts = ['learning_points' => 'array', 'career_prospects' => 'array', 'facilities' => 'array', 'is_active' => 'boolean'];

    public function firstChoiceRegistrations()
    {
        return $this->hasMany(Registration::class, 'first_major_id');
    }

    public function secondChoiceRegistrations()
    {
        return $this->hasMany(Registration::class, 'second_major_id');
    }
}
