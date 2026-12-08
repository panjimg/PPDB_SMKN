<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;color:#16181d;font-size:12px}.head{border-bottom:3px solid #D5161D;padding:0 0 14px;margin-bottom:24px}.school{font-size:18px;font-weight:bold}h1{font-size:22px;margin:0 0 20px}table{width:100%;border-collapse:collapse}td{border:1px solid #777;padding:9px}.label{width:32%;background:#f1f0ec;font-weight:bold}.note{margin-top:24px;font-size:11px;white-space:pre-line}
</style></head>
<body>
<div class="head"><img src="{{ $logoData }}" alt="Logo SMK Negeri 8 Kota Bekasi" style="height:64px;vertical-align:middle;margin-right:12px"><span class="school">SMK NEGERI 8 KOTA BEKASI</span><div>HASIL SELEKSI PESERTA DIDIK BARU</div></div>
<h1>Bukti kelulusan</h1>
<table>
<tr><td class="label">Nomor pendaftaran</td><td>{{ $registration->number }}</td></tr>
<tr><td class="label">Nama calon siswa</td><td>{{ $registration->user->name }}</td></tr>
<tr><td class="label">NISN</td><td>{{ $registration->user->nisn }}</td></tr>
<tr><td class="label">Hasil seleksi</td><td>Diterima</td></tr>
@if($registration->assignedMajor)<tr><td class="label">Kompetensi keahlian</td><td>{{ $registration->assignedMajor->name }}</td></tr>@endif
@if($showSchoolStart)
<tr><td class="label">Tanggal masuk sekolah / awal MPLS</td><td>{{ $schoolStartDate ? \Illuminate\Support\Carbon::parse($schoolStartDate)->translatedFormat('l, j F Y') : 'Akan diumumkan panitia' }}</td></tr>
@endif
</table>
@if($registration->selection_note)<p class="note"><strong>Catatan panitia:</strong><br>{{ $registration->selection_note }}</p>@endif
@if($showSchoolStart && $schoolStartNotes)<p class="note"><strong>Instruksi masuk sekolah:</strong><br>{{ $schoolStartNotes }}</p>@endif
<p class="note">Dokumen ini merupakan bukti hasil seleksi resmi yang telah dipublikasikan oleh panitia PPDB SMK Negeri 8 Kota Bekasi.</p>
</body>
</html>
