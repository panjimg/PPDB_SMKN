@extends('layouts.site')

@section('title', 'PPDB SMK Negeri 8 Kota Bekasi')

@section('content')
@php
    $registrationSchedule = $schedules->firstWhere('kind', 'registration');
    $countdownPhase = $registrationSchedule?->starts_at && now()->lt($registrationSchedule->starts_at) ? 'opening' : 'closing';
    $countdownTarget = $countdownPhase === 'opening' ? $registrationSchedule?->starts_at : $registrationSchedule?->ends_at;
@endphp
<section class="wrap grid gap-8 py-8 md:grid-cols-12 md:items-stretch md:py-12">
    <div class="md:col-span-7 md:order-2">
        <div class="photo-slot h-full min-h-[280px] md:min-h-[490px] md:aspect-auto" role="img" aria-label="Foto: siswa SMK Negeri 8 sedang praktik di ruang kejuruan">
            <img src="{{ asset('brand/upacara.png') }}"alt="Siswa SMK Negeri 8 sedang praktik di ruang kejuruan"class="h-full w-full object-cover"/>
        </div>
    </div>
    <div class="flex flex-col justify-center border-l-4 border-school-red pl-5 md:col-span-5 md:order-1 md:pl-8">
        <p class="eyebrow">Penerimaan Peserta Didik Baru <span class="ml-2 inline-block bg-school-red px-2 py-1 text-white">{{ $settings['academic_year'] ?? '[ISI DATA]' }}</span></p>
        <h1 class="display mt-4 text-[clamp(2.5rem,5.5vw,5rem)]">Pendaftaran SMK Negeri 8 Kota Bekasi</h1>
        <p class="mt-5 max-w-lg text-lg leading-relaxed text-school-muted">
            Pendaftaran {{ $settings['academic_year'] ?? '[ISI DATA]' }}:
            <strong class="text-ink">{{ $registrationSchedule?->starts_at?->translatedFormat('j F') ?? '[ISI DATA]' }}</strong>
            sampai
            <strong class="text-ink">{{ $registrationSchedule?->ends_at?->translatedFormat('j F Y') ?? '[ISI DATA]' }}</strong>.
        </p>
        @if($countdownTarget)
            <p class="mt-4 border-l-2 border-school-orange pl-3 text-sm font-semibold" x-data="scheduleCountdown('{{ $countdownTarget->toIso8601String() }}', '{{ $countdownPhase }}')">
                <span>{{ $countdownPhase === 'opening' ? 'Pendaftaran dibuka dalam' : 'Waktu tersisa' }}:</span>
                <span class="tabular-nums text-school-blue" x-text="remaining" aria-live="polite"></span>
            </p>
        @else
            <p class="mt-4 border-l-2 border-school-orange pl-3 text-sm font-semibold">Status jadwal: {{ $registrationSchedule?->starts_at && $registrationSchedule?->ends_at ? 'Pendaftaran ditutup' : '[ISI JADWAL]' }}</p>
        @endif
        <div class="mt-7 flex flex-wrap items-center gap-4">
            <x-action-button href="{{ route('register') }}">Daftar sekarang</x-action-button>
            <a class="text-sm font-semibold text-school-blue underline underline-offset-4" href="#alur">Lihat langkah pendaftaran</a>
        </div>
        <p class="mt-6 border-t border-school-line pt-4 text-sm text-school-muted">Alamat sekolah: {{ $settings['school_address'] ?? '[ISI DATA]' }}</p>
    </div>
</section>

<section class="bg-school-blue text-white">
    <div class="wrap grid gap-5 py-5 sm:grid-cols-3">
        <p><span class="block text-xs uppercase tracking-wider text-white/75">Pendaftaran</span><strong>{{ $registrationSchedule?->starts_at?->translatedFormat('j M') ?? '[ISI DATA]' }} – {{ $registrationSchedule?->ends_at?->translatedFormat('j M Y') ?? '[ISI DATA]' }}</strong></p>
        <p><span class="block text-xs uppercase tracking-wider text-white/75">Pilihan program</span><strong>{{ $majors->count() }} kompetensi keahlian</strong></p>
        <p><span class="block text-xs uppercase tracking-wider text-white/75">Kuota tersedia</span><strong>{{ $majors->sum('quota') > 0 ? $majors->sum('quota').' kursi seluruh jurusan' : 'Belum ditetapkan' }}</strong></p>
    </div>
</section>

<section id="jurusan" class="wrap scroll-mt-8 py-16">
    <div class="grid gap-5 border-b-2 border-ink pb-6 sm:grid-cols-[1fr_2fr] sm:items-end">
        <p class="eyebrow">Pilih bidang yang kamu minati</p>
        <h2 class="display text-4xl sm:text-5xl">Enam kompetensi keahlian</h2>
    </div>
    @forelse($majors as $index => $major)
        <x-major-row :major="$major" :index="$index" />
    @empty
        <p class="py-8 text-school-muted">Informasi jurusan sedang disiapkan panitia.</p>
    @endforelse
</section>

<section id="alur" class="scroll-mt-8 border-y-2 border-ink bg-white py-16">
    <div class="wrap grid gap-10 md:grid-cols-[.8fr_1.2fr]">
        <div>
            <p class="eyebrow">Satu per satu, tidak perlu terburu-buru</p>
            <h2 class="display mt-3 text-4xl sm:text-5xl">Alur pendaftaran</h2>
            <p class="mt-5 text-school-muted">Siapkan data dan berkas sebelum mulai. Kamu bisa menyimpan formulir sebagai draft dan melanjutkan lagi.</p>
            <h3 class="mt-9 text-xl font-bold">Syarat berkas</h3>
            <ul class="mt-4 space-y-3 text-sm">
                @foreach(['Kartu Keluarga (KK) yang terbaca jelas', 'Akta kelahiran', 'Rapor semester 1 sampai 5', 'Pas foto ukuran 3×4', 'Dokumen tambahan sesuai jalur yang dipilih'] as $requirement)
                    <li class="flex gap-3"><span aria-hidden="true" class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center border border-school-blue text-xs text-school-blue">✓</span>{{ $requirement }}</li>
                @endforeach
            </ul>
            <button type="button" onclick="window.print()" class="btn-secondary mt-5 print:hidden">Cetak daftar syarat</button>
        </div>
        <ol class="border-l-2 border-school-blue pl-6">
            @php($steps = [['Buat akun', 'Gunakan email aktif, NISN, dan nomor HP.'], ['Isi formulir', 'Lengkapi biodata, pilih jalur dan dua jurusan berbeda.'], ['Unggah berkas', 'Foto atau pindai dokumen dengan tulisan yang terbaca.'], ['Kirim & periksa hasil', 'Panitia memeriksa berkas. Pantau status di dashboard.']])
            @foreach($steps as $index => $step)
                <li class="relative pb-8 last:pb-0">
                    <span class="absolute -left-[2.05rem] flex h-8 w-8 items-center justify-center border-2 border-school-blue bg-white text-sm font-bold text-school-blue">{{ $index + 1 }}</span>
                    <h3 class="font-bold">{{ $step[0] }}</h3>
                    <p class="mt-1 text-sm text-school-muted">{{ $step[1] }}</p>
                    <p class="mt-2 text-xs font-semibold text-school-blue">{{ $schedules->get($index)?->starts_at?->translatedFormat('j F Y') ?? '[ISI TANGGAL]' }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>

<section class="wrap grid gap-10 py-16 md:grid-cols-2">
    <div>
        <p class="eyebrow">Yang sering ditanyakan</p>
        <h2 id="faq" class="display mt-3 text-4xl">FAQ untuk siswa & orang tua</h2>
    </div>
    <div class="divide-y divide-school-line border-y border-school-line">
        @foreach([
            ['Bagaimana kalau berkas saya kurang?', 'Simpan draft dulu. Formulir baru dikirim setelah semua berkas wajib tersedia. Jika panitia meminta perbaikan, alasan dan nama berkas akan muncul di dashboard.'],
            ['Saya salah mengisi data, apakah bisa diperbaiki?', 'Sebelum dikirim, data masih bisa diubah. Setelah dikirim, data terkunci dan hanya dapat diperbarui pada bagian yang diminta panitia.'],
            ['KK saya belum diperbarui, apakah tetap bisa mendaftar?', 'Unggah dokumen yang tersedia dan tanyakan ke panitia melalui kontak resmi sekolah untuk memastikan berkas pengganti yang dapat diterima.'],
            ['Bagaimana cara daftar ulang jika diterima?', 'Masuk ke dashboard setelah hasil diumumkan. Tombol daftar ulang dan batas waktunya akan ditampilkan di sana.'],
        ] as $faq)
            <details class="group py-4">
                <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-4 font-semibold marker:content-none">{{ $faq[0] }}<span aria-hidden="true" class="text-school-blue group-open:rotate-45">+</span></summary>
                <p class="max-w-2xl pb-2 pr-8 text-sm leading-relaxed text-school-muted">{{ $faq[1] }}</p>
            </details>
        @endforeach
    </div>
</section>

<section class="bg-[#EEECE7] py-12">
    <div class="wrap grid gap-8 md:grid-cols-2">
        <div>
            <p class="eyebrow">Cek hasil seleksi</p>
            <h2 class="display mt-2 text-3xl">Pengumuman pendaftaran</h2>
            <p class="mt-3 text-sm text-school-muted">Masukkan nomor pendaftaran dan tanggal lahir. Hasil hanya tersedia setelah panitia menerbitkan pengumuman.</p>
            @if(($settings['results_published'] ?? '0') !== '1')<p class="mt-3 border border-school-orange bg-amber-50 p-3 text-sm">Hasil seleksi belum dibuka atau dipublikasikan secara resmi.</p>@endif
        </div>
        <form action="{{ route('results.search') }}" method="POST" class="grid flex-1 gap-3 sm:grid-cols-2 sm:items-end">
            @csrf
            <div><label for="nomor" class="mb-1 block text-sm font-semibold">Nomor pendaftaran</label><input id="nomor" name="number" class="field" placeholder="SMK8-2027-0001" required></div>
            <div><label for="tgl-lahir" class="mb-1 block text-sm font-semibold">Tanggal lahir</label><input id="tgl-lahir" name="birth_date" type="date" class="field" required></div>
            <button type="submit" class="btn-primary sm:col-span-2 sm:justify-self-start">Cari hasil</button>
        </form>
    </div>
</section>
@if($announcements->isNotEmpty())
    <section class="wrap py-10" aria-labelledby="latest-announcements">
        <p class="eyebrow">Informasi resmi</p>
        <h2 id="latest-announcements" class="display mt-2 text-3xl">Pengumuman terbaru</h2>
        <div class="mt-4 divide-y divide-school-line border-y border-school-line">
            @foreach($announcements as $announcement)
                <article class="py-4"><h3 class="font-bold">{{ $announcement->title }}</h3><p class="mt-1 whitespace-pre-line text-sm text-school-muted">{{ $announcement->body }}</p><time class="mt-2 block text-xs text-school-muted" datetime="{{ $announcement->published_at?->toIso8601String() }}">{{ $announcement->published_at?->translatedFormat('j F Y') }}</time></article>
            @endforeach
        </div>
    </section>
@endif
@endsection
