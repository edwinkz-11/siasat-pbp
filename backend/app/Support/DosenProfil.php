<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class DosenProfil
{
    public static function findByAkun(int $idAkun): ?object
    {
        return DB::table('dosen')
            ->where('id_akun', $idAkun)
            ->select(['kode_dosen', 'nidn', 'nama_dosen'])
            ->first();
    }

    public static function mengampuKelas(string $kodeDosen, int $idKelas): bool
    {
        return DB::table('dosen_kelas')
            ->where('id_kelas', $idKelas)
            ->where('kode_dosen', $kodeDosen)
            ->exists();
    }
}