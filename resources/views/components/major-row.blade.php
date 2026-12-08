@props(['major', 'index' => 0])
@php
    $photoFiles = [
        'TKJ' => 'brand/tkj.png',
        'AKL' => 'brand/akutansi.png',
        'TG' => 'brand/tg.png',
        'DGM' => 'brand/dgm.png',
        'ANM' => 'brand/animasi.png',
        'LPS' => 'brand/ps.png',
    ];
    $photoPath = $photoFiles[$major->code] ?? null;
    $photoAvailable = $photoPath !== null && file_exists(public_path($photoPath));
    $photoAlt = $major->photo_alt ?: 'siswa sedang praktik '.$major->name;
@endphp
<article class="grid gap-6 border-t border-school-line py-8 md:grid-cols-12 md:items-center md:gap-10">
    <div class="md:col-span-5 {{ $index % 2 ? 'md:order-2' : '' }}">
        @if($photoAvailable)
            <div class="photo-slot overflow-hidden p-0">
                <img src="{{ asset($photoPath) }}" alt="Foto: {{ $photoAlt }}" class="h-full w-full object-cover" loading="lazy" decoding="async"/>
            </div>
        @else
            <div class="photo-slot" role="img" aria-label="Foto: {{ $photoAlt }}">
                <span>Foto: {{ $photoAlt }}@if($photoPath)<br><small class="mt-2 block font-normal">Tambahkan foto di public/{{ $photoPath }}.</small>@endif</span>
            </div>
        @endif
    </div>
    <div class="md:col-span-7 {{ $index % 2 ? 'md:order-1' : '' }}">
        <p class="eyebrow">{{ $major->code }} <span class="ml-2 inline-block h-1 w-8 align-middle" style="background-color: {{ $major->accent_color }}"></span></p>
        <h3 class="display mt-2 text-3xl sm:text-4xl">{{ $major->name }}</h3>
        <p class="mt-3 max-w-2xl text-school-muted">{{ $major->description }}</p>
        <div class="mt-5 grid gap-5 sm:grid-cols-2">
            <div>
                <h4 class="text-sm font-bold">Yang dipelajari</h4>
                <ul class="mt-2 list-inside list-square space-y-1 text-sm text-school-muted">
                    @foreach($major->learning_points ?? [] as $point)<li>{{ $point }}</li>@endforeach
                </ul>
            </div>
            <div>
                <h4 class="text-sm font-bold">Contoh pekerjaan</h4>
                <p class="mt-2 text-sm text-school-muted">{{ implode(', ', $major->career_prospects ?? []) }}</p>
                <h4 class="mt-4 text-sm font-bold">Fasilitas praktik</h4>
                <p class="mt-2 text-sm text-school-muted">{{ implode(', ', $major->facilities ?? []) }}</p>
                <p class="mt-3 text-sm font-semibold tabular-nums">{{ $major->quota > 0 ? 'Kuota: '.$major->quota.' kursi' : 'Kuota: belum ditetapkan' }}</p>
            </div>
        </div>
    </div>
</article>
