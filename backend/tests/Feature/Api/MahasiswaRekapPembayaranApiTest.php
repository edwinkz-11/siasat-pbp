<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(SiasatDemoSeeder::class);
});

test('only mahasiswa can access rekap pembayaran endpoints', function (?string $username, string $path) {
    $request = $username === null ? $this : $this->withToken(loginAs($username));

    $response = $request->getJson($path);

    $username === null ? $response->assertUnauthorized() : $response->assertForbidden();
})->with([
    'guest' => [null],
    'admin' => ['admin'],
    'dosen' => ['dosen1'],
])->with([
    'index' => ['/api/mahasiswa/rekap-pembayaran'],
    'pdf' => ['/api/mahasiswa/rekap-pembayaran/pdf'],
]);

test('returns payment recap summary, formatted items, and applies all filters', function () {
    $token = loginAs('672025004');
    $activePeriodeId = (int) DB::table('periode_akademik')->where('is_aktif', true)->value('id_periode');
    $pastPeriodeId = (int) DB::table('periode_akademik')->where('is_aktif', false)->value('id_periode');

    // Update Dina's existing active invoice created_at so date range tests are deterministic.
    DB::table('tagihan')
        ->where('nim', '672025004')
        ->where('no_tagihan', 'INV-DEMO-R4')
        ->update(['created_at' => '2026-11-15 10:00:00']);

    // Add a paid invoice in past period with DEMO_VA channel in Dec 2026.
    $paidTagihanId = DB::table('tagihan')->insertGetId([
        'nim' => '672025004',
        'id_periode' => $pastPeriodeId,
        'jenis' => 'REGISTRASI',
        'no_tagihan' => 'INV-REKAP-PAID',
        'total_tagihan' => 1500000,
        'status' => 'LUNAS',
        'tgl_lunas' => '2026-12-04 09:00:00',
        'created_at' => '2026-12-01 08:00:00',
    ]);
    $vaId = DB::table('virtual_account')->insertGetId([
        'id_tagihan' => $paidTagihanId,
        'bank' => null,
        'nomor_va' => '8809000000009001',
        'nominal' => 1500000,
        'expired_at' => '2026-12-05 09:00:00',
        'status' => 'TERBAYAR',
        'created_at' => '2026-12-04 08:50:00',
    ]);
    DB::table('pembayaran')->insert([
        'id_va' => $vaId,
        'waktu_bayar' => '2026-12-04 09:00:00',
        'nominal_bayar' => 1500000,
        'channel' => 'DEMO_VA',
        'ref_bank' => 'DEMO-9001',
        'created_at' => '2026-12-04 09:00:00',
    ]);

    // Cancelled invoice must always be excluded.
    DB::table('tagihan')->insert([
        'nim' => '672025004',
        'id_periode' => $activePeriodeId,
        'jenis' => 'PELUNASAN',
        'no_tagihan' => 'INV-REKAP-BATAL',
        'total_tagihan' => 999000,
        'status' => 'BATAL',
        'created_at' => '2026-12-04 10:00:00',
    ]);

    // Unfiltered recap returns both non-BATAL invoices across periods.
    $this->withToken($token)
        ->getJson('/api/mahasiswa/rekap-pembayaran')
        ->assertOk()
        ->assertJsonPath('data.mahasiswa.nim', '672025004')
        ->assertJsonPath('data.summary.total_tagihan', 4150000)
        ->assertJsonPath('data.summary.sudah_dibayar', 1500000)
        ->assertJsonPath('data.summary.belum_dibayar', 2650000)
        ->assertJsonCount(2, 'data.items')
        ->assertJsonPath('data.items.0.jenis_label', 'Registrasi ulang')
        ->assertJsonPath('data.items.0.metode', 'Virtual Account (SIMULATOR)')
        ->assertJsonPath('data.items.0.status_label', 'Lunas')
        ->assertJsonPath('data.items.0.tanggal_pendek', '4 Des 2026');

    // Filter by status=LUNAS.
    $this->withToken($token)
        ->getJson('/api/mahasiswa/rekap-pembayaran?status=LUNAS')
        ->assertOk()
        ->assertJsonCount(1, 'data.items')
        ->assertJsonPath('data.summary.total_tagihan', 1500000)
        ->assertJsonPath('data.summary.sudah_dibayar', 1500000)
        ->assertJsonPath('data.summary.belum_dibayar', 0);

    // When bulan is provided, date range is ignored.
    $this->withToken($token)
        ->getJson('/api/mahasiswa/rekap-pembayaran?bulan=2026-12&dari_tanggal=2026-11-01&sampai_tanggal=2026-11-30')
        ->assertOk()
        ->assertJsonCount(1, 'data.items')
        ->assertJsonPath('data.items.0.status', 'LUNAS');

    // When bulan is empty, date range filters transactions.
    $this->withToken($token)
        ->getJson('/api/mahasiswa/rekap-pembayaran?dari_tanggal=2026-11-01&sampai_tanggal=2026-11-30')
        ->assertOk()
        ->assertJsonCount(1, 'data.items')
        ->assertJsonPath('data.items.0.status', 'BELUM_LUNAS');

    // Filter by id_periode.
    $this->withToken($token)
        ->getJson("/api/mahasiswa/rekap-pembayaran?id_periode={$activePeriodeId}")
        ->assertOk()
        ->assertJsonCount(1, 'data.items')
        ->assertJsonPath('data.items.0.status', 'BELUM_LUNAS');
});

test('downloads payment recap pdf and returns 422 when no rows match', function () {
    $token = loginAs('672025004');

    $pdfResponse = $this->withToken($token)
        ->get('/api/mahasiswa/rekap-pembayaran/pdf');

    $pdfResponse->assertOk();
    expect((string) $pdfResponse->headers->get('content-type'))->toContain('application/pdf');

    $this->withToken($token)
        ->getJson('/api/mahasiswa/rekap-pembayaran/pdf?bulan=2020-01')
        ->assertStatus(422);
});

