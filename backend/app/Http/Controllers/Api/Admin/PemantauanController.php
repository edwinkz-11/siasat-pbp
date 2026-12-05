<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KoreksiNilaiRequest;
use App\Http\Requests\Admin\TarikKrsRequest;
use App\Support\RiwayatAdmin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pemantauan kelas untuk Admin: status KRS, presensi, dan nilai, serta koreksi nilai dan penarikan
 * persetujuan KRS, keduanya beralasan.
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
                'krs.id_krs', 'mahasiswa.nim', 'mahasiswa.nama', 'mahasiswa.kode_dosen_pa', 'krs.status', 'krs.keterangan',
                'dosen.nama_dosen',
                'nilai.nilai_angka', 'nilai.nilai_huruf', 'nilai.nilai_huruf_snapshot',
            ]);

        $presensi = DB::table('presensi')
            ->join('pertemuan', 'pertemuan.id_pertemuan', '=', 'presensi.id_pertemuan')
            ->where('pertemuan.id_kelas', $idKelas)
            ->groupBy('presensi.id_krs', 'presensi.status')
            ->selectRaw('presensi.id_krs, presensi.status, count(*) as total')
            ->get()
            ->groupBy('id_krs');

        $periodeAktif = DB::table('kelas')
            ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'kelas.id_periode')
            ->where('kelas.id_kelas', $idKelas)
            ->where('periode_akademik.is_aktif', true)
            ->exists();

        return response()->json([
            'data' => [
                'kelas' => $this->ringkasKelas(collect([$kelas]))[0],
                'peserta' => $peserta->map(function (object $row) use ($presensi, $periodeAktif): array {
                    $hitung = ($presensi->get($row->id_krs) ?? collect())->pluck('total', 'status');

                    return [
                        'id_krs' => (int) $row->id_krs,
                        'nim' => $row->nim,
                        'nama' => $row->nama,
                        'status_krs' => $row->status,
                        'bisa_ditarik' => $periodeAktif
                            && $row->status === 'DISETUJUI'
                            && $row->kode_dosen_pa !== null
                            && $row->nilai_angka === null && $row->nilai_huruf === null
                            && $hitung->only(array_map('strtoupper', self::STATUS_PRESENSI))->isEmpty(),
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

    /**
     * Koreksi satu nilai, juga untuk periode yang sudah tidak aktif. SKS dan dosen penginput lama
     * dipertahankan; huruf dan bobot mengikuti skala nilai.
     */
    public function koreksiNilai(KoreksiNilaiRequest $request, int $idKelas, int $idKrs): JsonResponse
    {
        $krs = DB::table('krs')
            ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
            ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
            ->where('krs.id_krs', $idKrs)
            ->where('krs.id_kelas', $idKelas)
            ->where('krs.status', 'DISETUJUI')
            ->first(['krs.nim', 'kelas.kode_mk', 'kelas.kode_kelas', 'matakuliah.sks']);

        if ($krs === null) {
            return response()->json(['message' => 'Peserta tidak ditemukan.'], Response::HTTP_NOT_FOUND);
        }

        $angka = (float) $request->validated('nilai_angka');
        $alasan = $request->validated('alasan');
        $skala = DB::table('skala_nilai')->where('nilai_min', '<=', $angka)->orderByDesc('nilai_min')->first();

        if ($skala === null) {
            return response()->json([
                'message' => 'Nilai tidak ada di skala nilai.',
                'errors' => ['nilai_angka' => ['Nilai tidak ada di skala nilai.']],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        DB::transaction(function () use ($request, $krs, $idKrs, $angka, $alasan, $skala): void {
            $lama = DB::table('nilai')->where('id_krs', $idKrs)->first();

            DB::table('nilai')->updateOrInsert(['id_krs' => $idKrs], [
                'nilai_angka' => $angka,
                'nilai_huruf' => $skala->nilai_huruf,
                'nilai_huruf_snapshot' => $skala->nilai_huruf,
                'bobot_snapshot' => $skala->bobot,
                'sks_snapshot' => $lama->sks_snapshot ?? $krs->sks,
                'updated_at' => now(),
            ]);

            RiwayatAdmin::catat($request, 'nilai.koreksi', "{$krs->nim} / {$krs->kode_mk}{$krs->kode_kelas}", sprintf(
                'NIM %s, %s %s: %s menjadi %s (%s). Alasan: %s',
                $krs->nim,
                $krs->kode_mk,
                $krs->kode_kelas,
                $lama === null ? 'kosong' : (float) $lama->nilai_angka,
                $angka,
                $skala->nilai_huruf,
                $alasan,
            ));
        });

        return response()->json(['message' => 'Nilai berhasil dikoreksi.']);
    }

    /**
     * Mengembalikan KRS yang sudah disetujui ke status DIAJUKAN, supaya dosen wali memutuskan lagi.
     * Ditolak bila sudah ada nilai atau presensi, atau bila tidak ada yang bisa memprosesnya.
     */
    public function tarikKrs(TarikKrsRequest $request, int $idKelas, int $idKrs): JsonResponse
    {
        $alasan = $request->validated('alasan');

        return DB::transaction(function () use ($request, $idKelas, $idKrs, $alasan): JsonResponse {
            $krs = DB::table('krs')
                ->join('mahasiswa', 'mahasiswa.nim', '=', 'krs.nim')
                ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
                ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'kelas.id_periode')
                ->where('krs.id_krs', $idKrs)
                ->where('krs.id_kelas', $idKelas)
                ->lockForUpdate()
                ->first([
                    'krs.nim', 'krs.status', 'mahasiswa.kode_dosen_pa', 'kelas.kode_mk', 'kelas.kode_kelas',
                    'kelas.id_periode', 'periode_akademik.is_aktif',
                ]);

            if ($krs === null) {
                return response()->json(['message' => 'Peserta tidak ditemukan.'], Response::HTTP_NOT_FOUND);
            }

            $halangan = match (true) {
                $krs->status !== 'DISETUJUI' => 'Hanya KRS yang sudah disetujui yang bisa ditarik.',
                ! $krs->is_aktif => 'Persetujuan hanya bisa ditarik pada periode yang sedang aktif.',
                $krs->kode_dosen_pa === null => 'Mahasiswa ini belum punya dosen wali. Isi dosen walinya lebih dulu.',
                DB::table('nilai')->where('id_krs', $idKrs)->exists() => 'KRS ini sudah memiliki nilai sehingga persetujuannya tidak bisa ditarik.',
                // Baris presensi tanpa status hanya berisi pesan mahasiswa.
                DB::table('presensi')->where('id_krs', $idKrs)->whereNotNull('status')->exists() => 'KRS ini sudah memiliki presensi sehingga persetujuannya tidak bisa ditarik.',
                default => null,
            };

            if ($halangan !== null) {
                return response()->json(['message' => $halangan], Response::HTTP_CONFLICT);
            }

            DB::table('krs')->where('id_krs', $idKrs)->update([
                'status' => 'DIAJUKAN',
                'disetujui_oleh' => null,
                'tgl_persetujuan' => null,
                'keterangan' => null,
            ]);

            RiwayatAdmin::catat($request, 'krs.tarik', "{$krs->nim} / {$krs->kode_mk}{$krs->kode_kelas}", sprintf(
                'NIM %s, %s %s: persetujuan ditarik. Alasan: %s',
                $krs->nim,
                $krs->kode_mk,
                $krs->kode_kelas,
                $alasan,
            ));

            // Tagihan pelunasan dihitung dari KRS disetujui saat diterbitkan, jadi tidak ikut berubah.
            $adaTagihan = DB::table('tagihan')
                ->where('nim', $krs->nim)
                ->where('id_periode', $krs->id_periode)
                ->where('jenis', 'PELUNASAN')
                ->where('status', '!=', 'BATAL')
                ->exists();

            return response()->json([
                'message' => 'Persetujuan KRS ditarik. KRS menunggu keputusan dosen wali lagi.'
                    .($adaTagihan ? ' Periksa tagihan pelunasan mahasiswa ini, jumlahnya tidak berubah otomatis.' : ''),
            ]);
        });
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
