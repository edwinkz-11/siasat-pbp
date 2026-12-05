<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(SiasatDemoSeeder::class);
    $this->actingAs(loginAs('admin'));
});

/** Satu KRS disetujui di periode aktif, tanpa nilai. */
function krsTanpaNilai(): object
{
    $krs = DB::table('krs')
        ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
        ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'kelas.id_periode')
        ->where('periode_akademik.is_aktif', true)
        ->where('krs.status', 'DISETUJUI')
        ->orderBy('krs.id_krs')
        ->first(['krs.id_krs', 'krs.id_kelas', 'krs.nim']);
    DB::table('nilai')->where('id_krs', $krs->id_krs)->delete();

    return $krs;
}

function urlKoreksi(object $krs): string
{
    return "/api/admin/pemantauan/{$krs->id_kelas}/nilai/{$krs->id_krs}";
}

test('dashboard counts active students without an academic advisor', function (): void {
    expect($this->getJson('/api/admin/dasbor')->json('data.mahasiswa_tanpa_wali'))->toBe(0);

    DB::table('mahasiswa')->whereIn('nim', ['672025001', '672025002'])->update(['kode_dosen_pa' => null]);
    DB::table('mahasiswa')->where('nim', '672025002')->update(['status_akademik' => 'CUTI']);

    expect($this->getJson('/api/admin/dasbor')->json('data.mahasiswa_tanpa_wali'))->toBe(1);
});

test('dashboard counts classes of the active period with missing grades', function (): void {
    $krs = krsTanpaNilai();
    DB::table('nilai')->delete();
    $harap = DB::table('krs')->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
        ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'kelas.id_periode')
        ->where('periode_akademik.is_aktif', true)->where('krs.status', 'DISETUJUI')
        ->distinct()->count('krs.id_kelas');

    expect($harap)->toBeGreaterThan(0)
        ->and($this->getJson('/api/admin/dasbor')->json('data.kelas_belum_dinilai'))->toBe($harap);

    // Lengkapi satu kelas: hitungan turun tepat satu.
    foreach (DB::table('krs')->where('id_kelas', $krs->id_kelas)->where('status', 'DISETUJUI')->pluck('id_krs') as $id) {
        $this->putJson("/api/admin/pemantauan/{$krs->id_kelas}/nilai/{$id}", ['nilai_angka' => 80, 'alasan' => 'Mengisi nilai'])->assertOk();
    }

    expect($this->getJson('/api/admin/dasbor')->json('data.kelas_belum_dinilai'))->toBe($harap - 1);

    DB::table('periode_akademik')->update(['is_aktif' => false]);
    expect($this->getJson('/api/admin/dasbor')->json('data.kelas_belum_dinilai'))->toBe(0);
});

test('admin correction stores the letter from the grade scale and is logged', function (): void {
    $krs = krsTanpaNilai();

    $this->putJson(urlKoreksi($krs), ['nilai_angka' => 90, 'alasan' => 'Salah ketik dosen'])->assertOk();
    $this->putJson(urlKoreksi($krs), ['nilai_angka' => 40.5, 'alasan' => '  Revisi berita acara  '])->assertOk();

    $nilai = DB::table('nilai')->where('id_krs', $krs->id_krs)->first();
    $skala = DB::table('skala_nilai')->where('nilai_min', '<=', 40.5)->orderByDesc('nilai_min')->first();

    expect((float) $nilai->nilai_angka)->toBe(40.5)
        ->and($nilai->nilai_huruf)->toBe($skala->nilai_huruf)
        ->and($nilai->nilai_huruf_snapshot)->toBe($skala->nilai_huruf)
        ->and((float) $nilai->bobot_snapshot)->toBe((float) $skala->bobot)
        ->and(DB::table('riwayat_admin')->count())->toBe(2);

    $terbaru = DB::table('riwayat_admin')->orderByDesc('id_riwayat')->first();
    expect($terbaru->username)->toBe('admin')
        ->and($terbaru->keterangan)->toContain($krs->nim)
        ->toContain('90')->toContain('40.5')->toContain('Revisi berita acara');
});

test('admin correction keeps the original SKS and lecturer', function (): void {
    $krs = krsTanpaNilai();
    DB::table('nilai')->insert([
        'id_krs' => $krs->id_krs, 'nilai_angka' => 70, 'nilai_huruf' => 'B', 'nilai_huruf_snapshot' => 'B',
        'bobot_snapshot' => 3, 'sks_snapshot' => 2, 'diinput_oleh' => 'D001',
    ]);

    $this->putJson(urlKoreksi($krs), ['nilai_angka' => 75, 'alasan' => 'Salah hitung'])->assertOk();

    $nilai = DB::table('nilai')->where('id_krs', $krs->id_krs)->first();
    expect((int) $nilai->sks_snapshot)->toBe(2)->and($nilai->diinput_oleh)->toBe('D001');
});

test('invalid corrections are rejected and change nothing', function (array $isi): void {
    $krs = krsTanpaNilai();

    $this->putJson(urlKoreksi($krs), $isi + ['nilai_angka' => 80, 'alasan' => 'Alasan sah'])->assertStatus(422);

    expect(DB::table('nilai')->where('id_krs', $krs->id_krs)->exists())->toBeFalse()
        ->and(DB::table('riwayat_admin')->count())->toBe(0);
})->with([
    'di bawah 0' => [['nilai_angka' => -0.01]],
    'di atas 100' => [['nilai_angka' => 100.01]],
    'tiga desimal' => [['nilai_angka' => 80.005]],
    'teks' => [['nilai_angka' => 'delapan']],
    'boolean' => [['nilai_angka' => true]],
    'array' => [['nilai_angka' => [80]]],
    'null' => [['nilai_angka' => null]],
    'alasan kosong' => [['alasan' => '']],
    'alasan spasi' => [['alasan' => '       ']],
    'alasan zero width' => [['alasan' => "\u{200B}\u{200B}\u{200B}\u{200B}\u{200B}"]],
    'alasan tanpa huruf' => [['alasan' => '.....!!!']],
    'alasan 4 huruf' => [['alasan' => 'abcd']],
    'alasan 256 huruf' => [['alasan' => str_repeat('a', 256)]],
    'alasan array' => [['alasan' => ['abcde']]],
]);

test('boundary corrections are accepted', function (int|float $angka, string $alasan): void {
    $krs = krsTanpaNilai();

    $this->putJson(urlKoreksi($krs), ['nilai_angka' => $angka, 'alasan' => $alasan])->assertOk();
    expect((float) DB::table('nilai')->where('id_krs', $krs->id_krs)->value('nilai_angka'))->toBe((float) $angka);
})->with([
    'nol, alasan 5' => [0, 'abcde'],
    'seratus, alasan 255' => [100, str_repeat('é', 255)],
    'dua desimal' => [99.99, 'Alasan sah'],
]);

test('only an approved participant of that class can be corrected', function (): void {
    $krs = krsTanpaNilai();
    $isi = ['nilai_angka' => 80, 'alasan' => 'Alasan sah'];
    $lain = DB::table('kelas')->where('id_kelas', '!=', $krs->id_kelas)->value('id_kelas');

    $this->putJson("/api/admin/pemantauan/{$lain}/nilai/{$krs->id_krs}", $isi)->assertNotFound();
    $this->putJson("/api/admin/pemantauan/{$krs->id_kelas}/nilai/999999", $isi)->assertNotFound();
    $this->putJson("/api/admin/pemantauan/{$krs->id_kelas}/nilai/9999999999999999999", $isi)->assertNotFound();

    DB::table('krs')->where('id_krs', $krs->id_krs)->update(['status' => 'DIAJUKAN']);
    $this->putJson(urlKoreksi($krs), $isi)->assertNotFound();
    expect(DB::table('nilai')->where('id_krs', $krs->id_krs)->exists())->toBeFalse();
});

test('lecturers and students cannot use the correction or read the log', function (string $username): void {
    $krs = krsTanpaNilai();
    $this->actingAs(loginAs($username));

    $this->putJson(urlKoreksi($krs), ['nilai_angka' => 80, 'alasan' => 'Alasan sah'])->assertForbidden();
    $this->getJson('/api/admin/riwayat')->assertForbidden();
})->with(['dosen1', '672025001']);

test('successful admin changes are logged, reads and failures are not', function (): void {
    $this->getJson('/api/admin/dasbor')->assertOk();
    $this->postJson('/api/admin/fakultas', [])->assertStatus(422);
    expect(DB::table('riwayat_admin')->count())->toBe(0);

    $this->postJson('/api/admin/fakultas', ['kode_fakultas' => 'FEB', 'nama_fakultas' => 'Fakultas Ekonomika'])->assertSuccessful();
    $akun = DB::table('akun')->where('username', 'dosen1')->value('id_akun');
    $this->postJson("/api/admin/akun/{$akun}/reset-password")->assertOk();

    $data = $this->getJson('/api/admin/riwayat')->assertOk()->json('data');
    expect($data)->toHaveCount(2)
        ->and($data[0]['aksi'])->toBe('Akun: reset password')
        ->and($data[0]['sasaran'])->toBe((string) $akun)
        ->and($data[1]['aksi'])->toBe('Fakultas: tambah')
        ->and($data[1]['username'])->toBe('admin')
        ->and(json_encode($data))->not->toContain('password123');
});

test('the log returns only the latest 200 entries', function (): void {
    DB::table('riwayat_admin')->insert(array_map(fn (int $i): array => [
        'username' => 'admin', 'aksi' => 'fakultas.store', 'sasaran' => (string) $i, 'created_at' => now(),
    ], range(1, 201)));

    $data = $this->getJson('/api/admin/riwayat')->json('data');
    expect($data)->toHaveCount(200)->and($data[0]['sasaran'])->toBe('201');
});

test('a class with several ungraded participants is counted once', function (): void {
    $krs = krsTanpaNilai();
    DB::table('nilai')->delete();
    $sebelum = $this->getJson('/api/admin/dasbor')->json('data.kelas_belum_dinilai');
    $nim = DB::table('mahasiswa')->whereNotIn('nim', DB::table('krs')->where('id_kelas', $krs->id_kelas)->pluck('nim'))->value('nim');
    $baris = (array) DB::table('krs')->where('id_krs', $krs->id_krs)->first();
    unset($baris['id_krs']);
    DB::table('krs')->insert(['nim' => $nim] + $baris);

    expect($this->getJson('/api/admin/dasbor')->json('data.kelas_belum_dinilai'))->toBe($sebelum);
});

test('a negative score gets its own message', function (): void {
    $this->putJson(urlKoreksi(krsTanpaNilai()), ['nilai_angka' => -1, 'alasan' => 'Alasan sah'])
        ->assertStatus(422)
        ->assertJsonPath('errors.nilai_angka.0', 'Nilai minimal 0.');
});
