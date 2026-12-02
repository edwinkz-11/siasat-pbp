<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

test('creates all 26 srs tables with expected columns', function (string $table, array $columns) {
    expect(Schema::hasTable($table))->toBeTrue();
    expect(Schema::hasColumns($table, $columns))->toBeTrue();
})->with([
    'akun' => ['akun', ['id_akun', 'username', 'email', 'password_hash', 'role', 'is_aktif', 'last_login', 'created_at']],
    'password_reset_token' => ['password_reset_token', ['id_token', 'id_akun', 'token_hash', 'expired_at', 'used_at', 'created_at']],
    'fakultas' => ['fakultas', ['id_fakultas', 'kode_fakultas', 'nama_fakultas']],
    'prodi' => ['prodi', ['id_prodi', 'id_fakultas', 'kode_prodi', 'nama_prodi', 'jenjang', 'sks_min_lulus', 'biaya_registrasi', 'biaya_bpp', 'biaya_per_sks']],
    'dosen' => ['dosen', ['kode_dosen', 'id_akun', 'nidn', 'nama_dosen']],
    'mahasiswa' => ['mahasiswa', ['nim', 'id_prodi', 'id_akun', 'kode_dosen_pa', 'nama', 'angkatan', 'status_akademik', 'created_at']],
    'data_administrasi' => ['data_administrasi', ['nim', 'tempat_lahir', 'tanggal_lahir', 'no_kk', 'nik', 'nik_hash', 'no_hp', 'email_kontak', 'no_rekening', 'nama_bank', 'atas_nama_rekening', 'hubungan_pemilik_rekening', 'updated_at']],
    'matakuliah' => ['matakuliah', ['kode_mk', 'id_prodi', 'nama_mk', 'sks', 'sks_teori', 'sks_praktik', 'semester_paket']],
    'periode_akademik' => ['periode_akademik', ['id_periode', 'tahun_ajaran', 'tipe_semester', 'tgl_mulai', 'tgl_selesai', 'reg_ulang_buka', 'reg_ulang_tutup', 'krs_buka', 'krs_tutup', 'is_aktif']],
    'kelas' => ['kelas', ['id_kelas', 'kode_mk', 'id_periode', 'kode_kelas', 'kuota']],
    'dosen_kelas' => ['dosen_kelas', ['id_kelas', 'kode_dosen', 'peran']],
    'ruang' => ['ruang', ['id_ruang', 'kode_ruang', 'nama_ruang', 'kapasitas']],
    'jadwal_kelas' => ['jadwal_kelas', ['id_jadwal', 'id_kelas', 'id_ruang', 'hari', 'jam_mulai', 'jam_selesai']],
    'skala_nilai' => ['skala_nilai', ['nilai_huruf', 'bobot', 'nilai_min', 'nilai_max']],
    'registrasi_ulang' => ['registrasi_ulang', ['id_registrasi', 'nim', 'id_periode', 'semester_ke', 'beban_sks_maks', 'status', 'tgl_registrasi']],
    'krs' => ['krs', ['id_krs', 'nim', 'id_kelas', 'jenis_ambil', 'status', 'disetujui_oleh', 'tgl_persetujuan', 'keterangan', 'tgl_ambil']],
    'nilai' => ['nilai', ['id_nilai', 'id_krs', 'nilai_huruf', 'nilai_angka', 'nilai_huruf_snapshot', 'bobot_snapshot', 'sks_snapshot', 'diinput_oleh', 'updated_at']],
    'pertemuan' => ['pertemuan', ['id_pertemuan', 'id_kelas', 'pertemuan_ke', 'tanggal', 'materi', 'presensi_dibuka_at', 'presensi_ditutup_at']],
    'presensi' => ['presensi', ['id_presensi', 'id_pertemuan', 'id_krs', 'status', 'waktu_presensi']],
    'file_kelas' => ['file_kelas', ['id_file', 'id_kelas', 'nama_file', 'url_file', 'uploaded_at']],
    'tagihan' => ['tagihan', ['id_tagihan', 'nim', 'id_periode', 'jenis', 'no_tagihan', 'jatuh_tempo', 'total_tagihan', 'status', 'tgl_lunas', 'created_at']],
    'tagihan_detail' => ['tagihan_detail', ['id_detail', 'id_tagihan', 'nama_komponen', 'nominal']],
    'virtual_account' => ['virtual_account', ['id_va', 'id_tagihan', 'nomor_va', 'nominal', 'expired_at', 'status', 'created_at']],
    'pembayaran' => ['pembayaran', ['id_pembayaran', 'id_va', 'waktu_bayar', 'nominal_bayar', 'channel', 'ref_bank', 'created_at']],
    'kategori_keaktifan' => ['kategori_keaktifan', ['id_kategori', 'nama_kategori']],
    'keaktifan_mahasiswa' => ['keaktifan_mahasiswa', ['id_keaktifan', 'nim', 'id_kategori', 'nama_kegiatan', 'tanggal_kegiatan', 'poin', 'keterangan', 'created_at']],
    'personal_access_tokens' => ['personal_access_tokens', ['id', 'tokenable_type', 'tokenable_id', 'name', 'token', 'abilities', 'last_used_at', 'expires_at']],
]);

test('enforces srs relational and unique constraints on core academic and payment flow', function () {
    $akunMhsId = DB::table('akun')->insertGetId([
        'username' => '672024178',
        'email' => '672024178@student.uksw.edu',
        'password_hash' => 'hashed-secret',
        'role' => 'MAHASISWA',
        'is_aktif' => true,
    ]);

    $akunDosenId = DB::table('akun')->insertGetId([
        'username' => 'DSN001',
        'email' => 'dosen@uksw.edu',
        'password_hash' => 'hashed-secret',
        'role' => 'DOSEN',
        'is_aktif' => true,
    ]);

    $fakultasId = DB::table('fakultas')->insertGetId([
        'kode_fakultas' => 'FTI',
        'nama_fakultas' => 'Fakultas Teknologi Informasi',
    ]);

    $prodiId = DB::table('prodi')->insertGetId([
        'id_fakultas' => $fakultasId,
        'kode_prodi' => '67',
        'nama_prodi' => 'Teknik Informatika',
        'jenjang' => 'S1',
    ]);

    DB::table('dosen')->insert([
        'kode_dosen' => 'DSN001',
        'id_akun' => $akunDosenId,
        'nidn' => '0601018501',
        'nama_dosen' => 'Angling Kusumandhita Rade',
    ]);

    DB::table('mahasiswa')->insert([
        'nim' => '672024178',
        'id_prodi' => $prodiId,
        'id_akun' => $akunMhsId,
        'kode_dosen_pa' => 'DSN001',
        'nama' => 'Paulus Timothy',
        'angkatan' => 2024,
        'status_akademik' => 'AKTIF',
    ]);

    $periodeId = DB::table('periode_akademik')->insertGetId([
        'tahun_ajaran' => '2026/2027',
        'tipe_semester' => 'GANJIL',
        'tgl_mulai' => '2026-09-01',
        'tgl_selesai' => '2026-12-20',
        'reg_ulang_buka' => '2026-08-01 08:00:00',
        'reg_ulang_tutup' => '2026-08-15 17:00:00',
        'krs_buka' => '2026-08-16 08:00:00',
        'krs_tutup' => '2026-08-25 17:00:00',
        'is_aktif' => true,
    ]);

    DB::table('registrasi_ulang')->insert([
        'nim' => '672024178',
        'id_periode' => $periodeId,
        'semester_ke' => 5,
        'beban_sks_maks' => 24,
        'status' => 'SELESAI',
        'tgl_registrasi' => '2026-08-02 10:00:00',
    ]);

    expect(fn () => DB::table('registrasi_ulang')->insert([
        'nim' => '672024178',
        'id_periode' => $periodeId,
        'semester_ke' => 5,
        'beban_sks_maks' => 24,
        'status' => 'SELESAI',
    ]))->toThrow(QueryException::class);

    DB::table('matakuliah')->insert([
        'kode_mk' => 'TC215',
        'id_prodi' => $prodiId,
        'nama_mk' => 'Pemrograman Berbasis Platform',
        'sks' => 3,
        'sks_teori' => 2,
        'sks_praktik' => 1,
        'semester_paket' => 5,
    ]);

    $kelasId = DB::table('kelas')->insertGetId([
        'kode_mk' => 'TC215',
        'id_periode' => $periodeId,
        'kode_kelas' => 'A',
        'kuota' => 40,
    ]);

    expect(fn () => DB::table('kelas')->insert([
        'kode_mk' => 'TC215',
        'id_periode' => $periodeId,
        'kode_kelas' => 'A',
        'kuota' => 40,
    ]))->toThrow(QueryException::class);

    $krsId = DB::table('krs')->insertGetId([
        'nim' => '672024178',
        'id_kelas' => $kelasId,
        'jenis_ambil' => 'B',
        'status' => 'DISETUJUI',
        'disetujui_oleh' => 'DSN001',
        'tgl_persetujuan' => '2026-08-18 09:00:00',
    ]);

    expect(fn () => DB::table('krs')->insert([
        'nim' => '672024178',
        'id_kelas' => $kelasId,
        'jenis_ambil' => 'B',
        'status' => 'DIAJUKAN',
    ]))->toThrow(QueryException::class);

    expect(fn () => DB::table('prodi')->where('id_prodi', $prodiId)->delete())
        ->toThrow(QueryException::class);

    $tagihanId = DB::table('tagihan')->insertGetId([
        'nim' => '672024178',
        'id_periode' => $periodeId,
        'no_tagihan' => 'TAG-2026-0001',
        'total_tagihan' => 1500000.00,
        'status' => 'BELUM_LUNAS',
    ]);

    $vaId = DB::table('virtual_account')->insertGetId([
        'id_tagihan' => $tagihanId,
        'nomor_va' => '88801672024178',
        'nominal' => 1500000.00,
        'expired_at' => '2026-08-10 23:59:59',
        'status' => 'AKTIF',
    ]);

    DB::table('pembayaran')->insert([
        'id_va' => $vaId,
        'waktu_bayar' => '2026-08-03 11:30:00',
        'nominal_bayar' => 1500000.00,
        'channel' => 'VA_BCA',
        'ref_bank' => 'REF-BANK-001',
    ]);

    expect(fn () => DB::table('pembayaran')->insert([
        'id_va' => $vaId,
        'waktu_bayar' => '2026-08-03 11:31:00',
        'nominal_bayar' => 1500000.00,
        'channel' => 'VA_BCA',
        'ref_bank' => 'REF-BANK-001',
    ]))->toThrow(QueryException::class);

    $pertemuanId = DB::table('pertemuan')->insertGetId([
        'id_kelas' => $kelasId,
        'pertemuan_ke' => 1,
        'tanggal' => '2026-09-02',
        'materi' => 'Pengenalan Laravel & React',
    ]);

    DB::table('presensi')->insert([
        'id_pertemuan' => $pertemuanId,
        'id_krs' => $krsId,
        'status' => 'HADIR',
        'waktu_presensi' => '2026-09-02 08:05:00',
    ]);

    expect(fn () => DB::table('presensi')->insert([
        'id_pertemuan' => $pertemuanId,
        'id_krs' => $krsId,
        'status' => 'IZIN',
    ]))->toThrow(QueryException::class);

    DB::table('dosen_kelas')->insert([
        'id_kelas' => $kelasId,
        'kode_dosen' => 'DSN001',
        'peran' => 'KOORDINATOR',
    ]);

    expect(fn () => DB::table('dosen_kelas')->insert([
        'id_kelas' => $kelasId,
        'kode_dosen' => 'DSN001',
        'peran' => 'ANGGOTA',
    ]))->toThrow(QueryException::class);

    $encryptedPlaceholder = str_repeat('x', 240);
    DB::table('data_administrasi')->insert([
        'nim' => '672024178',
        'no_kk' => $encryptedPlaceholder,
        'nik' => $encryptedPlaceholder,
        'nik_hash' => hash('sha256', '3373010101040001'),
        'no_rekening' => $encryptedPlaceholder,
    ]);

    expect(DB::table('data_administrasi')->where('nim', '672024178')->value('nik'))
        ->toHaveLength(240);
});
