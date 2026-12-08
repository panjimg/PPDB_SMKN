<?php

namespace Tests\Feature;

use App\Models\Major;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicMajorPhotosTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_major_uses_its_own_brand_image(): void
    {
        foreach ([
            ['name' => 'Teknik Komputer dan Jaringan', 'code' => 'TKJ', 'photo_alt' => 'siswa mengonfigurasi jaringan komputer'],
            ['name' => 'Akuntansi dan Keuangan Lembaga', 'code' => 'AKL', 'photo_alt' => 'siswa menyusun laporan keuangan'],
            ['name' => 'Teknik Grafika', 'code' => 'TG', 'photo_alt' => 'siswa menyiapkan hasil kerja grafika'],
            ['name' => 'Desain Gambar Mesin', 'code' => 'DGM', 'photo_alt' => 'siswa menggambar rancangan komponen mesin'],
            ['name' => 'Animasi', 'code' => 'ANM', 'photo_alt' => 'siswa membuat karya animasi digital'],
            ['name' => 'Layanan Perbankan Syariah', 'code' => 'LPS', 'photo_alt' => 'siswa berlatih layanan perbankan'],
        ] as $major) {
            Major::create($major + ['description' => 'Deskripsi jurusan.', 'quota' => 0]);
        }

        $response = $this->get('/');

        $response->assertOk();
        foreach (['tkj.png', 'akutansi.png', 'tg.png', 'dgm.png', 'animasi.png', 'ps.png'] as $image) {
            $response->assertSee('brand/'.$image);
        }
    }

    public function test_unknown_major_code_keeps_an_accessible_placeholder(): void
    {
        Major::create([
            'name' => 'Jurusan Baru',
            'code' => 'BARU',
            'description' => 'Deskripsi jurusan.',
            'photo_alt' => 'siswa sedang praktik di jurusan baru',
            'quota' => 0,
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Foto: siswa sedang praktik di jurusan baru')
            ->assertDontSee('src="'.asset('brand/tkj.png').'"', false);
    }
}
