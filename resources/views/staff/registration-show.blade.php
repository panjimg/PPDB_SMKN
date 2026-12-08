@extends('layouts.site')
@section('title', 'Periksa '.$registration->number)
@section('content')
<section class="wrap py-8">
    <a class="text-sm font-semibold text-school-blue underline" href="{{ route('staff.registrations') }}">← Kembali ke daftar pendaftar</a>
    <div class="mt-4 flex flex-wrap items-end justify-between gap-4 border-b-2 border-ink pb-5"><div><p class="eyebrow">Pemeriksaan berkas</p><h1 class="display mt-2 text-3xl">{{ $registration->user->name }}</h1><p class="mt-1 font-mono text-school-muted">{{ $registration->number }} · NISN {{ $registration->user->nisn }}</p></div><x-status-label :status="$registration->status" /></div>
    @if(session('status'))<p class="mt-4 border border-green-800 bg-green-50 p-3 text-sm">{{ session('status') }}</p>@endif
    <div class="mt-6 grid gap-7 lg:grid-cols-[.65fr_1.35fr]">
        <aside class="space-y-5">
            <section class="border-t-2 border-school-blue bg-white p-4">
                <h2 class="font-bold">Biodata dan pilihan</h2>
                <dl class="mt-3 space-y-3 text-sm">
                    <div><dt class="text-school-muted">Nama</dt><dd class="font-semibold">{{ $registration->user->name }}</dd></div>
                    <div><dt class="text-school-muted">Tanggal lahir</dt><dd>{{ $registration->studentProfile?->birth_place }}, {{ $registration->studentProfile?->birth_date?->format('d/m/Y') }}</dd></div>
                    <div><dt class="text-school-muted">NIK</dt><dd>{{ $registration->studentProfile?->nik }}</dd></div>
                    <div><dt class="text-school-muted">Asal sekolah</dt><dd>{{ $registration->studentProfile?->origin_school }}</dd></div>
                    <div><dt class="text-school-muted">Alamat</dt><dd>{{ $registration->studentProfile?->address }}</dd></div>
                    <div><dt class="text-school-muted">Orang tua/wali</dt><dd>{{ $registration->parentProfile?->guardian_name }} · {{ $registration->parentProfile?->guardian_phone }}</dd></div>
                    <div><dt class="text-school-muted">Jalur</dt><dd>{{ $registration->path?->name }}</dd></div>
                    <div><dt class="text-school-muted">Pilihan jurusan</dt><dd>{{ $registration->firstMajor?->name }}<br>{{ $registration->secondMajor?->name }}</dd></div>
                    <div><dt class="text-school-muted">Rata-rata rapor</dt><dd>{{ $registration->studentProfile?->average_score ?? '—' }}</dd></div>
                </dl>
            </section>
            @if(auth()->user()->hasRole('admin'))
                <form action="{{ route('staff.selection.run') }}" method="POST" class="border-t-2 border-school-red bg-white p-4" onsubmit="return confirm('Jalankan seleksi untuk semua pendaftar terverifikasi?')">@csrf<h2 class="font-bold">Seleksi</h2><p class="mt-2 text-sm text-school-muted">Seleksi dilakukan setelah berkas terverifikasi.</p><button class="btn-primary mt-3" type="submit">Jalankan seleksi</button></form>
            @endif
        </aside>
        <section>
            <h2 class="display text-2xl">Berkas yang diunggah</h2>
            <div class="mt-4 space-y-5" data-review-shortcuts>
                <p class="text-xs text-school-muted">Pintasan keyboard: A setujui berkas · R fokus ke catatan · Alt+R tolak · N berkas berikutnya.</p>
                @forelse($registration->documents as $document)
                    <article class="border-2 border-ink bg-white" data-document-review>
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-school-line p-3"><h3 class="font-bold">{{ str_replace('_', ' ', strtoupper($document->type)) }}</h3><span class="text-xs font-semibold">{{ $document->verification_status === 'approved' ? 'Disetujui' : ($document->verification_status === 'rejected' ? 'Ditolak' : 'Menunggu pemeriksaan') }}</span></div>
                        <div class="grid gap-4 p-3 md:grid-cols-[1fr_.8fr]">
                            <div class="min-h-64 bg-[#EEECE7]">
                                @if(str_starts_with($document->mime_type, 'image/'))
                                    <img src="{{ route('documents.show', $document) }}" alt="Pratinjau {{ str_replace('_', ' ', $document->type) }}" class="max-h-[520px] w-full object-contain">
                                @else
                                    <iframe src="{{ route('documents.show', $document) }}" title="Pratinjau {{ str_replace('_', ' ', $document->type) }}" class="h-80 w-full"></iframe>
                                @endif
                            </div>
                            <div>
                                <p class="break-all text-sm text-school-muted">{{ $document->original_name }}</p>
                                @if($document->review_note)<p class="mt-2 text-sm text-school-error">Catatan sebelumnya: {{ $document->review_note }}</p>@endif
                                @if(auth()->user()->hasRole('admin', 'committee') && in_array($registration->status, ['submitted', 'revision'], true))
                                    <form action="{{ route('staff.documents.review', $document) }}" method="POST" class="mt-4 space-y-3">
                                        @csrf
                                        <label class="block text-xs font-semibold" for="note-{{ $document->id }}">Catatan (wajib jika ditolak)</label>
                                        <textarea id="note-{{ $document->id }}" name="note" rows="3" class="field" placeholder="Sebutkan bagian yang perlu diperbaiki"></textarea>
                                        <div class="flex flex-wrap gap-2"><button class="btn-primary" name="decision" value="approved" type="submit" data-review-approve>Setujui</button><button class="btn-secondary" name="decision" value="rejected" type="submit" data-review-reject>Tolak berkas</button></div>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <p class="border border-school-line bg-white p-5 text-school-muted">Belum ada dokumen yang diunggah.</p>
                @endforelse
            </div>
        </section>
    </div>
</section>
@endsection
