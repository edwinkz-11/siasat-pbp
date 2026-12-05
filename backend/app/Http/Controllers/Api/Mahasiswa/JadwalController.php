<?php

namespace App\Http\Controllers\Api\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KelasRequest;
use App\Support\MahasiswaProfil;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class JadwalController extends Controller
{
    /**
     * Return student banner info, academic periods, and class schedule for the selected period.
     */
    public function index(Request $request): JsonResponse
    {
        $context = $this->resolveScheduleContext($request);
        if ($context instanceof JsonResponse) {
            return $context;
        }

        ['mahasiswa' => $mahasiswa, 'periodes' => $periodes, 'selectedPeriode' => $selectedPeriode] = $context;

        $items = $selectedPeriode === null
            ? collect()
            : $this->loadScheduleItems(
                $mahasiswa->nim,
                (int) $selectedPeriode->id_periode,
                (bool) $selectedPeriode->is_aktif,
            );

        return response()->json([
            'data' => [
                'mahasiswa' => MahasiswaProfil::ringkasanBanner($mahasiswa),
                'periodes' => $this->formatPeriodes($periodes),
                'selected_id_periode' => $selectedPeriode !== null ? (int) $selectedPeriode->id_periode : null,
                'selected_periode_label' => $selectedPeriode !== null ? MahasiswaProfil::formatPeriodeLabel($selectedPeriode) : null,
                'items' => $items->values(),
            ],
        ]);
    }

    /**
     * Return approved schedule rows and filter options for the download schedule page.
     */
    public function rekap(Request $request): JsonResponse
    {
        $context = $this->resolveScheduleContext($request);
        if ($context instanceof JsonResponse) {
            return $context;
        }

        ['mahasiswa' => $mahasiswa, 'periodes' => $periodes, 'selectedPeriode' => $selectedPeriode] = $context;

        $allRows = $selectedPeriode === null
            ? collect()
            : $this->loadApprovedScheduleRows($mahasiswa->nim, (int) $selectedPeriode->id_periode);

        $kodeKelas = trim((string) $request->query('kode_kelas', ''));
        $semesterPaket = trim((string) $request->query('semester_paket', ''));

        $filteredRows = $allRows->filter(function (array $row) use ($kodeKelas, $semesterPaket): bool {
            if ($kodeKelas !== '' && $row['kode_kelas'] !== $kodeKelas) {
                return false;
            }

            if ($semesterPaket !== '' && (string) ($row['semester_paket'] ?? '') !== $semesterPaket) {
                return false;
            }

            return true;
        });

        return response()->json([
            'data' => [
                'mahasiswa' => MahasiswaProfil::ringkasanBanner($mahasiswa),
                'periodes' => $this->formatPeriodes($periodes),
                'selected_id_periode' => $selectedPeriode !== null ? (int) $selectedPeriode->id_periode : null,
                'selected_periode_label' => $selectedPeriode !== null ? MahasiswaProfil::formatPeriodeLabel($selectedPeriode) : null,
                'kelas_options' => $allRows->pluck('kode_kelas')->unique()->sort()->values(),
                'semester_paket_options' => $allRows
                    ->pluck('semester_paket')
                    ->filter(fn ($value): bool => $value !== null)
                    ->unique()
                    ->sort()
                    ->values(),
                'has_any_schedule' => $allRows->isNotEmpty(),
                'items' => $filteredRows->values(),
            ],
        ]);
    }

    /**
     * Export all approved class schedule rows for the selected period as PDF.
     */
    public function pdf(Request $request): Response
    {
        $context = $this->resolveScheduleContext($request);
        if ($context instanceof JsonResponse) {
            return $context;
        }

        ['mahasiswa' => $mahasiswa, 'selectedPeriode' => $selectedPeriode] = $context;

        $rows = $selectedPeriode === null
            ? collect()
            : $this->loadApprovedScheduleRows($mahasiswa->nim, (int) $selectedPeriode->id_periode);

        if ($rows->isEmpty()) {
            return response()->json([
                'message' => 'Belum ada jadwal kuliah berstatus disetujui pada periode ini.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $periodeLabel = MahasiswaProfil::formatPeriodeLabel($selectedPeriode);
        $logoPath = resource_path('images/uksw-logo-gray.png');
        $logoBase64 = is_file($logoPath) ? base64_encode((string) file_get_contents($logoPath)) : null;

        $pdf = Pdf::loadView('pdf.jadwal-kuliah', [
            'mahasiswa' => $mahasiswa,
            'periodeLabel' => $periodeLabel,
            'rows' => $rows->values(),
            'logoBase64' => $logoBase64,
            'printedAt' => now()->locale('id')->translatedFormat('j F Y, H.i'),
        ])->setPaper('a4', 'landscape');

        $dompdf = $pdf->getDomPDF();
        $dompdf->render();
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('Helvetica', 'normal');
        $canvas->page_text(
            $canvas->get_width() - 104,
            $canvas->get_height() - 40,
            'Halaman {PAGE_NUM} dari {PAGE_COUNT}',
            $font,
            7.5,
            [0.27, 0.27, 0.27],
        );

        $filename = sprintf(
            'jadwal-kuliah-%s-%s.pdf',
            $mahasiswa->nim,
            Str::slug($periodeLabel),
        );

        return $pdf->download($filename);
    }

    /**
     * Return approved participants list for a class the student is enrolled in.
     */
    public function peserta(Request $request, int $idKelas): JsonResponse
    {
        $mahasiswa = MahasiswaProfil::findByAkun((int) $request->user()->id_akun);

        if ($mahasiswa === null) {
            return $this->profileNotFound();
        }

        $kelas = DB::table('kelas')
            ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
            ->where('kelas.id_kelas', $idKelas)
            ->select([
                'kelas.id_kelas',
                'kelas.kode_kelas',
                'matakuliah.kode_mk',
                'matakuliah.nama_mk',
            ])
            ->first();

        if ($kelas === null) {
            return response()->json([
                'message' => 'Kelas tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        $enrollment = $this->findActiveEnrollment($mahasiswa->nim, $idKelas, ['DISETUJUI']);

        if ($enrollment === null) {
            return response()->json([
                'message' => 'Anda tidak memiliki akses ke kelas ini.',
            ], Response::HTTP_FORBIDDEN);
        }

        $peserta = DB::table('krs')
            ->join('mahasiswa', 'mahasiswa.nim', '=', 'krs.nim')
            ->where('krs.id_kelas', $idKelas)
            ->where('krs.status', 'DISETUJUI')
            ->orderBy('mahasiswa.nim')
            ->select(['mahasiswa.nim', 'mahasiswa.nama'])
            ->get()
            ->map(fn (object $row): array => [
                'nim' => $row->nim,
                'nama' => $row->nama,
                'is_self' => $row->nim === $mahasiswa->nim,
            ])
            ->values();

        return response()->json([
            'data' => [
                'mahasiswa' => MahasiswaProfil::ringkasanBanner($mahasiswa),
                'kelas' => [
                    'id_kelas' => (int) $kelas->id_kelas,
                    'kode_mk' => $kelas->kode_mk,
                    'nama_mk' => $kelas->nama_mk,
                    'kode_kelas' => $kelas->kode_kelas,
                ],
                'peserta' => $peserta,
            ],
        ]);
    }

    /**
     * Return class summary, meetings with attendance status/messages, and class files.
     */
    public function presensi(Request $request, int $idKelas): JsonResponse
    {
        $mahasiswa = MahasiswaProfil::findByAkun((int) $request->user()->id_akun);

        if ($mahasiswa === null) {
            return $this->profileNotFound();
        }

        $kelas = DB::table('kelas')
            ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
            ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'kelas.id_periode')
            ->where('kelas.id_kelas', $idKelas)
            ->select([
                'kelas.id_kelas',
                'kelas.kode_kelas',
                'matakuliah.kode_mk',
                'matakuliah.nama_mk',
                'periode_akademik.tahun_ajaran',
                'periode_akademik.tipe_semester',
            ])
            ->first();

        if ($kelas === null) {
            return response()->json([
                'message' => 'Kelas tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        $enrollment = $this->findActiveEnrollment($mahasiswa->nim, $idKelas, ['DISETUJUI', 'DIAJUKAN']);

        if ($enrollment === null) {
            return response()->json([
                'message' => 'Anda tidak memiliki akses ke kelas ini.',
            ], Response::HTTP_FORBIDDEN);
        }

        if ($enrollment->status !== 'DISETUJUI') {
            return response()->json([
                'message' => 'Presensi hanya tersedia untuk kelas yang sudah disetujui.',
            ], Response::HTTP_FORBIDDEN);
        }

        $dosen = $this->loadDosenByKelas([$idKelas])->get($idKelas, collect())->values()->all();
        $jadwal = $this->loadJadwalByKelas([$idKelas])->get($idKelas, collect())->values()->all();

        $now = now();
        $pertemuanRows = DB::table('pertemuan')
            ->where('id_kelas', $idKelas)
            ->orderBy('pertemuan_ke')
            ->select([
                'id_pertemuan',
                'pertemuan_ke',
                'tanggal',
                'materi',
                'link_materi',
                'join_meet',
                'presensi_dibuka_at',
                'presensi_ditutup_at',
            ])
            ->get();

        $presensiByPertemuan = DB::table('presensi')
            ->where('id_krs', $enrollment->id_krs)
            ->get()
            ->keyBy('id_pertemuan');

        $hadirCount = 0;

        $pertemuan = $pertemuanRows->map(function (object $row) use ($presensiByPertemuan, $now, &$hadirCount): array {
            $record = $presensiByPertemuan->get($row->id_pertemuan);
            $status = $record?->status;

            if ($status === 'HADIR') {
                $hadirCount++;
            }

            $isOpen = $this->isPresensiOpen($row, $now);
            $isClosed = $row->presensi_dibuka_at !== null
                && $row->presensi_ditutup_at !== null
                && $now->gt(Carbon::parse($row->presensi_ditutup_at));

            return [
                'id_pertemuan' => (int) $row->id_pertemuan,
                'pertemuan_ke' => (int) $row->pertemuan_ke,
                'tanggal' => $row->tanggal,
                'materi' => $row->materi,
                'link_materi' => $row->link_materi,
                'join_meet' => $row->join_meet,
                'is_open' => $isOpen,
                'is_closed' => $isClosed,
                'can_hadir' => $isOpen && $status === null,
                'status' => $status,
                'waktu_presensi' => $record?->waktu_presensi,
                'pesan' => $record?->pesan,
            ];
        })->values();

        $files = DB::table('file_kelas')
            ->where('id_kelas', $idKelas)
            ->orderByDesc('uploaded_at')
            ->orderByDesc('id_file')
            ->select(['id_file', 'nama_file', 'uploaded_at'])
            ->get()
            ->map(fn (object $file): array => [
                'id_file' => (int) $file->id_file,
                'nama_file' => $file->nama_file,
                'uploaded_at' => $file->uploaded_at,
            ])
            ->values();

        return response()->json([
            'data' => [
                'mahasiswa' => MahasiswaProfil::ringkasanBanner($mahasiswa),
                'kelas' => [
                    'id_kelas' => (int) $kelas->id_kelas,
                    'kode_mk' => $kelas->kode_mk,
                    'nama_mk' => $kelas->nama_mk,
                    'kode_kelas' => $kelas->kode_kelas,
                    'periode_label' => MahasiswaProfil::formatPeriodeLabel($kelas),
                    'dosen' => $dosen,
                    'jadwal' => $jadwal,
                    'hadir_count' => $hadirCount,
                    'pertemuan_count' => $pertemuan->count(),
                ],
                'pertemuan' => $pertemuan,
                'files' => $files,
            ],
        ]);
    }

    /**
     * Mark the student present for an open meeting.
     */
    public function hadir(Request $request, int $idKelas, int $idPertemuan): JsonResponse
    {
        $mahasiswa = MahasiswaProfil::findByAkun((int) $request->user()->id_akun);

        if ($mahasiswa === null) {
            return $this->profileNotFound();
        }

        $enrollment = $this->findActiveEnrollment($mahasiswa->nim, $idKelas, ['DISETUJUI']);

        if ($enrollment === null) {
            return response()->json([
                'message' => 'Anda tidak memiliki akses ke kelas ini.',
            ], Response::HTTP_FORBIDDEN);
        }

        $pertemuan = DB::table('pertemuan')
            ->where('id_pertemuan', $idPertemuan)
            ->where('id_kelas', $idKelas)
            ->first();

        if ($pertemuan === null) {
            return response()->json([
                'message' => 'Pertemuan tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        $now = now();

        if (! $this->isPresensiOpen($pertemuan, $now)) {
            return response()->json([
                'message' => 'Presensi untuk pertemuan ini belum dibuka atau sudah ditutup.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $existing = DB::table('presensi')
            ->where('id_pertemuan', $idPertemuan)
            ->where('id_krs', $enrollment->id_krs)
            ->first();

        if ($existing !== null && $existing->status !== null) {
            return response()->json([
                'message' => 'Presensi untuk pertemuan ini sudah tercatat.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $waktuPresensi = $now->toDateTimeString();

        if ($existing !== null) {
            DB::table('presensi')
                ->where('id_presensi', $existing->id_presensi)
                ->update([
                    'status' => 'HADIR',
                    'waktu_presensi' => $waktuPresensi,
                ]);
        } else {
            DB::table('presensi')->insert([
                'id_pertemuan' => $idPertemuan,
                'id_krs' => $enrollment->id_krs,
                'status' => 'HADIR',
                'waktu_presensi' => $waktuPresensi,
            ]);
        }

        return response()->json([
            'message' => 'Presensi berhasil dicatat.',
            'data' => [
                'id_pertemuan' => $idPertemuan,
                'status' => 'HADIR',
                'waktu_presensi' => $waktuPresensi,
            ],
        ]);
    }

    /**
     * Save or update a student's message/comment for a meeting (before or after marking Hadir).
     */
    public function updatePesan(Request $request, int $idKelas, int $idPertemuan): JsonResponse
    {
        $mahasiswa = MahasiswaProfil::findByAkun((int) $request->user()->id_akun);

        if ($mahasiswa === null) {
            return $this->profileNotFound();
        }

        $validated = $request->validate([
            // Baris baru dan tab sah; karakter kendali lain ditolak.
            'pesan' => ['required', 'string', 'max:1000', 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/'],
        ], [
            'pesan.required' => 'Pesan tidak boleh kosong.',
            'pesan.not_regex' => 'Pesan mengandung karakter yang tidak didukung.',
            'pesan.max' => 'Pesan maksimal 1000 karakter.',
        ]);

        $pesan = trim((string) $validated['pesan']);

        if ($pesan === '') {
            return response()->json([
                'message' => 'Pesan tidak boleh kosong.',
                'errors' => ['pesan' => ['Pesan tidak boleh kosong.']],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $enrollment = $this->findActiveEnrollment($mahasiswa->nim, $idKelas, ['DISETUJUI']);

        if ($enrollment === null) {
            return response()->json([
                'message' => 'Anda tidak memiliki akses ke kelas ini.',
            ], Response::HTTP_FORBIDDEN);
        }

        $pertemuanExists = DB::table('pertemuan')
            ->where('id_pertemuan', $idPertemuan)
            ->where('id_kelas', $idKelas)
            ->exists();

        if (! $pertemuanExists) {
            return response()->json([
                'message' => 'Pertemuan tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        $existing = DB::table('presensi')
            ->where('id_pertemuan', $idPertemuan)
            ->where('id_krs', $enrollment->id_krs)
            ->first();

        if ($existing !== null) {
            DB::table('presensi')
                ->where('id_presensi', $existing->id_presensi)
                ->update(['pesan' => $pesan]);
        } else {
            DB::table('presensi')->insert([
                'id_pertemuan' => $idPertemuan,
                'id_krs' => $enrollment->id_krs,
                'status' => null,
                'waktu_presensi' => null,
                'pesan' => $pesan,
            ]);
        }

        return response()->json([
            'message' => 'Pesan berhasil dikirim.',
            'data' => [
                'id_pertemuan' => $idPertemuan,
                'pesan' => $pesan,
            ],
        ]);
    }

    /**
     * Stream a class file (RPS or material) for an enrolled student.
     */
    public function downloadFile(Request $request, int $idKelas, int $idFile): Response
    {
        $mahasiswa = MahasiswaProfil::findByAkun((int) $request->user()->id_akun);

        if ($mahasiswa === null) {
            return $this->profileNotFound();
        }

        $enrollment = $this->findActiveEnrollment($mahasiswa->nim, $idKelas, ['DISETUJUI']);

        if ($enrollment === null) {
            return response()->json([
                'message' => 'Anda tidak memiliki akses ke kelas ini.',
            ], Response::HTTP_FORBIDDEN);
        }

        $file = DB::table('file_kelas')
            ->where('id_file', $idFile)
            ->where('id_kelas', $idKelas)
            ->first();

        if ($file === null || ! Storage::disk('local')->exists($file->url_file)) {
            return response()->json([
                'message' => 'Berkas kelas tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        return Storage::disk('local')->response($file->url_file, $file->nama_file);
    }

    /**
     * @return array{mahasiswa: object, periodes: Collection<int, object>, selectedPeriode: ?object}|JsonResponse
     */
    private function resolveScheduleContext(Request $request): array|JsonResponse
    {
        $mahasiswa = MahasiswaProfil::findByAkun((int) $request->user()->id_akun);

        if ($mahasiswa === null) {
            return $this->profileNotFound();
        }

        $periodes = DB::table('periode_akademik')
            ->orderByDesc('tgl_mulai')
            ->orderByDesc('id_periode')
            ->select(['id_periode', 'tahun_ajaran', 'tipe_semester', 'is_aktif'])
            ->get();

        $selectedPeriode = $this->resolvePeriode($request, $periodes);

        if ($request->query('id_periode') !== null && $selectedPeriode === null) {
            return response()->json([
                'message' => 'Periode akademik tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        return [
            'mahasiswa' => $mahasiswa,
            'periodes' => $periodes,
            'selectedPeriode' => $selectedPeriode,
        ];
    }

    /**
     * @param  Collection<int, object>  $periodes
     * @return Collection<int, array<string, mixed>>
     */
    private function formatPeriodes(Collection $periodes): Collection
    {
        return $periodes->map(fn (object $periode): array => [
            'id_periode' => (int) $periode->id_periode,
            'tahun_ajaran' => $periode->tahun_ajaran,
            'tipe_semester' => $periode->tipe_semester,
            'label' => MahasiswaProfil::formatPeriodeLabel($periode),
            'is_aktif' => (bool) $periode->is_aktif,
        ])->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function loadApprovedScheduleRows(string $nim, int $idPeriode): Collection
    {
        $rows = DB::table('krs')
            ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
            ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
            ->join('jadwal_kelas', 'jadwal_kelas.id_kelas', '=', 'kelas.id_kelas')
            ->join('ruang', 'ruang.id_ruang', '=', 'jadwal_kelas.id_ruang')
            ->where('krs.nim', $nim)
            ->where('kelas.id_periode', $idPeriode)
            ->where('krs.status', 'DISETUJUI')
            ->orderBy('jadwal_kelas.hari')
            ->orderBy('jadwal_kelas.jam_mulai')
            ->orderBy('matakuliah.kode_mk')
            ->orderBy('kelas.kode_kelas')
            ->select([
                'jadwal_kelas.id_jadwal',
                'kelas.id_kelas',
                'kelas.kode_kelas',
                'matakuliah.kode_mk',
                'matakuliah.nama_mk',
                'matakuliah.sks',
                'matakuliah.semester_paket',
                'jadwal_kelas.hari',
                'jadwal_kelas.jam_mulai',
                'jadwal_kelas.jam_selesai',
                'ruang.kode_ruang',
            ])
            ->get();

        if ($rows->isEmpty()) {
            return collect();
        }

        $dosenByKelas = $this->loadDosenByKelas($rows->pluck('id_kelas')->unique()->all());

        return $rows->map(function (object $row) use ($dosenByKelas): array {
            $pengampu = ($dosenByKelas->get($row->id_kelas) ?? collect())
                ->pluck('nama_dosen')
                ->implode(', ');

            return [
                'id_jadwal' => (int) $row->id_jadwal,
                'hari' => (int) $row->hari,
                'hari_nama' => KelasRequest::HARI[(int) $row->hari] ?? '',
                'jam_mulai' => substr((string) $row->jam_mulai, 0, 5),
                'jam_selesai' => substr((string) $row->jam_selesai, 0, 5),
                'kode_mk' => $row->kode_mk,
                'nama_mk' => $row->nama_mk,
                'kode_kelas' => $row->kode_kelas,
                'sks' => (int) $row->sks,
                'semester_paket' => $row->semester_paket !== null ? (int) $row->semester_paket : null,
                'kode_ruang' => $row->kode_ruang,
                'pengampu' => $pengampu !== '' ? $pengampu : '-',
            ];
        });
    }

    private function profileNotFound(): JsonResponse
    {
        return response()->json([
            'message' => 'Profil mahasiswa tidak ditemukan.',
        ], Response::HTTP_NOT_FOUND);
    }

    private function resolvePeriode(Request $request, Collection $periodes): ?object
    {
        $requestedId = $request->query('id_periode');

        if ($requestedId !== null) {
            if (! is_string($requestedId) || ! ctype_digit($requestedId)) {
                return null;
            }

            return $periodes->firstWhere('id_periode', (int) $requestedId);
        }

        return $periodes->firstWhere('is_aktif', true)
            ?? $periodes->firstWhere('is_aktif', 1)
            ?? $periodes->first();
    }

    /**
     * @param  list<string>  $statuses
     */
    private function findActiveEnrollment(string $nim, int $idKelas, array $statuses): ?object
    {
        return DB::table('krs')
            ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
            ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'kelas.id_periode')
            ->where('krs.nim', $nim)
            ->where('krs.id_kelas', $idKelas)
            ->where('periode_akademik.is_aktif', true)
            ->whereIn('krs.status', $statuses)
            ->select(['krs.id_krs', 'krs.status'])
            ->first();
    }

    private function isPresensiOpen(object $pertemuan, Carbon $now): bool
    {
        if ($pertemuan->presensi_dibuka_at === null) {
            return false;
        }

        $openedAt = Carbon::parse($pertemuan->presensi_dibuka_at);

        if ($now->lt($openedAt)) {
            return false;
        }

        if ($pertemuan->presensi_ditutup_at === null) {
            return true;
        }

        return $now->lte(Carbon::parse($pertemuan->presensi_ditutup_at));
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function loadScheduleItems(string $nim, int $idPeriode, bool $isActivePeriode): Collection
    {
        $rows = DB::table('krs')
            ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
            ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
            ->where('krs.nim', $nim)
            ->where('kelas.id_periode', $idPeriode)
            ->whereIn('krs.status', ['DISETUJUI', 'DIAJUKAN'])
            ->orderBy('matakuliah.kode_mk')
            ->orderBy('kelas.kode_kelas')
            ->select([
                'krs.id_krs',
                'krs.id_kelas',
                'krs.status',
                'matakuliah.kode_mk',
                'matakuliah.nama_mk',
                'kelas.kode_kelas',
            ])
            ->get();

        if ($rows->isEmpty()) {
            return collect();
        }

        $kelasIds = $rows->pluck('id_kelas')->unique()->all();
        $krsIds = $rows->pluck('id_krs')->all();

        $dosenByKelas = $this->loadDosenByKelas($kelasIds);
        $jadwalByKelas = $this->loadJadwalByKelas($kelasIds);

        $pertemuanCountByKelas = DB::table('pertemuan')
            ->whereIn('id_kelas', $kelasIds)
            ->selectRaw('id_kelas, COUNT(*) as total')
            ->groupBy('id_kelas')
            ->pluck('total', 'id_kelas');

        $hadirCountByKrs = DB::table('presensi')
            ->whereIn('id_krs', $krsIds)
            ->where('status', 'HADIR')
            ->selectRaw('id_krs, COUNT(*) as total')
            ->groupBy('id_krs')
            ->pluck('total', 'id_krs');

        $rpsFilesByKelas = DB::table('file_kelas')
            ->whereIn('id_kelas', $kelasIds)
            ->orderByDesc('uploaded_at')
            ->orderByDesc('id_file')
            ->select(['id_file', 'id_kelas', 'nama_file'])
            ->get()
            ->filter(fn (object $file): bool => stripos($file->nama_file, 'rps') !== false)
            ->groupBy('id_kelas');

        return $rows->map(function (object $row) use (
            $dosenByKelas,
            $jadwalByKelas,
            $pertemuanCountByKelas,
            $hadirCountByKrs,
            $rpsFilesByKelas,
            $isActivePeriode,
        ): array {
            $rpsFiles = ($rpsFilesByKelas->get($row->id_kelas) ?? collect())
                ->map(fn (object $file): array => [
                    'id_file' => (int) $file->id_file,
                    'nama_file' => $file->nama_file,
                ])
                ->values()
                ->all();

            return [
                'id_krs' => (int) $row->id_krs,
                'id_kelas' => (int) $row->id_kelas,
                'kode_mk' => $row->kode_mk,
                'nama_mk' => $row->nama_mk,
                'kode_kelas' => $row->kode_kelas,
                'status' => $row->status,
                'is_active_period' => $isActivePeriode,
                'dosen' => ($dosenByKelas->get($row->id_kelas) ?? collect())->values()->all(),
                'jadwal' => ($jadwalByKelas->get($row->id_kelas) ?? collect())->values()->all(),
                'hadir_count' => $row->status === 'DISETUJUI' ? (int) ($hadirCountByKrs->get($row->id_krs) ?? 0) : 0,
                'pertemuan_count' => (int) ($pertemuanCountByKelas->get($row->id_kelas) ?? 0),
                'rps_files' => $rpsFiles,
            ];
        });
    }

    /**
     * @param  list<int>  $kelasIds
     * @return Collection<int, Collection<int, array<string, string>>>
     */
    private function loadDosenByKelas(array $kelasIds): Collection
    {
        return DB::table('dosen_kelas')
            ->join('dosen', 'dosen.kode_dosen', '=', 'dosen_kelas.kode_dosen')
            ->whereIn('dosen_kelas.id_kelas', $kelasIds)
            ->orderByRaw("CASE WHEN dosen_kelas.peran = 'KOORDINATOR' THEN 0 ELSE 1 END")
            ->orderBy('dosen.nama_dosen')
            ->select(['dosen_kelas.id_kelas', 'dosen.kode_dosen', 'dosen.nama_dosen'])
            ->get()
            ->groupBy('id_kelas')
            ->map(fn (Collection $group): Collection => $group->map(fn (object $item): array => [
                'kode_dosen' => $item->kode_dosen,
                'nama_dosen' => $item->nama_dosen,
            ]));
    }

    /**
     * @param  list<int>  $kelasIds
     * @return Collection<int, Collection<int, array<string, mixed>>>
     */
    private function loadJadwalByKelas(array $kelasIds): Collection
    {
        return DB::table('jadwal_kelas')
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
            ->groupBy('id_kelas')
            ->map(fn (Collection $group): Collection => $group->map(fn (object $item): array => [
                'hari' => (int) $item->hari,
                'hari_nama' => KelasRequest::HARI[(int) $item->hari] ?? '',
                'jam_mulai' => substr((string) $item->jam_mulai, 0, 5),
                'jam_selesai' => substr((string) $item->jam_selesai, 0, 5),
                'kode_ruang' => $item->kode_ruang,
            ]));
    }
}

