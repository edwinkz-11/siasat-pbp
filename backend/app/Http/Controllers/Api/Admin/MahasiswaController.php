<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MahasiswaRequest;
use App\Support\AdminAkun;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class MahasiswaController extends Controller
{
    /**
     * List every student with the study program, advisor, and account status.
     */
    public function index(): JsonResponse
    {
        $mahasiswa = $this->mahasiswaQuery()
            ->orderBy('mahasiswa.nim')
            ->get()
            ->map(fn (object $row): array => $this->formatMahasiswa($row))
            ->all();

        return response()->json(['data' => $mahasiswa]);
    }

    /**
     * Create a student together with a MAHASISWA account whose username is the NIM (BR-09).
     */
    public function store(MahasiswaRequest $request): JsonResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data): void {
            $idAkun = AdminAkun::buat('MAHASISWA', strtolower($data['nim']), $data['email']);

            DB::table('mahasiswa')->insert([
                'nim' => $data['nim'],
                'id_prodi' => $data['id_prodi'],
                'id_akun' => $idAkun,
                'kode_dosen_pa' => $data['kode_dosen_pa'] ?? null,
                'nama' => $data['nama'],
                'angkatan' => $data['angkatan'],
                'status_akademik' => $data['status_akademik'],
            ]);
        });

        return response()->json([
            'message' => 'Mahasiswa dan akun berhasil ditambahkan. Username: '.strtolower($data['nim']).', password awal: '.AdminAkun::PASSWORD_AWAL.'.',
            'data' => $this->formatMahasiswa($this->findMahasiswa($data['nim'])),
        ], Response::HTTP_CREATED);
    }

    /**
     * Update a student and the email of the linked account. The NIM stays the same.
     */
    public function update(MahasiswaRequest $request, string $nim): JsonResponse
    {
        $nim = strtoupper($nim);
        $mahasiswa = $this->findMahasiswa($nim);

        if ($mahasiswa === null) {
            return $this->notFound();
        }

        $data = $request->validated();

        DB::transaction(function () use ($data, $nim, $mahasiswa): void {
            DB::table('mahasiswa')->where('nim', $nim)->update([
                'id_prodi' => $data['id_prodi'],
                'kode_dosen_pa' => $data['kode_dosen_pa'] ?? null,
                'nama' => $data['nama'],
                'angkatan' => $data['angkatan'],
                'status_akademik' => $data['status_akademik'],
            ]);

            DB::table('akun')->where('id_akun', $mahasiswa->id_akun)->update(['email' => $data['email']]);
        });

        return response()->json([
            'message' => 'Mahasiswa berhasil diperbarui.',
            'data' => $this->formatMahasiswa($this->findMahasiswa($nim)),
        ]);
    }

    /**
     * Delete a student (and the account created with it) that has no academic or billing records.
     */
    public function destroy(string $nim): JsonResponse
    {
        $nim = strtoupper($nim);
        $mahasiswa = $this->findMahasiswa($nim);

        if ($mahasiswa === null) {
            return $this->notFound();
        }

        $isUsed = DB::table('registrasi_ulang')->where('nim', $nim)->exists()
            || DB::table('krs')->where('nim', $nim)->exists()
            || DB::table('tagihan')->where('nim', $nim)->exists()
            || DB::table('keaktifan_mahasiswa')->where('nim', $nim)->exists()
            || DB::table('pengajuan_kkm')->where('nim', $nim)->exists();

        if ($isUsed) {
            return response()->json([
                'message' => 'Mahasiswa ini sudah memiliki data registrasi, KRS, tagihan, atau keaktifan sehingga tidak dapat dihapus. Ubah status akademiknya jika sudah tidak aktif.',
            ], Response::HTTP_CONFLICT);
        }

        DB::transaction(function () use ($nim, $mahasiswa): void {
            DB::table('mahasiswa')->where('nim', $nim)->delete();
            AdminAkun::hapus((int) $mahasiswa->id_akun);
        });

        return response()->json([
            'message' => 'Mahasiswa dan akunnya berhasil dihapus.',
        ]);
    }

    private function mahasiswaQuery(): Builder
    {
        return DB::table('mahasiswa')
            ->join('prodi', 'prodi.id_prodi', '=', 'mahasiswa.id_prodi')
            ->join('akun', 'akun.id_akun', '=', 'mahasiswa.id_akun')
            ->leftJoin('dosen', 'dosen.kode_dosen', '=', 'mahasiswa.kode_dosen_pa')
            ->select(
                'mahasiswa.*',
                'prodi.kode_prodi',
                'prodi.nama_prodi',
                'akun.username',
                'akun.email',
                'akun.is_aktif',
                'dosen.nama_dosen as nama_dosen_pa',
            );
    }

    private function findMahasiswa(string $nim): ?object
    {
        return $this->mahasiswaQuery()->where('mahasiswa.nim', $nim)->first();
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'message' => 'Mahasiswa tidak ditemukan.',
        ], Response::HTTP_NOT_FOUND);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatMahasiswa(object $row): array
    {
        return [
            'nim' => $row->nim,
            'nama' => $row->nama,
            'angkatan' => (int) $row->angkatan,
            'status_akademik' => $row->status_akademik,
            'id_prodi' => (int) $row->id_prodi,
            'kode_prodi' => $row->kode_prodi,
            'nama_prodi' => $row->nama_prodi,
            'kode_dosen_pa' => $row->kode_dosen_pa,
            'nama_dosen_pa' => $row->nama_dosen_pa,
            'username' => $row->username,
            'email' => $row->email,
            'is_aktif' => (bool) $row->is_aktif,
        ];
    }
}
