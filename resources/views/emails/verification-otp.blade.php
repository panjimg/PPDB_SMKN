<!doctype html>
<html lang="id">
<head><meta charset="utf-8"></head>
<body style="margin:0;background:#FBF9F5;color:#16181D;font-family:Arial,sans-serif;line-height:1.6">
    <div style="max-width:640px;margin:0 auto;padding:24px">
        <div style="border-bottom:3px solid #D5161D;padding-bottom:16px">
            <img src="{{ asset('brand/logo.png') }}" alt="Logo SMK Negeri 8 Kota Bekasi" width="56" style="vertical-align:middle;margin-right:12px">
            <strong style="font-size:18px">SMK Negeri 8 Kota Bekasi</strong>
        </div>
        <h1 style="font-size:22px">Kode verifikasi akun PPDB</h1>
        <p>Masukkan kode berikut di halaman verifikasi akun. Kode hanya berlaku selama 10 menit.</p>
        <p style="display:inline-block;background:#fff;border:1px solid #1E2A9A;padding:12px 20px;font-size:28px;font-weight:bold;letter-spacing:8px">{{ $code }}</p>
        <p>Jangan bagikan kode ini kepada siapa pun. Jika kamu tidak membuat akun PPDB, abaikan email ini.</p>
    </div>
</body>
</html>
