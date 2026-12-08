<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;color:#16181d;font-size:12px} .head{border-bottom:3px solid #D5161D;padding:0 0 14px;margin-bottom:24px} .school{font-size:18px;font-weight:bold} h1{font-size:22px;margin:0 0 20px} table{width:100%;border-collapse:collapse} td{border:1px solid #777;padding:9px} .label{width:32%;background:#f1f0ec;font-weight:bold} .number{font-size:20px;font-weight:bold;color:#1E2A9A} .note{margin-top:24px;font-size:10px} .qr{width:110px;height:110px;margin-top:18px} .qr svg{width:100%;height:100%}
</style></head>
<body>
<div class="head"><img src="{{ $logoData }}" alt="Logo SMK Negeri 8 Kota Bekasi" style="height:64px;vertical-align:middle;margin-right:12px"><span class="school">SMK NEGERI 8 KOTA BEKASI</span><div>BUKTI PENDAFTARAN PESERTA DIDIK BARU {{ $registration->number }}</div></div>
<h1>Bukti pendaftaran</h1>
<p>Nomor pendaftaran: <span class="number">{{ $registration->number }}</span></p>
<table>
<tr><td class="label">Nama calon siswa</td><td>{{ $registration->user->name }}</td></tr>
<tr><td class="label">NISN</td><td>{{ $registration->user->nisn }}</td></tr>
<tr><td class="label">Tanggal lahir</td><td>{{ $registration->studentProfile?->birth_date?->translatedFormat('j F Y') }}</td></tr>
<tr><td class="label">Jalur pendaftaran</td><td>{{ $registration->path?->name }}</td></tr>
<tr><td class="label">Pilihan pertama</td><td>{{ $registration->firstMajor?->name }}</td></tr>
<tr><td class="label">Tanggal dikirim</td><td>{{ $registration->submitted_at?->translatedFormat('j F Y H:i') }} WIB</td></tr>
</table>
<div class="qr" role="img" aria-label="Kode QR untuk memeriksa hasil pendaftaran">{!! $qrCode !!}</div>
<p class="note">Pindai kode QR untuk membuka halaman pemeriksaan hasil. Tanggal lahir tetap diperlukan.</p>
<p class="note">Simpan bukti ini. Dokumen ini bukan surat penerimaan. Pantau status dan pengumuman resmi melalui portal PPDB.</p>
@if($showSchoolStart)
<p class="note"><strong>Daftar ulang terverifikasi.</strong><br>Jurusan: {{ $registration->assignedMajor?->name }}<br>Tanggal masuk sekolah / awal MPLS: {{ $schoolStartDate ? \Illuminate\Support\Carbon::parse($schoolStartDate)->translatedFormat('l, j F Y') : 'Akan diumumkan panitia' }}</p>
@if($schoolStartNotes)<p class="note">{{ $schoolStartNotes }}</p>@endif
@endif
</body>
</html>
