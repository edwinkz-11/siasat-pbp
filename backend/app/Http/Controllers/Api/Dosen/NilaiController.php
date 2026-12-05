<?php

namespace App\Http\Controllers\Api\Dosen;

use App\Http\Controllers\Controller;
use App\Support\DosenProfil;
use App\Support\PeriodeKelas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class NilaiController extends Controller
{
    /**
     * Daftar mahasiswa di satu kelas beserta nilai saat ini.
     */
    public function index(Request $request, int $idKelas): JsonResponse
    {
        if (! $this->kelasMilikDosen($request, $idKelas)) {
            return response()->json(['message' => 'Kelas tidak ditemukan.'], Response::HTTP_NOT_FOUND);
        }

        $rows = DB::table('krs')
            ->join('mahasiswa', 'mahasiswa.nim', '=', 'krs.nim')
            ->leftJoin('nilai', 'nilai.id_krs', '=', 'krs.id_krs')
            ->where('krs.id_kelas', $idKelas)
            ->where('krs.status', 'DISETUJUI')
            ->select(['krs.id_krs', 'mahasiswa.nim', 'mahasiswa.nama', 'nilai.nilai_angka', 'nilai.nilai_huruf'])
            ->orderBy('mahasiswa.nim')
            ->get();

        return response()->json(['data' => $rows]);
    }

    /**
     * Simpan nilai angka; huruf, bobot, dan SKS dihitung otomatis dari skala_nilai dan matakuliah.
     * Body: { "nilai": [ { "id_krs": 1, "nilai_angka": 85.5 }, ... ] }
     */
    public function update(Request $request, int $idKelas): JsonResponse
    {
        if (! $this->kelasMilikDosen($request, $idKelas)) {
            return response()->json(['message' => 'Kelas tidak ditemukan.'], Response::HTTP_NOT_FOUND);
        }

        if (PeriodeKelas::aktif($idKelas) === null) {
            return response()->json([
                'message' => 'Nilai kelas di luar periode aktif tidak dapat diubah.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $validated = $request->validate([
            'nilai' => ['required', 'array', 'min:1'],
            'nilai.*.id_krs' => ['required', 'integer', 'distinct'],
            'nilai.*.nilai_angka' => ['required', 'numeric', 'min:0', 'max:100'],
        ], [
            'nilai.*.id_krs.distinct' => 'Satu mahasiswa hanya boleh muncul sekali dalam satu penyimpanan nilai.',
        ]);

        $dosen = DosenProfil::findByAkun((int) $request->user()->id_akun);

        $idKrsKelas = DB::table('krs')
            ->where('id_kelas', $idKelas)
            ->where('status', 'DISETUJUI')
            ->pluck('id_krs')
            ->all();

        foreach ($validated['nilai'] as $item) {
            if (! in_array((int) $item['id_krs'], $idKrsKelas, true)) {
                return response()->json([
                    'message' => 'Ada mahasiswa yang bukan peserta kelas ini.',
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        $sks = (int) DB::table('kelas')
            ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
            ->where('kelas.id_kelas', $idKelas)
            ->value('matakuliah.sks');

        $skala = DB::table('skala_nilai')->get();

        $hasil = [];
        foreach ($validated['nilai'] as $item) {
            $angka = (float) $item['nilai_angka'];

            // Ambil baris skala dengan nilai_min tertinggi yang masih <= angka.
            $baris = $skala
                ->filter(fn ($s): bool => (float) $s->nilai_min <= $angka)
                ->sortByDesc('nilai_min')
                ->first();

            if ($baris === null) {
                return response()->json([
                    'message' => 'Nilai '.$angka.' tidak ada di skala nilai.',
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            $hasil[] = [(int) $item['id_krs'], $angka, $baris];
        }

        DB::transaction(function () use ($hasil, $sks, $dosen): void {
            foreach ($hasil as [$idKrs, $angka, $baris]) {
                DB::table('nilai')->updateOrInsert(
                    ['id_krs' => $idKrs],
                    [
                        'nilai_angka' => $angka,
                        'nilai_huruf' => $baris->nilai_huruf,
                        'nilai_huruf_snapshot' => $baris->nilai_huruf,
                        'bobot_snapshot' => $baris->bobot,
                        'sks_snapshot' => $sks,
                        'diinput_oleh' => $dosen?->kode_dosen,
                        'updated_at' => now(),
                    ],
                );
            }
        });

        return response()->json(['message' => 'Nilai berhasil disimpan.']);
    }

    private function kelasMilikDosen(Request $request, int $idKelas): bool
    {
        $dosen = DosenProfil::findByAkun((int) $request->user()->id_akun);

        return $dosen !== null && DosenProfil::mengampuKelas($dosen->kode_dosen, $idKelas);
    }
}