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
    // ASUMSI: sesuaikan dengan nilai kolom presensi.status di database.
    private const STATUS = ['HADIR', 'IZIN', 'SAKIT', 'ALPA'];

    /**
     * Daftar pertemuan satu kelas beserta jumlah mahasiswa hadir.
     */
    public function index(Request $request, int $idKelas): JsonResponse
    {
        if (! $this->kelasMilikDosen($request, $idKelas)) {
            return $this->kelasTidakDitemukan();
        }

        $rows = DB::table('pertemuan')
            ->where('id_kelas', $idKelas)
            ->select([
                'id_pertemuan',
                'pertemuan_ke',
                'tanggal',
                'materi',
                'presensi_dibuka_at',
                'presensi_ditutup_at',
                DB::raw('(SELECT COUNT(*) FROM presensi WHERE presensi.id_pertemuan = pertemuan.id_pertemuan AND presensi.status = \'HADIR\') AS jumlah_hadir'),
            ])
            ->orderBy('pertemuan_ke')
            ->get();

        return response()->json(['data' => $rows]);
    }

    /**
     * Buat pertemuan baru.
     * Body: { "pertemuan_ke": 1, "tanggal": "2026-12-04", "materi": "Pengantar" }
     */
    public function storePertemuan(Request $request, int $idKelas): JsonResponse
    {
        if (! $this->kelasMilikDosen($request, $idKelas)) {
            return $this->kelasTidakDitemukan();
        }

        $validated = $request->validate([
            'pertemuan_ke' => ['required', 'integer', 'min:1', 'max:32'],
            'tanggal' => ['required', 'date'],
            'materi' => ['nullable', 'string', 'max:255'],
        ]);

        $sudahAda = DB::table('pertemuan')
            ->where('id_kelas', $idKelas)
            ->where('pertemuan_ke', $validated['pertemuan_ke'])
            ->exists();

        if ($sudahAda) {
            return response()->json([
                'message' => 'Pertemuan ke-'.$validated['pertemuan_ke'].' sudah ada.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $id = DB::table('pertemuan')->insertGetId([
            'id_kelas' => $idKelas,
            'pertemuan_ke' => $validated['pertemuan_ke'],
            'tanggal' => $validated['tanggal'],
            'materi' => $validated['materi'] ?? null,
        ], 'id_pertemuan');

        return response()->json([
            'message' => 'Pertemuan berhasil dibuat.',
            'data' => ['id_pertemuan' => $id],
        ], Response::HTTP_CREATED);
    }

    /**
     * Daftar mahasiswa beserta status presensi pada satu pertemuan.
     */
    public function show(Request $request, int $idKelas, int $idPertemuan): JsonResponse
    {
        if (! $this->kelasMilikDosen($request, $idKelas)) {
            return $this->kelasTidakDitemukan();
        }

        $pertemuan = $this->findPertemuan($idKelas, $idPertemuan);

        if ($pertemuan === null) {
            return $this->pertemuanTidakDitemukan();
        }

        $rows = DB::table('krs')
            ->join('mahasiswa', 'mahasiswa.nim', '=', 'krs.nim')
            ->leftJoin('presensi', function ($join) use ($idPertemuan): void {
                $join->on('presensi.id_krs', '=', 'krs.id_krs')
                    ->where('presensi.id_pertemuan', '=', $idPertemuan);
            })
            ->where('krs.id_kelas', $idKelas)
            ->where('krs.status', 'DISETUJUI')
            ->select(['krs.id_krs', 'mahasiswa.nim', 'mahasiswa.nama', 'presensi.status', 'presensi.waktu_presensi'])
            ->orderBy('mahasiswa.nim')
            ->get();

        return response()->json(['data' => ['pertemuan' => $pertemuan, 'mahasiswa' => $rows]]);
    }

    /**
     * Simpan presensi satu pertemuan.
     * Body: { "presensi": [ { "id_krs": 1, "status": "HADIR" }, ... ] }
     */
    public function update(Request $request, int $idKelas, int $idPertemuan): JsonResponse
    {
        if (! $this->kelasMilikDosen($request, $idKelas)) {
            return $this->kelasTidakDitemukan();
        }

        if ($this->findPertemuan($idKelas, $idPertemuan) === null) {
            return $this->pertemuanTidakDitemukan();
        }

        $validated = $request->validate([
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

        DB::transaction(function () use ($validated, $idPertemuan): void {
            foreach ($validated['presensi'] as $item) {
                $kunci = ['id_pertemuan' => $idPertemuan, 'id_krs' => (int) $item['id_krs']];
                $ada = DB::table('presensi')->where($kunci)->exists();

                if ($ada) {
                    DB::table('presensi')->where($kunci)->update([
                        'status' => $item['status'],
                        'waktu_presensi' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    DB::table('presensi')->insert($kunci + [
                        'status' => $item['status'],
                        'waktu_presensi' => now(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });

        return response()->json(['message' => 'Presensi berhasil disimpan.']);
    }

    /**
     * Buka jendela presensi untuk satu pertemuan.
     */
    public function buka(Request $request, int $idKelas, int $idPertemuan): JsonResponse
    {
        return $this->ubahJendela($request, $idKelas, $idPertemuan, [
            'presensi_dibuka_at' => now(),
            'presensi_ditutup_at' => null,
        ], 'Presensi dibuka.');
    }

    /**
     * Tutup jendela presensi untuk satu pertemuan.
     */
    public function tutup(Request $request, int $idKelas, int $idPertemuan): JsonResponse
    {
        return $this->ubahJendela($request, $idKelas, $idPertemuan, [
            'presensi_ditutup_at' => now(),
        ], 'Presensi ditutup.');
    }

    private function ubahJendela(Request $request, int $idKelas, int $idPertemuan, array $data, string $pesan): JsonResponse
    {
        if (! $this->kelasMilikDosen($request, $idKelas)) {
            return $this->kelasTidakDitemukan();
        }

        if ($this->findPertemuan($idKelas, $idPertemuan) === null) {
            return $this->pertemuanTidakDitemukan();
        }

        DB::table('pertemuan')->where('id_pertemuan', $idPertemuan)->update($data);

        return response()->json(['message' => $pesan]);
    }

    private function findPertemuan(int $idKelas, int $idPertemuan): ?object
    {
        return DB::table('pertemuan')
            ->where('id_pertemuan', $idPertemuan)
            ->where('id_kelas', $idKelas)
            ->first();
    }

    private function kelasMilikDosen(Request $request, int $idKelas): bool
    {
        $dosen = DosenProfil::findByAkun((int) $request->user()->id_akun);

        return $dosen !== null && DosenProfil::mengampuKelas($dosen->kode_dosen, $idKelas);
    }

    private function kelasTidakDitemukan(): JsonResponse
    {
        return response()->json(['message' => 'Kelas tidak ditemukan.'], Response::HTTP_NOT_FOUND);
    }

    private function pertemuanTidakDitemukan(): JsonResponse
    {
        return response()->json(['message' => 'Pertemuan tidak ditemukan.'], Response::HTTP_NOT_FOUND);
    }
}