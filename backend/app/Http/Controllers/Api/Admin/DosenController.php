<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DosenRequest;
use App\Support\AdminAkun;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class DosenController extends Controller
{
    /**
     * List every lecturer with the account and usage counts.
     */
    public function index(): JsonResponse
    {
        $dosen = $this->dosenQuery()
            ->orderBy('dosen.kode_dosen')
            ->get()
            ->map(fn (object $row): array => $this->formatDosen($row))
            ->all();

        return response()->json(['data' => $dosen]);
    }

    /**
     * Create a lecturer together with a DOSEN account that uses the initial password (BR-09).
     */
    public function store(DosenRequest $request): JsonResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data): void {
            $idAkun = AdminAkun::buat('DOSEN', $data['username'], $data['email']);

            DB::table('dosen')->insert([
                'kode_dosen' => $data['kode_dosen'],
                'id_akun' => $idAkun,
                'nidn' => $data['nidn'] ?? null,
                'nama_dosen' => $data['nama_dosen'],
            ]);
        });

        return response()->json([
            'message' => 'Dosen dan akun berhasil ditambahkan. Password awal: '.AdminAkun::PASSWORD_AWAL.'.',
            'data' => $this->formatDosen($this->findDosen($data['kode_dosen'])),
        ], Response::HTTP_CREATED);
    }

    /**
     * Update a lecturer and the email of the linked account. Code and username stay the same.
     */
    public function update(DosenRequest $request, string $kodeDosen): JsonResponse
    {
        $kodeDosen = strtoupper($kodeDosen);
        $dosen = $this->findDosen($kodeDosen);

        if ($dosen === null) {
            return $this->notFound();
        }

        $data = $request->validated();

        DB::transaction(function () use ($data, $kodeDosen, $dosen): void {
            DB::table('dosen')->where('kode_dosen', $kodeDosen)->update([
                'nidn' => $data['nidn'] ?? null,
                'nama_dosen' => $data['nama_dosen'],
            ]);

            DB::table('akun')->where('id_akun', $dosen->id_akun)->update(['email' => $data['email']]);
        });

        return response()->json([
            'message' => 'Dosen berhasil diperbarui.',
            'data' => $this->formatDosen($this->findDosen($kodeDosen)),
        ]);
    }

    /**
     * Delete a lecturer (and the account created with it) that no other data refers to.
     */
    public function destroy(string $kodeDosen): JsonResponse
    {
        $kodeDosen = strtoupper($kodeDosen);
        $dosen = $this->findDosen($kodeDosen);

        if ($dosen === null) {
            return $this->notFound();
        }

        $isUsed = DB::table('dosen_kelas')->where('kode_dosen', $kodeDosen)->exists()
            || DB::table('mahasiswa')->where('kode_dosen_pa', $kodeDosen)->exists()
            || DB::table('krs')->where('disetujui_oleh', $kodeDosen)->exists()
            || DB::table('nilai')->where('diinput_oleh', $kodeDosen)->exists();

        if ($isUsed) {
            return response()->json([
                'message' => 'Dosen ini masih terkait dengan kelas, mahasiswa bimbingan, atau data nilai sehingga tidak dapat dihapus.',
            ], Response::HTTP_CONFLICT);
        }

        DB::transaction(function () use ($kodeDosen, $dosen): void {
            DB::table('dosen')->where('kode_dosen', $kodeDosen)->delete();
            AdminAkun::hapus((int) $dosen->id_akun);
        });

        return response()->json([
            'message' => 'Dosen dan akunnya berhasil dihapus.',
        ]);
    }

    private function dosenQuery(): Builder
    {
        return DB::table('dosen')
            ->join('akun', 'akun.id_akun', '=', 'dosen.id_akun')
            ->select('dosen.*', 'akun.username', 'akun.email', 'akun.is_aktif')
            ->selectSub(
                DB::table('dosen_kelas')
                    ->selectRaw('count(*)')
                    ->whereColumn('dosen_kelas.kode_dosen', 'dosen.kode_dosen'),
                'jumlah_kelas',
            )
            ->selectSub(
                DB::table('mahasiswa')
                    ->selectRaw('count(*)')
                    ->whereColumn('mahasiswa.kode_dosen_pa', 'dosen.kode_dosen'),
                'jumlah_mahasiswa_pa',
            );
    }

    private function findDosen(string $kodeDosen): ?object
    {
        return $this->dosenQuery()->where('dosen.kode_dosen', $kodeDosen)->first();
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'message' => 'Dosen tidak ditemukan.',
        ], Response::HTTP_NOT_FOUND);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatDosen(object $row): array
    {
        return [
            'kode_dosen' => $row->kode_dosen,
            'nama_dosen' => $row->nama_dosen,
            'nidn' => $row->nidn,
            'username' => $row->username,
            'email' => $row->email,
            'is_aktif' => (bool) $row->is_aktif,
            'jumlah_kelas' => (int) $row->jumlah_kelas,
            'jumlah_mahasiswa_pa' => (int) $row->jumlah_mahasiswa_pa,
        ];
    }
}
