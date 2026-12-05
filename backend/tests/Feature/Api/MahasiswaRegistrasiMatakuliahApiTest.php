<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(SiasatDemoSeeder::class);
});

test('only mahasiswa can access registrasi matakuliah endpoints', function (?string $username, string $method, string $path) {
    $request = $username === null ? $this : $this->withToken(loginAs($username));

    $response = $request->json($method, $path, ['id_kelas' => 1]);

    $username === null ? $response->assertUnauthorized() : $response->assertForbidden();
})->with([
    'guest' => [null],
    'admin' => ['admin'],
    'dosen' => ['dosen1'],
])->with([
    'index' => ['GET', '/api/mahasiswa/registrasi-matakuliah'],
    'store' => ['POST', '/api/mahasiswa/registrasi-matakuliah'],
]);

test('blocks access when re-registration is incomplete, invoice unpaid, inactive, or outside krs window', function () {
    $activePeriodeId = (int) DB::table('periode_akademik')->where('is_aktif', true)->value('id_periode');
    $tc304Id = (int) DB::table('kelas')
        ->where('id_periode', $activePeriodeId)
        ->where('kode_mk', 'TC304')
        ->value('id_kelas');

    // 672025002 has not completed registrasi_ulang
    $tokenBelumReg = loginAs('672025002');
    $this->withToken($tokenBelumReg)
        ->getJson('/api/mahasiswa/registrasi-matakuliah')
        ->assertOk()
        ->assertJsonPath('data.dibuka', false)
        ->assertJsonPath('data.pesan_blokir', 'Anda harus menyelesaikan registrasi ulang terlebih dahulu.');

    $this->withToken($tokenBelumReg)
        ->postJson('/api/mahasiswa/registrasi-matakuliah', ['id_kelas' => $tc304Id])
        ->assertUnprocessable();

    $this->app['auth']->forgetGuards();

    // 672025004 has BELUM_LUNAS REGISTRASI invoice
    $tokenBelumBayar = loginAs('672025004');
    $this->withToken($tokenBelumBayar)
        ->getJson('/api/mahasiswa/registrasi-matakuliah')
        ->assertOk()
        ->assertJsonPath('data.dibuka', false)
        ->assertJsonPath('data.pesan_blokir', 'Tagihan registrasi ulang periode ini belum lunas.');

    $this->withToken($tokenBelumBayar)
        ->postJson('/api/mahasiswa/registrasi-matakuliah', ['id_kelas' => $tc304Id])
        ->assertUnprocessable();

    $this->app['auth']->forgetGuards();

    // 672025001 outside KRS window
    $tokenPaid = loginAs('672025001');
    DB::table('periode_akademik')->where('id_periode', $activePeriodeId)->update([
        'krs_buka' => now()->addDays(2),
        'krs_tutup' => now()->addDays(10),
    ]);

    $this->withToken($tokenPaid)
        ->getJson('/api/mahasiswa/registrasi-matakuliah')
        ->assertOk()
        ->assertJsonPath('data.dibuka', false)
        ->assertJsonPath('data.pesan_blokir', 'Masa registrasi matakuliah belum dibuka.');

    $this->withToken($tokenPaid)
        ->postJson('/api/mahasiswa/registrasi-matakuliah', ['id_kelas' => $tc304Id])
        ->assertUnprocessable();
});

test('lists active prodi offerings and enrolls student in valid class with updated sks and quota', function () {
    $token = loginAs('672025001');
    $activePeriodeId = (int) DB::table('periode_akademik')->where('is_aktif', true)->value('id_periode');

    // Add a course from another prodi to ensure cross-prodi classes are excluded
    $otherProdiId = (int) DB::table('prodi')->where('kode_prodi', '362')->value('id_prodi');
    DB::table('matakuliah')->insert([
        'kode_mk' => 'IK101',
        'id_prodi' => $otherProdiId,
        'nama_mk' => 'Pengantar Komunikasi',
        'sks' => 3,
    ]);
    DB::table('kelas')->insert([
        'kode_mk' => 'IK101',
        'id_periode' => $activePeriodeId,
        'kode_kelas' => 'A',
        'kuota' => 30,
    ]);

    $indexResponse = $this->withToken($token)
        ->getJson('/api/mahasiswa/registrasi-matakuliah')
        ->assertOk()
        ->assertJsonPath('data.dibuka', true)
        ->assertJsonPath('data.total_sks_diambil', 10)
        ->assertJsonPath('data.beban_sks_maks', 21);

    $items = collect($indexResponse->json('data.items'));
    expect($items->pluck('kode_mk'))->not->toContain('IK101');

    $tc304 = $items->firstWhere('kode_mk', 'TC304');
    expect($tc304)->not->toBeNull()
        ->and($tc304['sisa_kuota'])->toBe(30)
        ->and($tc304['diambil'])->toBeFalse();

    $storeResponse = $this->withToken($token)
        ->postJson('/api/mahasiswa/registrasi-matakuliah', ['id_kelas' => $tc304['id_kelas']])
        ->assertCreated()
        ->assertJsonPath('message', 'Mata kuliah diajukan, menunggu persetujuan dosen wali')
        ->assertJsonPath('data.total_sks_diambil', 13);

    $updatedTc304 = collect($storeResponse->json('data.items'))->firstWhere('id_kelas', $tc304['id_kelas']);
    expect($updatedTc304['sisa_kuota'])->toBe(29)
        ->and($updatedTc304['diambil'])->toBeTrue();

    $krs = DB::table('krs')
        ->where('nim', '672025001')
        ->where('id_kelas', $tc304['id_kelas'])
        ->first();

    expect($krs)->not->toBeNull()
        ->and($krs->status)->toBe('DIAJUKAN')
        ->and($krs->jenis_ambil)->toBe('B');
});

test('enforces duplicate, schedule clash, quota, sks limit, and retake rules', function () {
    $token = loginAs('672025001');
    $activePeriodeId = (int) DB::table('periode_akademik')->where('is_aktif', true)->value('id_periode');

    $tc301Id = (int) DB::table('kelas')->where('id_periode', $activePeriodeId)->where('kode_mk', 'TC301')->value('id_kelas');
    $tc304Id = (int) DB::table('kelas')->where('id_periode', $activePeriodeId)->where('kode_mk', 'TC304')->value('id_kelas');
    $tc305AId = (int) DB::table('kelas')->where('id_periode', $activePeriodeId)->where('kode_mk', 'TC305')->where('kode_kelas', 'A')->value('id_kelas');
    $tc305BId = (int) DB::table('kelas')->where('id_periode', $activePeriodeId)->where('kode_mk', 'TC305')->where('kode_kelas', 'B')->value('id_kelas');

    // Duplicate same class -> 409
    $this->withToken($token)
        ->postJson('/api/mahasiswa/registrasi-matakuliah', ['id_kelas' => $tc301Id])
        ->assertConflict();

    // Schedule clash: TC305 A (Senin 08:00-10:30) clashes with TC301 (Senin 07:00-10:00) -> 422
    $this->withToken($token)
        ->postJson('/api/mahasiswa/registrasi-matakuliah', ['id_kelas' => $tc305AId])
        ->assertUnprocessable();

    // Take TC305 B (Jumat 09:00-11:30), then cannot take TC305 A even without clash (duplicate kode_mk)
    $this->withToken($token)
        ->postJson('/api/mahasiswa/registrasi-matakuliah', ['id_kelas' => $tc305BId])
        ->assertCreated();

    DB::table('jadwal_kelas')->where('id_kelas', $tc305AId)->update(['hari' => 6]);
    $this->withToken($token)
        ->postJson('/api/mahasiswa/registrasi-matakuliah', ['id_kelas' => $tc305AId])
        ->assertUnprocessable();

    // Quota full on TC304 -> 422
    DB::table('kelas')->where('id_kelas', $tc304Id)->update(['kuota' => 0]);
    $this->withToken($token)
        ->postJson('/api/mahasiswa/registrasi-matakuliah', ['id_kelas' => $tc304Id])
        ->assertUnprocessable();

    // SKS limit exceeded -> 422
    DB::table('kelas')->where('id_kelas', $tc304Id)->update(['kuota' => 30]);
    DB::table('registrasi_ulang')
        ->where('nim', '672025001')
        ->where('id_periode', $activePeriodeId)
        ->update(['beban_sks_maks' => 13]);

    $this->withToken($token)
        ->postJson('/api/mahasiswa/registrasi-matakuliah', ['id_kelas' => $tc304Id])
        ->assertUnprocessable();

    // Retake sets jenis_ambil = 'U'
    DB::table('registrasi_ulang')
        ->where('nim', '672025001')
        ->where('id_periode', $activePeriodeId)
        ->update(['beban_sks_maks' => 21]);

    $pastKelasId = DB::table('kelas')->where('id_periode', '!=', $activePeriodeId)->value('id_kelas');
    $pastKodeMk = DB::table('kelas')->where('id_kelas', $pastKelasId)->value('kode_mk');
    $retakeKelasId = DB::table('kelas')->insertGetId([
        'kode_mk' => $pastKodeMk,
        'id_periode' => $activePeriodeId,
        'kode_kelas' => 'A',
        'kuota' => 30,
    ]);

    $this->withToken($token)
        ->postJson('/api/mahasiswa/registrasi-matakuliah', ['id_kelas' => $retakeKelasId])
        ->assertCreated();

    expect(DB::table('krs')->where('nim', '672025001')->where('id_kelas', $retakeKelasId)->value('jenis_ambil'))
        ->toBe('U');
});

