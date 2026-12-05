<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Support\RiwayatAdmin;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class RiwayatController extends Controller
{
    private const BATAS = 200;

    public function index(): JsonResponse
    {
        $data = DB::table('riwayat_admin')
            ->orderByDesc('id_riwayat')
            ->limit(self::BATAS)
            ->get()
            ->map(fn (object $row): array => [
                'id_riwayat' => (int) $row->id_riwayat,
                'waktu' => $row->created_at,
                'username' => $row->username,
                'aksi' => RiwayatAdmin::label($row->aksi),
                'sasaran' => $row->sasaran,
                'keterangan' => $row->keterangan,
            ]);

        return response()->json(['data' => $data]);
    }
}
