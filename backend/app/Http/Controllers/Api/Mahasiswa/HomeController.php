<?php

namespace App\Http\Controllers\Api\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\DataAdministrasiRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class HomeController extends Controller
{
    /**
     * Return the authenticated student's home summary and non-encrypted administration fields.
     */
    public function show(Request $request): JsonResponse
    {
        $mahasiswa = $this->findMahasiswa((int) $request->user()->id_akun);

        if ($mahasiswa === null) {
            return response()->json([
                'message' => 'Profil mahasiswa tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        $periodeAktif = DB::table('periode_akademik')
            ->where('is_aktif', true)
            ->first();

        $registrasi = $periodeAktif === null
            ? null
            : DB::table('registrasi_ulang')
                ->where('nim', $mahasiswa->nim)
                ->where('id_periode', $periodeAktif->id_periode)
                ->first();

        $sksDitempuh = (int) DB::table('krs')
            ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
            ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
            ->join('nilai', 'nilai.id_krs', '=', 'krs.id_krs')
            ->where('krs.nim', $mahasiswa->nim)
            ->where('krs.status', 'DISETUJUI')
            ->where('nilai.nilai_huruf', '!=', 'E')
            ->select('matakuliah.kode_mk', 'matakuliah.sks')
            ->distinct()
            ->get()
            ->sum('sks');

        $administrasi = DB::table('data_administrasi')
            ->where('nim', $mahasiswa->nim)
            ->first();

        return response()->json([
            'data' => [
                'nim' => $mahasiswa->nim,
                'nama' => $mahasiswa->nama,
                'nama_fakultas' => $mahasiswa->nama_fakultas,
                'nama_prodi' => $mahasiswa->nama_prodi,
                'nama_dosen_pa' => $mahasiswa->nama_dosen_pa,
                'sks_min_lulus' => (int) $mahasiswa->sks_min_lulus,
                'sks_ditempuh' => $sksDitempuh,
                'periode_aktif' => $periodeAktif === null ? null : [
                    'tahun_ajaran' => $periodeAktif->tahun_ajaran,
                    'tipe_semester' => $periodeAktif->tipe_semester,
                ],
                'semester_ke' => $registrasi !== null ? (int) $registrasi->semester_ke : null,
                'beban_sks_maks' => $registrasi !== null ? (int) $registrasi->beban_sks_maks : null,
                'data_administrasi' => $this->formatAdministrasi($administrasi),
            ],
        ]);
    }

    /**
     * Save or update the student's administrative data, preserving encrypted fields when left blank.
     */
    public function updateAdministrasi(DataAdministrasiRequest $request): JsonResponse
    {
        $mahasiswa = $this->findMahasiswa((int) $request->user()->id_akun);

        if ($mahasiswa === null) {
            return response()->json([
                'message' => 'Profil mahasiswa tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        $validated = $request->validated();
        $existing = DB::table('data_administrasi')
            ->where('nim', $mahasiswa->nim)
            ->first();

        $noKk = isset($validated['no_kk'])
            ? Crypt::encryptString($validated['no_kk'])
            : ($existing?->no_kk ?? null);

        $nik = isset($validated['nik'])
            ? Crypt::encryptString($validated['nik'])
            : ($existing?->nik ?? null);

        $nikHash = isset($validated['nik'])
            ? hash_hmac('sha256', $validated['nik'], (string) config('app.key'))
            : ($existing?->nik_hash ?? null);

        $noRekening = isset($validated['no_rekening'])
            ? Crypt::encryptString($validated['no_rekening'])
            : ($existing?->no_rekening ?? null);

        DB::table('data_administrasi')->updateOrInsert(
            ['nim' => $mahasiswa->nim],
            [
                'tempat_lahir' => $validated['tempat_lahir'] ?? null,
                'tanggal_lahir' => $validated['tanggal_lahir'] ?? null,
                'no_kk' => $noKk,
                'nik' => $nik,
                'nik_hash' => $nikHash,
                'no_hp' => $validated['no_hp'] ?? null,
                'email_kontak' => $validated['email_kontak'] ?? null,
                'no_rekening' => $noRekening,
                'nama_bank' => $validated['nama_bank'] ?? null,
                'atas_nama_rekening' => $validated['atas_nama_rekening'] ?? null,
                'hubungan_pemilik_rekening' => $validated['hubungan_pemilik_rekening'] ?? null,
                'updated_at' => now(),
            ],
        );

        $saved = DB::table('data_administrasi')
            ->where('nim', $mahasiswa->nim)
            ->first();

        return response()->json([
            'message' => 'Data administrasi berhasil disimpan.',
            'data' => $this->formatAdministrasi($saved),
        ]);
    }

    private function findMahasiswa(int $idAkun): ?object
    {
        return DB::table('mahasiswa')
            ->join('prodi', 'prodi.id_prodi', '=', 'mahasiswa.id_prodi')
            ->join('fakultas', 'fakultas.id_fakultas', '=', 'prodi.id_fakultas')
            ->leftJoin('dosen', 'dosen.kode_dosen', '=', 'mahasiswa.kode_dosen_pa')
            ->where('mahasiswa.id_akun', $idAkun)
            ->select([
                'mahasiswa.nim',
                'mahasiswa.nama',
                'prodi.nama_prodi',
                'prodi.sks_min_lulus',
                'fakultas.nama_fakultas',
                'dosen.nama_dosen as nama_dosen_pa',
            ])
            ->first();
    }

    /**
     * Never expose encrypted KK, NIK, or account numbers in API responses.
     *
     * @return array<string, string|null>
     */
    private function formatAdministrasi(?object $row): array
    {
        return [
            'tempat_lahir' => $row?->tempat_lahir,
            'tanggal_lahir' => $row?->tanggal_lahir !== null
                ? Carbon::parse($row->tanggal_lahir)->toDateString()
                : null,
            'no_hp' => $row?->no_hp,
            'email_kontak' => $row?->email_kontak,
            'nama_bank' => $row?->nama_bank,
            'atas_nama_rekening' => $row?->atas_nama_rekening,
            'hubungan_pemilik_rekening' => $row?->hubungan_pemilik_rekening,
        ];
    }
}

