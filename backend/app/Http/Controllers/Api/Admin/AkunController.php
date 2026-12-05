<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AkunAdminRequest;
use App\Support\AdminAkun;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class AkunController extends Controller
{
    /**
     * List every account with the name from its dosen or mahasiswa profile.
     */
    public function index(): JsonResponse
    {
        $akun = $this->akunQuery()
            ->orderBy('akun.role')
            ->orderBy('akun.username')
            ->get()
            ->map(fn (object $row): array => $this->formatAkun($row))
            ->all();

        return response()->json(['data' => $akun]);
    }

    /**
     * Create an ADMIN account with the initial password.
     */
    public function store(AkunAdminRequest $request): JsonResponse
    {
        $data = $request->validated();
        $idAkun = AdminAkun::buat('ADMIN', $data['username'], $data['email']);

        return response()->json([
            'message' => 'Akun admin berhasil ditambahkan. Password awal: '.AdminAkun::PASSWORD_AWAL.'.',
            'data' => $this->formatAkun($this->findAkun($idAkun)),
        ], Response::HTTP_CREATED);
    }

    /**
     * Allow an account to sign in again.
     */
    public function activate(int $idAkun): JsonResponse
    {
        if ($this->findAkun($idAkun) === null) {
            return $this->notFound();
        }

        DB::table('akun')->where('id_akun', $idAkun)->update(['is_aktif' => true]);

        return response()->json([
            'message' => 'Akun berhasil diaktifkan.',
            'data' => $this->formatAkun($this->findAkun($idAkun)),
        ]);
    }

    /**
     * Block an account from signing in and sign it out everywhere.
     */
    public function deactivate(Request $request, int $idAkun): JsonResponse
    {
        $akun = $this->findAkun($idAkun);

        if ($akun === null) {
            return $this->notFound();
        }

        if ($error = $this->guardAdminAccess($request, $akun, 'dinonaktifkan')) {
            return $error;
        }

        DB::table('akun')->where('id_akun', $idAkun)->update(['is_aktif' => false]);
        AdminAkun::cabutSesi($idAkun);

        return response()->json([
            'message' => 'Akun berhasil dinonaktifkan.',
            'data' => $this->formatAkun($this->findAkun($idAkun)),
        ]);
    }

    /**
     * Set the account password back to the initial one and sign it out everywhere.
     */
    public function resetPassword(Request $request, int $idAkun): JsonResponse
    {
        if ($this->findAkun($idAkun) === null) {
            return $this->notFound();
        }

        DB::table('akun')->where('id_akun', $idAkun)->update([
            'password_hash' => Hash::make(AdminAkun::PASSWORD_AWAL),
        ]);

        if ((int) $request->user()->id_akun === $idAkun) {
            // Refresh the in-memory model so Sanctum's AuthenticateSession stores the new hash.
            $request->user()->refresh();
        } else {
            AdminAkun::cabutSesi($idAkun);
        }

        return response()->json([
            'message' => 'Password berhasil direset ke password awal: '.AdminAkun::PASSWORD_AWAL.'.',
        ]);
    }

    /**
     * Delete an ADMIN account. Dosen and mahasiswa accounts go away with their own data.
     */
    public function destroy(Request $request, int $idAkun): JsonResponse
    {
        $akun = $this->findAkun($idAkun);

        if ($akun === null) {
            return $this->notFound();
        }

        if ($akun->role !== 'ADMIN') {
            return response()->json([
                'message' => 'Akun dosen dan mahasiswa dihapus lewat data dosen atau mahasiswanya.',
            ], Response::HTTP_CONFLICT);
        }

        if ($error = $this->guardAdminAccess($request, $akun, 'dihapus')) {
            return $error;
        }

        AdminAkun::hapus($idAkun);

        return response()->json([
            'message' => 'Akun admin berhasil dihapus.',
        ]);
    }

    /**
     * An admin cannot lock out or delete the account in use, so at least one admin can always sign in.
     */
    private function guardAdminAccess(Request $request, object $akun, string $verb): ?JsonResponse
    {
        if ((int) $request->user()->id_akun === (int) $akun->id_akun) {
            return response()->json([
                'message' => "Akun yang sedang kamu pakai tidak dapat {$verb}.",
            ], Response::HTTP_CONFLICT);
        }

        return null;
    }

    private function akunQuery(): Builder
    {
        return DB::table('akun')
            ->leftJoin('dosen', 'dosen.id_akun', '=', 'akun.id_akun')
            ->leftJoin('mahasiswa', 'mahasiswa.id_akun', '=', 'akun.id_akun')
            ->select(
                'akun.id_akun',
                'akun.username',
                'akun.email',
                'akun.role',
                'akun.is_aktif',
                'akun.last_login',
                DB::raw('coalesce(dosen.nama_dosen, mahasiswa.nama) as nama'),
            );
    }

    private function findAkun(int $idAkun): ?object
    {
        return $this->akunQuery()->where('akun.id_akun', $idAkun)->first();
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'message' => 'Akun tidak ditemukan.',
        ], Response::HTTP_NOT_FOUND);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatAkun(object $row): array
    {
        return [
            'id_akun' => (int) $row->id_akun,
            'username' => $row->username,
            'email' => $row->email,
            'role' => $row->role,
            'nama' => $row->nama,
            'is_aktif' => (bool) $row->is_aktif,
            'last_login' => $row->last_login,
        ];
    }
}
