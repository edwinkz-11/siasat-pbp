<?php

namespace App\Http\Middleware;

use App\Support\RiwayatAdmin;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mencatat setiap permintaan Admin yang mengubah data dan berhasil.
 */
class CatatRiwayatAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Koreksi nilai mencatat sendiri di dalam transaksinya.
        if ($request->isMethodSafe() || ! $response->isSuccessful() || $request->routeIs('api.admin.nilai.koreksi')) {
            return $response;
        }

        $sasaran = implode(' / ', array_map('strval', $request->route()?->parameters() ?? []));

        RiwayatAdmin::catat(
            $request,
            Str::after((string) $request->route()?->getName(), 'api.admin.'),
            $sasaran === '' ? null : $sasaran,
        );

        return $response;
    }
}
