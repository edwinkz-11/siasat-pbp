<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KelasRequest;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class KelasController extends Controller
{
    /**
     * List classes with their lecturers, schedules, and enrolment count. Optionally limited to one period.
     */
    public function index(Request $request): JsonResponse
    {
        $query = $this->kelasQuery()
            ->orderByDesc('periode_akademik.is_aktif')
            ->orderByDesc('periode_akademik.id_periode')
            ->orderBy('kelas.kode_mk')
            ->orderBy('kelas.kode_kelas');

        if ($request->filled('id_periode')) {
            $query->where('kelas.id_periode', (int) $request->input('id_periode'));
        }

        return response()->json(['data' => $this->formatBanyak($query->get())]);
    }

    /**
     * Create a class together with its lecturers and schedule in one transaction.
     */
    public function store(KelasRequest $request): JsonResponse
    {
        $data = $request->validated();

        $idKelas = DB::transaction(function () use ($data): int {
            $idKelas = DB::table('kelas')->insertGetId([
                'kode_mk' => $data['kode_mk'],
                'id_periode' => $data['id_periode'],
                'kode_kelas' => $data['kode_kelas'],
                'kuota' => $data['kuota'],
            ]);

            $this->simpanDosenDanJadwal($idKelas, $data);

            return $idKelas;
        });

        return response()->json([
            'message' => 'Kelas berhasil ditambahkan.',
            'data' => $this->formatBanyak(collect([$this->findKelas($idKelas)]))[0],
        ], Response::HTTP_CREATED);
    }

    /**
     * Update quota, lecturers, and schedule. Course, period, and class code stay the same.
     */
    public function update(KelasRequest $request, int $idKelas): JsonResponse
    {
        if ($this->findKelas($idKelas) === null) {
            return $this->notFound();
        }

        $data = $request->validated();

        DB::transaction(function () use ($data, $idKelas): void {
            DB::table('kelas')->where('id_kelas', $idKelas)->update(['kuota' => $data['kuota']]);
            DB::table('dosen_kelas')->where('id_kelas', $idKelas)->delete();
            DB::table('jadwal_kelas')->where('id_kelas', $idKelas)->delete();

            $this->simpanDosenDanJadwal($idKelas, $data);
        });

        return response()->json([
            'message' => 'Kelas berhasil diperbarui.',
            'data' => $this->formatBanyak(collect([$this->findKelas($idKelas)]))[0],
        ]);
    }

    /**
     * Delete a class that has no enrolments, meetings, or files. Its lecturers and schedule go with it.
     */
    public function destroy(int $idKelas): JsonResponse
    {
        if ($this->findKelas($idKelas) === null) {
            return $this->notFound();
        }

        $isUsed = DB::table('krs')->where('id_kelas', $idKelas)->exists()
            || DB::table('pertemuan')->where('id_kelas', $idKelas)->exists()
            || DB::table('file_kelas')->where('id_kelas', $idKelas)->exists();

        if ($isUsed) {
            return response()->json([
                'message' => 'Kelas ini sudah memiliki peserta KRS, pertemuan, atau materi sehingga tidak dapat dihapus.',
            ], Response::HTTP_CONFLICT);
        }

        DB::transaction(function () use ($idKelas): void {
            DB::table('dosen_kelas')->where('id_kelas', $idKelas)->delete();
            DB::table('jadwal_kelas')->where('id_kelas', $idKelas)->delete();
            DB::table('kelas')->where('id_kelas', $idKelas)->delete();
        });

        return response()->json([
            'message' => 'Kelas berhasil dihapus.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function simpanDosenDanJadwal(int $idKelas, array $data): void
    {
        DB::table('dosen_kelas')->insert(array_map(fn (array $dosen): array => [
            'id_kelas' => $idKelas,
            'kode_dosen' => $dosen['kode_dosen'],
            'peran' => $dosen['peran'],
        ], $data['dosen']));

        DB::table('jadwal_kelas')->insert(array_map(fn (array $jadwal): array => [
            'id_kelas' => $idKelas,
            'id_ruang' => $jadwal['id_ruang'],
            'hari' => $jadwal['hari'],
            'jam_mulai' => $jadwal['jam_mulai'].':00',
            'jam_selesai' => $jadwal['jam_selesai'].':00',
        ], $data['jadwal']));
    }

    private function kelasQuery(): Builder
    {
        return DB::table('kelas')
            ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
            ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'kelas.id_periode')
            ->select(
                'kelas.*',
                'matakuliah.nama_mk',
                'matakuliah.sks',
                'periode_akademik.tahun_ajaran',
                'periode_akademik.tipe_semester',
                'periode_akademik.is_aktif as periode_aktif',
            )
            ->selectSub(
                DB::table('krs')
                    ->selectRaw('count(*)')
                    ->whereColumn('krs.id_kelas', 'kelas.id_kelas')
                    ->whereIn('krs.status', ['DIAJUKAN', 'DISETUJUI']),
                'jumlah_peserta',
            );
    }

    private function findKelas(int $idKelas): ?object
    {
        return $this->kelasQuery()->where('kelas.id_kelas', $idKelas)->first();
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'message' => 'Kelas tidak ditemukan.',
        ], Response::HTTP_NOT_FOUND);
    }

    /**
     * Build the response rows with two extra queries for lecturers and schedules instead of one per class.
     *
     * @param  Collection<int, object>  $rows
     * @return list<array<string, mixed>>
     */
    private function formatBanyak(Collection $rows): array
    {
        $ids = $rows->pluck('id_kelas')->all();

        $dosen = DB::table('dosen_kelas')
            ->join('dosen', 'dosen.kode_dosen', '=', 'dosen_kelas.kode_dosen')
            ->whereIn('dosen_kelas.id_kelas', $ids)
            ->orderByRaw("case dosen_kelas.peran when 'KOORDINATOR' then 0 else 1 end")
            ->orderBy('dosen.nama_dosen')
            ->select('dosen_kelas.id_kelas', 'dosen.kode_dosen', 'dosen.nama_dosen', 'dosen_kelas.peran')
            ->get()
            ->groupBy('id_kelas');

        $jadwal = DB::table('jadwal_kelas')
            ->join('ruang', 'ruang.id_ruang', '=', 'jadwal_kelas.id_ruang')
            ->whereIn('jadwal_kelas.id_kelas', $ids)
            ->orderBy('jadwal_kelas.hari')
            ->orderBy('jadwal_kelas.jam_mulai')
            ->select('jadwal_kelas.*', 'ruang.kode_ruang', 'ruang.nama_ruang')
            ->get()
            ->groupBy('id_kelas');

        return $rows->map(fn (object $row): array => [
            'id_kelas' => (int) $row->id_kelas,
            'kode_mk' => $row->kode_mk,
            'nama_mk' => $row->nama_mk,
            'sks' => (int) $row->sks,
            'id_periode' => (int) $row->id_periode,
            'tahun_ajaran' => $row->tahun_ajaran,
            'tipe_semester' => $row->tipe_semester,
            'periode_aktif' => (bool) $row->periode_aktif,
            'kode_kelas' => $row->kode_kelas,
            'kuota' => (int) $row->kuota,
            'jumlah_peserta' => (int) $row->jumlah_peserta,
            'dosen' => ($dosen[$row->id_kelas] ?? collect())->map(fn (object $item): array => [
                'kode_dosen' => $item->kode_dosen,
                'nama_dosen' => $item->nama_dosen,
                'peran' => $item->peran,
            ])->values()->all(),
            'jadwal' => ($jadwal[$row->id_kelas] ?? collect())->map(fn (object $item): array => [
                'id_jadwal' => (int) $item->id_jadwal,
                'id_ruang' => (int) $item->id_ruang,
                'kode_ruang' => $item->kode_ruang,
                'nama_ruang' => $item->nama_ruang,
                'hari' => (int) $item->hari,
                'hari_nama' => KelasRequest::HARI[(int) $item->hari],
                'jam_mulai' => substr($item->jam_mulai, 0, 5),
                'jam_selesai' => substr($item->jam_selesai, 0, 5),
            ])->values()->all(),
        ])->values()->all();
    }
}
