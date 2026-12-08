<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('label');
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->string('nisn', 10)->nullable()->unique();
            $table->string('phone', 20)->nullable();
        });

        Schema::create('majors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 12)->unique();
            $table->unsignedSmallInteger('quota')->default(0);
            $table->text('description');
            $table->json('learning_points')->nullable();
            $table->json('career_prospects')->nullable();
            $table->json('facilities')->nullable();
            $table->string('accent_color', 24)->default('#527DA8');
            $table->string('photo_alt')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('registration_paths', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('code', 24)->unique();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('weight')->default(0);
            $table->boolean('requires_document')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('number', 24)->nullable()->unique();
            $table->foreignId('registration_path_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('first_major_id')->nullable()->constrained('majors')->nullOnDelete();
            $table->foreignId('second_major_id')->nullable()->constrained('majors')->nullOnDelete();
            $table->foreignId('assigned_major_id')->nullable()->constrained('majors')->nullOnDelete();
            $table->string('status', 32)->default('draft')->index();
            $table->json('revision_fields')->nullable();
            $table->decimal('score', 6, 2)->nullable()->index();
            $table->unsignedSmallInteger('ranking')->nullable();
            $table->timestamp('submitted_at')->nullable()->index();
            $table->timestamp('reenrollment_completed_at')->nullable();
            $table->timestamps();
            $table->index(['first_major_id', 'status']);
        });

        Schema::create('student_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('nik', 16)->nullable()->index();
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('gender', 16)->nullable();
            $table->string('religion', 32)->nullable();
            $table->text('address')->nullable();
            $table->string('origin_school')->nullable();
            $table->decimal('average_score', 5, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('parent_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('guardian_name')->nullable();
            $table->string('guardian_relationship', 32)->nullable();
            $table->string('guardian_phone', 20)->nullable();
            $table->string('guardian_occupation')->nullable();
            $table->timestamps();
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40);
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->string('mime_type', 80);
            $table->string('verification_status', 24)->default('pending')->index();
            $table->text('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['registration_id', 'type']);
        });

        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('kind', 32)->index();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_public')->default(true);
            $table->timestamps();
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body');
            $table->boolean('is_published')->default(false)->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('registration_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 80)->index();
            $table->json('details')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('schedules');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('parent_profiles');
        Schema::dropIfExists('student_profiles');
        Schema::dropIfExists('registrations');
        Schema::dropIfExists('registration_paths');
        Schema::dropIfExists('majors');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
            $table->dropUnique(['nisn']);
            $table->dropColumn(['nisn', 'phone']);
        });
        Schema::dropIfExists('roles');
    }
};
