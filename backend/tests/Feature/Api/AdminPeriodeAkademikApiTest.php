<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * @param  array<string, string>  $overrides
 * @return array<string, string>
 */
function validPeriodePayload(array $overrides = []): array
{
    return array_merge([
        'tahun_ajaran' => '2027/2028',
        'tipe_semester' => 'GANJIL',
        'tgl_mulai' => '2027-08-23',
        'tgl_selesai' => '2028-01-14',
        'reg_ulang_buka' => '2027-07-01T08:00',
        'reg_ulang_tutup' => '2027-08-20T17:00',
        'krs_buka' => '2027-08-02T08:00',
        'krs_tutup' => '2027-08-30T17:00',
    ], $overrides);
}

function loginAs(string $username): string
{
    return test()->postJson('/api/auth/login', [
        'username' => $username,
        'password' => 'password123',
    ])->assertOk()->json('token');
}

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(SiasatDemoSeeder::class);
    $this->adminToken = loginAs('admin');
});

test('only admin can reach the periode endpoints', function (?string $username) {
    $request = $username === null ? $this : $this->withToken(loginAs($username));

    $response = $request->getJson('/api/admin/periode');

    $username === null ? $response->assertUnauthorized() : $response->assertForbidden();
})->with([
    'guest' => [null],
    'mahasiswa' => ['672025001'],
    'dosen' => ['dosen1'],
]);

test('lists periods newest first with the state of each time window', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-02 12:00:00'));

    $response = $this->withToken($this->adminToken)->getJson('/api/admin/periode');

    $response->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('data.0.tahun_ajaran', '2026/2027')
        ->assertJsonPath('data.0.tipe_semester', 'GANJIL')
        ->assertJsonPath('data.0.is_aktif', true)
        ->assertJsonPath('data.0.status_reg_ulang', 'DIBUKA')
        ->assertJsonPath('data.1.tahun_ajaran', '2025/2026')
        ->assertJsonPath('data.1.tipe_semester', 'GENAP')
        ->assertJsonPath('data.1.status_krs', 'DITUTUP');

    Carbon::setTestNow();
});

test('reports a window that has not opened yet', function () {
    $idPeriode = $this->withToken($this->adminToken)
        ->postJson('/api/admin/periode', validPeriodePayload())
        ->assertCreated()
        ->json('data.id_periode');

    Carbon::setTestNow(Carbon::parse('2027-06-01 09:00:00'));

    $this->withToken($this->adminToken)
        ->getJson('/api/admin/periode')
        ->assertOk()
        ->assertJsonFragment(['id_periode' => $idPeriode, 'status_reg_ulang' => 'BELUM_DIBUKA']);

    Carbon::setTestNow();
});

test('creates an inactive period and stores the given schedule', function () {
    $response = $this->withToken($this->adminToken)
        ->postJson('/api/admin/periode', validPeriodePayload());

    $response->assertCreated()
        ->assertJsonPath('data.tahun_ajaran', '2027/2028')
        ->assertJsonPath('data.is_aktif', false)
        ->assertJsonPath('data.krs_buka', '2027-08-02T08:00')
        ->assertJsonPath('data.tgl_mulai', '2027-08-23');

    $this->assertDatabaseHas('periode_akademik', [
        'tahun_ajaran' => '2027/2028',
        'tipe_semester' => 'GANJIL',
        'is_aktif' => false,
    ]);
});

test('rejects invalid period data', function (array $overrides, string $errorField) {
    $this->withToken($this->adminToken)
        ->postJson('/api/admin/periode', validPeriodePayload($overrides))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($errorField);
})->with([
    'tahun ajaran with wrong format' => [['tahun_ajaran' => '2027-2028'], 'tahun_ajaran'],
    'tahun ajaran that is not consecutive' => [['tahun_ajaran' => '2027/2029'], 'tahun_ajaran'],
    'unknown semester type' => [['tipe_semester' => 'ANTARA'], 'tipe_semester'],
    'period ending before it starts' => [['tgl_selesai' => '2027-08-01'], 'tgl_selesai'],
    'registrasi ulang closing before opening' => [['reg_ulang_tutup' => '2027-06-30T08:00'], 'reg_ulang_tutup'],
    'krs closing before opening' => [['krs_tutup' => '2027-08-01T08:00'], 'krs_tutup'],
    'missing schedule' => [['krs_buka' => ''], 'krs_buka'],
    'duplicate tahun ajaran and semester' => [['tahun_ajaran' => '2026/2027'], 'tipe_semester'],
]);

test('updates a period and lets it keep its own tahun ajaran and semester', function () {
    $idPeriode = DB::table('periode_akademik')
        ->where('tahun_ajaran', '2026/2027')
        ->value('id_periode');

    $this->withToken($this->adminToken)
        ->putJson("/api/admin/periode/{$idPeriode}", validPeriodePayload([
            'tahun_ajaran' => '2026/2027',
            'krs_tutup' => '2027-09-15T17:00',
        ]))
        ->assertOk()
        ->assertJsonPath('data.krs_tutup', '2027-09-15T17:00')
        ->assertJsonPath('data.is_aktif', true);
});

test('returns not found for an unknown period', function (string $method, string $suffix) {
    $this->withToken($this->adminToken)
        ->json($method, "/api/admin/periode/9999{$suffix}", validPeriodePayload())
        ->assertNotFound();
})->with([
    'update' => ['PUT', ''],
    'activate' => ['POST', '/aktifkan'],
    'deactivate' => ['POST', '/nonaktifkan'],
    'delete' => ['DELETE', ''],
]);

test('activating a period deactivates the previous one', function () {
    $idBaru = $this->withToken($this->adminToken)
        ->postJson('/api/admin/periode', validPeriodePayload())
        ->json('data.id_periode');

    $this->withToken($this->adminToken)
        ->postJson("/api/admin/periode/{$idBaru}/aktifkan")
        ->assertOk()
        ->assertJsonPath('data.is_aktif', true);

    expect(DB::table('periode_akademik')->where('is_aktif', true)->pluck('id_periode')->all())
        ->toBe([$idBaru]);
});

test('deactivating the active period leaves no active period', function () {
    $idAktif = DB::table('periode_akademik')->where('is_aktif', true)->value('id_periode');

    $this->withToken($this->adminToken)
        ->postJson("/api/admin/periode/{$idAktif}/nonaktifkan")
        ->assertOk()
        ->assertJsonPath('data.is_aktif', false);

    expect(DB::table('periode_akademik')->where('is_aktif', true)->count())->toBe(0);
});

test('deletes an unused inactive period', function () {
    $idPeriode = $this->withToken($this->adminToken)
        ->postJson('/api/admin/periode', validPeriodePayload())
        ->json('data.id_periode');

    $this->withToken($this->adminToken)
        ->deleteJson("/api/admin/periode/{$idPeriode}")
        ->assertOk();

    $this->assertDatabaseMissing('periode_akademik', ['id_periode' => $idPeriode]);
});

test('refuses to delete an active period or one used by other data', function (string $where, string $value) {
    $idPeriode = DB::table('periode_akademik')->where($where, $value)->value('id_periode');

    $this->withToken($this->adminToken)
        ->deleteJson("/api/admin/periode/{$idPeriode}")
        ->assertConflict();

    $this->assertDatabaseHas('periode_akademik', ['id_periode' => $idPeriode]);
})->with([
    'active period' => ['is_aktif', '1'],
    'period with classes' => ['tipe_semester', 'GENAP'],
]);
