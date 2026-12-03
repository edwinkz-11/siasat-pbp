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

test('only mahasiswa can access kartu studi endpoints', function (?string $username, string $method, string $path) {
    $request = $username === null ? $this : $this->withToken(loginAs($username));

    $response = $request->json($method, $path);

    $username === null ? $response->assertUnauthorized() : $response->assertForbidden();
})->with([
    'guest' => [null],
    'admin' => ['admin'],
    'dosen' => ['dosen1'],
])->with([
    'index' => ['GET', '/api/mahasiswa/kartu-studi'],
    'pdf' => ['GET', '/api/mahasiswa/kartu-studi/pdf'],
    'destroy' => ['DELETE', '/api/mahasiswa/kartu-studi/1'],
]);

test('defaults to active period and excludes batal rows', function () {
    $token = loginAs('672025001');
    $activePeriodeId = (int) DB::table('periode_akademik')->where('is_aktif', true)->value('id_periode');
    $batalKelasId = (int) DB::table('kelas')
        ->where('id_periode', $activePeriodeId)
        ->where('kode_mk', 'TC304')
        ->value('id_kelas');

    DB::table('krs')->insert([
        'nim' => '672025001',
        'id_kelas' => $batalKelasId,
        'jenis_ambil' => 'B',
        'status' => 'BATAL',
    ]);

    $this->withToken($token)
        ->getJson('/api/mahasiswa/kartu-studi')
        ->assertOk()
        ->assertJsonPath('data.selected_id_periode', $activePeriodeId)
        ->assertJsonPath('data.mahasiswa.nim', '672025001')
        ->assertJsonCount(3, 'data.items')
        ->assertJsonPath('data.total_sks', 10)
        ->assertJsonPath('data.items.0.can_hapus', true);
});

test('filters study card by selected period and blocks deleting past graded courses', function () {
    $token = loginAs('672025004');
    $genapId = (int) DB::table('periode_akademik')
        ->where('tahun_ajaran', '2025/2026')
        ->where('tipe_semester', 'GENAP')
        ->value('id_periode');

    $response = $this->withToken($token)
        ->getJson("/api/mahasiswa/kartu-studi?id_periode={$genapId}")
        ->assertOk()
        ->assertJsonPath('data.selected_id_periode', $genapId)
        ->assertJsonPath('data.mahasiswa.nim', '672025004')
        ->assertJsonPath('data.mahasiswa.nama', 'Dina Maharani')
        ->assertJsonPath('data.total_sks', 6)
        ->assertJsonCount(2, 'data.items')
        ->assertJsonPath('data.items.0.kode_mk', 'TC201')
        ->assertJsonPath('data.items.0.can_hapus', false);

    $idKrs = $response->json('data.items.0.id_krs');

    $this->withToken($token)
        ->deleteJson("/api/mahasiswa/kartu-studi/{$idKrs}")
        ->assertUnprocessable();
});

test('allows student to delete own krs entry during open krs window and prevents deleting others', function () {
    $activePeriodeId = (int) DB::table('periode_akademik')->where('is_aktif', true)->value('id_periode');
    $idKrsStudent3 = (int) DB::table('krs')
        ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
        ->where('krs.nim', '672025003')
        ->where('kelas.id_periode', $activePeriodeId)
        ->value('krs.id_krs');

    $this->withToken(loginAs('672025001'))
        ->deleteJson("/api/mahasiswa/kartu-studi/{$idKrsStudent3}")
        ->assertNotFound();

    $this->app['auth']->forgetGuards();

    $this->withToken(loginAs('672025003'))
        ->deleteJson("/api/mahasiswa/kartu-studi/{$idKrsStudent3}")
        ->assertOk();

    expect(DB::table('krs')->where('id_krs', $idKrsStudent3)->exists())->toBeFalse();
});

test('exports approved courses as pdf and rejects periods without approved courses', function () {
    $tokenDina = loginAs('672025004');
    $genapId = (int) DB::table('periode_akademik')
        ->where('tahun_ajaran', '2025/2026')
        ->where('tipe_semester', 'GENAP')
        ->value('id_periode');

    $this->withToken($tokenDina)
        ->getJson('/api/mahasiswa/kartu-studi/pdf')
        ->assertUnprocessable();

    $pdfResponse = $this->withToken($tokenDina)
        ->get("/api/mahasiswa/kartu-studi/pdf?id_periode={$genapId}");

    $pdfResponse->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    expect($pdfResponse->getContent())->toStartWith('%PDF-');
});
