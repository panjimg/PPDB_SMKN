<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;

class RegistrationNumberService
{
    public function next(): string
    {
        return DB::transaction(function () {
            $year = Setting::firstOrCreate(['key' => 'academic_year'], ['value' => '2027'])->value;
            DB::table('settings')->insertOrIgnore([
                'key' => 'registration_counter',
                'value' => '0',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $counter = Setting::where('key', 'registration_counter')->lockForUpdate()->firstOrFail();

            $next = (int) $counter->value + 1;
            $counter->update(['value' => (string) $next]);

            return sprintf('SMK8-%s-%04d', $year, $next);
        });
    }
}
