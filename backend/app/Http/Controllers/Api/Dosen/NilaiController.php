<?php

namespace App\Http\Controllers\Api\Dosen;

use App\Http\Controllers\Controller;
use App\Support\DosenProfil;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class NilaiController extends Controller
{
    /**
     * Daftar mahasiswa di satu kelas beserta nilai huruf saat ini.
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
            ->select(['krs.id_krs', 'mahasiswa.nim', 'mahasiswa.nama', 'nilai.nilai_huruf'])
            ->orderBy('mahasiswa.nim')
            ->get();

        return response()->json(['data' => $rows]);
    }

    /**
     * Simpan nilai huruf untuk banyak mahasiswa sekaligus.
     * Body: { "nilai": [ { "id_krs": 1, "nilai_huruf": "A" }, ... ] }
     */
    public function update(Request $request, int $idKelas): JsonResponse
    {
        if (! $this->kelasMilikDosen($request, $idKelas)) {
            return response()->json(['message' => 'Kelas tidak ditemukan.'], Response::HTTP_NOT_FOUND);
        }

        $validated = $request->validate([
            'nilai' => ['required', 'array', 'min:1'],
            'nilai.*.id_krs' => ['required', 'integer'],
            'nilai.*.nilai_huruf' => ['required', 'string', Rule::exists('skala_nilai', 'nilai_huruf')],
        ]);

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

        DB::transaction(function () use ($validated): void {
            foreach ($validated['nilai'] as $item) {
                DB::table('nilai')->updateOrInsert(
                    ['id_krs' => (int) $item['id_krs']],
                    ['nilai_huruf' => $item['nilai_huruf']],
                );
            }
        });

        return response()->json(['message' => 'Nilai berhasil disimpan.']);
    }

    private function kelasMilikDosen(Request $request, int $idKelas): bool
    {
        $dosen = DosenProfil::findByAkun((int) $request->user()->id_akun);

        return $dosen !== null && DB::table('kelas')
            ->where('id_kelas', $idKelas)
            ->where('kode_dosen', $dosen->kode_dosen)
            ->exists();
    }
}