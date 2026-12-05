<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(SiasatDemoSeeder::class);
    $this->actingAs(loginAs('admin'));
});

/** Satu KRS disetujui di periode aktif tanpa nilai dan presensi, mahasiswanya punya dosen wali. */
function krsBisaDitarik(): object
{
    $krs = DB::table('krs')
        ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
        ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'kelas.id_periode')
        ->join('mahasiswa', 'mahasiswa.nim', '=', 'krs.nim')
        ->where('periode_akademik.is_aktif', true)
        ->where('krs.status', 'DISETUJUI')
        ->whereNotNull('mahasiswa.kode_dosen_pa')
        ->orderBy('krs.id_krs')
        ->first(['krs.id_krs', 'krs.id_kelas', 'krs.nim', 'kelas.id_periode', 'mahasiswa.kode_dosen_pa']);
    DB::table('nilai')->where('id_krs', $krs->id_krs)->delete();
    DB::table('presensi')->where('id_krs', $krs->id_krs)->delete();

    return $krs;
}

function urlTarik(object $krs): string
{
    return "/api/admin/pemantauan/{$krs->id_kelas}/krs/{$krs->id_krs}/tarik";
}

function statusKrs(object $krs): object
{
    return DB::table('krs')->where('id_krs', $krs->id_krs)->first();
}

function bisaDitarik($test, object $krs): bool
{
    return collect($test->getJson("/api/admin/pemantauan/{$krs->id_kelas}")->json('data.peserta'))
        ->firstWhere('id_krs', $krs->id_krs)['bisa_ditarik'];
}

function pertemuanUntuk(object $krs): int
{
    return DB::table('pertemuan')->insertGetId(
        ['id_kelas' => $krs->id_kelas, 'pertemuan_ke' => 31, 'tanggal' => now()->toDateString()], 'id_pertemuan',
    );
}

test('withdrawing an approval sends the course back to the advisor and is logged once', function (): void {
    $krs = krsBisaDitarik();
    DB::table('tagihan')->where('nim', $krs->nim)->where('jenis', 'PELUNASAN')->delete();
    DB::table('krs')->where('id_krs', $krs->id_krs)->update(['keterangan' => 'Catatan lama']);
    expect(bisaDitarik($this, $krs))->toBeTrue();
    $jumlah = DB::table('riwayat_admin')->count();

    $this->postJson(urlTarik($krs), ['alasan' => '  Salah klik dosen wali  '])
        ->assertOk()
        ->assertJsonPath('message', 'Persetujuan KRS ditarik. KRS menunggu keputusan dosen wali lagi.');

    $baris = statusKrs($krs);
    expect($baris->status)->toBe('DIAJUKAN')
        ->and($baris->disetujui_oleh)->toBeNull()
        ->and($baris->tgl_persetujuan)->toBeNull()
        ->and($baris->keterangan)->toBeNull()
        ->and(DB::table('riwayat_admin')->count())->toBe($jumlah + 1);

    $log = DB::table('riwayat_admin')->orderByDesc('id_riwayat')->first();
    expect($log->aksi)->toBe('krs.tarik')
        ->and($log->keterangan)->toContain($krs->nim)->toContain('Alasan: Salah klik dosen wali');
    expect($this->getJson('/api/admin/riwayat')->json('data.0.aksi'))->toBe('KRS: tarik persetujuan');

    // Dosen wali melihatnya lagi dan bisa menolak memakai fungsi yang sudah ada.
    $akun = DB::table('dosen')->join('akun', 'akun.id_akun', '=', 'dosen.id_akun')
        ->where('kode_dosen', $krs->kode_dosen_pa)->value('username');
    $this->actingAs(loginAs($akun));
    expect(collect($this->getJson('/api/dosen/krs')->json('data'))->pluck('id_krs'))->toContain($krs->id_krs);
    $this->postJson("/api/dosen/krs/{$krs->id_krs}/tolak", ['keterangan' => 'Prasyarat'])->assertOk();
});

test('the message asks to check a live settlement invoice', function (): void {
    $krs = krsBisaDitarik();
    DB::table('tagihan')->where('nim', $krs->nim)->where('jenis', 'PELUNASAN')->delete();
    DB::table('tagihan')->insert([
        'nim' => $krs->nim, 'id_periode' => $krs->id_periode, 'jenis' => 'PELUNASAN', 'no_tagihan' => 'INV/UJI/1',
        'total_tagihan' => 1000, 'status' => 'BELUM_LUNAS', 'created_at' => now(),
    ]);

    expect($this->postJson(urlTarik($krs), ['alasan' => 'Salah kelas'])->assertOk()->json('message'))
        ->toContain('tagihan pelunasan');
});

test('withdrawing is refused when it would damage data or strand the course', function (string $keadaan, string $pesan): void {
    $krs = krsBisaDitarik();

    match ($keadaan) {
        'diajukan' => DB::table('krs')->where('id_krs', $krs->id_krs)->update(['status' => 'DIAJUKAN']),
        'ditolak' => DB::table('krs')->where('id_krs', $krs->id_krs)->update(['status' => 'DITOLAK']),
        'periode' => DB::table('periode_akademik')->update(['is_aktif' => false]),
        'tanpa-wali' => DB::table('mahasiswa')->where('nim', $krs->nim)->update(['kode_dosen_pa' => null]),
        'nilai' => DB::table('nilai')->insert([
            'id_krs' => $krs->id_krs, 'nilai_angka' => 80, 'nilai_huruf' => 'AB', 'updated_at' => now(),
        ]),
        'presensi' => DB::table('presensi')->insert([
            'id_pertemuan' => pertemuanUntuk($krs), 'id_krs' => $krs->id_krs, 'status' => 'ALPA',
        ]),
    };
    $sebelum = (array) statusKrs($krs);
    $jumlah = DB::table('riwayat_admin')->count();

    expect(bisaDitarik($this, $krs))->toBeFalse();
    $this->postJson(urlTarik($krs), ['alasan' => 'Salah klik'])->assertStatus(409)->assertJsonPath('message', $pesan);

    expect((array) statusKrs($krs))->toBe($sebelum)
        ->and(DB::table('riwayat_admin')->count())->toBe($jumlah);
})->with([
    ['diajukan', 'Hanya KRS yang sudah disetujui yang bisa ditarik.'],
    ['ditolak', 'Hanya KRS yang sudah disetujui yang bisa ditarik.'],
    ['periode', 'Persetujuan hanya bisa ditarik pada periode yang sedang aktif.'],
    ['tanpa-wali', 'Mahasiswa ini belum punya dosen wali. Isi dosen walinya lebih dulu.'],
    ['nilai', 'KRS ini sudah memiliki nilai sehingga persetujuannya tidak bisa ditarik.'],
    ['presensi', 'KRS ini sudah memiliki presensi sehingga persetujuannya tidak bisa ditarik.'],
]);

test('a student message alone does not count as attendance', function (): void {
    $krs = krsBisaDitarik();
    DB::table('presensi')->insert(['id_pertemuan' => pertemuanUntuk($krs), 'id_krs' => $krs->id_krs, 'status' => null, 'pesan' => 'Halo']);

    expect(bisaDitarik($this, $krs))->toBeTrue();
    $this->postJson(urlTarik($krs), ['alasan' => 'Salah klik'])->assertOk();
});

test('the reason is required and must be readable text', function (mixed $alasan): void {
    $krs = krsBisaDitarik();

    $this->postJson(urlTarik($krs), ['alasan' => $alasan])->assertStatus(422)->assertJsonValidationErrors('alasan');
    expect(statusKrs($krs)->status)->toBe('DISETUJUI');
})->with([null, '', '     ', 'abcd', "\u{200B}\u{200B}\u{200B}\u{200B}\u{200B}", '.....', str_repeat('a', 256), 12345, true, [['x']]]);

test('reason length boundaries are accepted', function (string $alasan): void {
    $this->postJson(urlTarik(krsBisaDitarik()), ['alasan' => $alasan])->assertOk();
})->with(['abcde', str_repeat('a', 255)]);

test('wrong ids are not found', function (): void {
    $krs = krsBisaDitarik();
    $kelasLain = DB::table('kelas')->where('id_kelas', '!=', $krs->id_kelas)->value('id_kelas');
    $body = ['alasan' => 'Salah klik'];

    foreach ([
        "{$kelasLain}/krs/{$krs->id_krs}", "{$krs->id_kelas}/krs/0", "{$krs->id_kelas}/krs/-1", "{$krs->id_kelas}/krs/1.5",
        "{$krs->id_kelas}/krs/abc", "{$krs->id_kelas}/krs/999999999999999999", "{$krs->id_kelas}/krs/9223372036854775808",
        "99999999999999999999/krs/{$krs->id_krs}",
    ] as $jalur) {
        $this->postJson("/api/admin/pemantauan/{$jalur}/tarik", $body)->assertNotFound();
    }
    expect(statusKrs($krs)->status)->toBe('DISETUJUI');
});

test('only admin may withdraw an approval', function (string $username): void {
    $krs = krsBisaDitarik();
    $this->actingAs(loginAs($username));

    $this->postJson(urlTarik($krs), ['alasan' => 'Salah klik'])->assertForbidden();
    expect(statusKrs($krs)->status)->toBe('DISETUJUI');
})->with(['dosen1', '672025001']);
