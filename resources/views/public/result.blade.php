@extends('layouts.site')
@section('title', 'Hasil Seleksi - '.$registration->number)
@section('content')
<section class="wrap max-w-3xl py-14">
    <p class="eyebrow">Hasil seleksi PPDB</p>
    <h1 class="display mt-2 text-4xl">Nomor {{ $registration->number }}</h1>
    <div class="mt-7 border-2 border-ink bg-white p-6 sm:p-8">
        <p class="text-sm text-school-muted">Nama calon siswa</p>
        <p class="mt-1 text-xl font-bold">{{ $registration->user->name }}</p>
        <p class="mt-6 text-sm text-school-muted">Hasil seleksi</p>
        @if($registration->status === 'accepted')
            <p class="mt-1 text-3xl font-bold text-green-900">Diterima</p>
            <p class="mt-3">Kompetensi keahlian: <strong>{{ $registration->assignedMajor?->name ?? '[ISI DATA]' }}</strong></p>
            <p class="mt-5 border-t border-school-line pt-4 text-sm">Langkah berikutnya: masuk ke dashboard untuk menyelesaikan daftar ulang sebelum <strong>{{ $reenrollmentDeadline ? \Illuminate\Support\Carbon::parse($reenrollmentDeadline)->translatedFormat('j F Y') : '[ISI TANGGAL BATAS]' }}</strong>.</p>
        @elseif($registration->status === 'reenrolled')
            <p class="mt-1 text-3xl font-bold text-school-blue">Daftar ulang selesai</p>
            <p class="mt-3">Kompetensi keahlian: <strong>{{ $registration->assignedMajor?->name ?? '[ISI DATA]' }}</strong></p>
        @else
            <p class="mt-1 text-3xl font-bold text-school-error">Belum diterima</p>
            <p class="mt-3 text-sm text-school-muted">Terima kasih telah mengikuti proses seleksi PPDB SMK Negeri 8 Kota Bekasi.</p>
        @endif
    </div>
</section>
@endsection
