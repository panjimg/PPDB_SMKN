<?php

use App\Http\Controllers\PublicController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'index'])->name('home');
Route::get('/hasil', [PublicController::class, 'resultSearch'])->name('results.form');
Route::post('/hasil', [PublicController::class, 'results'])->middleware('throttle:10,1')->name('results.search');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', function () {
        return auth()->user()->hasRole('admin', 'committee')
            ? redirect()->route('staff.dashboard')
            : redirect()->route('student.dashboard');
    })->name('dashboard');

    Route::middleware('role:student')->prefix('siswa')->name('student.')->group(function () {
        Route::get('/dashboard', [RegistrationController::class, 'dashboard'])->name('dashboard');
        Route::get('/formulir', [RegistrationController::class, 'edit'])->name('form');
        Route::post('/formulir/simpan', [RegistrationController::class, 'save'])->name('save');
        Route::post('/formulir/berkas', [RegistrationController::class, 'upload'])->middleware('throttle:20,1')->name('upload');
        Route::post('/formulir/kirim', [RegistrationController::class, 'submit'])->middleware('throttle:5,1')->name('submit');
        Route::get('/bukti', [RegistrationController::class, 'proof'])->name('proof');
        Route::post('/daftar-ulang', [RegistrationController::class, 'submitReRegistration'])->name('reenroll');
    });

    Route::get('/berkas/{document}', [RegistrationController::class, 'document'])->name('documents.show');

    Route::middleware('role:committee,admin')->prefix('panitia')->name('staff.')->group(function () {
        Route::get('/', [StaffController::class, 'dashboard'])->name('dashboard');
        Route::get('/pendaftar', [StaffController::class, 'registrations'])->name('registrations');
        Route::get('/pendaftar/{registration}', [StaffController::class, 'showRegistration'])->name('registrations.show');
        Route::post('/pendaftar/{registration}/hasil-seleksi', [StaffController::class, 'updateSelection'])->name('registrations.selection.update');
        Route::post('/pendaftar/{registration}/daftar-ulang', [StaffController::class, 'verifyReRegistration'])->name('registrations.re-registration.verify');
        Route::post('/pendaftar/hasil-seleksi-massal', [StaffController::class, 'bulkUpdateSelection'])->name('registrations.selection.bulk');
        Route::post('/berkas/{document}/periksa', [StaffController::class, 'reviewDocument'])->name('documents.review');
        Route::get('/pengaturan', [StaffController::class, 'settings'])->name('settings');
        Route::post('/jurusan/{major}/kuota', [StaffController::class, 'updateMajor'])->middleware('role:admin')->name('majors.quota');
        Route::post('/jadwal/{schedule}', [StaffController::class, 'updateSchedule'])->middleware('role:admin')->name('schedules.update');
        Route::post('/jalur/{path}', [StaffController::class, 'updatePath'])->middleware('role:admin')->name('paths.update');
        Route::post('/pengaturan', [StaffController::class, 'updateSettings'])->middleware('role:admin')->name('settings.update');
        Route::post('/pengaturan/daftar-ulang', [StaffController::class, 'updateReRegistrationSettings'])->name('re-registration.settings.update');
        Route::post('/pengumuman', [StaffController::class, 'createAnnouncement'])->middleware('role:admin')->name('announcements.create');
        Route::post('/pengumuman/informasi/terbitkan', [StaffController::class, 'publishAnnouncement'])->middleware('role:admin')->name('announcements.publish');
        Route::post('/seleksi', [StaffController::class, 'runSelection'])->middleware('role:admin')->name('selection.run');
        Route::post('/hasil-seleksi/publikasi', [StaffController::class, 'updateResultsPublication'])->name('results.publication.update');
        Route::get('/ekspor', [StaffController::class, 'export'])->name('export');
    });
});

require __DIR__.'/auth.php';
