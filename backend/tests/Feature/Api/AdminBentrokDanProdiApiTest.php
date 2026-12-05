<?php

use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

const SABTU = 6;
const MINGGU = 7;

/**
 * @return array<string, mixed>
 */
function isiKelas(string $kodeDosen, int $ruang, int $hari, string $mulai, string $selesai, array $tambahan = []): array
{
    return array_merge([
        'kuota' => 30,
        'dosen' => [['kode_dosen' => $kodeDosen, 'peran' => 'KOORDINATOR']],
        'jadwal' => [['id_ruang' => $ruang, 'hari' => $hari, 'jam_mulai' => $mulai, 'jam_selesai' => $selesai]],
    ], $tambahan);
}

function buatKelasUji(string $kodeMk, int $idPeriode, string $kodeDosen, int $ruang, int $hari, string $mulai, string $selesai): int
{
    $isi = isiKelas($kodeDosen, $ruang, $hari, $mulai, $selesai, ['kode_mk' => $kodeMk, 'id_periode' => $idPeriode, 'kode_kelas' => 'Z']);

    return test()->actingAs(test()->admin)->postJson('/api/admin/kelas', $isi)->assertCreated()->json('data.id_kelas');
}

function daftarkan(string $nim, int $idKelas, string $status = 'DISETUJUI'): void
{
    DB::table('krs')->insert(['nim' => $nim, 'id_kelas' => $idKelas, 'jenis_ambil' => 'B', 'status' => $status, 'tgl_ambil' => now()]);
}

function ubahKelas(int $idKelas, array $isi)
{
    return test()->actingAs(test()->admin)->putJson("/api/admin/kelas/{$idKelas}", $isi);
}

beforeEach(function (): void {
    $this->seed(SiasatDemoSeeder::class);
    $this->admin = loginAs('admin');
    $this->kelasX = buatKelasUji('TC301', 3, 'D001', 3, SABTU, '08:00', '10:00');
    $this->kelasY = buatKelasUji('TC302', 3, 'D002', 1, MINGGU, '08:00', '10:00');
    daftarkan('672025001', $this->kelasX);
    daftarkan('672025001', $this->kelasY);
});

$bentrok = fn (array $tambahan = []): array => isiKelas('D002', 1, SABTU, '09:00', '11:00', $tambahan);

test('a schedule change that makes a student clash is held back with the affected names', function () use ($bentrok) {
    $nama = DB::table('mahasiswa')->where('nim', '672025001')->value('nama');

    ubahKelas($this->kelasY, $bentrok())
        ->assertUnprocessable()
        ->assertJsonPath('errors.bentrok_mahasiswa.0', "672025001 {$nama}: bentrok dengan TC301 kelas Z pada Sabtu 08:00-10:00.");

    expect(DB::table('jadwal_kelas')->where('id_kelas', $this->kelasY)->value('hari'))->toEqual(MINGGU);
});

test('the change is saved once the admin confirms it', function () use ($bentrok) {
    ubahKelas($this->kelasY, $bentrok(['konfirmasi_bentrok' => 1]))->assertOk();

    expect(DB::table('jadwal_kelas')->where('id_kelas', $this->kelasY)->value('hari'))->toEqual(SABTU);
});

test('only the value 1 counts as confirmation', function (mixed $nilai) use ($bentrok) {
    ubahKelas($this->kelasY, $bentrok(['konfirmasi_bentrok' => $nilai]))->assertUnprocessable();

    expect(DB::table('jadwal_kelas')->where('id_kelas', $this->kelasY)->value('hari'))->toEqual(MINGGU);
})->with(['nol' => [0], 'boolean' => [true], 'dua' => [2], 'teks' => ['ya'], 'larik' => [[1]], 'kosong' => ['']]);

test('a pending enrolment also counts, a rejected one does not', function (string $status, int $kode) use ($bentrok) {
    DB::table('krs')->where('id_kelas', $this->kelasY)->update(['status' => $status]);

    ubahKelas($this->kelasY, $bentrok())->assertStatus($kode);
})->with([['DIAJUKAN', 422], ['DITOLAK', 200]]);

test('a rejected enrolment in the other class is not a clash', function () use ($bentrok) {
    DB::table('krs')->where('id_kelas', $this->kelasX)->update(['status' => 'DITOLAK']);

    ubahKelas($this->kelasY, $bentrok())->assertOk();
});

test('a clash that already exists does not block other edits of the class', function () use ($bentrok) {
    ubahKelas($this->kelasY, $bentrok(['konfirmasi_bentrok' => 1]))->assertOk();

    ubahKelas($this->kelasY, $bentrok(['kuota' => 45]))->assertOk();
});

test('touching times are not a clash', function () {
    ubahKelas($this->kelasY, isiKelas('D002', 1, SABTU, '10:00', '12:00'))->assertOk();
});

test('the same hour on another day is not a clash', function () {
    ubahKelas($this->kelasY, isiKelas('D002', 1, 5, '19:00', '21:00'))->assertOk();
});

test('classes of another period do not clash', function () {
    $lama = buatKelasUji('TC303', 1, 'D003', 2, SABTU, '13:00', '15:00');
    daftarkan('672025001', $lama);

    ubahKelas($this->kelasY, isiKelas('D002', 1, SABTU, '13:00', '15:00'))->assertOk();
});

test('the list is capped and says how many more there are', function () use ($bentrok) {
    $contoh = (array) DB::table('mahasiswa')->where('nim', '672025001')->first();
    foreach (range(1, 22) as $i) {
        $akun = (array) DB::table('akun')->where('id_akun', $contoh['id_akun'])->first();
        unset($akun['id_akun']);
        $idAkun = DB::table('akun')->insertGetId(array_merge($akun, ['username' => "uji{$i}", 'email' => "uji{$i}@x.test"]), 'id_akun');
        $nim = sprintf('990000%03d', $i);
        DB::table('mahasiswa')->insert(array_merge($contoh, ['nim' => $nim, 'id_akun' => $idAkun]));
        daftarkan($nim, $this->kelasX);
        daftarkan($nim, $this->kelasY);
    }

    $pesan = ubahKelas($this->kelasY, $bentrok())->assertUnprocessable()->json('errors.bentrok_mahasiswa');

    expect($pesan)->toHaveCount(21)->and($pesan[20])->toBe('Dan 3 bentrok lainnya.');
});

function ubahProdi(string $nim, ?int $idProdi = null, array $tambahan = [])
{
    $mhs = DB::table('mahasiswa')->where('nim', $nim)->first();

    return test()->actingAs(test()->admin)->putJson('/api/admin/mahasiswa/'.strtolower($nim), array_merge([
        'id_prodi' => $idProdi ?? DB::table('prodi')->where('id_prodi', '!=', $mhs->id_prodi)->value('id_prodi'),
        'kode_dosen_pa' => $mhs->kode_dosen_pa,
        'nama' => $mhs->nama,
        'angkatan' => $mhs->angkatan,
        'status_akademik' => $mhs->status_akademik,
        'email' => DB::table('akun')->where('id_akun', $mhs->id_akun)->value('email'),
    ], $tambahan));
}

test('a student with enrolments in the active period cannot change study programme', function (string $status) {
    $aktif = DB::table('kelas')->where('id_periode', 3)->pluck('id_kelas');
    DB::table('krs')->where('nim', '672025001')->whereIn('id_kelas', $aktif)->update(['status' => $status]);
    $jumlah = DB::table('krs')->where('nim', '672025001')->whereIn('id_kelas', $aktif)->count();
    $lama = DB::table('mahasiswa')->where('nim', '672025001')->value('id_prodi');

    ubahProdi('672025001')
        ->assertUnprocessable()
        ->assertJsonPath('errors.id_prodi.0', "Program studi tidak dapat diubah karena mahasiswa masih memiliki {$jumlah} KRS pada periode aktif.");

    expect(DB::table('mahasiswa')->where('nim', '672025001')->value('id_prodi'))->toEqual($lama);
})->with(['DIAJUKAN', 'DISETUJUI']);

test('other fields can still be edited while enrolled', function () {
    $prodi = DB::table('mahasiswa')->where('nim', '672025001')->value('id_prodi');

    ubahProdi('672025001', (int) $prodi, ['nama' => 'Nama Baru'])->assertOk();
});

test('study programme can change when only rejected or past enrolments exist', function () {
    $aktif = DB::table('kelas')->where('id_periode', 3)->pluck('id_kelas');
    DB::table('krs')->where('nim', '672025001')->whereIn('id_kelas', $aktif)->update(['status' => 'DITOLAK']);
    expect(DB::table('krs')->where('nim', '672025001')->whereNotIn('id_kelas', $aktif)->where('status', 'DISETUJUI')->exists())->toBeTrue();

    ubahProdi('672025001')->assertOk();
});

test('study programme can change when no period is active', function () {
    DB::table('periode_akademik')->update(['is_aktif' => false]);

    ubahProdi('672025001')->assertOk();
});

test('ending exactly when the other class starts is not a clash', function () {
    ubahKelas($this->kelasY, isiKelas('D002', 1, SABTU, '06:00', '08:00'))->assertOk();
});

test('a student is listed once per class even when several of its sessions clash', function () {
    DB::table('jadwal_kelas')->insert(['id_kelas' => $this->kelasX, 'id_ruang' => 3, 'hari' => SABTU, 'jam_mulai' => '10:30:00', 'jam_selesai' => '12:00:00']);

    $pesan = ubahKelas($this->kelasY, isiKelas('D002', 1, SABTU, '09:00', '11:00'))->assertUnprocessable()->json('errors.bentrok_mahasiswa');

    expect($pesan)->toHaveCount(1);
});

test('a single enrolment is enough to block, also when the NIM in the address is lower case', function () {
    $contoh = (array) DB::table('mahasiswa')->where('nim', '672025001')->first();
    $akun = (array) DB::table('akun')->where('id_akun', $contoh['id_akun'])->first();
    unset($akun['id_akun']);
    $idAkun = DB::table('akun')->insertGetId(array_merge($akun, ['username' => 'ab123', 'email' => 'ab123@x.test']), 'id_akun');
    DB::table('mahasiswa')->insert(array_merge($contoh, ['nim' => 'AB123', 'id_akun' => $idAkun]));
    daftarkan('AB123', $this->kelasX);

    ubahProdi('AB123')->assertUnprocessable()->assertJsonValidationErrorFor('id_prodi');
});
