<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KategoriKeaktifanRequest;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class KategoriKeaktifanController extends Controller
{
    /**
     * List activity categories with the number of recorded activities.
     */
    public function index(): JsonResponse
    {
        $kategori = $this->kategoriQuery()
            ->orderBy('kategori_keaktifan.nama_kategori')
            ->get()
            ->map(fn (object $row): array => $this->formatKategori($row))
            ->all();

        return response()->json(['data' => $kategori]);
    }

    /**
     * Create a category.
     */
    public function store(KategoriKeaktifanRequest $request): JsonResponse
    {
        $id = DB::table('kategori_keaktifan')->insertGetId($request->validated());

        return response()->json([
            'message' => 'Kategori keaktifan berhasil ditambahkan.',
            'data' => $this->formatKategori($this->findKategori($id)),
        ], Response::HTTP_CREATED);
    }

    /**
     * Rename a category.
     */
    public function update(KategoriKeaktifanRequest $request, int $idKategori): JsonResponse
    {
        if ($this->findKategori($idKategori) === null) {
            return $this->notFound();
        }

        DB::table('kategori_keaktifan')->where('id_kategori', $idKategori)->update($request->validated());

        return response()->json([
            'message' => 'Kategori keaktifan berhasil diperbarui.',
            'data' => $this->formatKategori($this->findKategori($idKategori)),
        ]);
    }

    /**
     * Delete a category that no activity refers to.
     */
    public function destroy(int $idKategori): JsonResponse
    {
        if ($this->findKategori($idKategori) === null) {
            return $this->notFound();
        }

        if (DB::table('keaktifan_mahasiswa')->where('id_kategori', $idKategori)->exists()) {
            return response()->json([
                'message' => 'Kategori ini sudah dipakai oleh data keaktifan sehingga tidak dapat dihapus.',
            ], Response::HTTP_CONFLICT);
        }

        DB::table('kategori_keaktifan')->where('id_kategori', $idKategori)->delete();

        return response()->json(['message' => 'Kategori keaktifan berhasil dihapus.']);
    }

    private function kategoriQuery(): Builder
    {
        return DB::table('kategori_keaktifan')
            ->select('kategori_keaktifan.*')
            ->selectSub(
                DB::table('keaktifan_mahasiswa')
                    ->selectRaw('count(*)')
                    ->whereColumn('keaktifan_mahasiswa.id_kategori', 'kategori_keaktifan.id_kategori'),
                'jumlah_kegiatan',
            );
    }

    private function findKategori(int $id): ?object
    {
        return $this->kategoriQuery()->where('kategori_keaktifan.id_kategori', $id)->first();
    }

    private function notFound(): JsonResponse
    {
        return response()->json(['message' => 'Kategori keaktifan tidak ditemukan.'], Response::HTTP_NOT_FOUND);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatKategori(object $row): array
    {
        return [
            'id_kategori' => (int) $row->id_kategori,
            'nama_kategori' => $row->nama_kategori,
            'jumlah_kegiatan' => (int) $row->jumlah_kegiatan,
        ];
    }
}
