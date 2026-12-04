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
}