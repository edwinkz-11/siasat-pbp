<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Shared read helpers for the authenticated student's profile and active period banner.
 */
class MahasiswaProfil
{
    public static function findByAkun(int $idAkun): ?object
    {
        return DB::table('mahasiswa')
            ->join('prodi', 'prodi.id_prodi', '=', 'mahasiswa.id_prodi')
            ->join('fakultas', 'fakultas.id_fakultas', '=', 'prodi.id_fakultas')
            ->leftJoin('dosen', 'dosen.kode_dosen', '=', 'mahasiswa.kode_dosen_pa')
            ->where('mahasiswa.id_akun', $idAkun)
            ->select([
                'mahasiswa.nim',
                'mahasiswa.nama',
                'prodi.nama_prodi',
                'prodi.sks_min_lulus',
                'fakultas.nama_fakultas',
                'dosen.nama_dosen as nama_dosen_pa',
            ])
            ->first();
    }

    /**
     * Build active-period header summary fields shared across student pages.
     *
     * @return array<string, mixed>
     */
    public static function ringkasanBanner(object $mahasiswa): array
    {
        $periodeAktif = DB::table('periode_akademik')
            ->where('is_aktif', true)
            ->first();

        $registrasi = $periodeAktif === null
            ? null
            : DB::table('registrasi_ulang')
                ->where('nim', $mahasiswa->nim)
                ->where('id_periode', $periodeAktif->id_periode)
                ->first();

        return [
            'nim' => $mahasiswa->nim,
            'nama' => $mahasiswa->nama,
            'nama_fakultas' => $mahasiswa->nama_fakultas,
            'nama_prodi' => $mahasiswa->nama_prodi,
            'nama_dosen_pa' => $mahasiswa->nama_dosen_pa,
            'periode_aktif' => $periodeAktif === null ? null : [
                'id_periode' => (int) $periodeAktif->id_periode,
                'tahun_ajaran' => $periodeAktif->tahun_ajaran,
                'tipe_semester' => $periodeAktif->tipe_semester,
            ],
            'semester_ke' => $registrasi !== null ? (int) $registrasi->semester_ke : null,
            'beban_sks_maks' => $registrasi !== null ? (int) $registrasi->beban_sks_maks : null,
        ];
    }

    public static function formatPeriodeLabel(object $periode): string
    {
        $semester = ucfirst(strtolower((string) $periode->tipe_semester));

        return "{$semester} {$periode->tahun_ajaran}";
    }
}

