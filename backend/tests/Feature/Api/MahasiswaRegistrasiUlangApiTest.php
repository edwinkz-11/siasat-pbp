<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(SiasatDemoSeeder::class);
});

test('only mahasiswa can access mahasiswa registrasi ulang endpoints', function (?string $username, string $method, string $path) {
    $request = $username === null ? $this : $this->withToken(loginAs($username));

    $response = $request->json($method, $path, []);

    $username === null ? $response->assertUnauthorized() : $response->assertForbidden();
})->with([
    'guest' => [null],
    'admin' => ['admin'],
    'dosen' => ['dosen1'],
])->with([
    'show' => ['GET', '/api/mahasiswa/registrasi-ulang'],
    'store' => ['POST', '/api/mahasiswa/registrasi-ulang'],
]);

test('returns BELUM preview with computed semester_ke and beban_sks_maks from latest IPS', function () {
    $token = loginAs('672025002');

    // Seeded 672025002 has 2 prior completed registrations and past2 IPS = (3*2.5 + 3*3.5) / 6 = 3.00 => 24 sks
    $this->withToken($token)
        ->getJson('/api/mahasiswa/registrasi-ulang')
        ->assertOk()
        ->assertJsonPath('data.mahasiswa.nim', '672025002')
        ->assertJsonPath('data.mahasiswa.semester_ke', null)
        ->assertJsonPath('data.mahasiswa.beban_sks_maks', null)
        ->assertJsonPath('data.registrasi.semester_ke', 3)
        ->assertJsonPath('data.registrasi.beban_sks_maks', 24)
        ->assertJsonPath('data.registrasi.status', 'BELUM')
        ->assertJsonPath('data.registrasi.bisa_konfirmasi', true);
});

test('confirms registrasi ulang, updates banner, creates registration invoice, and blocks duplicates', function () {
    $token = loginAs('672025002');
    $activePeriodeId = (int) DB::table('periode_akademik')->where('is_aktif', true)->value('id_periode');

    $this->withToken($token)
        ->postJson('/api/mahasiswa/registrasi-ulang')
        ->assertOk()
        ->assertJsonPath('message', 'Registrasi ulang selesai. Tagihan sudah terbentuk.')
        ->assertJsonPath('data.mahasiswa.semester_ke', 3)
        ->assertJsonPath('data.mahasiswa.beban_sks_maks', 24)
        ->assertJsonPath('data.registrasi.status', 'SELESAI')
        ->assertJsonPath('data.registrasi.bisa_konfirmasi', false);

    $reg = DB::table('registrasi_ulang')
        ->where('nim', '672025002')
        ->where('id_periode', $activePeriodeId)
        ->first();

    expect($reg)->not->toBeNull()
        ->and($reg->status)->toBe('SELESAI')
        ->and($reg->tgl_registrasi)->not->toBeNull();

    $tagihan = DB::table('tagihan')
        ->where('nim', '672025002')
        ->where('id_periode', $activePeriodeId)
        ->where('jenis', 'REGISTRASI')
        ->first();

    expect($tagihan)->not->toBeNull()
        ->and((float) $tagihan->total_tagihan)->toBe(2500000.0)
        ->and($tagihan->status)->toBe('BELUM_LUNAS');

    expect(DB::table('tagihan_detail')->where('id_tagihan', $tagihan->id_tagihan)->count())->toBe(2);

    $this->withToken($token)
        ->postJson('/api/mahasiswa/registrasi-ulang')
        ->assertConflict();
});

test('blocks confirmation when student is inactive or outside schedule window', function () {
    $token = loginAs('672025002');

    DB::table('mahasiswa')->where('nim', '672025002')->update(['status_akademik' => 'CUTI']);

    $this->withToken($token)
        ->postJson('/api/mahasiswa/registrasi-ulang')
        ->assertUnprocessable();

    DB::table('mahasiswa')->where('nim', '672025002')->update(['status_akademik' => 'AKTIF']);
    DB::table('periode_akademik')->where('is_aktif', true)->update([
        'reg_ulang_buka' => now()->addDays(2),
        'reg_ulang_tutup' => now()->addDays(10),
    ]);

    $this->withToken($token)
        ->postJson('/api/mahasiswa/registrasi-ulang')
        ->assertUnprocessable();
});

