<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(SiasatDemoSeeder::class);
    $this->actingAs(loginAs('admin'));
});

test('a new record is identified in the log', function (string $url, Closure $isi, string $sasaran): void {
    $this->postJson($url, $isi())->assertSuccessful();

    expect(DB::table('riwayat_admin')->value('sasaran'))->toBe($sasaran);
})->with([
    'fakultas' => ['/api/admin/fakultas', fn () => ['kode_fakultas' => 'FEB', 'nama_fakultas' => 'Fakultas Ekonomika'], 'FEB / Fakultas Ekonomika'],
    'prodi' => ['/api/admin/prodi', fn () => [
        'id_fakultas' => DB::table('fakultas')->value('id_fakultas'), 'kode_prodi' => 'XX1', 'nama_prodi' => 'Prodi Uji', 'jenjang' => 'S1',
        'sks_min_lulus' => 144, 'biaya_registrasi' => 1, 'biaya_bpp' => 1, 'biaya_per_sks' => 1,
    ], 'XX1 / Prodi Uji'],
    'matakuliah' => ['/api/admin/matakuliah', fn () => [
        'id_prodi' => DB::table('prodi')->value('id_prodi'), 'kode_mk' => 'ZZ101', 'nama_mk' => 'Uji', 'sks_teori' => 2, 'sks_praktik' => 0,
    ], 'ZZ101 / Uji'],
    'ruang' => ['/api/admin/ruang', fn () => ['kode_ruang' => 'R-9', 'nama_ruang' => 'Ruang Uji', 'kapasitas' => 10], 'R-9 / Ruang Uji'],
    'dosen' => ['/api/admin/dosen', fn () => [
        'kode_dosen' => 'D009', 'nama_dosen' => 'Dosen Uji', 'email' => 'd9@siasat.test', 'username' => 'dosen9',
    ], 'D009 / Dosen Uji'],
    'mahasiswa' => ['/api/admin/mahasiswa', fn () => [
        'nim' => '672026099', 'nama' => 'Mahasiswa Uji', 'id_prodi' => DB::table('prodi')->value('id_prodi'),
        'angkatan' => 2026, 'status_akademik' => 'AKTIF', 'email' => 'm99@siasat.test',
    ], '672026099 / Mahasiswa Uji'],
    'akun admin' => ['/api/admin/akun', fn () => ['username' => 'admin2', 'email' => 'a2@siasat.test'], 'admin2'],
    'kelas' => ['/api/admin/kelas', fn () => [
        'kode_mk' => 'TC301', 'id_periode' => DB::table('periode_akademik')->where('is_aktif', true)->value('id_periode'),
        'kode_kelas' => 'Z', 'kuota' => 10, 'dosen' => [['kode_dosen' => 'D001', 'peran' => 'KOORDINATOR']],
        'jadwal' => [['id_ruang' => DB::table('ruang')->value('id_ruang'), 'hari' => 7, 'jam_mulai' => '19:00', 'jam_selesai' => '20:00']],
    ], 'TC301 / Z'],
    'kategori' => ['/api/admin/kategori-keaktifan', fn () => ['nama_kategori' => 'Kategori Uji'], 'Kategori Uji'],
    'keaktifan' => ['/api/admin/keaktifan', fn () => [
        'nim' => '672025002', 'id_kategori' => DB::table('kategori_keaktifan')->value('id_kategori'),
        'nama_kegiatan' => 'Lomba', 'tanggal_kegiatan' => '2026-01-10', 'poin' => 5,
    ], '672025002 / Lomba'],
    'tagihan' => ['/api/admin/tagihan', fn () => [
        'nim' => '672025002', 'id_periode' => DB::table('periode_akademik')->where('is_aktif', true)->value('id_periode'),
        'jenis' => 'PELUNASAN', 'detail' => [['nama_komponen' => 'BPP', 'nominal' => 1000]],
    ], '672025002 / PELUNASAN'],
    'periode' => ['/api/admin/periode', fn () => [
        'tahun_ajaran' => '2031/2032', 'tipe_semester' => 'GANJIL', 'tgl_mulai' => '2031-08-01', 'tgl_selesai' => '2031-12-01',
        'reg_ulang_buka' => '2031-07-01T08:00', 'reg_ulang_tutup' => '2031-07-10T08:00',
        'krs_buka' => '2031-07-11T08:00', 'krs_tutup' => '2031-07-20T08:00',
    ], '2031/2032 / GANJIL'],
    'skala' => ['/api/admin/skala-nilai', function () {
        DB::table('skala_nilai')->where('nilai_huruf', 'E')->update(['nilai_min' => 20]);

        return ['nilai_huruf' => 'T', 'bobot' => 0, 'nilai_min' => 0, 'nilai_max' => 19.99];
    }, 'T'],
]);

test('a failing log does not turn a saved change into an error', function (): void {
    Schema::drop('riwayat_admin');

    $this->postJson('/api/admin/fakultas', ['kode_fakultas' => 'FH', 'nama_fakultas' => 'Fakultas Hukum'])->assertSuccessful();

    expect(DB::table('fakultas')->where('kode_fakultas', 'FH')->exists())->toBeTrue();
});

test('a grade correction is still cancelled when it cannot be logged', function (): void {
    $krs = DB::table('krs')->where('status', 'DISETUJUI')->first();
    $lama = DB::table('nilai')->where('id_krs', $krs->id_krs)->value('nilai_angka');
    Schema::drop('riwayat_admin');

    $this->putJson("/api/admin/pemantauan/{$krs->id_kelas}/nilai/{$krs->id_krs}", ['nilai_angka' => 12, 'alasan' => 'Alasan sah'])
        ->assertStatus(500);

    expect(DB::table('nilai')->where('id_krs', $krs->id_krs)->value('nilai_angka'))->toBe($lama);
});
