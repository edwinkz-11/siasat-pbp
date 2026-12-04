<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validKeaktifanPayload(array $overrides = []): array
{
    return array_merge([
        'nim' => '672025002',
        'id_kategori' => DB::table('kategori_keaktifan')->where('nama_kategori', 'KETERAMPILAN BERSIFAT KEMANUSIAAN')->value('id_kategori'),
        'nama_kegiatan' => 'Ketua Himpunan Mahasiswa',
        'tanggal_kegiatan' => now()->subDays(10)->toDateString(),
        'poin' => 25,
        'keterangan' => 'Periode kepengurusan 2026',
    ], $overrides);
}

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(SiasatDemoSeeder::class);
    $this->adminToken = loginAs('admin');
});

test('only admin can reach the keaktifan and administrasi endpoints', function (string $endpoint, ?string $username) {
    $request = $username === null ? $this : $this->withToken(loginAs($username));

    $response = $request->getJson($endpoint);

    $username === null ? $response->assertUnauthorized() : $response->assertForbidden();
})->with([
    'kategori' => ['/api/admin/kategori-keaktifan'],
    'keaktifan' => ['/api/admin/keaktifan'],
    'administrasi' => ['/api/admin/administrasi'],
    'administrasi detail' => ['/api/admin/administrasi/672025001'],
])->with([
    'guest' => [null],
    'mahasiswa' => ['672025001'],
    'dosen' => ['dosen1'],
]);

// ---------------------------------------------------------------- Kategori

test('lists categories with the number of activities', function () {
    $response = $this->withToken($this->adminToken)->getJson('/api/admin/kategori-keaktifan');

    $response->assertOk()->assertJsonCount(5, 'data');

    $byName = collect($response->json('data'))->keyBy('nama_kategori');

    expect($byName['KETERAMPILAN PROFESIONAL']['jumlah_kegiatan'])->toBe(1)
        ->and($byName['KETERAMPILAN PENUNJANG']['jumlah_kegiatan'])->toBe(0);
});

test('creates a category and trims its name', function () {
    $this->withToken($this->adminToken)
        ->postJson('/api/admin/kategori-keaktifan', ['nama_kategori' => '  Olahraga  '])
        ->assertCreated()
        ->assertJsonPath('data.nama_kategori', 'Olahraga')
        ->assertJsonPath('data.jumlah_kegiatan', 0);
});

test('rejects a duplicate category name regardless of letter case', function () {
    $this->withToken($this->adminToken)
        ->postJson('/api/admin/kategori-keaktifan', ['nama_kategori' => 'keterampilan penunjang'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nama_kategori']);
});

test('validates the category name', function (mixed $nama) {
    $this->withToken($this->adminToken)
        ->postJson('/api/admin/kategori-keaktifan', ['nama_kategori' => $nama])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nama_kategori']);
})->with([null, '', '   ', 51 => str_repeat('A', 51)]);

test('renames a category and allows keeping its own name', function () {
    $id = DB::table('kategori_keaktifan')->where('nama_kategori', 'KETERAMPILAN PENUNJANG')->value('id_kategori');

    $this->withToken($this->adminToken)
        ->putJson("/api/admin/kategori-keaktifan/{$id}", ['nama_kategori' => 'keterampilan penunjang'])
        ->assertOk()
        ->assertJsonPath('data.nama_kategori', 'keterampilan penunjang');

    $this->withToken($this->adminToken)
        ->putJson("/api/admin/kategori-keaktifan/{$id}", ['nama_kategori' => 'KETERAMPILAN PROFESIONAL'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nama_kategori']);
});

test('deletes an unused category but not a used one', function () {
    $unused = DB::table('kategori_keaktifan')->where('nama_kategori', 'KETERAMPILAN PENUNJANG')->value('id_kategori');
    $used = DB::table('kategori_keaktifan')->where('nama_kategori', 'KETERAMPILAN PROFESIONAL')->value('id_kategori');

    $this->withToken($this->adminToken)->deleteJson("/api/admin/kategori-keaktifan/{$unused}")->assertOk();
    $this->assertDatabaseMissing('kategori_keaktifan', ['id_kategori' => $unused]);

    $this->withToken($this->adminToken)
        ->deleteJson("/api/admin/kategori-keaktifan/{$used}")
        ->assertConflict();
    $this->assertDatabaseHas('kategori_keaktifan', ['id_kategori' => $used]);
});

test('returns 404 for an unknown category', function (string $method) {
    $this->withToken($this->adminToken)
        ->json($method, '/api/admin/kategori-keaktifan/9999', ['nama_kategori' => 'X'])
        ->assertNotFound();
})->with(['PUT', 'DELETE']);

// ---------------------------------------------------------------- Keaktifan

test('lists activities newest first with the point total', function () {
    $response = $this->withToken($this->adminToken)->getJson('/api/admin/keaktifan');

    $response->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('meta.total_poin', 45)
        ->assertJsonPath('data.0.nama_kegiatan', 'Bakti sosial desa binaan')
        ->assertJsonPath('data.0.nama', 'Andreas Nugroho');

    $dates = collect($response->json('data'))->pluck('tanggal_kegiatan')->all();
    $sorted = $dates;
    rsort($sorted);

    expect($dates)->toBe($sorted);
});

test('filters activities by category and by student', function () {
    $kemanusiaan = DB::table('kategori_keaktifan')->where('nama_kategori', 'KETERAMPILAN BERSIFAT KEMANUSIAAN')->value('id_kategori');

    $this->withToken($this->adminToken)
        ->getJson("/api/admin/keaktifan?id_kategori={$kemanusiaan}")
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total_poin', 35);

    $this->withToken($this->adminToken)->getJson('/api/admin/keaktifan?q=andreas')->assertOk()->assertJsonCount(3, 'data');
    $this->withToken($this->adminToken)->getJson('/api/admin/keaktifan?q=672025002')->assertOk()->assertJsonCount(0, 'data');
});

test('records an activity for a student', function () {
    $this->withToken($this->adminToken)
        ->postJson('/api/admin/keaktifan', validKeaktifanPayload(['nim' => ' 672025002 ']))
        ->assertCreated()
        ->assertJsonPath('data.nim', '672025002')
        ->assertJsonPath('data.nama', 'Bella Kristiani')
        ->assertJsonPath('data.nama_kategori', 'KETERAMPILAN BERSIFAT KEMANUSIAAN')
        ->assertJsonPath('data.poin', 25);

    $this->assertDatabaseHas('keaktifan_mahasiswa', ['nim' => '672025002', 'nama_kegiatan' => 'Ketua Himpunan Mahasiswa']);
});

test('accepts an activity without a note and one dated today', function () {
    $this->withToken($this->adminToken)
        ->postJson('/api/admin/keaktifan', validKeaktifanPayload(['keterangan' => null, 'tanggal_kegiatan' => now()->toDateString()]))
        ->assertCreated()
        ->assertJsonPath('data.keterangan', null);
});

test('validates the activity payload', function (array $overrides, array $errors) {
    $this->withToken($this->adminToken)
        ->postJson('/api/admin/keaktifan', validKeaktifanPayload($overrides))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($errors);
})->with([
    'unknown student' => [['nim' => '999'], ['nim']],
    'unknown category' => [['id_kategori' => 9999], ['id_kategori']],
    'blank name' => [['nama_kegiatan' => '  '], ['nama_kegiatan']],
    'long name' => [['nama_kegiatan' => str_repeat('A', 151)], ['nama_kegiatan']],
    'bad date' => [['tanggal_kegiatan' => '10-01-2026'], ['tanggal_kegiatan']],
    'future date' => [['tanggal_kegiatan' => '2999-01-01'], ['tanggal_kegiatan']],
    'zero points' => [['poin' => 0], ['poin']],
    'negative points' => [['poin' => -5], ['poin']],
    'too many points' => [['poin' => 101], ['poin']],
    'fractional points' => [['poin' => 2.5], ['poin']],
    'text points' => [['poin' => 'banyak'], ['poin']],
    'long note' => [['keterangan' => str_repeat('A', 256)], ['keterangan']],
]);

test('updates an activity but keeps the student', function () {
    $id = DB::table('keaktifan_mahasiswa')->where('nama_kegiatan', 'Seminar Keamanan Siber')->value('id_keaktifan');

    $this->withToken($this->adminToken)
        ->putJson("/api/admin/keaktifan/{$id}", validKeaktifanPayload(['nim' => '672025002', 'poin' => 40, 'nama_kegiatan' => 'Seminar Nasional']))
        ->assertOk()
        ->assertJsonPath('data.nim', '672025001')
        ->assertJsonPath('data.poin', 40)
        ->assertJsonPath('data.nama_kegiatan', 'Seminar Nasional');
});

test('validates an activity update', function () {
    $id = DB::table('keaktifan_mahasiswa')->value('id_keaktifan');

    $this->withToken($this->adminToken)
        ->putJson("/api/admin/keaktifan/{$id}", validKeaktifanPayload(['poin' => 0]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['poin']);
});

test('deletes an activity', function () {
    $id = DB::table('keaktifan_mahasiswa')->value('id_keaktifan');

    $this->withToken($this->adminToken)->deleteJson("/api/admin/keaktifan/{$id}")->assertOk();

    $this->assertDatabaseMissing('keaktifan_mahasiswa', ['id_keaktifan' => $id]);
});

test('returns 404 for an unknown activity', function (string $method) {
    $this->withToken($this->adminToken)
        ->json($method, '/api/admin/keaktifan/9999', validKeaktifanPayload())
        ->assertNotFound();
})->with(['PUT', 'DELETE']);

test('a student with activities still cannot be deleted', function () {
    $this->withToken($this->adminToken)->deleteJson('/api/admin/mahasiswa/672025001')->assertConflict();
});

// ---------------------------------------------------------------- Data administrasi

test('lists one administration row per student for the active period', function () {
    $response = $this->withToken($this->adminToken)->getJson('/api/admin/administrasi');

    $response->assertOk()
        ->assertJsonCount(4, 'data')
        ->assertJsonPath('meta.periode_aktif', '2026/2027 GANJIL');

    $andreas = collect($response->json('data'))->firstWhere('nim', '672025001');
    $sks = (int) DB::table('krs')
        ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
        ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
        ->where('krs.nim', '672025001')->where('krs.status', 'DISETUJUI')
        ->where('kelas.id_periode', 3)
        ->sum('matakuliah.sks');

    expect($andreas)->toMatchArray([
        'nama' => 'Andreas Nugroho',
        'status_akademik' => 'AKTIF',
        'status_registrasi' => 'SELESAI',
        'sks_disetujui' => $sks,
        'jumlah_kegiatan' => 3,
        'total_poin' => 45,
        'tagihan_belum_lunas' => 1,
    ])->and($sks)->toBeGreaterThan(0);

    $bella = collect($response->json('data'))->firstWhere('nim', '672025002');

    expect($bella)->toMatchArray([
        'status_registrasi' => null,
        'sks_disetujui' => 0,
        'total_poin' => 0,
        'tagihan_belum_lunas' => 0,
        'total_belum_dibayar' => 0,
    ]);
});

test('sums only unpaid invoices into the outstanding amount', function () {
    $dina = collect($this->withToken($this->adminToken)->getJson('/api/admin/administrasi')->json('data'))
        ->firstWhere('nim', '672025004');

    $expected = DB::table('tagihan')->where('nim', '672025004')->where('status', 'BELUM_LUNAS')->sum('total_tagihan');

    expect($dina['total_belum_dibayar'])->toEqual($expected)->and($expected)->toBeGreaterThan(0);

    DB::table('tagihan')->where('nim', '672025004')->update(['status' => 'BATAL']);

    $after = collect($this->withToken($this->adminToken)->getJson('/api/admin/administrasi')->json('data'))
        ->firstWhere('nim', '672025004');

    expect($after['total_belum_dibayar'])->toEqual(0)->and($after['tagihan_belum_lunas'])->toBe(0);
});

test('shows empty period figures when no period is active', function () {
    DB::table('periode_akademik')->update(['is_aktif' => false]);

    $response = $this->withToken($this->adminToken)->getJson('/api/admin/administrasi');

    $response->assertOk()->assertJsonPath('meta.periode_aktif', null);

    $andreas = collect($response->json('data'))->firstWhere('nim', '672025001');

    expect($andreas['status_registrasi'])->toBeNull()->and($andreas['sks_disetujui'])->toBe(0);
});

test('filters administration rows by status, programme, and name or NIM', function () {
    DB::table('mahasiswa')->where('nim', '672025002')->update(['status_akademik' => 'CUTI']);

    $this->withToken($this->adminToken)->getJson('/api/admin/administrasi?status_akademik=CUTI')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.nim', '672025002');

    $this->withToken($this->adminToken)->getJson('/api/admin/administrasi?q=dina')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.nim', '672025004');

    $this->withToken($this->adminToken)->getJson('/api/admin/administrasi?q=672025003')
        ->assertOk()->assertJsonCount(1, 'data');

    $prodi = DB::table('mahasiswa')->where('nim', '672025001')->value('id_prodi');

    $this->withToken($this->adminToken)->getJson("/api/admin/administrasi?id_prodi={$prodi}")
        ->assertOk()->assertJsonCount(4, 'data');

    $this->withToken($this->adminToken)->getJson('/api/admin/administrasi?id_prodi=9999')
        ->assertOk()->assertJsonCount(0, 'data');
});

test('shows the full administration record of one student', function () {
    $response = $this->withToken($this->adminToken)->getJson('/api/admin/administrasi/672025001');

    $response->assertOk()
        ->assertJsonPath('data.nama', 'Andreas Nugroho')
        ->assertJsonPath('data.email', '672025001@student.siasat.test')
        ->assertJsonPath('data.total_poin', 45)
        ->assertJsonCount(DB::table('registrasi_ulang')->where('nim', '672025001')->count(), 'data.registrasi')
        ->assertJsonPath('data.registrasi.0.periode', '2026/2027 GANJIL')
        ->assertJsonPath('data.registrasi.0.status', 'SELESAI')
        ->assertJsonCount(DB::table('krs')->where('nim', '672025001')->count(), 'data.krs')
        ->assertJsonCount(2, 'data.tagihan')
        ->assertJsonCount(3, 'data.keaktifan');

    $belumLunas = DB::table('tagihan')->where('nim', '672025001')->where('status', 'BELUM_LUNAS')->sum('total_tagihan');

    expect($response->json('data.total_belum_dibayar'))->toEqual($belumLunas);
});

test('shows an empty record for a student without activity and 404 for an unknown NIM', function () {
    $this->withToken($this->adminToken)->getJson('/api/admin/administrasi/672025002')
        ->assertOk()
        ->assertJsonCount(0, 'data.tagihan')
        ->assertJsonCount(0, 'data.keaktifan')
        ->assertJsonPath('data.total_poin', 0);

    $this->withToken($this->adminToken)->getJson('/api/admin/administrasi/672025999')
        ->assertNotFound()
        ->assertJsonPath('message', 'Mahasiswa tidak ditemukan.');
});

test('administration is read only', function () {
    $this->withToken($this->adminToken)->postJson('/api/admin/administrasi', [])->assertStatus(405);
    $this->withToken($this->adminToken)->deleteJson('/api/admin/administrasi/672025001')->assertStatus(405);
});
