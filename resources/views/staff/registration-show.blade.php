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
            <section class="border-t-2 border-school-blue bg-white p-4">
                <h2 class="font-bold">Keputusan seleksi panitia</h2>
                @if($registration->selection_status)
                    <p class="mt-2 text-sm">Hasil saat ini: <x-status-label :status="$registration->selection_status" /></p>
                    @if($registration->selection_note)<p class="mt-2 whitespace-pre-line text-sm text-school-muted">Catatan: {{ $registration->selection_note }}</p>@endif
                @endif
                @if($registration->status === 'verified')
                    <form action="{{ route('staff.registrations.selection.update', $registration) }}" method="POST" class="mt-4 space-y-3">
                        @csrf
                        <div><label for="selection_status" class="mb-1 block text-sm font-semibold">Status hasil</label><select id="selection_status" name="selection_status" class="field" required>@foreach($selectionStatuses as $key => $label)<option value="{{ $key }}" @selected(old('selection_status', $registration->selection_status ?? 'pending') === $key)>{{ $label }}</option>@endforeach</select></div>
                        <div><label for="assigned_major_id" class="mb-1 block text-sm font-semibold">Jurusan yang diterima (opsional)</label><select id="assigned_major_id" name="assigned_major_id" class="field"><option value="">Tidak ditentukan</option>@foreach($majors as $major)<option value="{{ $major->id }}" @selected((string) old('assigned_major_id', $registration->assigned_major_id) === (string) $major->id)>{{ $major->name }}</option>@endforeach</select></div>
                        <div><label for="selection_note" class="mb-1 block text-sm font-semibold">Catatan panitia (opsional)</label><textarea id="selection_note" name="selection_note" rows="3" maxlength="2000" class="field">{{ old('selection_note', $registration->selection_note) }}</textarea></div>
                        <button class="btn-primary" type="submit">Simpan keputusan</button>
                    </form>
                @else
                    <p class="mt-3 text-sm text-school-muted">Keputusan hanya dapat ditetapkan setelah seluruh berkas disetujui.</p>
                @endif
            </section>
            @if($registration->selection_status === 'accepted')
                @php($reRegistrationStatus = $registration->re_registration_status ?? 'pending')
                <section class="border-t-2 border-school-orange bg-white p-4">
                    <h2 class="font-bold">Verifikasi daftar ulang</h2>
                    <p class="mt-2 text-sm">Status: <strong>{{ $reRegistrationStatuses[$reRegistrationStatus] ?? $reRegistrationStatuses['pending'] }}</strong></p>
                    @if($registration->re_registration_note)<p class="mt-2 whitespace-pre-line text-sm text-school-error">Catatan: {{ $registration->re_registration_note }}</p>@endif
                    @if($registration->re_registration_status === 'submitted' && $resultsPublished)
                        <form action="{{ route('staff.registrations.re-registration.verify', $registration) }}" method="POST" class="mt-4 space-y-3">
                            @csrf
                            <div><label for="re-registration-note-{{ $registration->id }}" class="mb-1 block text-sm font-semibold">Catatan jika perlu perbaikan</label><textarea id="re-registration-note-{{ $registration->id }}" name="note" rows="2" class="field" placeholder="Wajib diisi jika pengajuan ditolak"></textarea></div>
                            <div class="flex flex-wrap gap-2"><button class="btn-primary" type="submit" name="decision" value="verified">Verifikasi Daftar Ulang</button><button class="btn-secondary" type="submit" name="decision" value="rejected">Minta Perbaikan</button></div>
                        </form>
                    @elseif(!$resultsPublished)
                        <p class="mt-3 text-sm text-school-muted">Pengumuman hasil belum dipublikasikan.</p>
                    @elseif($registration->re_registered_at)
                        <p class="mt-2 text-xs text-school-muted">Diverifikasi pada {{ $registration->re_registered_at->translatedFormat('j F Y, H:i') }}.</p>
                    @endif
                </section>
            @endif
            @if(auth()->user()->hasRole('admin'))
                <form action="{{ route('staff.selection.run') }}" method="POST" class="border-t-2 border-school-red bg-white p-4" onsubmit="return confirm('Hitung rekomendasi skor dan peringkat?')">@csrf<h2 class="font-bold">Rekomendasi seleksi</h2><p class="mt-2 text-sm text-school-muted">Skor {{ $registration->score ?? '—' }} · Peringkat {{ $registration->ranking ?? '—' }}. Rekomendasi hanya referensi; keputusan akhir tetap ditetapkan panitia.</p><button class="btn-secondary mt-3" type="submit">Hitung rekomendasi</button></form>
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
