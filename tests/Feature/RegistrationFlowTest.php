<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Major;
use App\Models\ParentProfile;
use App\Models\Registration;
use App\Models\RegistrationPath;
use App\Models\Role;
use App\Models\Schedule;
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

    public function test_selection_respects_first_choice_quotas_and_uses_rapor_score(): void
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
        $this->assertSame($first->id, $topCandidate->registration->fresh()->assigned_major_id);
        $this->assertSame($second->id, $secondChoiceCandidate->registration->fresh()->assigned_major_id);
        $this->assertSame('rejected', $nextCandidate->registration->fresh()->status);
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

        return $registration;
    }
}
