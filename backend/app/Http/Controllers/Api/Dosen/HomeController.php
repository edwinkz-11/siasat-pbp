<?php

namespace App\Http\Controllers\Api\Dosen;

use App\Http\Controllers\Controller;
use App\Support\DosenProfil;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HomeController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $akun = $request->user();
        $dosen = DosenProfil::findByAkun((int) $akun->id_akun);

        if ($dosen === null) {
            return response()->json([
                'message' => 'Profil dosen tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            'data' => [
                'kode_dosen' => $dosen->kode_dosen,
                'nidn' => $dosen->nidn,
                'nama_dosen' => $dosen->nama_dosen,
                'akun' => [
                    'username' => $akun->username,
                    'email' => $akun->email,
                    'role' => $akun->role,
                    'last_login' => $akun->last_login?->toISOString(),
                ],
            ],
        ]);
    }
}