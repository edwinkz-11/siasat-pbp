<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validFakultasPayload(array $overrides = []): array
{
    return array_merge([
        'kode_fakultas' => 'FEB',
        'nama_fakultas' => 'Fakultas Ekonomi dan Bisnis',
    ], $overrides);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validProdiPayload(array $overrides = []): array
{
    return array_merge([
        'id_fakultas' => 1,
        'kode_prodi' => '682',
        'nama_prodi' => 'Sistem Informasi',
        'jenjang' => 'S1',
        'sks_min_lulus' => 144,
        'biaya_registrasi' => '1500000',
        'biaya_bpp' => '1000000.50',
        'biaya_per_sks' => '225000',
    ], $overrides);
}

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(SiasatDemoSeeder::class);
    $this->adminToken = loginAs('admin');
});

test('only admin can reach the fakultas and prodi endpoints', function (string $endpoint, ?string $username) {
    $request = $username === null ? $this : $this->withToken(loginAs($username));

    $response = $request->getJson($endpoint);

    $username === null ? $response->assertUnauthorized() : $response->assertForbidden();
})->with([
    'fakultas' => ['/api/admin/fakultas'],
    'prodi' => ['/api/admin/prodi'],
])->with([
    'guest' => [null],
    'mahasiswa' => ['672025001'],
    'dosen' => ['dosen1'],
]);

test('lists faculties ordered by code with their number of study programs', function () {
    $this->withToken($this->adminToken)
        ->getJson('/api/admin/fakultas')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.kode_fakultas', 'FISKOM')
        ->assertJsonPath('data.0.jumlah_prodi', 1)
        ->assertJsonPath('data.1.kode_fakultas', 'FTI')
        ->assertJsonPath('data.1.nama_fakultas', 'Fakultas Teknologi Informasi');
});

test('creates a faculty and stores its code in uppercase', function () {
    $this->withToken($this->adminToken)
        ->postJson('/api/admin/fakultas', validFakultasPayload(['kode_fakultas' => ' feb ']))
        ->assertCreated()
        ->assertJsonPath('data.kode_fakultas', 'FEB')
        ->assertJsonPath('data.jumlah_prodi', 0);

    $this->assertDatabaseHas('fakultas', ['kode_fakultas' => 'FEB']);
});

test('rejects invalid faculty data', function (array $overrides, string $errorField) {
    $this->withToken($this->adminToken)
        ->postJson('/api/admin/fakultas', validFakultasPayload($overrides))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($errorField);
})->with([
    'missing code' => [['kode_fakultas' => ''], 'kode_fakultas'],
    'code longer than 10 characters' => [['kode_fakultas' => 'ABCDEFGHIJK'], 'kode_fakultas'],
    'code with a space' => [['kode_fakultas' => 'FE B'], 'kode_fakultas'],
    'duplicate code in another letter case' => [['kode_fakultas' => 'fti'], 'kode_fakultas'],
    'missing name' => [['nama_fakultas' => ''], 'nama_fakultas'],
    'name longer than 100 characters' => [['nama_fakultas' => str_repeat('a', 101)], 'nama_fakultas'],
]);

test('updates a faculty and lets it keep its own code', function () {
    $this->withToken($this->adminToken)
        ->putJson('/api/admin/fakultas/1', validFakultasPayload([
            'kode_fakultas' => 'FTI',
            'nama_fakultas' => 'Fakultas Teknologi Informasi Satya Wacana',
        ]))
        ->assertOk()
        ->assertJsonPath('data.nama_fakultas', 'Fakultas Teknologi Informasi Satya Wacana');

    $this->withToken($this->adminToken)
        ->putJson('/api/admin/fakultas/1', validFakultasPayload(['kode_fakultas' => 'FISKOM']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('kode_fakultas');
});

test('deletes a faculty without study programs but refuses one that has them', function () {
    $idBaru = $this->withToken($this->adminToken)
        ->postJson('/api/admin/fakultas', validFakultasPayload())
        ->json('data.id_fakultas');

    $this->withToken($this->adminToken)->deleteJson("/api/admin/fakultas/{$idBaru}")->assertOk();
    $this->assertDatabaseMissing('fakultas', ['id_fakultas' => $idBaru]);

    $this->withToken($this->adminToken)->deleteJson('/api/admin/fakultas/1')->assertConflict();
    $this->assertDatabaseHas('fakultas', ['id_fakultas' => 1]);
});

test('lists study programs with faculty, money as strings, and usage counts', function () {
    $response = $this->withToken($this->adminToken)->getJson('/api/admin/prodi');

    $response->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.kode_prodi', '362')
        ->assertJsonPath('data.1.kode_prodi', '672')
        ->assertJsonPath('data.1.kode_fakultas', 'FTI')
        ->assertJsonPath('data.1.jenjang', 'S1')
        ->assertJsonPath('data.1.sks_min_lulus', 144)
        ->assertJsonPath('data.1.biaya_registrasi', '1500000.00')
        ->assertJsonPath('data.1.biaya_per_sks', '225000.00');

    expect($response->json('data.1.jumlah_mahasiswa'))->toBeGreaterThan(0)
        ->and($response->json('data.1.jumlah_matakuliah'))->toBeGreaterThan(0);
});

test('creates a study program with its fees', function () {
    $this->withToken($this->adminToken)
        ->postJson('/api/admin/prodi', validProdiPayload())
        ->assertCreated()
        ->assertJsonPath('data.kode_prodi', '682')
        ->assertJsonPath('data.biaya_bpp', '1000000.50')
        ->assertJsonPath('data.jumlah_mahasiswa', 0);

    $this->assertDatabaseHas('prodi', ['kode_prodi' => '682', 'id_fakultas' => 1]);
});

test('rejects invalid study program data', function (array $overrides, string $errorField) {
    $this->withToken($this->adminToken)
        ->postJson('/api/admin/prodi', validProdiPayload($overrides))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($errorField);
})->with([
    'unknown faculty' => [['id_fakultas' => 999], 'id_fakultas'],
    'duplicate code' => [['kode_prodi' => '672'], 'kode_prodi'],
    'code with a symbol' => [['kode_prodi' => '68-2'], 'kode_prodi'],
    'unknown level' => [['jenjang' => 'S4'], 'jenjang'],
    'zero minimum credits' => [['sks_min_lulus' => 0], 'sks_min_lulus'],
    'minimum credits too high' => [['sks_min_lulus' => 401], 'sks_min_lulus'],
    'negative registration fee' => [['biaya_registrasi' => '-1'], 'biaya_registrasi'],
    'fee with three decimals' => [['biaya_bpp' => '1000.123'], 'biaya_bpp'],
    'fee larger than the column allows' => [['biaya_per_sks' => '10000000000'], 'biaya_per_sks'],
    'non numeric fee' => [['biaya_per_sks' => 'gratis'], 'biaya_per_sks'],
    'missing name' => [['nama_prodi' => ''], 'nama_prodi'],
]);

test('updates a study program and may move it to another faculty', function () {
    $idProdi = DB::table('prodi')->where('kode_prodi', '672')->value('id_prodi');

    $this->withToken($this->adminToken)
        ->putJson("/api/admin/prodi/{$idProdi}", validProdiPayload([
            'id_fakultas' => 2,
            'kode_prodi' => '672',
            'biaya_per_sks' => '250000',
        ]))
        ->assertOk()
        ->assertJsonPath('data.kode_fakultas', 'FISKOM')
        ->assertJsonPath('data.biaya_per_sks', '250000.00');
});

test('deletes an unused study program but refuses one used by courses or students', function () {
    $idBaru = $this->withToken($this->adminToken)
        ->postJson('/api/admin/prodi', validProdiPayload())
        ->json('data.id_prodi');

    $this->withToken($this->adminToken)->deleteJson("/api/admin/prodi/{$idBaru}")->assertOk();
    $this->assertDatabaseMissing('prodi', ['id_prodi' => $idBaru]);

    $idDipakai = DB::table('prodi')->where('kode_prodi', '672')->value('id_prodi');
    $this->withToken($this->adminToken)->deleteJson("/api/admin/prodi/{$idDipakai}")->assertConflict();
    $this->assertDatabaseHas('prodi', ['id_prodi' => $idDipakai]);
});

test('returns not found for an unknown faculty or study program', function (string $method, string $path) {
    $this->withToken($this->adminToken)
        ->json($method, $path, str_contains($path, '/prodi/') ? validProdiPayload() : validFakultasPayload())
        ->assertNotFound();
})->with([
    'update faculty' => ['PUT', '/api/admin/fakultas/999'],
    'delete faculty' => ['DELETE', '/api/admin/fakultas/999'],
    'update study program' => ['PUT', '/api/admin/prodi/999'],
    'delete study program' => ['DELETE', '/api/admin/prodi/999'],
]);
