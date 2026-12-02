<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MatakuliahRequest;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class MatakuliahController extends Controller
{
    /**
     * List every course with its study program and the number of classes that use it.
     */
    public function index(): JsonResponse
    {
        $matakuliah = $this->matakuliahQuery()
            ->orderBy('matakuliah.kode_mk')
            ->get()
            ->map(fn (object $row): array => $this->formatMatakuliah($row))
            ->all();

        return response()->json(['data' => $matakuliah]);
    }

    /**
     * Create a course. The total credits are always theory plus practice (BR-05).
     */
    public function store(MatakuliahRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['sks'] = $data['sks_teori'] + $data['sks_praktik'];

        DB::table('matakuliah')->insert($data);

        return response()->json([
            'message' => 'Mata kuliah berhasil ditambahkan.',
            'data' => $this->formatMatakuliah($this->findMatakuliah($data['kode_mk'])),
        ], Response::HTTP_CREATED);
    }

    /**
     * Update a course. Its code stays the same because classes refer to it.
     */
    public function update(MatakuliahRequest $request, string $kodeMk): JsonResponse
    {
        $kodeMk = strtoupper($kodeMk);

        if ($this->findMatakuliah($kodeMk) === null) {
            return $this->notFound();
        }

        $data = $request->validated();
        $data['sks'] = $data['sks_teori'] + $data['sks_praktik'];

        DB::table('matakuliah')->where('kode_mk', $kodeMk)->update($data);

        return response()->json([
            'message' => 'Mata kuliah berhasil diperbarui.',
            'data' => $this->formatMatakuliah($this->findMatakuliah($kodeMk)),
        ]);
    }

    /**
     * Delete a course that no class refers to.
     */
    public function destroy(string $kodeMk): JsonResponse
    {
        $kodeMk = strtoupper($kodeMk);

        if ($this->findMatakuliah($kodeMk) === null) {
            return $this->notFound();
        }

        if (DB::table('kelas')->where('kode_mk', $kodeMk)->exists()) {
            return response()->json([
                'message' => 'Mata kuliah ini sudah dipakai oleh kelas sehingga tidak dapat dihapus.',
            ], Response::HTTP_CONFLICT);
        }

        DB::table('matakuliah')->where('kode_mk', $kodeMk)->delete();

        return response()->json([
            'message' => 'Mata kuliah berhasil dihapus.',
        ]);
    }

    private function matakuliahQuery(): Builder
    {
        return DB::table('matakuliah')
            ->join('prodi', 'prodi.id_prodi', '=', 'matakuliah.id_prodi')
            ->select('matakuliah.*', 'prodi.kode_prodi', 'prodi.nama_prodi')
            ->selectSub(
                DB::table('kelas')
                    ->selectRaw('count(*)')
                    ->whereColumn('kelas.kode_mk', 'matakuliah.kode_mk'),
                'jumlah_kelas',
            );
    }

    private function findMatakuliah(string $kodeMk): ?object
    {
        return $this->matakuliahQuery()->where('matakuliah.kode_mk', $kodeMk)->first();
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'message' => 'Mata kuliah tidak ditemukan.',
        ], Response::HTTP_NOT_FOUND);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatMatakuliah(object $row): array
    {
        return [
            'kode_mk' => $row->kode_mk,
            'id_prodi' => (int) $row->id_prodi,
            'kode_prodi' => $row->kode_prodi,
            'nama_prodi' => $row->nama_prodi,
            'nama_mk' => $row->nama_mk,
            'sks' => (int) $row->sks,
            'sks_teori' => (int) $row->sks_teori,
            'sks_praktik' => (int) $row->sks_praktik,
            'semester_paket' => $row->semester_paket === null ? null : (int) $row->semester_paket,
            'jumlah_kelas' => (int) $row->jumlah_kelas,
        ];
    }
}
