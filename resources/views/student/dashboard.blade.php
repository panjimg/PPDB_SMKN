@extends('layouts.site')
@section('title', 'Dashboard Calon Siswa')
@section('content')
<section class="wrap py-10">
    <p class="eyebrow">Portal calon siswa</p>
    <h1 class="display mt-2 text-4xl">Halo, {{ auth()->user()->name }}</h1>
    @if(session('status'))<p class="mt-5 border border-green-800 bg-green-50 p-3 text-sm" role="status">{{ session('status') }}</p>@endif
    @php
        $status = $registration?->status ?? 'draft';
        $explanations = [
            'draft' => ['Lengkapi formulir dan berkas, lalu kirim sebelum pendaftaran ditutup.', 'Lengkapi formulir'],
            'submitted' => ['Panitia sedang memeriksa berkasmu. Biasanya 1–2 hari kerja.', 'Pantau dashboard ini untuk melihat hasil pemeriksaan.'],
            'revision' => ['Ada berkas yang perlu diperbaiki. Baca catatan panitia di bawah.', 'Perbaiki berkas yang ditandai'],
            'verified' => ['Berkas sudah terverifikasi. Tunggu pengumuman resmi.', 'Periksa pengumuman pada tanggal yang dijadwalkan.'],
            'accepted' => ['Selamat, kamu diterima. Selesaikan daftar ulang sebelum batas waktu.', 'Selesaikan daftar ulang'],
            'rejected' => ['Hasil seleksi sudah diumumkan. Terima kasih sudah mendaftar.', 'Lihat pengumuman resmi'],
            'reenrolled' => ['Daftar ulangmu sudah selesai dicatat.', 'Simpan bukti pendaftaran untuk arsip.'],
        ];
    @endphp
    <div class="mt-7 grid gap-8 lg:grid-cols-[1.4fr_.6fr]">
        <div class="border-2 border-ink bg-white p-5 sm:p-7">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-sm text-school-muted">Status pendaftaran</p>
                    <div class="mt-2"><x-status-label :status="$status" /></div>
                </div>
                @if($registration?->number)<p class="font-mono text-lg font-bold tabular-nums">{{ $registration->number }}</p>@endif
            </div>
            <p class="mt-5 max-w-2xl">{{ $explanations[$status][0] }}</p>
            <p class="mt-2 text-sm text-school-muted">Langkah berikutnya: {{ $explanations[$status][1] }} @if($status === 'accepted') Batas daftar ulang: {{ $reenrollmentDeadline ? \Illuminate\Support\Carbon::parse($reenrollmentDeadline)->translatedFormat('j F Y') : '[ISI TANGGAL BATAS]' }}.@endif</p>
            @if(in_array($status, ['draft', 'revision'], true))
                <a class="btn-primary mt-6" href="{{ route('student.form') }}">{{ $status === 'revision' ? 'Buka perbaikan' : 'Lanjutkan formulir' }}</a>
            @elseif($registration?->number)
                <div class="mt-6 flex flex-wrap gap-3">
                    <a class="btn-secondary" href="{{ route('student.proof') }}">Unduh bukti PDF</a>
                    <a class="btn-secondary" target="_blank" rel="noopener" href="https://wa.me/?text={{ urlencode('Nomor pendaftaran PPDB SMK Negeri 8 Kota Bekasi: '.$registration->number) }}">Bagikan nomor lewat WhatsApp</a>
                </div>
            @endif
            @if($status === 'accepted')
                <form method="POST" action="{{ route('student.reenroll') }}" class="mt-6 border-t border-school-line pt-5" onsubmit="return confirm('Konfirmasi bahwa kamu ingin menyelesaikan daftar ulang?')">
                    @csrf
                    <button class="btn-primary" type="submit">Selesaikan daftar ulang</button>
                </form>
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
