<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Support\Pencarian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Read-only administration overview: one row per student that brings together academic status,
 * re-registration, credits, billing, and activity points. Nothing is written here.
 */
class AdministrasiController extends Controller
{
    /**
     * One row per student. Re-registration, credits, and billing figures refer to the active period.
     * Filterable by study programme, academic status, and name or NIM.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'id_prodi' => ['nullable', 'integer', 'min:1', 'max:999999999'],
            'status_akademik' => ['nullable', 'in:AKTIF,CUTI,NONAKTIF,LULUS,DO'],
            'q' => ['nullable', 'string', 'max:100'],
        ], [
            'status_akademik.in' => 'Filter status akademik tidak dikenal.',
        ]);

        $periodeAktif = DB::table('periode_akademik')->where('is_aktif', true)->first();
        $idPeriode = $periodeAktif?->id_periode;

        $query = DB::table('mahasiswa')
            ->join('prodi', 'prodi.id_prodi', '=', 'mahasiswa.id_prodi')
            ->leftJoin('dosen', 'dosen.kode_dosen', '=', 'mahasiswa.kode_dosen_pa')
            ->select('mahasiswa.*', 'prodi.nama_prodi', 'dosen.nama_dosen as nama_dosen_pa')
            ->selectSub(
                DB::table('keaktifan_mahasiswa')->selectRaw('coalesce(sum(poin), 0)')->whereColumn('keaktifan_mahasiswa.nim', 'mahasiswa.nim'),
                'total_poin',
            )
            ->selectSub(
                DB::table('keaktifan_mahasiswa')->selectRaw('count(*)')->whereColumn('keaktifan_mahasiswa.nim', 'mahasiswa.nim'),
                'jumlah_kegiatan',
            )
            ->selectSub(
                DB::table('tagihan')->selectRaw('count(*)')->whereColumn('tagihan.nim', 'mahasiswa.nim')->where('tagihan.status', 'BELUM_LUNAS'),
                'tagihan_belum_lunas',
            )
            ->selectSub(
                DB::table('tagihan')->selectRaw('coalesce(sum(total_tagihan), 0)')->whereColumn('tagihan.nim', 'mahasiswa.nim')->where('tagihan.status', 'BELUM_LUNAS'),
                'total_belum_dibayar',
            )
            ->selectSub(
                DB::table('registrasi_ulang')->select('status')->whereColumn('registrasi_ulang.nim', 'mahasiswa.nim')->where('registrasi_ulang.id_periode', $idPeriode ?? 0),
                'status_registrasi',
            )
            ->selectSub(
                DB::table('krs')
                    ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
                    ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
                    ->selectRaw('coalesce(sum(matakuliah.sks), 0)')
                    ->whereColumn('krs.nim', 'mahasiswa.nim')
                    ->where('krs.status', 'DISETUJUI')
                    ->where('kelas.id_periode', $idPeriode ?? 0),
                'sks_disetujui',
            )
            ->orderBy('mahasiswa.nim');

        if ($request->filled('id_prodi')) {
            $query->where('mahasiswa.id_prodi', (int) $request->input('id_prodi'));
        }

        if ($request->filled('status_akademik')) {
            $query->where('mahasiswa.status_akademik', (string) $request->input('status_akademik'));
        }

        if ($request->filled('q')) {
            Pencarian::mahasiswa($query, (string) $request->input('q'));
        }

        return response()->json([
            'data' => $query->get()->map(fn (object $row): array => [
                'nim' => $row->nim,
                'nama' => $row->nama,
                'nama_prodi' => $row->nama_prodi,
                'angkatan' => (int) $row->angkatan,
                'status_akademik' => $row->status_akademik,
                'nama_dosen_pa' => $row->nama_dosen_pa,
                'status_registrasi' => $row->status_registrasi,
                'sks_disetujui' => (int) $row->sks_disetujui,
                'tagihan_belum_lunas' => (int) $row->tagihan_belum_lunas,
                'total_belum_dibayar' => (float) $row->total_belum_dibayar,
                'jumlah_kegiatan' => (int) $row->jumlah_kegiatan,
                'total_poin' => (int) $row->total_poin,
            ])->all(),
            'meta' => [
                'periode_aktif' => $periodeAktif === null ? null : $periodeAktif->tahun_ajaran.' '.$periodeAktif->tipe_semester,
            ],
        ]);
    }

    /**
     * Full administration record of one student: re-registrations, credits per period, invoices, and activities.
     */
    public function show(string $nim): JsonResponse
    {
        $nim = Str::upper($nim);

        $mahasiswa = DB::table('mahasiswa')
            ->join('prodi', 'prodi.id_prodi', '=', 'mahasiswa.id_prodi')
            ->join('akun', 'akun.id_akun', '=', 'mahasiswa.id_akun')
            ->leftJoin('dosen', 'dosen.kode_dosen', '=', 'mahasiswa.kode_dosen_pa')
            ->where('mahasiswa.nim', $nim)
            ->select('mahasiswa.*', 'prodi.nama_prodi', 'akun.email', 'dosen.nama_dosen as nama_dosen_pa')
            ->first();

        if ($mahasiswa === null) {
            return response()->json(['message' => 'Mahasiswa tidak ditemukan.'], Response::HTTP_NOT_FOUND);
        }

        $registrasi = DB::table('registrasi_ulang')
            ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'registrasi_ulang.id_periode')
            ->where('registrasi_ulang.nim', $nim)
            ->orderByDesc('registrasi_ulang.id_periode')
            ->select('registrasi_ulang.*', 'periode_akademik.tahun_ajaran', 'periode_akademik.tipe_semester')
            ->get()
            ->map(fn (object $row): array => [
                'periode' => $row->tahun_ajaran.' '.$row->tipe_semester,
                'semester_ke' => (int) $row->semester_ke,
                'beban_sks_maks' => (int) $row->beban_sks_maks,
                'status' => $row->status,
                'tgl_registrasi' => $row->tgl_registrasi,
            ])->all();

        $krs = DB::table('krs')
            ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
            ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
            ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'kelas.id_periode')
            ->where('krs.nim', $nim)
            ->orderByDesc('kelas.id_periode')
            ->orderBy('matakuliah.kode_mk')
            ->select('krs.status', 'matakuliah.kode_mk', 'matakuliah.nama_mk', 'matakuliah.sks', 'kelas.kode_kelas', 'periode_akademik.tahun_ajaran', 'periode_akademik.tipe_semester')
            ->get()
            ->map(fn (object $row): array => [
                'periode' => $row->tahun_ajaran.' '.$row->tipe_semester,
                'kode_mk' => $row->kode_mk,
                'nama_mk' => $row->nama_mk,
                'kode_kelas' => $row->kode_kelas,
                'sks' => (int) $row->sks,
                'status' => $row->status,
            ])->all();

        $tagihan = DB::table('tagihan')
            ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'tagihan.id_periode')
            ->where('tagihan.nim', $nim)
            ->orderByDesc('tagihan.id_tagihan')
            ->select('tagihan.*', 'periode_akademik.tahun_ajaran', 'periode_akademik.tipe_semester')
            ->get()
            ->map(fn (object $row): array => [
                'id_tagihan' => (int) $row->id_tagihan,
                'no_tagihan' => $row->no_tagihan,
                'periode' => $row->tahun_ajaran.' '.$row->tipe_semester,
                'jenis' => $row->jenis,
                'total_tagihan' => (float) $row->total_tagihan,
                'jatuh_tempo' => $row->jatuh_tempo,
                'status' => $row->status,
            ])->all();

        $keaktifan = DB::table('keaktifan_mahasiswa')
            ->join('kategori_keaktifan', 'kategori_keaktifan.id_kategori', '=', 'keaktifan_mahasiswa.id_kategori')
            ->where('keaktifan_mahasiswa.nim', $nim)
            ->orderByDesc('keaktifan_mahasiswa.tanggal_kegiatan')
            ->orderByDesc('keaktifan_mahasiswa.id_keaktifan')
            ->select('keaktifan_mahasiswa.*', 'kategori_keaktifan.nama_kategori')
            ->get()
            ->map(fn (object $row): array => [
                'id_keaktifan' => (int) $row->id_keaktifan,
                'nama_kategori' => $row->nama_kategori,
                'nama_kegiatan' => $row->nama_kegiatan,
                'tanggal_kegiatan' => $row->tanggal_kegiatan,
                'poin' => (int) $row->poin,
            ])->all();

        return response()->json(['data' => [
            'nim' => $mahasiswa->nim,
            'nama' => $mahasiswa->nama,
            'email' => $mahasiswa->email,
            'nama_prodi' => $mahasiswa->nama_prodi,
            'angkatan' => (int) $mahasiswa->angkatan,
            'status_akademik' => $mahasiswa->status_akademik,
            'nama_dosen_pa' => $mahasiswa->nama_dosen_pa,
            'registrasi' => $registrasi,
            'krs' => $krs,
            'tagihan' => $tagihan,
            'keaktifan' => $keaktifan,
            'total_poin' => array_sum(array_column($keaktifan, 'poin')),
            'total_belum_dibayar' => array_sum(array_map(
                fn (array $row): float => $row['status'] === 'BELUM_LUNAS' ? $row['total_tagihan'] : 0.0,
                $tagihan,
            )),
        ]]);
    }
}
