<?php

namespace App\Http\Controllers\Api\Dosen;

use App\Http\Controllers\Controller;
use App\Support\DosenProfil;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class KelasController extends Controller
{
    /**
     * Daftar kelas yang diampu dosen pada periode akademik aktif.
     *
     * ASUMSI KOLOM (sesuaikan dengan migration): kelas.kode_dosen, kelas.id_periode,
     * kelas.nama_kelas, matakuliah.nama_mk.
     */
    public function index(Request $request): JsonResponse
    {
        $dosen = DosenProfil::findByAkun((int) $request->user()->id_akun);

        if ($dosen === null) {
            return response()->json(['message' => 'Profil dosen tidak ditemukan.'], Response::HTTP_NOT_FOUND);
        }

        $periodeAktif = DB::table('periode_akademik')->where('is_aktif', true)->first();

        if ($periodeAktif === null) {
            return response()->json(['data' => [], 'periode_aktif' => null]);
        }

        $rows = DB::table('kelas')
            ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
            ->where('kelas.kode_dosen', $dosen->kode_dosen)
            ->where('kelas.id_periode', $periodeAktif->id_periode)
            ->select([
                'kelas.id_kelas',
                'kelas.nama_kelas',
                'matakuliah.kode_mk',
                'matakuliah.nama_mk',
                'matakuliah.sks',
                DB::raw('(SELECT COUNT(*) FROM krs WHERE krs.id_kelas = kelas.id_kelas AND krs.status = \'DISETUJUI\') AS jumlah_mahasiswa'),
            ])
            ->orderBy('matakuliah.nama_mk')
            ->get();

        return response()->json([
            'data' => $rows,
            'periode_aktif' => [
                'tahun_ajaran' => $periodeAktif->tahun_ajaran,
                'tipe_semester' => $periodeAktif->tipe_semester,
            ],
        ]);
    }

    /**
     * Detail satu kelas beserta daftar mahasiswa yang KRS-nya disetujui.
     */
    public function show(Request $request, int $idKelas): JsonResponse
    {
        $dosen = DosenProfil::findByAkun((int) $request->user()->id_akun);

        $kelas = DB::table('kelas')
            ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
            ->where('kelas.id_kelas', $idKelas)
            ->where('kelas.kode_dosen', $dosen?->kode_dosen)
            ->select(['kelas.id_kelas', 'kelas.nama_kelas', 'matakuliah.kode_mk', 'matakuliah.nama_mk', 'matakuliah.sks'])
            ->first();

        if ($kelas === null) {
            return response()->json(['message' => 'Kelas tidak ditemukan.'], Response::HTTP_NOT_FOUND);
        }

        $mahasiswa = DB::table('krs')
            ->join('mahasiswa', 'mahasiswa.nim', '=', 'krs.nim')
            ->where('krs.id_kelas', $idKelas)
            ->where('krs.status', 'DISETUJUI')
            ->select(['mahasiswa.nim', 'mahasiswa.nama', 'mahasiswa.angkatan'])
            ->orderBy('mahasiswa.nim')
            ->get();

        return response()->json(['data' => ['kelas' => $kelas, 'mahasiswa' => $mahasiswa]]);
    }
}