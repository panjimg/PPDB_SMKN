<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $published = DB::table('settings')->where('key', 'results_published')->value('value');
        if ($published === null) {
            $published = DB::table('settings')->where('key', 'is_announcement_published')->value('value') ?? '0';
        }
        $published = $published === '1';

        DB::table('settings')->updateOrInsert(
            ['key' => 'results_published'],
            ['value' => $published ? '1' : '0', 'created_at' => now(), 'updated_at' => now()]
        );

        $publishedAt = DB::table('settings')->where('key', 'results_published_at')->value('value');
        if ($publishedAt === null && $published) {
            $publishedAt = DB::table('announcements')
                ->where('is_published', true)
                ->whereNotNull('published_at')
                ->max('published_at') ?? now()->toDateTimeString();
        }
        DB::table('settings')->updateOrInsert(
            ['key' => 'results_published_at'],
            ['value' => $publishedAt, 'created_at' => now(), 'updated_at' => now()]
        );

        DB::table('settings')->where('key', 'is_announcement_published')->delete();
    }

    public function down(): void
    {
        $published = DB::table('settings')->where('key', 'results_published')->value('value') ?? '0';
        DB::table('settings')->updateOrInsert(
            ['key' => 'is_announcement_published'],
            ['value' => $published === '1' ? '1' : '0', 'created_at' => now(), 'updated_at' => now()]
        );

        DB::table('settings')->whereIn('key', ['results_published', 'results_published_at'])->delete();
    }
};
