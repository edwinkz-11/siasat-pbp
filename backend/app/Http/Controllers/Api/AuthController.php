<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\Akun;
use App\Support\AdminAkun;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    /**
     * Authenticate an account using username or email and start a stateful session.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $identifier = trim($validated['username']);
        $normalizedEmail = Str::lower($identifier);

        $akun = Akun::query()
            ->where('username', $identifier)
            ->orWhereRaw('LOWER(email) = ?', [$normalizedEmail])
            ->first();

        if (! $akun instanceof Akun || ! Hash::check($validated['password'], $akun->password_hash)) {
            return response()->json([
                'message' => 'Username/email atau kata sandi salah.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if (! $akun->is_aktif) {
            return response()->json([
                'message' => 'Akun tidak aktif. Hubungi bagian administrasi.',
            ], Response::HTTP_FORBIDDEN);
        }

        $akun->forceFill(['last_login' => now()])->save();
        Auth::guard('web')->login($akun);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return response()->json([
            'akun' => $this->formatAkunPayload($akun),
        ]);
    }

    /**
     * Return the currently authenticated account and its non-sensitive role profile.
     */
    public function me(Request $request): JsonResponse
    {
        $akun = $request->user();

        if (! $akun instanceof Akun) {
            return response()->json([
                'message' => 'Autentikasi diperlukan.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if (! $akun->is_aktif) {
            $this->invalidateCurrentSession($request);

            return response()->json([
                'message' => 'Akun tidak aktif. Hubungi bagian administrasi.',
            ], Response::HTTP_FORBIDDEN);
        }

        return response()->json([
            'akun' => $this->formatAkunPayload($akun),
        ]);
    }

    /**
     * Log out the authenticated account and invalidate the current session.
     */
    public function logout(Request $request): JsonResponse
    {
        $this->invalidateCurrentSession($request);

        return response()->json([
            'message' => 'Berhasil keluar dari sesi.',
        ]);
    }

    /**
     * Change the authenticated user's password after verifying the current password.
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $akun = $request->user();
        $validated = $request->validated();

        if (! $akun instanceof Akun || ! Hash::check($validated['current_password'], $akun->password_hash)) {
            return response()->json([
                'message' => 'Kata sandi lama tidak sesuai.',
                'errors' => [
                    'current_password' => ['Kata sandi lama tidak sesuai.'],
                ],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $akun->forceFill([
            'password_hash' => Hash::make($validated['password']),
        ])->save();

        return response()->json([
            'message' => 'Kata sandi berhasil diperbarui.',
        ]);
    }

    /**
     * Issue a one-time hashed password reset token valid for 1 hour.
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $email = Str::lower(trim($request->validated()['email']));
        $akun = Akun::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('is_aktif', true)
            ->first();

        if ($akun instanceof Akun) {
            $plainToken = Str::random(64);
            $tokenHash = hash('sha256', $plainToken);

            DB::table('password_reset_token')->insert([
                'id_akun' => $akun->id_akun,
                'token_hash' => $tokenHash,
                'expired_at' => now()->addHour(),
                'used_at' => null,
                'created_at' => now(),
            ]);

            if (! app()->isProduction()) {
                Log::info('SIASAT password reset token generated', [
                    'id_akun' => $akun->id_akun,
                    'email' => $akun->email,
                    'reset_token' => $plainToken,
                ]);
            }
        }

        return response()->json([
            'message' => 'Jika email terdaftar dan aktif, tautan atur ulang kata sandi telah dikirim.',
        ]);
    }

    /**
     * Verify a one-time reset token and update the account password.
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $email = Str::lower(trim($validated['email']));
        $tokenHash = hash('sha256', $validated['token']);

        $akun = Akun::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('is_aktif', true)
            ->first();

        if (! $akun instanceof Akun) {
            return response()->json([
                'message' => 'Token atur ulang kata sandi tidak valid atau sudah kedaluwarsa.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $tokenRecord = DB::table('password_reset_token')
            ->where('id_akun', $akun->id_akun)
            ->where('token_hash', $tokenHash)
            ->whereNull('used_at')
            ->where('expired_at', '>', now())
            ->orderByDesc('id_token')
            ->first();

        if ($tokenRecord === null) {
            return response()->json([
                'message' => 'Token atur ulang kata sandi tidak valid atau sudah kedaluwarsa.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        DB::transaction(function () use ($akun, $tokenRecord, $validated): void {
            DB::table('password_reset_token')
                ->where('id_token', $tokenRecord->id_token)
                ->update(['used_at' => now()]);

            $akun->forceFill([
                'password_hash' => Hash::make($validated['password']),
            ])->save();

            AdminAkun::cabutSesi($akun->id_akun);
        });

        return response()->json([
            'message' => 'Kata sandi berhasil diatur ulang. Silakan masuk kembali.',
        ]);
    }

    /**
     * Build the serialized account payload including role-specific profile summary.
     *
     * @return array{
     *     id_akun: int,
     *     username: string,
     *     email: string,
     *     role: string,
     *     is_aktif: bool,
     *     last_login: string|null,
     *     profil: array<string, mixed>|null
     * }
     */
    private function formatAkunPayload(Akun $akun): array
    {
        $profil = match ($akun->role) {
            'MAHASISWA' => $this->findMahasiswaProfile($akun->id_akun),
            'DOSEN' => $this->findDosenProfile($akun->id_akun),
            default => null,
        };

        return [
            'id_akun' => $akun->id_akun,
            'username' => $akun->username,
            'email' => $akun->email,
            'role' => $akun->role,
            'is_aktif' => $akun->is_aktif,
            'last_login' => $akun->last_login?->toISOString(),
            'profil' => $profil,
        ];
    }

    /**
     * Fetch the student summary linked to an account.
     *
     * @return array<string, mixed>|null
     */
    private function findMahasiswaProfile(int $idAkun): ?array
    {
        $row = DB::table('mahasiswa')
            ->join('prodi', 'prodi.id_prodi', '=', 'mahasiswa.id_prodi')
            ->where('mahasiswa.id_akun', $idAkun)
            ->select([
                'mahasiswa.nim',
                'mahasiswa.nama',
                'mahasiswa.angkatan',
                'mahasiswa.status_akademik',
                'mahasiswa.kode_dosen_pa',
                'prodi.id_prodi',
                'prodi.kode_prodi',
                'prodi.nama_prodi',
                'prodi.jenjang',
            ])
            ->first();

        return $row !== null ? (array) $row : null;
    }

    /**
     * Fetch the lecturer summary linked to an account.
     *
     * @return array<string, mixed>|null
     */
    private function findDosenProfile(int $idAkun): ?array
    {
        $row = DB::table('dosen')
            ->where('id_akun', $idAkun)
            ->select(['kode_dosen', 'nidn', 'nama_dosen'])
            ->first();

        return $row !== null ? (array) $row : null;
    }

    private function invalidateCurrentSession(Request $request): void
    {
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }
}
