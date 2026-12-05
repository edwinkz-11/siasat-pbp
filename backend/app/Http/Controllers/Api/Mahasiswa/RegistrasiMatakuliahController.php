<?php

namespace App\Http\Controllers\Api\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KelasRequest;
use App\Support\MahasiswaProfil;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RegistrasiMatakuliahController extends Controller
{
    private const STATUS_AKTIF_KRS = ['DIAJUKAN', 'DISETUJUI'];

    /**
     * Return active-period course registration offerings or blocking reason for the student.
     */
    public function index(Request $request): JsonResponse
    {
        $mahasiswa = MahasiswaProfil::findByAkun((int) $request->user()->id_akun);

        if ($mahasiswa === null) {
            return response()->json([
                'message' => 'Profil mahasiswa tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        $periodeAktif = $this->findActivePeriode();
        $blockReason = $this->accessBlockingReason($mahasiswa, $periodeAktif, now());

        if ($blockReason !== null) {
            $summary = MahasiswaProfil::ringkasanBanner($mahasiswa);

            return response()->json([
                'data' => [
                    'mahasiswa' => $summary,
                    'dibuka' => false,
                    'pesan_blokir' => $blockReason,
                    'periode_label' => $periodeAktif !== null ? MahasiswaProfil::formatPeriodeLabel($periodeAktif) : null,
                    'total_sks_diambil' => 0,
                    'beban_sks_maks' => $summary['beban_sks_maks'],
                    'items' => [],
                ],
            ]);
        }

        return response()->json([
            'data' => $this->buildOpenPayload($mahasiswa, $periodeAktif),
        ]);
    }

    /**
     * Enroll the student in a class for the active period with SKS, quota, duplicate, and schedule checks.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_kelas' => ['required', 'integer', 'min:1'],
        ], [
            'id_kelas.required' => 'Kelas wajib dipilih.',
            'id_kelas.integer' => 'Pilihan kelas tidak valid.',
            'id_kelas.min' => 'Pilihan kelas tidak valid.',
        ]);

        $mahasiswa = MahasiswaProfil::findByAkun((int) $request->user()->id_akun);

        if ($mahasiswa === null) {
            return response()->json([
                'message' => 'Profil mahasiswa tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        $periodeAktif = $this->findActivePeriode();
        $blockReason = $this->accessBlockingReason($mahasiswa, $periodeAktif, now());

        if ($blockReason !== null) {
            return response()->json([
                'message' => $blockReason,
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $idKelas = (int) $validated['id_kelas'];

        $outcome = DB::transaction(function () use ($mahasiswa, $periodeAktif, $idKelas): array {
            $registrasi = DB::table('registrasi_ulang')
                ->where('nim', $mahasiswa->nim)
                ->where('id_periode', $periodeAktif->id_periode)
                ->where('status', 'SELESAI')
                ->lockForUpdate()
                ->first();

            if ($registrasi === null) {
                return ['status' => Response::HTTP_UNPROCESSABLE_ENTITY, 'message' => 'Anda harus menyelesaikan registrasi ulang terlebih dahulu.'];
            }

            $target = DB::table('kelas')
                ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
                ->where('kelas.id_kelas', $idKelas)
                ->where('kelas.id_periode', $periodeAktif->id_periode)
                ->where('matakuliah.id_prodi', $mahasiswa->id_prodi)
                ->select([
                    'kelas.id_kelas',
                    'kelas.kode_mk',
                    'kelas.kuota',
                    'matakuliah.sks',
                ])
                ->lockForUpdate()
                ->first();

            if ($target === null) {
                return ['status' => Response::HTTP_NOT_FOUND, 'message' => 'Kelas tidak ditemukan pada periode aktif.'];
            }

            $takenRows = DB::table('krs')
                ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
                ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
                ->where('krs.nim', $mahasiswa->nim)
                ->where('kelas.id_periode', $periodeAktif->id_periode)
                ->whereIn('krs.status', self::STATUS_AKTIF_KRS)
                ->select([
                    'krs.id_kelas',
                    'kelas.kode_mk',
                    'matakuliah.sks',
                ])
                ->lockForUpdate()
                ->get();

            if ($takenRows->contains('id_kelas', $idKelas)) {
                return ['status' => Response::HTTP_CONFLICT, 'message' => 'Matakuliah pada kelas ini sudah diambil.'];
            }

            if ($takenRows->contains('kode_mk', $target->kode_mk)) {
                return ['status' => Response::HTTP_UNPROCESSABLE_ENTITY, 'message' => 'Matakuliah ini sudah diambil pada kelas lain di periode ini.'];
            }

            $takenSks = (int) $takenRows->sum('sks');
            $bebanSksMaks = (int) $registrasi->beban_sks_maks;

            if ($takenSks + (int) $target->sks > $bebanSksMaks) {
                return ['status' => Response::HTTP_UNPROCESSABLE_ENTITY, 'message' => "Total SKS melebihi batas maksimal ({$bebanSksMaks} sks)."];
            }

            $terisi = DB::table('krs')
                ->where('id_kelas', $idKelas)
                ->whereIn('status', self::STATUS_AKTIF_KRS)
                ->lockForUpdate()
                ->count();

            if ($terisi >= (int) $target->kuota) {
                return ['status' => Response::HTTP_UNPROCESSABLE_ENTITY, 'message' => 'Kuota kelas sudah penuh.'];
            }

            if ($this->hasScheduleClash($idKelas, $takenRows->pluck('id_kelas')->all())) {
                return ['status' => Response::HTTP_UNPROCESSABLE_ENTITY, 'message' => 'Jadwal kelas bentrok dengan matakuliah yang sudah diambil.'];
            }

            $isRetake = DB::table('krs')
                ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
                ->where('krs.nim', $mahasiswa->nim)
                ->where('krs.status', 'DISETUJUI')
                ->where('kelas.kode_mk', $target->kode_mk)
                ->where('kelas.id_periode', '!=', $periodeAktif->id_periode)
                ->exists();

            $jenisAmbil = $isRetake ? 'U' : 'B';
            $now = now();

            $existingInactive = DB::table('krs')
                ->where('nim', $mahasiswa->nim)
                ->where('id_kelas', $idKelas)
                ->lockForUpdate()
                ->first();

            if ($existingInactive !== null) {
                DB::table('krs')
                    ->where('id_krs', $existingInactive->id_krs)
                    ->update([
                        'jenis_ambil' => $jenisAmbil,
                        'status' => 'DIAJUKAN',
                        'disetujui_oleh' => null,
                        'tgl_persetujuan' => null,
                        'keterangan' => null,
                        'tgl_ambil' => $now,
                    ]);
            } else {
                DB::table('krs')->insert([
                    'nim' => $mahasiswa->nim,
                    'id_kelas' => $idKelas,
                    'jenis_ambil' => $jenisAmbil,
                    'status' => 'DIAJUKAN',
                    'tgl_ambil' => $now,
                ]);
            }

            return ['status' => Response::HTTP_CREATED];
        });

        if ($outcome['status'] !== Response::HTTP_CREATED) {
            return response()->json([
                'message' => $outcome['message'],
            ], $outcome['status']);
        }

        return response()->json([
            'message' => 'Mata kuliah diajukan, menunggu persetujuan dosen wali',
            'data' => $this->buildOpenPayload($mahasiswa, $periodeAktif),
        ], Response::HTTP_CREATED);
    }

    private function findActivePeriode(): ?object
    {
        return DB::table('periode_akademik')
            ->where('is_aktif', true)
            ->first();
    }

    private function accessBlockingReason(object $mahasiswa, ?object $periodeAktif, Carbon $now): ?string
    {
        if ($periodeAktif === null) {
            return 'Belum ada periode akademik aktif.';
        }

        if ($mahasiswa->status_akademik !== 'AKTIF') {
            return 'Hanya mahasiswa dengan status akademik aktif yang dapat melakukan registrasi matakuliah.';
        }

        $registrasiSelesai = DB::table('registrasi_ulang')
            ->where('nim', $mahasiswa->nim)
            ->where('id_periode', $periodeAktif->id_periode)
            ->where('status', 'SELESAI')
            ->exists();

        if (! $registrasiSelesai) {
            return 'Anda harus menyelesaikan registrasi ulang terlebih dahulu.';
        }

        $tagihanStatuses = DB::table('tagihan')
            ->where('nim', $mahasiswa->nim)
            ->where('id_periode', $periodeAktif->id_periode)
            ->where('jenis', 'REGISTRASI')
            ->where('status', '!=', 'BATAL')
            ->pluck('status');

        $hasUnpaidInvoice = $tagihanStatuses->contains(fn (string $status): bool => $status !== 'LUNAS');
        $requiresPaidInvoice = ((float) $mahasiswa->biaya_registrasi + (float) $mahasiswa->biaya_bpp) > 0;

        if ($hasUnpaidInvoice || ($requiresPaidInvoice && ! $tagihanStatuses->contains('LUNAS'))) {
            return 'Tagihan registrasi ulang periode ini belum lunas.';
        }

        $buka = Carbon::parse($periodeAktif->krs_buka);
        $tutup = Carbon::parse($periodeAktif->krs_tutup);

        if ($now->lt($buka)) {
            return 'Masa registrasi matakuliah belum dibuka.';
        }

        if ($now->gt($tutup)) {
            return 'Masa registrasi matakuliah sudah ditutup.';
        }

        return null;
    }

    /**
     * @param  array<int, int>  $takenKelasIds
     */
    private function hasScheduleClash(int $targetKelasId, array $takenKelasIds): bool
    {
        if ($takenKelasIds === []) {
            return false;
        }

        $targetSlots = DB::table('jadwal_kelas')
            ->where('id_kelas', $targetKelasId)
            ->select(['hari', 'jam_mulai', 'jam_selesai'])
            ->get();

        if ($targetSlots->isEmpty()) {
            return false;
        }

        $takenSlots = DB::table('jadwal_kelas')
            ->whereIn('id_kelas', $takenKelasIds)
            ->select(['hari', 'jam_mulai', 'jam_selesai'])
            ->get();

        foreach ($targetSlots as $a) {
            foreach ($takenSlots as $b) {
                if ((int) $a->hari === (int) $b->hari
                    && $a->jam_mulai < $b->jam_selesai
                    && $a->jam_selesai > $b->jam_mulai) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildOpenPayload(object $mahasiswa, object $periodeAktif): array
    {
        $summary = MahasiswaProfil::ringkasanBanner($mahasiswa);

        $rows = DB::table('kelas')
            ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
            ->where('kelas.id_periode', $periodeAktif->id_periode)
            ->where('matakuliah.id_prodi', $mahasiswa->id_prodi)
            ->orderBy('matakuliah.kode_mk')
            ->orderBy('kelas.kode_kelas')
            ->select([
                'kelas.id_kelas',
                'kelas.kode_kelas',
                'kelas.kuota',
                'matakuliah.kode_mk',
                'matakuliah.nama_mk',
                'matakuliah.sks',
            ])
            ->get();

        $kelasIds = $rows->pluck('id_kelas')->all();

        $dosenByKelas = $kelasIds === [] ? collect() : DB::table('dosen_kelas')
            ->join('dosen', 'dosen.kode_dosen', '=', 'dosen_kelas.kode_dosen')
            ->whereIn('dosen_kelas.id_kelas', $kelasIds)
            ->orderByRaw("CASE WHEN dosen_kelas.peran = 'KOORDINATOR' THEN 0 ELSE 1 END")
            ->orderBy('dosen.nama_dosen')
            ->select(['dosen_kelas.id_kelas', 'dosen.nama_dosen'])
            ->get()
            ->groupBy('id_kelas');

        $jadwalByKelas = $kelasIds === [] ? collect() : DB::table('jadwal_kelas')
            ->join('ruang', 'ruang.id_ruang', '=', 'jadwal_kelas.id_ruang')
            ->whereIn('jadwal_kelas.id_kelas', $kelasIds)
            ->orderBy('jadwal_kelas.hari')
            ->orderBy('jadwal_kelas.jam_mulai')
            ->select([
                'jadwal_kelas.id_kelas',
                'jadwal_kelas.hari',
                'jadwal_kelas.jam_mulai',
                'jadwal_kelas.jam_selesai',
                'ruang.kode_ruang',
            ])
            ->get()
            ->groupBy('id_kelas');

        $terisiByKelas = $kelasIds === [] ? collect() : DB::table('krs')
            ->whereIn('id_kelas', $kelasIds)
            ->whereIn('status', self::STATUS_AKTIF_KRS)
            ->groupBy('id_kelas')
            ->selectRaw('id_kelas, COUNT(*) as total')
            ->pluck('total', 'id_kelas');

        $takenByKelas = DB::table('krs')
            ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
            ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
            ->where('krs.nim', $mahasiswa->nim)
            ->where('kelas.id_periode', $periodeAktif->id_periode)
            ->whereIn('krs.status', self::STATUS_AKTIF_KRS)
            ->select(['krs.id_kelas', 'krs.status', 'matakuliah.sks'])
            ->get()
            ->keyBy('id_kelas');

        $totalSksDiambil = (int) $takenByKelas->sum('sks');

        $items = $rows->map(function (object $row) use ($dosenByKelas, $jadwalByKelas, $terisiByKelas, $takenByKelas): array {
            $terisi = (int) ($terisiByKelas->get($row->id_kelas) ?? 0);
            $kuota = (int) $row->kuota;
            $taken = $takenByKelas->get($row->id_kelas);

            $dosen = ($dosenByKelas->get($row->id_kelas) ?? collect())
                ->pluck('nama_dosen')
                ->values()
                ->all();

            $jadwal = ($jadwalByKelas->get($row->id_kelas) ?? collect())
                ->map(fn (object $item): array => [
                    'hari' => (int) $item->hari,
                    'hari_nama' => KelasRequest::HARI[(int) $item->hari] ?? '',
                    'jam_mulai' => substr((string) $item->jam_mulai, 0, 5),
                    'jam_selesai' => substr((string) $item->jam_selesai, 0, 5),
                    'kode_ruang' => $item->kode_ruang,
                ])
                ->values()
                ->all();

            return [
                'id_kelas' => (int) $row->id_kelas,
                'kode_mk' => $row->kode_mk,
                'nama_mk' => $row->nama_mk,
                'kode_kelas' => $row->kode_kelas,
                'sks' => (int) $row->sks,
                'dosen' => $dosen,
                'jadwal' => $jadwal,
                'kuota' => $kuota,
                'sisa_kuota' => max(0, $kuota - $terisi),
                'diambil' => $taken !== null,
                'status_krs' => $taken?->status,
            ];
        })->values()->all();

        return [
            'mahasiswa' => $summary,
            'dibuka' => true,
            'pesan_blokir' => null,
            'periode_label' => MahasiswaProfil::formatPeriodeLabel($periodeAktif),
            'total_sks_diambil' => $totalSksDiambil,
            'beban_sks_maks' => $summary['beban_sks_maks'],
            'items' => $items,
        ];
    }
}

