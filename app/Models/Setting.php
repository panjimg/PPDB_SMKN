<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function resultsPublished(): bool
    {
        return (string) (static::where('key', 'results_published')->value('value') ?? '0') === '1';
    }
}
