@extends('layouts.site')
@section('title', 'Pengaturan PPDB')
@section('content')
<section class="wrap max-w-5xl py-9">
    <p class="eyebrow">Panel panitia & admin</p><h1 class="display mt-2 text-4xl">Pengaturan PPDB</h1>
    @if(session('status'))<p class="mt-4 border border-green-800 bg-green-50 p-3 text-sm" role="status">{{ session('status') }}</p>@endif
    @if($errors->any())<p class="mt-4 border border-school-error bg-red-50 p-3 text-sm" role="alert">{{ $errors->first() }}</p>@endif
    <section class="mt-7 border-t-2 border-school-blue bg-white p-5">
        <h2 class="text-xl font-bold">Publikasi hasil seleksi</h2>
        <p class="mt-2 text-sm text-school-muted">Hasil akhir dan catatan panitia akan terlihat oleh siswa dan publik hanya setelah diumumkan di sini.</p>
        <dl class="mt-4 grid gap-3 sm:grid-cols-3">
            <div class="border-l-4 border-green-800 bg-green-50 p-3"><dt class="text-sm">Diterima</dt><dd class="text-2xl font-bold">{{ $selectionSummary['accepted'] }}</dd></div>
            <div class="border-l-4 border-school-red bg-red-50 p-3"><dt class="text-sm">Tidak diterima</dt><dd class="text-2xl font-bold">{{ $selectionSummary['rejected'] }}</dd></div>
            <div class="border-l-4 border-school-orange bg-amber-50 p-3"><dt class="text-sm">Menunggu keputusan</dt><dd class="text-2xl font-bold">{{ $selectionSummary['waiting'] }}</dd></div>
        </dl>
        <div class="mt-5 flex flex-wrap items-center gap-4">
            @if($resultsPublished)
                <span class="inline-flex items-center border border-green-800 bg-green-50 px-3 py-2 text-sm font-bold text-green-900">Hasil Sudah Diumumkan</span>
                @if($resultsPublishedAt)<span class="text-sm text-school-muted">Terakhir diumumkan {{ \Illuminate\Support\Carbon::parse($resultsPublishedAt)->translatedFormat('j F Y, H:i') }}</span>@endif
                <form action="{{ route('staff.results.publication.update') }}" method="POST" onsubmit="return confirm('Tarik dan sembunyikan hasil seleksi dari siswa dan publik?')">@csrf<input type="hidden" name="results_published" value="0"><button class="btn-secondary border-school-error text-school-error" type="submit">Tarik / Sembunyikan Pengumuman</button></form>
            @else
                <span class="text-sm font-semibold text-school-muted">Hasil belum diumumkan.</span>
                <form action="{{ route('staff.results.publication.update') }}" method="POST" onsubmit="return confirm('Umumkan hasil seleksi sekarang? Siswa dan publik akan dapat melihat keputusan panitia.')">@csrf<input type="hidden" name="results_published" value="1"><button class="btn-primary bg-green-800 hover:bg-green-900" type="submit">Umumkan Hasil Seleksi Sekarang</button></form>
            @endif
        </div>
    </section>
    <section class="mt-7 border-t-2 border-ink bg-white p-5">
        <h2 class="text-xl font-bold">Jadwal daftar ulang & informasi masuk sekolah</h2>
        <form action="{{ route('staff.re-registration.settings.update') }}" method="POST" class="mt-4 grid gap-4 sm:grid-cols-2">@csrf
            <div><label for="re_registration_start" class="mb-1 block text-sm font-semibold">Mulai daftar ulang</label><input id="re_registration_start" name="re_registration_start" type="date" value="{{ $settings['re_registration_start'] ?? '' }}" class="field"></div>
            <div><label for="re_registration_end" class="mb-1 block text-sm font-semibold">Batas akhir daftar ulang</label><input id="re_registration_end" name="re_registration_end" type="date" value="{{ $settings['re_registration_end'] ?? '' }}" class="field"></div>
            <div><label for="school_start_date" class="mb-1 block text-sm font-semibold">Tanggal masuk sekolah / awal MPLS</label><input id="school_start_date" name="school_start_date" type="date" value="{{ $settings['school_start_date'] ?? '' }}" class="field"></div>
            <div class="sm:col-span-2"><label for="school_start_notes" class="mb-1 block text-sm font-semibold">Catatan / instruksi masuk sekolah</label><textarea id="school_start_notes" name="school_start_notes" rows="4" maxlength="2000" class="field" placeholder="Informasi seragam, perlengkapan MPLS, dan jam hadir">{{ $settings['school_start_notes'] ?? '' }}</textarea></div>
            <button class="btn-primary sm:col-span-2 sm:justify-self-start" type="submit">Simpan jadwal dan informasi</button>
        </form>
    </section>
    @if(auth()->user()->hasRole('admin'))
    <form action="{{ route('staff.settings.update') }}" method="POST" class="mt-7 border-t-2 border-ink bg-white p-5">@csrf
        <h2 class="text-xl font-bold">Data sekolah dan bobot seleksi</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            @foreach(['school_address' => ['Alamat sekolah', $settings['school_address'] ?? '[ISI DATA]'], 'school_phone' => ['Kontak sekolah', $settings['school_phone'] ?? '[ISI DATA]'], 'academic_year' => ['Tahun ajaran', $settings['academic_year'] ?? '2027'], 'score_weight' => ['Bobot rata-rata rapor', $settings['score_weight'] ?? '1'], 'path_weight' => ['Bobot jalur', $settings['path_weight'] ?? '0']] as $key => $field)
                <div><label class="mb-1 block text-sm font-semibold" for="{{ $key }}">{{ $field[0] }}</label><input id="{{ $key }}" name="{{ $key }}" value="{{ $field[1] }}" class="field" required></div>
            @endforeach
        </div>
        <button class="btn-primary mt-4" type="submit">Simpan pengaturan</button>
    </form>
    <section class="mt-8 border-t-2 border-ink pt-5"><h2 class="text-xl font-bold">Jurusan dan kuota</h2><div class="mt-4 space-y-3">@foreach($majors as $major)<form action="{{ route('staff.majors.quota', $major) }}" method="POST" class="grid gap-3 border border-school-line bg-white p-4 sm:grid-cols-[1fr_auto]">@csrf<div class="space-y-3"><label class="sr-only" for="major-name-{{ $major->id }}">Nama jurusan</label><input id="major-name-{{ $major->id }}" name="name" value="{{ $major->name }}" class="field font-semibold" required><label class="sr-only" for="major-description-{{ $major->id }}">Deskripsi jurusan</label><textarea id="major-description-{{ $major->id }}" name="description" rows="2" class="field" required>{{ $major->description }}</textarea></div><div class="flex items-center gap-2"><label class="sr-only" for="quota-{{ $major->id }}">Kuota</label><input id="quota-{{ $major->id }}" name="quota" type="number" min="0" max="5000" value="{{ $major->quota }}" class="field w-28" required><button class="btn-secondary" type="submit">Simpan</button></div></form>@endforeach</div></section>
    <section class="mt-8 border-t-2 border-ink pt-5"><h2 class="text-xl font-bold">Jalur dan bobot</h2><div class="mt-4 divide-y divide-school-line bg-white">@foreach($paths as $path)<form action="{{ route('staff.paths.update', $path) }}" method="POST" class="grid gap-3 p-4 sm:grid-cols-[1fr_auto]">@csrf<div class="space-y-2"><label class="sr-only" for="path-name-{{ $path->id }}">Nama jalur</label><input id="path-name-{{ $path->id }}" name="name" value="{{ $path->name }}" class="field font-semibold" required><label class="sr-only" for="path-description-{{ $path->id }}">Keterangan jalur</label><textarea id="path-description-{{ $path->id }}" name="description" rows="2" class="field">{{ $path->description }}</textarea></div><div class="flex items-center gap-2"><label class="sr-only" for="weight-{{ $path->id }}">Bobot jalur</label><input id="weight-{{ $path->id }}" name="weight" type="number" step="0.01" min="0" max="100" value="{{ $path->weight }}" class="field w-32" required><button class="btn-secondary" type="submit">Simpan</button></div></form>@endforeach</div></section>
    <section class="mt-8 border-t-2 border-ink pt-5"><h2 class="text-xl font-bold">Jadwal pendaftaran</h2><div class="mt-4 space-y-4">@foreach($schedules as $schedule)<form action="{{ route('staff.schedules.update', $schedule) }}" method="POST" class="grid gap-3 border border-school-line bg-white p-4 sm:grid-cols-2">@csrf<input name="title" value="{{ $schedule->title }}" class="field font-semibold" aria-label="Nama kegiatan"><div><label class="mb-1 block text-xs font-semibold" for="starts-{{ $schedule->id }}">Mulai</label><input id="starts-{{ $schedule->id }}" type="datetime-local" name="starts_at" value="{{ $schedule->starts_at?->format('Y-m-d\TH:i') }}" class="field"></div><div><label class="mb-1 block text-xs font-semibold" for="ends-{{ $schedule->id }}">Selesai</label><input id="ends-{{ $schedule->id }}" type="datetime-local" name="ends_at" value="{{ $schedule->ends_at?->format('Y-m-d\TH:i') }}" class="field"></div><textarea name="description" rows="2" class="field" placeholder="Keterangan">{{ $schedule->description }}</textarea><button class="btn-secondary sm:col-span-2 sm:justify-self-start" type="submit">Simpan jadwal</button></form>@endforeach</div></section>
    <section class="mt-8 border-t-2 border-ink pt-5"><h2 class="text-xl font-bold">Pengumuman informasi situs</h2><form action="{{ route('staff.announcements.create') }}" method="POST" class="mt-4 grid gap-3 border border-school-line bg-white p-4">@csrf<label for="announcement_title" class="text-sm font-semibold">Judul pengumuman</label><input id="announcement_title" name="title" class="field" required><label for="announcement_body" class="text-sm font-semibold">Isi</label><textarea id="announcement_body" name="body" rows="4" class="field" required></textarea><button class="btn-secondary sm:justify-self-start" type="submit">Simpan sebagai draft</button></form>
        @foreach($announcements as $announcement)<div class="mt-3 flex flex-wrap items-center justify-between gap-4 border border-school-line bg-white p-4"><p><strong>{{ $announcement->title }}</strong><br><span class="text-xs">{{ $announcement->is_published ? 'Sudah terbit' : 'Draft' }}</span></p>@unless($announcement->is_published)<form action="{{ route('staff.announcements.publish') }}" method="POST" onsubmit="return confirm('Terbitkan pengumuman informasi ini?')">@csrf<input type="hidden" name="announcement_id" value="{{ $announcement->id }}"><button class="btn-secondary" type="submit">Terbitkan informasi</button></form>@endunless</div>@endforeach
    </section>
    @endif
</section>
@endsection
