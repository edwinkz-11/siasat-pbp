<?php

namespace App\Http\Controllers\Api\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Support\MahasiswaProfil;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class RekapPembayaranController extends Controller
{
    /**
     * List filtered payment recap summary and transactions for the authenticated student.
     */
    public function index(Request $request): JsonResponse
    {
        $mahasiswa = MahasiswaProfil::findByAkun((int) $request->user()->id_akun);

        if ($mahasiswa === null) {
            return response()->json([
                'message' => 'Profil mahasiswa tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        $filters = $this->validateFilters($request);
        $periodes = $this->listPeriodes();
        $selectedPeriode = null;

        if ($filters['id_periode'] !== null) {
            $selectedPeriode = $periodes->firstWhere('id_periode', $filters['id_periode']);

            if ($selectedPeriode === null) {
                return response()->json([
                    'message' => 'Periode akademik tidak ditemukan.',
                ], Response::HTTP_NOT_FOUND);
            }
        }

        $recap = $this->buildRecap($mahasiswa->nim, $filters);

        return response()->json([
            'data' => [
                'mahasiswa' => MahasiswaProfil::ringkasanBanner($mahasiswa),
                'periodes' => $periodes->map(fn (object $periode): array => [
                    'id_periode' => (int) $periode->id_periode,
                    'tahun_ajaran' => $periode->tahun_ajaran,
                    'tipe_semester' => $periode->tipe_semester,
                    'label' => MahasiswaProfil::formatPeriodeLabel($periode),
                ])->values(),
                'filter_labels' => [
                    'periode' => $this->formatPeriodeFilterLabel($selectedPeriode, $filters),
                    'status' => $this->formatStatusFilterLabel($filters['status']),
                ],
                'summary' => $recap['summary'],
                'items' => $recap['items'],
            ],
        ]);
    }

    /**
     * Export filtered payment recap as PDF.
     */
    public function pdf(Request $request): Response
    {
        $mahasiswa = MahasiswaProfil::findByAkun((int) $request->user()->id_akun);

        if ($mahasiswa === null) {
            return response()->json([
                'message' => 'Profil mahasiswa tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        $filters = $this->validateFilters($request);
        $periodes = $this->listPeriodes();
        $selectedPeriode = null;

        if ($filters['id_periode'] !== null) {
            $selectedPeriode = $periodes->firstWhere('id_periode', $filters['id_periode']);

            if ($selectedPeriode === null) {
                return response()->json([
                    'message' => 'Periode akademik tidak ditemukan.',
                ], Response::HTTP_NOT_FOUND);
            }
        }

        $recap = $this->buildRecap($mahasiswa->nim, $filters);

        if ($recap['items'] === []) {
            return response()->json([
                'message' => 'Belum ada transaksi pembayaran pada filter ini.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $now = now()->locale('id');
        $sequence = (int) ($recap['items'][0]['id_tagihan'] ?? 1);
        $nomorDokumen = sprintf('REKAP/%s/%06d', $now->format('Y/m'), $sequence);

        $logoPath = resource_path('images/uksw-logo-gray.png');
        $logoBase64 = is_file($logoPath) ? base64_encode((string) file_get_contents($logoPath)) : null;

        $pdf = Pdf::loadView('pdf.rekap-pembayaran', [
            'nomorDokumen' => $nomorDokumen,
            'mahasiswa' => $mahasiswa,
            'periodeLabel' => $this->formatPeriodeFilterLabel($selectedPeriode, $filters),
            'statusLabel' => $this->formatStatusFilterLabel($filters['status']),
            'items' => $recap['items'],
            'summary' => $recap['summary'],
            'signatureDate' => $now->translatedFormat('j F Y'),
            'printedAt' => $now->translatedFormat('j F Y, H.i'),
            'logoBase64' => $logoBase64,
        ])->setPaper('a4', 'portrait');

        $dompdf = $pdf->getDomPDF();
        $dompdf->render();
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('Helvetica', 'normal');
        $canvas->page_text(
            $canvas->get_width() - 104,
            $canvas->get_height() - 40,
            'Halaman {PAGE_NUM} dari {PAGE_COUNT}',
            $font,
            7.5,
            [0.27, 0.27, 0.27],
        );

        return $pdf->download("rekap-pembayaran-{$mahasiswa->nim}.pdf");
    }

    /**
     * @return array{id_periode: ?int, bulan: ?string, dari_tanggal: ?string, sampai_tanggal: ?string, status: ?string}
     */
    private function validateFilters(Request $request): array
    {
        $validated = $request->validate([
            'id_periode' => ['nullable', 'integer', 'min:1'],
            'bulan' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'dari_tanggal' => ['nullable', 'date_format:Y-m-d'],
            'sampai_tanggal' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari_tanggal'],
            'status' => ['nullable', Rule::in(['LUNAS', 'BELUM_LUNAS'])],
        ], [
            'bulan.regex' => 'Format bulan harus YYYY-MM.',
            'dari_tanggal.date_format' => 'Format tanggal mulai tidak valid.',
            'sampai_tanggal.date_format' => 'Format tanggal akhir tidak valid.',
            'sampai_tanggal.after_or_equal' => 'Sampai tanggal tidak boleh lebih awal dari Dari tanggal.',
            'status.in' => 'Pilihan status tidak valid.',
        ]);

        return [
            'id_periode' => isset($validated['id_periode']) ? (int) $validated['id_periode'] : null,
            'bulan' => $validated['bulan'] ?? null,
            'dari_tanggal' => $validated['dari_tanggal'] ?? null,
            'sampai_tanggal' => $validated['sampai_tanggal'] ?? null,
            'status' => $validated['status'] ?? null,
        ];
    }

    private function listPeriodes(): Collection
    {
        return DB::table('periode_akademik')
            ->orderByDesc('tgl_mulai')
            ->orderByDesc('id_periode')
            ->select(['id_periode', 'tahun_ajaran', 'tipe_semester'])
            ->get();
    }

    /**
     * @param  array{id_periode: ?int, bulan: ?string, dari_tanggal: ?string, sampai_tanggal: ?string, status: ?string}  $filters
     * @return array{summary: array{total_tagihan: float, sudah_dibayar: float, belum_dibayar: float}, items: list<array<string, mixed>>}
     */
    private function buildRecap(string $nim, array $filters): array
    {
        $query = DB::table('tagihan')
            ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'tagihan.id_periode')
            ->where('tagihan.nim', $nim)
            ->where('tagihan.status', '!=', 'BATAL')
            ->select(
                'tagihan.id_tagihan',
                'tagihan.id_periode',
                'tagihan.jenis',
                'tagihan.total_tagihan',
                'tagihan.status',
                'tagihan.tgl_lunas',
                'tagihan.created_at',
                'periode_akademik.tahun_ajaran',
                'periode_akademik.tipe_semester',
            )
            ->orderByDesc('tagihan.id_tagihan');

        if ($filters['id_periode'] !== null) {
            $query->where('tagihan.id_periode', $filters['id_periode']);
        }

        if ($filters['status'] !== null) {
            $query->where('tagihan.status', $filters['status']);
        }

        $tagihanRows = $query->get();

        if ($tagihanRows->isEmpty()) {
            return [
                'summary' => [
                    'total_tagihan' => 0.0,
                    'sudah_dibayar' => 0.0,
                    'belum_dibayar' => 0.0,
                ],
                'items' => [],
            ];
        }

        $tagihanIds = $tagihanRows->pluck('id_tagihan')->all();

        $paymentsByTagihan = DB::table('pembayaran')
            ->join('virtual_account', 'virtual_account.id_va', '=', 'pembayaran.id_va')
            ->whereIn('virtual_account.id_tagihan', $tagihanIds)
            ->orderByDesc('pembayaran.waktu_bayar')
            ->orderByDesc('pembayaran.id_pembayaran')
            ->select(
                'virtual_account.id_tagihan',
                'virtual_account.bank',
                'pembayaran.waktu_bayar',
                'pembayaran.nominal_bayar',
                'pembayaran.channel',
            )
            ->get()
            ->unique('id_tagihan')
            ->keyBy('id_tagihan');

        $activeVaByTagihan = DB::table('virtual_account')
            ->whereIn('id_tagihan', $tagihanIds)
            ->where('status', 'AKTIF')
            ->orderByDesc('id_va')
            ->select('id_tagihan', 'bank')
            ->get()
            ->unique('id_tagihan')
            ->keyBy('id_tagihan');

        [$rangeStart, $rangeEnd] = $this->resolveDateRange($filters);

        $items = [];
        $totalTagihan = 0.0;
        $sudahDibayar = 0.0;
        $belumDibayar = 0.0;

        foreach ($tagihanRows as $row) {
            $payment = $paymentsByTagihan->get($row->id_tagihan);
            $activeVa = $activeVaByTagihan->get($row->id_tagihan);
            $isLunas = $row->status === 'LUNAS';

            $rawDate = $payment?->waktu_bayar ?? ($isLunas ? ($row->tgl_lunas ?? $row->created_at) : $row->created_at);
            $parsedDate = $rawDate ? Carbon::parse($rawDate) : null;

            if (! $this->withinDateRange($parsedDate, $rangeStart, $rangeEnd)) {
                continue;
            }

            $nominalTagihan = (float) $row->total_tagihan;
            $nominal = $isLunas && $payment !== null
                ? (float) $payment->nominal_bayar
                : $nominalTagihan;

            $totalTagihan += $nominalTagihan;
            if ($isLunas) {
                $sudahDibayar += $nominal;
            } else {
                $belumDibayar += $nominalTagihan;
            }

            $items[] = [
                'id_tagihan' => (int) $row->id_tagihan,
                'tanggal_raw' => $parsedDate?->toDateTimeString(),
                'tanggal_pendek' => $parsedDate ? $parsedDate->copy()->locale('id')->translatedFormat('j M Y') : '-',
                'tanggal_panjang' => $parsedDate ? $parsedDate->copy()->locale('id')->translatedFormat('j F Y') : '-',
                'jenis' => $row->jenis,
                'jenis_label' => $this->formatJenisLabel((string) $row->jenis),
                'nominal' => $nominal,
                'metode' => $this->formatMetode($payment, $activeVa),
                'status' => $row->status,
                'status_label' => $isLunas ? 'Lunas' : 'Belum lunas',
            ];
        }

        // Order transactions newest-first by effective date, keeping id_tagihan desc as tie-breaker.
        usort($items, static fn (array $a, array $b): int => strcmp((string) ($b['tanggal_raw'] ?? ''), (string) ($a['tanggal_raw'] ?? ''))
            ?: ($b['id_tagihan'] <=> $a['id_tagihan']));

        return [
            'summary' => [
                'total_tagihan' => $totalTagihan,
                'sudah_dibayar' => $sudahDibayar,
                'belum_dibayar' => $belumDibayar,
            ],
            'items' => $items,
        ];
    }

    /**
     * @param  array{bulan: ?string, dari_tanggal: ?string, sampai_tanggal: ?string}  $filters
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    private function resolveDateRange(array $filters): array
    {
        if ($filters['bulan'] !== null) {
            $month = Carbon::createFromFormat('Y-m', $filters['bulan']);

            return [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()];
        }

        $start = $filters['dari_tanggal'] !== null
            ? Carbon::createFromFormat('Y-m-d', $filters['dari_tanggal'])->startOfDay()
            : null;
        $end = $filters['sampai_tanggal'] !== null
            ? Carbon::createFromFormat('Y-m-d', $filters['sampai_tanggal'])->endOfDay()
            : null;

        return [$start, $end];
    }

    private function withinDateRange(?Carbon $date, ?Carbon $start, ?Carbon $end): bool
    {
        if ($start === null && $end === null) {
            return true;
        }

        if ($date === null) {
            return false;
        }

        if ($start !== null && $date->lt($start)) {
            return false;
        }

        if ($end !== null && $date->gt($end)) {
            return false;
        }

        return true;
    }

    private function formatJenisLabel(string $jenis): string
    {
        return match ($jenis) {
            'REGISTRASI' => 'Registrasi ulang',
            'PELUNASAN' => 'Pelunasan',
            default => ucfirst(strtolower(str_replace('_', ' ', $jenis))),
        };
    }

    private function formatMetode(?object $payment, ?object $activeVa): string
    {
        if ($payment !== null) {
            if (! empty($payment->bank)) {
                return "Virtual Account ({$payment->bank})";
            }

            $channel = (string) ($payment->channel ?? '');
            if ($channel === 'DEMO_VA' || $channel === 'SIMULATOR') {
                return 'Virtual Account (SIMULATOR)';
            }

            if (str_starts_with($channel, 'VA_')) {
                $bank = str_replace('_', ' ', substr($channel, 3));

                return "Virtual Account ({$bank})";
            }

            if ($channel !== '') {
                $label = ucwords(strtolower(str_replace('_', ' ', $channel)));

                return "Virtual Account ({$label})";
            }
        }

        if ($activeVa !== null && ! empty($activeVa->bank)) {
            return "Virtual Account ({$activeVa->bank})";
        }

        return '-';
    }

    /**
     * @param  array{bulan: ?string, dari_tanggal: ?string, sampai_tanggal: ?string}  $filters
     */
    private function formatPeriodeFilterLabel(?object $selectedPeriode, array $filters): string
    {
        $base = $selectedPeriode !== null
            ? MahasiswaProfil::formatPeriodeLabel($selectedPeriode)
            : 'Semua periode';

        if ($filters['bulan'] !== null) {
            $bulanLabel = Carbon::createFromFormat('Y-m', $filters['bulan'])
                ->locale('id')
                ->translatedFormat('M Y');

            return "{$base} ({$bulanLabel})";
        }

        if ($filters['dari_tanggal'] !== null || $filters['sampai_tanggal'] !== null) {
            $dari = $filters['dari_tanggal'] !== null
                ? Carbon::createFromFormat('Y-m-d', $filters['dari_tanggal'])->locale('id')->translatedFormat('j M Y')
                : '...';
            $sampai = $filters['sampai_tanggal'] !== null
                ? Carbon::createFromFormat('Y-m-d', $filters['sampai_tanggal'])->locale('id')->translatedFormat('j M Y')
                : '...';

            return "{$base} ({$dari} - {$sampai})";
        }

        return $base;
    }

    private function formatStatusFilterLabel(?string $status): string
    {
        return match ($status) {
            'LUNAS' => 'Lunas',
            'BELUM_LUNAS' => 'Belum lunas',
            default => 'Semua status',
        };
    }
}

