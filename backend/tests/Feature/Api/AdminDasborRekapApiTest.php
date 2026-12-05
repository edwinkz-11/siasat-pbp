<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(SiasatDemoSeeder::class);
    $this->actingAs(loginAs('admin'));
});

function periodeAktif(): int
{
    return (int) DB::table('periode_akademik')->where('is_aktif', true)->value('id_periode');
}

test('dashboard figures match the database', function (): void {
    $data = $this->getJson('/api/admin/dasbor')->assertOk()->json('data');
    $tagihan = DB::table('tagihan')->where('id_periode', periodeAktif());

    expect($data['jumlah']['mahasiswa'])->toBe(DB::table('mahasiswa')->count())
        ->and($data['jumlah']['dosen'])->toBe(DB::table('dosen')->count())
        ->and($data['jumlah']['kelas'])->toBe(DB::table('kelas')->where('id_periode', periodeAktif())->count())
        ->and($data['tagihan']['lunas']['jumlah'])->toBe((clone $tagihan)->where('status', 'LUNAS')->count())
        ->and((float) $data['tagihan']['belum_lunas']['nominal'])->toBe((float) (clone $tagihan)->where('status', 'BELUM_LUNAS')->sum('total_tagihan'))
        ->and($data['pembayaran_terbaru'])->not->toBeEmpty();
});

test('dashboard still works without an active period', function (): void {
    DB::table('periode_akademik')->update(['is_aktif' => false]);

    $this->getJson('/api/admin/dasbor')
        ->assertOk()
        ->assertJsonPath('data.periode', null)
        ->assertJsonPath('data.jumlah.kelas', 0)
        ->assertJsonPath('data.tagihan.lunas.jumlah', 0);
});

test('payment recap totals add up and cancelled invoices are left out', function (): void {
    $satu = DB::table('tagihan')->where('status', 'BELUM_LUNAS')->value('id_tagihan');
    DB::table('tagihan')->where('id_tagihan', $satu)->update(['status' => 'BATAL']);

    $json = $this->getJson('/api/admin/rekap/pembayaran')->assertOk()->json();
    $hidup = DB::table('tagihan')->where('status', '!=', 'BATAL');

    expect($json['data'])->toHaveCount((clone $hidup)->count())
        ->and((float) $json['meta']['total_tagihan'])->toBe((float) (clone $hidup)->sum('total_tagihan'))
        ->and($json['meta']['total_lunas'] + $json['meta']['total_belum_lunas'])->toEqual($json['meta']['total_tagihan']);

    $lunas = $this->getJson('/api/admin/rekap/pembayaran?status=LUNAS')->json('data');
    expect(array_unique(array_column($lunas, 'status')))->toBe(['LUNAS'])
        ->and($lunas[0]['waktu_bayar'])->not->toBeNull();
});

test('schedule recap lists each meeting of the chosen period in day and time order', function (): void {
    $data = $this->getJson('/api/admin/rekap/jadwal')->assertOk()->json('data');
    $jumlah = DB::table('jadwal_kelas')->join('kelas', 'kelas.id_kelas', '=', 'jadwal_kelas.id_kelas')
        ->where('kelas.id_periode', periodeAktif())->count();
    $urutan = array_map(fn (array $row): string => $row['hari'].$row['jam_mulai'], $data);
    $harapan = $urutan;
    sort($harapan);

    expect($data)->toHaveCount($jumlah)
        ->and($urutan)->toBe($harapan)
        ->and($data[0]['dosen'])->not->toBeEmpty();
});

test('recaps can be downloaded as pdf', function (string $url): void {
    $respons = $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');

    expect(substr($respons->getContent(), 0, 5))->toBe('%PDF-');
})->with(['/api/admin/rekap/pembayaran/pdf', '/api/admin/rekap/jadwal/pdf']);

test('unknown recap filters are rejected', function (string $url): void {
    $this->getJson($url)->assertUnprocessable();
})->with([
    '/api/admin/rekap/pembayaran?status=BATAL',
    '/api/admin/rekap/pembayaran?id_periode=999999',
    '/api/admin/rekap/pembayaran?id_periode=abc',
    '/api/admin/rekap/jadwal?id_periode=999999',
]);

test('dashboard and recaps are for admins only', function (string $url): void {
    $this->actingAs(loginAs('dosen1'))->getJson($url)->assertForbidden();
})->with(['/api/admin/dasbor', '/api/admin/rekap/pembayaran', '/api/admin/rekap/jadwal']);

test('pdf amounts keep cents instead of rounding them away', function (): void {
    $html = view('pdf.rekap-pembayaran-admin', [
        'dicetak' => 'x',
        'data' => [[
            'no_tagihan' => 'INV/1', 'nim' => '1', 'nama' => 'A', 'periode' => 'P', 'jenis' => 'REGISTRASI',
            'total_tagihan' => 1000.5, 'status' => 'LUNAS', 'waktu_bayar' => null,
        ]],
        'meta' => ['periode' => 'P', 'total_tagihan' => 1000.5, 'total_lunas' => 1000.5, 'total_belum_lunas' => 0],
    ])->render();

    expect($html)->toContain('Rp 1.000,50')->toContain('Rp 0')->not->toContain('Rp 1.001');
});

function buatTagihanRekap(float $total, array $overrides = []): void
{
    DB::table('tagihan')->insert($overrides + [
        'nim' => '672025002', 'id_periode' => periodeAktif(), 'no_tagihan' => uniqid('T'), 'jenis' => 'PELUNASAN',
        'total_tagihan' => $total, 'status' => 'BELUM_LUNAS', 'created_at' => now(),
    ]);
}

test('dashboard counts submissions per status', function (): void {
    foreach (['DIAJUKAN' => 1, 'DISETUJUI' => 2, 'DITOLAK' => 3] as $status => $jumlah) {
        for ($i = 0; $i < $jumlah; $i++) {
            DB::table('pengajuan_kkm')->insert([
                'nim' => '672025001', 'jenis_kegiatan' => 'X', 'kegiatan' => 'X', 'posisi' => 'X', 'nama_kegiatan' => 'X',
                'waktu_kegiatan' => 'X', 'kategori' => 'Universitas', 'file_bukti' => 'x', 'nama_file_bukti' => 'x',
                'status' => $status, 'created_at' => now(),
            ]);
        }
    }

    $this->getJson('/api/admin/dasbor')
        ->assertJsonPath('data.kkm', ['diajukan' => 1, 'disetujui' => 2, 'ditolak' => 3]);
});

test('payment recap keeps cents and honours the period and name filters', function (): void {
    DB::table('tagihan')->where('nim', '672025002')->delete();
    $lama = (int) DB::table('periode_akademik')->where('is_aktif', false)->value('id_periode');
    buatTagihanRekap(0.10);
    buatTagihanRekap(0.25, ['jenis' => 'REGISTRASI']);
    buatTagihanRekap(7, ['id_periode' => $lama]);

    $json = $this->getJson('/api/admin/rekap/pembayaran?q=672025002&id_periode='.periodeAktif())->assertOk()->json();

    expect($json['data'])->toHaveCount(2)
        ->and($json['meta']['total_tagihan'])->toBe(0.35);
});

test('a recap above 300 rows is refused before dompdf runs out of memory', function (): void {
    $kurang = 301 - DB::table('tagihan')->where('status', '!=', 'BATAL')->count();

    for ($i = 0; $i < $kurang; $i++) {
        buatTagihanRekap(1);
    }

    $this->getJson('/api/admin/rekap/pembayaran/pdf')
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Data terlalu banyak untuk satu PDF. Persempit filter (maksimal 300 baris).');
});
