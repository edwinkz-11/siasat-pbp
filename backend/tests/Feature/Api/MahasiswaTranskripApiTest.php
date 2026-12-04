<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(SiasatDemoSeeder::class);
});

test('only mahasiswa can access transkrip endpoints', function (?string $username, string $path) {
    $request = $username === null ? $this : $this->withToken(loginAs($username));

    $response = $request->getJson($path);

    $username === null ? $response->assertUnauthorized() : $response->assertForbidden();
})->with([
    'guest' => [null],
    'admin' => ['admin'],
    'dosen' => ['dosen1'],
])->with([
    'index' => ['/api/mahasiswa/transkrip'],
    'pdf' => ['/api/mahasiswa/transkrip/pdf'],
]);

test('returns graded courses across periods and computes total sks, total ak, and ipk', function () {
    $token = loginAs('672025001');

    $response = $this->withToken($token)
        ->getJson('/api/mahasiswa/transkrip')
        ->assertOk()
        ->assertJsonPath('data.mahasiswa.nim', '672025001')
        ->assertJsonPath('data.total_sks', 15)
        ->assertJsonPath('data.total_ak', 55.5)
        ->assertJsonPath('data.ipk', 3.7)
        ->assertJsonPath('data.has_nilai', true)
        ->assertJsonCount(5, 'data.items')
        ->assertJsonPath('data.items.0.kode_mk', 'TC101')
        ->assertJsonPath('data.items.0.nilai_huruf', 'A')
        ->assertJsonPath('data.items.1.kode_mk', 'TC102')
        ->assertJsonPath('data.items.1.nilai_huruf', 'B')
        ->assertJsonPath('data.items.2.kode_mk', 'TC103')
        ->assertJsonPath('data.items.2.nilai_huruf', 'A')
        ->assertJsonPath('data.items.3.kode_mk', 'TC201')
        ->assertJsonPath('data.items.3.nilai_huruf', 'AB')
        ->assertJsonPath('data.items.4.kode_mk', 'TC202')
        ->assertJsonPath('data.items.4.nilai_huruf', 'A');

    expect($response->json('data.items.3.bobot'))->toEqual(3.5)
        ->and($response->json('data.items.3.ak'))->toEqual(10.5);
});

test('keeps best grade per course code when student retakes a course', function () {
    $token = loginAs('672025001');
    $activePeriodeId = (int) DB::table('periode_akademik')->where('is_aktif', true)->value('id_periode');

    // Retake TC102 (previously B = 3.00) with A = 4.00, and retake TC201 (previously AB = 3.50) with C = 2.00.
    $tc102KelasId = DB::table('kelas')->insertGetId([
        'kode_mk' => 'TC102',
        'id_periode' => $activePeriodeId,
        'kode_kelas' => 'U1',
        'kuota' => 40,
    ]);
    $tc201KelasId = DB::table('kelas')->insertGetId([
        'kode_mk' => 'TC201',
        'id_periode' => $activePeriodeId,
        'kode_kelas' => 'U1',
        'kuota' => 40,
    ]);

    $tc102KrsId = DB::table('krs')->insertGetId([
        'nim' => '672025001',
        'id_kelas' => $tc102KelasId,
        'jenis_ambil' => 'U',
        'status' => 'DISETUJUI',
    ]);
    $tc201KrsId = DB::table('krs')->insertGetId([
        'nim' => '672025001',
        'id_kelas' => $tc201KelasId,
        'jenis_ambil' => 'U',
        'status' => 'DISETUJUI',
    ]);

    DB::table('nilai')->insert([
        [
            'id_krs' => $tc102KrsId,
            'nilai_huruf' => 'A',
            'nilai_angka' => 90,
            'nilai_huruf_snapshot' => 'A',
            'bobot_snapshot' => 4.00,
            'sks_snapshot' => 3,
        ],
        [
            'id_krs' => $tc201KrsId,
            'nilai_huruf' => 'C',
            'nilai_angka' => 65,
            'nilai_huruf_snapshot' => 'C',
            'bobot_snapshot' => 2.00,
            'sks_snapshot' => 3,
        ],
    ]);

    // TC102 improves from B (9.00) to A (12.00), TC201 stays AB (10.50); SKS remains 15, total AK = 58.50, IPK = 3.90.
    $this->withToken($token)
        ->getJson('/api/mahasiswa/transkrip')
        ->assertOk()
        ->assertJsonCount(5, 'data.items')
        ->assertJsonPath('data.total_sks', 15)
        ->assertJsonPath('data.total_ak', 58.5)
        ->assertJsonPath('data.ipk', 3.9)
        ->assertJsonPath('data.items.1.kode_mk', 'TC102')
        ->assertJsonPath('data.items.1.jenis_ambil', 'U')
        ->assertJsonPath('data.items.1.nilai_huruf', 'A')
        ->assertJsonPath('data.items.3.kode_mk', 'TC201')
        ->assertJsonPath('data.items.3.jenis_ambil', 'B')
        ->assertJsonPath('data.items.3.nilai_huruf', 'AB');
});

test('returns empty state and blocks pdf when student has no grades', function () {
    DB::table('nilai')->delete();
    $token = loginAs('672025001');

    $this->withToken($token)
        ->getJson('/api/mahasiswa/transkrip')
        ->assertOk()
        ->assertJsonPath('data.has_nilai', false)
        ->assertJsonPath('data.total_sks', 0)
        ->assertJsonPath('data.total_ak', 0)
        ->assertJsonPath('data.ipk', 0)
        ->assertJsonCount(0, 'data.items');

    $this->withToken($token)
        ->getJson('/api/mahasiswa/transkrip/pdf')
        ->assertUnprocessable();
});

test('exports transkrip nilai pdf', function () {
    $token = loginAs('672025001');

    $pdfResponse = $this->withToken($token)
        ->get('/api/mahasiswa/transkrip/pdf');

    $pdfResponse->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    expect($pdfResponse->getContent())->toStartWith('%PDF-');
});
