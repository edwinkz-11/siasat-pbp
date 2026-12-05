<?php

namespace App\Http\Controllers\Api\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Support\MahasiswaProfil;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RegistrasiUlangController extends Controller
{
    /**
     * Return active-period re-registration summary and current status for the student.
     */
    public function show(Request $request): JsonResponse
    {
        $mahasiswa = MahasiswaProfil::findByAkun((int) $request->user()->id_akun);

        if ($mahasiswa === null) {
            return response()->json([
                'message' => 'Profil mahasiswa tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            'data' => $this->buildPayload($mahasiswa),
        ]);
    }

    /**
     * Confirm re-registration for the active period and create the registration invoice when applicable.
     */
    public function store(Request $request): JsonResponse
    {
        $mahasiswa = MahasiswaProfil::findByAkun((int) $request->user()->id_akun);

        if ($mahasiswa === null) {
            return response()->json([
                'message' => 'Profil mahasiswa tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        $periodeAktif = $this->findActivePeriode();

        if ($periodeAktif === null) {
            return response()->json([
                'message' => 'Belum ada periode akademik aktif.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $blockReason = $this->blockingReason($mahasiswa, $periodeAktif, now());

        if ($blockReason !== null) {
            return response()->json([
                'message' => $blockReason,
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $outcome = DB::transaction(function () use ($mahasiswa, $periodeAktif): array {
            $now = now();
            $existing = DB::table('registrasi_ulang')
                ->where('nim', $mahasiswa->nim)
                ->where('id_periode', $periodeAktif->id_periode)
                ->lockForUpdate()
                ->first();

            if ($existing !== null && $existing->status === 'SELESAI') {
                return ['already_done' => true, 'invoice_created' => false];
            }

            if ($existing === null) {
                DB::table('registrasi_ulang')->insert([
                    'nim' => $mahasiswa->nim,
                    'id_periode' => $periodeAktif->id_periode,
                    'semester_ke' => $this->computeSemesterKe($mahasiswa->nim, (int) $periodeAktif->id_periode),
                    'beban_sks_maks' => $this->computeBebanSksMaks($mahasiswa->nim, (int) $periodeAktif->id_periode),
                    'status' => 'SELESAI',
                    'tgl_registrasi' => $now,
                ]);
            } else {
                DB::table('registrasi_ulang')
                    ->where('id_registrasi', $existing->id_registrasi)
                    ->update([
                        'status' => 'SELESAI',
                        'tgl_registrasi' => $now,
                    ]);
            }

            $invoiceCreated = $this->createRegistrationInvoice($mahasiswa, $periodeAktif, $now);

            return ['already_done' => false, 'invoice_created' => $invoiceCreated];
        });

        if ($outcome['already_done']) {
            return response()->json([
                'message' => 'Registrasi ulang periode ini sudah selesai.',
            ], Response::HTTP_CONFLICT);
        }

        return response()->json([
            'message' => $outcome['invoice_created']
                ? 'Registrasi ulang selesai. Tagihan sudah terbentuk.'
                : 'Registrasi ulang selesai.',
            'data' => $this->buildPayload($mahasiswa),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPayload(object $mahasiswa): array
    {
        $summary = MahasiswaProfil::ringkasanBanner($mahasiswa);
        $periodeAktif = $this->findActivePeriode();

        if ($periodeAktif === null) {
            return [
                'mahasiswa' => $summary,
                'registrasi' => null,
            ];
        }

        $existing = DB::table('registrasi_ulang')
            ->where('nim', $mahasiswa->nim)
            ->where('id_periode', $periodeAktif->id_periode)
            ->first();

        $status = $existing !== null ? $existing->status : 'BELUM';
        $semesterKe = $existing !== null
            ? (int) $existing->semester_ke
            : $this->computeSemesterKe($mahasiswa->nim, (int) $periodeAktif->id_periode);
        $bebanSksMaks = $existing !== null
            ? (int) $existing->beban_sks_maks
            : $this->computeBebanSksMaks($mahasiswa->nim, (int) $periodeAktif->id_periode);

        $blockReason = $status === 'SELESAI'
            ? null
            : $this->blockingReason($mahasiswa, $periodeAktif, now());

        return [
            'mahasiswa' => $summary,
            'registrasi' => [
                'id_periode' => (int) $periodeAktif->id_periode,
                'periode_label' => MahasiswaProfil::formatPeriodeLabel($periodeAktif),
                'reg_ulang_buka' => $periodeAktif->reg_ulang_buka,
                'reg_ulang_tutup' => $periodeAktif->reg_ulang_tutup,
                'semester_ke' => $semesterKe,
                'beban_sks_maks' => $bebanSksMaks,
                'status' => $status,
                'tgl_registrasi' => $existing?->tgl_registrasi,
                'bisa_konfirmasi' => $status !== 'SELESAI' && $blockReason === null,
                'pesan_blokir' => $blockReason,
            ],
        ];
    }

    private function findActivePeriode(): ?object
    {
        return DB::table('periode_akademik')
            ->where('is_aktif', true)
            ->first();
    }

    private function blockingReason(object $mahasiswa, object $periodeAktif, Carbon $now): ?string
    {
        if ($mahasiswa->status_akademik !== 'AKTIF') {
            return 'Hanya mahasiswa dengan status akademik aktif yang dapat melakukan registrasi ulang.';
        }

        $buka = Carbon::parse($periodeAktif->reg_ulang_buka);
        $tutup = Carbon::parse($periodeAktif->reg_ulang_tutup);

        if ($now->lt($buka)) {
            return 'Masa registrasi ulang belum dibuka.';
        }

        if ($now->gt($tutup)) {
            return 'Masa registrasi ulang sudah ditutup.';
        }

        return null;
    }

    private function computeSemesterKe(string $nim, int $idPeriodeAktif): int
    {
        $priorCompleted = DB::table('registrasi_ulang')
            ->where('nim', $nim)
            ->where('status', 'SELESAI')
            ->where('id_periode', '!=', $idPeriodeAktif)
            ->count();

        return $priorCompleted + 1;
    }

    private function computeBebanSksMaks(string $nim, int $idPeriodeAktif): int
    {
        $latestPeriodeId = DB::table('nilai')
            ->join('krs', 'krs.id_krs', '=', 'nilai.id_krs')
            ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
            ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'kelas.id_periode')
            ->where('krs.nim', $nim)
            ->where('krs.status', 'DISETUJUI')
            ->where('kelas.id_periode', '!=', $idPeriodeAktif)
            ->orderByDesc('periode_akademik.tgl_mulai')
            ->orderByDesc('periode_akademik.id_periode')
            ->value('kelas.id_periode');

        if ($latestPeriodeId === null) {
            return 20;
        }

        $rows = DB::table('krs')
            ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
            ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
            ->join('nilai', 'nilai.id_krs', '=', 'krs.id_krs')
            ->leftJoin('skala_nilai', 'skala_nilai.nilai_huruf', '=', 'nilai.nilai_huruf')
            ->where('krs.nim', $nim)
            ->where('krs.status', 'DISETUJUI')
            ->where('kelas.id_periode', $latestPeriodeId)
            ->select([
                'krs.id_krs',
                'krs.jenis_ambil',
                'matakuliah.kode_mk',
                'matakuliah.nama_mk',
                'matakuliah.sks as mk_sks',
                'nilai.id_nilai',
                'nilai.nilai_huruf',
                'nilai.nilai_huruf_snapshot',
                'nilai.bobot_snapshot',
                'nilai.sks_snapshot',
                'skala_nilai.bobot as skala_bobot',
            ])
            ->get();

        $gradedSks = 0;
        $totalAk = 0.0;

        foreach ($rows as $row) {
            $item = MahasiswaProfil::mapNilaiItem($row);
            $gradedSks += $item['sks'];
            $totalAk += (float) $item['ak'];
        }

        if ($gradedSks === 0) {
            return 20;
        }

        $ips = round($totalAk / $gradedSks, 2);

        return match (true) {
            $ips >= 3.00 => 24,
            $ips >= 2.50 => 22,
            default => 20,
        };
    }

    private function createRegistrationInvoice(object $mahasiswa, object $periodeAktif, Carbon $now): bool
    {
        $hasExistingInvoice = DB::table('tagihan')
            ->where('nim', $mahasiswa->nim)
            ->where('id_periode', $periodeAktif->id_periode)
            ->where('jenis', 'REGISTRASI')
            ->where('status', '!=', 'BATAL')
            ->exists();

        if ($hasExistingInvoice) {
            return false;
        }

        $detail = [];

        if ((float) $mahasiswa->biaya_registrasi > 0) {
            $detail[] = [
                'nama_komponen' => 'Biaya registrasi',
                'nominal' => (float) $mahasiswa->biaya_registrasi,
            ];
        }

        if ((float) $mahasiswa->biaya_bpp > 0) {
            $detail[] = [
                'nama_komponen' => 'BPP',
                'nominal' => (float) $mahasiswa->biaya_bpp,
            ];
        }

        if ($detail === []) {
            return false;
        }

        $urutan = DB::table('tagihan')
            ->where('nim', $mahasiswa->nim)
            ->where('id_periode', $periodeAktif->id_periode)
            ->where('jenis', 'REGISTRASI')
            ->count() + 1;

        $totalTagihan = array_sum(array_column($detail, 'nominal'));

        $idTagihan = DB::table('tagihan')->insertGetId([
            'nim' => $mahasiswa->nim,
            'id_periode' => $periodeAktif->id_periode,
            'jenis' => 'REGISTRASI',
            'no_tagihan' => sprintf('INV/%d/%s/R/%d', $periodeAktif->id_periode, $mahasiswa->nim, $urutan),
            'jatuh_tempo' => Carbon::parse($periodeAktif->reg_ulang_tutup)->toDateString(),
            'total_tagihan' => $totalTagihan,
            'status' => 'BELUM_LUNAS',
            'created_at' => $now,
        ]);

        foreach ($detail as $item) {
            DB::table('tagihan_detail')->insert([
                'id_tagihan' => $idTagihan,
                'nama_komponen' => $item['nama_komponen'],
                'nominal' => $item['nominal'],
            ]);
        }

        return true;
    }
}

