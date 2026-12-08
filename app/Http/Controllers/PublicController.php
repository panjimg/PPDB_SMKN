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

    public function results(Request $request)
    {
        $validated = $request->validate([
            'number' => ['required', 'string', 'max:24'],
            'birth_date' => ['required', 'date'],
        ]);

        if (! Announcement::where('is_published', true)->exists()) {
            return back()->withErrors(['number' => 'Pengumuman hasil seleksi belum diterbitkan panitia.'])->withInput();
        }

        $registration = Registration::with(['user', 'studentProfile', 'assignedMajor'])
            ->where('number', $validated['number'])
            ->whereHas('studentProfile', fn ($query) => $query->whereDate('birth_date', $validated['birth_date']))
            ->first();

        if (! $registration || ! in_array($registration->status, ['accepted', 'rejected', 'reenrolled'], true)) {
            return back()->withErrors(['number' => 'Data belum tersedia. Periksa nomor pendaftaran dan tanggal lahir, atau pengumuman belum diterbitkan.'])->withInput();
        }

        $reenrollmentDeadline = Schedule::where('kind', 'reenrollment')->value('ends_at');

        return view('public.result', compact('registration', 'reenrollmentDeadline'));
    }
}
