<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FakultasRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class FakultasController extends Controller
{
    /**
     * List every faculty with the number of study programs it holds.
     */
    public function index(): JsonResponse
    {
        $fakultas = DB::table('fakultas')
            ->select('fakultas.*')
            ->selectSub(
                DB::table('prodi')
                    ->selectRaw('count(*)')
                    ->whereColumn('prodi.id_fakultas', 'fakultas.id_fakultas'),
                'jumlah_prodi',
            )
            ->orderBy('kode_fakultas')
            ->get()
            ->map(fn (object $row): array => $this->formatFakultas($row))
            ->all();

        return response()->json(['data' => $fakultas]);
    }

    /**
     * Create a faculty.
     */
    public function store(FakultasRequest $request): JsonResponse
    {
        $idFakultas = DB::table('fakultas')->insertGetId($request->validated());

        return response()->json([
            'message' => 'Fakultas berhasil ditambahkan.',
            'data' => $this->formatFakultas($this->findFakultas($idFakultas)),
        ], Response::HTTP_CREATED);
    }

    /**
     * Update a faculty.
     */
    public function update(FakultasRequest $request, int $idFakultas): JsonResponse
    {
        if ($this->findFakultas($idFakultas) === null) {
            return $this->notFound();
        }

        DB::table('fakultas')
            ->where('id_fakultas', $idFakultas)
            ->update($request->validated());

        return response()->json([
            'message' => 'Fakultas berhasil diperbarui.',
            'data' => $this->formatFakultas($this->findFakultas($idFakultas)),
        ]);
    }

    /**
     * Delete a faculty that has no study program.
     */
    public function destroy(int $idFakultas): JsonResponse
    {
        if ($this->findFakultas($idFakultas) === null) {
            return $this->notFound();
        }

        if (DB::table('prodi')->where('id_fakultas', $idFakultas)->exists()) {
            return response()->json([
                'message' => 'Fakultas ini masih memiliki program studi sehingga tidak dapat dihapus.',
            ], Response::HTTP_CONFLICT);
        }

        DB::table('fakultas')->where('id_fakultas', $idFakultas)->delete();

        return response()->json([
            'message' => 'Fakultas berhasil dihapus.',
        ]);
    }

    private function findFakultas(int $idFakultas): ?object
    {
        return DB::table('fakultas')
            ->select('fakultas.*')
            ->selectSub(
                DB::table('prodi')
                    ->selectRaw('count(*)')
                    ->whereColumn('prodi.id_fakultas', 'fakultas.id_fakultas'),
                'jumlah_prodi',
            )
            ->where('id_fakultas', $idFakultas)
            ->first();
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'message' => 'Fakultas tidak ditemukan.',
        ], Response::HTTP_NOT_FOUND);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatFakultas(object $row): array
    {
        return [
            'id_fakultas' => (int) $row->id_fakultas,
            'kode_fakultas' => $row->kode_fakultas,
            'nama_fakultas' => $row->nama_fakultas,
            'jumlah_prodi' => (int) $row->jumlah_prodi,
        ];
    }
}
