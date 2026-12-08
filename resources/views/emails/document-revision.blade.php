<!doctype html>
<html lang="id">
<head><meta charset="utf-8"></head>
<body style="margin:0;background:#FBF9F5;color:#16181D;font-family:Arial,sans-serif;line-height:1.6">
    <div style="max-width:640px;margin:0 auto;padding:24px">
        <div style="border-bottom:3px solid #D5161D;padding-bottom:16px">
            <img src="{{ asset('brand/logo.png') }}" alt="Logo SMK Negeri 8 Kota Bekasi" width="56" style="vertical-align:middle;margin-right:12px">
            <strong style="font-size:18px">SMK Negeri 8 Kota Bekasi</strong>
        </div>
        <h1 style="font-size:22px">Berkas perlu diperbaiki</h1>
        <p>Halo {{ $registration->user->name }}, panitia meminta perbaikan pada berkas <strong>{{ str_replace('_', ' ', strtoupper($document->type)) }}</strong>.</p>
        <p><strong>Catatan panitia:</strong> {{ $document->review_note }}</p>
        <p>Nomor pendaftaran: {{ $registration->number }}</p>
        <p><a href="{{ route('student.form') }}" style="display:inline-block;background:#1E2A9A;color:#fff;padding:12px 18px;text-decoration:none">Buka formulir perbaikan</a></p>
    </div>
</body>
</html>
