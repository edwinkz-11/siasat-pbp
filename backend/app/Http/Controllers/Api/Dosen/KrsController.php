<?php

namespace App\Http\Controllers\Api\Dosen;

use App\Http\Controllers\Controller;
use App\Support\DosenProfil;
use App\Support\PeriodeKelas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class KrsController extends Controller
{
    // Nilai status sesuai enum di migration krs.
    private const STATUS_MENUNGGU = 'DIAJUKAN';
    private const STATUS_SETUJU = 'DISETUJUI';
    private const STATUS_TOLAK = 'DITOLAK';

    /**
     * Daftar KRS mahasiswa bimbingan (dosen PA) yang menunggu persetujuan.
     */
    public function index(Request $request): JsonResponse
    {
        $dosen = DosenProfil::findByAkun((int) $request->user()->id_akun);

        if ($dosen === null) {
            return response()->json(['message' => 'Profil dosen tidak ditemukan.'], Response::HTTP_NOT_FOUND);
        }

        $rows = DB::table('krs')
            ->join('mahasiswa', 'mahasiswa.nim', '=', 'krs.nim')
            ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
            ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
            ->where('mahasiswa.kode_dosen_pa', $dosen->kode_dosen)
            ->where('krs.status', self::STATUS_MENUNGGU)
            ->select([
                'krs.id_krs',
                'mahasiswa.nim',
                'mahasiswa.nama',
                'matakuliah.kode_mk',
                'matakuliah.nama_mk',
                'matakuliah.sks',
                'krs.status',
            ])
            ->orderBy('mahasiswa.nim')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function setujui(Request $request, int $idKrs): JsonResponse
    {
        return $this->ubahStatus($request, $idKrs, self::STATUS_SETUJU, 'KRS berhasil disetujui.');
    }

    public function tolak(Request $request, int $idKrs): JsonResponse
    {
        return $this->ubahStatus($request, $idKrs, self::STATUS_TOLAK, 'KRS ditolak.');
    }

    private function ubahStatus(Request $request, int $idKrs, string $status, string $pesan): JsonResponse
    {
        $validated = $request->validate([
            'keterangan' => ['nullable', 'string', 'max:100'],
        ]);

        $dosen = DosenProfil::findByAkun((int) $request->user()->id_akun);

        $krs = DB::table('krs')
            ->join('mahasiswa', 'mahasiswa.nim', '=', 'krs.nim')
            ->where('krs.id_krs', $idKrs)
            ->where('mahasiswa.kode_dosen_pa', $dosen?->kode_dosen)
            ->select('krs.id_krs', 'krs.id_kelas', 'krs.status', 'mahasiswa.status_akademik')
            ->first();

        if ($krs === null) {
            return response()->json(['message' => 'KRS tidak ditemukan.'], Response::HTTP_NOT_FOUND);
        }

        if ($krs->status !== self::STATUS_MENUNGGU) {
            return response()->json([
                'message' => 'KRS ini sudah diproses.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($status === self::STATUS_SETUJU && $krs->status_akademik !== 'AKTIF') {
            return response()->json([
                'message' => 'Mahasiswa ini tidak berstatus aktif sehingga KRS tidak dapat disetujui. KRS masih dapat ditolak.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($status === self::STATUS_SETUJU && PeriodeKelas::aktif((int) $krs->id_kelas) === null) {
            return response()->json([
                'message' => 'KRS di luar periode aktif tidak dapat disetujui. KRS masih dapat ditolak.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        // Baris hanya berubah bila masih menunggu, sehingga keputusan yang datang belakangan tidak menimpa.
        $berubah = DB::table('krs')
            ->where('id_krs', $idKrs)
            ->where('status', self::STATUS_MENUNGGU)
            ->update([
                'status' => $status,
                'disetujui_oleh' => $dosen->kode_dosen,
                'tgl_persetujuan' => now(),
                'keterangan' => $validated['keterangan'] ?? null,
            ]);

        if ($berubah === 0) {
            return response()->json([
                'message' => 'KRS ini sudah diproses.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json(['message' => $pesan]);
    }
}