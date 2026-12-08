@extends('layouts.site')
@section('title', 'Hasil Seleksi - '.$registration->number)
@section('content')
@php
    $reRegistrationPeriod = $reRegistrationStart && $reRegistrationEnd
        ? ' pada periode '.\Illuminate\Support\Carbon::parse($reRegistrationStart)->translatedFormat('j F Y').' sampai '.\Illuminate\Support\Carbon::parse($reRegistrationEnd)->translatedFormat('j F Y')
        : ' setelah periode daftar ulang ditetapkan panitia';
@endphp
<section class="wrap max-w-3xl py-14">
    <p class="eyebrow">Hasil seleksi PPDB</p>
    @unless($announcementPublished)
        <h1 class="display mt-2 text-4xl">Pengumuman belum dibuka</h1>
        <p class="mt-5 border border-school-orange bg-amber-50 p-4 text-sm" role="status">Pengumuman hasil seleksi belum dibuka oleh panitia.</p>
    @else
    <h1 class="display mt-2 text-4xl">Nomor {{ $registration->number }}</h1>
    <div class="mt-7 border-2 border-ink bg-white p-6 sm:p-8">
        <p class="text-sm text-school-muted">Nama calon siswa</p>
        <p class="mt-1 text-xl font-bold">{{ $registration->user->name }}</p>
        <p class="mt-6 text-sm text-school-muted">Hasil seleksi</p>
        @if($registration->selection_status === 'accepted')
            <p class="mt-1 text-3xl font-bold text-green-900">Diterima</p>
            @if($registration->assignedMajor)<p class="mt-3">Kompetensi keahlian: <strong>{{ $registration->assignedMajor->name }}</strong></p>@endif
            @if($registration->status === 'reenrolled')
                <p class="mt-5 border-t border-school-line pt-4 text-sm">Daftar ulang telah selesai dicatat oleh panitia.</p>
            @else
                <p class="mt-5 border-t border-school-line pt-4 text-sm">Langkah berikutnya: masuk ke dashboard untuk menyelesaikan daftar ulang{{ $reRegistrationPeriod }}.</p>
            @endif
        @elseif($registration->selection_status === 'waitlisted')
            <p class="mt-1 text-3xl font-bold text-school-orange">Cadangan</p>
            <p class="mt-3 text-sm text-school-muted">Panitia akan menyampaikan informasi berikutnya jika tersedia.</p>
        @elseif($registration->selection_status === 'pending')
            <p class="mt-1 text-3xl font-bold text-school-blue">Menunggu Seleksi</p>
        @else
            <p class="mt-1 text-3xl font-bold text-school-error">Tidak Diterima</p>
            <p class="mt-3 text-sm text-school-muted">Terima kasih telah mengikuti proses seleksi PPDB SMK Negeri 8 Kota Bekasi.</p>
        @endif
        @if($registration->selection_note)<div class="mt-5 border-t border-school-line pt-4"><p class="text-sm font-bold">Catatan panitia</p><p class="mt-2 whitespace-pre-line text-sm">{{ $registration->selection_note }}</p></div>@endif
        @if($registration->selection_status === 'accepted')
            <div class="mt-5 border-t border-school-line pt-4">
                <p class="text-sm font-bold">Tanggal masuk sekolah / awal MPLS</p>
                <p class="mt-2">{{ $schoolStartDate ? \Illuminate\Support\Carbon::parse($schoolStartDate)->translatedFormat('l, j F Y') : 'Akan diumumkan panitia' }}</p>
                @if($schoolStartNotes)<p class="mt-2 whitespace-pre-line text-sm">{{ $schoolStartNotes }}</p>@endif
            </div>
        @endif
        <button type="button" onclick="window.print()" class="btn-secondary mt-6 print:hidden">Cetak bukti hasil seleksi</button>
    </div>
    @endunless
</section>
@endsection
