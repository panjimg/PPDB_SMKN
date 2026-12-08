<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Registration extends Model
{
    public const STATUSES = [
        'draft' => 'Draft',
        'submitted' => 'Menunggu verifikasi',
        'revision' => 'Perlu perbaikan',
        'verified' => 'Terverifikasi',
        'reenrolled' => 'Daftar ulang selesai',
    ];

    public const SELECTION_STATUSES = [
        'pending' => 'Menunggu Seleksi',
        'accepted' => 'Diterima',
        'rejected' => 'Tidak Diterima',
        'waitlisted' => 'Cadangan',
    ];

    public const RE_REGISTRATION_STATUSES = [
        'pending' => 'Belum daftar ulang',
        'submitted' => 'Menunggu verifikasi daftar ulang',
        'verified' => 'Daftar ulang terverifikasi',
        'rejected' => 'Perlu perbaikan daftar ulang',
    ];

    protected $fillable = ['user_id', 'number', 'registration_path_id', 'first_major_id', 'second_major_id', 'assigned_major_id', 'status', 'selection_status', 'selection_note', 're_registration_status', 're_registration_note', 're_registered_at', 'revision_fields', 'score', 'ranking', 'submitted_at', 'reenrollment_completed_at'];

    protected $casts = ['submitted_at' => 'datetime', 'reenrollment_completed_at' => 'datetime', 're_registered_at' => 'datetime', 'score' => 'decimal:2', 'revision_fields' => 'array'];

    public function user() { return $this->belongsTo(User::class); }
    public function path() { return $this->belongsTo(RegistrationPath::class, 'registration_path_id'); }
    public function firstMajor() { return $this->belongsTo(Major::class, 'first_major_id'); }
    public function secondMajor() { return $this->belongsTo(Major::class, 'second_major_id'); }
    public function assignedMajor() { return $this->belongsTo(Major::class, 'assigned_major_id'); }
    public function studentProfile() { return $this->hasOne(StudentProfile::class); }
    public function parentProfile() { return $this->hasOne(ParentProfile::class); }
    public function documents() { return $this->hasMany(Document::class); }
    public function activityLogs() { return $this->hasMany(ActivityLog::class); }
}
