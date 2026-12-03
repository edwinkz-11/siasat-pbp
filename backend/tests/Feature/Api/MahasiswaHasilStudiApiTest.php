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

test('only mahasiswa can access hasil studi endpoints', function (?string $username, string $path) {
    $request = $username === null ? $this : $this->withToken(loginAs($username));

    $response = $request->getJson($path);

    $username === null ? $response->assertUnauthorized() : $response->assertForbidden();
})->with([
    'guest' => [null],
    'admin' => ['admin'],
    'dosen' => ['dosen1'],
])->with([
    'index' => ['/api/mahasiswa/hasil-studi'],
    'pdf' => ['/api/mahasiswa/hasil-studi/pdf'],
]);

test('defaults to latest graded period and computes totals and ips', function () {
    $token = loginAs('672025001');
    $genapId = (int) DB::table('periode_akademik')
        ->where('tahun_ajaran', '2025/2026')
        ->where('tipe_semester', 'GENAP')
        ->value('id_periode');

    $response = $this->withToken($token)
        ->getJson('/api/mahasiswa/hasil-studi')
        ->assertOk()
        ->assertJsonPath('data.selected_id_periode', $genapId)
        ->assertJsonPath('data.mahasiswa.nim', '672025001')
        ->assertJsonPath('data.matakuliah_count', 2)
        ->assertJsonPath('data.total_sks', 6)
        ->assertJsonPath('data.total_ak', 22.5)
        ->assertJsonPath('data.ips', 3.75)
        ->assertJsonPath('data.has_nilai', true)
        ->assertJsonPath('data.items.0.kode_mk', 'TC201')
        ->assertJsonPath('data.items.0.nilai_huruf', 'AB')
        ->assertJsonPath('data.items.1.kode_mk', 'TC202')
        ->assertJsonPath('data.items.1.nilai_huruf', 'A');

    expect($response->json('data.items.0.bobot'))->toEqual(3.5)
        ->and($response->json('data.items.0.ak'))->toEqual(10.5)
        ->and($response->json('data.items.1.bobot'))->toEqual(4.0)
        ->and($response->json('data.items.1.ak'))->toEqual(12.0);
});

test('shows ungraded approved courses with null grade fields and blocks pdf when period has no grades', function () {
    $token = loginAs('672025001');
    $activePeriodeId = (int) DB::table('periode_akademik')->where('is_aktif', true)->value('id_periode');

    $this->withToken($token)
        ->getJson("/api/mahasiswa/hasil-studi?id_periode={$activePeriodeId}")
        ->assertOk()
        ->assertJsonPath('data.selected_id_periode', $activePeriodeId)
        ->assertJsonPath('data.has_nilai', false)
        ->assertJsonPath('data.total_ak', 0)
        ->assertJsonPath('data.ips', 0)
        ->assertJsonPath('data.items.0.nilai_huruf', null)
        ->assertJsonPath('data.items.0.bobot', null)
        ->assertJsonPath('data.items.0.ak', null);

    $this->withToken($token)
        ->getJson("/api/mahasiswa/hasil-studi/pdf?id_periode={$activePeriodeId}")
        ->assertUnprocessable();
});

test('exports kartu hasil studi pdf for graded period', function () {
    $token = loginAs('672025001');

    $pdfResponse = $this->withToken($token)
        ->get('/api/mahasiswa/hasil-studi/pdf');

    $pdfResponse->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    expect($pdfResponse->getContent())->toStartWith('%PDF-');
});

