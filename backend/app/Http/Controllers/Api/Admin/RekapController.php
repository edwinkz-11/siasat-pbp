<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Support\Pencarian;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rekap pembayaran dan rekap jadwal untuk seluruh mahasiswa dan kelas.
 */
class RekapController extends Controller
{
    private const BARIS_PDF_MAKS = 300;

    private const HARI = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    public function pembayaran(Request $request): JsonResponse
    {
        return response()->json($this->rekapPembayaran($request));
    }

    public function pembayaranPdf(Request $request): Response
    {
        $rekap = $this->rekapPembayaran($request);

        return $this->pdf('pdf.rekap-pembayaran-admin', $rekap, 'rekap-pembayaran.pdf');
    }

    public function jadwal(Request $request): JsonResponse
    {
        return response()->json($this->rekapJadwal($request));
    }

    public function jadwalPdf(Request $request): Response
    {
        return $this->pdf('pdf.rekap-jadwal-admin', $this->rekapJadwal($request), 'rekap-jadwal.pdf');
    }

    /**
     * Cancelled invoices are left out. Amounts are added up in cents so the totals never drift.
     *
     * @return array{data: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    private function rekapPembayaran(Request $request): array
    {
        $request->validate([
            'id_periode' => ['nullable', 'integer', 'exists:periode_akademik,id_periode'],
            'status' => ['nullable', 'in:BELUM_LUNAS,LUNAS'],
            'q' => ['nullable', 'string', 'max:100'],
        ], [
            'id_periode.integer' => 'Periode tidak valid.',
            'id_periode.exists' => 'Periode tidak ditemukan.',
            'status.in' => 'Filter status tidak dikenal.',
            'q.max' => 'Pencarian maksimal :max karakter.',
        ]);

        $query = DB::table('tagihan')
            ->join('mahasiswa', 'mahasiswa.nim', '=', 'tagihan.nim')
            ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'tagihan.id_periode')
            ->leftJoin('virtual_account', function ($join): void {
                $join->on('virtual_account.id_tagihan', '=', 'tagihan.id_tagihan')->where('virtual_account.status', 'TERBAYAR');
            })
            ->leftJoin('pembayaran', 'pembayaran.id_va', '=', 'virtual_account.id_va')
            ->where('tagihan.status', '!=', 'BATAL')
            ->orderByDesc('tagihan.id_periode')
            ->orderBy('mahasiswa.nim')
            ->orderBy('tagihan.id_tagihan')
            ->select(
                'tagihan.id_tagihan', 'tagihan.no_tagihan', 'tagihan.jenis', 'tagihan.total_tagihan', 'tagihan.status',
                'mahasiswa.nim', 'mahasiswa.nama', 'periode_akademik.tahun_ajaran', 'periode_akademik.tipe_semester',
                'pembayaran.waktu_bayar', 'pembayaran.channel',
            );

        if ($request->filled('id_periode')) {
            $query->where('tagihan.id_periode', (int) $request->input('id_periode'));
        }

        if ($request->filled('status')) {
            $query->where('tagihan.status', (string) $request->input('status'));
        }

        if ($request->filled('q')) {
            Pencarian::mahasiswa($query, (string) $request->input('q'));
        }

        $rows = $query->get();
        $jumlahSen = fn (?string $status): int => (int) $rows
            ->filter(fn (object $row): bool => $status === null || $row->status === $status)
            ->sum(fn (object $row): int => (int) round((float) $row->total_tagihan * 100));

        return [
            'data' => $rows->map(fn (object $row): array => [
                'id_tagihan' => (int) $row->id_tagihan,
                'no_tagihan' => $row->no_tagihan,
                'nim' => $row->nim,
                'nama' => $row->nama,
                'periode' => $row->tahun_ajaran.' '.$row->tipe_semester,
                'jenis' => $row->jenis,
                'total_tagihan' => (float) $row->total_tagihan,
                'status' => $row->status,
                'waktu_bayar' => $row->waktu_bayar,
                'channel' => $row->channel,
            ])->all(),
            'meta' => [
                'periode' => $this->labelPeriode($request->input('id_periode')) ?? 'Semua periode',
                'total_tagihan' => $jumlahSen(null) / 100,
                'total_lunas' => $jumlahSen('LUNAS') / 100,
                'total_belum_lunas' => $jumlahSen('BELUM_LUNAS') / 100,
            ],
        ];
    }

    /**
     * One row per weekly meeting. Without a period filter the active period is shown.
     *
     * @return array{data: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    private function rekapJadwal(Request $request): array
    {
        $request->validate([
            'id_periode' => ['nullable', 'integer', 'exists:periode_akademik,id_periode'],
        ], [
            'id_periode.integer' => 'Periode tidak valid.',
            'id_periode.exists' => 'Periode tidak ditemukan.',
        ]);

        $idPeriode = (int) ($request->input('id_periode')
            ?: DB::table('periode_akademik')->where('is_aktif', true)->value('id_periode'));

        $rows = DB::table('jadwal_kelas')
            ->join('kelas', 'kelas.id_kelas', '=', 'jadwal_kelas.id_kelas')
            ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
            ->join('ruang', 'ruang.id_ruang', '=', 'jadwal_kelas.id_ruang')
            ->where('kelas.id_periode', $idPeriode)
            ->orderBy('jadwal_kelas.hari')
            ->orderBy('jadwal_kelas.jam_mulai')
            ->orderBy('kelas.kode_mk')
            ->orderBy('kelas.kode_kelas')
            ->get(['jadwal_kelas.*', 'kelas.kode_mk', 'kelas.kode_kelas', 'matakuliah.nama_mk', 'matakuliah.sks', 'ruang.kode_ruang']);

        $dosen = DB::table('dosen_kelas')
            ->join('dosen', 'dosen.kode_dosen', '=', 'dosen_kelas.kode_dosen')
            ->whereIn('dosen_kelas.id_kelas', $rows->pluck('id_kelas')->all())
            ->orderBy('dosen_kelas.peran')
            ->orderBy('dosen.nama_dosen')
            ->get(['dosen_kelas.id_kelas', 'dosen.nama_dosen'])
            ->groupBy('id_kelas');

        return [
            'data' => $rows->map(fn (object $row): array => [
                'id_jadwal' => (int) $row->id_jadwal,
                'hari' => (int) $row->hari,
                'hari_nama' => self::HARI[(int) $row->hari] ?? '-',
                'jam_mulai' => substr($row->jam_mulai, 0, 5),
                'jam_selesai' => substr($row->jam_selesai, 0, 5),
                'kode_mk' => $row->kode_mk,
                'nama_mk' => $row->nama_mk,
                'kode_kelas' => $row->kode_kelas,
                'sks' => (int) $row->sks,
                'kode_ruang' => $row->kode_ruang,
                'dosen' => ($dosen->get($row->id_kelas) ?? collect())->pluck('nama_dosen')->all(),
            ])->all(),
            'meta' => ['periode' => $this->labelPeriode($idPeriode) ?? 'Belum ada periode aktif'],
        ];
    }

    private function labelPeriode(mixed $idPeriode): ?string
    {
        $periode = $idPeriode ? DB::table('periode_akademik')->where('id_periode', (int) $idPeriode)->first() : null;

        return $periode === null ? null : $periode->tahun_ajaran.' '.$periode->tipe_semester;
    }

    /**
     * @param  array{data: list<array<string, mixed>>, meta: array<string, mixed>}  $rekap
     */
    private function pdf(string $view, array $rekap, string $namaBerkas): Response
    {
        // dompdf boros memori: pada memory_limit 128M, 400 baris bernama panjang sudah gagal dirender.
        if (count($rekap['data']) > self::BARIS_PDF_MAKS) {
            return response()->json([
                'message' => 'Data terlalu banyak untuk satu PDF. Persempit filter (maksimal '.self::BARIS_PDF_MAKS.' baris).',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return Pdf::loadView($view, $rekap + ['dicetak' => now()->locale('id')->translatedFormat('j F Y, H.i')])
            ->setPaper('a4', 'landscape')
            ->download($namaBerkas);
    }
}
