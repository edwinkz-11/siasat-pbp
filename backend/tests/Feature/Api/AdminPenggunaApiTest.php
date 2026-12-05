<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validDosenPayload(array $overrides = []): array
{
    return array_merge([
        'kode_dosen' => 'D900',
        'nama_dosen' => 'Rina Kusuma, M.Kom.',
        'nidn' => '0600000900',
        'username' => 'dosen900',
        'email' => 'dosen900@siasat.test',
    ], $overrides);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validMahasiswaPayload(array $overrides = []): array
{
    return array_merge([
        'nim' => '672026001',
        'id_prodi' => 1,
        'kode_dosen_pa' => 'D001',
        'nama' => 'Andi Pratama',
        'angkatan' => 2026,
        'status_akademik' => 'AKTIF',
        'email' => '672026001@student.siasat.test',
    ], $overrides);
}

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(SiasatDemoSeeder::class);
    $this->adminToken = loginAs('admin');
});

test('only admin can reach the dosen, mahasiswa, and akun endpoints', function (string $endpoint, ?string $username) {
    $request = $username === null ? $this : $this->actingAs(loginAs($username));

    $response = $request->getJson($endpoint);

    $username === null ? $response->assertUnauthorized() : $response->assertForbidden();
})->with([
    'dosen' => ['/api/admin/dosen'],
    'mahasiswa' => ['/api/admin/mahasiswa'],
    'akun' => ['/api/admin/akun'],
])->with([
    'guest' => [null],
    'mahasiswa' => ['672025001'],
    'dosen' => ['dosen1'],
]);

// ---------------------------------------------------------------------- Dosen

test('lists lecturers with account data and usage counts', function () {
    $response = $this->actingAs($this->adminToken)->getJson('/api/admin/dosen');

    $response->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('data.0.kode_dosen', 'D001')
        ->assertJsonPath('data.0.username', 'dosen1')
        ->assertJsonPath('data.0.is_aktif', true);

    expect($response->json('data.0.jumlah_kelas'))->toBeGreaterThan(0)
        ->and($response->json('data.0.jumlah_mahasiswa_pa'))->toBe(3);
    expect($response->getContent())->not->toContain('password');
});

test('creates a lecturer with a DOSEN account that can sign in with the initial password', function () {
    $this->actingAs($this->adminToken)
        ->postJson('/api/admin/dosen', validDosenPayload(['kode_dosen' => ' d900 ', 'username' => ' Dosen900 ']))
        ->assertCreated()
        ->assertJsonPath('data.kode_dosen', 'D900')
        ->assertJsonPath('data.username', 'dosen900')
        ->assertJsonPath('data.is_aktif', true)
        ->assertJsonPath('message', 'Dosen dan akun berhasil ditambahkan. Password awal: password123.');

    $akun = DB::table('akun')->where('username', 'dosen900')->first();
    expect($akun->role)->toBe('DOSEN')
        ->and(Hash::check('password123', $akun->password_hash))->toBeTrue();
    $this->assertDatabaseHas('dosen', ['kode_dosen' => 'D900', 'id_akun' => $akun->id_akun]);

    $this->postJson('/api/auth/login', ['username' => 'dosen900', 'password' => 'password123'])->assertOk();
});

test('accepts a lecturer without a NIDN', function () {
    $this->actingAs($this->adminToken)
        ->postJson('/api/admin/dosen', validDosenPayload(['nidn' => null]))
        ->assertCreated()
        ->assertJsonPath('data.nidn', null);
});

test('rejects invalid lecturer data and creates no account', function (array $overrides, string $errorField) {
    $akunSebelum = DB::table('akun')->count();

    $this->actingAs($this->adminToken)
        ->postJson('/api/admin/dosen', validDosenPayload($overrides))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($errorField);

    expect(DB::table('akun')->count())->toBe($akunSebelum);
})->with([
    'missing code' => [['kode_dosen' => ''], 'kode_dosen'],
    'code longer than 10 characters' => [['kode_dosen' => str_repeat('A', 11)], 'kode_dosen'],
    'code with a space' => [['kode_dosen' => 'D 9'], 'kode_dosen'],
    'duplicate code in another letter case' => [['kode_dosen' => 'd001'], 'kode_dosen'],
    'missing name' => [['nama_dosen' => ''], 'nama_dosen'],
    'non numeric NIDN' => [['nidn' => '06AB'], 'nidn'],
    'duplicate NIDN' => [['nidn' => '0600000001'], 'nidn'],
    'missing username' => [['username' => ''], 'username'],
    'username with a space' => [['username' => 'dosen 9'], 'username'],
    'duplicate username in another letter case' => [['username' => 'DOSEN1'], 'username'],
    'invalid email' => [['email' => 'bukan-email'], 'email'],
    'duplicate email' => [['email' => 'admin@siasat.test'], 'email'],
]);

test('updates a lecturer and the account email but never the code or username', function () {
    $this->actingAs($this->adminToken)
        ->putJson('/api/admin/dosen/d001', validDosenPayload([
            'kode_dosen' => 'HACK',
            'username' => 'hacker',
            'nama_dosen' => 'Budi Santoso, Ph.D.',
            'nidn' => '0600000001',
            'email' => 'budi.baru@siasat.test',
        ]))
        ->assertOk()
        ->assertJsonPath('data.kode_dosen', 'D001')
        ->assertJsonPath('data.username', 'dosen1')
        ->assertJsonPath('data.nama_dosen', 'Budi Santoso, Ph.D.')
        ->assertJsonPath('data.email', 'budi.baru@siasat.test');

    $this->assertDatabaseMissing('dosen', ['kode_dosen' => 'HACK']);
    $this->assertDatabaseMissing('akun', ['username' => 'hacker']);

    $this->actingAs($this->adminToken)
        ->putJson('/api/admin/dosen/D001', validDosenPayload(['nidn' => '0600000002', 'email' => 'budi.baru@siasat.test']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('nidn');

    $this->actingAs($this->adminToken)
        ->putJson('/api/admin/dosen/D001', validDosenPayload(['nidn' => '0600000001', 'email' => 'admin@siasat.test']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

test('deletes an unused lecturer with the account but refuses one that other data refers to', function () {
    $this->actingAs($this->adminToken)->postJson('/api/admin/dosen', validDosenPayload())->assertCreated();

    $this->actingAs($this->adminToken)->deleteJson('/api/admin/dosen/D900')->assertOk();
    $this->assertDatabaseMissing('dosen', ['kode_dosen' => 'D900']);
    $this->assertDatabaseMissing('akun', ['username' => 'dosen900']);

    $this->actingAs($this->adminToken)->deleteJson('/api/admin/dosen/D001')->assertConflict();
    $this->assertDatabaseHas('dosen', ['kode_dosen' => 'D001']);
    $this->assertDatabaseHas('akun', ['username' => 'dosen1']);
});

test('returns not found for an unknown lecturer', function (string $method) {
    $this->actingAs($this->adminToken)
        ->json($method, '/api/admin/dosen/ZZ999', validDosenPayload())
        ->assertNotFound();
})->with(['PUT', 'DELETE']);

// ------------------------------------------------------------------ Mahasiswa

test('lists students with study program, advisor, and account data', function () {
    $response = $this->actingAs($this->adminToken)->getJson('/api/admin/mahasiswa');

    $response->assertOk()
        ->assertJsonCount(4, 'data')
        ->assertJsonPath('data.0.nim', '672025001')
        ->assertJsonPath('data.0.username', '672025001')
        ->assertJsonPath('data.0.status_akademik', 'AKTIF')
        ->assertJsonPath('data.0.kode_dosen_pa', 'D001')
        ->assertJsonPath('data.0.nama_dosen_pa', 'Budi Santoso, M.Kom.');
    expect($response->getContent())->not->toContain('password');
});

test('creates a student with a MAHASISWA account whose username is the NIM', function () {
    $this->actingAs($this->adminToken)
        ->postJson('/api/admin/mahasiswa', validMahasiswaPayload(['nim' => ' 672026001 ']))
        ->assertCreated()
        ->assertJsonPath('data.nim', '672026001')
        ->assertJsonPath('data.username', '672026001')
        ->assertJsonPath('data.status_akademik', 'AKTIF');

    $akun = DB::table('akun')->where('username', '672026001')->first();
    expect($akun->role)->toBe('MAHASISWA')
        ->and(Hash::check('password123', $akun->password_hash))->toBeTrue();

    $this->postJson('/api/auth/login', ['username' => '672026001', 'password' => 'password123'])->assertOk();
});

test('accepts a student without an academic advisor', function () {
    $this->actingAs($this->adminToken)
        ->postJson('/api/admin/mahasiswa', validMahasiswaPayload(['kode_dosen_pa' => null]))
        ->assertCreated()
        ->assertJsonPath('data.kode_dosen_pa', null)
        ->assertJsonPath('data.nama_dosen_pa', null);
});

test('rejects invalid student data and creates no account', function (array $overrides, string $errorField) {
    $akunSebelum = DB::table('akun')->count();

    $this->actingAs($this->adminToken)
        ->postJson('/api/admin/mahasiswa', validMahasiswaPayload($overrides))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($errorField);

    expect(DB::table('akun')->count())->toBe($akunSebelum);
})->with([
    'missing NIM' => [['nim' => ''], 'nim'],
    'NIM longer than 15 characters' => [['nim' => str_repeat('1', 16)], 'nim'],
    'NIM with a space' => [['nim' => '6720 26'], 'nim'],
    'duplicate NIM' => [['nim' => '672025001'], 'nim'],
    'NIM equal to an existing username' => [['nim' => 'ADMIN'], 'nim'],
    'unknown study program' => [['id_prodi' => 999], 'id_prodi'],
    'unknown advisor' => [['kode_dosen_pa' => 'ZZ9'], 'kode_dosen_pa'],
    'missing name' => [['nama' => ''], 'nama'],
    'class year too old' => [['angkatan' => 1980], 'angkatan'],
    'class year too far ahead' => [['angkatan' => 2999], 'angkatan'],
    'unknown status' => [['status_akademik' => 'PINDAH'], 'status_akademik'],
    'invalid email' => [['email' => 'bukan-email'], 'email'],
    'duplicate email' => [['email' => 'admin@siasat.test'], 'email'],
]);

test('updates a student and the account email but never the NIM', function () {
    $this->actingAs($this->adminToken)
        ->putJson('/api/admin/mahasiswa/672025001', validMahasiswaPayload([
            'nim' => '999',
            'nama' => 'Nama Baru',
            'status_akademik' => 'CUTI',
            'kode_dosen_pa' => 'D002',
            'email' => 'baru@student.siasat.test',
        ]))
        ->assertOk()
        ->assertJsonPath('data.nim', '672025001')
        ->assertJsonPath('data.nama', 'Nama Baru')
        ->assertJsonPath('data.status_akademik', 'CUTI')
        ->assertJsonPath('data.kode_dosen_pa', 'D002')
        ->assertJsonPath('data.email', 'baru@student.siasat.test');

    $this->assertDatabaseMissing('mahasiswa', ['nim' => '999']);
});

test('changing the student status does not touch the account', function () {
    $this->actingAs($this->adminToken)
        ->putJson('/api/admin/mahasiswa/672025001', validMahasiswaPayload(['status_akademik' => 'DO', 'email' => '672025001@student.siasat.test']))
        ->assertOk()
        ->assertJsonPath('data.is_aktif', true);
});

test('deletes a student without records but refuses one that has academic or billing data', function () {
    $this->actingAs($this->adminToken)->postJson('/api/admin/mahasiswa', validMahasiswaPayload())->assertCreated();

    $this->actingAs($this->adminToken)->deleteJson('/api/admin/mahasiswa/672026001')->assertOk();
    $this->assertDatabaseMissing('mahasiswa', ['nim' => '672026001']);
    $this->assertDatabaseMissing('akun', ['username' => '672026001']);

    $nimDipakai = DB::table('tagihan')->value('nim');
    $this->actingAs($this->adminToken)->deleteJson("/api/admin/mahasiswa/{$nimDipakai}")->assertConflict();
    $this->assertDatabaseHas('mahasiswa', ['nim' => $nimDipakai]);
});

test('returns not found for an unknown student', function (string $method) {
    $this->actingAs($this->adminToken)
        ->json($method, '/api/admin/mahasiswa/000', validMahasiswaPayload())
        ->assertNotFound();
})->with(['PUT', 'DELETE']);

// ----------------------------------------------------------------------- Akun

test('lists accounts with names from their profiles and never exposes password hashes', function () {
    $response = $this->actingAs($this->adminToken)->getJson('/api/admin/akun');

    $response->assertOk()->assertJsonCount(8, 'data');
    expect($response->getContent())->not->toContain('password');

    $byUsername = collect($response->json('data'))->keyBy('username');
    expect($byUsername['admin']['role'])->toBe('ADMIN')
        ->and($byUsername['admin']['nama'])->toBeNull()
        ->and($byUsername['dosen1']['nama'])->toBe('Budi Santoso, M.Kom.')
        ->and($byUsername['672025001']['role'])->toBe('MAHASISWA')
        ->and($byUsername['672025001']['nama'])->not->toBeNull();
});

test('creates an admin account with the initial password', function () {
    $this->actingAs($this->adminToken)
        ->postJson('/api/admin/akun', ['username' => ' Admin2 ', 'email' => 'Admin2@siasat.test'])
        ->assertCreated()
        ->assertJsonPath('data.username', 'admin2')
        ->assertJsonPath('data.role', 'ADMIN')
        ->assertJsonPath('data.email', 'admin2@siasat.test');

    $this->postJson('/api/auth/login', ['username' => 'admin2', 'password' => 'password123'])->assertOk();
});

test('rejects invalid admin account data', function (array $payload, string $errorField) {
    $this->actingAs($this->adminToken)
        ->postJson('/api/admin/akun', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($errorField);
})->with([
    'missing username' => [['username' => '', 'email' => 'a@siasat.test'], 'username'],
    'username with a space' => [['username' => 'admin 2', 'email' => 'a@siasat.test'], 'username'],
    'duplicate username' => [['username' => 'ADMIN', 'email' => 'a@siasat.test'], 'username'],
    'invalid email' => [['username' => 'admin2', 'email' => 'bukan-email'], 'email'],
    'duplicate email' => [['username' => 'admin2', 'email' => 'admin@siasat.test'], 'email'],
]);

test('deactivating an account blocks sign in and removes its sessions, and activating restores it', function () {
    config(['session.driver' => 'database']);
    $idAkun = DB::table('akun')->where('username', 'dosen1')->value('id_akun');
    $sessionCookie = config('session.cookie');

    $login = spaFromFrontend()->postJson('/api/auth/login', [
        'username' => 'dosen1',
        'password' => 'password123',
    ])->assertOk();
    $dosenCookie = $login->getCookie($sessionCookie)->getValue();
    expect(DB::table('sessions')->where('user_id', $idAkun)->count())->toBeGreaterThan(0);

    resetSessionState();

    $this->actingAs($this->adminToken)
        ->postJson("/api/admin/akun/{$idAkun}/nonaktifkan")
        ->assertOk()
        ->assertJsonPath('data.is_aktif', false);

    expect(DB::table('sessions')->where('user_id', $idAkun)->count())->toBe(0);

    resetSessionState();
    spaFromFrontend()
        ->withCookie($sessionCookie, $dosenCookie)
        ->getJson('/api/auth/me')
        ->assertUnauthorized();

    $this->postJson('/api/auth/login', ['username' => 'dosen1', 'password' => 'password123'])->assertForbidden();

    app('auth')->forgetGuards();
    $this->actingAs($this->adminToken)
        ->postJson("/api/admin/akun/{$idAkun}/aktifkan")
        ->assertOk()
        ->assertJsonPath('data.is_aktif', true);

    $this->postJson('/api/auth/login', ['username' => 'dosen1', 'password' => 'password123'])->assertOk();
});

test('an admin cannot deactivate or delete the account in use', function () {
    $idSendiri = DB::table('akun')->where('username', 'admin')->value('id_akun');

    $this->actingAs($this->adminToken)->postJson("/api/admin/akun/{$idSendiri}/nonaktifkan")->assertConflict();
    $this->actingAs($this->adminToken)->deleteJson("/api/admin/akun/{$idSendiri}")->assertConflict();

    expect((bool) DB::table('akun')->where('id_akun', $idSendiri)->value('is_aktif'))->toBeTrue();
});

test('resets a password to the initial one and signs the account out', function () {
    config(['session.driver' => 'database']);
    $idAkun = DB::table('akun')->where('username', '672025001')->value('id_akun');
    spaFromFrontend()->postJson('/api/auth/login', [
        'username' => '672025001',
        'password' => 'password123',
    ])->assertOk();
    expect(DB::table('sessions')->where('user_id', $idAkun)->count())->toBeGreaterThan(0);

    DB::table('akun')->where('id_akun', $idAkun)->update(['password_hash' => Hash::make('rahasia-baru')]);
    app('auth')->forgetGuards();

    $this->actingAs($this->adminToken)
        ->postJson("/api/admin/akun/{$idAkun}/reset-password")
        ->assertOk()
        ->assertJsonPath('message', 'Password berhasil direset ke password awal: password123.');

    expect(DB::table('sessions')->where('user_id', $idAkun)->count())->toBe(0);
    $this->postJson('/api/auth/login', ['username' => '672025001', 'password' => 'password123'])->assertOk();
});

test('resetting the own password keeps the current session', function () {
    config(['session.driver' => 'database']);
    $idSendiri = DB::table('akun')->where('username', 'admin')->value('id_akun');
    $sessionCookie = config('session.cookie');

    $login = spaFromFrontend()->postJson('/api/auth/login', [
        'username' => 'admin',
        'password' => 'password123',
    ])->assertOk();
    $adminCookie = $login->getCookie($sessionCookie)->getValue();
    resetSessionState();

    $reset = spaFromFrontend()
        ->withCookie($sessionCookie, $adminCookie)
        ->postJson("/api/admin/akun/{$idSendiri}/reset-password")
        ->assertOk();

    resetSessionState();
    $updatedCookie = $reset->getCookie($sessionCookie)?->getValue() ?? $adminCookie;

    spaFromFrontend()
        ->withCookie($sessionCookie, $updatedCookie)
        ->getJson('/api/admin/akun')
        ->assertOk();
});

test('deletes another admin account but refuses dosen and mahasiswa accounts', function () {
    $idAdmin2 = $this->actingAs($this->adminToken)
        ->postJson('/api/admin/akun', ['username' => 'admin2', 'email' => 'admin2@siasat.test'])
        ->json('data.id_akun');

    $this->actingAs($this->adminToken)->deleteJson("/api/admin/akun/{$idAdmin2}")->assertOk();
    $this->assertDatabaseMissing('akun', ['id_akun' => $idAdmin2]);

    $idDosen = DB::table('akun')->where('username', 'dosen1')->value('id_akun');
    $this->actingAs($this->adminToken)->deleteJson("/api/admin/akun/{$idDosen}")->assertConflict();
    $this->assertDatabaseHas('akun', ['id_akun' => $idDosen]);
});

test('returns not found for an unknown account', function (string $method, string $suffix) {
    $this->actingAs($this->adminToken)
        ->json($method, "/api/admin/akun/9999{$suffix}")
        ->assertNotFound();
})->with([
    'activate' => ['POST', '/aktifkan'],
    'deactivate' => ['POST', '/nonaktifkan'],
    'reset password' => ['POST', '/reset-password'],
    'delete' => ['DELETE', ''],
]);
