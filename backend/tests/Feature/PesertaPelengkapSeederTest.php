<?php

use Database\Seeders\PesertaPelengkapSeeder;
use Database\Seeders\SiasatDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    $this->seed(SiasatDemoSeeder::class);
});

function nimPelengkap(): array
{
    return DB::table('akun')->where('email', 'like', '%@pelengkap.siasat.test')->orderBy('username')->pluck('username')->all();
}

function kelasAktif(string $kodeMk, string $kodeKelas = 'A'): int
{
    return (int) DB::table('kelas')
        ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'kelas.id_periode')
        ->where('periode_akademik.is_aktif', true)
        ->where('kode_mk', $kodeMk)
        ->where('kode_kelas', $kodeKelas)
        ->value('id_kelas');
}

function jumlahPeserta(int $idKelas): int
{
    return DB::table('krs')->where('id_kelas', $idKelas)->where('status', 'DISETUJUI')->count();
}

test('menambah dua belas teman sekelas di kelas berjalan yang sudah ada pesertanya', function () {
    $this->seed(PesertaPelengkapSeeder::class);

    expect(nimPelengkap())->toHaveCount(12)
        ->and(jumlahPeserta(kelasAktif('TC301')))->toBe(13)
        ->and(jumlahPeserta(kelasAktif('TC302')))->toBe(13)
        ->and(jumlahPeserta(kelasAktif('TC303')))->toBe(13)
        ->and(jumlahPeserta(kelasAktif('TC304')))->toBe(0)
        ->and(DB::table('registrasi_ulang')->whereIn('nim', nimPelengkap())->where('status', 'SELESAI')->count())->toBe(12);
});

test('akun pelengkap tidak bisa dipakai login', function () {
    $this->seed(PesertaPelengkapSeeder::class);
    $nim = nimPelengkap()[0];

    expect(DB::table('akun')->whereIn('username', nimPelengkap())->where('is_aktif', true)->count())->toBe(0);

    $this->withHeader('Origin', 'http://localhost:5173')
        ->postJson('/api/auth/login', ['username' => $nim, 'password' => 'password123'])
        ->assertUnauthorized();
    $this->assertGuest('web');
});

test('aman dijalankan dua kali', function () {
    $this->seed(PesertaPelengkapSeeder::class);
    $hitung = fn () => collect(['akun', 'mahasiswa', 'krs', 'registrasi_ulang', 'tagihan', 'tagihan_detail', 'virtual_account', 'pembayaran'])
        ->mapWithKeys(fn (string $tabel) => [$tabel => DB::table($tabel)->count()])->all();
    $awal = $hitung();

    $this->seed(PesertaPelengkapSeeder::class);

    expect($hitung())->toBe($awal);
});

test('tidak melewati kuota kelas', function () {
    DB::table('kelas')->where('id_kelas', kelasAktif('TC301'))->update(['kuota' => 5]);
    DB::table('kelas')->where('id_kelas', kelasAktif('TC303'))->update(['kuota' => 1]);

    $this->seed(PesertaPelengkapSeeder::class);

    // TC301 sudah berisi 1 disetujui dan 1 diajukan, keduanya memakan kuota
    expect(jumlahPeserta(kelasAktif('TC301')))->toBe(4)
        ->and(jumlahPeserta(kelasAktif('TC303')))->toBe(1);
});

test('tidak memasukkan peserta ke dua kelas yang jamnya bentrok', function () {
    $senin = DB::table('jadwal_kelas')->where('id_kelas', kelasAktif('TC301'))->first();
    DB::table('jadwal_kelas')->where('id_kelas', kelasAktif('TC302'))->update([
        'hari' => $senin->hari, 'jam_mulai' => '09:59:00', 'jam_selesai' => '12:00:00',
    ]);

    $this->seed(PesertaPelengkapSeeder::class);

    expect(jumlahPeserta(kelasAktif('TC301')))->toBe(13)
        ->and(jumlahPeserta(kelasAktif('TC302')))->toBe(1);
});

test('mahasiswa asli yang memakai nim yang sama tidak diubah', function () {
    $idAkun = DB::table('akun')->insertGetId([
        'username' => '672025901', 'email' => '672025901@student.siasat.test',
        'password_hash' => 'x', 'role' => 'MAHASISWA', 'is_aktif' => true,
    ]);
    DB::table('mahasiswa')->insert([
        'nim' => '672025901', 'id_akun' => $idAkun, 'nama' => 'Mahasiswa Asli', 'angkatan' => 2025,
        'id_prodi' => DB::table('prodi')->where('kode_prodi', '672')->value('id_prodi'),
    ]);

    $this->seed(PesertaPelengkapSeeder::class);

    expect(DB::table('krs')->where('nim', '672025901')->count())->toBe(0)
        ->and(nimPelengkap())->toHaveCount(11);
});

test('tidak mengambil dua paralel dari matakuliah yang sama', function () {
    DB::table('krs')->insert(['nim' => '672025002', 'id_kelas' => kelasAktif('TC305'), 'status' => 'DISETUJUI']);
    DB::table('krs')->insert(['nim' => '672025004', 'id_kelas' => kelasAktif('TC305', 'B'), 'status' => 'DISETUJUI']);
    DB::table('jadwal_kelas')->where('id_kelas', kelasAktif('TC305'))->update(['hari' => 4]);
    DB::table('kelas')->where('id_kelas', kelasAktif('TC305', 'B'))->update(['kuota' => 30]);

    $this->seed(PesertaPelengkapSeeder::class);

    expect(jumlahPeserta(kelasAktif('TC305')))->toBe(13)
        ->and(jumlahPeserta(kelasAktif('TC305', 'B')))->toBe(1);
});

test('tidak melewati beban 21 sks', function () {
    DB::table('matakuliah')->whereIn('kode_mk', ['TC301', 'TC302', 'TC303'])->update(['sks' => 8]);

    $this->seed(PesertaPelengkapSeeder::class);

    expect(jumlahPeserta(kelasAktif('TC301')))->toBe(13)
        ->and(jumlahPeserta(kelasAktif('TC302')))->toBe(13)
        ->and(jumlahPeserta(kelasAktif('TC303')))->toBe(1);
});

test('kelas yang pesertanya hanya pelengkap atau milik prodi lain tidak diisi', function () {
    $this->seed(PesertaPelengkapSeeder::class);
    DB::table('krs')->where('id_kelas', kelasAktif('TC303'))->where('nim', '672025001')->delete();
    DB::table('krs')->where('nim', '672025901')->where('id_kelas', kelasAktif('TC303'))->delete();

    $lain = DB::table('prodi')->where('kode_prodi', '362')->value('id_prodi');
    DB::table('matakuliah')->where('kode_mk', 'TC304')->update(['id_prodi' => $lain]);
    DB::table('krs')->insert(['nim' => '672025002', 'id_kelas' => kelasAktif('TC304'), 'status' => 'DISETUJUI']);

    $this->seed(PesertaPelengkapSeeder::class);

    expect(DB::table('krs')->where('nim', '672025901')->whereIn('id_kelas', [kelasAktif('TC303'), kelasAktif('TC304')])->count())->toBe(0);
});

test('setiap pelengkap punya dosen wali yang juga tercatat menyetujui krs', function () {
    $this->seed(PesertaPelengkapSeeder::class);

    $wali = DB::table('mahasiswa')->whereIn('nim', nimPelengkap())->pluck('kode_dosen_pa', 'nim');
    $beda = DB::table('krs')->join('mahasiswa', 'mahasiswa.nim', '=', 'krs.nim')
        ->whereIn('krs.nim', nimPelengkap())
        ->where(fn ($q) => $q->whereNull('disetujui_oleh')->orWhereColumn('disetujui_oleh', '!=', 'kode_dosen_pa'))
        ->count();

    expect($wali->filter()->count())->toBe(12)
        ->and($wali->countBy()->all())->toBe(['D001' => 4, 'D002' => 4, 'D003' => 4])
        ->and($beda)->toBe(0);
});

test('tagihan registrasi lunas mengikuti biaya prodi dan konsisten sampai pembayaran', function () {
    DB::table('prodi')->where('kode_prodi', '672')->update(['biaya_registrasi' => 1234567.25, 'biaya_bpp' => 1000000.50]);

    $this->seed(PesertaPelengkapSeeder::class);

    $baris = DB::table('tagihan')
        ->join('virtual_account', 'virtual_account.id_tagihan', '=', 'tagihan.id_tagihan')
        ->join('pembayaran', 'pembayaran.id_va', '=', 'virtual_account.id_va')
        ->whereIn('nim', nimPelengkap())
        ->get(['tagihan.*', 'virtual_account.nomor_va', 'virtual_account.nominal', 'virtual_account.status as status_va', 'nominal_bayar']);

    expect($baris)->toHaveCount(12)
        ->and(DB::table('tagihan')->whereIn('nim', nimPelengkap())->count())->toBe(12);

    foreach ($baris as $t) {
        $detail = DB::table('tagihan_detail')->where('id_tagihan', $t->id_tagihan)->sum('nominal');

        expect(round((float) $t->total_tagihan, 2))->toBe(2234567.75)
            ->and(round((float) $detail, 2))->toBe(2234567.75)
            ->and(round((float) $t->nominal, 2))->toBe(2234567.75)
            ->and(round((float) $t->nominal_bayar, 2))->toBe(2234567.75)
            ->and($t->jenis)->toBe('REGISTRASI')
            ->and($t->status)->toBe('LUNAS')
            ->and($t->tgl_lunas)->not->toBeNull()
            ->and($t->status_va)->toBe('TERBAYAR')
            ->and($t->no_tagihan)->toBe("INV/{$t->id_periode}/{$t->nim}/R/1")
            ->and($t->nomor_va)->toBe('8808'.str_pad((string) $t->id_tagihan, 12, '0', STR_PAD_LEFT));
    }
});

test('prodi tanpa biaya tidak menghasilkan tagihan', function () {
    DB::table('prodi')->update(['biaya_registrasi' => 0, 'biaya_bpp' => 0]);
    $awal = DB::table('tagihan')->count();

    $this->seed(PesertaPelengkapSeeder::class);

    expect(nimPelengkap())->toHaveCount(12)->and(DB::table('tagihan')->count())->toBe($awal);
});

test('data dari seeder versi pertama dilengkapi saat dijalankan ulang', function () {
    $this->seed(PesertaPelengkapSeeder::class);
    $nim = nimPelengkap();
    $id = DB::table('tagihan')->whereIn('nim', $nim)->pluck('id_tagihan');
    DB::table('pembayaran')->whereIn('id_va', DB::table('virtual_account')->whereIn('id_tagihan', $id)->pluck('id_va'))->delete();
    DB::table('virtual_account')->whereIn('id_tagihan', $id)->delete();
    DB::table('tagihan_detail')->whereIn('id_tagihan', $id)->delete();
    DB::table('tagihan')->whereIn('id_tagihan', $id)->delete();
    DB::table('krs')->whereIn('nim', $nim)->update(['disetujui_oleh' => null]);
    DB::table('mahasiswa')->whereIn('nim', $nim)->update(['kode_dosen_pa' => null]);

    $this->seed(PesertaPelengkapSeeder::class);

    expect(DB::table('tagihan')->whereIn('nim', $nim)->where('status', 'LUNAS')->count())->toBe(12)
        ->and(DB::table('mahasiswa')->whereIn('nim', $nim)->whereNull('kode_dosen_pa')->count())->toBe(0)
        ->and(DB::table('krs')->whereIn('nim', $nim)->whereNull('disetujui_oleh')->count())->toBe(0);
});

test('tagihan yang dibatalkan admin tidak dibuat ulang', function () {
    $this->seed(PesertaPelengkapSeeder::class);
    DB::table('tagihan')->where('nim', '672025901')->update(['status' => 'BATAL']);

    $this->seed(PesertaPelengkapSeeder::class);

    expect(DB::table('tagihan')->where('nim', '672025901')->count())->toBe(1);
});

test('dosen wali yang diganti admin tidak ditimpa saat dijalankan ulang', function () {
    $this->seed(PesertaPelengkapSeeder::class);
    DB::table('mahasiswa')->where('nim', '672025901')->update(['kode_dosen_pa' => 'D003']);

    $this->seed(PesertaPelengkapSeeder::class);

    expect(DB::table('mahasiswa')->where('nim', '672025901')->value('kode_dosen_pa'))->toBe('D003');
});
