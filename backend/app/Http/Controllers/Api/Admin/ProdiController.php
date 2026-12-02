<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProdiRequest;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ProdiController extends Controller
{
    /**
     * List every study program with its faculty and usage counts.
     */
    public function index(): JsonResponse
    {
        $prodi = $this->prodiQuery()
            ->orderBy('prodi.kode_prodi')
            ->get()
            ->map(fn (object $row): array => $this->formatProdi($row))
            ->all();

        return response()->json(['data' => $prodi]);
    }

    /**
     * Create a study program.
     */
    public function store(ProdiRequest $request): JsonResponse
    {
        $idProdi = DB::table('prodi')->insertGetId($request->validated());

        return response()->json([
            'message' => 'Program studi berhasil ditambahkan.',
            'data' => $this->formatProdi($this->findProdi($idProdi)),
        ], Response::HTTP_CREATED);
    }

    /**
     * Update a study program.
     */
    public function update(ProdiRequest $request, int $idProdi): JsonResponse
    {
        if ($this->findProdi($idProdi) === null) {
            return $this->notFound();
        }

        DB::table('prodi')
            ->where('id_prodi', $idProdi)
            ->update($request->validated());

        return response()->json([
            'message' => 'Program studi berhasil diperbarui.',
            'data' => $this->formatProdi($this->findProdi($idProdi)),
        ]);
    }

    /**
     * Delete a study program that no course or student refers to.
     */
    public function destroy(int $idProdi): JsonResponse
    {
        if ($this->findProdi($idProdi) === null) {
            return $this->notFound();
        }

        $isUsed = DB::table('matakuliah')->where('id_prodi', $idProdi)->exists()
            || DB::table('mahasiswa')->where('id_prodi', $idProdi)->exists();

        if ($isUsed) {
            return response()->json([
                'message' => 'Program studi ini sudah dipakai oleh mata kuliah atau mahasiswa sehingga tidak dapat dihapus.',
            ], Response::HTTP_CONFLICT);
        }

        DB::table('prodi')->where('id_prodi', $idProdi)->delete();

        return response()->json([
            'message' => 'Program studi berhasil dihapus.',
        ]);
    }

    private function prodiQuery(): Builder
    {
        return DB::table('prodi')
            ->join('fakultas', 'fakultas.id_fakultas', '=', 'prodi.id_fakultas')
            ->select('prodi.*', 'fakultas.kode_fakultas', 'fakultas.nama_fakultas')
            ->selectSub(
                DB::table('mahasiswa')
                    ->selectRaw('count(*)')
                    ->whereColumn('mahasiswa.id_prodi', 'prodi.id_prodi'),
                'jumlah_mahasiswa',
            )
            ->selectSub(
                DB::table('matakuliah')
                    ->selectRaw('count(*)')
                    ->whereColumn('matakuliah.id_prodi', 'prodi.id_prodi'),
                'jumlah_matakuliah',
            );
    }

    private function findProdi(int $idProdi): ?object
    {
        return $this->prodiQuery()->where('prodi.id_prodi', $idProdi)->first();
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'message' => 'Program studi tidak ditemukan.',
        ], Response::HTTP_NOT_FOUND);
    }

    /**
     * Money columns are returned as strings with two decimals so no precision is lost.
     *
     * @return array<string, mixed>
     */
    private function formatProdi(object $row): array
    {
        return [
            'id_prodi' => (int) $row->id_prodi,
            'id_fakultas' => (int) $row->id_fakultas,
            'kode_fakultas' => $row->kode_fakultas,
            'nama_fakultas' => $row->nama_fakultas,
            'kode_prodi' => $row->kode_prodi,
            'nama_prodi' => $row->nama_prodi,
            'jenjang' => $row->jenjang,
            'sks_min_lulus' => (int) $row->sks_min_lulus,
            'biaya_registrasi' => number_format((float) $row->biaya_registrasi, 2, '.', ''),
            'biaya_bpp' => number_format((float) $row->biaya_bpp, 2, '.', ''),
            'biaya_per_sks' => number_format((float) $row->biaya_per_sks, 2, '.', ''),
            'jumlah_mahasiswa' => (int) $row->jumlah_mahasiswa,
            'jumlah_matakuliah' => (int) $row->jumlah_matakuliah,
        ];
    }
}
