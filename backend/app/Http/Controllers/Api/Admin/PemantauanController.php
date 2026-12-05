<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pemantauan kelas untuk Admin: status KRS, presensi, dan nilai. Hanya membaca data.
 */
class PemantauanController extends Controller
{
    private const STATUS_KRS = ['diajukan', 'disetujui', 'ditolak'];

    private const STATUS_PRESENSI = ['hadir', 'izin', 'sakit', 'alpa'];

    /**
     * Without a period filter the active period is shown.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'id_periode' => ['nullable', 'integer', 'exists:periode_akademik,id_periode'],
        ], [
            'id_periode.integer' => 'Periode tidak valid.',
            'id_periode.exists' => 'Periode tidak ditemukan.',
        ]);

        $idPeriode = (int) ($request->input('id_periode')
            ?: DB::table('periode_akademik')->where('is_aktif', true)->value('id_periode'));

        $kelas = $this->queryKelas()
            ->where('kelas.id_periode', $idPeriode)
            ->orderBy('kelas.kode_mk')
            ->orderBy('kelas.kode_kelas')
            ->get();

        return response()->json([
            'data' => $this->ringkasKelas($kelas),
            'meta' => ['id_periode' => $idPeriode ?: null],
        ]);
    }

    public function show(int $idKelas): JsonResponse
    {
        $kelas = $this->queryKelas()->where('kelas.id_kelas', $idKelas)->first();

        if ($kelas === null) {
            return response()->json(['message' => 'Kelas tidak ditemukan.'], Response::HTTP_NOT_FOUND);
        }

        $peserta = DB::table('krs')
            ->join('mahasiswa', 'mahasiswa.nim', '=', 'krs.nim')
            ->leftJoin('nilai', 'nilai.id_krs', '=', 'krs.id_krs')
            ->leftJoin('dosen', 'dosen.kode_dosen', '=', 'krs.disetujui_oleh')
            ->where('krs.id_kelas', $idKelas)
            ->orderBy('mahasiswa.nim')
            ->get([
                'krs.id_krs', 'mahasiswa.nim', 'mahasiswa.nama', 'krs.status', 'krs.keterangan', 'dosen.nama_dosen',
                'nilai.nilai_angka', 'nilai.nilai_huruf', 'nilai.nilai_huruf_snapshot',
            ]);

        $presensi = DB::table('presensi')
            ->join('pertemuan', 'pertemuan.id_pertemuan', '=', 'presensi.id_pertemuan')
            ->where('pertemuan.id_kelas', $idKelas)
            ->groupBy('presensi.id_krs', 'presensi.status')
            ->selectRaw('presensi.id_krs, presensi.status, count(*) as total')
            ->get()
            ->groupBy('id_krs');

        return response()->json([
            'data' => [
                'kelas' => $this->ringkasKelas(collect([$kelas]))[0],
                'peserta' => $peserta->map(function (object $row) use ($presensi): array {
                    $hitung = ($presensi->get($row->id_krs) ?? collect())->pluck('total', 'status');

                    return [
                        'id_krs' => (int) $row->id_krs,
                        'nim' => $row->nim,
                        'nama' => $row->nama,
                        'status_krs' => $row->status,
                        'keterangan' => $row->keterangan,
                        'diproses_oleh' => $row->nama_dosen,
                        'presensi' => collect(self::STATUS_PRESENSI)
                            ->mapWithKeys(fn (string $status): array => [$status => (int) ($hitung[strtoupper($status)] ?? 0)])
                            ->all(),
                        'nilai_angka' => $row->nilai_angka === null ? null : (float) $row->nilai_angka,
                        'nilai_huruf' => $row->nilai_huruf_snapshot ?? $row->nilai_huruf,
                    ];
                })->all(),
            ],
        ]);
    }

    private function queryKelas()
    {
        return DB::table('kelas')
            ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
            ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'kelas.id_periode')
            ->select(
                'kelas.id_kelas', 'kelas.kode_mk', 'kelas.kode_kelas', 'kelas.kuota', 'matakuliah.nama_mk',
                'matakuliah.sks', 'periode_akademik.tahun_ajaran', 'periode_akademik.tipe_semester',
            );
    }

    /**
     * Grades only count for approved participants, the same rows the lecturer can grade.
     *
     * @return list<array<string, mixed>>
     */
    private function ringkasKelas(Collection $kelas): array
    {
        $ids = $kelas->pluck('id_kelas')->all();

        $krs = DB::table('krs')
            ->whereIn('id_kelas', $ids)
            ->groupBy('id_kelas', 'status')
            ->selectRaw('id_kelas, status, count(*) as total')
            ->get()
            ->groupBy('id_kelas');

        $pertemuan = DB::table('pertemuan')
            ->whereIn('id_kelas', $ids)
            ->groupBy('id_kelas')
            ->selectRaw('id_kelas, count(*) as total')
            ->pluck('total', 'id_kelas');

        $dinilai = DB::table('nilai')
            ->join('krs', 'krs.id_krs', '=', 'nilai.id_krs')
            ->whereIn('krs.id_kelas', $ids)
            ->where('krs.status', 'DISETUJUI')
            ->groupBy('krs.id_kelas')
            ->selectRaw('krs.id_kelas, count(*) as total')
            ->pluck('total', 'id_kelas');

        $dosen = DB::table('dosen_kelas')
            ->join('dosen', 'dosen.kode_dosen', '=', 'dosen_kelas.kode_dosen')
            ->whereIn('dosen_kelas.id_kelas', $ids)
            ->orderBy('dosen_kelas.peran')
            ->orderBy('dosen.nama_dosen')
            ->get(['dosen_kelas.id_kelas', 'dosen.nama_dosen'])
            ->groupBy('id_kelas');

        return $kelas->map(function (object $row) use ($krs, $pertemuan, $dinilai, $dosen): array {
            $status = ($krs->get($row->id_kelas) ?? collect())->pluck('total', 'status');

            return [
                'id_kelas' => (int) $row->id_kelas,
                'kode_mk' => $row->kode_mk,
                'nama_mk' => $row->nama_mk,
                'kode_kelas' => $row->kode_kelas,
                'sks' => (int) $row->sks,
                'kuota' => (int) $row->kuota,
                'periode' => $row->tahun_ajaran.' '.$row->tipe_semester,
                'dosen' => ($dosen->get($row->id_kelas) ?? collect())->pluck('nama_dosen')->all(),
                'krs' => collect(self::STATUS_KRS)
                    ->mapWithKeys(fn (string $nama): array => [$nama => (int) ($status[strtoupper($nama)] ?? 0)])
                    ->all(),
                'jumlah_pertemuan' => (int) ($pertemuan[$row->id_kelas] ?? 0),
                'jumlah_dinilai' => (int) ($dinilai[$row->id_kelas] ?? 0),
            ];
        })->values()->all();
    }
}
