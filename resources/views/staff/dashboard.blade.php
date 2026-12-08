@extends('layouts.site')
@section('title', 'Dashboard Panitia')
@section('content')
<section class="wrap py-9" data-staff-charts>
    <div class="flex flex-wrap items-end justify-between gap-4 border-b-2 border-ink pb-5">
        <div><p class="eyebrow">Panel {{ auth()->user()->hasRole('admin') ? 'admin' : 'panitia' }}</p><h1 class="display mt-2 text-4xl">Ringkasan pendaftaran</h1></div>
        <div class="flex gap-3"><a class="btn-secondary" href="{{ route('staff.registrations') }}">Daftar pendaftar</a><a class="btn-secondary" href="{{ route('staff.export') }}">Ekspor Excel</a><a class="btn-primary" href="{{ route('staff.settings') }}">Pengaturan</a></div>
    </div>
    @if(session('status'))<p class="mt-4 border border-green-800 bg-green-50 p-3 text-sm" role="status">{{ session('status') }}</p>@endif
    <section class="mt-6 flex flex-wrap items-center justify-between gap-4 border-t-2 border-school-blue bg-white p-5">
        <div><h2 class="text-lg font-bold">Publikasi hasil seleksi</h2><p class="mt-1 text-sm text-school-muted">{{ $resultsPublished ? 'Hasil sudah diumumkan.' : 'Hasil belum diumumkan kepada siswa dan publik.' }}</p></div>
        @if($resultsPublished)
            <span class="inline-flex items-center border border-green-800 bg-green-50 px-3 py-2 text-sm font-bold text-green-900">Hasil Sudah Diumumkan</span>
            <form action="{{ route('staff.results.publication.update') }}" method="POST" onsubmit="return confirm('Tarik dan sembunyikan hasil seleksi dari siswa dan publik?')">@csrf<input type="hidden" name="results_published" value="0"><button class="btn-secondary border-school-error text-school-error" type="submit">Tarik / Sembunyikan Pengumuman</button></form>
        @else
            <form action="{{ route('staff.results.publication.update') }}" method="POST" onsubmit="return confirm('Umumkan hasil seleksi sekarang? Siswa dan publik akan dapat melihat keputusan panitia.')">@csrf<input type="hidden" name="results_published" value="1"><button class="btn-primary bg-green-800 hover:bg-green-900" type="submit">Umumkan Hasil Seleksi Sekarang</button></form>
        @endif
    </section>
    <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="border-l-4 border-school-blue bg-white p-4"><p class="text-sm text-school-muted">Total pendaftar</p><p class="mt-1 text-3xl font-bold tabular-nums">{{ $total }}</p></div>
        @foreach(['submitted' => 'Menunggu verifikasi', 'revision' => 'Perlu perbaikan', 'verified' => 'Terverifikasi'] as $status => $label)
            <div class="border-l-4 border-school-orange bg-white p-4"><p class="text-sm text-school-muted">{{ $label }}</p><p class="mt-1 text-3xl font-bold tabular-nums">{{ $statusCounts[$status] ?? 0 }}</p></div>
        @endforeach
    </div>
    <div class="mt-8 grid gap-6 lg:grid-cols-3">
        <section class="border-t-2 border-school-blue bg-white p-4"><h2 class="font-bold">Menurut status</h2><div class="mt-4 h-56"><canvas id="chart-status" aria-label="Grafik jumlah pendaftar per status"></canvas></div></section>
        <section class="border-t-2 border-school-red bg-white p-4"><h2 class="font-bold">Pilihan jurusan (1 & 2)</h2><div class="mt-4 h-56"><canvas id="chart-majors" aria-label="Grafik pendaftar per jurusan"></canvas></div></section>
        <section class="border-t-2 border-major-akl bg-white p-4"><h2 class="font-bold">Menurut jalur</h2><div class="mt-4 h-56"><canvas id="chart-paths" aria-label="Grafik pendaftar per jalur"></canvas></div></section>
    </div>
    <script id="staff-status-data" type="application/json">@json($statusCounts->map(fn ($total, $status) => ['label' => \App\Models\Registration::STATUSES[$status] ?? $status, 'total' => $total])->values())</script>
    <script id="staff-major-data" type="application/json">@json($majorCounts->map(fn ($major) => ['label' => $major->code, 'total' => $major->first_choice_registrations_count + $major->second_choice_registrations_count])->values())</script>
    <script id="staff-path-data" type="application/json">@json($pathCounts->map(fn ($path) => ['label' => $path->name, 'total' => $path->registrations_count])->values())</script>
    <div class="mt-10 border-t-2 border-ink pt-5">
        <div class="flex items-center justify-between gap-4"><h2 class="display text-2xl">Pendaftar terbaru</h2><a href="{{ route('staff.registrations') }}" class="font-semibold text-school-blue underline">Lihat semua</a></div>
        <div class="mt-4 overflow-x-auto bg-white">
            <table class="w-full min-w-[700px] text-left text-sm">
                <thead class="border-b border-ink bg-[#EEECE7]"><tr><th class="p-3">Nomor</th><th class="p-3">Nama</th><th class="p-3">Pilihan pertama</th><th class="p-3">Status</th><th class="p-3">Dikirim</th></tr></thead>
                <tbody class="divide-y divide-school-line">@forelse($recent as $registration)<tr><td class="p-3 font-mono">{{ $registration->number ?? 'Draft' }}</td><td class="p-3"><a class="font-semibold text-school-blue underline" href="{{ route('staff.registrations.show', $registration) }}">{{ $registration->user->name }}</a></td><td class="p-3">{{ $registration->firstMajor?->code ?? '—' }}</td><td class="p-3"><x-status-label :status="$registration->status" /></td><td class="p-3">{{ $registration->submitted_at?->format('d/m/Y H:i') ?? '—' }}</td></tr>@empty<tr><td colspan="5" class="p-5 text-center text-school-muted">Belum ada pendaftar.</td></tr>@endforelse</tbody>
            </table>
        </div>
    </div>
    <section class="mt-9 border-t-2 border-ink pt-5">
        <h2 class="display text-2xl">Aktivitas panitia terbaru</h2>
        <ul class="mt-4 divide-y divide-school-line bg-white">
            @forelse($recentActivities as $activity)
                <li class="flex flex-wrap justify-between gap-3 p-3 text-sm"><span><strong>{{ $activity->user?->name ?? 'Sistem' }}</strong> · {{ str_replace('_', ' ', $activity->action) }}</span><time class="text-school-muted" datetime="{{ $activity->created_at->toIso8601String() }}">{{ $activity->created_at->format('d/m/Y H:i') }}</time></li>
            @empty
                <li class="p-4 text-sm text-school-muted">Belum ada aktivitas panitia.</li>
            @endforelse
        </ul>
    </section>
    @if(auth()->user()->hasRole('admin'))
        <form action="{{ route('staff.selection.run') }}" method="POST" class="mt-8 border-t-2 border-school-red pt-5" onsubmit="return confirm('Hitung rekomendasi skor dan peringkat?')">
            @csrf
            <p class="text-sm text-school-muted">Perhitungan skor dan peringkat hanya menjadi rekomendasi. Keputusan diterima, tidak diterima, cadangan, atau menunggu seleksi ditetapkan manual pada detail pendaftar.</p>
            <button type="submit" class="btn-secondary mt-3">Hitung rekomendasi</button>
        </form>
    @endif
</section>
@endsection
