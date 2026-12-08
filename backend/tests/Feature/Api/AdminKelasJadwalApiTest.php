<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * A class that fits in free slots of the seeded active period (id 3).
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validKelasPayload(array $overrides = []): array
{
    return array_merge([
        'kode_mk' => 'TC301',
        'id_periode' => 3,
        'kode_kelas' => 'B',
        'kuota' => 40,
        'dosen' => [['kode_dosen' => 'D001', 'peran' => 'KOORDINATOR']],
        'jadwal' => [['id_ruang' => 3, 'hari' => 5, 'jam_mulai' => '13:00', 'jam_selesai' => '15:30']],
    ], $overrides);
}

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(SiasatDemoSeeder::class);
    $this->adminToken = loginAs('admin');
});

test('only admin can reach the kelas endpoint', function (?string $username) {
    $request = $username === null ? $this : $this->actingAs(loginAs($username));

    $response = $request->getJson('/api/admin/kelas');

    $username === null ? $response->assertUnauthorized() : $response->assertForbidden();
})->with([
    'guest' => [null],
    'mahasiswa' => ['672025001'],
    'dosen' => ['dosen1'],
]);

test('lists classes with course, period, lecturers, schedule, and enrolment count', function () {
    $response = $this->actingAs($this->adminToken)->getJson('/api/admin/kelas');

    $response->assertOk()->assertJsonCount(11, 'data');

    $kelas = collect($response->json('data'))->firstWhere('id_kelas', 1);
    expect($kelas['kode_mk'])->toBe('TC101')
        ->and($kelas['nama_mk'])->toBe('Algoritma dan Pemrograman')
        ->and($kelas['tahun_ajaran'])->toBe('2025/2026')
        ->and($kelas['jumlah_peserta'])->toBeGreaterThan(0)
        ->and($kelas['dosen'])->toBe([['kode_dosen' => 'D002', 'nama_dosen' => 'Maria Wulandari, M.T.', 'peran' => 'KOORDINATOR']])
        ->and($kelas['jadwal'][0]['hari_nama'])->toBe('Senin')
        ->and($kelas['jadwal'][0]['jam_mulai'])->toBe('07:00')
        ->and($kelas['jadwal'][0]['kode_ruang'])->toBe('FTI-402');
});

test('lists the active period first and can filter by period', function () {
    $semua = $this->actingAs($this->adminToken)->getJson('/api/admin/kelas')->json('data');
    expect($semua[0]['periode_aktif'])->toBeTrue();

    $this->actingAs($this->adminToken)
        ->getJson('/api/admin/kelas?id_periode=3')
        ->assertOk()
        ->assertJsonCount(6, 'data');
});

test('creates a class with lecturers and schedule in one request', function () {
    $this->actingAs($this->adminToken)
        ->postJson('/api/admin/kelas', validKelasPayload(['kode_mk' => ' tc301 ', 'kode_kelas' => ' b ']))
        ->assertCreated()
        ->assertJsonPath('data.kode_mk', 'TC301')
        ->assertJsonPath('data.kode_kelas', 'B')
        ->assertJsonPath('data.jumlah_peserta', 0)
        ->assertJsonPath('data.dosen.0.kode_dosen', 'D001')
        ->assertJsonPath('data.jadwal.0.hari_nama', 'Jumat')
        ->assertJsonPath('data.jadwal.0.jam_selesai', '15:30');

    $idKelas = DB::table('kelas')->where('kode_mk', 'TC301')->where('kode_kelas', 'B')->value('id_kelas');
    $this->assertDatabaseHas('dosen_kelas', ['id_kelas' => $idKelas, 'kode_dosen' => 'D001', 'peran' => 'KOORDINATOR']);
    $this->assertDatabaseHas('jadwal_kelas', ['id_kelas' => $idKelas, 'jam_mulai' => '13:00:00']);
});

test('creates a class with several lecturers and schedule rows', function () {
    $this->actingAs($this->adminToken)
        ->postJson('/api/admin/kelas', validKelasPayload([
            'dosen' => [
                ['kode_dosen' => 'D001', 'peran' => 'KOORDINATOR'],
                ['kode_dosen' => 'D003', 'peran' => 'ANGGOTA'],
            ],
            'jadwal' => [
                ['id_ruang' => 3, 'hari' => 5, 'jam_mulai' => '13:00', 'jam_selesai' => '15:30'],
                ['id_ruang' => 1, 'hari' => 6, 'jam_mulai' => '08:00', 'jam_selesai' => '10:00'],
            ],
        ]))
        ->assertCreated()
        ->assertJsonCount(2, 'data.dosen')
        ->assertJsonCount(2, 'data.jadwal')
        ->assertJsonPath('data.dosen.0.peran', 'KOORDINATOR');
});

test('rejects invalid class data and stores nothing', function (array $overrides, string $errorField) {
    $kelasSebelum = DB::table('kelas')->count();

    $this->actingAs($this->adminToken)
        ->postJson('/api/admin/kelas', validKelasPayload($overrides))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($errorField);

    expect(DB::table('kelas')->count())->toBe($kelasSebelum);
})->with([
    'unknown course' => [['kode_mk' => 'ZZ999'], 'kode_mk'],
    'unknown period' => [['id_periode' => 999], 'id_periode'],
    'missing class code' => [['kode_kelas' => ''], 'kode_kelas'],
    'class code longer than 5 characters' => [['kode_kelas' => 'ABCDEF'], 'kode_kelas'],
    'class code with a space' => [['kode_kelas' => 'A 1'], 'kode_kelas'],
    'zero quota' => [['kuota' => 0], 'kuota'],
    'quota too high' => [['kuota' => 501], 'kuota'],
    'no lecturers' => [['dosen' => []], 'dosen'],
    'unknown lecturer' => [['dosen' => [['kode_dosen' => 'ZZ9', 'peran' => 'KOORDINATOR']]], 'dosen.0.kode_dosen'],
    'unknown lecturer role' => [['dosen' => [['kode_dosen' => 'D001', 'peran' => 'KETUA']]], 'dosen.0.peran'],
    'no schedule' => [['jadwal' => []], 'jadwal'],
    'unknown room' => [['jadwal' => [['id_ruang' => 99, 'hari' => 5, 'jam_mulai' => '13:00', 'jam_selesai' => '15:30']]], 'jadwal.0.id_ruang'],
    'day out of range' => [['jadwal' => [['id_ruang' => 3, 'hari' => 8, 'jam_mulai' => '13:00', 'jam_selesai' => '15:30']]], 'jadwal.0.hari'],
    'bad time format' => [['jadwal' => [['id_ruang' => 3, 'hari' => 5, 'jam_mulai' => '1pm', 'jam_selesai' => '15:30']]], 'jadwal.0.jam_mulai'],
    'end before start' => [['jadwal' => [['id_ruang' => 3, 'hari' => 5, 'jam_mulai' => '15:30', 'jam_selesai' => '13:00']]], 'jadwal.0.jam_selesai'],
    'same lecturer twice' => [['dosen' => [['kode_dosen' => 'D001', 'peran' => 'KOORDINATOR'], ['kode_dosen' => 'D001', 'peran' => 'ANGGOTA']]], 'dosen.1.kode_dosen'],
    'two coordinators' => [['dosen' => [['kode_dosen' => 'D001', 'peran' => 'KOORDINATOR'], ['kode_dosen' => 'D003', 'peran' => 'KOORDINATOR']]], 'dosen'],
    'no coordinator' => [['dosen' => [['kode_dosen' => 'D001', 'peran' => 'ANGGOTA']]], 'dosen'],
    'schedule rows overlapping each other' => [['jadwal' => [
        ['id_ruang' => 3, 'hari' => 5, 'jam_mulai' => '13:00', 'jam_selesai' => '15:30'],
        ['id_ruang' => 1, 'hari' => 5, 'jam_mulai' => '15:00', 'jam_selesai' => '16:00'],
    ]], 'jadwal.1.jam_mulai'],
]);

test('rejects a class code that is already used for the course and period (BR-04)', function () {
    $this->actingAs($this->adminToken)
        ->postJson('/api/admin/kelas', validKelasPayload(['kode_mk' => 'TC305', 'kode_kelas' => 'a']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('kode_kelas');
});

test('allows the same class code in another period', function () {
    $this->actingAs($this->adminToken)
        ->postJson('/api/admin/kelas', validKelasPayload(['id_periode' => 2, 'kode_mk' => 'TC201', 'kode_kelas' => 'A']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('kode_kelas');

    $this->actingAs($this->adminToken)
        ->postJson('/api/admin/kelas', validKelasPayload(['id_periode' => 1, 'kode_mk' => 'TC201', 'kode_kelas' => 'A']))
        ->assertCreated();
});

test('rejects a room that another class uses at an overlapping time in the same period (FR-20)', function () {
    $response = $this->actingAs($this->adminToken)
        ->postJson('/api/admin/kelas', validKelasPayload([
            'jadwal' => [['id_ruang' => 2, 'hari' => 1, 'jam_mulai' => '09:00', 'jam_selesai' => '11:00']],
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('jadwal.0.jam_mulai');

    expect($response->json('errors')['jadwal.0.jam_mulai'][0])
        ->toBe('Ruang FTI-402 sudah dipakai TC305 kelas A pada Senin 08:00-10:30.');
});

test('allows back to back classes in the same room', function () {
    $this->actingAs($this->adminToken)
        ->postJson('/api/admin/kelas', validKelasPayload([
            'jadwal' => [['id_ruang' => 2, 'hari' => 1, 'jam_mulai' => '10:30', 'jam_selesai' => '12:00']],
        ]))
        ->assertCreated();
});

test('allows the same room and time in another period', function () {
    $this->actingAs($this->adminToken)
        ->postJson('/api/admin/kelas', validKelasPayload([
            'id_periode' => 2,
            'jadwal' => [['id_ruang' => 2, 'hari' => 1, 'jam_mulai' => '07:00', 'jam_selesai' => '09:30']],
        ]))
        ->assertCreated();
});

test('rejects a lecturer who already teaches at an overlapping time in the same period', function () {
    $response = $this->actingAs($this->adminToken)
        ->postJson('/api/admin/kelas', validKelasPayload([
            'dosen' => [['kode_dosen' => 'D002', 'peran' => 'KOORDINATOR']],
            'jadwal' => [['id_ruang' => 1, 'hari' => 1, 'jam_mulai' => '09:00', 'jam_selesai' => '10:00']],
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('jadwal.0.jam_mulai');

    expect($response->json('errors')['jadwal.0.jam_mulai'][0])
        ->toBe('Dosen Maria Wulandari, M.T. sudah mengajar TC305 kelas A pada Senin 08:00-10:30.');
});

test('a lecturer clash counts for every lecturer of the class, not only the coordinator', function () {
    $this->actingAs($this->adminToken)
        ->postJson('/api/admin/kelas', validKelasPayload([
            'dosen' => [
                ['kode_dosen' => 'D001', 'peran' => 'KOORDINATOR'],
                ['kode_dosen' => 'D002', 'peran' => 'ANGGOTA'],
            ],
            'jadwal' => [['id_ruang' => 1, 'hari' => 1, 'jam_mulai' => '09:00', 'jam_selesai' => '10:00']],
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('jadwal.0.jam_mulai');
});

test('updates quota, lecturers, and schedule but never the course, period, or class code', function () {
    $this->actingAs($this->adminToken)
        ->putJson('/api/admin/kelas/6', validKelasPayload([
            'kode_mk' => 'TC101',
            'id_periode' => 1,
            'kode_kelas' => 'Z',
            'kuota' => 45,
            'dosen' => [['kode_dosen' => 'D003', 'peran' => 'KOORDINATOR']],
            'jadwal' => [['id_ruang' => 3, 'hari' => 5, 'jam_mulai' => '13:00', 'jam_selesai' => '15:30']],
        ]))
        ->assertOk()
        ->assertJsonPath('data.kode_mk', 'TC301')
        ->assertJsonPath('data.id_periode', 3)
        ->assertJsonPath('data.kode_kelas', 'A')
        ->assertJsonPath('data.kuota', 45)
        ->assertJsonPath('data.dosen.0.kode_dosen', 'D003')
        ->assertJsonPath('data.jadwal.0.hari_nama', 'Jumat');

    expect(DB::table('dosen_kelas')->where('id_kelas', 6)->count())->toBe(1)
        ->and(DB::table('jadwal_kelas')->where('id_kelas', 6)->count())->toBe(1);
});

test('saving a class again does not clash with its own schedule', function () {
    $this->actingAs($this->adminToken)
        ->putJson('/api/admin/kelas/10', validKelasPayload([
            'dosen' => [['kode_dosen' => 'D002', 'peran' => 'KOORDINATOR']],
            'jadwal' => [['id_ruang' => 2, 'hari' => 1, 'jam_mulai' => '08:00', 'jam_selesai' => '10:30']],
        ]))
        ->assertOk();
});

test('rejects an update that clashes with another class', function () {
    $this->actingAs($this->adminToken)
        ->putJson('/api/admin/kelas/6', validKelasPayload([
            'jadwal' => [['id_ruang' => 2, 'hari' => 1, 'jam_mulai' => '08:00', 'jam_selesai' => '10:00']],
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('jadwal.0.jam_mulai');

    expect(DB::table('jadwal_kelas')->where('id_kelas', 6)->value('id_ruang'))->toBe(3);
});

test('rejects a quota smaller than the number of enrolled students', function () {
    $peserta = DB::table('krs')->where('id_kelas', 1)->whereIn('status', ['DIAJUKAN', 'DISETUJUI'])->count();

    $this->actingAs($this->adminToken)
        ->putJson('/api/admin/kelas/1', validKelasPayload([
            'kuota' => $peserta - 1,
            'dosen' => [['kode_dosen' => 'D002', 'peran' => 'KOORDINATOR']],
            'jadwal' => [['id_ruang' => 2, 'hari' => 1, 'jam_mulai' => '07:00', 'jam_selesai' => '09:30']],
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('kuota');

    $this->actingAs($this->adminToken)
        ->putJson('/api/admin/kelas/1', validKelasPayload([
            'kuota' => $peserta,
            'dosen' => [['kode_dosen' => 'D002', 'peran' => 'KOORDINATOR']],
            'jadwal' => [['id_ruang' => 2, 'hari' => 1, 'jam_mulai' => '07:00', 'jam_selesai' => '09:30']],
        ]))
        ->assertOk();
});

test('deletes an unused class with its lecturers and schedule but refuses one with enrolments', function () {
    $idBaru = $this->actingAs($this->adminToken)
        ->postJson('/api/admin/kelas', validKelasPayload())
        ->json('data.id_kelas');

    $this->actingAs($this->adminToken)->deleteJson("/api/admin/kelas/{$idBaru}")->assertOk();
    $this->assertDatabaseMissing('kelas', ['id_kelas' => $idBaru]);
    $this->assertDatabaseMissing('dosen_kelas', ['id_kelas' => $idBaru]);
    $this->assertDatabaseMissing('jadwal_kelas', ['id_kelas' => $idBaru]);

    $this->actingAs($this->adminToken)->deleteJson('/api/admin/kelas/1')->assertConflict();
    $this->assertDatabaseHas('kelas', ['id_kelas' => 1]);
    $this->assertDatabaseHas('jadwal_kelas', ['id_kelas' => 1]);
});

test('returns not found for an unknown class', function (string $method) {
    $this->actingAs($this->adminToken)
        ->json($method, '/api/admin/kelas/999', validKelasPayload())
        ->assertNotFound();
})->with(['PUT', 'DELETE']);

test('rejects non-text class hours instead of crashing', function (string $field, mixed $value) {
    $jadwal = array_replace(validKelasPayload()['jadwal'][0], [$field => $value]);
    $payload = validKelasPayload(['jadwal' => [$jadwal]]);
    $this->actingAs($this->adminToken);

    $this->postJson('/api/admin/kelas', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors("jadwal.0.{$field}");
    $this->putJson('/api/admin/kelas/1', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors("jadwal.0.{$field}");
})->with(['jam_mulai', 'jam_selesai'])->with([
    'huge integer' => [99999999999999999999],
    'huge float' => [1.0e100],
    'integer' => [7],
    'array' => [['07:00']],
]);

test('still rejects an end hour that is not after the start hour', function (string $selesai) {
    $jadwal = array_replace(validKelasPayload()['jadwal'][0], ['jam_mulai' => '13:00', 'jam_selesai' => $selesai]);

    $this->actingAs($this->adminToken)
        ->postJson('/api/admin/kelas', validKelasPayload(['jadwal' => [$jadwal]]))
        ->assertUnprocessable()
        ->assertJsonPath('errors', ['jadwal.0.jam_selesai' => ['Jam selesai harus setelah jam mulai.']]);
})->with(['12:00', '13:00']);
