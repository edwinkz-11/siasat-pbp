<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class PengajuanKkmKembar
{
    /** Isian formulir yang menentukan dua pengajuan sebagai kegiatan yang sama. */
    private const KOLOM = ['jenis_kegiatan', 'kegiatan', 'posisi', 'nama_kegiatan', 'waktu_kegiatan', 'kategori'];

    /**
     * Apakah mahasiswa ini punya pengajuan lain yang sama pada salah satu status.
     *
     * @param  array<string, mixed>  $isian
     * @param  list<string>  $status
     */
    public static function ada(string $nim, array $isian, array $status, ?int $kecuali = null): bool
    {
        $kunci = self::kunci($isian);

        return DB::table('pengajuan_kkm')
            ->where('nim', $nim)
            ->whereIn('status', $status)
            ->when($kecuali !== null, fn ($query) => $query->where('id_pengajuan', '!=', $kecuali))
            ->get(self::KOLOM)
            ->contains(fn (object $row): bool => self::kunci((array) $row) === $kunci);
    }

    /**
     * Beda huruf besar, spasi ganda, dan karakter tak terlihat diabaikan.
     *
     * @param  array<string, mixed>  $isian
     * @return list<string>
     */
    private static function kunci(array $isian): array
    {
        return array_map(function (string $kolom) use ($isian): string {
            $teks = preg_replace('/\p{Cf}+/u', '', (string) $isian[$kolom]);
            $teks = preg_replace('/[\s\p{Z}]+/u', ' ', (string) $teks);

            return mb_strtolower(trim((string) $teks));
        }, self::KOLOM);
    }
}
