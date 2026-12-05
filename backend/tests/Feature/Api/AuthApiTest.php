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

test('issues xsrf-token cookie for stateful spa requests', function () {
    spaFromFrontend()
        ->getJson('/sanctum/csrf-cookie')
        ->assertNoContent()
        ->assertCookie('XSRF-TOKEN');
});

test('authenticates active account by username or email via stateful session cookie', function (string $loginIdentifier) {
    $response = spaFromFrontend()->postJson('/api/auth/login', [
        'username' => $loginIdentifier,
        'password' => 'password123',
    ]);

    $response->assertOk()
        ->assertCookie(config('session.cookie'))
        ->assertJsonMissingPath('token')
        ->assertJsonMissingPath('token_type')
        ->assertJsonStructure([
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

test('returns 401 json when accessing protected endpoint without session', function () {
    $response = $this->get('/api/auth/me');

    $response->assertUnauthorized()
        ->assertJsonStructure(['message']);
});

test('invalidates stateful session on logout', function () {
    config(['session.driver' => 'database']);
    $sessionCookie = config('session.cookie');

    $login = spaFromFrontend()->postJson('/api/auth/login', [
        'username' => 'dosen1',
        'password' => 'password123',
    ])->assertOk();

    $cookieValue = $login->getCookie($sessionCookie)->getValue();
    resetSessionState();

    spaFromFrontend()
        ->withCookie($sessionCookie, $cookieValue)
        ->getJson('/api/auth/me')
        ->assertOk()
        ->assertJsonPath('akun.role', 'DOSEN')
        ->assertJsonPath('akun.profil.kode_dosen', 'D001');

    $logout = spaFromFrontend()
        ->withCookie($sessionCookie, $cookieValue)
        ->postJson('/api/auth/logout')
        ->assertOk();

    resetSessionState();

    $afterLogoutCookie = $logout->getCookie($sessionCookie)->getValue();

    spaFromFrontend()
        ->withCookie($sessionCookie, $afterLogoutCookie)
        ->getJson('/api/auth/me')
        ->assertUnauthorized();
});

test('enforces role boundaries across mahasiswa, dosen, and admin routes', function (string $username, string $allowedPrefix, string $forbiddenPrefix) {
    $akun = loginAs($username);

    $this->actingAs($akun)
        ->getJson("/api/{$allowedPrefix}/session-check")
        ->assertOk();

    $this->actingAs($akun)
        ->getJson("/api/{$forbiddenPrefix}/session-check")
        ->assertForbidden();
})->with([
    'mahasiswa cannot access admin' => ['672025001', 'mahasiswa', 'admin'],
    'dosen cannot access mahasiswa' => ['dosen1', 'dosen', 'mahasiswa'],
    'admin cannot access dosen' => ['admin', 'admin', 'dosen'],
]);

test('rejects password change when current password is wrong and updates when valid', function () {
    config(['session.driver' => 'database']);
    $sessionCookie = config('session.cookie');
    $login = spaFromFrontend()->postJson('/api/auth/login', [
        'username' => '672025003',
        'password' => 'password123',
    ])->assertOk();

    $cookieValue = $login->getCookie($sessionCookie)->getValue();
    resetSessionState();

    spaFromFrontend()
        ->withCookie($sessionCookie, $cookieValue)
        ->postJson('/api/auth/change-password', [
            'current_password' => 'salah123',
            'password' => 'baru12345',
            'password_confirmation' => 'baru12345',
        ])
        ->assertUnprocessable();

    $changed = spaFromFrontend()
        ->withCookie($sessionCookie, $cookieValue)
        ->postJson('/api/auth/change-password', [
            'current_password' => 'password123',
            'password' => 'baru12345',
            'password_confirmation' => 'baru12345',
        ])
        ->assertOk();

    $akun = Akun::query()->where('username', '672025003')->firstOrFail();
    expect(Hash::check('baru12345', $akun->password_hash))->toBeTrue();

    // Verify AuthenticateSession still accepts the refreshed password hash in the active session.
    resetSessionState();
    $updatedCookie = $changed->getCookie($sessionCookie)?->getValue() ?? $cookieValue;
    spaFromFrontend()
        ->withCookie($sessionCookie, $updatedCookie)
        ->getJson('/api/auth/me')
        ->assertOk();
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
