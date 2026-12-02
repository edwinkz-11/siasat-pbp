<?php

namespace App\Http\Middleware;

use App\Models\Akun;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAkunRole
{
    /**
     * Ensure the authenticated account is active and holds one of the allowed roles.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $akun = $request->user();

        if (! $akun instanceof Akun) {
            return response()->json([
                'message' => 'Autentikasi diperlukan.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if (! $akun->is_aktif) {
            return response()->json([
                'message' => 'Akun tidak aktif. Hubungi bagian administrasi.',
            ], Response::HTTP_FORBIDDEN);
        }

        if ($roles !== [] && ! $akun->hasRole(...$roles)) {
            return response()->json([
                'message' => 'Anda tidak memiliki hak akses untuk fitur ini.',
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
