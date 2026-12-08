<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'PPDB SMK Negeri 8 Kota Bekasi')</title>
    <link rel="icon" type="image/png" href="{{ asset('brand/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
    <a class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:bg-white focus:p-3" href="#konten">Lewati ke konten</a>
    <header class="border-b border-school-line bg-white">
        <div class="h-1 bg-school-red"></div>
        <div class="wrap flex min-h-[82px] items-center justify-between gap-5 py-3">
            <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-3">
                <img src="{{ asset('brand/logo.png') }}" alt="Logo SMK Negeri 8 Kota Bekasi" class="h-14 w-auto object-contain sm:h-16">
                <span class="max-w-[210px] text-sm font-bold uppercase leading-tight tracking-wide sm:max-w-none sm:text-base">SMK Negeri 8<br class="sm:hidden"> Kota Bekasi</span>
            </a>
            <nav aria-label="Navigasi utama" class="hidden items-center gap-6 text-sm font-semibold md:flex">
                <a class="hover:text-school-blue" href="{{ route('home') }}#jurusan">Jurusan</a>
                <a class="hover:text-school-blue" href="{{ route('home') }}#alur">Alur & syarat</a>
                <a class="hover:text-school-blue" href="{{ route('home') }}#faq">FAQ</a>
                <a class="hover:text-school-blue" href="{{ route('results.form') }}">Pengumuman</a>
            </nav>
            <details class="relative md:hidden">
                <summary class="flex min-h-11 cursor-pointer items-center border border-school-blue px-3 text-sm font-semibold text-school-blue">Menu</summary>
                <nav aria-label="Navigasi utama" class="absolute right-0 top-full z-20 mt-1 min-w-48 border border-ink bg-white p-2 text-sm font-semibold shadow-sm">
                    <a class="block min-h-11 px-3 py-3 hover:bg-[#EEECE7]" href="{{ route('home') }}#jurusan">Jurusan</a>
                    <a class="block min-h-11 px-3 py-3 hover:bg-[#EEECE7]" href="{{ route('home') }}#alur">Alur & syarat</a>
                    <a class="block min-h-11 px-3 py-3 hover:bg-[#EEECE7]" href="{{ route('home') }}#faq">FAQ</a>
                    <a class="block min-h-11 px-3 py-3 hover:bg-[#EEECE7]" href="{{ route('results.form') }}">Pengumuman</a>
                    @guest<a class="block min-h-11 px-3 py-3 hover:bg-[#EEECE7]" href="{{ route('login') }}">Masuk</a>@endguest
                    @auth
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="block min-h-11 w-full px-3 py-3 text-left hover:bg-[#EEECE7]">Keluar</button>
                        </form>
                    @endauth
                </nav>
            </details>
            <div class="flex shrink-0 items-center gap-2">
                @auth
                    <a class="btn-secondary px-3 sm:px-5" href="{{ route('dashboard') }}">Dashboard</a>
                    <form method="POST" action="{{ route('logout') }}" class="hidden md:block">
                        @csrf
                        <button type="submit" class="btn-secondary px-3 sm:px-5">Keluar</button>
                    </form>
                @else
                    <a class="hidden min-h-11 items-center px-3 text-sm font-semibold text-school-blue sm:inline-flex" href="{{ route('login') }}">Masuk</a>
                    <a class="btn-primary px-3 sm:px-5" href="{{ route('register') }}">Daftar</a>
                @endauth
            </div>
        </div>
    </header>
    <main id="konten">@yield('content')</main>
    <footer class="mt-20 border-t-2 border-ink bg-white">
        <div class="wrap grid gap-8 py-9 md:grid-cols-[1fr_auto]">
            <div class="flex items-start gap-4">
                <img src="{{ asset('brand/logo.png') }}" alt="" class="h-14 w-auto">
                <div>
                    <p class="font-bold">SMK Negeri 8 Kota Bekasi</p>
                    <p class="mt-2 text-sm text-school-muted">Alamat: {{ $settings['school_address'] ?? 'Jl. Bojong Asih No.11' }}</p>
                    <p class="text-sm text-school-muted">Kontak: {{ $settings['school_phone'] ?? '(021) 82436199' }}</p>
                </div>
            </div>
            <p class="text-sm text-school-muted">Informasi PPDB {{ $settings['academic_year'] ?? '2026/2027' }}</p>
        </div>
    </footer>
</body>
</html>
