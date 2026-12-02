<?php

namespace App\Support;

use Illuminate\Contracts\Database\Query\Builder;

class Pencarian
{
    /**
     * Build a LIKE pattern that matches the term literally, using "!" as the escape character.
     */
    public static function pola(string $kata): string
    {
        return '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], trim($kata)).'%';
    }

    /**
     * Apply a literal "contains" search on the student's NIM and name.
     */
    public static function mahasiswa(Builder $query, string $kata): void
    {
        $pola = self::pola($kata);

        $query->where(function (Builder $where) use ($pola): void {
            $where->whereRaw("mahasiswa.nim like ? escape '!'", [$pola])
                ->orWhereRaw("mahasiswa.nama like ? escape '!'", [$pola]);
        });
    }
}
