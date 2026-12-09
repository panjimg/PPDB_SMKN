# PPDB SMK Negeri 8 Kota Bekasi

Aplikasi PPDB berbasis Laravel 10, PHP 8.2+, MySQL, Blade, Tailwind CSS, dan Alpine.js. Antarmuka menggunakan bahasa Indonesia. Data alamat, kontak, jadwal, dan kuota yang belum dikonfirmasi sengaja ditampilkan sebagai `[ISI DATA]` atau belum ditetapkan.

## Kebutuhan

- PHP 8.2 atau lebih baru dengan ekstensi `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `zip`, `xml`, dan `bcmath`.
- Composer 2.
- MySQL 8 atau MariaDB yang kompatibel.
- Node.js 18+ dan npm.

Aktifkan ekstensi PHP `gd` dan `zip` di `php.ini` sebelum menjalankan Composer; keduanya dibutuhkan oleh ekspor Excel.

## Instalasi lokal

1. Pasang dependensi PHP dan salin konfigurasi:

   ```sh
   composer install
   copy .env.example .env
   php artisan key:generate
   ```

   Di PowerShell, bila `copy` tidak tersedia sebagai perintah:

   ```powershell
   Copy-Item .env.example .env
   ```

2. Buat database MySQL `ppdb_smk8`, lalu isi `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`.

3. Isi kredensial SMTP di `.env` agar kode OTP verifikasi akun dan pemberitahuan perbaikan berkas dapat dikirim.

4. Migrasikan dan isi data awal:

   ```sh
   php artisan migrate --seed
   ```

5. Pasang dependensi antarmuka dan buat aset produksi:

   ```sh
   npm install
   npm run build
   ```

6. (Opsional, sesuai langkah deployment Laravel) Buat tautan untuk berkas publik:

   ```sh
   php artisan storage:link
   ```

   Dokumen pendaftar **tidak** disimpan di disk publik. Berkasnya berada di `storage/app/private` dan hanya dapat dibuka lewat route terproteksi.

7. Jalankan server lokal:

   ```sh
   php artisan serve
   ```

   Buka URL yang ditampilkan Artisan. Untuk pengembangan CSS/JS, gunakan `npm run dev` di terminal lain.

## Deployment ke Vercel dengan TiDB

Vercel menjalankan aplikasi melalui container FrankenPHP. Pastikan Dockerfile, Caddyfile, `vercel.json`, dan `composer.lock` ikut di-commit. Build image juga membuat aset Vite dan memasang ekstensi PHP yang dibutuhkan aplikasi.

1. Hubungkan repository ini ke Vercel. Jika Vercel memilih preset framework lain, ubah ke preset Container:

    ```sh
    vercel project update --framework container --yes
    ```

2. Tambahkan environment variables di **Vercel > Project Settings > Environment Variables** untuk Production (dan Preview bila diperlukan):

    ```dotenv
    APP_ENV=production
    APP_DEBUG=false
    APP_KEY=base64:<hasil php artisan key:generate --show>
    APP_URL=https://<domain-vercel-atau-domain-sendiri>
    LOG_CHANNEL=stderr
    DB_CONNECTION=mysql
    DB_HOST=<host-dari-TiDB-Cloud>
    DB_PORT=<port-dari-TiDB-Cloud>
    DB_DATABASE=<nama-database>
    DB_USERNAME=<username-dari-TiDB-Cloud>
    DB_PASSWORD=<password-dari-TiDB-Cloud>
    MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt
    CACHE_DRIVER=database
    SESSION_DRIVER=database
    QUEUE_CONNECTION=sync
    ```

    Gunakan host, port, username, dan pengaturan TLS yang diberikan oleh halaman koneksi cluster TiDB Anda; jangan memakai nilai lokal dari `.env`. Dockerfile menambahkan sertifikat publik `app/certs/isrgrootx4.pem` ke trust store Linux. Gunakan path bundle CA `/etc/ssl/certs/ca-certificates.crt` di Vercel, bukan path Windows atau path file CA langsung. Pastikan file sertifikat ikut ter-commit karena diperlukan saat build. Jangan mengunggah password atau file `.env` ke repository. Buat `APP_KEY` satu kali dan pertahankan nilainya pada redeploy.

3. Jalankan migrasi **sekali** terhadap database TiDB sebelum menerima trafik. Dari mesin/CI yang dapat menjangkau TiDB dan sudah memiliki environment variables di atas:

    ```sh
    php artisan migrate --force
    ```

    Migrasi membuat tabel aplikasi, sesi, dan cache. Jangan menjalankan migrasi otomatis saat container mulai karena Vercel dapat menjalankan beberapa instance bersamaan.

4. Deploy:

    ```sh
    vercel deploy --prod
    ```

    Email OTP memerlukan konfigurasi SMTP (`MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, dan `MAIL_FROM_ADDRESS`) sebagai environment variables Vercel juga.

**Penyimpanan berkas:** dokumen pendaftar saat ini memakai disk lokal privat Laravel (`storage/app/private`). Filesystem container Vercel tidak persisten dan tidak dibagi antar-instance, sehingga dokumen yang diunggah dapat hilang. Sebelum dipakai untuk pendaftaran sungguhan, pindahkan disk privat ke object storage persisten dan sesuaikan endpoint unduh dokumen; jangan mengandalkan filesystem container sebagai penyimpanan arsip.

## Akun demo

Semua akun demo memakai kata sandi `Demo1234!`. Ganti kata sandi dan nonaktifkan akun demo sebelum aplikasi dipakai sungguhan.

| Peran | Email |
|---|---|
| Admin | `admin@smkn8bekasi.sch.id` |
| Panitia | `panitia@smkn8bekasi.sch.id` |
| Calon siswa | `alya.demo@example.test` |

Database seeder juga membuat dua contoh pendaftar lain untuk tampilan status dan daftar panitia. Data tersebut adalah data demonstrasi, bukan statistik sekolah.

## Pengaturan awal yang wajib dilengkapi

1. Masuk sebagai admin, buka **Pengaturan**.
2. Ganti alamat dan kontak sekolah, tahun ajaran, bobot nilai, serta bobot jalur.
3. Atur tanggal mulai/akhir pada jadwal **Pendaftaran PPDB**. Pengiriman formulir otomatis ditolak di luar jendela tersebut.
4. Atur kuota setiap jurusan. Kuota awal bernilai 0 sampai admin mengisinya.
5. Lengkapi tanggal verifikasi, pengumuman, dan batas daftar ulang.
6. Ganti `public/brand/upacara.png` dengan foto kegiatan asli sekolah. Foto tiap jurusan dapat diganti dengan menimpa file bernama tetap di `public/brand`; lihat daftar di bawah.

### Foto tiap jurusan

Komponen halaman depan memilih foto sesuai kode jurusan. Ganti isi file dengan foto milik sekolah dan pertahankan nama serta format berkasnya:

| Jurusan | File |
|---|---|
| Teknik Komputer dan Jaringan (TKJ) | `public/brand/tkj.png` |
| Akuntansi dan Keuangan Lembaga (AKL) | `public/brand/akutansi.png` |
| Teknik Grafika (TG) | `public/brand/tg.png` |
| Desain Gambar Mesin (DGM) | `public/brand/dgm.png` |
| Animasi (ANM) | `public/brand/animasi.png` |
| Layanan Perbankan Syariah (LPS) | `public/brand/ps.png` |

Jika file jurusan belum ada, halaman menampilkan placeholder beserta petunjuk nama file. Foto jurusan tidak diunggah lewat panel Admin.

## Alur kerja aplikasi

1. **Fondasi data** — tabel akun/peran, jurusan, jalur, pendaftaran, profil, dokumen, jadwal, pengumuman, pengaturan, dan log aktivitas.
2. **Autentikasi** — Laravel Breeze, OTP email 6 angka (berlaku 10 menit, maksimal 5 percobaan per kode), throttle login/registrasi/verifikasi, middleware peran, dan policy pendaftaran.
3. **Halaman publik** — informasi jurusan, alur, syarat, jadwal, FAQ, dan pencarian hasil.
4. **Formulir siswa** — draft empat langkah, unggah dokumen privat, pengiriman terkunci, revisi terbatas pada berkas yang ditolak.
5. **Panel panitia/admin** — statistik, filter pendaftar, pratinjau dan verifikasi dokumen, pengelolaan jadwal/kuota/bobot, dan log aktivitas.
6. **Seleksi dan pengumuman** — skor berbobot, pemenuhan pilihan pertama sebelum pilihan kedua, kuota per jurusan, serta publikasi manual oleh admin.
7. **Bukti dan ekspor** — PDF dengan nomor pendaftaran dan QR, serta ekspor XLSX.
8. **Tes** — feature test untuk simpan draft, submit dan penguncian, pemeriksaan dokumen, dan alokasi seleksi.

## Tes

```sh
php artisan test
```

Tes memakai SQLite in-memory dan tidak mengubah database MySQL lokal.
