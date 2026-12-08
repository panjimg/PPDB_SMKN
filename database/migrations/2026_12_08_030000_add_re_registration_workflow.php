<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambahkan re_registration_status dan index-nya terlebih dahulu
        Schema::table('registrations', function (Blueprint $table) {
            $table->string('re_registration_status', 24)->nullable()->after('selection_note')->index();
        });

        // 2. Tambahkan re_registration_note setelah re_registration_status
        Schema::table('registrations', function (Blueprint $table) {
            $table->text('re_registration_note')->nullable()->after('re_registration_status');
        });

        // 3. Tambahkan re_registered_at setelah re_registration_note
        Schema::table('registrations', function (Blueprint $table) {
            $table->timestamp('re_registered_at')->nullable()->after('re_registration_note');
        });

        DB::table('registrations')
            ->where('selection_status', 'accepted')
            ->update(['re_registration_status' => 'pending']);

        DB::table('registrations')
            ->where('status', 'reenrolled')
            ->update([
                'status' => 'verified',
                're_registration_status' => 'verified',
                're_registered_at' => DB::raw('reenrollment_completed_at'),
            ]);

        $reenrollmentSchedule = DB::table('schedules')->where('kind', 'reenrollment')->first();
        foreach ([
            're_registration_start' => $reenrollmentSchedule?->starts_at ? substr($reenrollmentSchedule->starts_at, 0, 10) : null,
            're_registration_end' => $reenrollmentSchedule?->ends_at ? substr($reenrollmentSchedule->ends_at, 0, 10) : null,
            'school_start_date' => null,
            'school_start_notes' => null,
        ] as $key => $value) {
            if (! DB::table('settings')->where('key', $key)->exists()) {
                DB::table('settings')->insert([
                    'key' => $key,
                    'value' => $value,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropIndex(['re_registration_status']);
            $table->dropColumn(['re_registration_status', 're_registration_note', 're_registered_at']);
        });

        DB::table('settings')->whereIn('key', [
            're_registration_start',
            're_registration_end',
            'school_start_date',
            'school_start_notes',
        ])->delete();
    }
};