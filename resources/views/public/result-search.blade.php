@extends('layouts.site')
@section('title', 'Cari Pengumuman PPDB')
@section('content')
<section class="wrap max-w-3xl py-14">
    <p class="eyebrow">Pengumuman hasil seleksi</p>
    <h1 class="display mt-3 text-4xl sm:text-5xl">Cari hasil pendaftaran</h1>
    <p class="mt-4 text-school-muted">Masukkan nomor pendaftaran dan tanggal lahir sesuai formulir. Data hanya ditampilkan setelah hasil resmi diterbitkan.</p>
    @if(!$announcementPublished || session('announcement_unpublished'))
        <p class="mt-5 border border-school-orange bg-amber-50 p-4 text-sm" role="status">Pengumuman hasil seleksi belum dibuka oleh panitia. Silakan kembali setelah hasil diumumkan secara resmi.</p>
    @endif
    <form action="{{ route('results.search') }}" method="POST" class="mt-8 grid gap-5 border-t-2 border-ink pt-6 sm:grid-cols-2">
        @csrf
        <div><label for="number" class="mb-1 block text-sm font-semibold">Nomor pendaftaran</label><input id="number" name="number" class="field" placeholder="SMK8-2027-0001" value="{{ old('number', request('number')) }}" required></div>
        <div><label for="birth_date" class="mb-1 block text-sm font-semibold">Tanggal lahir</label><input id="birth_date" name="birth_date" type="date" class="field" value="{{ old('birth_date') }}" required></div>
        @error('number')<x-error-message :message="$message" class="sm:col-span-2" />@enderror
        @error('birth_date')<x-error-message :message="$message" class="sm:col-span-2" />@enderror
        <div class="sm:col-span-2"><button class="btn-primary" type="submit">Cari hasil</button></div>
    </form>
</section>
@endsection
