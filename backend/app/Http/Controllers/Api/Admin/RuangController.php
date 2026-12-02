<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RuangRequest;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RuangController extends Controller
{
    /**
     * List every room with the number of class schedules that use it.
     */
    public function index(): JsonResponse
    {
        $ruang = $this->ruangQuery()
            ->orderBy('ruang.kode_ruang')
            ->get()
            ->map(fn (object $row): array => $this->formatRuang($row))
            ->all();

        return response()->json(['data' => $ruang]);
    }

    /**
     * Create a room.
     */
    public function store(RuangRequest $request): JsonResponse
    {
        $idRuang = DB::table('ruang')->insertGetId($request->validated());

        return response()->json([
            'message' => 'Ruang berhasil ditambahkan.',
            'data' => $this->formatRuang($this->findRuang($idRuang)),
        ], Response::HTTP_CREATED);
    }

    /**
     * Update a room.
     */
    public function update(RuangRequest $request, int $idRuang): JsonResponse
    {
        if ($this->findRuang($idRuang) === null) {
            return $this->notFound();
        }

        DB::table('ruang')
            ->where('id_ruang', $idRuang)
            ->update($request->validated());

        return response()->json([
            'message' => 'Ruang berhasil diperbarui.',
            'data' => $this->formatRuang($this->findRuang($idRuang)),
        ]);
    }

    /**
     * Delete a room that no class schedule refers to.
     */
    public function destroy(int $idRuang): JsonResponse
    {
        if ($this->findRuang($idRuang) === null) {
            return $this->notFound();
        }

        if (DB::table('jadwal_kelas')->where('id_ruang', $idRuang)->exists()) {
            return response()->json([
                'message' => 'Ruang ini sudah dipakai oleh jadwal kelas sehingga tidak dapat dihapus.',
            ], Response::HTTP_CONFLICT);
        }

        DB::table('ruang')->where('id_ruang', $idRuang)->delete();

        return response()->json([
            'message' => 'Ruang berhasil dihapus.',
        ]);
    }

    private function ruangQuery(): Builder
    {
        return DB::table('ruang')
            ->select('ruang.*')
            ->selectSub(
                DB::table('jadwal_kelas')
                    ->selectRaw('count(*)')
                    ->whereColumn('jadwal_kelas.id_ruang', 'ruang.id_ruang'),
                'jumlah_jadwal',
            );
    }

    private function findRuang(int $idRuang): ?object
    {
        return $this->ruangQuery()->where('ruang.id_ruang', $idRuang)->first();
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'message' => 'Ruang tidak ditemukan.',
        ], Response::HTTP_NOT_FOUND);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatRuang(object $row): array
    {
        return [
            'id_ruang' => (int) $row->id_ruang,
            'kode_ruang' => $row->kode_ruang,
            'nama_ruang' => $row->nama_ruang,
            'kapasitas' => (int) $row->kapasitas,
            'jumlah_jadwal' => (int) $row->jumlah_jadwal,
        ];
    }
}
