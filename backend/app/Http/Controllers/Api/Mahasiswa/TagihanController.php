<?php

namespace App\Http\Controllers\Api\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Support\MahasiswaProfil;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class TagihanController extends Controller
{
    public const BANKS = ['BRI', 'BCA', 'BNI', 'Mandiri', 'Bank Jateng'];

    private const PREFIX_VA = '8809';

    /**
     * List active-period invoices (excluding cancelled ones) for the authenticated student.
     */
    public function index(Request $request): JsonResponse
    {
        $mahasiswa = MahasiswaProfil::findByAkun((int) $request->user()->id_akun);

        if ($mahasiswa === null) {
            return response()->json([
                'message' => 'Profil mahasiswa tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        $this->kedaluwarsakanVa();

        $summary = MahasiswaProfil::ringkasanBanner($mahasiswa);
        $periodeAktif = $summary['periode_aktif'];

        $items = [];

        if ($periodeAktif !== null) {
            $rows = DB::table('tagihan')
                ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'tagihan.id_periode')
                ->where('tagihan.nim', $mahasiswa->nim)
                ->where('tagihan.id_periode', $periodeAktif['id_periode'])
                ->where('tagihan.status', '!=', 'BATAL')
                ->orderByDesc('tagihan.id_tagihan')
                ->select(
                    'tagihan.*',
                    'periode_akademik.tahun_ajaran',
                    'periode_akademik.tipe_semester',
                )
                ->get();

            $items = $rows->map(fn (object $row): array => $this->formatTagihan($row))->all();
        }

        return response()->json([
            'data' => [
                'mahasiswa' => $summary,
                'items' => $items,
            ],
        ]);
    }

    /**
     * Issue or switch the active virtual account for a chosen bank on an unpaid invoice.
     */
    public function terbitkanVa(Request $request, int $idTagihan): JsonResponse
    {
        $input = $request->validate([
            'bank' => ['required', 'string', Rule::in(self::BANKS)],
        ], [
            'bank.required' => 'Bank wajib dipilih.',
            'bank.in' => 'Pilihan bank tidak tersedia.',
        ]);

        $mahasiswa = MahasiswaProfil::findByAkun((int) $request->user()->id_akun);

        if ($mahasiswa === null) {
            return response()->json([
                'message' => 'Profil mahasiswa tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        $this->kedaluwarsakanVa();

        $tagihan = $this->findOwnTagihan($mahasiswa->nim, $idTagihan);

        if ($tagihan === null) {
            return response()->json([
                'message' => 'Tagihan tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        if ($tagihan->status !== 'BELUM_LUNAS') {
            return response()->json([
                'message' => 'Virtual account hanya dapat dibuat untuk tagihan yang belum lunas.',
            ], Response::HTTP_CONFLICT);
        }

        $existingAktif = DB::table('virtual_account')
            ->where('id_tagihan', $idTagihan)
            ->where('status', 'AKTIF')
            ->orderByDesc('id_va')
            ->first();

        if ($existingAktif !== null && $existingAktif->bank === $input['bank']) {
            return response()->json([
                'message' => "Nomor VA {$existingAktif->nomor_va} siap dibayar",
                'data' => $this->formatTagihan($tagihan),
            ]);
        }

        $nomorVa = DB::transaction(function () use ($tagihan, $idTagihan, $input): string {
            DB::table('virtual_account')
                ->where('id_tagihan', $idTagihan)
                ->where('status', 'AKTIF')
                ->update(['status' => 'BATAL']);

            $idVa = DB::table('virtual_account')->insertGetId([
                'id_tagihan' => $idTagihan,
                'bank' => $input['bank'],
                'nomor_va' => 'TMP'.Str::random(15),
                'nominal' => $tagihan->total_tagihan,
                'expired_at' => now()->addHours(24),
                'status' => 'AKTIF',
                'created_at' => now(),
            ]);

            $nomorVa = self::PREFIX_VA.str_pad((string) $idVa, 12, '0', STR_PAD_LEFT);

            DB::table('virtual_account')
                ->where('id_va', $idVa)
                ->update(['nomor_va' => $nomorVa]);

            return $nomorVa;
        });

        return response()->json([
            'message' => "Nomor VA {$nomorVa} siap dibayar",
            'data' => $this->formatTagihan($this->findOwnTagihan($mahasiswa->nim, $idTagihan)),
        ], Response::HTTP_CREATED);
    }

    /**
     * Simulate an instant demo payment using the invoice's active virtual account.
     */
    public function simulasiBayar(Request $request, int $idTagihan): JsonResponse
    {
        if (! config('services.simulasi_bayar.aktif')) {
            return response()->json([
                'message' => 'Simulasi pembayaran tidak tersedia di server ini.',
            ], Response::HTTP_FORBIDDEN);
        }

        $mahasiswa = MahasiswaProfil::findByAkun((int) $request->user()->id_akun);

        if ($mahasiswa === null) {
            return response()->json([
                'message' => 'Profil mahasiswa tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        $this->kedaluwarsakanVa();

        $tagihan = $this->findOwnTagihan($mahasiswa->nim, $idTagihan);

        if ($tagihan === null) {
            return response()->json([
                'message' => 'Tagihan tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        if ($tagihan->status !== 'BELUM_LUNAS') {
            return response()->json([
                'message' => 'Tagihan ini sudah tidak berstatus belum lunas.',
            ], Response::HTTP_CONFLICT);
        }

        $va = DB::table('virtual_account')
            ->where('id_tagihan', $idTagihan)
            ->where('status', 'AKTIF')
            ->orderByDesc('id_va')
            ->first();

        if ($va === null) {
            return response()->json([
                'message' => 'Pilih bank terlebih dahulu untuk menerbitkan Virtual Account.',
            ], Response::HTTP_CONFLICT);
        }

        DB::transaction(function () use ($va, $idTagihan): void {
            $channel = $va->bank
                ? 'VA_'.Str::upper(str_replace(' ', '_', (string) $va->bank))
                : 'DEMO_VA';

            DB::table('pembayaran')->insert([
                'id_va' => $va->id_va,
                'waktu_bayar' => now(),
                'nominal_bayar' => $va->nominal,
                'channel' => Str::limit($channel, 50, ''),
                'ref_bank' => 'DEMO-'.$va->id_va.'-'.Str::upper(Str::random(6)),
                'created_at' => now(),
            ]);

            DB::table('virtual_account')
                ->where('id_va', $va->id_va)
                ->update(['status' => 'TERBAYAR']);

            DB::table('tagihan')
                ->where('id_tagihan', $idTagihan)
                ->update([
                    'status' => 'LUNAS',
                    'tgl_lunas' => now(),
                ]);
        });

        return response()->json([
            'message' => 'Simulasi pembayaran berhasil',
            'data' => $this->formatTagihan($this->findOwnTagihan($mahasiswa->nim, $idTagihan)),
        ]);
    }

    private function findOwnTagihan(string $nim, int $idTagihan): ?object
    {
        return DB::table('tagihan')
            ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'tagihan.id_periode')
            ->where('tagihan.id_tagihan', $idTagihan)
            ->where('tagihan.nim', $nim)
            ->where('tagihan.status', '!=', 'BATAL')
            ->select(
                'tagihan.*',
                'periode_akademik.tahun_ajaran',
                'periode_akademik.tipe_semester',
            )
            ->first();
    }

    /**
     * @return array<string, mixed>
     */
    private function formatTagihan(object $row): array
    {
        $isLunas = $row->status === 'LUNAS';
        $totalTagihan = (float) $row->total_tagihan;

        $details = DB::table('tagihan_detail')
            ->where('id_tagihan', $row->id_tagihan)
            ->orderBy('id_detail')
            ->get()
            ->map(function (object $detail) use ($isLunas): array {
                $nominal = (float) $detail->nominal;

                return [
                    'id_detail' => (int) $detail->id_detail,
                    'nama_komponen' => $detail->nama_komponen,
                    'nominal' => $nominal,
                    'terbayar' => $isLunas ? $nominal : 0.0,
                    'harus_dibayar' => $isLunas ? 0.0 : $nominal,
                ];
            })
            ->all();

        $vaAktif = $isLunas
            ? null
            : DB::table('virtual_account')
                ->where('id_tagihan', $row->id_tagihan)
                ->where('status', 'AKTIF')
                ->orderByDesc('id_va')
                ->first();

        return [
            'id_tagihan' => (int) $row->id_tagihan,
            'no_tagihan' => $row->no_tagihan,
            'id_periode' => (int) $row->id_periode,
            'periode_label' => MahasiswaProfil::formatPeriodeLabel($row),
            'jenis' => $row->jenis,
            'jatuh_tempo' => $row->jatuh_tempo,
            'total_tagihan' => $totalTagihan,
            'total_terbayar' => $isLunas ? $totalTagihan : 0.0,
            'total_harus_dibayar' => $isLunas ? 0.0 : $totalTagihan,
            'status' => $row->status,
            'tgl_lunas' => $row->tgl_lunas,
            'detail' => $details,
            'va_aktif' => $vaAktif === null ? null : [
                'id_va' => (int) $vaAktif->id_va,
                'bank' => $vaAktif->bank,
                'nomor_va' => $vaAktif->nomor_va,
                'nominal' => (float) $vaAktif->nominal,
                'expired_at' => $vaAktif->expired_at,
            ],
        ];
    }

    private function kedaluwarsakanVa(): void
    {
        DB::table('virtual_account')
            ->where('status', 'AKTIF')
            ->where('expired_at', '<', now())
            ->update(['status' => 'KEDALUWARSA']);
    }
}
