@extends('layouts.site')
@section('title', 'Buat Akun PPDB')
@section('content')
<section class="wrap max-w-2xl py-12">
    <p class="eyebrow">Akun calon siswa</p>
    <h1 class="display mt-2 text-4xl">Buat akun pendaftaran</h1>
    <p class="mt-3 text-school-muted">Gunakan alamat email yang bisa dibuka. Kami mengirim tautan verifikasi ke email tersebut.</p>
    <form method="POST" action="{{ route('register') }}" class="mt-7 grid gap-5 border-t-2 border-ink pt-6 sm:grid-cols-2">
        @csrf
        <div class="sm:col-span-2"><label for="name" class="mb-1 block text-sm font-semibold">Nama lengkap</label><input id="name" name="name" class="field" value="{{ old('name') }}" autocomplete="name" required autofocus>@error('name')<x-error-message :message="$message" />@enderror</div>
        <div><label for="nisn" class="mb-1 block text-sm font-semibold">NISN (10 angka)</label><input id="nisn" name="nisn" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" class="field" value="{{ old('nisn') }}" required>@error('nisn')<x-error-message :message="$message" />@enderror</div>
        <div><label for="phone" class="mb-1 block text-sm font-semibold">Nomor HP</label><input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" class="field" value="{{ old('phone') }}" required>@error('phone')<x-error-message :message="$message" />@enderror</div>
        <div class="sm:col-span-2"><label for="email" class="mb-1 block text-sm font-semibold">Email aktif</label><input id="email" name="email" type="email" autocomplete="email" class="field" value="{{ old('email') }}" required>@error('email')<x-error-message :message="$message" />@enderror</div>
        <div><label for="password" class="mb-1 block text-sm font-semibold">Kata sandi</label><input id="password" name="password" type="password" autocomplete="new-password" class="field" required>@error('password')<x-error-message :message="$message" />@enderror</div>
        <div><label for="password_confirmation" class="mb-1 block text-sm font-semibold">Ulangi kata sandi</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="field" required></div>
        <div class="sm:col-span-2"><button class="btn-primary w-full sm:w-auto" type="submit">Buat akun</button> <a class="ml-3 text-sm font-semibold text-school-blue underline" href="{{ route('login') }}">Sudah punya akun? Masuk</a></div>
    </form>
</section>
@endsection
