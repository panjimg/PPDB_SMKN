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
        ]);
    }

    public function registrations(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(Registration::STATUSES))],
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
        ]);
    }

    public function showRegistration(Registration $registration)
    {
        $registration->load(['user', 'studentProfile', 'parentProfile', 'path', 'firstMajor', 'secondMajor', 'assignedMajor', 'documents.reviewer']);

        return view('staff.registration-show', compact('registration'));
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
        abort_unless(! Registration::whereIn('status', ['submitted', 'revision'])->exists(), 422, 'Selesaikan semua pemeriksaan berkas sebelum menjalankan seleksi.');
        abort_unless(Registration::where('status', 'verified')->exists(), 422, 'Belum ada pendaftar terverifikasi untuk diseleksi.');
        $result = $selection->run($request->user()->id);

        return back()->with('status', 'Seleksi selesai. Diproses: '.$result['processed'].' pendaftar.');
    }

    public function publishResults(Request $request)
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        $request->validate(['announcement_id' => ['required', 'exists:announcements,id']]);
        abort_unless(Registration::whereIn('status', ['accepted', 'rejected'])->exists(), 422, 'Jalankan seleksi sebelum menerbitkan hasil.');
        $announcement = Announcement::findOrFail($request->announcement_id);
        $announcement->update(['is_published' => true, 'published_at' => now()]);

        return back()->with('status', 'Pengumuman berhasil diterbitkan.');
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
        abort_unless(auth()->user()->hasRole('admin'), 403);
        return view('staff.settings', [
            'majors' => Major::orderBy('name')->get(),
            'paths' => RegistrationPath::orderBy('name')->get(),
            'schedules' => Schedule::orderBy('starts_at')->get(),
            'settings' => Setting::pluck('value', 'key'),
            'announcements' => Announcement::latest()->get(),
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

    public function createAnnouncement(Request $request)
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        Announcement::create($request->validate([
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:5000'],
        ]));

        return back()->with('status', 'Pengumuman disimpan sebagai draft.');
    }

    public function export(Request $request)
    {
        return Excel::download(new ApplicantsExport($request->query('status')), 'data-ppdb.xlsx');
    }
}
