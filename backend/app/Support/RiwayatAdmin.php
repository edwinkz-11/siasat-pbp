<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Catatan perubahan yang dilakukan Admin. Isi request tidak disimpan supaya kata sandi tidak ikut.
 */
class RiwayatAdmin
{
    private const MODUL = [
        'akun' => 'Akun', 'dosen' => 'Dosen', 'fakultas' => 'Fakultas', 'kategori-keaktifan' => 'Kategori keaktifan',
        'keaktifan' => 'Keaktifan', 'kelas' => 'Kelas', 'krs' => 'KRS', 'mahasiswa' => 'Mahasiswa', 'matakuliah' => 'Mata kuliah',
        'nilai' => 'Nilai', 'pengajuan-kkm' => 'Pengajuan KKM', 'periode' => 'Periode', 'prodi' => 'Program studi',
        'ruang' => 'Ruang', 'skala-nilai' => 'Skala nilai', 'tagihan' => 'Tagihan',
    ];

    private const TINDAKAN = [
        'store' => 'tambah', 'update' => 'ubah', 'destroy' => 'hapus', 'activate' => 'aktifkan',
        'deactivate' => 'nonaktifkan', 'reset-password' => 'reset password', 'setujui' => 'setujui',
        'tolak' => 'tolak', 'batalkan' => 'batalkan', 'pembayaran' => 'catat pembayaran', 'va' => 'terbitkan VA',
        'koreksi' => 'koreksi', 'tarik' => 'tarik persetujuan',
    ];

    public static function catat(Request $request, string $aksi, ?string $sasaran = null, ?string $keterangan = null): void
    {
        DB::table('riwayat_admin')->insert([
            'username' => (string) $request->user()?->username,
            'aksi' => $aksi,
            'sasaran' => $sasaran === null ? null : mb_substr($sasaran, 0, 100),
            'keterangan' => $keterangan,
            'created_at' => now(),
        ]);
    }

    public static function label(string $aksi): string
    {
        [$modul, $tindakan] = array_pad(explode('.', $aksi, 2), 2, '');

        return (self::MODUL[$modul] ?? $modul).': '.(self::TINDAKAN[$tindakan] ?? $tindakan);
    }
}
