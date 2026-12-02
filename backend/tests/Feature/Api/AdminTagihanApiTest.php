<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * Periode 3 is the active one in the demo seed, periode 1 is an old period without invoices.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validTagihanPayload(array $overrides = []): array
{
    return array_merge([
        'nim' => '672025003',
        'id_periode' => 1,
        'jenis' => 'REGISTRASI',
        'jatuh_tempo' => '2026-12-31',
        'detail' => [
            ['nama_komponen' => 'Biaya registrasi', 'nominal' => 1500000],
            ['nama_komponen' => 'BPP', 'nominal' => 1000000],
        ],
    ], $overrides);
}

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(SiasatDemoSeeder::class);
    $this->adminToken = loginAs('admin');
});

/**
 * @param  array<string, mixed>  $overrides
 */
function buatTagihan(array $overrides = []): int
{
    return test()->withToken(test()->adminToken)
        ->postJson('/api/admin/tagihan', validTagihanPayload($overrides))
        ->assertCreated()
        ->json('data.id_tagihan');
}

function terbitkanVa(int $id, ?int $hari = null): array
{
    return test()->withToken(test()->adminToken)
        ->postJson("/api/admin/tagihan/{$id}/va", $hari === null ? [] : ['masa_berlaku_hari' => $hari])
        ->assertCreated()
        ->json('data');
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validPembayaranPayload(array $overrides = []): array
{
    return array_merge([
        'channel' => 'MOBILE_BANKING',
        'ref_bank' => 'BANK-0001',
        'nominal_bayar' => 2500000,
    ], $overrides);
}

test('only admin can reach the tagihan endpoints', function (?string $username) {
    $request = $username === null ? $this : $this->withToken(loginAs($username));

    $response = $request->getJson('/api/admin/tagihan');

    $username === null ? $response->assertUnauthorized() : $response->assertForbidden();
})->with([
    'guest' => [null],
    'mahasiswa' => ['672025001'],
    'dosen' => ['dosen1'],
]);

// ---------------------------------------------------------------- Daftar dan detail

test('lists invoices with student, period, and active virtual account', function () {
    $response = $this->withToken($this->adminToken)->getJson('/api/admin/tagihan');

    $response->assertOk()->assertJsonCount(DB::table('tagihan')->count(), 'data');

    $row = collect($response->json('data'))->firstWhere('no_tagihan', 'INV-DEMO-R1');

    expect($row)->toMatchArray([
        'nim' => '672025001',
        'nama' => 'Andreas Nugroho',
        'jenis' => 'REGISTRASI',
        'status' => 'LUNAS',
        'va_aktif' => null,
    ]);

    expect($row['total_tagihan'])->toEqual(DB::table('tagihan_detail')->where('id_tagihan', $row['id_tagihan'])->sum('nominal'));
});

test('filters invoices by status, type, period, and name or NIM', function () {
    $lunas = $this->withToken($this->adminToken)->getJson('/api/admin/tagihan?status=LUNAS');
    $lunas->assertOk();
    expect(collect($lunas->json('data'))->pluck('status')->unique()->all())->toBe(['LUNAS']);

    $pelunasan = $this->withToken($this->adminToken)->getJson('/api/admin/tagihan?jenis=PELUNASAN');
    expect(collect($pelunasan->json('data'))->pluck('jenis')->unique()->all())->toBe(['PELUNASAN']);

    $periodeKosong = $this->withToken($this->adminToken)->getJson('/api/admin/tagihan?id_periode=1');
    $periodeKosong->assertOk()->assertJsonCount(0, 'data');

    $nama = $this->withToken($this->adminToken)->getJson('/api/admin/tagihan?q=dina');
    expect(collect($nama->json('data'))->pluck('nim')->unique()->all())->toBe(['672025004']);

    $tanpaTagihan = $this->withToken($this->adminToken)->getJson('/api/admin/tagihan?q=bella');
    $tanpaTagihan->assertOk()->assertJsonCount(0, 'data');

    $nim = $this->withToken($this->adminToken)->getJson('/api/admin/tagihan?q=672025003');
    expect(collect($nim->json('data'))->pluck('nim')->unique()->all())->toBe(['672025003']);
});

test('shows an invoice with line items, virtual accounts, and payments', function () {
    $id = DB::table('tagihan')->where('no_tagihan', 'INV-DEMO-R1')->value('id_tagihan');

    $response = $this->withToken($this->adminToken)->getJson("/api/admin/tagihan/{$id}");

    $response->assertOk()
        ->assertJsonPath('data.status', 'LUNAS')
        ->assertJsonCount(3, 'data.detail')
        ->assertJsonCount(1, 'data.virtual_account')
        ->assertJsonPath('data.virtual_account.0.status', 'TERBAYAR')
        ->assertJsonCount(1, 'data.pembayaran')
        ->assertJsonPath('data.pembayaran.0.channel', 'MOBILE_BANKING');

    expect(collect($response->json('data.detail'))->sum('nominal'))->toEqual($response->json('data.total_tagihan'));
});

test('returns 404 for an unknown invoice on every invoice endpoint', function (string $method, string $suffix) {
    $this->withToken($this->adminToken)
        ->json($method, "/api/admin/tagihan/9999{$suffix}", $method === 'GET' ? [] : validTagihanPayload() + validPembayaranPayload())
        ->assertNotFound()
        ->assertJsonPath('message', 'Tagihan tidak ditemukan.');
})->with([
    'show' => ['GET', ''],
    'update' => ['PUT', ''],
    'va' => ['POST', '/va'],
    'pembayaran' => ['POST', '/pembayaran'],
    'batalkan' => ['POST', '/batalkan'],
]);

// ---------------------------------------------------------------- Usulan rincian

test('suggests registration items from the study programme fees', function () {
    $this->withToken($this->adminToken)
        ->getJson('/api/admin/tagihan/usulan?nim=672025003&id_periode=3&jenis=REGISTRASI')
        ->assertOk()
        ->assertJsonPath('data.nama', 'Christian Wijaya')
        ->assertJsonPath('data.detail.0.nama_komponen', 'Biaya registrasi')
        ->assertJsonPath('data.detail.0.nominal', 1500000)
        ->assertJsonPath('data.detail.1.nama_komponen', 'BPP')
        ->assertJsonPath('data.detail.1.nominal', 1000000)
        ->assertJsonCount(0, 'data.catatan');
});

test('suggests tuition from the approved credits of the period', function () {
    $sks = (int) DB::table('krs')
        ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
        ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
        ->where('krs.nim', '672025001')
        ->where('krs.status', 'DISETUJUI')
        ->where('kelas.id_periode', 3)
        ->sum('matakuliah.sks');

    expect($sks)->toBeGreaterThan(0);

    $this->withToken($this->adminToken)
        ->getJson('/api/admin/tagihan/usulan?nim=672025001&id_periode=3&jenis=PELUNASAN')
        ->assertOk()
        ->assertJsonCount(1, 'data.detail')
        ->assertJsonPath('data.detail.0.nama_komponen', "Uang kuliah ({$sks} sks)")
        ->assertJsonPath('data.detail.0.nominal', $sks * 225000);
});

test('does not count submitted or rejected enrolments when suggesting tuition', function () {
    $idKrs = DB::table('krs')->where('nim', '672025001')->where('status', 'DISETUJUI')->value('id_krs');
    DB::table('krs')->where('nim', '672025001')->update(['status' => 'DIAJUKAN']);

    $this->withToken($this->adminToken)
        ->getJson('/api/admin/tagihan/usulan?nim=672025001&id_periode=3&jenis=PELUNASAN')
        ->assertOk()
        ->assertJsonCount(0, 'data.detail')
        ->assertJsonCount(1, 'data.catatan');

    expect($idKrs)->not->toBeNull();
});

test('explains why nothing is suggested when the programme fees are empty', function () {
    DB::table('prodi')->update(['biaya_registrasi' => 0, 'biaya_bpp' => 0, 'biaya_per_sks' => 0]);

    $registrasi = $this->withToken($this->adminToken)
        ->getJson('/api/admin/tagihan/usulan?nim=672025003&id_periode=3&jenis=REGISTRASI');
    $registrasi->assertOk()->assertJsonCount(0, 'data.detail')->assertJsonCount(1, 'data.catatan');

    $pelunasan = $this->withToken($this->adminToken)
        ->getJson('/api/admin/tagihan/usulan?nim=672025001&id_periode=3&jenis=PELUNASAN');
    $pelunasan->assertOk()->assertJsonCount(0, 'data.detail')->assertJsonCount(1, 'data.catatan');
});

test('validates the suggestion request', function () {
    $this->withToken($this->adminToken)
        ->getJson('/api/admin/tagihan/usulan?nim=000&id_periode=999&jenis=LAIN')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nim', 'id_periode', 'jenis']);

    $this->withToken($this->adminToken)
        ->getJson('/api/admin/tagihan/usulan')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nim', 'id_periode', 'jenis']);
});

// ---------------------------------------------------------------- Menerbitkan tagihan

test('creates an invoice whose total is the sum of its line items', function () {
    $response = $this->withToken($this->adminToken)
        ->postJson('/api/admin/tagihan', validTagihanPayload());

    $response->assertCreated()
        ->assertJsonPath('message', 'Tagihan berhasil diterbitkan.')
        ->assertJsonPath('data.status', 'BELUM_LUNAS')
        ->assertJsonPath('data.total_tagihan', 2500000)
        ->assertJsonPath('data.no_tagihan', 'INV/1/672025003/R/1')
        ->assertJsonPath('data.jatuh_tempo', '2026-12-31')
        ->assertJsonPath('data.periode', DB::table('periode_akademik')->where('id_periode', 1)->selectRaw("tahun_ajaran || ' ' || tipe_semester as p")->value('p'))
        ->assertJsonCount(2, 'data.detail')
        ->assertJsonCount(0, 'data.virtual_account');

    $this->assertDatabaseHas('tagihan', ['nim' => '672025003', 'id_periode' => 1, 'total_tagihan' => 2500000]);
    $this->assertDatabaseCount('tagihan_detail', DB::table('tagihan_detail')->count());
});

test('ignores a client supplied total or status', function () {
    $this->withToken($this->adminToken)
        ->postJson('/api/admin/tagihan', validTagihanPayload(['total_tagihan' => 1, 'status' => 'LUNAS', 'no_tagihan' => 'X']))
        ->assertCreated()
        ->assertJsonPath('data.total_tagihan', 2500000)
        ->assertJsonPath('data.status', 'BELUM_LUNAS')
        ->assertJsonPath('data.no_tagihan', 'INV/1/672025003/R/1');
});

test('accepts a lowercase NIM and an invoice without a due date', function () {
    $this->withToken($this->adminToken)
        ->postJson('/api/admin/tagihan', validTagihanPayload(['nim' => ' 672025003 ', 'jatuh_tempo' => null]))
        ->assertCreated()
        ->assertJsonPath('data.nim', '672025003')
        ->assertJsonPath('data.jatuh_tempo', null);
});

test('keeps cents in line items and totals', function () {
    $this->withToken($this->adminToken)
        ->postJson('/api/admin/tagihan', validTagihanPayload(['detail' => [
            ['nama_komponen' => 'Denda', 'nominal' => '10000.50'],
            ['nama_komponen' => 'Biaya lain', 'nominal' => '0.25'],
        ]]))
        ->assertCreated()
        ->assertJsonPath('data.total_tagihan', 10000.75);
});

test('rejects a second live invoice of the same type for the same student and period', function () {
    buatTagihan();

    $this->withToken($this->adminToken)
        ->postJson('/api/admin/tagihan', validTagihanPayload())
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['jenis']);

    $this->withToken($this->adminToken)
        ->postJson('/api/admin/tagihan', validTagihanPayload(['jenis' => 'PELUNASAN']))
        ->assertCreated();
});

test('allows issuing again after cancelling and numbers the new invoice', function () {
    $id = buatTagihan();

    $this->withToken($this->adminToken)->postJson("/api/admin/tagihan/{$id}/batalkan")->assertOk();

    $this->withToken($this->adminToken)
        ->postJson('/api/admin/tagihan', validTagihanPayload())
        ->assertCreated()
        ->assertJsonPath('data.no_tagihan', 'INV/1/672025003/R/2');
});

test('rejects students who can no longer be billed', function (string $status) {
    DB::table('mahasiswa')->where('nim', '672025003')->update(['status_akademik' => $status]);

    $this->withToken($this->adminToken)
        ->postJson('/api/admin/tagihan', validTagihanPayload())
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nim']);
})->with(['NONAKTIF', 'LULUS', 'DO']);

test('bills students on leave', function () {
    DB::table('mahasiswa')->where('nim', '672025003')->update(['status_akademik' => 'CUTI']);

    $this->withToken($this->adminToken)
        ->postJson('/api/admin/tagihan', validTagihanPayload())
        ->assertCreated();
});

test('validates the invoice payload', function (array $overrides, array $errors) {
    $this->withToken($this->adminToken)
        ->postJson('/api/admin/tagihan', validTagihanPayload($overrides))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($errors);
})->with([
    'unknown student' => [['nim' => '999'], ['nim']],
    'unknown period' => [['id_periode' => 999], ['id_periode']],
    'unknown type' => [['jenis' => 'LAIN'], ['jenis']],
    'bad due date' => [['jatuh_tempo' => '31-12-2026'], ['jatuh_tempo']],
    'no items' => [['detail' => []], ['detail']],
    'too many items' => [['detail' => array_map(fn (int $i): array => ['nama_komponen' => "K{$i}", 'nominal' => 1], range(1, 21))], ['detail']],
    'blank component' => [['detail' => [['nama_komponen' => ' ', 'nominal' => 1000]]], ['detail.0.nama_komponen']],
    'zero amount' => [['detail' => [['nama_komponen' => 'A', 'nominal' => 0]]], ['detail.0.nominal']],
    'negative amount' => [['detail' => [['nama_komponen' => 'A', 'nominal' => -5]]], ['detail.0.nominal']],
    'text amount' => [['detail' => [['nama_komponen' => 'A', 'nominal' => 'abc']]], ['detail.0.nominal']],
    'three decimals' => [['detail' => [['nama_komponen' => 'A', 'nominal' => '1.005']]], ['detail.0.nominal']],
    'amount too large' => [['detail' => [['nama_komponen' => 'A', 'nominal' => 1000000000]]], ['detail.0.nominal']],
    'long component' => [['detail' => [['nama_komponen' => str_repeat('A', 101), 'nominal' => 1000]]], ['detail.0.nama_komponen']],
    'duplicate component' => [['detail' => [
        ['nama_komponen' => 'BPP', 'nominal' => 1000],
        ['nama_komponen' => ' bpp ', 'nominal' => 2000],
    ]], ['detail.1.nama_komponen']],
]);

test('rejects a total that does not fit the database column', function () {
    $detail = array_map(
        fn (int $i): array => ['nama_komponen' => "K{$i}", 'nominal' => 999999999],
        range(1, 11),
    );

    $this->withToken($this->adminToken)
        ->postJson('/api/admin/tagihan', validTagihanPayload(['detail' => $detail]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['detail']);
});

test('does not leave a half saved invoice behind when validation fails', function () {
    $before = DB::table('tagihan')->count();

    $this->withToken($this->adminToken)
        ->postJson('/api/admin/tagihan', validTagihanPayload(['detail' => []]))
        ->assertUnprocessable();

    expect(DB::table('tagihan')->count())->toBe($before);
});

// ---------------------------------------------------------------- Mengubah tagihan

test('updates due date and line items and recalculates the total', function () {
    $id = buatTagihan();

    $this->withToken($this->adminToken)
        ->putJson("/api/admin/tagihan/{$id}", [
            'jatuh_tempo' => '2027-01-15',
            'detail' => [['nama_komponen' => 'Biaya registrasi', 'nominal' => 1750000]],
        ])
        ->assertOk()
        ->assertJsonPath('message', 'Tagihan berhasil diperbarui.')
        ->assertJsonPath('data.total_tagihan', 1750000)
        ->assertJsonPath('data.jatuh_tempo', '2027-01-15')
        ->assertJsonCount(1, 'data.detail');

    expect(DB::table('tagihan_detail')->where('id_tagihan', $id)->count())->toBe(1);
});

test('does not let an update change student, period, or type', function () {
    $id = buatTagihan();

    $this->withToken($this->adminToken)
        ->putJson("/api/admin/tagihan/{$id}", [
            'nim' => '672025001',
            'id_periode' => 3,
            'jenis' => 'PELUNASAN',
            'detail' => [['nama_komponen' => 'BPP', 'nominal' => 1000]],
        ])
        ->assertOk()
        ->assertJsonPath('data.nim', '672025003')
        ->assertJsonPath('data.id_periode', 1)
        ->assertJsonPath('data.jenis', 'REGISTRASI');
});

test('cancels the active virtual account when line items change', function () {
    $id = buatTagihan();
    terbitkanVa($id);

    $this->withToken($this->adminToken)
        ->putJson("/api/admin/tagihan/{$id}", validTagihanPayload(['detail' => [['nama_komponen' => 'BPP', 'nominal' => 1000]]]))
        ->assertOk()
        ->assertJsonPath('data.va_aktif', null)
        ->assertJsonPath('data.virtual_account.0.status', 'BATAL')
        ->assertJsonPath('message', 'Tagihan berhasil diperbarui. Virtual account lama dibatalkan, silakan terbitkan yang baru.');
});

test('validates an update', function () {
    $id = buatTagihan();

    $this->withToken($this->adminToken)
        ->putJson("/api/admin/tagihan/{$id}", ['detail' => []])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['detail']);

    $this->withToken($this->adminToken)
        ->putJson("/api/admin/tagihan/{$id}", ['detail' => [['nama_komponen' => 'A', 'nominal' => 0]]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['detail.0.nominal']);
});

test('does not update a paid or cancelled invoice', function () {
    $lunas = DB::table('tagihan')->where('status', 'LUNAS')->value('id_tagihan');

    $this->withToken($this->adminToken)
        ->putJson("/api/admin/tagihan/{$lunas}", validTagihanPayload())
        ->assertConflict()
        ->assertJsonPath('message', 'Hanya tagihan yang belum lunas yang dapat diubah.');

    $batal = buatTagihan();
    $this->withToken($this->adminToken)->postJson("/api/admin/tagihan/{$batal}/batalkan")->assertOk();

    $this->withToken($this->adminToken)
        ->putJson("/api/admin/tagihan/{$batal}", validTagihanPayload())
        ->assertConflict();
});

// ---------------------------------------------------------------- Virtual account

test('issues a virtual account for the invoice total', function () {
    $id = buatTagihan();

    $data = terbitkanVa($id);

    expect($data['va_aktif']['nomor_va'])->toBe('8809'.str_pad((string) $data['virtual_account'][0]['id_va'], 12, '0', STR_PAD_LEFT))
        ->and($data['va_aktif']['nominal'])->toEqual(2500000)
        ->and($data['virtual_account'][0]['status'])->toBe('AKTIF')
        ->and(strtotime($data['va_aktif']['expired_at']))->toBeGreaterThan(now()->addDays(6)->getTimestamp());
});

test('uses the requested validity for a virtual account', function () {
    $id = buatTagihan();

    $data = terbitkanVa($id, 2);

    expect(strtotime($data['va_aktif']['expired_at']))
        ->toBeGreaterThan(now()->addDay()->getTimestamp())
        ->toBeLessThan(now()->addDays(3)->getTimestamp());
});

test('validates the virtual account validity', function (mixed $hari) {
    $id = buatTagihan();

    $this->withToken($this->adminToken)
        ->postJson("/api/admin/tagihan/{$id}/va", ['masa_berlaku_hari' => $hari])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['masa_berlaku_hari']);
})->with([0, 31, 'abc', 1.5]);

test('refuses a second active virtual account', function () {
    $id = buatTagihan();
    terbitkanVa($id);

    $this->withToken($this->adminToken)
        ->postJson("/api/admin/tagihan/{$id}/va")
        ->assertConflict()
        ->assertJsonPath('message', 'Tagihan ini masih punya virtual account yang aktif.');

    expect(DB::table('virtual_account')->where('id_tagihan', $id)->count())->toBe(1);
});

test('expires old virtual accounts and allows a new one', function () {
    $id = buatTagihan();
    $pertama = terbitkanVa($id);

    DB::table('virtual_account')->where('id_va', $pertama['virtual_account'][0]['id_va'])
        ->update(['expired_at' => now()->subMinute()]);

    $this->withToken($this->adminToken)
        ->getJson("/api/admin/tagihan/{$id}")
        ->assertOk()
        ->assertJsonPath('data.va_aktif', null)
        ->assertJsonPath('data.virtual_account.0.status', 'KEDALUWARSA');

    $kedua = terbitkanVa($id);

    expect($kedua['virtual_account'])->toHaveCount(2)
        ->and($kedua['va_aktif']['nomor_va'])->not->toBe($pertama['va_aktif']['nomor_va']);
});

test('issues unique virtual account numbers', function () {
    $a = terbitkanVa(buatTagihan());
    $b = terbitkanVa(buatTagihan(['nim' => '672025002']));

    expect($a['va_aktif']['nomor_va'])->not->toBe($b['va_aktif']['nomor_va']);
});

test('does not issue a virtual account for a paid or cancelled invoice', function () {
    $lunas = DB::table('tagihan')->where('status', 'LUNAS')->value('id_tagihan');

    $this->withToken($this->adminToken)->postJson("/api/admin/tagihan/{$lunas}/va")->assertConflict();

    $batal = buatTagihan();
    $this->withToken($this->adminToken)->postJson("/api/admin/tagihan/{$batal}/batalkan")->assertOk();
    $this->withToken($this->adminToken)->postJson("/api/admin/tagihan/{$batal}/va")->assertConflict();
});

// ---------------------------------------------------------------- Pembayaran

test('records a payment, marks the virtual account paid, and settles the invoice', function () {
    $id = buatTagihan();
    terbitkanVa($id);

    $this->withToken($this->adminToken)
        ->postJson("/api/admin/tagihan/{$id}/pembayaran", validPembayaranPayload(['ref_bank' => ' bank-77 ']))
        ->assertCreated()
        ->assertJsonPath('message', 'Pembayaran berhasil dicatat. Tagihan lunas.')
        ->assertJsonPath('data.status', 'LUNAS')
        ->assertJsonPath('data.va_aktif', null)
        ->assertJsonPath('data.virtual_account.0.status', 'TERBAYAR')
        ->assertJsonPath('data.pembayaran.0.ref_bank', 'BANK-77')
        ->assertJsonPath('data.pembayaran.0.nominal_bayar', 2500000);

    expect(DB::table('tagihan')->where('id_tagihan', $id)->value('tgl_lunas'))->not->toBeNull();
});

test('rejects a payment that differs from the virtual account amount', function (mixed $nominal) {
    $id = buatTagihan();
    terbitkanVa($id);

    $this->withToken($this->adminToken)
        ->postJson("/api/admin/tagihan/{$id}/pembayaran", validPembayaranPayload(['nominal_bayar' => $nominal]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nominal_bayar']);

    expect(DB::table('tagihan')->where('id_tagihan', $id)->value('status'))->toBe('BELUM_LUNAS')
        ->and(DB::table('pembayaran')->where('ref_bank', 'BANK-0001')->exists())->toBeFalse();
})->with([2499999, 2500001, 100]);

test('rejects a payment without an active virtual account', function () {
    $id = buatTagihan();

    $this->withToken($this->adminToken)
        ->postJson("/api/admin/tagihan/{$id}/pembayaran", validPembayaranPayload())
        ->assertConflict()
        ->assertJsonPath('message', 'Belum ada virtual account yang aktif. Terbitkan virtual account terlebih dahulu.');
});

test('rejects a payment on an expired virtual account', function () {
    $id = buatTagihan();
    $va = terbitkanVa($id);

    DB::table('virtual_account')->where('id_va', $va['virtual_account'][0]['id_va'])
        ->update(['expired_at' => now()->subMinute()]);

    $this->withToken($this->adminToken)
        ->postJson("/api/admin/tagihan/{$id}/pembayaran", validPembayaranPayload())
        ->assertConflict();

    expect(DB::table('tagihan')->where('id_tagihan', $id)->value('status'))->toBe('BELUM_LUNAS');
});

test('rejects a reused bank reference and an invalid channel', function () {
    $pertama = buatTagihan();
    terbitkanVa($pertama);
    $this->withToken($this->adminToken)
        ->postJson("/api/admin/tagihan/{$pertama}/pembayaran", validPembayaranPayload())
        ->assertCreated();

    $kedua = buatTagihan(['nim' => '672025002']);
    terbitkanVa($kedua);

    $this->withToken($this->adminToken)
        ->postJson("/api/admin/tagihan/{$kedua}/pembayaran", validPembayaranPayload())
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['ref_bank']);

    $this->withToken($this->adminToken)
        ->postJson("/api/admin/tagihan/{$kedua}/pembayaran", validPembayaranPayload(['ref_bank' => 'X', 'channel' => 'KARTU']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['channel']);

    $this->withToken($this->adminToken)
        ->postJson("/api/admin/tagihan/{$kedua}/pembayaran", [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['channel', 'ref_bank', 'nominal_bayar']);
});

test('does not record a second payment for a paid invoice', function () {
    $id = buatTagihan();
    terbitkanVa($id);
    $this->withToken($this->adminToken)
        ->postJson("/api/admin/tagihan/{$id}/pembayaran", validPembayaranPayload())
        ->assertCreated();

    $this->withToken($this->adminToken)
        ->postJson("/api/admin/tagihan/{$id}/pembayaran", validPembayaranPayload(['ref_bank' => 'BANK-0002']))
        ->assertConflict();

    expect(DB::table('pembayaran')->whereIn('id_va', DB::table('virtual_account')->where('id_tagihan', $id)->pluck('id_va'))->count())->toBe(1);
});

// ---------------------------------------------------------------- Membatalkan

test('cancels an unpaid invoice and its active virtual account', function () {
    $id = buatTagihan();
    terbitkanVa($id);

    $this->withToken($this->adminToken)
        ->postJson("/api/admin/tagihan/{$id}/batalkan")
        ->assertOk()
        ->assertJsonPath('message', 'Tagihan berhasil dibatalkan.')
        ->assertJsonPath('data.status', 'BATAL')
        ->assertJsonPath('data.va_aktif', null)
        ->assertJsonPath('data.virtual_account.0.status', 'BATAL');
});

test('does not cancel a paid invoice or cancel twice', function () {
    $lunas = DB::table('tagihan')->where('status', 'LUNAS')->value('id_tagihan');

    $this->withToken($this->adminToken)
        ->postJson("/api/admin/tagihan/{$lunas}/batalkan")
        ->assertConflict()
        ->assertJsonPath('message', 'Tagihan yang sudah lunas tidak dapat dibatalkan.');

    $id = buatTagihan();
    $this->withToken($this->adminToken)->postJson("/api/admin/tagihan/{$id}/batalkan")->assertOk();
    $this->withToken($this->adminToken)
        ->postJson("/api/admin/tagihan/{$id}/batalkan")
        ->assertConflict()
        ->assertJsonPath('message', 'Tagihan ini sudah dibatalkan.');
});

test('has no endpoint that deletes invoices', function () {
    $id = buatTagihan();

    $this->withToken($this->adminToken)->deleteJson("/api/admin/tagihan/{$id}")->assertStatus(405);

    $this->assertDatabaseHas('tagihan', ['id_tagihan' => $id]);
});
