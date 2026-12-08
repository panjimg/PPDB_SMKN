@extends('layouts.site')
@section('title', 'Dashboard Calon Siswa')
@section('content')
<section class="wrap py-10">
    <p class="eyebrow">Portal calon siswa</p>
    <h1 class="display mt-2 text-4xl">Halo, {{ auth()->user()->name }}</h1>
    @if(session('status'))<p class="mt-5 border border-green-800 bg-green-50 p-3 text-sm" role="status">{{ session('status') }}</p>@endif
    @php
        $registrationStatus = $registration?->status ?? 'draft';
        $hasPublishedResult = $announcementPublished && $registration?->selection_status !== null;
        $status = $hasPublishedResult
            ? ($registrationStatus === 'reenrolled' ? 'reenrolled' : $registration->selection_status)
            : ($registrationStatus === 'reenrolled' ? 'verified' : $registrationStatus);
        $reRegistrationStatus = $registration?->re_registration_status ?? 'pending';
        $explanations = [
            'draft' => ['Lengkapi formulir dan berkas, lalu kirim sebelum pendaftaran ditutup.', 'Lengkapi formulir'],
            'submitted' => ['Panitia sedang memeriksa berkasmu. Biasanya 1–2 hari kerja.', 'Pantau dashboard ini untuk melihat hasil pemeriksaan.'],
            'revision' => ['Ada berkas yang perlu diperbaiki. Baca catatan panitia di bawah.', 'Perbaiki berkas yang ditandai'],
            'verified' => ['Berkas sudah terverifikasi. Proses seleksi sedang berlangsung atau menunggu jadwal pengumuman resmi dari panitia.', 'Pantau dashboard ini setelah hasil diumumkan.'],
            'accepted' => ['Selamat, kamu diterima. Selesaikan daftar ulang sebelum batas waktu.', 'Selesaikan daftar ulang'],
            'rejected' => ['Hasil seleksi telah diumumkan. Terima kasih sudah mendaftar.', 'Lihat catatan panitia di bawah.'],
            'waitlisted' => ['Kamu tercatat sebagai pendaftar cadangan. Pantau informasi resmi dari panitia.', 'Tunggu informasi lanjutan dari panitia.'],
            'pending' => ['Keputusan seleksi untuk pendaftaranmu masih menunggu penetapan panitia.', 'Pantau dashboard ini untuk pembaruan.'],
            'reenrolled' => ['Daftar ulangmu sudah selesai dicatat.', 'Simpan bukti pendaftaran untuk arsip.'],
        ];
    @endphp
    <div class="mt-7 grid gap-8 lg:grid-cols-[1.4fr_.6fr]">
        <div class="border-2 border-ink bg-white p-5 sm:p-7">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-sm text-school-muted">{{ $hasPublishedResult ? 'Hasil seleksi' : 'Status pendaftaran' }}</p>
                    <div class="mt-2">
                        @if(!$announcementPublished && $registrationStatus === 'verified')
                            <span class="inline-flex min-h-8 items-center border border-blue-900 bg-blue-100 px-2.5 text-xs font-bold text-blue-900">Menunggu Pengumuman Resmi dari Panitia</span>
                        @else
                            <x-status-label :status="$status" />
                        @endif
                    </div>
                </div>
                @if($registration?->number)<p class="font-mono text-lg font-bold tabular-nums">{{ $registration->number }}</p>@endif
            </div>
            <p class="mt-5 max-w-2xl">{{ $explanations[$status][0] }}</p>
            <p class="mt-2 text-sm text-school-muted">Langkah berikutnya: {{ $explanations[$status][1] }}</p>
            @if($hasPublishedResult && $registration->assignedMajor)<p class="mt-3 text-sm">Jurusan yang diterima: <strong>{{ $registration->assignedMajor->name }}</strong></p>@endif
            @if($hasPublishedResult && $registration->selection_note)<div class="mt-4 border-t border-school-line pt-4"><p class="text-sm font-bold">Catatan panitia</p><p class="mt-2 whitespace-pre-line text-sm">{{ $registration->selection_note }}</p></div>@endif
            @if(in_array($status, ['draft', 'revision'], true))
                <a class="btn-primary mt-6" href="{{ route('student.form') }}">{{ $status === 'revision' ? 'Buka perbaikan' : 'Lanjutkan formulir' }}</a>
            @elseif($registration?->number)
                <div class="mt-6 flex flex-wrap gap-3">
                    <a class="btn-secondary" href="{{ route('student.proof') }}">{{ $hasPublishedResult && $registration->selection_status === 'accepted' ? 'Unduh bukti kelulusan PDF' : 'Unduh bukti pendaftaran PDF' }}</a>
                    <a class="btn-secondary" target="_blank" rel="noopener" href="https://wa.me/?text={{ urlencode('Nomor pendaftaran PPDB SMK Negeri 8 Kota Bekasi: '.$registration->number) }}">Bagikan nomor lewat WhatsApp</a>
                </div>
            @endif
        </div>
        <aside class="border-t-2 border-school-blue bg-[#F0F1F7] p-5">
            <h2 class="text-lg font-bold">Data pendaftaran</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div><dt class="text-school-muted">Nama</dt><dd class="font-semibold">{{ auth()->user()->name }}</dd></div>
                <div><dt class="text-school-muted">NISN</dt><dd class="font-semibold">{{ auth()->user()->nisn }}</dd></div>
                @if($registration?->firstMajor)
                    <div><dt class="text-school-muted">Pilihan pertama</dt><dd class="font-semibold">{{ $registration->firstMajor->name }}</dd></div>
                @endif
                @if($registration?->path)
                    <div><dt class="text-school-muted">Jalur</dt><dd class="font-semibold">{{ $registration->path->name }}</dd></div>
                @endif
            </dl>
        </aside>
    </div>
    @if($hasPublishedResult && $registration->selection_status === 'accepted')
        <section class="mt-8 border-t-4 border-school-blue bg-white p-5 sm:p-7" aria-labelledby="reenrollment-title">
            <p class="eyebrow">Tahap berikutnya</p>
            <h2 id="reenrollment-title" class="display mt-2 text-3xl">Tahap Daftar Ulang</h2>
            <p class="mt-2 text-sm text-school-muted">Periode daftar ulang: <strong>{{ $reRegistrationStart ? \Illuminate\Support\Carbon::parse($reRegistrationStart)->translatedFormat('j F Y') : 'Belum ditetapkan' }}</strong> sampai <strong>{{ $reRegistrationEnd ? \Illuminate\Support\Carbon::parse($reRegistrationEnd)->translatedFormat('j F Y') : 'Belum ditetapkan' }}</strong>.</p>
            <p class="mt-3">Status: <strong>{{ \App\Models\Registration::RE_REGISTRATION_STATUSES[$reRegistrationStatus] ?? 'Belum daftar ulang' }}</strong></p>
            @if($reRegistrationStatus === 'submitted')
                <p class="mt-3 border-l-4 border-school-orange bg-amber-50 p-3 text-sm">Pengajuan daftar ulang sudah dikirim dan sedang menunggu verifikasi panitia.</p>
            @elseif($reRegistrationStatus === 'rejected')
                <p class="mt-3 border-l-4 border-school-error bg-red-50 p-3 text-sm">Pengajuan perlu diperbaiki: {{ $registration->re_registration_note }}</p>
            @elseif($reRegistrationStatus === 'verified')
                <div class="mt-5 border-t border-school-line pt-5">
                    <h3 class="text-xl font-bold">Informasi resmi masuk sekolah / MPLS</h3>
                    <p class="mt-2">Jurusan: <strong>{{ $registration->assignedMajor?->name ?? '—' }}</strong></p>
                    <p class="mt-2">Tanggal masuk: <strong>{{ $schoolStartDate ? \Illuminate\Support\Carbon::parse($schoolStartDate)->translatedFormat('l, j F Y') : 'Akan diumumkan panitia' }}</strong></p>
                    @if($schoolStartNotes)<p class="mt-3 whitespace-pre-line text-sm">{{ $schoolStartNotes }}</p>@endif
                </div>
            @elseif($reRegistrationWindowOpen)
                <form method="POST" action="{{ route('student.reenroll') }}" class="mt-5 border-t border-school-line pt-5" onsubmit="return confirm('Kirim pengajuan daftar ulang kepada panitia untuk diverifikasi?')">
                    @csrf
                    <button class="btn-primary" type="submit">Konfirmasi Daftar Ulang</button>
                </form>
            @else
                <p class="mt-3 text-sm text-school-muted">Daftar ulang belum dibuka atau periode pendaftaran ulang telah berakhir.</p>
            @endif
        </section>
    @endif
    @if($status === 'revision')
        <section class="mt-8 border-2 border-amber-700 bg-amber-50 p-5" aria-labelledby="revision-title">
            <h2 id="revision-title" class="text-lg font-bold">Berkas yang perlu diperbaiki</h2>
            <ul class="mt-3 space-y-2">
                @foreach($registration->documents->where('verification_status', 'rejected') as $document)
                    <li class="border-t border-amber-300 pt-2 text-sm"><strong>{{ str_replace('_', ' ', strtoupper($document->type)) }}</strong> — {{ $document->review_note }}</li>
                @endforeach
            </ul>
            @if($registration->documents->where('verification_status', 'rejected')->isEmpty())
                <p class="mt-3 text-sm">Berkas perbaikan sudah dikirim dan sedang diperiksa panitia.</p>
            @endif
            <a class="mt-4 inline-block font-semibold text-school-blue underline" href="{{ route('student.form') }}#unggah">Langsung ke perbaikan berkas</a>
        </section>
    @endif
</section>
@endsection
