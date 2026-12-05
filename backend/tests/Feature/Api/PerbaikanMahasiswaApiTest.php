<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(SiasatDemoSeeder::class);
});

function kelasBerjalan(string $kodeMk): int
{
    return (int) DB::table('kelas')
        ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'kelas.id_periode')
        ->where('periode_akademik.is_aktif', true)->where('kode_mk', $kodeMk)->orderBy('kode_kelas')->value('id_kelas');
}

function krsMilik(string $nim, string $kodeMk): int
{
    return (int) DB::table('krs')->where('nim', $nim)->where('id_kelas', kelasBerjalan($kodeMk))->value('id_krs');
}

function isianKkm(array $ganti = []): array
{
    $tree = config('kkm.tree');
    $jenis = array_key_first($tree);
    $kegiatan = array_key_first($tree[$jenis]);

    return array_merge([
        'jenis_kegiatan' => $jenis,
        'kegiatan' => $kegiatan,
        'posisi' => $tree[$jenis][$kegiatan][0],
        'nama_kegiatan' => 'Orientasi Mahasiswa 2026',
        'waktu_kegiatan' => 'Agustus 2026',
        'kategori' => config('kkm.levels')[0],
        'file_bukti' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'),
    ], $ganti);
}

function ajukanKkm(array $ganti = [], string $username = '672025001')
{
    return test()->actingAs(loginAs($username))
        ->post('/api/mahasiswa/keaktifan/pengajuan', isianKkm($ganti), ['Accept' => 'application/json']);
}

function setujuiKkm(int $id)
{
    return test()->actingAs(loginAs('admin'))
        ->postJson("/api/admin/pengajuan-kkm/{$id}/setujui", ['tanggal_kegiatan' => now()->subDay()->toDateString(), 'poin' => 50]);
}

test('A-05 KRS yang sudah punya presensi tidak dapat dihapus', function () {
    $krs = krsMilik('672025001', 'TC301');

    $this->actingAs(loginAs('672025001'))->deleteJson("/api/mahasiswa/kartu-studi/{$krs}")
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Matakuliah yang sudah memiliki presensi tidak dapat dihapus.');

    expect(DB::table('krs')->where('id_krs', $krs)->exists())->toBeTrue();

    $tanpa = krsMilik('672025001', 'TC302');
    $this->actingAs(loginAs('672025001'))->deleteJson("/api/mahasiswa/kartu-studi/{$tanpa}")->assertOk();
});

test('K-DUP pengajuan yang sama ditolak selama masih menunggu atau sudah disetujui', function () {
    ajukanKkm()->assertCreated();
    $berkas = count(Storage::disk('local')->allFiles('kkm-bukti'));

    ajukanKkm()->assertUnprocessable()->assertJsonValidationErrors('nama_kegiatan');
    ajukanKkm(['nama_kegiatan' => "  ORIENTASI   mahasiswa\u{200B} 2026 ", 'waktu_kegiatan' => 'agustus  2026'])
        ->assertUnprocessable();

    expect(DB::table('pengajuan_kkm')->count())->toBe(1)
        ->and(count(Storage::disk('local')->allFiles('kkm-bukti')))->toBe($berkas);

    DB::table('pengajuan_kkm')->update(['status' => 'DISETUJUI']);
    ajukanKkm()->assertUnprocessable();
});

test('K-DUP pengajuan yang berbeda, ditolak, atau milik orang lain tetap diterima', function () {
    ajukanKkm()->assertCreated();
    ajukanKkm(['nama_kegiatan' => 'Orientasi Mahasiswa 2025'])->assertCreated();
    ajukanKkm(['waktu_kegiatan' => 'September 2026'])->assertCreated();
    ajukanKkm(['kategori' => config('kkm.levels')[1]])->assertCreated();
    ajukanKkm([], '672025002')->assertCreated();

    DB::table('pengajuan_kkm')->update(['status' => 'DITOLAK']);
    ajukanKkm()->assertCreated();
});

test('K-DUP pengajuan kembar lama hanya bisa disetujui sekali', function () {
    $pertama = ajukanKkm()->assertCreated()->json('data.id_pengajuan');
    $baris = (array) DB::table('pengajuan_kkm')->where('id_pengajuan', $pertama)->first();
    unset($baris['id_pengajuan']);
    $kedua = DB::table('pengajuan_kkm')->insertGetId($baris, 'id_pengajuan');
    $awal = (int) DB::table('keaktifan_mahasiswa')->where('nim', '672025001')->sum('poin');

    setujuiKkm($pertama)->assertOk();
    setujuiKkm($kedua)->assertConflict()
        ->assertJsonPath('message', 'Pengajuan yang sama sudah disetujui. Tolak pengajuan ini.');

    expect((int) DB::table('keaktifan_mahasiswa')->where('nim', '672025001')->sum('poin'))->toBe($awal + 50)
        ->and(DB::table('pengajuan_kkm')->where('id_pengajuan', $kedua)->value('status'))->toBe('DIAJUKAN');

    $this->actingAs(loginAs('admin'))->postJson("/api/admin/pengajuan-kkm/{$kedua}/tolak", ['alasan' => 'Kembar'])->assertOk();
});

test('A-11 KRS yang belum disetujui tidak melihat peserta, presensi, atau berkas', function () {
    $kelas = kelasBerjalan('TC301');
    $file = (int) DB::table('file_kelas')->where('id_kelas', $kelas)->value('id_file');
    $jalur = ['peserta', 'presensi', "files/{$file}"]; // presensi sudah tertutup sejak awal, dijaga di sini

    foreach ($jalur as $akhir) {
        $this->actingAs(loginAs('672025003'))->getJson("/api/mahasiswa/kelas/{$kelas}/{$akhir}")->assertForbidden();
        $this->actingAs(loginAs('672025001'))->get("/api/mahasiswa/kelas/{$kelas}/{$akhir}")->assertOk();
    }
});

test('A-07 simulasi bayar ditolak bila dimatikan, tanpa mengubah tagihan', function () {
    $id = (int) DB::table('tagihan')->where('nim', '672025001')->where('status', 'BELUM_LUNAS')->value('id_tagihan');
    config(['services.simulasi_bayar.aktif' => false]);

    $this->actingAs(loginAs('672025001'))->postJson("/api/mahasiswa/tagihan/{$id}/simulasi-bayar")
        ->assertForbidden()->assertJsonPath('message', 'Simulasi pembayaran tidak tersedia di server ini.');

    expect(DB::table('tagihan')->where('id_tagihan', $id)->value('status'))->toBe('BELUM_LUNAS');
});

test('A-07 bawaan simulasi bayar mati di production dan hidup di lingkungan lain', function (string $env, ?string $paksa, bool $hasil) {
    $simpan = [$_ENV['APP_ENV'] ?? null, $_SERVER['APP_ENV'] ?? null];
    $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = $env;
    putenv("APP_ENV={$env}");

    if ($paksa !== null) {
        $_ENV['SIMULASI_BAYAR'] = $_SERVER['SIMULASI_BAYAR'] = $paksa;
    }

    $aktif = (require config_path('services.php'))['simulasi_bayar']['aktif'];

    [$_ENV['APP_ENV'], $_SERVER['APP_ENV']] = $simpan;
    putenv('APP_ENV='.$simpan[0]);
    unset($_ENV['SIMULASI_BAYAR'], $_SERVER['SIMULASI_BAYAR']);

    expect($aktif)->toBe($hasil);
})->with([
    ['production', null, false],
    ['local', null, true],
    ['testing', null, true],
    ['production', 'true', true],
    ['local', 'false', false],
]);

test('N-01 id_periode berbentuk larik dijawab 404, bukan 500', function (string $jalur) {
    foreach (['id_periode[]=1', 'id_periode[a]=1', 'id_periode[0][1]=1'] as $query) {
        $this->actingAs(loginAs('672025001'))->getJson("/api/mahasiswa/{$jalur}?{$query}")->assertNotFound();
    }
})->with(['hasil-studi', 'hasil-studi/pdf', 'jadwal', 'unduh-jadwal', 'unduh-jadwal/pdf', 'kartu-studi', 'kartu-studi/pdf']);

test('N-08 data administrasi menolak isian yang tidak masuk akal', function (string $field, string $nilai) {
    $this->actingAs(loginAs('672025001'))->putJson('/api/mahasiswa/data-administrasi', [$field => $nilai])
        ->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    ['tanggal_lahir', '1899-12-31'],
    ['tanggal_lahir', '1800-01-01'],
    ['no_hp', '0---------'],
    ['no_hp', '0812 34-5'],
    ['atas_nama_rekening', "Budi\u{200B}Santoso"],
    ['atas_nama_rekening', '12345'],
    ['tempat_lahir', '----'],
    ['tempat_lahir', "Sala\0tiga"],
]);

test('N-08 data administrasi yang wajar tetap diterima', function () {
    $this->actingAs(loginAs('672025001'))->putJson('/api/mahasiswa/data-administrasi', [
        'tanggal_lahir' => '1900-01-01',
        'tempat_lahir' => 'Salatiga',
        'no_hp' => '+62 812-0000-0001',
        'atas_nama_rekening' => "I Made D'Arta, S.Kom.",
    ])->assertOk();
    $this->actingAs(loginAs('672025001'))->putJson('/api/mahasiswa/data-administrasi', ['no_hp' => '08123456'])->assertOk();
});

test('N-09 karakter kendali di pesan presensi ditolak, baris baru diterima', function () {
    $kelas = kelasBerjalan('TC301');
    $pertemuan = (int) DB::table('pertemuan')->where('id_kelas', $kelas)->max('id_pertemuan');
    $url = "/api/mahasiswa/kelas/{$kelas}/pertemuan/{$pertemuan}/pesan";

    foreach (["a\0b", "a\x07b", "a\x1Bb"] as $salah) {
        $this->actingAs(loginAs('672025001'))->putJson($url, ['pesan' => $salah])
            ->assertUnprocessable()->assertJsonValidationErrors('pesan');
    }

    $this->actingAs(loginAs('672025001'))->putJson($url, ['pesan' => "baris 1\r\n\tbaris 2 \u{1F600}"])->assertOk();
});
