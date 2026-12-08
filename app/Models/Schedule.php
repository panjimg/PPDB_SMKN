<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    protected $fillable = ['title', 'kind', 'starts_at', 'ends_at', 'description', 'is_public'];
    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_public' => 'boolean'];
}
