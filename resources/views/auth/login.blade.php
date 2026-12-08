@extends('layouts.site')
@section('title', 'Masuk ke PPDB')
@section('content')
<section class="wrap max-w-xl py-12">
    <p class="eyebrow">Portal PPDB</p>
    <h1 class="display mt-2 text-4xl">Masuk ke akun</h1>
    @if(session('status'))<p class="mt-4 border border-green-800 bg-green-50 p-3 text-sm">{{ session('status') }}</p>@endif
    <form method="POST" action="{{ route('login') }}" class="mt-7 grid gap-5 border-t-2 border-ink pt-6">
        @csrf
        <div><label for="email" class="mb-1 block text-sm font-semibold">Email</label><input id="email" name="email" type="email" autocomplete="username" class="field" value="{{ old('email') }}" required autofocus>@error('email')<x-error-message :message="$message" />@enderror</div>
        <div><label for="password" class="mb-1 block text-sm font-semibold">Kata sandi</label><input id="password" name="password" type="password" autocomplete="current-password" class="field" required>@error('password')<x-error-message :message="$message" />@enderror</div>
        <label class="flex min-h-11 items-center gap-3 text-sm"><input name="remember" type="checkbox" class="h-5 w-5 border-gray-500 text-school-blue focus:ring-school-blue"> Ingat saya</label>
        <div class="flex flex-wrap items-center gap-4"><button class="btn-primary" type="submit">Masuk</button><a href="{{ route('password.request') }}" class="text-sm font-semibold text-school-blue underline">Lupa kata sandi?</a></div>
    </form>
</section>
@endsection
