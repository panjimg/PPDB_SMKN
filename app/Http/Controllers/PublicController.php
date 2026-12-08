<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Major;
use App\Models\Registration;
use App\Models\Schedule;
use App\Models\Setting;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function index()
    {
        return view('public.home', [
            'majors' => Major::where('is_active', true)->orderBy('id')->get(),
            'schedules' => Schedule::where('is_public', true)->orderBy('starts_at')->get(),
            'settings' => Setting::pluck('value', 'key'),
            'announcements' => Announcement::where('is_published', true)->latest('published_at')->take(3)->get(),
        ]);
    }

    public function resultSearch()
    {
        return view('public.result-search', [
            'announcementPublished' => Setting::resultsPublished(),
        ]);
    }

    public function results(Request $request)
    {
        $validated = $request->validate([
            'number' => ['required', 'string', 'max:24'],
            'birth_date' => ['required', 'date'],
        ]);

        if (! Setting::resultsPublished()) {
            return back()->with('announcement_unpublished', true)->withInput();
        }

        $registration = Registration::with(['user', 'studentProfile', 'assignedMajor'])
            ->where('number', $validated['number'])
            ->whereHas('studentProfile', fn ($query) => $query->whereDate('birth_date', $validated['birth_date']))
            ->first();

        if (! $registration || ! isset(Registration::SELECTION_STATUSES[$registration->selection_status])) {
            return back()->withErrors(['number' => 'Hasil seleksi belum tersedia. Periksa nomor pendaftaran dan tanggal lahir, atau keputusan belum ditetapkan panitia.'])->withInput();
        }

        $settings = Setting::pluck('value', 'key');

        return view('public.result', [
            'registration' => $registration,
            'announcementPublished' => Setting::resultsPublished(),
            'reRegistrationStart' => $settings['re_registration_start'] ?? null,
            'reRegistrationEnd' => $settings['re_registration_end'] ?? null,
            'schoolStartDate' => $settings['school_start_date'] ?? null,
            'schoolStartNotes' => $settings['school_start_notes'] ?? null,
        ]);
    }
}
