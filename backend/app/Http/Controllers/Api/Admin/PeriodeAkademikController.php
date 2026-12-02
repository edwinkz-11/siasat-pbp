<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PeriodeAkademikRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class PeriodeAkademikController extends Controller
{
    /**
     * Tables that reference a period and therefore block its deletion.
     *
     * @var list<string>
     */
    private const REFERENCING_TABLES = ['registrasi_ulang', 'tagihan', 'kelas'];

    /**
     * List every academic period, newest first.
     */
    public function index(): JsonResponse
    {
        $periode = DB::table('periode_akademik')
            ->orderByDesc('tgl_mulai')
            ->orderByDesc('id_periode')
            ->get()
            ->map(fn (object $row): array => $this->formatPeriode($row))
            ->all();

        return response()->json(['data' => $periode]);
    }

    /**
     * Create a new academic period. A new period always starts inactive.
     */
    public function store(PeriodeAkademikRequest $request): JsonResponse
    {
        $idPeriode = DB::table('periode_akademik')->insertGetId([
            ...$this->payloadFrom($request),
            'is_aktif' => false,
        ]);

        return response()->json([
            'message' => 'Periode akademik berhasil ditambahkan.',
            'data' => $this->formatPeriode($this->findPeriode($idPeriode)),
        ], Response::HTTP_CREATED);
    }

    /**
     * Update the data of an academic period. Activation is handled separately.
     */
    public function update(PeriodeAkademikRequest $request, int $idPeriode): JsonResponse
    {
        if ($this->findPeriode($idPeriode) === null) {
            return $this->notFound();
        }

        DB::table('periode_akademik')
            ->where('id_periode', $idPeriode)
            ->update($this->payloadFrom($request));

        return response()->json([
            'message' => 'Periode akademik berhasil diperbarui.',
            'data' => $this->formatPeriode($this->findPeriode($idPeriode)),
        ]);
    }

    /**
     * Make one period the only active period.
     */
    public function activate(int $idPeriode): JsonResponse
    {
        if ($this->findPeriode($idPeriode) === null) {
            return $this->notFound();
        }

        DB::transaction(function () use ($idPeriode): void {
            DB::table('periode_akademik')
                ->where('id_periode', '!=', $idPeriode)
                ->where('is_aktif', true)
                ->update(['is_aktif' => false]);

            DB::table('periode_akademik')
                ->where('id_periode', $idPeriode)
                ->update(['is_aktif' => true]);
        });

        return response()->json([
            'message' => 'Periode akademik berhasil diaktifkan.',
            'data' => $this->formatPeriode($this->findPeriode($idPeriode)),
        ]);
    }

    /**
     * Deactivate a period without activating another one.
     */
    public function deactivate(int $idPeriode): JsonResponse
    {
        if ($this->findPeriode($idPeriode) === null) {
            return $this->notFound();
        }

        DB::table('periode_akademik')
            ->where('id_periode', $idPeriode)
            ->update(['is_aktif' => false]);

        return response()->json([
            'message' => 'Periode akademik berhasil dinonaktifkan.',
            'data' => $this->formatPeriode($this->findPeriode($idPeriode)),
        ]);
    }

    /**
     * Delete a period that is inactive and not yet used by other data.
     */
    public function destroy(int $idPeriode): JsonResponse
    {
        $periode = $this->findPeriode($idPeriode);

        if ($periode === null) {
            return $this->notFound();
        }

        if ((bool) $periode->is_aktif) {
            return response()->json([
                'message' => 'Periode yang sedang aktif tidak dapat dihapus. Nonaktifkan terlebih dahulu.',
            ], Response::HTTP_CONFLICT);
        }

        foreach (self::REFERENCING_TABLES as $table) {
            if (DB::table($table)->where('id_periode', $idPeriode)->exists()) {
                return response()->json([
                    'message' => 'Periode ini sudah dipakai oleh data lain sehingga tidak dapat dihapus.',
                ], Response::HTTP_CONFLICT);
            }
        }

        DB::table('periode_akademik')->where('id_periode', $idPeriode)->delete();

        return response()->json([
            'message' => 'Periode akademik berhasil dihapus.',
        ]);
    }

    /**
     * Normalize the validated request into column values.
     *
     * @return array<string, string>
     */
    private function payloadFrom(PeriodeAkademikRequest $request): array
    {
        $validated = $request->validated();

        return [
            'tahun_ajaran' => $validated['tahun_ajaran'],
            'tipe_semester' => $validated['tipe_semester'],
            'tgl_mulai' => Carbon::parse($validated['tgl_mulai'])->toDateString(),
            'tgl_selesai' => Carbon::parse($validated['tgl_selesai'])->toDateString(),
            'reg_ulang_buka' => Carbon::parse($validated['reg_ulang_buka'])->toDateTimeString(),
            'reg_ulang_tutup' => Carbon::parse($validated['reg_ulang_tutup'])->toDateTimeString(),
            'krs_buka' => Carbon::parse($validated['krs_buka'])->toDateTimeString(),
            'krs_tutup' => Carbon::parse($validated['krs_tutup'])->toDateTimeString(),
        ];
    }

    private function findPeriode(int $idPeriode): ?object
    {
        return DB::table('periode_akademik')->where('id_periode', $idPeriode)->first();
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'message' => 'Periode akademik tidak ditemukan.',
        ], Response::HTTP_NOT_FOUND);
    }

    /**
     * Shape a period row for the API, including the state of each time window.
     *
     * @return array<string, mixed>
     */
    private function formatPeriode(object $row): array
    {
        return [
            'id_periode' => (int) $row->id_periode,
            'tahun_ajaran' => $row->tahun_ajaran,
            'tipe_semester' => $row->tipe_semester,
            'tgl_mulai' => Carbon::parse($row->tgl_mulai)->toDateString(),
            'tgl_selesai' => Carbon::parse($row->tgl_selesai)->toDateString(),
            'reg_ulang_buka' => Carbon::parse($row->reg_ulang_buka)->format('Y-m-d\TH:i'),
            'reg_ulang_tutup' => Carbon::parse($row->reg_ulang_tutup)->format('Y-m-d\TH:i'),
            'krs_buka' => Carbon::parse($row->krs_buka)->format('Y-m-d\TH:i'),
            'krs_tutup' => Carbon::parse($row->krs_tutup)->format('Y-m-d\TH:i'),
            'is_aktif' => (bool) $row->is_aktif,
            'status_reg_ulang' => $this->windowStatus($row->reg_ulang_buka, $row->reg_ulang_tutup),
            'status_krs' => $this->windowStatus($row->krs_buka, $row->krs_tutup),
        ];
    }

    /**
     * Describe whether a time window has not opened yet, is open, or has closed.
     */
    private function windowStatus(string $buka, string $tutup): string
    {
        $now = now();

        if ($now->lt(Carbon::parse($buka))) {
            return 'BELUM_DIBUKA';
        }

        return $now->lte(Carbon::parse($tutup)) ? 'DIBUKA' : 'DITUTUP';
    }
}
