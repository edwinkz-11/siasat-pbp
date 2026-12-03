<?php

namespace App\Http\Controllers\Api\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Support\MahasiswaProfil;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class HasilStudiController extends Controller
{
    /**
     * Return student banner info, academic periods, and study results for the selected period.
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
        $selectedPeriode = $this->resolvePeriode($request, $periodes, $mahasiswa->nim);

        if ($request->query('id_periode') !== null && $selectedPeriode === null) {
            return response()->json([
                'message' => 'Periode akademik tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        $summary = $selectedPeriode === null
            ? $this->emptySummary()
            : $this->loadHasilStudi($mahasiswa->nim, $selectedPeriode);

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
                ...$summary,
            ],
        ]);
    }

    /**
     * Export study results for the selected period as Kartu Hasil Studi PDF.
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
        $selectedPeriode = $this->resolvePeriode($request, $periodes, $mahasiswa->nim);

        if ($selectedPeriode === null) {
            return response()->json([
                'message' => 'Periode akademik tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        $summary = $this->loadHasilStudi($mahasiswa->nim, $selectedPeriode);

        if (! $summary['has_nilai']) {
            return response()->json([
                'message' => 'Belum ada nilai pada periode ini.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $periodeLabel = MahasiswaProfil::formatPeriodeLabel($selectedPeriode);
        $logoPath = resource_path('images/uksw-logo-gray.png');
        $logoBase64 = is_file($logoPath) ? base64_encode((string) file_get_contents($logoPath)) : null;

        $pdf = Pdf::loadView('pdf.hasil-studi', [
            'mahasiswa' => $mahasiswa,
            'periodeLabel' => $periodeLabel,
            'items' => $summary['items'],
            'totalSks' => $summary['total_sks'],
            'ips' => $summary['ips'],
            'logoBase64' => $logoBase64,
        ])->setPaper('a4', 'portrait');

        $filename = sprintf(
            'kartu-hasil-studi-%s-%s.pdf',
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
            ])
            ->get();
    }

    private function resolvePeriode(Request $request, Collection $periodes, string $nim): ?object
    {
        $requestedId = $request->query('id_periode');

        if ($requestedId !== null) {
            if (! ctype_digit((string) $requestedId)) {
                return null;
            }

            return $periodes->firstWhere('id_periode', (int) $requestedId);
        }

        $gradedPeriodeIds = DB::table('nilai')
            ->join('krs', 'krs.id_krs', '=', 'nilai.id_krs')
            ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
            ->where('krs.nim', $nim)
            ->where('krs.status', 'DISETUJUI')
            ->distinct()
            ->pluck('kelas.id_periode')
            ->map(fn ($id): int => (int) $id)
            ->all();

        // Default to the latest period that already has grades for this student.
        $latestGraded = $periodes->first(
            fn (object $periode): bool => in_array((int) $periode->id_periode, $gradedPeriodeIds, true)
        );

        return $latestGraded
            ?? $periodes->firstWhere('is_aktif', true)
            ?? $periodes->firstWhere('is_aktif', 1)
            ?? $periodes->first();
    }

    /**
     * @return array<string, mixed>
     */
    private function emptySummary(): array
    {
        return [
            'items' => [],
            'matakuliah_count' => 0,
            'total_sks' => 0,
            'total_ak' => 0.0,
            'ips' => 0.0,
            'has_nilai' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function loadHasilStudi(string $nim, object $periode): array
    {
        $rows = DB::table('krs')
            ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
            ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
            ->leftJoin('nilai', 'nilai.id_krs', '=', 'krs.id_krs')
            ->leftJoin('skala_nilai', 'skala_nilai.nilai_huruf', '=', 'nilai.nilai_huruf')
            ->where('krs.nim', $nim)
            ->where('kelas.id_periode', $periode->id_periode)
            ->where('krs.status', 'DISETUJUI')
            ->orderBy('matakuliah.kode_mk')
            ->orderBy('kelas.kode_kelas')
            ->select([
                'krs.id_krs',
                'krs.jenis_ambil',
                'matakuliah.kode_mk',
                'matakuliah.nama_mk',
                'matakuliah.sks as mk_sks',
                'nilai.id_nilai',
                'nilai.nilai_huruf',
                'nilai.nilai_huruf_snapshot',
                'nilai.bobot_snapshot',
                'nilai.sks_snapshot',
                'skala_nilai.bobot as skala_bobot',
            ])
            ->get();

        $totalSks = 0;
        $gradedSks = 0;
        $totalAk = 0.0;
        $hasNilai = false;

        $items = $rows->map(function (object $row) use (&$totalSks, &$gradedSks, &$totalAk, &$hasNilai): array {
            $itemHasNilai = $row->id_nilai !== null;
            $sks = (int) ($itemHasNilai && $row->sks_snapshot !== null ? $row->sks_snapshot : $row->mk_sks);
            $totalSks += $sks;

            $nilaiHuruf = null;
            $bobot = null;
            $ak = null;

            if ($itemHasNilai) {
                $hasNilai = true;
                $nilaiHuruf = $row->nilai_huruf_snapshot ?? $row->nilai_huruf;
                $bobot = round((float) ($row->bobot_snapshot ?? $row->skala_bobot ?? 0), 2);
                $ak = round($sks * $bobot, 2);
                $gradedSks += $sks;
                $totalAk += $ak;
            }

            return [
                'id_krs' => (int) $row->id_krs,
                'kode_mk' => $row->kode_mk,
                'nama_mk' => $row->nama_mk,
                'jenis_ambil' => $row->jenis_ambil,
                'sks' => $sks,
                'nilai_huruf' => $nilaiHuruf,
                'bobot' => $bobot,
                'ak' => $ak,
            ];
        })->values()->all();

        $totalAk = round($totalAk, 2);
        $ips = $gradedSks > 0 ? round($totalAk / $gradedSks, 2) : 0.0;

        return [
            'items' => $items,
            'matakuliah_count' => count($items),
            'total_sks' => $totalSks,
            'total_ak' => $totalAk,
            'ips' => $ips,
            'has_nilai' => $hasNilai,
        ];
    }
}

