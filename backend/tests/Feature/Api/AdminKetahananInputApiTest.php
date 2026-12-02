<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(SiasatDemoSeeder::class);
    $this->adminToken = loginAs('admin');
});

/**
 * Create an invoice of Rp 2.500.000 with an active virtual account and return its id.
 */
function tagihanDenganVa(): int
{
    $id = test()->withToken(test()->adminToken)->postJson('/api/admin/tagihan', [
        'nim' => '672025002',
        'id_periode' => 1,
        'jenis' => 'REGISTRASI',
        'jatuh_tempo' => now()->addDays(30)->toDateString(),
        'detail' => [
            ['nama_komponen' => 'Registrasi', 'nominal' => 1500000],
            ['nama_komponen' => 'BPP', 'nominal' => 1000000],
        ],
    ])->assertCreated()->json('data.id_tagihan');

    test()->withToken(test()->adminToken)->postJson("/api/admin/tagihan/{$id}/va")->assertCreated();

    return $id;
}

// ------------------------------------------------------------------ ID ekstrem (D-01)

test('an id beyond the integer range is a plain 404, never a server error', function (string $method, string $path) {
    $this->withToken($this->adminToken)
        ->json($method, "/api/admin/{$path}")
        ->assertNotFound();
})->with(function () {
    foreach (['99999999999999999999', '9223372036854775808', '1234567890123456789'] as $id) {
        foreach (['ruang', 'prodi', 'fakultas', 'periode', 'kelas', 'keaktifan', 'kategori-keaktifan', 'akun'] as $resource) {
            yield "DELETE {$resource} {$id}" => ['DELETE', "{$resource}/{$id}"];
        }
        yield "GET tagihan {$id}" => ['GET', "tagihan/{$id}"];
        yield "POST va {$id}" => ['POST', "tagihan/{$id}/va"];
        yield "POST batalkan {$id}" => ['POST', "tagihan/{$id}/batalkan"];
    }
});

test('the largest 18 digit id still reaches the controller and reports not found', function () {
    $this->withToken($this->adminToken)->deleteJson('/api/admin/ruang/999999999999999999')->assertNotFound();
});

// ------------------------------------------------------------------ Boolean bukan angka (D-02)

test('a JSON boolean is rejected on integer fields instead of being stored as 1', function (string $path, array $payload, string $field) {
    $this->withToken($this->adminToken)
        ->postJson("/api/admin/{$path}", $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'ruang kapasitas' => ['ruang', ['kode_ruang' => 'BOOL1', 'nama_ruang' => 'Uji', 'kapasitas' => true], 'kapasitas'],
    'matakuliah sks_teori' => ['matakuliah', ['kode_mk' => 'BOOL1', 'id_prodi' => 1, 'nama_mk' => 'Uji', 'sks_teori' => true, 'sks_praktik' => 1], 'sks_teori'],
    'matakuliah sks_praktik' => ['matakuliah', ['kode_mk' => 'BOOL2', 'id_prodi' => 1, 'nama_mk' => 'Uji', 'sks_teori' => 2, 'sks_praktik' => true], 'sks_praktik'],
    'keaktifan poin' => ['keaktifan', ['nim' => '672025002', 'id_kategori' => 1, 'nama_kegiatan' => 'Uji', 'tanggal_kegiatan' => '2026-01-01', 'poin' => true], 'poin'],
]);

// ------------------------------------------------------------------ Jendela periode (D-03)

test('registration and KRS windows must stay near their semester', function (array $override, string $field) {
    $this->withToken($this->adminToken)
        ->postJson('/api/admin/periode', array_merge([
            'tahun_ajaran' => '2050/2051',
            'tipe_semester' => 'GANJIL',
            'tgl_mulai' => '2050-08-23',
            'tgl_selesai' => '2051-01-14',
            'reg_ulang_buka' => '2050-07-01T08:00',
            'reg_ulang_tutup' => '2050-08-20T17:00',
            'krs_buka' => '2050-08-02T08:00',
            'krs_tutup' => '2050-08-30T17:00',
        ], $override))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'registrasi dibuka 10 tahun sebelumnya' => [['reg_ulang_buka' => '2040-01-01T08:00', 'reg_ulang_tutup' => '2040-01-31T17:00'], 'reg_ulang_buka'],
    'krs dibuka lebih dari 180 hari sebelumnya' => [['krs_buka' => '2050-02-01T08:00'], 'krs_buka'],
    'krs ditutup setelah semester selesai' => [['krs_tutup' => '2051-02-01T08:00'], 'krs_tutup'],
    'registrasi ditutup setelah semester selesai' => [['reg_ulang_tutup' => '2051-03-01T08:00'], 'reg_ulang_tutup'],
]);

// ------------------------------------------------------------------ Pencarian literal (D-05)

test('search terms are matched literally, so percent and underscore are not wildcards', function (string $endpoint) {
    $this->withToken($this->adminToken)->getJson("{$endpoint}?q=%25")->assertOk()->assertJsonCount(0, 'data');
    $this->withToken($this->adminToken)->getJson("{$endpoint}?q=_")->assertOk()->assertJsonCount(0, 'data');
    $this->withToken($this->adminToken)->getJson("{$endpoint}?q=Andreas")->assertOk()->assertJsonCount(1, 'data');
})->with(['/api/admin/administrasi']);

test('the invoice and activity search also treats wildcards literally', function (string $endpoint) {
    tagihanDenganVa();
    DB::table('keaktifan_mahasiswa')->count();

    $this->withToken($this->adminToken)->getJson("{$endpoint}?q=%25")->assertOk()->assertJsonCount(0, 'data');
})->with(['/api/admin/tagihan', '/api/admin/keaktifan']);

// ------------------------------------------------------------------ Filter tak dikenal (D-06)

test('an unknown filter value is a 422 instead of an empty list', function (string $url, string $field) {
    $this->withToken($this->adminToken)->getJson($url)->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    'tagihan status' => ['/api/admin/tagihan?status=ABCD', 'status'],
    'tagihan jenis' => ['/api/admin/tagihan?jenis=XYZ', 'jenis'],
    'tagihan periode huruf' => ['/api/admin/tagihan?id_periode=abc', 'id_periode'],
    'keaktifan kategori huruf' => ['/api/admin/keaktifan?id_kategori=abc', 'id_kategori'],
    'administrasi status' => ['/api/admin/administrasi?status_akademik=TIDAK', 'status_akademik'],
]);

test('known filter values still work', function () {
    tagihanDenganVa();

    $this->withToken($this->adminToken)->getJson('/api/admin/tagihan?status=BELUM_LUNAS&jenis=REGISTRASI')->assertOk();
    $this->withToken($this->adminToken)->getJson('/api/admin/administrasi?status_akademik=AKTIF')->assertOk();
});

// ------------------------------------------------------------------ Celah dari mutation testing (M04, M11)

test('a payment that differs from the virtual account by one cent or one rupiah is refused', function (float $nominal) {
    $id = tagihanDenganVa();

    $this->withToken($this->adminToken)
        ->postJson("/api/admin/tagihan/{$id}/pembayaran", ['channel' => 'ATM', 'ref_bank' => 'SEN-1', 'nominal_bayar' => $nominal])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('nominal_bayar');

    expect(DB::table('pembayaran')->count())->toBe(DB::table('pembayaran')->where('ref_bank', '!=', 'SEN-1')->count())
        ->and(DB::table('tagihan')->where('id_tagihan', $id)->value('status'))->toBe('BELUM_LUNAS');
})->with([2500000.01, 2499999.99, 2499999.0, 2500001.0]);

test('an activity dated tomorrow is refused while today is accepted', function () {
    $payload = ['nim' => '672025002', 'id_kategori' => 1, 'nama_kegiatan' => 'Uji tanggal', 'poin' => 5];

    $this->withToken($this->adminToken)
        ->postJson('/api/admin/keaktifan', $payload + ['tanggal_kegiatan' => now()->addDay()->toDateString()])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('tanggal_kegiatan');

    $this->withToken($this->adminToken)
        ->postJson('/api/admin/keaktifan', $payload + ['tanggal_kegiatan' => now()->toDateString()])
        ->assertCreated();
});

// ------------------------------------------------------------------ Zona waktu (W-01)

test('the application runs on Jakarta time so dates near midnight match what admins see', function () {
    expect(config('app.timezone'))->toBe('Asia/Jakarta');
});
