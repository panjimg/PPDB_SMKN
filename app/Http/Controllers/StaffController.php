<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\Document;
use App\Models\Major;
use App\Models\Registration;
use App\Models\RegistrationPath;
use App\Models\Schedule;
use App\Models\Setting;
use App\Exports\ApplicantsExport;
use App\Services\SelectionService;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function dashboard()
    {
        return view('staff.dashboard', [
            'total' => Registration::count(),
            'statusCounts' => Registration::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'majorCounts' => Major::withCount(['firstChoiceRegistrations', 'secondChoiceRegistrations'])->get(),
            'pathCounts' => RegistrationPath::withCount('registrations')->get(),
            'recent' => Registration::with(['user', 'firstMajor'])->latest()->take(8)->get(),
            'recentActivities' => ActivityLog::with('user')->latest()->take(8)->get(),
            'resultsPublished' => Setting::resultsPublished(),
        ]);
    }

    public function registrations(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(Registration::STATUSES))],
            're_registration_status' => ['nullable', Rule::in(array_keys(Registration::RE_REGISTRATION_STATUSES))],
            'major' => ['nullable', 'integer', 'exists:majors,id'],
            'path' => ['nullable', 'integer', 'exists:registration_paths,id'],
            'sort' => ['nullable', Rule::in(['number', 'name', 'status', 'score', 'submitted_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);
        $registrations = Registration::with(['user', 'firstMajor', 'secondMajor', 'path'])
            ->when($filters['q'] ?? null, function ($query, $term) {
                $query->where(function ($subquery) use ($term) {
                    $subquery->where('number', 'like', '%'.$term.'%')
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', '%'.$term.'%')->orWhere('nisn', 'like', '%'.$term.'%'));
                });
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['re_registration_status'] ?? null, function ($query, $status) {
                if ($status === 'pending') {
                    $query->where('selection_status', 'accepted')
                        ->where(function ($subquery) {
                            $subquery->whereNull('re_registration_status')->orWhere('re_registration_status', 'pending');
                        });

                    return;
                }

                $query->where('re_registration_status', $status);
            })
            ->when($filters['major'] ?? null, fn ($query, $major) => $query->where(fn ($choices) => $choices->where('first_major_id', $major)->orWhere('second_major_id', $major)))
            ->when($filters['path'] ?? null, fn ($query, $path) => $query->where('registration_path_id', $path))
            ->when(($filters['sort'] ?? 'submitted_at') === 'name', fn ($query) => $query->orderBy(\App\Models\User::select('name')->whereColumn('users.id', 'registrations.user_id'), $filters['direction'] ?? 'desc'))
            ->when(($filters['sort'] ?? 'submitted_at') !== 'name', fn ($query) => $query->orderBy($filters['sort'] ?? 'submitted_at', $filters['direction'] ?? 'desc'))
            ->paginate(25)
            ->withQueryString();

        return view('staff.registrations', [
            'registrations' => $registrations,
            'majors' => Major::orderBy('name')->get(),
            'paths' => RegistrationPath::orderBy('name')->get(),
            'statuses' => Registration::STATUSES,
            'reRegistrationStatuses' => Registration::RE_REGISTRATION_STATUSES,
        ]);
    }

    public function showRegistration(Registration $registration)
    {
        $registration->load(['user', 'studentProfile', 'parentProfile', 'path', 'firstMajor', 'secondMajor', 'assignedMajor', 'documents.reviewer']);

        return view('staff.registration-show', [
            'registration' => $registration,
            'majors' => Major::orderBy('name')->get(),
            'selectionStatuses' => Registration::SELECTION_STATUSES,
            'resultsPublished' => Setting::resultsPublished(),
            'reRegistrationStatuses' => Registration::RE_REGISTRATION_STATUSES,
        ]);
    }

    public function verifyReRegistration(Request $request, Registration $registration)
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['verified', 'rejected'])],
            'note' => ['nullable', 'required_if:decision,rejected', 'string', 'max:1000'],
        ]);

        abort_unless(Setting::resultsPublished(), 403, 'Pengumuman hasil seleksi belum dipublikasikan.');
        abort_unless($registration->selection_status === 'accepted', 422, 'Daftar ulang hanya dapat diverifikasi untuk siswa yang diterima.');
        abort_unless($registration->re_registration_status === 'submitted', 422, 'Pengajuan daftar ulang belum menunggu verifikasi.');

        $registration->update([
            're_registration_status' => $data['decision'],
            're_registration_note' => $data['decision'] === 'rejected' ? $data['note'] : null,
            're_registered_at' => $data['decision'] === 'verified' ? now() : null,
        ]);
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'registration_id' => $registration->id,
            'action' => $data['decision'] === 'verified' ? 're_registration_verified' : 're_registration_rejected',
            'details' => [
                'decision' => $data['decision'],
                'note' => $data['decision'] === 'rejected' ? $data['note'] : null,
            ],
            'ip_address' => $request->ip(),
        ]);

        return back()->with('status', $data['decision'] === 'verified'
            ? 'Daftar ulang siswa berhasil diverifikasi.'
            : 'Pengajuan daftar ulang ditolak dan dikembalikan untuk perbaikan.');
    }

    public function updateSelection(Request $request, Registration $registration)
    {
        $data = $request->validate([
            'selection_status' => ['required', Rule::in(array_keys(Registration::SELECTION_STATUSES))],
            'selection_note' => ['nullable', 'string', 'max:2000'],
            'assigned_major_id' => ['nullable', 'integer', 'exists:majors,id'],
        ]);

        DB::transaction(function () use ($request, $registration, $data) {
            $registration = Registration::with('documents')->lockForUpdate()->findOrFail($registration->id);
            $this->assertSelectionEligible($registration);
            $this->saveSelectionDecision($request, $registration, $data);
        });

        return back()->with('status', 'Keputusan seleksi pendaftar berhasil disimpan.');
    }

    public function bulkUpdateSelection(Request $request)
    {
        $data = $request->validate([
            'registration_ids' => ['required', 'array', 'min:1', 'max:100'],
            'registration_ids.*' => ['required', 'integer', 'distinct', 'exists:registrations,id'],
            'selection_status' => ['required', Rule::in(array_keys(Registration::SELECTION_STATUSES))],
            'selection_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $count = DB::transaction(function () use ($request, $data) {
            $registrations = Registration::with('documents')
                ->whereIn('id', $data['registration_ids'])
                ->lockForUpdate()
                ->get();

            foreach ($registrations as $registration) {
                $this->assertSelectionEligible($registration);
            }

            foreach ($registrations as $registration) {
                $this->saveSelectionDecision($request, $registration, $data);
            }

            return $registrations->count();
        });

        return back()->with('status', 'Keputusan seleksi berhasil diterapkan kepada '.$count.' pendaftar.');
    }

    public function reviewDocument(Request $request, Document $document)
    {
        abort_unless(in_array($document->registration->status, ['submitted', 'revision'], true), 403);
        $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'note' => ['nullable', 'required_if:decision,rejected', 'string', 'max:1000'],
        ]);

        $document->update([
            'verification_status' => $request->decision,
            'review_note' => $request->decision === 'rejected' ? $request->note : null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $registration = $document->registration;
        if ($request->decision === 'rejected') {
            $revisionFields = $registration->revision_fields ?? [];
            $revisionFields['documents'] = array_values(array_unique(array_merge($revisionFields['documents'] ?? [], [$document->type])));
            $registration->update(['status' => 'revision', 'revision_fields' => $revisionFields]);
            Mail::send('emails.document-revision', compact('registration', 'document'), function ($message) use ($registration) {
                $message->to($registration->user->email)->subject('Perbaikan berkas PPDB SMK Negeri 8');
            });
        } elseif ($registration->documents()->where('verification_status', '!=', 'approved')->doesntExist()) {
            $registration->update(['status' => 'verified']);
        }

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'registration_id' => $registration->id,
            'action' => 'document_'.$request->decision,
            'details' => ['document_type' => $document->type],
        ]);

        return back()->with('status', 'Pemeriksaan berkas disimpan.');
    }

    public function runSelection(Request $request, SelectionService $selection)
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        abort_unless(Registration::where('status', 'verified')->exists(), 422, 'Belum ada pendaftar terverifikasi untuk diseleksi.');
        $result = $selection->run($request->user()->id);

        return back()->with('status', 'Rekomendasi skor dan peringkat dihitung sebagai referensi, bukan keputusan kelulusan. Diproses: '.$result['processed'].' pendaftar.');
    }

    public function updateMajor(Request $request, Major $major)
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:1500'],
            'quota' => ['required', 'integer', 'min:0', 'max:5000'],
        ]);
        $major->update($data);
        ActivityLog::create(['user_id' => $request->user()->id, 'action' => 'major_quota_updated', 'details' => ['major_id' => $major->id]]);

        return back()->with('status', 'Kuota berhasil diperbarui.');
    }

    public function settings()
    {
        $settings = Setting::pluck('value', 'key');

        return view('staff.settings', [
            'majors' => Major::orderBy('name')->get(),
            'paths' => RegistrationPath::orderBy('name')->get(),
            'schedules' => Schedule::orderBy('starts_at')->get(),
            'settings' => $settings,
            'announcements' => Announcement::latest()->get(),
            'resultsPublished' => Setting::resultsPublished(),
            'resultsPublishedAt' => $settings['results_published_at'] ?? null,
            'selectionSummary' => [
                'accepted' => Registration::where('selection_status', 'accepted')->count(),
                'rejected' => Registration::where('selection_status', 'rejected')->count(),
                'waiting' => Registration::where(function ($query) {
                    $query->whereNull('selection_status')->orWhere('selection_status', 'pending');
                })->count(),
            ],
        ]);
    }

    public function updateSchedule(Request $request, Schedule $schedule)
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);
        $schedule->update($data);
        ActivityLog::create(['user_id' => $request->user()->id, 'action' => 'schedule_updated', 'details' => ['schedule_id' => $schedule->id]]);

        return back()->with('status', 'Jadwal berhasil diperbarui.');
    }

    public function updatePath(Request $request, RegistrationPath $path)
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        $path->update($request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1500'],
            'weight' => ['required', 'numeric', 'between:0,100'],
        ]));

        return back()->with('status', 'Bobot jalur diperbarui.');
    }

    public function updateSettings(Request $request)
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        $data = $request->validate([
            'school_address' => ['required', 'string', 'max:255'],
            'school_phone' => ['required', 'string', 'max:40'],
            'academic_year' => ['required', 'regex:/^\d{4}$/'],
            'score_weight' => ['required', 'numeric', 'between:0,10'],
            'path_weight' => ['required', 'numeric', 'between:0,10'],
        ]);
        foreach ($data as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        }

        return back()->with('status', 'Pengaturan sekolah dan bobot seleksi berhasil disimpan.');
    }

    public function updateReRegistrationSettings(Request $request)
    {
        abort_unless($request->user()->hasRole('admin', 'committee'), 403);
        $data = $request->validate([
            're_registration_start' => ['nullable', 'required_with:re_registration_end', 'date'],
            're_registration_end' => ['nullable', 'required_with:re_registration_start', 'date', 'after_or_equal:re_registration_start'],
            'school_start_date' => ['nullable', 'date'],
            'school_start_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        foreach (['re_registration_start', 're_registration_end', 'school_start_date'] as $dateKey) {
            $data[$dateKey] = $data[$dateKey]
                ? \Illuminate\Support\Carbon::parse($data[$dateKey])->format('Y-m-d')
                : null;
        }

        DB::transaction(function () use ($request, $data) {
            foreach ($data as $key => $value) {
                Setting::updateOrCreate(['key' => $key], ['value' => $value]);
            }
            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 're_registration_settings_updated',
                'details' => $data,
                'ip_address' => $request->ip(),
            ]);
        });

        return back()->with('status', 'Jadwal daftar ulang dan informasi masuk sekolah berhasil disimpan.');
    }

    public function updateResultsPublication(Request $request)
    {
        abort_unless($request->user()->hasRole('admin', 'committee'), 403);
        $data = $request->validate([
            'results_published' => ['required', 'boolean'],
        ]);
        $published = (bool) $data['results_published'];

        DB::transaction(function () use ($request, $published) {
            $previous = Setting::resultsPublished();
            Setting::updateOrCreate(
                ['key' => 'results_published'],
                ['value' => $published ? '1' : '0']
            );
            if ($published) {
                Setting::updateOrCreate(
                    ['key' => 'results_published_at'],
                    ['value' => now()->toDateTimeString()]
                );
            }

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => $published ? 'results_published' : 'results_unpublished',
                'details' => [
                    'from' => $previous,
                    'to' => $published,
                    'results_published_at' => $published ? Setting::where('key', 'results_published_at')->value('value') : null,
                ],
                'ip_address' => $request->ip(),
            ]);
        });

        return back()->with('status', $published
            ? 'Hasil seleksi berhasil diumumkan kepada siswa dan publik.'
            : 'Pengumuman hasil seleksi berhasil ditarik dan disembunyikan.');
    }

    public function createAnnouncement(Request $request)
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        Announcement::create($request->validate([
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:5000'],
        ]));

        return back()->with('status', 'Pengumuman disimpan sebagai draft.');
    }

    public function publishAnnouncement(Request $request)
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        $data = $request->validate(['announcement_id' => ['required', 'exists:announcements,id']]);
        $announcement = Announcement::findOrFail($data['announcement_id']);
        $announcement->update(['is_published' => true, 'published_at' => now()]);

        return back()->with('status', 'Pengumuman informasi berhasil diterbitkan.');
    }

    public function export(Request $request)
    {
        return Excel::download(new ApplicantsExport($request->query('status')), 'data-ppdb.xlsx');
    }

    private function assertSelectionEligible(Registration $registration): void
    {
        abort_unless($registration->status === 'verified', 422, 'Hasil seleksi hanya dapat ditetapkan untuk pendaftar yang berkasnya telah terverifikasi.');
        abort_unless(
            $registration->documents->isNotEmpty()
                && $registration->documents->every(fn (Document $document) => $document->verification_status === 'approved'),
            422,
            'Seluruh berkas pendaftar harus disetujui sebelum menetapkan hasil seleksi.'
        );
    }

    private function saveSelectionDecision(Request $request, Registration $registration, array $data): void
    {
        $assignedMajorId = $data['selection_status'] === 'accepted' && ! empty($data['assigned_major_id'])
            ? (int) $data['assigned_major_id']
            : null;
        $previous = [
            'selection_status' => $registration->selection_status,
            'selection_note' => $registration->selection_note,
            'assigned_major_id' => $registration->assigned_major_id,
        ];
        $next = [
            'selection_status' => $data['selection_status'],
            'selection_note' => $data['selection_note'] ?? null,
            'assigned_major_id' => $assignedMajorId,
        ];

        if ($previous === $next) {
            return;
        }

        $registration->update($next);
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'registration_id' => $registration->id,
            'action' => 'selection_status_updated',
            'details' => ['from' => $previous, 'to' => $next],
            'ip_address' => $request->ip(),
        ]);
    }
}
