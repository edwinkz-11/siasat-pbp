<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * Ringkasan untuk halaman Home Admin.
 */
class DasborController extends Controller
{
    private const TERBARU = 5;

    public function show(): JsonResponse
    {
        $periode = DB::table('periode_akademik')->where('is_aktif', true)->first();
        $idPeriode = $periode === null ? 0 : (int) $periode->id_periode;

        $tagihan = DB::table('tagihan')
            ->where('id_periode', $idPeriode)
            ->selectRaw('status, count(*) as jumlah, sum(total_tagihan) as nominal')
            ->groupBy('status')
            ->get()
            ->keyBy('status');
        $ringkasTagihan = fn (string $status): array => [
            'jumlah' => (int) ($tagihan[$status]->jumlah ?? 0),
            'nominal' => round((float) ($tagihan[$status]->nominal ?? 0), 2),
        ];

        $kkm = DB::table('pengajuan_kkm')->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return response()->json([
            'data' => [
                'periode' => $periode === null ? null : [
                    'id_periode' => $idPeriode,
                    'label' => $periode->tahun_ajaran.' '.$periode->tipe_semester,
                ],
                'jumlah' => [
                    'mahasiswa' => DB::table('mahasiswa')->count(),
                    'dosen' => DB::table('dosen')->count(),
                    'matakuliah' => DB::table('matakuliah')->count(),
                    'kelas' => DB::table('kelas')->where('id_periode', $idPeriode)->count(),
                ],
                'krs_diajukan' => DB::table('krs')
                    ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
                    ->where('kelas.id_periode', $idPeriode)
                    ->where('krs.status', 'DIAJUKAN')
                    ->count(),
                'mahasiswa_tanpa_wali' => DB::table('mahasiswa')
                    ->where('status_akademik', 'AKTIF')
                    ->whereNull('kode_dosen_pa')
                    ->count(),
                // Kelas yang masih punya peserta disetujui tanpa nilai.
                'kelas_belum_dinilai' => DB::table('krs')
                    ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
                    ->leftJoin('nilai', 'nilai.id_krs', '=', 'krs.id_krs')
                    ->where('kelas.id_periode', $idPeriode)
                    ->where('krs.status', 'DISETUJUI')
                    ->whereNull('nilai.id_nilai')
                    ->distinct()
                    ->count('krs.id_kelas'),
                'tagihan' => [
                    'lunas' => $ringkasTagihan('LUNAS'),
                    'belum_lunas' => $ringkasTagihan('BELUM_LUNAS'),
                ],
                'kkm' => [
                    'diajukan' => (int) ($kkm['DIAJUKAN'] ?? 0),
                    'disetujui' => (int) ($kkm['DISETUJUI'] ?? 0),
                    'ditolak' => (int) ($kkm['DITOLAK'] ?? 0),
                ],
                'pembayaran_terbaru' => $this->pembayaranTerbaru(),
                'pengajuan_terbaru' => $this->pengajuanTerbaru(),
            ],
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function pembayaranTerbaru(): array
    {
        return DB::table('pembayaran')
            ->join('virtual_account', 'virtual_account.id_va', '=', 'pembayaran.id_va')
            ->join('tagihan', 'tagihan.id_tagihan', '=', 'virtual_account.id_tagihan')
            ->join('mahasiswa', 'mahasiswa.nim', '=', 'tagihan.nim')
            ->orderByDesc('pembayaran.waktu_bayar')
            ->orderByDesc('pembayaran.id_pembayaran')
            ->limit(self::TERBARU)
            ->get(['pembayaran.id_pembayaran', 'mahasiswa.nim', 'mahasiswa.nama', 'pembayaran.nominal_bayar', 'pembayaran.waktu_bayar', 'pembayaran.channel'])
            ->map(fn (object $row): array => [
                'id_pembayaran' => (int) $row->id_pembayaran,
                'nim' => $row->nim,
                'nama' => $row->nama,
                'nominal' => (float) $row->nominal_bayar,
                'waktu_bayar' => $row->waktu_bayar,
                'channel' => $row->channel,
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function pengajuanTerbaru(): array
    {
        return DB::table('pengajuan_kkm')
            ->join('mahasiswa', 'mahasiswa.nim', '=', 'pengajuan_kkm.nim')
            ->orderByDesc('pengajuan_kkm.id_pengajuan')
            ->limit(self::TERBARU)
            ->get(['pengajuan_kkm.id_pengajuan', 'mahasiswa.nim', 'mahasiswa.nama', 'pengajuan_kkm.nama_kegiatan', 'pengajuan_kkm.status', 'pengajuan_kkm.created_at'])
            ->map(fn (object $row): array => [
                'id_pengajuan' => (int) $row->id_pengajuan,
                'nim' => $row->nim,
                'nama' => $row->nama,
                'nama_kegiatan' => $row->nama_kegiatan,
                'status' => $row->status,
                'created_at' => $row->created_at,
            ])
            ->all();
    }
}
