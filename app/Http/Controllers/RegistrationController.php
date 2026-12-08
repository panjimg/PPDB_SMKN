<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveRegistrationRequest;
use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\Major;
use App\Models\ParentProfile;
use App\Models\Registration;
use App\Models\RegistrationPath;
use App\Models\Schedule;
use App\Models\Setting;
use App\Models\StudentProfile;
use App\Services\RegistrationNumberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function dashboard(): View
    {
        $registration = auth()->user()->registration()->with(['documents', 'firstMajor', 'assignedMajor'])->first();
        $settings = Setting::pluck('value', 'key');
        $announcementPublished = Setting::resultsPublished();
        $reRegistrationStart = $settings['re_registration_start'] ?? null;
        $reRegistrationEnd = $settings['re_registration_end'] ?? null;
        $reRegistrationWindowOpen = $reRegistrationStart && $reRegistrationEnd
            && now()->between(
                \Illuminate\Support\Carbon::parse($reRegistrationStart)->startOfDay(),
                \Illuminate\Support\Carbon::parse($reRegistrationEnd)->endOfDay()
            );

        return view('student.dashboard', [
            'registration' => $registration,
            'announcementPublished' => $announcementPublished,
            'reRegistrationStart' => $reRegistrationStart,
            'reRegistrationEnd' => $reRegistrationEnd,
            'reRegistrationWindowOpen' => $reRegistrationWindowOpen,
            'schoolStartDate' => $settings['school_start_date'] ?? null,
            'schoolStartNotes' => $settings['school_start_notes'] ?? null,
        ]);
    }

    public function edit(): View
    {
        $registration = auth()->user()->registration()->with(['studentProfile', 'parentProfile', 'documents'])->firstOrCreate([], ['status' => 'draft']);
        $this->authorize('update', $registration);

        return view('student.form', [
            'registration' => $registration,
            'majors' => Major::where('is_active', true)->orderBy('name')->get(),
            'paths' => RegistrationPath::where('is_active', true)->orderBy('weight')->get(),
        ]);
    }

    public function save(SaveRegistrationRequest $request): RedirectResponse
    {
        $registration = $request->user()->registration()->firstOrCreate([], ['status' => 'draft']);
        $this->authorize('update', $registration);
        $data = $request->validated();
        unset($data['step']);
        if ($registration->status === 'revision' && $data) {
            abort_unless(! array_intersect(array_keys($data), [
                'nisn', 'nik', 'birth_place', 'birth_date', 'gender', 'religion', 'address',
                'origin_school', 'guardian_name', 'guardian_relationship', 'guardian_phone',
                'guardian_occupation', 'registration_path_id', 'first_major_id', 'second_major_id', 'average_score',
            ]), 403);
        }

        DB::transaction(function () use ($request, $registration, $data) {
            if (array_key_exists('nisn', $data)) {
                $request->user()->update(['nisn' => $data['nisn']]);
                unset($data['nisn']);
            }

            $studentFields = ['nik', 'birth_place', 'birth_date', 'gender', 'religion', 'address', 'origin_school', 'average_score'];
            $studentData = array_intersect_key($data, array_flip($studentFields));
            if ($studentData) {
                StudentProfile::updateOrCreate(['registration_id' => $registration->id], $studentData);
            }

            $parentFields = ['guardian_name', 'guardian_relationship', 'guardian_phone', 'guardian_occupation'];
            $parentData = array_intersect_key($data, array_flip($parentFields));
            if ($parentData) {
                ParentProfile::updateOrCreate(['registration_id' => $registration->id], $parentData);
            }

            $registration->fill(array_intersect_key($data, array_flip(['registration_path_id', 'first_major_id', 'second_major_id'])));
            $registration->save();
        });

        return back()->with('saved_at', now()->format('H.i'));
    }

    public function upload(Request $request): RedirectResponse
    {
        $registration = $request->user()->registration()->firstOrCreate([], ['status' => 'draft']);
        $this->authorize('update', $registration);
        $data = $request->validate([
            'type' => ['required', 'in:kk,akta,rapor_1,rapor_2,rapor_3,rapor_4,rapor_5,pas_foto,sertifikat_prestasi,kartu_kip,sk_perpindahan'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ]);
        if ($registration->status === 'revision') {
            abort_unless(in_array($data['type'], $registration->revision_fields['documents'] ?? [], true), 403);
        }

        $file = $data['file'];
        $path = $file->store('registrations/'.$registration->id, 'private');
        $document = Document::updateOrCreate(
            ['registration_id' => $registration->id, 'type' => $data['type']],
            [
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'verification_status' => 'pending',
                'review_note' => null,
            ]
        );
        if ($registration->status === 'revision') {
            $remaining = array_values(array_diff($registration->revision_fields['documents'] ?? [], [$data['type']]));
            $registration->update(['revision_fields' => ['documents' => $remaining]]);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Berkas berhasil disimpan.'], 201);
        }

        return back()->with('upload_success', 'Berkas '.$document->original_name.' berhasil disimpan.');
    }

    public function submit(Request $request): RedirectResponse
    {
        $registration = $request->user()->registration()->with(['studentProfile', 'parentProfile', 'documents'])->firstOrFail();
        $this->authorize('update', $registration);
        $this->assertRegistrationWindow();
        $request->validate(['terms' => ['accepted']]);

        $profile = $registration->studentProfile;
        $parent = $registration->parentProfile;
        if (! $request->user()->nisn || ! $profile || ! $profile->nik || ! $profile->birth_place
            || ! $profile->birth_date || ! $profile->gender || ! $profile->religion
            || ! $profile->address || ! $profile->origin_school || $profile->average_score === null || ! $parent
            || ! $parent->guardian_name || ! $parent->guardian_relationship || ! $parent->guardian_phone
            || ! $registration->registration_path_id || ! $registration->first_major_id
            || ! $registration->second_major_id || $registration->first_major_id === $registration->second_major_id) {
            throw ValidationException::withMessages(['form' => 'Lengkapi semua biodata, data orang tua/wali, jalur, dan dua pilihan jurusan yang berbeda.']);
        }

        $requiredTypes = ['kk', 'akta', 'rapor_1', 'rapor_2', 'rapor_3', 'rapor_4', 'rapor_5', 'pas_foto'];
        $pathDocument = [
            'prestasi' => 'sertifikat_prestasi',
            'afirmasi' => 'kartu_kip',
            'perpindahan_tugas' => 'sk_perpindahan',
        ][$registration->path?->code ?? ''] ?? null;
        if ($pathDocument) {
            $requiredTypes[] = $pathDocument;
        }
        $missing = array_diff($requiredTypes, $registration->documents->pluck('type')->all());
        if (! $registration->studentProfile || ! $registration->parentProfile || ! $registration->registration_path_id
            || ! $registration->first_major_id || ! $registration->second_major_id || $missing) {
            throw ValidationException::withMessages(['form' => 'Lengkapi semua bagian biodata, pilihan jurusan, dan berkas wajib sebelum mengirim.']);
        }

        $registration->number ??= app(RegistrationNumberService::class)->next();
        $registration->status = 'submitted';
        $registration->submitted_at = now();
        $registration->save();
        ActivityLog::create(['user_id' => $request->user()->id, 'registration_id' => $registration->id, 'action' => 'registration_submitted']);

        return redirect()->route('student.dashboard')->with('status', 'Formulir terkirim. Panitia akan memeriksa berkasmu.');
    }

    public function document(Document $document)
    {
        $this->authorize('view', $document->registration);

        return response()->file(Storage::disk('private')->path($document->path), [
            'Content-Disposition' => 'inline',
            'Content-Type' => $document->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function proof(Request $request)
    {
        $registration = $request->user()->registration()->with(['studentProfile', 'firstMajor', 'assignedMajor', 'path'])->firstOrFail();
        $this->authorize('view', $registration);
        abort_unless($registration->number, 404);

        $logoData = 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('brand/logo.png')));
        $settings = Setting::pluck('value', 'key');
        $schoolStartDate = $settings['school_start_date'] ?? null;
        $schoolStartNotes = $settings['school_start_notes'] ?? null;
        $showSchoolStart = $registration->selection_status === 'accepted'
            && $registration->re_registration_status === 'verified'
            && Setting::resultsPublished();

        if (Setting::resultsPublished()
            && $registration->selection_status === 'accepted') {
            return \Barryvdh\DomPDF\Facade\Pdf::loadView('student.selection-proof', compact('registration', 'logoData', 'schoolStartDate', 'schoolStartNotes', 'showSchoolStart'))
                ->setPaper('a4')
                ->download('bukti-kelulusan-'.$registration->number.'.pdf');
        }

        $qrCode = (new \chillerlan\QRCode\QRCode)->render(route('results.form', ['number' => $registration->number]));

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('student.proof', compact('registration', 'qrCode', 'logoData', 'schoolStartDate', 'schoolStartNotes', 'showSchoolStart'))
            ->setPaper('a4')
            ->download('bukti-'.$registration->number.'.pdf');
    }

    public function submitReRegistration(Request $request): RedirectResponse
    {
        $registration = $request->user()->registration()->firstOrFail();
        abort_unless(Setting::resultsPublished(), 403);
        abort_unless($registration->status === 'verified' && $registration->selection_status === 'accepted', 403);
        abort_unless(in_array($registration->re_registration_status, [null, 'pending', 'rejected'], true), 403, 'Daftar ulang sudah dikirim atau diverifikasi.');

        $settings = Setting::whereIn('key', ['re_registration_start', 're_registration_end'])->pluck('value', 'key');
        abort_unless($settings->get('re_registration_start') && $settings->get('re_registration_end'), 403, 'Periode daftar ulang belum ditetapkan panitia.');
        $start = \Illuminate\Support\Carbon::parse($settings->get('re_registration_start'))->startOfDay();
        $end = \Illuminate\Support\Carbon::parse($settings->get('re_registration_end'))->endOfDay();
        abort_unless(now()->between($start, $end), 403, 'Periode daftar ulang sedang ditutup.');

        $registration->update([
            're_registration_status' => 'submitted',
            're_registration_note' => null,
            're_registered_at' => null,
        ]);
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'registration_id' => $registration->id,
            'action' => 're_registration_submitted',
            'details' => ['status' => 'submitted'],
            'ip_address' => $request->ip(),
        ]);

        return back()->with('status', 'Pengajuan daftar ulang berhasil dikirim dan menunggu verifikasi panitia.');
    }

    private function assertRegistrationWindow(): void
    {
        $window = Schedule::where('kind', 'registration')->first();
        if (! $window || ! $window->starts_at || ! $window->ends_at || ! now()->between($window->starts_at, $window->ends_at)) {
            abort(403, 'Pendaftaran sedang ditutup sesuai jadwal.');
        }
    }
}
