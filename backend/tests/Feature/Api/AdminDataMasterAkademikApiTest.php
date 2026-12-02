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
function validMatakuliahPayload(array $overrides = []): array
{
    return array_merge([
        'kode_mk' => 'TC901',
        'id_prodi' => 1,
        'nama_mk' => 'Kecerdasan Buatan',
        'sks_teori' => 2,
        'sks_praktik' => 1,
        'semester_paket' => 5,
    ], $overrides);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validRuangPayload(array $overrides = []): array
{
    return array_merge([
        'kode_ruang' => 'FTI-501',
        'nama_ruang' => 'Ruang Teori 501',
        'kapasitas' => 45,
    ], $overrides);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validSkalaPayload(array $overrides = []): array
{
    return array_merge([
        'nilai_huruf' => 'F',
        'bobot' => '0.00',
        'nilai_min' => '0.00',
        'nilai_max' => '0.00',
    ], $overrides);
}

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(SiasatDemoSeeder::class);
    $this->adminToken = loginAs('admin');
});

test('only admin can reach the matakuliah, ruang, and skala nilai endpoints', function (string $endpoint, ?string $username) {
    $request = $username === null ? $this : $this->withToken(loginAs($username));

    $response = $request->getJson($endpoint);

    $username === null ? $response->assertUnauthorized() : $response->assertForbidden();
})->with([
    'matakuliah' => ['/api/admin/matakuliah'],
    'ruang' => ['/api/admin/ruang'],
    'skala nilai' => ['/api/admin/skala-nilai'],
])->with([
    'guest' => [null],
    'mahasiswa' => ['672025001'],
    'dosen' => ['dosen1'],
]);

// ---------------------------------------------------------------- Mata kuliah

test('lists courses with their study program and number of classes', function () {
    $response = $this->withToken($this->adminToken)->getJson('/api/admin/matakuliah');

    $response->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('data.0.kode_mk', 'TC101')
        ->assertJsonPath('data.0.sks', 4)
        ->assertJsonPath('data.0.sks_teori', 2)
        ->assertJsonPath('data.0.sks_praktik', 2)
        ->assertJsonPath('data.0.kode_prodi', '672');

    expect(collect($response->json('data'))->sum('jumlah_kelas'))->toBeGreaterThan(0);
});

test('creates a course, uppercases its code, and sets credits to theory plus practice', function () {
    $this->withToken($this->adminToken)
        ->postJson('/api/admin/matakuliah', validMatakuliahPayload(['kode_mk' => ' tc901 ']))
        ->assertCreated()
        ->assertJsonPath('data.kode_mk', 'TC901')
        ->assertJsonPath('data.sks', 3)
        ->assertJsonPath('data.jumlah_kelas', 0);

    $this->assertDatabaseHas('matakuliah', ['kode_mk' => 'TC901', 'sks' => 3]);
});

test('accepts a course without a package semester', function () {
    $this->withToken($this->adminToken)
        ->postJson('/api/admin/matakuliah', validMatakuliahPayload(['semester_paket' => null]))
        ->assertCreated()
        ->assertJsonPath('data.semester_paket', null);
});

test('ignores a client supplied total of credits', function () {
    $this->withToken($this->adminToken)
        ->postJson('/api/admin/matakuliah', validMatakuliahPayload(['sks' => 99]))
        ->assertCreated()
        ->assertJsonPath('data.sks', 3);
});

test('rejects invalid course data', function (array $overrides, string $errorField) {
    $this->withToken($this->adminToken)
        ->postJson('/api/admin/matakuliah', validMatakuliahPayload($overrides))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($errorField);
})->with([
    'missing code' => [['kode_mk' => ''], 'kode_mk'],
    'code longer than 15 characters' => [['kode_mk' => str_repeat('A', 16)], 'kode_mk'],
    'code with a space' => [['kode_mk' => 'TC 9'], 'kode_mk'],
    'duplicate code in another letter case' => [['kode_mk' => 'tc101'], 'kode_mk'],
    'unknown study program' => [['id_prodi' => 999], 'id_prodi'],
    'missing name' => [['nama_mk' => ''], 'nama_mk'],
    'name longer than 150 characters' => [['nama_mk' => str_repeat('a', 151)], 'nama_mk'],
    'negative theory credits' => [['sks_teori' => -1], 'sks_teori'],
    'practice credits too high' => [['sks_praktik' => 11], 'sks_praktik'],
    'no credits at all' => [['sks_teori' => 0, 'sks_praktik' => 0], 'sks_teori'],
    'package semester zero' => [['semester_paket' => 0], 'semester_paket'],
    'package semester too high' => [['semester_paket' => 15], 'semester_paket'],
]);

test('updates a course but never changes its code', function () {
    $this->withToken($this->adminToken)
        ->putJson('/api/admin/matakuliah/tc101', validMatakuliahPayload([
            'kode_mk' => 'HACK',
            'nama_mk' => 'Algoritma Lanjut',
            'sks_teori' => 3,
            'sks_praktik' => 1,
        ]))
        ->assertOk()
        ->assertJsonPath('data.kode_mk', 'TC101')
        ->assertJsonPath('data.nama_mk', 'Algoritma Lanjut')
        ->assertJsonPath('data.sks', 4);

    $this->assertDatabaseMissing('matakuliah', ['kode_mk' => 'HACK']);
});

test('deletes an unused course but refuses one used by a class', function () {
    $this->withToken($this->adminToken)->postJson('/api/admin/matakuliah', validMatakuliahPayload())->assertCreated();

    $this->withToken($this->adminToken)->deleteJson('/api/admin/matakuliah/TC901')->assertOk();
    $this->assertDatabaseMissing('matakuliah', ['kode_mk' => 'TC901']);

    $kodeDipakai = DB::table('kelas')->value('kode_mk');
    $this->withToken($this->adminToken)->deleteJson("/api/admin/matakuliah/{$kodeDipakai}")->assertConflict();
    $this->assertDatabaseHas('matakuliah', ['kode_mk' => $kodeDipakai]);
});

test('returns not found for an unknown course', function (string $method) {
    $this->withToken($this->adminToken)
        ->json($method, '/api/admin/matakuliah/ZZ999', validMatakuliahPayload())
        ->assertNotFound();
})->with(['PUT', 'DELETE']);

// ---------------------------------------------------------------------- Ruang

test('lists rooms ordered by code with their number of schedules', function () {
    $response = $this->withToken($this->adminToken)->getJson('/api/admin/ruang');

    $response->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('data.0.kode_ruang', 'FTI-401')
        ->assertJsonPath('data.2.kode_ruang', 'LAB-RPL')
        ->assertJsonPath('data.2.kapasitas', 30);

    expect(collect($response->json('data'))->sum('jumlah_jadwal'))->toBeGreaterThan(0);
});

test('creates a room and stores its code in uppercase', function () {
    $this->withToken($this->adminToken)
        ->postJson('/api/admin/ruang', validRuangPayload(['kode_ruang' => ' fti-501 ']))
        ->assertCreated()
        ->assertJsonPath('data.kode_ruang', 'FTI-501')
        ->assertJsonPath('data.jumlah_jadwal', 0);

    $this->assertDatabaseHas('ruang', ['kode_ruang' => 'FTI-501', 'kapasitas' => 45]);
});

test('rejects invalid room data', function (array $overrides, string $errorField) {
    $this->withToken($this->adminToken)
        ->postJson('/api/admin/ruang', validRuangPayload($overrides))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($errorField);
})->with([
    'missing code' => [['kode_ruang' => ''], 'kode_ruang'],
    'code longer than 20 characters' => [['kode_ruang' => str_repeat('A', 21)], 'kode_ruang'],
    'code with a space' => [['kode_ruang' => 'FTI 501'], 'kode_ruang'],
    'duplicate code in another letter case' => [['kode_ruang' => 'lab-rpl'], 'kode_ruang'],
    'missing name' => [['nama_ruang' => ''], 'nama_ruang'],
    'name longer than 50 characters' => [['nama_ruang' => str_repeat('a', 51)], 'nama_ruang'],
    'zero capacity' => [['kapasitas' => 0], 'kapasitas'],
    'capacity too high' => [['kapasitas' => 1001], 'kapasitas'],
    'decimal capacity' => [['kapasitas' => '30.5'], 'kapasitas'],
]);

test('updates a room and lets it keep its own code', function () {
    $this->withToken($this->adminToken)
        ->putJson('/api/admin/ruang/1', validRuangPayload(['kode_ruang' => 'FTI-401', 'kapasitas' => 50]))
        ->assertOk()
        ->assertJsonPath('data.kapasitas', 50);

    $this->withToken($this->adminToken)
        ->putJson('/api/admin/ruang/1', validRuangPayload(['kode_ruang' => 'LAB-RPL']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('kode_ruang');
});

test('deletes an unused room but refuses one used by a schedule', function () {
    $idBaru = $this->withToken($this->adminToken)
        ->postJson('/api/admin/ruang', validRuangPayload())
        ->json('data.id_ruang');

    $this->withToken($this->adminToken)->deleteJson("/api/admin/ruang/{$idBaru}")->assertOk();
    $this->assertDatabaseMissing('ruang', ['id_ruang' => $idBaru]);

    $idDipakai = DB::table('jadwal_kelas')->value('id_ruang');
    $this->withToken($this->adminToken)->deleteJson("/api/admin/ruang/{$idDipakai}")->assertConflict();
    $this->assertDatabaseHas('ruang', ['id_ruang' => $idDipakai]);
});

test('returns not found for an unknown room', function (string $method) {
    $this->withToken($this->adminToken)
        ->json($method, '/api/admin/ruang/999', validRuangPayload())
        ->assertNotFound();
})->with(['PUT', 'DELETE']);

// ----------------------------------------------------------------- Skala nilai

test('lists the grade scale from the highest weight with decimals as strings', function () {
    $response = $this->withToken($this->adminToken)->getJson('/api/admin/skala-nilai');

    $response->assertOk()
        ->assertJsonCount(7, 'data')
        ->assertJsonPath('data.0.nilai_huruf', 'A')
        ->assertJsonPath('data.0.bobot', '4.00')
        ->assertJsonPath('data.0.nilai_min', '85.00')
        ->assertJsonPath('data.6.nilai_huruf', 'E')
        ->assertJsonPath('data.6.nilai_max', '39.99');
});

test('creates a letter grade in a free range and uppercases the letter', function () {
    DB::table('skala_nilai')->where('nilai_huruf', 'E')->update(['nilai_min' => 10]);

    $this->withToken($this->adminToken)
        ->postJson('/api/admin/skala-nilai', validSkalaPayload(['nilai_huruf' => 'f', 'nilai_min' => '0', 'nilai_max' => '9.99']))
        ->assertCreated()
        ->assertJsonPath('data.nilai_huruf', 'F')
        ->assertJsonPath('data.nilai_max', '9.99');
});

test('rejects invalid grade scale data', function (array $overrides, string $errorField) {
    $this->withToken($this->adminToken)
        ->postJson('/api/admin/skala-nilai', validSkalaPayload($overrides))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($errorField);
})->with([
    'missing letter' => [['nilai_huruf' => ''], 'nilai_huruf'],
    'letter longer than 2 characters' => [['nilai_huruf' => 'ABC'], 'nilai_huruf'],
    'letter with a digit' => [['nilai_huruf' => 'A1'], 'nilai_huruf'],
    'duplicate letter in another case' => [['nilai_huruf' => 'ab'], 'nilai_huruf'],
    'weight above 4' => [['bobot' => '4.5'], 'bobot'],
    'negative weight' => [['bobot' => '-1'], 'bobot'],
    'weight with three decimals' => [['bobot' => '3.255'], 'bobot'],
    'minimum below 0' => [['nilai_min' => '-1'], 'nilai_min'],
    'maximum above 100' => [['nilai_max' => '101'], 'nilai_max'],
    'non numeric maximum' => [['nilai_max' => 'tinggi'], 'nilai_max'],
    'minimum above maximum' => [['nilai_min' => '50', 'nilai_max' => '40'], 'nilai_min'],
    'range overlapping an existing grade' => [['nilai_min' => '30', 'nilai_max' => '45'], 'nilai_min'],
]);

test('updates a grade, lets it keep its own range, and never changes its letter', function () {
    $this->withToken($this->adminToken)
        ->putJson('/api/admin/skala-nilai/b', validSkalaPayload([
            'nilai_huruf' => 'Z',
            'bobot' => '3.10',
            'nilai_min' => '70',
            'nilai_max' => '79.99',
        ]))
        ->assertOk()
        ->assertJsonPath('data.nilai_huruf', 'B')
        ->assertJsonPath('data.bobot', '3.10');

    $this->withToken($this->adminToken)
        ->putJson('/api/admin/skala-nilai/B', validSkalaPayload(['bobot' => '3', 'nilai_min' => '60', 'nilai_max' => '79.99']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('nilai_min');
});

test('deletes an unused grade but refuses one that student grades use', function () {
    $this->withToken($this->adminToken)->deleteJson('/api/admin/skala-nilai/E')->assertOk();
    $this->assertDatabaseMissing('skala_nilai', ['nilai_huruf' => 'E']);

    $dipakai = DB::table('nilai')->value('nilai_huruf');
    $this->withToken($this->adminToken)->deleteJson("/api/admin/skala-nilai/{$dipakai}")->assertConflict();
    $this->assertDatabaseHas('skala_nilai', ['nilai_huruf' => $dipakai]);
});

test('returns not found for an unknown grade', function (string $method) {
    $this->withToken($this->adminToken)
        ->json($method, '/api/admin/skala-nilai/ZZ', validSkalaPayload())
        ->assertNotFound();
})->with(['PUT', 'DELETE']);
