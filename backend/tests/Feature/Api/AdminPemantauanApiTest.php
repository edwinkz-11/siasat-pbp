<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(SiasatDemoSeeder::class);
    $this->actingAs(loginAs('admin'));
});

function kelasPbp(): int
{
    return (int) DB::table('kelas')
        ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'kelas.id_periode')
        ->where('periode_akademik.is_aktif', true)->where('kelas.kode_mk', 'TC301')->value('kelas.id_kelas');
}

test('class monitoring lists the active period with counts that match the database', function (): void {
    $json = $this->getJson('/api/admin/pemantauan')->assertOk()->json();
    $idPeriode = DB::table('periode_akademik')->where('is_aktif', true)->value('id_periode');
    $kelas = collect($json['data'])->keyBy('id_kelas');
    $pbp = $kelas[kelasPbp()];

    expect($json['data'])->toHaveCount(DB::table('kelas')->where('id_periode', $idPeriode)->count())
        ->and($pbp['krs'])->toBe(['diajukan' => 1, 'disetujui' => 1, 'ditolak' => 0])
        ->and($pbp['jumlah_pertemuan'])->toBe(2)
        ->and($pbp['jumlah_dinilai'])->toBe(0)
        ->and($pbp['dosen'])->not->toBeEmpty();
});

test('class monitoring can show a past period', function (): void {
    $lama = (int) DB::table('periode_akademik')->where('is_aktif', false)->min('id_periode');
    $data = $this->getJson("/api/admin/pemantauan?id_periode={$lama}")->assertOk()->json('data');

    expect($data)->toHaveCount(DB::table('kelas')->where('id_periode', $lama)->count())
        ->and($data[0]['jumlah_dinilai'])->toBe($data[0]['krs']['disetujui']);
});

test('class monitoring rejects an unknown period', function (string $nilai): void {
    $this->getJson("/api/admin/pemantauan?id_periode={$nilai}")->assertUnprocessable();
})->with(['999999', 'abc', '1.5', '-1']);

test('class detail shows status, attendance totals and grades per student', function (): void {
    $id = kelasPbp();
    $krs = DB::table('krs')->where('id_kelas', $id)->where('nim', '672025001')->value('id_krs');
    DB::table('nilai')->insert([
        'id_krs' => $krs, 'nilai_angka' => 82, 'nilai_huruf' => 'AB', 'nilai_huruf_snapshot' => 'AB',
        'bobot_snapshot' => 3.5, 'sks_snapshot' => 3, 'diinput_oleh' => 'D001', 'updated_at' => now(),
    ]);

    $data = $this->getJson("/api/admin/pemantauan/{$id}")->assertOk()->json('data');
    $peserta = collect($data['peserta'])->keyBy('nim');

    expect($data['kelas']['jumlah_pertemuan'])->toBe(2)
        ->and($peserta['672025001']['presensi'])->toBe(['hadir' => 1, 'izin' => 0, 'sakit' => 0, 'alpa' => 0])
        ->and($peserta['672025001']['nilai_huruf'])->toBe('AB')
        ->and((float) $peserta['672025001']['nilai_angka'])->toBe(82.0)
        ->and($peserta['672025003']['status_krs'])->toBe('DIAJUKAN')
        ->and($peserta['672025003']['nilai_huruf'])->toBeNull();
});

test('class detail includes the lecturer rejection note', function (): void {
    $id = kelasPbp();
    DB::table('krs')->where('id_kelas', $id)->where('nim', '672025003')
        ->update(['status' => 'DITOLAK', 'keterangan' => 'Prasyarat belum lulus', 'disetujui_oleh' => 'D001']);

    $peserta = collect($this->getJson("/api/admin/pemantauan/{$id}")->json('data.peserta'))->keyBy('nim');

    expect($peserta['672025003']['keterangan'])->toBe('Prasyarat belum lulus')
        ->and($peserta['672025003']['diproses_oleh'])->toBe(DB::table('dosen')->where('kode_dosen', 'D001')->value('nama_dosen'));
});

test('class detail of an unknown or extreme id is not found', function (string $id): void {
    $this->getJson("/api/admin/pemantauan/{$id}")->assertNotFound();
})->with(['0', '999999', '999999999999999999', '9999999999999999999', 'abc', '1.5']);

test('class monitoring is for admins only', function (string $username): void {
    $this->actingAs(loginAs($username));

    $this->getJson('/api/admin/pemantauan')->assertForbidden();
    $this->getJson('/api/admin/pemantauan/'.kelasPbp())->assertForbidden();
})->with(['dosen1', '672025001']);

test('grades of unapproved rows and attendance from another class are not counted', function (): void {
    $id = kelasPbp();
    $krs = DB::table('krs')->where('id_kelas', $id)->where('nim', '672025001')->value('id_krs');
    DB::table('nilai')->insert(['id_krs' => $krs, 'nilai_angka' => 90, 'nilai_huruf' => 'A', 'updated_at' => now()]);
    DB::table('krs')->where('id_krs', $krs)->update(['status' => 'DITOLAK']);
    $lain = DB::table('pertemuan')->insertGetId([
        'id_kelas' => DB::table('kelas')->where('id_kelas', '!=', $id)->value('id_kelas'), 'pertemuan_ke' => 30, 'tanggal' => '2026-12-01',
    ], 'id_pertemuan');
    DB::table('presensi')->insert(['id_pertemuan' => $lain, 'id_krs' => $krs, 'status' => 'ALPA']);

    $data = $this->getJson("/api/admin/pemantauan/{$id}")->assertOk()->json('data');

    expect($data['kelas']['jumlah_dinilai'])->toBe(0)
        ->and(collect($data['peserta'])->keyBy('nim')['672025001']['presensi'])->toBe(['hadir' => 1, 'izin' => 0, 'sakit' => 0, 'alpa' => 0]);
});
