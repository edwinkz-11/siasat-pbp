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
                'mahasiswa.id_prodi',
                'mahasiswa.nama',
                'mahasiswa.status_akademik',
                'prodi.nama_prodi',
                'prodi.sks_min_lulus',
                'prodi.biaya_registrasi',
                'prodi.biaya_bpp',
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

        $selesai = $registrasi !== null && $registrasi->status === 'SELESAI';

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
            'semester_ke' => $selesai ? (int) $registrasi->semester_ke : null,
            'beban_sks_maks' => $selesai ? (int) $registrasi->beban_sks_maks : null,
        ];
    }

    public static function formatPeriodeLabel(object $periode): string
    {
        $semester = ucfirst(strtolower((string) $periode->tipe_semester));

        return "{$semester} {$periode->tahun_ajaran}";
    }

    /**
     * Map a KRS + grade query row into the standardized grade table item.
     *
     * @return array<string, mixed>
     */
    public static function mapNilaiItem(object $row): array
    {
        $hasNilai = $row->id_nilai !== null;
        $sks = (int) ($hasNilai && $row->sks_snapshot !== null ? $row->sks_snapshot : $row->mk_sks);
        $nilaiHuruf = null;
        $bobot = null;
        $ak = null;

        if ($hasNilai) {
            $nilaiHuruf = $row->nilai_huruf_snapshot ?? $row->nilai_huruf;
            $bobot = round((float) ($row->bobot_snapshot ?? $row->skala_bobot ?? 0), 2);
            $ak = round($sks * $bobot, 2);
        }

        return [
            'id_krs' => (int) $row->id_krs,
            'kode_mk' => $row->kode_mk,
            'nama_mk' => $row->nama_mk,
            'jenis_ambil' => $row->jenis_ambil,
            'sks' => $sks,
            'nilai_huruf' => $nilaiHuruf,
            'bobot' => $bobot,
            'ak' => $ak,
        ];
    }
}

