<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The "integer" and "numeric" rules accept JSON true as 1, which would silently store a boolean as a number.
 * No admin field is a boolean, so every JSON boolean is turned into a value that fails those rules.
 */
class TolakNilaiBoolean
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isJson()) {
            $request->json()->replace($this->bersihkan($request->json()->all()));
        }

        return $next($request);
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    private function bersihkan(array $data): array
    {
        foreach ($data as $kunci => $nilai) {
            if (is_bool($nilai)) {
                $data[$kunci] = ['boolean' => $nilai];
            } elseif (is_array($nilai)) {
                $data[$kunci] = $this->bersihkan($nilai);
            }
        }

        return $data;
    }
}
