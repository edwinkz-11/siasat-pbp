<?php

namespace App\Http\Controllers\Api\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Support\MahasiswaProfil;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class TranskripController extends Controller
{
    /**
     * Return student banner info and cumulative graded transcript items.
     */
    public function index(Request $request): JsonResponse
    {
        $mahasiswa = MahasiswaProfil::findByAkun((int) $request->user()->id_akun);

        if ($mahasiswa === null) {
            return response()->json([
                'message' => 'Profil mahasiswa tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            'data' => [
                'mahasiswa' => MahasiswaProfil::ringkasanBanner($mahasiswa),
                ...$this->loadTranskrip($mahasiswa->nim),
            ],
        ]);
    }

    /**
     * Export cumulative academic transcript as PDF.
     */
    public function pdf(Request $request): Response
    {
        $mahasiswa = MahasiswaProfil::findByAkun((int) $request->user()->id_akun);

        if ($mahasiswa === null) {
            return response()->json([
                'message' => 'Profil mahasiswa tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        $summary = $this->loadTranskrip($mahasiswa->nim);

        if (! $summary['has_nilai']) {
            return response()->json([
                'message' => 'Belum ada nilai pada transkrip.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $logoPath = resource_path('images/uksw-logo-gray.png');
        $logoBase64 = is_file($logoPath) ? base64_encode((string) file_get_contents($logoPath)) : null;

        $pdf = Pdf::loadView('pdf.dokumen-nilai', [
            'docTitle' => 'Transkrip Nilai',
            'mahasiswa' => $mahasiswa,
            'periodeLabel' => null,
            'items' => $summary['items'],
            'totalSks' => $summary['total_sks'],
            'indexLabel' => 'IPK',
            'indexValue' => $summary['ipk'],
            'logoBase64' => $logoBase64,
        ])->setPaper('a4', 'portrait');

        return $pdf->download("transkrip-nilai-{$mahasiswa->nim}.pdf");
    }

    /**
     * Load best graded attempt per course code for the student and compute IPK.
     *
     * @return array<string, mixed>
     */
    private function loadTranskrip(string $nim): array
    {
        $rows = DB::table('krs')
            ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
            ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'kelas.id_periode')
            ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
            ->join('nilai', 'nilai.id_krs', '=', 'krs.id_krs')
            ->leftJoin('skala_nilai', 'skala_nilai.nilai_huruf', '=', 'nilai.nilai_huruf')
            ->where('krs.nim', $nim)
            ->where('krs.status', 'DISETUJUI')
            ->orderBy('matakuliah.kode_mk')
            ->orderByDesc('periode_akademik.tgl_mulai')
            ->orderByDesc('krs.id_krs')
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

        // Rows arrive ordered newest-first per kode_mk, so strict '>' picks highest bobot and breaks ties with the latest attempt.
        $bestByKode = [];

        foreach ($rows as $row) {
            $item = MahasiswaProfil::mapNilaiItem($row);
            $kodeMk = $item['kode_mk'];

            if (! isset($bestByKode[$kodeMk]) || $item['bobot'] > $bestByKode[$kodeMk]['bobot']) {
                $bestByKode[$kodeMk] = $item;
            }
        }

        $items = array_values($bestByKode);
        $totalSks = array_sum(array_column($items, 'sks'));
        $totalAk = round(array_sum(array_column($items, 'ak')), 2);
        $ipk = $totalSks > 0 ? round($totalAk / $totalSks, 2) : 0.0;

        return [
            'items' => $items,
            'total_sks' => $totalSks,
            'total_ak' => $totalAk,
            'ipk' => $ipk,
            'has_nilai' => count($items) > 0,
        ];
    }
}

