<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(SiasatDemoSeeder::class);
});

test('only mahasiswa can access mahasiswa home and data administrasi endpoints', function (?string $username, string $method, string $path) {
    $request = $username === null ? $this : $this->withToken(loginAs($username));

    $response = $request->json($method, $path, []);

    $username === null ? $response->assertUnauthorized() : $response->assertForbidden();
})->with([
    'guest' => [null],
    'admin' => ['admin'],
    'dosen' => ['dosen1'],
])->with([
    'home' => ['GET', '/api/mahasiswa/home'],
    'update' => ['PUT', '/api/mahasiswa/data-administrasi'],
]);

test('returns student home summary without leaking encrypted sensitive values', function () {
    $token = loginAs('672025001');

    $response = $this->withToken($token)->getJson('/api/mahasiswa/home');

    $response->assertOk()
        ->assertJsonPath('data.nim', '672025001')
        ->assertJsonPath('data.nama', 'Andreas Nugroho')
        ->assertJsonPath('data.nama_fakultas', 'Fakultas Teknologi Informasi')
        ->assertJsonPath('data.nama_prodi', 'Teknik Informatika')
        ->assertJsonPath('data.nama_dosen_pa', 'Budi Santoso, M.Kom.')
        ->assertJsonPath('data.sks_min_lulus', 144)
        ->assertJsonPath('data.sks_ditempuh', 15)
        ->assertJsonPath('data.periode_aktif.tahun_ajaran', '2026/2027')
        ->assertJsonPath('data.periode_aktif.tipe_semester', 'GANJIL')
        ->assertJsonPath('data.semester_ke', 3)
        ->assertJsonPath('data.beban_sks_maks', 21)
        ->assertJsonPath('data.data_administrasi.tempat_lahir', 'Salatiga')
        ->assertJsonPath('data.data_administrasi.tanggal_lahir', '2006-04-12')
        ->assertJsonPath('data.data_administrasi.no_hp', '081200000001')
        ->assertJsonPath('data.data_administrasi.email_kontak', 'andreas@contoh.test')
        ->assertJsonPath('data.data_administrasi.nama_bank', 'BNI')
        ->assertJsonPath('data.data_administrasi.atas_nama_rekening', 'Andreas Nugroho')
        ->assertJsonPath('data.data_administrasi.hubungan_pemilik_rekening', 'Pribadi')
        ->assertJsonMissingPath('data.data_administrasi.no_kk')
        ->assertJsonMissingPath('data.data_administrasi.nik')
        ->assertJsonMissingPath('data.data_administrasi.nik_hash')
        ->assertJsonMissingPath('data.data_administrasi.no_rekening');
});

test('creates and encrypts data administrasi for a student without an existing record', function () {
    $token = loginAs('672025002');

    $this->withToken($token)
        ->putJson('/api/mahasiswa/data-administrasi', [
            'tempat_lahir' => 'Semarang',
            'tanggal_lahir' => '2006-08-17',
            'no_kk' => '3374000000000002',
            'nik' => '3374000000000022',
            'no_hp' => '081312345678',
            'email_kontak' => 'bella@contoh.test',
            'no_rekening' => '0987654321',
            'nama_bank' => 'BCA',
            'atas_nama_rekening' => 'Bella Kristiani',
            'hubungan_pemilik_rekening' => 'Pribadi',
        ])
        ->assertOk()
        ->assertJsonPath('data.tempat_lahir', 'Semarang')
        ->assertJsonPath('data.nama_bank', 'BCA')
        ->assertJsonMissingPath('data.no_kk')
        ->assertJsonMissingPath('data.nik')
        ->assertJsonMissingPath('data.no_rekening');

    $row = DB::table('data_administrasi')->where('nim', '672025002')->first();

    expect($row)->not->toBeNull()
        ->and($row->no_kk)->not->toBe('3374000000000002')
        ->and(Crypt::decryptString($row->no_kk))->toBe('3374000000000002')
        ->and(Crypt::decryptString($row->nik))->toBe('3374000000000022')
        ->and(Crypt::decryptString($row->no_rekening))->toBe('0987654321')
        ->and($row->nik_hash)->toBe(hash_hmac('sha256', '3374000000000022', (string) config('app.key')));
});

test('preserves existing encrypted kk, nik, and account number when left blank on update', function () {
    $token = loginAs('672025001');

    $this->withToken($token)
        ->putJson('/api/mahasiswa/data-administrasi', [
            'tempat_lahir' => 'Surakarta',
            'tanggal_lahir' => '2006-04-12',
            'no_kk' => '',
            'nik' => '',
            'no_hp' => '081299990000',
            'email_kontak' => 'andreas.baru@contoh.test',
            'no_rekening' => '',
            'nama_bank' => 'Mandiri',
            'atas_nama_rekening' => 'Andreas Nugroho',
            'hubungan_pemilik_rekening' => 'Pribadi',
        ])
        ->assertOk()
        ->assertJsonPath('data.tempat_lahir', 'Surakarta')
        ->assertJsonPath('data.no_hp', '081299990000')
        ->assertJsonPath('data.nama_bank', 'Mandiri');

    $row = DB::table('data_administrasi')->where('nim', '672025001')->first();

    expect(Crypt::decryptString($row->no_kk))->toBe('3300000000000001')
        ->and(Crypt::decryptString($row->nik))->toBe('3300000000000011')
        ->and(Crypt::decryptString($row->no_rekening))->toBe('1234567890');
});

test('rejects invalid formats, duplicate nik from another student, and boolean values', function (array $payload, string $errorField) {
    $token = loginAs('672025002');

    $this->withToken($token)
        ->putJson('/api/mahasiswa/data-administrasi', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($errorField);
})->with([
    'short no_kk' => [['no_kk' => '12345'], 'no_kk'],
    'non-digit nik' => [['nik' => '33000000000000ab'], 'nik'],
    'duplicate nik from seeded student' => [['nik' => '3300000000000011'], 'nik'],
    'future tanggal_lahir' => [['tanggal_lahir' => '2999-01-01'], 'tanggal_lahir'],
    'invalid email' => [['email_kontak' => 'bukan-email'], 'email_kontak'],
    'unknown bank' => [['nama_bank' => 'Bank Fiktif'], 'nama_bank'],
    'boolean value' => [['tempat_lahir' => true], 'tempat_lahir'],
]);

