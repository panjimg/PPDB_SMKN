<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistrationPath extends Model
{
    protected $fillable = ['name', 'code', 'description', 'weight', 'requires_document', 'is_active'];

    protected $casts = ['requires_document' => 'boolean', 'is_active' => 'boolean'];

    public function registrations()
    {
        return $this->hasMany(Registration::class);
    }
}
