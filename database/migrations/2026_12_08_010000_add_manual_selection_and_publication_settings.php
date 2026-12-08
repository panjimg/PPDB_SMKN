<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambahkan kolom selection_status dan index-nya terlebih dahulu
        Schema::table('registrations', function (Blueprint $table) {
            $table->string('selection_status', 24)->nullable()->after('status')->index();
        });

        // 2. Baru tambahkan selection_note setelah selection_status dipastikan ada
        Schema::table('registrations', function (Blueprint $table) {
            $table->text('selection_note')->nullable()->after('selection_status');
        });

        DB::table('registrations')
            ->whereIn('status', ['accepted', 'rejected'])
            ->update(['selection_status' => DB::raw('status')]);

        DB::table('registrations')
            ->whereIn('status', ['accepted', 'rejected'])
            ->update(['status' => 'verified']);

        DB::table('registrations')
            ->where('status', 'reenrolled')
            ->update(['selection_status' => 'accepted']);

        $published = DB::table('announcements')->where('is_published', true)->exists();
        DB::table('settings')->updateOrInsert(
            ['key' => 'is_announcement_published'],
            ['value' => $published ? '1' : '0', 'created_at' => now(), 'updated_at' => now()]
        );
    }

    public function down(): void
    {
        DB::table('registrations')
            ->where('status', 'verified')
            ->whereIn('selection_status', ['accepted', 'rejected'])
            ->update(['status' => DB::raw('selection_status')]);

        DB::table('settings')->where('key', 'is_announcement_published')->delete();

        Schema::table('registrations', function (Blueprint $table) {
            $table->dropIndex(['selection_status']);
            $table->dropColumn(['selection_status', 'selection_note']);
        });
    }
};