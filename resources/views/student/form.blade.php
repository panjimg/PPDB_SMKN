@extends('layouts.site')
@section('title', 'Formulir PPDB')
@section('content')
@php
    $initialStep = $registration->status === 'revision'
        ? 3
        : max(1, min(4, (int) request()->query('step', 1)));
    $student = $registration->studentProfile;
    $parent = $registration->parentProfile;
    $docs = $registration->documents->keyBy('type');
    $uploadTypes = [
        'kk' => 'Kartu Keluarga (KK)', 'akta' => 'Akta kelahiran',
        'rapor_1' => 'Rapor semester 1', 'rapor_2' => 'Rapor semester 2',
        'rapor_3' => 'Rapor semester 3', 'rapor_4' => 'Rapor semester 4',
        'rapor_5' => 'Rapor semester 5', 'pas_foto' => 'Pas foto 3×4',
        'sertifikat_prestasi' => 'Sertifikat prestasi', 'kartu_kip' => 'Kartu KIP',
        'sk_perpindahan' => 'SK perpindahan tugas orang tua',
    ];
@endphp
<section class="wrap max-w-5xl py-10" x-data="registrationWizard({{ $initialStep }}, '{{ session('saved_at') }}', {{ $registration->status === 'revision' ? 'true' : 'false' }})" x-on:wizard-error.window="errorMessage = $event.detail">
    <p class="eyebrow">Formulir calon siswa</p>
    <h1 class="display mt-2 text-4xl">Data pendaftaran</h1>
    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-y border-school-line py-3 text-sm">
        <p aria-live="polite">Langkah <strong x-text="step"></strong> dari 4: <strong x-text="['','Biodata','Jalur dan jurusan','Unggah berkas','Tinjau dan kirim'][step]"></strong></p>
        <p class="text-school-muted" aria-live="polite"><span x-show="saving">Menyimpan…</span><span x-show="!saving && savedAt">Tersimpan pukul <span x-text="savedAt"></span></span></p>
    </div>
    <div class="mt-4 h-2 border border-school-blue" role="progressbar" :aria-valuenow="step" aria-valuemin="1" aria-valuemax="4"><div class="h-full bg-school-blue transition-all duration-200" :style="`width:${step * 25}%`"></div></div>
    <p x-show="errorMessage" x-text="errorMessage" role="alert" class="mt-4 border border-school-error bg-red-50 p-3 text-sm font-semibold text-school-error"></p>
    @if($errors->has('form'))<x-error-message :message="$errors->first('form')" class="mt-4 border border-school-error bg-red-50 p-3" />@endif
    <form x-ref="registrationForm" data-save-url="{{ route('student.save') }}" data-upload-url="{{ route('student.upload') }}" method="POST" action="{{ route('student.submit') }}" class="mt-8" novalidate>
        @csrf
        <section data-step="1" x-show="step === 1" x-cloak :inert="isRevision" :aria-disabled="isRevision">
            <h2 class="display text-3xl">1. Biodata calon siswa</h2>
            <div class="mt-6 grid gap-5 sm:grid-cols-2">
                <div><label class="mb-1 block text-sm font-semibold" for="nisn">NISN (10 angka) *</label><input id="nisn" name="nisn" class="field" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" value="{{ old('nisn', auth()->user()->nisn) }}" required @blur="validateField($event)"><p x-text="errors.nisn" role="alert" class="mt-1 text-sm text-school-error"></p>@error('nisn')<p class="text-sm text-school-error">{{ $message }}</p>@enderror</div>
                <div><label class="mb-1 block text-sm font-semibold" for="nik">NIK (16 angka) *</label><input id="nik" name="nik" class="field" inputmode="numeric" pattern="[0-9]{16}" maxlength="16" value="{{ old('nik', $student?->nik) }}" required @blur="validateField($event)"><p x-text="errors.nik" role="alert" class="mt-1 text-sm text-school-error"></p>@error('nik')<p class="text-sm text-school-error">{{ $message }}</p>@enderror</div>
                <div><label class="mb-1 block text-sm font-semibold" for="birth_place">Tempat lahir *</label><input id="birth_place" name="birth_place" class="field" value="{{ old('birth_place', $student?->birth_place) }}" required @blur="validateField($event)">@error('birth_place')<p class="text-sm text-school-error">{{ $message }}</p>@enderror</div>
                <div><label class="mb-1 block text-sm font-semibold" for="birth_date">Tanggal lahir *</label><input id="birth_date" name="birth_date" type="date" class="field" value="{{ old('birth_date', $student?->birth_date?->format('Y-m-d')) }}" required>@error('birth_date')<p class="text-sm text-school-error">{{ $message }}</p>@enderror</div>
                <div><label class="mb-1 block text-sm font-semibold" for="gender">Jenis kelamin *</label><select id="gender" name="gender" class="field" required><option value="">Pilih</option><option @selected(old('gender', $student?->gender) === 'Laki-laki')>Laki-laki</option><option @selected(old('gender', $student?->gender) === 'Perempuan')>Perempuan</option></select></div>
                <div><label class="mb-1 block text-sm font-semibold" for="religion">Agama *</label><select id="religion" name="religion" class="field" required><option value="">Pilih</option>@foreach(['Islam','Kristen','Katolik','Hindu','Buddha','Konghucu','Lainnya'] as $religion)<option @selected(old('religion', $student?->religion) === $religion)>{{ $religion }}</option>@endforeach</select></div>
                <div class="sm:col-span-2"><label class="mb-1 block text-sm font-semibold" for="address">Alamat lengkap *</label><textarea id="address" name="address" rows="3" class="field" required>{{ old('address', $student?->address) }}</textarea></div>
                <div class="sm:col-span-2"><label class="mb-1 block text-sm font-semibold" for="origin_school">Asal sekolah *</label><input id="origin_school" name="origin_school" class="field" value="{{ old('origin_school', $student?->origin_school) }}" required></div>
            </div>
            <h3 class="mt-8 border-t border-school-line pt-5 text-lg font-bold">Data orang tua atau wali</h3>
            <div class="mt-4 grid gap-5 sm:grid-cols-2">
                <div><label class="mb-1 block text-sm font-semibold" for="guardian_name">Nama orang tua/wali *</label><input id="guardian_name" name="guardian_name" class="field" value="{{ old('guardian_name', $parent?->guardian_name) }}" required></div>
                <div><label class="mb-1 block text-sm font-semibold" for="guardian_relationship">Hubungan dengan siswa *</label><input id="guardian_relationship" name="guardian_relationship" class="field" placeholder="Ayah, ibu, wali" value="{{ old('guardian_relationship', $parent?->guardian_relationship) }}" required></div>
                <div><label class="mb-1 block text-sm font-semibold" for="guardian_phone">Nomor HP orang tua/wali *</label><input id="guardian_phone" name="guardian_phone" type="tel" inputmode="tel" class="field" value="{{ old('guardian_phone', $parent?->guardian_phone) }}" required></div>
                <div><label class="mb-1 block text-sm font-semibold" for="guardian_occupation">Pekerjaan</label><input id="guardian_occupation" name="guardian_occupation" class="field" value="{{ old('guardian_occupation', $parent?->guardian_occupation) }}"></div>
            </div>
        </section>

        <section data-step="2" x-show="step === 2" x-cloak :inert="isRevision" :aria-disabled="isRevision">
            <h2 class="display text-3xl">2. Jalur dan jurusan</h2>
            <p class="mt-3 text-sm text-school-muted">Pilih satu jalur dan dua kompetensi keahlian yang berbeda.</p>
            <div class="mt-6 grid gap-5">
                <div><label class="mb-1 block text-sm font-semibold" for="registration_path_id">Jalur pendaftaran *</label><select id="registration_path_id" name="registration_path_id" class="field" required><option value="">Pilih jalur</option>@foreach($paths as $path)<option value="{{ $path->id }}" @selected(old('registration_path_id', $registration->registration_path_id) == $path->id)>{{ $path->name }} — {{ $path->description }}</option>@endforeach</select></div>
                <div><label class="mb-1 block text-sm font-semibold" for="first_major_id">Pilihan jurusan pertama *</label><select id="first_major_id" name="first_major_id" class="field" required><option value="">Pilih jurusan</option>@foreach($majors as $major)<option value="{{ $major->id }}" @selected(old('first_major_id', $registration->first_major_id) == $major->id)>{{ $major->name }} (kuota {{ $major->quota }})</option>@endforeach</select></div>
                <div><label class="mb-1 block text-sm font-semibold" for="second_major_id">Pilihan jurusan kedua *</label><select id="second_major_id" name="second_major_id" class="field" required><option value="">Pilih jurusan berbeda</option>@foreach($majors as $major)<option value="{{ $major->id }}" @selected(old('second_major_id', $registration->second_major_id) == $major->id)>{{ $major->name }} (kuota {{ $major->quota > 0 ? $major->quota : 'belum ditetapkan' }})</option>@endforeach</select>@error('second_major_id')<x-error-message :message="$message" />@enderror</div>
                <div><label class="mb-1 block text-sm font-semibold" for="average_score">Rata-rata nilai rapor semester 1–5 *</label><input id="average_score" name="average_score" type="number" step="0.01" min="0" max="100" inputmode="decimal" class="field" value="{{ old('average_score', $student?->average_score) }}" required><p class="mt-1 text-xs text-school-muted">Isi sesuai rata-rata rapor yang akan diperiksa panitia.</p></div>
            </div>
        </section>

        <section id="unggah" data-step="3" x-show="step === 3" x-cloak>
            <h2 class="display text-3xl">3. Unggah berkas</h2>
            <p class="mt-3 text-sm text-school-muted">JPG, PNG, atau PDF; maksimal 2 MB per berkas. Pastikan tulisan dan seluruh bagian dokumen terbaca.</p>
            <div class="mt-6 divide-y divide-school-line border-y border-school-line">
                @foreach($uploadTypes as $type => $label)
                    @if($registration->status !== 'revision' || in_array($type, $registration->revision_fields['documents'] ?? [], true))
                    <div class="grid gap-3 py-4 sm:grid-cols-[1fr_auto] sm:items-center" @if(in_array($type, ['sertifikat_prestasi','kartu_kip','sk_perpindahan'])) x-show="document.getElementById('registration_path_id')?.value === '{{ $type === 'sertifikat_prestasi' ? '3' : ($type === 'kartu_kip' ? '2' : '4') }}'" @endif>
                        <div>
                            <label for="file_{{ $type }}" class="block font-semibold">{{ $label }} @if(in_array($type, ['kk','akta','rapor_1','rapor_2','rapor_3','rapor_4','rapor_5','pas_foto']))<span class="text-school-error">*</span>@endif</label>
                            <img x-show="previewUrls['{{ $type }}']" :src="previewUrls['{{ $type }}']" alt="Pratinjau berkas {{ $label }}" class="mt-2 max-h-40 border border-school-line">
                            @if($docs->has($type))
                                <p class="mt-1 text-sm text-school-muted">{{ $docs[$type]->original_name }} —
                                    <span class="font-semibold">{{ ['pending' => 'Menunggu pemeriksaan', 'approved' => 'Disetujui', 'rejected' => 'Perlu diperbaiki'][$docs[$type]->verification_status] ?? $docs[$type]->verification_status }}</span>
                                </p>
                                @if($docs[$type]->review_note)<p class="mt-1 text-sm font-semibold text-school-error">Catatan: {{ $docs[$type]->review_note }}</p>@endif
                                <a class="mt-1 inline-block text-sm text-school-blue underline" href="{{ route('documents.show', $docs[$type]) }}" target="_blank" rel="noopener">Lihat berkas tersimpan</a>
                            @endif
                            @if($type === 'kk')<p class="mt-1 text-xs text-school-muted">Contoh: foto KK harus memperlihatkan semua kolom dan tulisan.</p>@endif
                            <p x-show="uploadProgress['{{ $type }}'] >= 0 && uploadProgress['{{ $type }}'] < 100" x-text="`Mengunggah ${uploadProgress['{{ $type }}'] || 0}%`" aria-live="polite" class="mt-1 text-xs"></p>
                            <button x-show="uploadProgress['{{ $type }}'] === -1" type="button" class="mt-1 min-h-11 text-sm font-bold text-school-blue underline" @click="retryUpload('{{ $type }}')">Coba lagi</button>
                        </div>
                        <input id="file_{{ $type }}" type="file" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" class="min-h-11 max-w-full text-sm" @change="uploadFile('{{ $type }}', $event.target.files[0])">
                    </div>
                    @endif
                @endforeach
            </div>
        </section>

        <section data-step="4" x-show="step === 4" x-cloak>
            <h2 class="display text-3xl">4. Tinjau dan kirim</h2>
            <p class="mt-3 text-sm text-school-muted">Periksa kembali nama, pilihan, dan kelengkapan dokumen. Setelah dikirim, data terkunci kecuali bagian yang diminta panitia untuk diperbaiki.</p>
            <div class="mt-6 space-y-5">
                <div class="border-t border-school-line pt-4"><h3 class="font-bold">Biodata</h3><p class="mt-2 text-sm">{{ auth()->user()->name }} · NISN {{ auth()->user()->nisn }} · {{ $student?->birth_place }}, {{ $student?->birth_date?->translatedFormat('j F Y') }}</p><button type="button" class="mt-2 text-sm font-semibold text-school-blue underline" @click="step = 1">Ubah biodata</button></div>
                <div class="border-t border-school-line pt-4"><h3 class="font-bold">Jalur dan pilihan</h3><p class="mt-2 text-sm">{{ $registration->path?->name ?? 'Belum dipilih' }} · {{ $registration->firstMajor?->name ?? 'Pilihan pertama belum disimpan' }} · {{ $registration->secondMajor?->name ?? 'Pilihan kedua belum disimpan' }}</p><button type="button" class="mt-2 text-sm font-semibold text-school-blue underline" @click="step = 2">Ubah pilihan</button></div>
                <div class="border-t border-school-line pt-4"><h3 class="font-bold">Berkas terunggah</h3><ul class="mt-2 space-y-1 text-sm">@foreach($uploadTypes as $type => $label)<li>{{ $label }}: {{ $docs->has($type) ? 'sudah diunggah' : 'belum diunggah' }}</li>@endforeach</ul><button type="button" class="mt-2 text-sm font-semibold text-school-blue underline" @click="step = 3">Ubah berkas</button></div>
            </div>
            <label class="mt-6 flex min-h-11 items-start gap-3 border-t border-school-line pt-4 text-sm"><input type="checkbox" name="terms" value="1" class="mt-1 h-5 w-5 border-gray-500 text-school-blue focus:ring-school-blue"> Saya menyatakan data yang diisi benar dan memahami data akan terkunci setelah dikirim.</label>
            @error('terms')<x-error-message :message="$message" />@enderror
            <button type="submit" class="btn-primary mt-5" onclick="return confirm('Kirim formulir sekarang? Setelah dikirim, data terkunci kecuali bagian yang diminta panitia untuk diperbaiki.')">Kirim pendaftaran</button>
        </section>

        <div class="mt-8 flex flex-wrap justify-between gap-3 border-t-2 border-ink pt-5">
            <button type="button" class="btn-secondary" x-show="step > 1" @click="saveAndGo(step - 1)">Kembali</button>
            <span x-show="step === 1"></span>
            <button type="button" class="btn-primary ml-auto" x-show="step < 4" :disabled="saving" @click="saveAndGo(step + 1)" x-text="saving ? 'Menyimpan…' : 'Simpan dan lanjut'"></button>
        </div>
    </form>
</section>
@endsection
