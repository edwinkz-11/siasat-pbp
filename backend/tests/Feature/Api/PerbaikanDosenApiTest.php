<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(SiasatDemoSeeder::class);
});

/** Kelas pada periode aktif atau lampau beserta username dosen pengampunya. */
function kelasDosen(bool $aktif): array
{
    $row = DB::table('kelas')
        ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'kelas.id_periode')
        ->join('dosen_kelas', 'dosen_kelas.id_kelas', '=', 'kelas.id_kelas')
        ->join('dosen', 'dosen.kode_dosen', '=', 'dosen_kelas.kode_dosen')
        ->join('akun', 'akun.id_akun', '=', 'dosen.id_akun')
        ->where('periode_akademik.is_aktif', $aktif)
        ->orderBy('kelas.id_kelas')
        ->first(['kelas.id_kelas', 'akun.username', 'periode_akademik.tgl_mulai', 'periode_akademik.tgl_selesai']);

    return [(int) $row->id_kelas, $row->username, $row];
}

function krsDisetujui(int $idKelas): array
{
    return DB::table('krs')->where('id_kelas', $idKelas)->where('status', 'DISETUJUI')->orderBy('id_krs')->pluck('id_krs')->all();
}

function pertemuanBaru(int $idKelas, int $ke, string $tanggal): int
{
    return DB::table('pertemuan')->insertGetId(['id_kelas' => $idKelas, 'pertemuan_ke' => $ke, 'tanggal' => $tanggal], 'id_pertemuan');
}

test('A-01 nilai kelas periode lalu tidak dapat diubah', function () {
    [$kelas, $dosen] = kelasDosen(false);
    $awal = DB::table('nilai')->orderBy('id_nilai')->get()->toJson();

    $this->actingAs(loginAs($dosen))
        ->putJson("/api/dosen/nilai/{$kelas}", ['nilai' => [['id_krs' => krsDisetujui($kelas)[0], 'nilai_angka' => 1]]])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Nilai kelas di luar periode aktif tidak dapat diubah.');

    expect(DB::table('nilai')->orderBy('id_nilai')->get()->toJson())->toBe($awal);
    $this->actingAs(loginAs($dosen))->getJson("/api/dosen/nilai/{$kelas}")->assertOk();
});

test('A-08 kelas periode lalu tidak bisa dibuatkan pertemuan, dibuka, atau diisi presensinya', function () {
    [$kelas, $dosen, $periode] = kelasDosen(false);
    $id = pertemuanBaru($kelas, 1, $periode->tgl_mulai);
    $akun = loginAs($dosen);
    $pesan = 'Kelas di luar periode aktif tidak dapat diubah presensinya.';

    $this->actingAs($akun)->postJson("/api/dosen/presensi/{$kelas}/pertemuan", ['pertemuan_ke' => 2, 'tanggal' => $periode->tgl_mulai])
        ->assertUnprocessable()->assertJsonPath('message', $pesan);
    $this->actingAs($akun)->postJson("/api/dosen/presensi/{$kelas}/pertemuan/{$id}/buka")
        ->assertUnprocessable()->assertJsonPath('message', $pesan);
    $this->actingAs($akun)->putJson("/api/dosen/presensi/{$kelas}/pertemuan/{$id}", ['presensi' => [['id_krs' => krsDisetujui($kelas)[0], 'status' => 'HADIR']]])
        ->assertUnprocessable()->assertJsonPath('message', $pesan);
    $this->actingAs($akun)->postJson("/api/dosen/presensi/{$kelas}/pertemuan/{$id}/tutup")->assertOk();

    expect(DB::table('pertemuan')->where('id_kelas', $kelas)->count())->toBe(1)
        ->and(DB::table('presensi')->where('id_pertemuan', $id)->count())->toBe(0)
        ->and(DB::table('pertemuan')->where('id_pertemuan', $id)->value('presensi_dibuka_at'))->toBeNull();
});

test('N-05 tanggal pertemuan harus di dalam rentang periode', function () {
    [$kelas, $dosen, $periode] = kelasDosen(true);
    $akun = loginAs($dosen);
    $geser = fn (string $tanggal, int $hari) => date('Y-m-d', strtotime("{$tanggal} {$hari} day"));
    $kirim = fn (int $ke, mixed $tanggal) => $this->actingAs($akun)
        ->postJson("/api/dosen/presensi/{$kelas}/pertemuan", ['pertemuan_ke' => $ke, 'tanggal' => $tanggal]);

    foreach ([$geser($periode->tgl_mulai, -1), $geser($periode->tgl_selesai, 1), '2099-01-01', 'besok', '2026-13-01'] as $salah) {
        $kirim(20, $salah)->assertUnprocessable()->assertJsonValidationErrors('tanggal');
    }

    $kirim(20, substr($periode->tgl_mulai, 0, 10))->assertCreated();
    $kirim(21, substr($periode->tgl_selesai, 0, 10))->assertCreated();
});

test('N-06 id_krs yang sama dua kali dalam satu kiriman nilai ditolak', function () {
    [$kelas, $dosen] = kelasDosen(true);
    $krs = krsDisetujui($kelas)[0];

    $this->actingAs(loginAs($dosen))
        ->putJson("/api/dosen/nilai/{$kelas}", ['nilai' => [['id_krs' => $krs, 'nilai_angka' => 90], ['id_krs' => (string) $krs, 'nilai_angka' => 10]]])
        ->assertUnprocessable()->assertJsonValidationErrors('nilai.0.id_krs');

    expect(DB::table('nilai')->where('id_krs', $krs)->count())->toBe(0);
});

test('N-04 KRS periode lalu tidak dapat disetujui tetapi masih dapat ditolak', function () {
    [$kelas] = kelasDosen(false);
    $krs = (int) DB::table('krs')->where('id_kelas', $kelas)->where('nim', '672025001')->value('id_krs');
    DB::table('krs')->where('id_krs', $krs)->update(['status' => 'DIAJUKAN']);

    $this->actingAs(loginAs('dosen1'))->postJson("/api/dosen/krs/{$krs}/setujui")
        ->assertUnprocessable()
        ->assertJsonPath('message', 'KRS di luar periode aktif tidak dapat disetujui. KRS masih dapat ditolak.');
    expect(DB::table('krs')->where('id_krs', $krs)->value('status'))->toBe('DIAJUKAN');

    $this->actingAs(loginAs('dosen1'))->postJson("/api/dosen/krs/{$krs}/tolak")->assertOk();
});

test('N-03 keputusan yang kalah cepat tidak menimpa keputusan pertama', function () {
    $krs = (int) DB::table('krs')->where('nim', '672025003')->where('status', 'DIAJUKAN')->value('id_krs');
    $sudah = false;

    // Tepat setelah status dibaca, keputusan lain masuk lebih dulu.
    DB::listen(function ($query) use ($krs, &$sudah): void {
        if (! $sudah && str_starts_with($query->sql, 'select') && str_contains($query->sql, '"status_akademik"')) {
            $sudah = true;
            DB::table('krs')->where('id_krs', $krs)->update(['status' => 'DITOLAK']);
        }
    });

    $this->actingAs(loginAs('dosen1'))->postJson("/api/dosen/krs/{$krs}/setujui")
        ->assertUnprocessable()->assertJsonPath('message', 'KRS ini sudah diproses.');

    expect($sudah)->toBeTrue()
        ->and(DB::table('krs')->where('id_krs', $krs)->value('status'))->toBe('DITOLAK');
});
