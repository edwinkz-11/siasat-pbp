<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(SiasatDemoSeeder::class);
});

test('only mahasiswa can access mahasiswa tagihan endpoints', function (?string $username, string $method, string $path) {
    $request = $username === null ? $this : $this->withToken(loginAs($username));

    $response = $request->json($method, $path, ['bank' => 'BRI']);

    $username === null ? $response->assertUnauthorized() : $response->assertForbidden();
})->with([
    'guest' => [null],
    'admin' => ['admin'],
    'dosen' => ['dosen1'],
])->with([
    'index' => ['GET', '/api/mahasiswa/tagihan'],
    'va' => ['POST', '/api/mahasiswa/tagihan/1/va'],
    'simulasi' => ['POST', '/api/mahasiswa/tagihan/1/simulasi-bayar'],
]);

test('returns active period non-batal invoices for authenticated student', function () {
    $token = loginAs('672025004');
    $activePeriodeId = (int) DB::table('periode_akademik')->where('is_aktif', true)->value('id_periode');
    $pastPeriodeId = (int) DB::table('periode_akademik')->where('is_aktif', false)->value('id_periode');

    DB::table('tagihan')->insert([
        'nim' => '672025004',
        'id_periode' => $pastPeriodeId,
        'jenis' => 'REGISTRASI',
        'no_tagihan' => 'INV-PAST-1',
        'total_tagihan' => 1000000,
        'status' => 'LUNAS',
    ]);

    DB::table('tagihan')->insert([
        'nim' => '672025004',
        'id_periode' => $activePeriodeId,
        'jenis' => 'PELUNASAN',
        'no_tagihan' => 'INV-BATAL-1',
        'total_tagihan' => 500000,
        'status' => 'BATAL',
    ]);

    $this->withToken($token)
        ->getJson('/api/mahasiswa/tagihan')
        ->assertOk()
        ->assertJsonPath('data.mahasiswa.nim', '672025004')
        ->assertJsonCount(1, 'data.items')
        ->assertJsonPath('data.items.0.no_tagihan', 'INV-DEMO-R4')
        ->assertJsonPath('data.items.0.status', 'BELUM_LUNAS')
        ->assertJsonPath('data.items.0.total_tagihan', 2650000)
        ->assertJsonPath('data.items.0.total_harus_dibayar', 2650000)
        ->assertJsonCount(3, 'data.items.0.detail');
});

test('allows student to generate va per bank, switch bank, and simulate payment', function () {
    $token = loginAs('672025004');
    $idTagihan = (int) DB::table('tagihan')->where('no_tagihan', 'INV-DEMO-R4')->value('id_tagihan');

    $briResponse = $this->withToken($token)
        ->postJson("/api/mahasiswa/tagihan/{$idTagihan}/va", ['bank' => 'BRI'])
        ->assertCreated()
        ->assertJsonPath('data.va_aktif.bank', 'BRI');

    $firstVaNumber = $briResponse->json('data.va_aktif.nomor_va');
    $briResponse->assertJsonPath('message', "Nomor VA {$firstVaNumber} siap dibayar");

    $bcaResponse = $this->withToken($token)
        ->postJson("/api/mahasiswa/tagihan/{$idTagihan}/va", ['bank' => 'BCA'])
        ->assertCreated()
        ->assertJsonPath('data.va_aktif.bank', 'BCA');

    expect($bcaResponse->json('data.va_aktif.nomor_va'))->not->toBe($firstVaNumber);
    expect(DB::table('virtual_account')->where('nomor_va', $firstVaNumber)->value('status'))->toBe('BATAL');

    $this->withToken($token)
        ->postJson("/api/mahasiswa/tagihan/{$idTagihan}/simulasi-bayar")
        ->assertOk()
        ->assertJsonPath('message', 'Simulasi pembayaran berhasil')
        ->assertJsonPath('data.status', 'LUNAS')
        ->assertJsonPath('data.total_terbayar', 2650000)
        ->assertJsonPath('data.total_harus_dibayar', 0)
        ->assertJsonPath('data.va_aktif', null);

    expect(DB::table('tagihan')->where('id_tagihan', $idTagihan)->value('status'))->toBe('LUNAS');
    expect(DB::table('pembayaran')->where('channel', 'VA_BCA')->exists())->toBeTrue();
});

test('prevents accessing or paying another student invoice', function () {
    $idTagihanDina = (int) DB::table('tagihan')->where('no_tagihan', 'INV-DEMO-R4')->value('id_tagihan');

    $this->withToken(loginAs('672025001'))
        ->postJson("/api/mahasiswa/tagihan/{$idTagihanDina}/va", ['bank' => 'BRI'])
        ->assertNotFound();

    $this->withToken(loginAs('672025001'))
        ->postJson("/api/mahasiswa/tagihan/{$idTagihanDina}/simulasi-bayar")
        ->assertNotFound();
});

