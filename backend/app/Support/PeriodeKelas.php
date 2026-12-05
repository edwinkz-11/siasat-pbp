<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class PeriodeKelas
{
    /** Periode tempat kelas ini berada, bila periodenya sedang aktif. */
    public static function aktif(int $idKelas): ?object
    {
        return DB::table('kelas')
            ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'kelas.id_periode')
            ->where('kelas.id_kelas', $idKelas)
            ->where('periode_akademik.is_aktif', true)
            ->first(['periode_akademik.tgl_mulai', 'periode_akademik.tgl_selesai']);
    }
}
