<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(SiasatDemoSeeder::class);
});

test('only mahasiswa can access keaktifan endpoints', function (?string $username) {
    $request = $username === null ? $this : $this->withToken(loginAs($username));

    $response = $request->getJson('/api/mahasiswa/keaktifan');

    $username === null ? $response->assertUnauthorized() : $response->assertForbidden();
})->with([
    'guest' => [null],
    'admin' => ['admin'],
    'dosen' => ['dosen1'],
]);

test('returns 5 grouped kkm rumpun with student activities and total points', function () {
    $token = loginAs('672025001');

    $this->withToken($token)
        ->getJson('/api/mahasiswa/keaktifan')
        ->assertOk()
        ->assertJsonPath('data.mahasiswa.nim', '672025001')
        ->assertJsonPath('data.total_poin', 45)
        ->assertJsonCount(5, 'data.rumpun')
        ->assertJsonPath('data.rumpun.0.kode', '01')
        ->assertJsonPath('data.rumpun.0.nama_kategori', 'ORIENTASI MAHASISWA BARU')
        ->assertJsonPath('data.rumpun.0.total_poin', 0)
        ->assertJsonPath('data.rumpun.1.nama_kategori', 'KETERAMPILAN PROFESIONAL')
        ->assertJsonPath('data.rumpun.1.total_poin', 10)
        ->assertJsonPath('data.rumpun.1.items.0.kode_tingkat', 'F')
        ->assertJsonPath('data.rumpun.2.total_poin', 35)
        ->assertJsonCount(0, 'data.pengajuan');
});

test('stores a valid pengajuan kkm with evidence file and lets the student download it', function () {
    $token = loginAs('672025004');
    $file = UploadedFile::fake()->create('sertifikat-lomba.pdf', 120, 'application/pdf');

    $createResponse = $this->withToken($token)
        ->post('/api/mahasiswa/keaktifan/pengajuan', [
            'jenis_kegiatan' => 'KETERAMPILAN PROFESIONAL',
            'kegiatan' => 'KEGIATAN ILMIAH (SEMINAR, WORKSHOP, KONFERENSI, LOKAKARYA, DISKUSI)',
            'posisi' => 'PESERTA',
            'nama_kegiatan' => 'Seminar Nasional Cloud Computing',
            'waktu_kegiatan' => '15 April 2026',
            'kategori' => 'Nasional',
            'file_bukti' => $file,
        ], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.status', 'DIAJUKAN')
        ->assertJsonPath('data.nama_file_bukti', 'sertifikat-lomba.pdf')
        ->assertJsonPath('data.kategori', 'Nasional');

    $idPengajuan = $createResponse->json('data.id_pengajuan');

    $buktiResponse = $this->withToken($token)
        ->get("/api/mahasiswa/keaktifan/pengajuan/{$idPengajuan}/bukti")
        ->assertOk();

    expect($buktiResponse->headers->get('content-disposition'))->toStartWith('inline');

    // Another student cannot download this student's evidence file.
    $this->app['auth']->forgetGuards();
    $otherToken = loginAs('672025001');
    $this->withToken($otherToken)
        ->getJson("/api/mahasiswa/keaktifan/pengajuan/{$idPengajuan}/bukti")
        ->assertNotFound();
});

test('rejects mismatched dropdown combination or unsupported evidence file', function () {
    $token = loginAs('672025004');

    $this->withToken($token)
        ->post('/api/mahasiswa/keaktifan/pengajuan', [
            'jenis_kegiatan' => 'PENGEMBANGAN KARIR',
            'kegiatan' => 'PENELITIAN',
            'posisi' => 'PESERTA',
            'nama_kegiatan' => 'Tes Salah Cabang',
            'waktu_kegiatan' => '15 April 2026',
            'kategori' => 'Fakultas',
            'file_bukti' => UploadedFile::fake()->create('virus.exe', 10),
        ], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['kegiatan', 'file_bukti']);
});
