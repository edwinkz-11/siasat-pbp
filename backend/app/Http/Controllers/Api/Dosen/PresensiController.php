<?php

namespace App\Http\Controllers\Api\Dosen;

use App\Http\Controllers\Controller;
use App\Support\DosenProfil;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class PresensiController extends Controller
{
    private const STATUS = ['HADIR', 'IZIN', 'SAKIT', 'ALPA'];

    /**
     * Daftar mahasiswa kelas beserta status presensi pada satu pertemuan.
     * Query: ?pertemuan_ke=1
     */
    public function index(Request $request, int $idKelas): JsonResponse
    {
        if (! $this->kelasMilikDosen($request, $idKelas)) {
            return response()->json(['message' => 'Kelas tidak ditemukan.'], Response::HTTP_NOT_FOUND);
        }

        $pertemuanKe = (int) $request->query('pertemuan_ke', 1);

        $rows = DB::table('krs')
            ->join('mahasiswa', 'mahasiswa.nim', '=', 'krs.nim')
            ->leftJoin('presensi', function ($join) use ($pertemuanKe): void {
                $join->on('presensi.id_krs', '=', 'krs.id_krs')
                    ->where('presensi.pertemuan_ke', '=', $pertemuanKe);
            })
            ->where('krs.id_kelas', $idKelas)
            ->where('krs.status', 'DISETUJUI')
            ->select(['krs.id_krs', 'mahasiswa.nim', 'mahasiswa.nama', 'presensi.status', 'presensi.tanggal'])
            ->orderBy('mahasiswa.nim')
            ->get();

        return response()->json([
            'data' => ['pertemuan_ke' => $pertemuanKe, 'mahasiswa' => $rows],
        ]);
    }

    /**
     * Simpan presensi satu pertemuan.
     * Body: { "pertemuan_ke": 1, "tanggal": "2026-12-04",
     *         "presensi": [ { "id_krs": 1, "status": "HADIR" }, ... ] }
     */
    public function update(Request $request, int $idKelas): JsonResponse
    {
        if (! $this->kelasMilikDosen($request, $idKelas)) {
            return response()->json(['message' => 'Kelas tidak ditemukan.'], Response::HTTP_NOT_FOUND);
        }

        $validated = $request->validate([
            'pertemuan_ke' => ['required', 'integer', 'min:1', 'max:32'],
            'tanggal' => ['required', 'date'],
            'presensi' => ['required', 'array', 'min:1'],
            'presensi.*.id_krs' => ['required', 'integer'],
            'presensi.*.status' => ['required', 'string', Rule::in(self::STATUS)],
        ]);

        $idKrsKelas = DB::table('krs')
            ->where('id_kelas', $idKelas)
            ->where('status', 'DISETUJUI')
            ->pluck('id_krs')
            ->all();

        foreach ($validated['presensi'] as $item) {
            if (! in_array((int) $item['id_krs'], $idKrsKelas, true)) {
                return response()->json([
                    'message' => 'Ada mahasiswa yang bukan peserta kelas ini.',
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        DB::transaction(function () use ($validated, $idKelas): void {
            foreach ($validated['presensi'] as $item) {
                DB::table('presensi')->updateOrInsert(
                    ['id_krs' => (int) $item['id_krs'], 'pertemuan_ke' => $validated['pertemuan_ke']],
                    [
                        'id_kelas' => $idKelas,
                        'tanggal' => $validated['tanggal'],
                        'status' => $item['status'],
                        'updated_at' => now(),
                    ],
                );
            }
        });

        return response()->json(['message' => 'Presensi berhasil disimpan.']);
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