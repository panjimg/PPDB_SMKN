<?php

namespace Database\Seeders;

use App\Models\Major;
use App\Models\ParentProfile;
use App\Models\Registration;
use App\Models\RegistrationPath;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Setting;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $roles = collect([
            ['name' => 'student', 'label' => 'Calon siswa'],
            ['name' => 'committee', 'label' => 'Panitia'],
            ['name' => 'admin', 'label' => 'Admin'],
        ])->mapWithKeys(fn ($role) => [$role['name'] => Role::updateOrCreate(['name' => $role['name']], $role)]);

        $majors = [
            ['name' => 'Teknik Komputer dan Jaringan', 'code' => 'TKJ', 'description' => 'Belajar merancang, memasang, dan merawat jaringan komputer.', 'learning_points' => ['Merakit dan mengonfigurasi jaringan kantor', 'Mengelola server dan layanan jaringan', 'Mendiagnosis gangguan koneksi'], 'career_prospects' => ['Teknisi jaringan', 'Administrator sistem', 'Dukungan teknis'], 'facilities' => ['Perangkat komputer dan jaringan untuk praktik'], 'accent_color' => '#4C94C7', 'photo_alt' => 'siswa mengonfigurasi jaringan komputer'],
            ['name' => 'Akuntansi dan Keuangan Lembaga', 'code' => 'AKL', 'description' => 'Mempelajari pencatatan transaksi dan pengelolaan laporan keuangan.', 'learning_points' => ['Mencatat transaksi usaha', 'Menyusun laporan keuangan', 'Menggunakan aplikasi pengolah angka'], 'career_prospects' => ['Staf akuntansi', 'Staf administrasi keuangan', 'Kasir'], 'facilities' => ['Komputer praktik akuntansi'], 'accent_color' => '#285B42', 'photo_alt' => 'siswa menyusun laporan keuangan'],
            ['name' => 'Teknik Grafika', 'code' => 'TG', 'description' => 'Mengenal proses produksi grafika dari persiapan desain hingga hasil cetak.', 'learning_points' => ['Menyiapkan berkas untuk cetak', 'Mengoperasikan proses produksi grafika', 'Memeriksa mutu hasil cetak'], 'career_prospects' => ['Operator grafika', 'Pekerja pra-cetak', 'Pemeriksa mutu cetak'], 'facilities' => ['Perangkat kerja desain dan produksi grafika'], 'accent_color' => '#A92C72', 'photo_alt' => 'siswa menyiapkan hasil kerja grafika'],
            ['name' => 'Desain Gambar Mesin', 'code' => 'DGM', 'description' => 'Belajar membaca dan membuat gambar teknik sebagai dasar perancangan komponen mesin.', 'learning_points' => ['Membaca gambar teknik', 'Membuat gambar kerja komponen', 'Menggunakan perangkat lunak CAD'], 'career_prospects' => ['Juru gambar teknik', 'Drafter mekanik', 'Asisten desain produk'], 'facilities' => ['Komputer dan perangkat lunak gambar teknik'], 'accent_color' => '#697783', 'photo_alt' => 'siswa menggambar rancangan komponen mesin'],
            ['name' => 'Animasi', 'code' => 'ANM', 'description' => 'Mempelajari pembuatan karya animasi melalui tahapan ide, gambar, gerak, dan penyuntingan.', 'learning_points' => ['Membuat storyboard', 'Mendesain karakter dan latar', 'Menyusun gerak dan hasil akhir animasi'], 'career_prospects' => ['Animator pemula', 'Ilustrator digital', 'Editor video'], 'facilities' => ['Komputer untuk produksi karya digital'], 'accent_color' => '#9A7410', 'photo_alt' => 'siswa membuat karya animasi digital'],
            ['name' => 'Layanan Perbankan Syariah', 'code' => 'LPS', 'description' => 'Mengenal layanan nasabah dan administrasi transaksi pada lembaga keuangan syariah.', 'learning_points' => ['Memahami produk dan akad syariah', 'Melayani kebutuhan nasabah', 'Mengelola administrasi transaksi'], 'career_prospects' => ['Staf layanan nasabah', 'Staf administrasi keuangan', 'Staf operasional lembaga keuangan'], 'facilities' => ['Perangkat simulasi layanan dan administrasi'], 'accent_color' => '#66712E', 'photo_alt' => 'siswa berlatih layanan perbankan'],
        ];
        foreach ($majors as $major) {
            Major::updateOrCreate(['code' => $major['code']], $major + ['quota' => 0, 'is_active' => true]);
        }

        foreach ([
            ['name' => 'Domisili', 'code' => 'domisili', 'description' => 'Seleksi berdasarkan ketentuan domisili yang berlaku.', 'weight' => 0, 'requires_document' => false],
            ['name' => 'Afirmasi', 'code' => 'afirmasi', 'description' => 'Jalur afirmasi; siapkan kartu atau dokumen pendukung yang ditetapkan.', 'weight' => 0, 'requires_document' => true],
            ['name' => 'Prestasi', 'code' => 'prestasi', 'description' => 'Jalur prestasi; siapkan sertifikat atau bukti prestasi.', 'weight' => 0, 'requires_document' => true],
            ['name' => 'Perpindahan tugas orang tua', 'code' => 'perpindahan_tugas', 'description' => 'Jalur perpindahan tugas; siapkan surat tugas orang tua.', 'weight' => 0, 'requires_document' => true],
        ] as $path) {
            RegistrationPath::updateOrCreate(['code' => $path['code']], $path + ['is_active' => true]);
        }

        foreach ([
            'school_address' => '[ISI DATA]',
            'school_phone' => '[ISI DATA]',
            'academic_year' => '2027',
            'registration_counter' => '2',
            'score_weight' => '1',
            'path_weight' => '0',
        ] as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Setting::firstOrCreate(['key' => 'results_published'], ['value' => '0']);
        Setting::firstOrCreate(['key' => 'results_published_at'], ['value' => null]);
        Setting::firstOrCreate(['key' => 're_registration_start'], ['value' => null]);
        Setting::firstOrCreate(['key' => 're_registration_end'], ['value' => null]);
        Setting::firstOrCreate(['key' => 'school_start_date'], ['value' => null]);
        Setting::firstOrCreate(['key' => 'school_start_notes'], ['value' => null]);

        foreach ([
            ['title' => 'Pendaftaran PPDB', 'kind' => 'registration'],
            ['title' => 'Verifikasi berkas', 'kind' => 'verification'],
            ['title' => 'Pengumuman hasil', 'kind' => 'announcement'],
            ['title' => 'Batas daftar ulang', 'kind' => 'reenrollment'],
        ] as $schedule) {
            Schedule::firstOrCreate(['kind' => $schedule['kind']], $schedule + ['starts_at' => null, 'ends_at' => null, 'description' => 'Atur tanggal melalui panel admin.', 'is_public' => true]);
        }

        $admin = User::updateOrCreate(['email' => 'admin@admin.com'], [
            'name' => 'Admin PPDB',
            'role_id' => $roles['admin']->id,
            'password' => Hash::make('admin123'),
            'email_verified_at' => now(),
        ]);
        User::updateOrCreate(['email' => 'panitia@panitia.com'], [
            'name' => 'Panitia PPDB',
            'role_id' => $roles['committee']->id,
            'password' => Hash::make('admin123'),
            'email_verified_at' => now(),
        ]);

        foreach ([
            ['name' => 'Alya Putri', 'email' => 'alya.demo@example.test', 'nisn' => '0071234501', 'status' => 'submitted', 'major' => 'TKJ', 'average' => 84.50],
            ['name' => 'Raka Pratama', 'email' => 'raka.demo@example.test', 'nisn' => '0071234502', 'status' => 'verified', 'major' => 'AKL', 'average' => 88.25],
            ['name' => 'Nadia Rahma', 'email' => 'nadia.demo@example.test', 'nisn' => '0071234503', 'status' => 'draft', 'major' => 'ANM', 'average' => 80.00],
        ] as $index => $candidate) {
            $user = User::updateOrCreate(['email' => $candidate['email']], [
                'name' => $candidate['name'], 'nisn' => $candidate['nisn'], 'phone' => '08120000000'.($index + 1),
                'role_id' => $roles['student']->id, 'password' => Hash::make('Demo1234!'), 'email_verified_at' => now(),
            ]);
            $major = Major::where('code', $candidate['major'])->firstOrFail();
            $path = RegistrationPath::where('code', 'domisili')->firstOrFail();
            $registration = Registration::updateOrCreate(['user_id' => $user->id], [
                'number' => $index < 2 ? sprintf('SMK8-2027-%04d', $index + 1) : null,
                'registration_path_id' => $path->id,
                'first_major_id' => $major->id,
                'second_major_id' => Major::where('id', '!=', $major->id)->value('id'),
                'status' => $candidate['status'],
                'score' => $candidate['average'],
                'submitted_at' => $candidate['status'] === 'draft' ? null : now()->subDays($index + 1),
            ]);
            StudentProfile::updateOrCreate(['registration_id' => $registration->id], [
                'nik' => '320000000000000'.($index + 1), 'birth_place' => 'Bekasi', 'birth_date' => '2010-03-0'.($index + 1),
                'gender' => $index === 1 ? 'Laki-laki' : 'Perempuan', 'religion' => 'Islam',
                'address' => '[Data contoh]', 'origin_school' => '[Data contoh]', 'average_score' => $candidate['average'],
            ]);
            ParentProfile::updateOrCreate(['registration_id' => $registration->id], [
                'guardian_name' => '[Data contoh]', 'guardian_relationship' => 'Orang tua', 'guardian_phone' => '081200000099',
            ]);
        }
    }
}
