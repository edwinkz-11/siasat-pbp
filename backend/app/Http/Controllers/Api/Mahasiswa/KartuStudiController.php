<?php

namespace App\Http\Controllers\Api\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KelasRequest;
use App\Support\MahasiswaProfil;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class KartuStudiController extends Controller
{
    /**
     * Return student banner info, academic periods, and study card courses for the selected period.
     */
    public function index(Request $request): JsonResponse
    {
        $mahasiswa = MahasiswaProfil::findByAkun((int) $request->user()->id_akun);

        if ($mahasiswa === null) {
            return response()->json([
                'message' => 'Profil mahasiswa tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        $periodes = $this->listPeriodes();
        $selectedPeriode = $this->resolvePeriode($request, $periodes);

        if ($request->query('id_periode') !== null && $selectedPeriode === null) {
            return response()->json([
                'message' => 'Periode akademik tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        $items = $selectedPeriode === null
            ? collect()
            : $this->loadKrsItems($mahasiswa->nim, $selectedPeriode);

        $totalSks = $items
            ->filter(fn (array $item): bool => $item['status'] !== 'DITOLAK')
            ->sum('sks');

        $approvedSks = $items
            ->filter(fn (array $item): bool => $item['status'] === 'DISETUJUI')
            ->sum('sks');

        return response()->json([
            'data' => [
                'mahasiswa' => MahasiswaProfil::ringkasanBanner($mahasiswa),
                'periodes' => $periodes->map(fn (object $periode): array => [
                    'id_periode' => (int) $periode->id_periode,
                    'tahun_ajaran' => $periode->tahun_ajaran,
                    'tipe_semester' => $periode->tipe_semester,
                    'label' => MahasiswaProfil::formatPeriodeLabel($periode),
                    'is_aktif' => (bool) $periode->is_aktif,
                ])->values(),
                'selected_id_periode' => $selectedPeriode !== null ? (int) $selectedPeriode->id_periode : null,
                'items' => $items->values(),
                'total_sks' => $totalSks,
                'approved_count' => $items->where('status', 'DISETUJUI')->count(),
                'approved_sks' => $approvedSks,
            ],
        ]);
    }

    /**
     * Delete a course entry from the student's study card when the KRS window is still open and ungraded.
     */
    public function destroy(Request $request, int $idKrs): JsonResponse
    {
        $mahasiswa = MahasiswaProfil::findByAkun((int) $request->user()->id_akun);

        if ($mahasiswa === null) {
            return response()->json([
                'message' => 'Profil mahasiswa tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        $row = DB::table('krs')
            ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
            ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'kelas.id_periode')
            ->where('krs.id_krs', $idKrs)
            ->where('krs.nim', $mahasiswa->nim)
            ->select([
                'krs.id_krs',
                'krs.status',
                'periode_akademik.krs_buka',
                'periode_akademik.krs_tutup',
            ])
            ->first();

        if ($row === null) {
            return response()->json([
                'message' => 'Data kartu studi tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        if (! in_array($row->status, ['DIAJUKAN', 'DISETUJUI'], true)) {
            return response()->json([
                'message' => 'Matakuliah dengan status ini tidak dapat dihapus.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (! $this->isKrsOpen($row)) {
            return response()->json([
                'message' => 'Masa pengisian KRS untuk periode ini sudah ditutup.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (DB::table('nilai')->where('id_krs', $idKrs)->exists()) {
            return response()->json([
                'message' => 'Matakuliah yang sudah memiliki nilai tidak dapat dihapus.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        // Cek dan hapus dalam satu transaksi, supaya presensi tidak bisa masuk di sela keduanya.
        $terhapus = DB::transaction(function () use ($idKrs): bool {
            if (DB::table('presensi')->where('id_krs', $idKrs)->exists()) {
                return false;
            }

            DB::table('krs')->where('id_krs', $idKrs)->delete();

            return true;
        });

        if (! $terhapus) {
            return response()->json([
                'message' => 'Matakuliah yang sudah memiliki presensi tidak dapat dihapus.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'message' => 'Matakuliah berhasil dihapus dari kartu studi.',
        ]);
    }

    /**
     * Export approved courses for the selected period as Kartu Studi Tetap PDF.
     */
    public function pdf(Request $request): Response
    {
        $mahasiswa = MahasiswaProfil::findByAkun((int) $request->user()->id_akun);

        if ($mahasiswa === null) {
            return response()->json([
                'message' => 'Profil mahasiswa tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        $periodes = $this->listPeriodes();
        $selectedPeriode = $this->resolvePeriode($request, $periodes);

        if ($selectedPeriode === null) {
            return response()->json([
                'message' => 'Periode akademik tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        $approvedItems = $this->loadKrsItems($mahasiswa->nim, $selectedPeriode, onlyApproved: true);

        if ($approvedItems->isEmpty()) {
            return response()->json([
                'message' => 'Belum ada matakuliah berstatus disetujui pada periode ini.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $periodeLabel = MahasiswaProfil::formatPeriodeLabel($selectedPeriode);
        $logoPath = resource_path('images/uksw-logo-gray.png');
        $logoBase64 = is_file($logoPath) ? base64_encode((string) file_get_contents($logoPath)) : null;

        $pdf = Pdf::loadView('pdf.kartu-studi', [
            'mahasiswa' => $mahasiswa,
            'periodeLabel' => $periodeLabel,
            'items' => $approvedItems,
            'totalSks' => $approvedItems->sum('sks'),
            'logoBase64' => $logoBase64,
        ])->setPaper('a4', 'portrait');

        $filename = sprintf(
            'kartu-studi-tetap-%s-%s.pdf',
            $mahasiswa->nim,
            Str::slug($periodeLabel),
        );

        return $pdf->download($filename);
    }

    private function listPeriodes(): Collection
    {
        return DB::table('periode_akademik')
            ->orderByDesc('tgl_mulai')
            ->orderByDesc('id_periode')
            ->select([
                'id_periode',
                'tahun_ajaran',
                'tipe_semester',
                'is_aktif',
                'krs_buka',
                'krs_tutup',
            ])
            ->get();
    }

    private function resolvePeriode(Request $request, Collection $periodes): ?object
    {
        $requestedId = $request->query('id_periode');

        if ($requestedId !== null) {
            if (! is_string($requestedId) || ! ctype_digit($requestedId)) {
                return null;
            }

            return $periodes->firstWhere('id_periode', (int) $requestedId);
        }

        return $periodes->firstWhere('is_aktif', true)
            ?? $periodes->firstWhere('is_aktif', 1)
            ?? $periodes->first();
    }

    private function isKrsOpen(object $periode): bool
    {
        $now = now();

        return $now->between(
            Carbon::parse($periode->krs_buka),
            Carbon::parse($periode->krs_tutup),
        );
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function loadKrsItems(string $nim, object $periode, bool $onlyApproved = false): Collection
    {
        $query = DB::table('krs')
            ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
            ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
            ->where('krs.nim', $nim)
            ->where('kelas.id_periode', $periode->id_periode);

        if ($onlyApproved) {
            $query->where('krs.status', 'DISETUJUI');
        } else {
            $query->where('krs.status', '!=', 'BATAL');
        }

        $rows = $query
            ->orderBy('matakuliah.kode_mk')
            ->orderBy('kelas.kode_kelas')
            ->select([
                'krs.id_krs',
                'krs.id_kelas',
                'krs.jenis_ambil',
                'krs.status',
                'krs.keterangan',
                'matakuliah.kode_mk',
                'matakuliah.nama_mk',
                'matakuliah.sks',
                'kelas.kode_kelas',
            ])
            ->get();

        if ($rows->isEmpty()) {
            return collect();
        }

        $kelasIds = $rows->pluck('id_kelas')->unique()->all();
        $krsIds = $rows->pluck('id_krs')->all();

        $dosenByKelas = DB::table('dosen_kelas')
            ->join('dosen', 'dosen.kode_dosen', '=', 'dosen_kelas.kode_dosen')
            ->whereIn('dosen_kelas.id_kelas', $kelasIds)
            ->orderByRaw("CASE WHEN dosen_kelas.peran = 'KOORDINATOR' THEN 0 ELSE 1 END")
            ->orderBy('dosen.nama_dosen')
            ->select(['dosen_kelas.id_kelas', 'dosen.nama_dosen'])
            ->get()
            ->groupBy('id_kelas');

        $jadwalByKelas = DB::table('jadwal_kelas')
            ->join('ruang', 'ruang.id_ruang', '=', 'jadwal_kelas.id_ruang')
            ->whereIn('jadwal_kelas.id_kelas', $kelasIds)
            ->orderBy('jadwal_kelas.hari')
            ->orderBy('jadwal_kelas.jam_mulai')
            ->select([
                'jadwal_kelas.id_kelas',
                'jadwal_kelas.hari',
                'jadwal_kelas.jam_mulai',
                'jadwal_kelas.jam_selesai',
                'ruang.kode_ruang',
            ])
            ->get()
            ->groupBy('id_kelas');

        $nilaiKrsIds = DB::table('nilai')
            ->whereIn('id_krs', $krsIds)
            ->pluck('id_krs')
            ->flip();

        $krsOpen = $this->isKrsOpen($periode);

        return $rows->map(function (object $row) use ($dosenByKelas, $jadwalByKelas, $nilaiKrsIds, $krsOpen): array {
            $dosen = ($dosenByKelas->get($row->id_kelas) ?? collect())
                ->pluck('nama_dosen')
                ->values()
                ->all();

            $jadwal = ($jadwalByKelas->get($row->id_kelas) ?? collect())
                ->map(fn (object $item): array => [
                    'hari' => (int) $item->hari,
                    'hari_nama' => KelasRequest::HARI[(int) $item->hari] ?? '',
                    'jam_mulai' => substr((string) $item->jam_mulai, 0, 5),
                    'jam_selesai' => substr((string) $item->jam_selesai, 0, 5),
                    'kode_ruang' => $item->kode_ruang,
                ])
                ->values()
                ->all();

            return [
                'id_krs' => (int) $row->id_krs,
                'kode_mk' => $row->kode_mk,
                'nama_mk' => $row->nama_mk,
                'kode_kelas' => $row->kode_kelas,
                'jenis_ambil' => $row->jenis_ambil,
                'sks' => (int) $row->sks,
                'status' => $row->status,
                'keterangan' => $row->keterangan,
                'dosen' => $dosen,
                'jadwal' => $jadwal,
                'can_hapus' => $krsOpen
                    && in_array($row->status, ['DIAJUKAN', 'DISETUJUI'], true)
                    && ! $nilaiKrsIds->has($row->id_krs),
            ];
        });
    }
}

