<?php

namespace App\Http\Controllers\Api\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\PengajuanKkmRequest;
use App\Support\MahasiswaProfil;
use App\Support\PengajuanKkmKembar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class KeaktifanController extends Controller
{
    /**
     * Return student banner summary, grouped KKM transcript, KKM submissions, and form options.
     */
    public function index(Request $request): JsonResponse
    {
        $mahasiswa = MahasiswaProfil::findByAkun((int) $request->user()->id_akun);

        if ($mahasiswa === null) {
            return $this->profileNotFound();
        }

        $levelCodes = config('kkm.level_codes', []);
        $categories = DB::table('kategori_keaktifan')->orderBy('id_kategori')->get();

        $activitiesByCategory = DB::table('keaktifan_mahasiswa')
            ->where('nim', $mahasiswa->nim)
            ->orderBy('tanggal_kegiatan')
            ->orderBy('id_keaktifan')
            ->get()
            ->groupBy('id_kategori');

        $rumpun = [];
        $totalPoin = 0;

        foreach ($categories as $index => $category) {
            $items = ($activitiesByCategory->get($category->id_kategori) ?? collect())
                ->map(function (object $row) use ($levelCodes): array {
                    return [
                        'id_keaktifan' => (int) $row->id_keaktifan,
                        'nama_kegiatan' => $row->nama_kegiatan,
                        'posisi' => $row->posisi,
                        'tingkat' => $row->tingkat,
                        'kode_tingkat' => $row->tingkat !== null ? ($levelCodes[$row->tingkat] ?? null) : null,
                        'tanggal_kegiatan' => $row->tanggal_kegiatan,
                        'poin' => (int) $row->poin,
                        'keterangan' => $row->keterangan,
                    ];
                })
                ->values()
                ->all();

            $rumpunPoin = array_sum(array_column($items, 'poin'));
            $totalPoin += $rumpunPoin;

            $rumpun[] = [
                'kode' => str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                'id_kategori' => (int) $category->id_kategori,
                'nama_kategori' => $category->nama_kategori,
                'total_poin' => $rumpunPoin,
                'items' => $items,
            ];
        }

        $pengajuan = DB::table('pengajuan_kkm')
            ->where('nim', $mahasiswa->nim)
            ->orderByDesc('id_pengajuan')
            ->get()
            ->map(fn (object $row): array => $this->formatPengajuan($row))
            ->all();

        return response()->json([
            'data' => [
                'mahasiswa' => MahasiswaProfil::ringkasanBanner($mahasiswa),
                'rumpun' => $rumpun,
                'total_poin' => $totalPoin,
                'pengajuan' => $pengajuan,
                'katalog' => [
                    'tree' => config('kkm.tree', []),
                    'levels' => config('kkm.levels', []),
                    'level_codes' => $levelCodes,
                ],
            ],
        ]);
    }

    /**
     * Store a new KKM point submission with its evidence file.
     */
    public function storePengajuan(PengajuanKkmRequest $request): JsonResponse
    {
        $mahasiswa = MahasiswaProfil::findByAkun((int) $request->user()->id_akun);

        if ($mahasiswa === null) {
            return $this->profileNotFound();
        }

        // Pemeriksaan dan penyimpanan dalam satu transaksi, supaya kiriman serentak tidak lolos berdua.
        $id = DB::transaction(function () use ($request, $mahasiswa): ?int {
            if (PengajuanKkmKembar::ada($mahasiswa->nim, $request->validated(), ['DIAJUKAN', 'DISETUJUI'])) {
                return null;
            }

            $file = $request->file('file_bukti');
            $storedPath = Storage::disk('local')->putFile("kkm-bukti/{$mahasiswa->nim}", $file);

            return DB::table('pengajuan_kkm')->insertGetId([
                'nim' => $mahasiswa->nim,
                'jenis_kegiatan' => $request->validated('jenis_kegiatan'),
                'kegiatan' => $request->validated('kegiatan'),
                'posisi' => $request->validated('posisi'),
                'nama_kegiatan' => $request->validated('nama_kegiatan'),
                'waktu_kegiatan' => $request->validated('waktu_kegiatan'),
                'kategori' => $request->validated('kategori'),
                'file_bukti' => $storedPath,
                'nama_file_bukti' => $file->getClientOriginalName(),
                'status' => 'DIAJUKAN',
                'created_at' => now(),
            ]);
        });

        if ($id === null) {
            $pesan = 'Kegiatan ini sudah pernah Anda ajukan dan masih menunggu atau sudah disetujui.';

            return response()->json([
                'message' => $pesan,
                'errors' => ['nama_kegiatan' => [$pesan]],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $created = DB::table('pengajuan_kkm')->where('id_pengajuan', $id)->first();

        return response()->json([
            'message' => 'Pengajuan poin KKM berhasil disimpan.',
            'data' => $this->formatPengajuan($created),
        ], Response::HTTP_CREATED);
    }

    /**
     * Stream the student's own uploaded evidence file.
     */
    public function downloadBukti(Request $request, int $idPengajuan): Response
    {
        $mahasiswa = MahasiswaProfil::findByAkun((int) $request->user()->id_akun);

        if ($mahasiswa === null) {
            return $this->profileNotFound();
        }

        $pengajuan = DB::table('pengajuan_kkm')
            ->where('id_pengajuan', $idPengajuan)
            ->where('nim', $mahasiswa->nim)
            ->first();

        if ($pengajuan === null || ! Storage::disk('local')->exists($pengajuan->file_bukti)) {
            return response()->json([
                'message' => 'File bukti pengajuan tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        return Storage::disk('local')->response($pengajuan->file_bukti, $pengajuan->nama_file_bukti);
    }

    private function profileNotFound(): JsonResponse
    {
        return response()->json([
            'message' => 'Profil mahasiswa tidak ditemukan.',
        ], Response::HTTP_NOT_FOUND);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatPengajuan(object $row): array
    {
        return [
            'id_pengajuan' => (int) $row->id_pengajuan,
            'jenis_kegiatan' => $row->jenis_kegiatan,
            'kegiatan' => $row->kegiatan,
            'posisi' => $row->posisi,
            'nama_kegiatan' => $row->nama_kegiatan,
            'waktu_kegiatan' => $row->waktu_kegiatan,
            'kategori' => $row->kategori,
            'nama_file_bukti' => $row->nama_file_bukti,
            'status' => $row->status,
            'alasan_penolakan' => $row->alasan_penolakan,
            'created_at' => $row->created_at,
        ];
    }
}

