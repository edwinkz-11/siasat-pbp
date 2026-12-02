<?php

use App\Models\Akun;
use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(SiasatDemoSeeder::class);
});

test('authenticates active account by username or email and returns sanctum token', function (string $loginIdentifier) {
    $response = $this->postJson('/api/auth/login', [
        'username' => $loginIdentifier,
        'password' => 'password123',
    ]);

    $response->assertOk()
        ->assertJsonStructure([
            'token',
            'token_type',
            'akun' => [
                'id_akun',
                'username',
                'email',
                'role',
                'is_aktif',
                'last_login',
                'profil' => ['nim', 'nama', 'angkatan', 'status_akademik', 'kode_dosen_pa'],
            ],
        ])
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('akun.username', '672025001')
        ->assertJsonPath('akun.role', 'MAHASISWA')
        ->assertJsonMissingPath('akun.password_hash')
        ->assertJsonMissingPath('akun.profil.nik')
        ->assertJsonMissingPath('akun.profil.no_kk')
        ->assertJsonMissingPath('akun.profil.no_rekening');

    $akun = Akun::query()->where('username', '672025001')->firstOrFail();
    expect($akun->last_login)->not->toBeNull();
})->with([
    'username' => ['672025001'],
    'email' => ['672025001@student.siasat.test'],
]);

test('rejects login with invalid credentials', function () {
    $response = $this->postJson('/api/auth/login', [
        'username' => '672025001',
        'password' => 'wrong-password',
    ]);

    $response->assertUnauthorized();
});

test('rejects login for inactive account', function () {
    Akun::query()->where('username', '672025002')->update(['is_aktif' => false]);

    $response = $this->postJson('/api/auth/login', [
        'username' => '672025002',
        'password' => 'password123',
    ]);

    $response->assertForbidden();
});

test('returns 401 json when accessing protected endpoint without token', function () {
    $response = $this->get('/api/auth/me');

    $response->assertUnauthorized()
        ->assertJsonStructure(['message']);
});

test('revokes current sanctum token on logout', function () {
    $login = $this->postJson('/api/auth/login', [
        'username' => 'dosen1',
        'password' => 'password123',
    ])->assertOk();

    $token = $login->json('token');

    $this->withToken($token)
        ->getJson('/api/auth/me')
        ->assertOk()
        ->assertJsonPath('akun.role', 'DOSEN')
        ->assertJsonPath('akun.profil.kode_dosen', 'D001');

    $this->withToken($token)
        ->postJson('/api/auth/logout')
        ->assertOk();

    app('auth')->forgetGuards();

    $this->withToken($token)
        ->getJson('/api/auth/me')
        ->assertUnauthorized();
});

test('enforces role boundaries across mahasiswa, dosen, and admin routes', function (string $username, string $allowedPrefix, string $forbiddenPrefix) {
    $login = $this->postJson('/api/auth/login', [
        'username' => $username,
        'password' => 'password123',
    ])->assertOk();

    $token = $login->json('token');

    $this->withToken($token)
        ->getJson("/api/{$allowedPrefix}/session-check")
        ->assertOk();

    $this->withToken($token)
        ->getJson("/api/{$forbiddenPrefix}/session-check")
        ->assertForbidden();
})->with([
    'mahasiswa cannot access admin' => ['672025001', 'mahasiswa', 'admin'],
    'dosen cannot access mahasiswa' => ['dosen1', 'dosen', 'mahasiswa'],
    'admin cannot access dosen' => ['admin', 'admin', 'dosen'],
]);

test('rejects password change when current password is wrong and updates when valid', function () {
    $login = $this->postJson('/api/auth/login', [
        'username' => '672025003',
        'password' => 'password123',
    ])->assertOk();

    $token = $login->json('token');

    $this->withToken($token)
        ->postJson('/api/auth/change-password', [
            'current_password' => 'salah123',
            'password' => 'baru12345',
            'password_confirmation' => 'baru12345',
        ])
        ->assertUnprocessable();

    $this->withToken($token)
        ->postJson('/api/auth/change-password', [
            'current_password' => 'password123',
            'password' => 'baru12345',
            'password_confirmation' => 'baru12345',
        ])
        ->assertOk();

    $akun = Akun::query()->where('username', '672025003')->firstOrFail();
    expect(Hash::check('baru12345', $akun->password_hash))->toBeTrue();
});

test('stores hashed reset token and rejects expired token while accepting valid one-time token', function () {
    $this->postJson('/api/auth/forgot-password', [
        'email' => '672025001@student.siasat.test',
    ])->assertOk()
        ->assertJsonMissingPath('token')
        ->assertJsonMissingPath('reset_token');

    $akun = Akun::query()->where('username', '672025001')->firstOrFail();
    $stored = DB::table('password_reset_token')->where('id_akun', $akun->id_akun)->first();

    expect($stored)->not->toBeNull()
        ->and($stored->used_at)->toBeNull();

    $expiredPlain = Str::random(64);
    DB::table('password_reset_token')->insert([
        'id_akun' => $akun->id_akun,
        'token_hash' => hash('sha256', $expiredPlain),
        'expired_at' => now()->subMinute(),
        'used_at' => null,
        'created_at' => now()->subHour(),
    ]);

    $this->postJson('/api/auth/reset-password', [
        'email' => $akun->email,
        'token' => $expiredPlain,
        'password' => 'resetbaru123',
        'password_confirmation' => 'resetbaru123',
    ])->assertUnprocessable();

    $validPlain = Str::random(64);
    DB::table('password_reset_token')->insert([
        'id_akun' => $akun->id_akun,
        'token_hash' => hash('sha256', $validPlain),
        'expired_at' => now()->addMinutes(30),
        'used_at' => null,
        'created_at' => now(),
    ]);

    $this->postJson('/api/auth/reset-password', [
        'email' => $akun->email,
        'token' => $validPlain,
        'password' => 'resetbaru123',
        'password_confirmation' => 'resetbaru123',
    ])->assertOk();

    $akun->refresh();
    expect(Hash::check('resetbaru123', $akun->password_hash))->toBeTrue();

    $this->postJson('/api/auth/reset-password', [
        'email' => $akun->email,
        'token' => $validPlain,
        'password' => 'resetlagi123',
        'password_confirmation' => 'resetlagi123',
    ])->assertUnprocessable();
});
