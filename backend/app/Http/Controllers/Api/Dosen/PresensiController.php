<?php

namespace App\Http\Controllers\Api\Dosen;

use App\Http\Controllers\Controller;
use App\Support\DosenProfil;
use App\Support\PeriodeKelas;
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

        $periode = PeriodeKelas::aktif($idKelas);

        if ($periode === null) {
            return $this->periodeTidakAktif();
        }

        $mulai = substr((string) $periode->tgl_mulai, 0, 10);
        $selesai = substr((string) $periode->tgl_selesai, 0, 10);
        $rentang = "Tanggal pertemuan harus di antara {$mulai} dan {$selesai}.";

        $validated = $request->validate([
            'pertemuan_ke' => ['required', 'integer', 'min:1', 'max:32'],
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$mulai, 'before_or_equal:'.$selesai],
            'materi' => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal.date_format' => 'Tanggal pertemuan tidak valid.',
            'tanggal.after_or_equal' => $rentang,
            'tanggal.before_or_equal' => $rentang,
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

        $pertemuan = $this->findPertemuan($idKelas, $idPertemuan);

        if ($pertemuan === null) {
            return $this->pertemuanTidakDitemukan();
        }

        if (PeriodeKelas::aktif($idKelas) === null) {
            return $this->periodeTidakAktif();
        }

        // Presensi yang sudah ditutup tidak boleh diubah sebelum dibuka kembali.
        if ($pertemuan->presensi_ditutup_at !== null) {
            return response()->json([
                'message' => 'Presensi pertemuan ini sudah ditutup. Buka kembali sebelum mengubah.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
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
     * Rekap kehadiran per mahasiswa untuk satu kelas (semua pertemuan).
     */
    public function rekap(Request $request, int $idKelas): JsonResponse
    {
        if (! $this->kelasMilikDosen($request, $idKelas)) {
            return $this->kelasTidakDitemukan();
        }

        $idPertemuan = DB::table('pertemuan')
            ->where('id_kelas', $idKelas)
            ->pluck('id_pertemuan')
            ->all();

        $totalPertemuan = count($idPertemuan);

        // Satu kolom hitung per status. Daftar STATUS berasal dari konstanta, bukan input pengguna.
        $kolomHitung = array_map(
            fn (string $status): string => "COALESCE(SUM(presensi.status = '{$status}'), 0) AS ".strtolower($status),
            self::STATUS,
        );

        $rows = DB::table('krs')
            ->join('mahasiswa', 'mahasiswa.nim', '=', 'krs.nim')
            ->leftJoin('presensi', function ($join) use ($idPertemuan): void {
                $join->on('presensi.id_krs', '=', 'krs.id_krs')
                    ->whereIn('presensi.id_pertemuan', $idPertemuan);
            })
            ->where('krs.id_kelas', $idKelas)
            ->where('krs.status', 'DISETUJUI')
            ->groupBy('krs.id_krs', 'mahasiswa.nim', 'mahasiswa.nama')
            ->orderBy('mahasiswa.nim')
            ->selectRaw('krs.id_krs, mahasiswa.nim, mahasiswa.nama, '.implode(', ', $kolomHitung))
            ->get()
            ->map(function ($row) use ($totalPertemuan): array {
                $data = [
                    'id_krs' => (int) $row->id_krs,
                    'nim' => $row->nim,
                    'nama' => $row->nama,
                ];

                foreach (self::STATUS as $status) {
                    $kolom = strtolower($status);
                    $data[$kolom] = (int) $row->{$kolom};
                }

                $data['persen_hadir'] = $totalPertemuan > 0
                    ? round($data['hadir'] / $totalPertemuan * 100, 1)
                    : 0;

                return $data;
            })
            ->values();

        return response()->json([
            'data' => [
                'total_pertemuan' => $totalPertemuan,
                'mahasiswa' => $rows,
            ],
        ]);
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

        // Menutup tetap boleh, supaya jendela yang tertinggal terbuka di periode lama bisa dirapikan.
        if (isset($data['presensi_dibuka_at']) && PeriodeKelas::aktif($idKelas) === null) {
            return $this->periodeTidakAktif();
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

    private function periodeTidakAktif(): JsonResponse
    {
        return response()->json([
            'message' => 'Kelas di luar periode aktif tidak dapat diubah presensinya.',
        ], Response::HTTP_UNPROCESSABLE_ENTITY);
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
