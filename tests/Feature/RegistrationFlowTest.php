<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Major;
use App\Models\ParentProfile;
use App\Models\Registration;
use App\Models\RegistrationPath;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Setting;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\SelectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_applicant_can_save_a_valid_draft(): void
    {
        $student = $this->makeUser('student', 'draft@example.test');
        $this->actingAs($student)->post(route('student.save'), [
            'step' => 1,
            'nisn' => '1234567890',
            'nik' => '3200000000000001',
            'birth_place' => 'Bekasi',
            'birth_date' => '2010-02-01',
            'gender' => 'Perempuan',
            'religion' => 'Islam',
            'address' => 'Jalan Contoh',
            'origin_school' => 'SMP Contoh',
            'guardian_name' => 'Wali Contoh',
            'guardian_relationship' => 'Ibu',
            'guardian_phone' => '08123456789',
        ])->assertRedirect();

        $this->assertDatabaseHas('student_profiles', ['nik' => '3200000000000001', 'origin_school' => 'SMP Contoh']);
        $this->assertDatabaseHas('parent_profiles', ['guardian_name' => 'Wali Contoh']);
    }

    public function test_applicant_can_open_the_form_on_upload_step(): void
    {
        $student = $this->makeUser('student', 'upload-step@example.test');

        $this->actingAs($student)->get(route('student.form', ['step' => 3]))
            ->assertOk()
            ->assertSee('registrationWizard(3,', false);
    }

    public function test_upload_validation_errors_are_returned_as_json(): void
    {
        $student = $this->makeUser('student', 'upload-error@example.test');

        $this->actingAs($student)->postJson(route('student.upload'), ['type' => 'kk'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);
    }

    public function test_applicant_can_submit_and_submitted_data_is_locked(): void
    {
        $student = $this->makeUser('student', 'submit@example.test');
        $major = Major::create(['name' => 'TKJ', 'code' => 'TKJ', 'quota' => 1, 'description' => 'Jaringan']);
        $secondMajor = Major::create(['name' => 'AKL', 'code' => 'AKL', 'quota' => 1, 'description' => 'Akuntansi']);
        $path = RegistrationPath::create(['name' => 'Domisili', 'code' => 'domisili']);
        $registration = Registration::create([
            'user_id' => $student->id,
            'registration_path_id' => $path->id,
            'first_major_id' => $major->id,
            'second_major_id' => $secondMajor->id,
            'status' => 'draft',
        ]);
        StudentProfile::create([
            'registration_id' => $registration->id,
            'nik' => '3200000000000001',
            'birth_place' => 'Bekasi',
            'birth_date' => '2010-02-01',
            'gender' => 'Perempuan',
            'religion' => 'Islam',
            'address' => 'Jalan Contoh',
            'origin_school' => 'SMP Contoh',
            'average_score' => 85,
        ]);
        ParentProfile::create([
            'registration_id' => $registration->id,
            'guardian_name' => 'Wali Contoh',
            'guardian_relationship' => 'Ibu',
            'guardian_phone' => '08123456789',
        ]);
        foreach (['kk', 'akta', 'rapor_1', 'rapor_2', 'rapor_3', 'rapor_4', 'rapor_5', 'pas_foto'] as $type) {
            Document::create([
                'registration_id' => $registration->id,
                'type' => $type,
                'path' => 'test/'.$type.'.pdf',
                'mime_type' => 'application/pdf',
            ]);
        }
        Schedule::create([
            'title' => 'Pendaftaran',
            'kind' => 'registration',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
        ]);

        $this->actingAs($student)->post(route('student.submit'), ['terms' => '1'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('student.dashboard'));
        $this->assertDatabaseHas('registrations', ['id' => $registration->id, 'status' => 'submitted', 'number' => 'SMK8-2027-0001']);

        $this->actingAs($student)->post(route('student.save'), ['step' => 1, 'address' => 'Alamat diubah'])->assertForbidden();
    }

    public function test_panitia_rejection_marks_exact_document_for_revision(): void
    {
        Mail::fake();
        $committee = $this->makeUser('committee', 'committee@example.test');
        $student = $this->makeUser('student', 'reviewed@example.test');
        $registration = Registration::create(['user_id' => $student->id, 'status' => 'submitted']);
        $document = Document::create([
            'registration_id' => $registration->id,
            'type' => 'kk',
            'path' => 'test/kk.pdf',
            'mime_type' => 'application/pdf',
        ]);

        $this->actingAs($committee)->post(route('staff.documents.review', $document), [
            'decision' => 'rejected',
            'note' => 'Foto kurang jelas.',
        ])->assertRedirect();

        $this->assertDatabaseHas('registrations', ['id' => $registration->id, 'status' => 'revision']);
        $this->assertDatabaseHas('documents', ['id' => $document->id, 'verification_status' => 'rejected', 'review_note' => 'Foto kurang jelas.']);
        $this->assertContains('kk', $registration->fresh()->revision_fields['documents']);
    }

    public function test_selection_calculates_recommendations_without_setting_final_results(): void
    {
        $admin = $this->makeUser('admin', 'admin@example.test');
        $first = Major::create(['name' => 'TKJ', 'code' => 'TKJ', 'quota' => 1, 'description' => 'Jaringan']);
        $second = Major::create(['name' => 'AKL', 'code' => 'AKL', 'quota' => 1, 'description' => 'Akuntansi']);
        $path = RegistrationPath::create(['name' => 'Domisili', 'code' => 'domisili', 'weight' => 0]);
        $topCandidate = $this->makeUser('student', 'top@example.test');
        $nextCandidate = $this->makeUser('student', 'next@example.test');
        $this->makeVerifiedRegistration($topCandidate, $path, $first, $second, 95);
        $secondChoiceCandidate = $this->makeUser('student', 'choice@example.test');
        $this->makeVerifiedRegistration($secondChoiceCandidate, $path, $second, $first, 90);
        $this->makeVerifiedRegistration($nextCandidate, $path, $first, $second, 80);

        $result = app(SelectionService::class)->run($admin->id);

        $this->assertSame(3, $result['processed']);
        $this->assertSame('verified', $topCandidate->registration->fresh()->status);
        $this->assertNull($topCandidate->registration->fresh()->selection_status);
        $this->assertNull($topCandidate->registration->fresh()->assigned_major_id);
        $this->assertSame('95.00', $topCandidate->registration->fresh()->score);
        $this->assertSame(1, $topCandidate->registration->fresh()->ranking);
        $this->assertSame('verified', $nextCandidate->registration->fresh()->status);
    }

    public function test_committee_can_manually_set_selection_and_the_change_is_logged(): void
    {
        $committee = $this->makeUser('committee', 'selection-committee@example.test');
        $major = Major::create(['name' => 'TKJ', 'code' => 'TKJ', 'quota' => 1, 'description' => 'Jaringan']);
        $second = Major::create(['name' => 'AKL', 'code' => 'AKL', 'quota' => 1, 'description' => 'Akuntansi']);
        $path = RegistrationPath::create(['name' => 'Domisili', 'code' => 'domisili']);
        $student = $this->makeUser('student', 'selection-student@example.test');
        $registration = $this->makeVerifiedRegistration($student, $path, $major, $second, 85);

        $this->actingAs($committee)->get(route('staff.registrations.show', $registration))
            ->assertOk()
            ->assertSee('Keputusan seleksi panitia')
            ->assertSee('Cadangan');

        $this->actingAs($committee)->post(route('staff.registrations.selection.update', $registration), [
            'selection_status' => 'accepted',
            'selection_note' => 'Selamat, diterima oleh panitia.',
            'assigned_major_id' => $major->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('registrations', [
            'id' => $registration->id,
            'status' => 'verified',
            'selection_status' => 'accepted',
            'selection_note' => 'Selamat, diterima oleh panitia.',
            'assigned_major_id' => $major->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'registration_id' => $registration->id,
            'user_id' => $committee->id,
            'action' => 'selection_status_updated',
        ]);

        $this->actingAs($student)->post(route('staff.registrations.selection.update', $registration), [
            'selection_status' => 'rejected',
        ])->assertForbidden();
    }

    public function test_selection_decision_requires_all_documents_to_be_approved(): void
    {
        $committee = $this->makeUser('committee', 'pending-doc-committee@example.test');
        $major = Major::create(['name' => 'TKJ', 'code' => 'TKJ', 'quota' => 1, 'description' => 'Jaringan']);
        $second = Major::create(['name' => 'AKL', 'code' => 'AKL', 'quota' => 1, 'description' => 'Akuntansi']);
        $path = RegistrationPath::create(['name' => 'Domisili', 'code' => 'domisili']);
        $student = $this->makeUser('student', 'pending-doc-student@example.test');
        $registration = $this->makeVerifiedRegistration($student, $path, $major, $second, 85);
        $registration->documents()->update(['verification_status' => 'pending']);

        $this->actingAs($committee)->post(route('staff.registrations.selection.update', $registration), [
            'selection_status' => 'accepted',
        ])->assertUnprocessable();

        $this->assertNull($registration->fresh()->selection_status);
    }

    public function test_committee_can_apply_a_bulk_selection_decision(): void
    {
        $committee = $this->makeUser('committee', 'bulk-committee@example.test');
        $major = Major::create(['name' => 'TKJ', 'code' => 'TKJ', 'quota' => 2, 'description' => 'Jaringan']);
        $second = Major::create(['name' => 'AKL', 'code' => 'AKL', 'quota' => 2, 'description' => 'Akuntansi']);
        $path = RegistrationPath::create(['name' => 'Domisili', 'code' => 'domisili']);
        $first = $this->makeVerifiedRegistration($this->makeUser('student', 'bulk-one@example.test'), $path, $major, $second, 85);
        $next = $this->makeVerifiedRegistration($this->makeUser('student', 'bulk-two@example.test'), $path, $major, $second, 80);

        $this->actingAs($committee)->get(route('staff.registrations'))
            ->assertOk()
            ->assertSee('Terapkan massal')
            ->assertSee('Pilih');

        $this->actingAs($committee)->post(route('staff.registrations.selection.bulk'), [
            'registration_ids' => [$first->id, $next->id],
            'selection_status' => 'waitlisted',
            'selection_note' => 'Cadangan panitia.',
        ])->assertRedirect();

        $this->assertDatabaseHas('registrations', ['id' => $first->id, 'selection_status' => 'waitlisted']);
        $this->assertDatabaseHas('registrations', ['id' => $next->id, 'selection_status' => 'waitlisted']);
        $this->assertSame(2, \App\Models\ActivityLog::where('action', 'selection_status_updated')->count());
    }

    public function test_results_are_hidden_until_committee_publishes_them(): void
    {
        $committee = $this->makeUser('committee', 'publish-committee@example.test');
        $student = $this->makeUser('student', 'published-student@example.test');
        $major = Major::create(['name' => 'TKJ', 'code' => 'TKJ', 'quota' => 1, 'description' => 'Jaringan']);
        $registration = Registration::create([
            'user_id' => $student->id,
            'number' => 'SMK8-2027-9001',
            'status' => 'verified',
            'selection_status' => 'accepted',
            'selection_note' => 'Catatan hasil publikasi.',
            'assigned_major_id' => $major->id,
        ]);
        StudentProfile::create([
            'registration_id' => $registration->id,
            'birth_date' => '2010-02-01',
        ]);

        $this->actingAs($committee)->get(route('staff.settings'))
            ->assertOk()
            ->assertSee('Publikasi hasil seleksi')
            ->assertSee('Umumkan Hasil Seleksi Sekarang')
            ->assertSee('Menunggu keputusan')
            ->assertSee('results_published');
        $this->actingAs($committee)->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSee('Umumkan Hasil Seleksi Sekarang');

        $this->actingAs($student)->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Proses seleksi sedang berlangsung', false)
            ->assertSee('Menunggu Pengumuman Resmi dari Panitia')
            ->assertDontSee('Catatan hasil publikasi.')
            ->assertDontSee('Diterima');
        $this->get(route('results.form'))
            ->assertOk()
            ->assertSee('Pengumuman hasil seleksi belum dibuka oleh panitia.');
        $this->post(route('results.search'), [
            'number' => $registration->number,
            'birth_date' => '2010-02-01',
        ])->assertRedirect()
            ->assertSessionHas('announcement_unpublished', true);

        $this->actingAs($committee)->post(route('staff.results.publication.update'), [
            'results_published' => '1',
        ])->assertRedirect();
        $this->assertDatabaseHas('settings', ['key' => 'results_published', 'value' => '1']);
        $this->assertNotNull(\App\Models\Setting::where('key', 'results_published_at')->value('value'));
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $committee->id,
            'action' => 'results_published',
        ]);

        $this->actingAs($student)->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Diterima')
            ->assertSee('Catatan hasil publikasi.')
            ->assertSee('Unduh bukti kelulusan PDF');
        $this->post(route('results.search'), [
            'number' => $registration->number,
            'birth_date' => '2010-02-01',
        ])->assertOk()
            ->assertSee('Diterima')
            ->assertSee('Catatan hasil publikasi.')
            ->assertSee('Cetak bukti hasil seleksi');

        $this->actingAs($student)->post(route('staff.results.publication.update'), [
            'results_published' => '0',
        ])->assertForbidden();

        $this->actingAs($committee)->post(route('staff.results.publication.update'), [
            'results_published' => '0',
        ])->assertRedirect();
        $this->assertDatabaseHas('settings', ['key' => 'results_published', 'value' => '0']);
        $this->actingAs($student)->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Proses seleksi sedang berlangsung', false)
            ->assertDontSee('Catatan hasil publikasi.');
    }

    public function test_accepted_student_can_submit_re_registration_for_committee_verification(): void
    {
        $committee = $this->makeUser('committee', 're-registration-committee@example.test');
        $student = $this->makeUser('student', 're-registration-student@example.test');
        $major = Major::create(['name' => 'TKJ', 'code' => 'TKJ', 'quota' => 1, 'description' => 'Jaringan']);
        $second = Major::create(['name' => 'AKL', 'code' => 'AKL', 'quota' => 1, 'description' => 'Akuntansi']);
        $path = RegistrationPath::create(['name' => 'Domisili', 'code' => 'domisili']);
        $registration = $this->makeVerifiedRegistration($student, $path, $major, $second, 85);
        $registration->update([
            'number' => 'SMK8-2027-9100',
            'selection_status' => 'accepted',
            'assigned_major_id' => $major->id,
        ]);
        $studentProfile = $registration->studentProfile;
        $studentProfile->update(['birth_date' => '2010-02-01']);
        Setting::updateOrCreate(['key' => 'results_published'], ['value' => '1']);

        $this->actingAs($committee)->post(route('staff.re-registration.settings.update'), [
            're_registration_start' => now()->subDay()->toDateString(),
            're_registration_end' => now()->addDay()->toDateString(),
            'school_start_date' => now()->addMonth()->toDateString(),
            'school_start_notes' => 'Hadir pukul 07.00 dengan seragam putih abu-abu dan perlengkapan MPLS.',
        ])->assertRedirect();

        $this->actingAs($student)->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Tahap Daftar Ulang')
            ->assertSee('Konfirmasi Daftar Ulang');
        $this->actingAs($student)->post(route('student.reenroll'))
            ->assertRedirect();

        $this->assertDatabaseHas('registrations', [
            'id' => $registration->id,
            're_registration_status' => 'submitted',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'registration_id' => $registration->id,
            'action' => 're_registration_submitted',
        ]);
        $this->actingAs($committee)->get(route('staff.registrations.show', $registration))
            ->assertOk()
            ->assertSee('Verifikasi Daftar Ulang');
        $this->actingAs($student)->post(route('staff.registrations.re-registration.verify', $registration), [
            'decision' => 'verified',
        ])->assertForbidden();

        $this->actingAs($committee)->post(route('staff.registrations.re-registration.verify', $registration), [
            'decision' => 'verified',
        ])->assertRedirect();

        $this->assertDatabaseHas('registrations', [
            'id' => $registration->id,
            're_registration_status' => 'verified',
        ]);
        $this->assertNotNull($registration->fresh()->re_registered_at);
        $this->assertDatabaseHas('activity_logs', [
            'registration_id' => $registration->id,
            'action' => 're_registration_verified',
        ]);

        $this->actingAs($student)->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Informasi resmi masuk sekolah / MPLS')
            ->assertSee('TKJ')
            ->assertSee('Hadir pukul 07.00 dengan seragam putih abu-abu dan perlengkapan MPLS.');
        $this->actingAs($student)->get(route('student.proof'))
            ->assertDownload('bukti-kelulusan-'.$registration->number.'.pdf');
        $this->actingAs($committee)->get(route('staff.registrations', ['re_registration_status' => 'verified']))
            ->assertOk()
            ->assertSee('Daftar ulang terverifikasi');
        $this->post(route('results.search'), [
            'number' => $registration->number,
            'birth_date' => '2010-02-01',
        ])->assertOk()
            ->assertSee('Tanggal masuk sekolah / awal MPLS')
            ->assertSee('Hadir pukul 07.00 dengan seragam putih abu-abu dan perlengkapan MPLS.');
    }

    private function makeUser(string $roleName, string $email): User
    {
        $role = Role::firstOrCreate(['name' => $roleName], ['label' => ucfirst($roleName)]);

        return User::create([
            'name' => 'Nama Demo',
            'email' => $email,
            'email_verified_at' => now(),
            'role_id' => $role->id,
            'nisn' => str_pad((string) random_int(1, 9999999999), 10, '0', STR_PAD_LEFT),
            'phone' => '08123456789',
            'password' => bcrypt('Demo1234!'),
        ]);
    }

    private function makeVerifiedRegistration(User $user, RegistrationPath $path, Major $first, Major $second, float $score): Registration
    {
        $registration = Registration::create([
            'user_id' => $user->id,
            'registration_path_id' => $path->id,
            'first_major_id' => $first->id,
            'second_major_id' => $second->id,
            'status' => 'verified',
        ]);
        StudentProfile::create([
            'registration_id' => $registration->id,
            'average_score' => $score,
        ]);
        Document::create([
            'registration_id' => $registration->id,
            'type' => 'kk',
            'path' => 'test/'.$user->id.'-kk.pdf',
            'mime_type' => 'application/pdf',
            'verification_status' => 'approved',
        ]);

        return $registration;
    }
}
