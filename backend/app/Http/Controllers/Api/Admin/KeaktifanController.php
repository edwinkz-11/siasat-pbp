<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KeaktifanRequest;
use App\Support\Pencarian;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class KeaktifanController extends Controller
{
    /**
     * List recorded activities, newest first. Filterable by category and by student name or NIM.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'id_kategori' => ['nullable', 'integer', 'min:1', 'max:999999999'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $query = $this->keaktifanQuery()
            ->orderByDesc('keaktifan_mahasiswa.tanggal_kegiatan')
            ->orderByDesc('keaktifan_mahasiswa.id_keaktifan');

        if ($request->filled('id_kategori')) {
            $query->where('keaktifan_mahasiswa.id_kategori', (int) $request->input('id_kategori'));
        }

        if ($request->filled('q')) {
            Pencarian::mahasiswa($query, (string) $request->input('q'));
        }

        $rows = $query->get()->map(fn (object $row): array => $this->formatKeaktifan($row))->all();

        return response()->json([
            'data' => $rows,
            'meta' => ['total_poin' => array_sum(array_column($rows, 'poin'))],
        ]);
    }

    /**
     * Record an activity for a student.
     */
    public function store(KeaktifanRequest $request): JsonResponse
    {
        $id = DB::table('keaktifan_mahasiswa')->insertGetId($request->validated() + ['created_at' => now()]);

        return response()->json([
            'message' => 'Data keaktifan berhasil ditambahkan.',
            'data' => $this->formatKeaktifan($this->findKeaktifan($id)),
        ], Response::HTTP_CREATED);
    }

    /**
     * Update an activity. The student stays the same.
     */
    public function update(KeaktifanRequest $request, int $idKeaktifan): JsonResponse
    {
        if ($this->findKeaktifan($idKeaktifan) === null) {
            return $this->notFound();
        }

        DB::table('keaktifan_mahasiswa')->where('id_keaktifan', $idKeaktifan)->update($request->validated());

        return response()->json([
            'message' => 'Data keaktifan berhasil diperbarui.',
            'data' => $this->formatKeaktifan($this->findKeaktifan($idKeaktifan)),
        ]);
    }

    /**
     * Delete a recorded activity.
     */
    public function destroy(int $idKeaktifan): JsonResponse
    {
        if ($this->findKeaktifan($idKeaktifan) === null) {
            return $this->notFound();
        }

        DB::transaction(function () use ($idKeaktifan): void {
            // Pengajuan KKM asalnya kembali menunggu, supaya tidak tertulis "Disetujui" tanpa poin.
            DB::table('pengajuan_kkm')->where('id_keaktifan', $idKeaktifan)->update([
                'status' => 'DIAJUKAN',
                'id_keaktifan' => null,
                'id_akun_verifikator' => null,
                'diverifikasi_at' => null,
            ]);
            DB::table('keaktifan_mahasiswa')->where('id_keaktifan', $idKeaktifan)->delete();
        });

        return response()->json(['message' => 'Data keaktifan berhasil dihapus.']);
    }

    private function keaktifanQuery(): Builder
    {
        return DB::table('keaktifan_mahasiswa')
            ->join('mahasiswa', 'mahasiswa.nim', '=', 'keaktifan_mahasiswa.nim')
            ->join('kategori_keaktifan', 'kategori_keaktifan.id_kategori', '=', 'keaktifan_mahasiswa.id_kategori')
            ->select('keaktifan_mahasiswa.*', 'mahasiswa.nama', 'kategori_keaktifan.nama_kategori');
    }

    private function findKeaktifan(int $id): ?object
    {
        return $this->keaktifanQuery()->where('keaktifan_mahasiswa.id_keaktifan', $id)->first();
    }

    private function notFound(): JsonResponse
    {
        return response()->json(['message' => 'Data keaktifan tidak ditemukan.'], Response::HTTP_NOT_FOUND);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatKeaktifan(object $row): array
    {
        return [
            'id_keaktifan' => (int) $row->id_keaktifan,
            'nim' => $row->nim,
            'nama' => $row->nama,
            'id_kategori' => (int) $row->id_kategori,
            'nama_kategori' => $row->nama_kategori,
            'nama_kegiatan' => $row->nama_kegiatan,
            'tanggal_kegiatan' => $row->tanggal_kegiatan,
            'poin' => (int) $row->poin,
            'keterangan' => $row->keterangan,
        ];
    }
}
