<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SetujuiPengajuanKkmRequest;
use App\Support\Pencarian;
use App\Support\PengajuanKkmKembar;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Verifikasi pengajuan poin KKM dari mahasiswa. Disetujui berarti kegiatan masuk ke Transkrip KKM.
 */
class PengajuanKkmController extends Controller
{
    private const STATUS = ['DIAJUKAN', 'DISETUJUI', 'DITOLAK'];

    /**
     * List submissions, newest first, with the number of submissions per status.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['nullable', 'in:'.implode(',', self::STATUS)],
            'q' => ['nullable', 'string', 'max:100'],
        ], [
            'status.in' => 'Filter status tidak dikenal.',
            'q.max' => 'Pencarian maksimal :max karakter.',
        ]);

        $query = $this->pengajuanQuery()->orderByDesc('pengajuan_kkm.id_pengajuan');

        if ($request->filled('status')) {
            $query->where('pengajuan_kkm.status', (string) $request->input('status'));
        }

        if ($request->filled('q')) {
            Pencarian::mahasiswa($query, (string) $request->input('q'));
        }

        $jumlah = DB::table('pengajuan_kkm')->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return response()->json([
            'data' => $query->get()->map(fn (object $row): array => $this->formatPengajuan($row))->all(),
            'meta' => [
                'jumlah' => array_combine(self::STATUS, array_map(fn (string $status): int => (int) ($jumlah[$status] ?? 0), self::STATUS)),
            ],
        ]);
    }

    /**
     * Approve a waiting submission and record it as a student activity.
     */
    public function setujui(SetujuiPengajuanKkmRequest $request, int $idPengajuan): JsonResponse
    {
        $pengajuan = $this->findPengajuan($idPengajuan);

        if ($pengajuan === null) {
            return $this->notFound();
        }

        $data = $request->validated();
        $idAkun = (int) $request->user()->id_akun;

        $hasil = DB::transaction(function () use ($pengajuan, $data, $idAkun): string {
            // Kembaran yang lahir sebelum pemeriksaan di pengajuan ada tidak boleh menambah poin dua kali.
            if ($pengajuan->status === 'DIAJUKAN' && PengajuanKkmKembar::ada($pengajuan->nim, (array) $pengajuan, ['DISETUJUI'], (int) $pengajuan->id_pengajuan)) {
                return 'kembar';
            }

            // Klaim lebih dulu: baris hanya berubah bila statusnya masih DIAJUKAN.
            if (! $this->klaim((int) $pengajuan->id_pengajuan, 'DISETUJUI', $idAkun)) {
                return 'diproses';
            }

            $idKeaktifan = DB::table('keaktifan_mahasiswa')->insertGetId([
                'nim' => $pengajuan->nim,
                'id_kategori' => $this->idKategori($pengajuan->jenis_kegiatan),
                'nama_kegiatan' => mb_substr($pengajuan->nama_kegiatan, 0, 150),
                'posisi' => $pengajuan->posisi,
                'tingkat' => $pengajuan->kategori,
                'tanggal_kegiatan' => $data['tanggal_kegiatan'],
                'poin' => (int) $data['poin'],
                'created_at' => now(),
            ]);

            DB::table('pengajuan_kkm')->where('id_pengajuan', $pengajuan->id_pengajuan)->update(['id_keaktifan' => $idKeaktifan]);

            return 'ok';
        });

        if ($hasil === 'kembar') {
            return response()->json([
                'message' => 'Pengajuan yang sama sudah disetujui. Tolak pengajuan ini.',
            ], Response::HTTP_CONFLICT);
        }

        if ($hasil === 'diproses') {
            return $this->sudahDiproses();
        }

        return response()->json([
            'message' => 'Pengajuan disetujui dan masuk ke Transkrip KKM.',
            'data' => $this->formatPengajuan($this->findPengajuan($idPengajuan)),
        ]);
    }

    /**
     * Reject a waiting submission with a reason.
     */
    public function tolak(Request $request, int $idPengajuan): JsonResponse
    {
        if ($this->findPengajuan($idPengajuan) === null) {
            return $this->notFound();
        }

        $data = $request->validate([
            'alasan' => ['required', 'string', 'max:255'],
        ], [
            'alasan.required' => 'Alasan penolakan wajib diisi.',
            'alasan.string' => 'Alasan penolakan harus berupa teks.',
            'alasan.max' => 'Alasan penolakan maksimal :max karakter.',
        ]);

        $berhasil = DB::transaction(fn (): bool => $this->klaim(
            $idPengajuan,
            'DITOLAK',
            (int) $request->user()->id_akun,
            $data['alasan'],
        ));

        if (! $berhasil) {
            return $this->sudahDiproses();
        }

        return response()->json([
            'message' => 'Pengajuan ditolak.',
            'data' => $this->formatPengajuan($this->findPengajuan($idPengajuan)),
        ]);
    }

    /**
     * Stream the evidence file of a submission.
     */
    public function bukti(int $idPengajuan): Response
    {
        $pengajuan = $this->findPengajuan($idPengajuan);

        if ($pengajuan === null || ! Storage::disk('local')->exists($pengajuan->file_bukti)) {
            return response()->json(['message' => 'File bukti pengajuan tidak ditemukan.'], Response::HTTP_NOT_FOUND);
        }

        return Storage::disk('local')->response($pengajuan->file_bukti, $pengajuan->nama_file_bukti, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function klaim(int $idPengajuan, string $status, int $idAkun, ?string $alasan = null): bool
    {
        return DB::table('pengajuan_kkm')
            ->where('id_pengajuan', $idPengajuan)
            ->where('status', 'DIAJUKAN')
            ->update([
                'status' => $status,
                'alasan_penolakan' => $alasan,
                'id_akun_verifikator' => $idAkun,
                'diverifikasi_at' => now(),
            ]) === 1;
    }

    /**
     * The activity category carries the same name as the submitted type; create it when missing.
     */
    private function idKategori(string $nama): int
    {
        $id = DB::table('kategori_keaktifan')->where('nama_kategori', $nama)->value('id_kategori');

        return (int) ($id ?? DB::table('kategori_keaktifan')->insertGetId(['nama_kategori' => $nama]));
    }

    private function pengajuanQuery(): Builder
    {
        return DB::table('pengajuan_kkm')
            ->join('mahasiswa', 'mahasiswa.nim', '=', 'pengajuan_kkm.nim')
            ->leftJoin('keaktifan_mahasiswa', 'keaktifan_mahasiswa.id_keaktifan', '=', 'pengajuan_kkm.id_keaktifan')
            ->select('pengajuan_kkm.*', 'mahasiswa.nama', 'keaktifan_mahasiswa.poin', 'keaktifan_mahasiswa.tanggal_kegiatan');
    }

    private function findPengajuan(int $id): ?object
    {
        return $this->pengajuanQuery()->where('pengajuan_kkm.id_pengajuan', $id)->first();
    }

    private function notFound(): JsonResponse
    {
        return response()->json(['message' => 'Pengajuan tidak ditemukan.'], Response::HTTP_NOT_FOUND);
    }

    private function sudahDiproses(): JsonResponse
    {
        return response()->json(['message' => 'Pengajuan ini sudah diproses.'], Response::HTTP_CONFLICT);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatPengajuan(object $row): array
    {
        return [
            'id_pengajuan' => (int) $row->id_pengajuan,
            'nim' => $row->nim,
            'nama' => $row->nama,
            'jenis_kegiatan' => $row->jenis_kegiatan,
            'kegiatan' => $row->kegiatan,
            'posisi' => $row->posisi,
            'nama_kegiatan' => $row->nama_kegiatan,
            'waktu_kegiatan' => $row->waktu_kegiatan,
            'tingkat' => $row->kategori,
            'nama_file_bukti' => $row->nama_file_bukti,
            'status' => $row->status,
            'poin' => $row->poin === null ? null : (int) $row->poin,
            'tanggal_kegiatan' => $row->tanggal_kegiatan,
            'alasan_penolakan' => $row->alasan_penolakan,
            'created_at' => $row->created_at,
        ];
    }
}
