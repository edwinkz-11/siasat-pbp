<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class SiasatDemoSeeder extends Seeder
{
    private const STUDENT_SERVICE_FEE = 150000;

    /**
     * Seed the SIASAT demo dataset matching the SRS schema.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Seed demo tidak boleh dijalankan di production.');
        }

        if (DB::table('akun')->exists()) {
            return;
        }

        DB::transaction(function (): void {
            $now = now();
            $passwordHash = Hash::make('password123');

            $this->createAkun('admin', 'admin@siasat.test', 'ADMIN', $passwordHash, $now);

            $ftiId = DB::table('fakultas')->insertGetId([
                'kode_fakultas' => 'FTI',
                'nama_fakultas' => 'Fakultas Teknologi Informasi',
            ]);

            $fiskomId = DB::table('fakultas')->insertGetId([
                'kode_fakultas' => 'FISKOM',
                'nama_fakultas' => 'Fakultas Ilmu Sosial dan Ilmu Komunikasi',
            ]);

            $tiId = $this->createProdi($ftiId, '672', 'Teknik Informatika');
            $this->createProdi($fiskomId, '362', 'Ilmu Komunikasi');

            $lecturerCodes = [];

            foreach ([
                ['dosen1', 'D001', '0600000001', 'Budi Santoso, M.Kom.'],
                ['dosen2', 'D002', '0600000002', 'Maria Wulandari, M.T.'],
                ['dosen3', 'D003', '0600000003', 'Yohanes Prakoso, M.Cs.'],
            ] as [$username, $kodeDosen, $nidn, $namaDosen]) {
                $idAkun = $this->createAkun($username, "{$username}@siasat.test", 'DOSEN', $passwordHash, $now);

                DB::table('dosen')->insert([
                    'kode_dosen' => $kodeDosen,
                    'id_akun' => $idAkun,
                    'nidn' => $nidn,
                    'nama_dosen' => $namaDosen,
                ]);

                $lecturerCodes[] = $kodeDosen;
            }

            $studentNims = [];

            foreach ([
                ['672025001', 'Andreas Nugroho', 0],
                ['672025002', 'Bella Kristiani', 0],
                ['672025003', 'Christian Wijaya', 0],
                ['672025004', 'Dina Maharani', 1],
            ] as [$nim, $nama, $advisorIndex]) {
                $idAkun = $this->createAkun($nim, "{$nim}@student.siasat.test", 'MAHASISWA', $passwordHash, $now);

                DB::table('mahasiswa')->insert([
                    'nim' => $nim,
                    'id_prodi' => $tiId,
                    'id_akun' => $idAkun,
                    'kode_dosen_pa' => $lecturerCodes[$advisorIndex],
                    'nama' => $nama,
                    'angkatan' => 2025,
                    'status_akademik' => 'AKTIF',
                    'created_at' => $now,
                ]);

                $studentNims[] = $nim;
            }

            $nik = '3300000000000011';

            DB::table('data_administrasi')->insert([
                'nim' => $studentNims[0],
                'tempat_lahir' => 'Salatiga',
                'tanggal_lahir' => '2006-04-12',
                'no_kk' => Crypt::encryptString('3300000000000001'),
                'nik' => Crypt::encryptString($nik),
                'nik_hash' => hash_hmac('sha256', $nik, (string) config('app.key')),
                'no_hp' => '081200000001',
                'email_kontak' => 'andreas@contoh.test',
                'no_rekening' => Crypt::encryptString('1234567890'),
                'nama_bank' => 'BNI',
                'atas_nama_rekening' => 'Andreas Nugroho',
                'hubungan_pemilik_rekening' => 'Pribadi',
                'updated_at' => $now,
            ]);

            foreach ([
                ['A', 4.00, 85.00, 100.00],
                ['AB', 3.50, 80.00, 84.99],
                ['B', 3.00, 70.00, 79.99],
                ['BC', 2.50, 65.00, 69.99],
                ['C', 2.00, 55.00, 64.99],
                ['D', 1.00, 40.00, 54.99],
                ['E', 0.00, 0.00, 39.99],
            ] as [$nilaiHuruf, $bobot, $nilaiMin, $nilaiMax]) {
                DB::table('skala_nilai')->insert([
                    'nilai_huruf' => $nilaiHuruf,
                    'bobot' => $bobot,
                    'nilai_min' => $nilaiMin,
                    'nilai_max' => $nilaiMax,
                ]);
            }

            $courses = [];

            foreach ([
                ['TC101', 'Algoritma dan Pemrograman', 2, 2, 1],
                ['TC102', 'Matematika Diskrit', 3, 0, 1],
                ['TC103', 'Pengantar Teknologi Informasi', 2, 0, 1],
                ['TC201', 'Struktur Data', 2, 1, 2],
                ['TC202', 'Basis Data', 2, 1, 2],
                ['TC301', 'Pemrograman Berbasis Platform', 2, 2, 3],
                ['TC302', 'Rekayasa Perangkat Lunak', 3, 0, 3],
                ['TC303', 'Jaringan Komputer', 2, 1, 3],
                ['TC304', 'Sistem Operasi', 3, 0, 3],
                ['TC305', 'Interaksi Manusia dan Komputer', 3, 0, 3],
            ] as [$kodeMk, $namaMk, $sksTeori, $sksPraktik, $semesterPaket]) {
                $sks = $sksTeori + $sksPraktik;
                $courses[$kodeMk] = $sks;

                DB::table('matakuliah')->insert([
                    'kode_mk' => $kodeMk,
                    'id_prodi' => $tiId,
                    'nama_mk' => $namaMk,
                    'sks' => $sks,
                    'sks_teori' => $sksTeori,
                    'sks_praktik' => $sksPraktik,
                    'semester_paket' => $semesterPaket,
                ]);
            }

            $roomIds = [];

            foreach ([
                ['FTI-401', 'Ruang Teori 401', 40],
                ['FTI-402', 'Ruang Teori 402', 40],
                ['LAB-RPL', 'Laboratorium RPL', 30],
            ] as [$kodeRuang, $namaRuang, $kapasitas]) {
                $roomIds[] = DB::table('ruang')->insertGetId([
                    'kode_ruang' => $kodeRuang,
                    'nama_ruang' => $namaRuang,
                    'kapasitas' => $kapasitas,
                ]);
            }

            $past1Id = $this->createPeriode($now, '2025/2026', 'GANJIL', -460, -475, -465, -470, -455, false);
            $past2Id = $this->createPeriode($now, '2025/2026', 'GENAP', -290, -305, -295, -300, -285, false);
            $currentId = $this->createPeriode($now, '2026/2027', 'GANJIL', -14, -30, 60, -30, 60, true);

            $scoreTable = [
                [88, 78, 90, 82, 86],
                [74, 66, 80, 72, 70],
                [81, 72, 85, 77, 84],
                [68, 57, 75, 62, 71],
            ];

            $history = [
                [$past1Id, [['TC101', 1, 1], ['TC102', 2, 1], ['TC103', 3, 0]], 1],
                [$past2Id, [['TC201', 1, 0], ['TC202', 2, 2]], 2],
            ];

            $scoreIndex = 0;

            foreach ($history as [$periodId, $periodCourses, $semesterKe]) {
                foreach ($studentNims as $nim) {
                    DB::table('registrasi_ulang')->insert([
                        'nim' => $nim,
                        'id_periode' => $periodId,
                        'semester_ke' => $semesterKe,
                        'beban_sks_maks' => 20,
                        'status' => 'SELESAI',
                        'tgl_registrasi' => $now->copy()->addDays($semesterKe === 1 ? -470 : -300),
                    ]);
                }

                foreach ($periodCourses as [$kodeMk, $hari, $roomIndex]) {
                    $lecturerCode = $lecturerCodes[$hari % 3];
                    $kelasId = $this->createKelas(
                        $kodeMk,
                        $periodId,
                        $lecturerCode,
                        $hari,
                        '07:00:00',
                        '09:30:00',
                        $roomIds[$roomIndex],
                    );

                    foreach ($studentNims as $studentIndex => $nim) {
                        $krsId = DB::table('krs')->insertGetId([
                            'nim' => $nim,
                            'id_kelas' => $kelasId,
                            'jenis_ambil' => 'B',
                            'status' => 'DISETUJUI',
                            'disetujui_oleh' => $lecturerCodes[$studentIndex === 3 ? 1 : 0],
                            'tgl_persetujuan' => $now->copy()->addDays(-280),
                            'tgl_ambil' => $now->copy()->addDays(-285),
                        ]);

                        $score = $scoreTable[$studentIndex][$scoreIndex];
                        [$letter, $point] = $this->gradeFromScore($score);

                        DB::table('nilai')->insert([
                            'id_krs' => $krsId,
                            'nilai_huruf' => $letter,
                            'nilai_angka' => $score,
                            'nilai_huruf_snapshot' => $letter,
                            'bobot_snapshot' => $point,
                            'sks_snapshot' => $courses[$kodeMk],
                            'diinput_oleh' => $lecturerCode,
                            'updated_at' => $now->copy()->addDays(-200),
                        ]);
                    }

                    $scoreIndex++;
                }
            }

            $pbpId = $this->createKelas('TC301', $currentId, $lecturerCodes[0], 1, '07:00:00', '10:00:00', $roomIds[2]);
            $rplId = $this->createKelas('TC302', $currentId, $lecturerCodes[1], 2, '09:00:00', '11:30:00', $roomIds[0]);
            $jarkomId = $this->createKelas('TC303', $currentId, $lecturerCodes[2], 3, '13:00:00', '15:30:00', $roomIds[1]);
            $this->createKelas('TC304', $currentId, $lecturerCodes[2], 4, '07:00:00', '09:30:00', $roomIds[0]);
            $this->createKelas('TC305', $currentId, $lecturerCodes[1], 1, '08:00:00', '10:30:00', $roomIds[1]);
            $this->createKelas('TC305', $currentId, $lecturerCodes[1], 5, '09:00:00', '11:30:00', $roomIds[1], 1, 'B');

            $registrationItems = [
                ['SPP', 1500000],
                ['BPP', 1000000],
                ['Layanan kemahasiswaan', self::STUDENT_SERVICE_FEE],
            ];

            $currentClasses = [
                'TC301' => $pbpId,
                'TC302' => $rplId,
                'TC303' => $jarkomId,
            ];

            $studentEnrollments = [];

            foreach ([
                [0, true, ['TC301', 'TC302', 'TC303'], 'DISETUJUI'],
                [2, true, ['TC301', 'TC302'], 'DIAJUKAN'],
                [3, false, [], null],
            ] as [$studentIndex, $paid, $kodeMkList, $krsStatus]) {
                $nim = $studentNims[$studentIndex];

                DB::table('registrasi_ulang')->insert([
                    'nim' => $nim,
                    'id_periode' => $currentId,
                    'semester_ke' => 3,
                    'beban_sks_maks' => 21,
                    'status' => 'SELESAI',
                    'tgl_registrasi' => $now->copy()->addDays(-7),
                ]);

                $this->createTagihan(
                    $nim,
                    $currentId,
                    'REGISTRASI',
                    $registrationItems,
                    $paid ? 'LUNAS' : 'BELUM_LUNAS',
                    'R'.($studentIndex + 1),
                    $now,
                );

                $totalSks = 0;

                foreach ($kodeMkList as $kodeMk) {
                    $totalSks += $courses[$kodeMk];

                    $krsId = DB::table('krs')->insertGetId([
                        'nim' => $nim,
                        'id_kelas' => $currentClasses[$kodeMk],
                        'jenis_ambil' => 'B',
                        'status' => $krsStatus,
                        'disetujui_oleh' => $krsStatus === 'DISETUJUI' ? $lecturerCodes[0] : null,
                        'tgl_persetujuan' => $krsStatus === 'DISETUJUI' ? $now->copy()->addDays(-3) : null,
                        'tgl_ambil' => $now->copy()->addDays(-4),
                    ]);

                    if ($studentIndex === 0) {
                        $studentEnrollments[$kodeMk] = $krsId;
                    }
                }

                if ($totalSks > 0) {
                    $this->createTagihan(
                        $nim,
                        $currentId,
                        'PELUNASAN',
                        [["Uang kuliah ({$totalSks} sks)", $totalSks * 225000]],
                        'BELUM_LUNAS',
                        'T'.($studentIndex + 1),
                        $now,
                    );
                }
            }

            $meeting1Id = DB::table('pertemuan')->insertGetId([
                'id_kelas' => $pbpId,
                'pertemuan_ke' => 1,
                'tanggal' => $now->copy()->addDays(-7)->toDateString(),
                'materi' => 'Pengantar arsitektur client server',
                'presensi_dibuka_at' => $now->copy()->addDays(-7),
                'presensi_ditutup_at' => $now->copy()->addDays(-7),
            ]);

            DB::table('presensi')->insert([
                'id_pertemuan' => $meeting1Id,
                'id_krs' => $studentEnrollments['TC301'],
                'status' => 'HADIR',
                'waktu_presensi' => $now->copy()->addDays(-7),
            ]);

            DB::table('pertemuan')->insert([
                'id_kelas' => $pbpId,
                'pertemuan_ke' => 2,
                'tanggal' => $now->toDateString(),
                'materi' => 'REST API dengan Laravel',
                'presensi_dibuka_at' => $now,
            ]);

            Storage::disk('local')->put(
                'kelas/demo-rps.txt',
                "RPS Pemrograman Berbasis Platform (berkas contoh)\n",
            );

            DB::table('file_kelas')->insert([
                'id_kelas' => $pbpId,
                'nama_file' => 'RPS-Pemrograman-Berbasis-Platform.txt',
                'url_file' => 'kelas/demo-rps.txt',
                'uploaded_at' => $now,
            ]);

            $categoryIds = [];

            foreach ([
                'ORIENTASI MAHASISWA BARU',
                'KETERAMPILAN PROFESIONAL',
                'KETERAMPILAN BERSIFAT KEMANUSIAAN',
                'KETERAMPILAN PENUNJANG',
                'PENGEMBANGAN KARIR',
            ] as $namaKategori) {
                $categoryIds[] = DB::table('kategori_keaktifan')->insertGetId([
                    'nama_kategori' => $namaKategori,
                ]);
            }

            foreach ([
                [1, 'Seminar Keamanan Siber', 'PESERTA', 'Fakultas', -120, 10],
                [2, 'Panitia Dies Natalis Fakultas', 'ANGGOTA', 'Fakultas', -90, 20],
                [2, 'Bakti sosial desa binaan', 'RUTIN', 'Lokal (Kabupaten/Kota)', -40, 15],
            ] as [$catIndex, $namaKegiatan, $posisi, $tingkat, $offsetDays, $poin]) {
                DB::table('keaktifan_mahasiswa')->insert([
                    'nim' => $studentNims[0],
                    'id_kategori' => $categoryIds[$catIndex],
                    'nama_kegiatan' => $namaKegiatan,
                    'posisi' => $posisi,
                    'tingkat' => $tingkat,
                    'tanggal_kegiatan' => $now->copy()->addDays($offsetDays)->toDateString(),
                    'poin' => $poin,
                    'created_at' => $now,
                ]);
            }
        });
    }

    private function createAkun(
        string $username,
        string $email,
        string $role,
        string $passwordHash,
        Carbon $now,
    ): int {
        return DB::table('akun')->insertGetId([
            'username' => $username,
            'email' => $email,
            'password_hash' => $passwordHash,
            'role' => $role,
            'is_aktif' => true,
            'created_at' => $now,
        ]);
    }

    private function createProdi(int $idFakultas, string $kodeProdi, string $namaProdi): int
    {
        return DB::table('prodi')->insertGetId([
            'id_fakultas' => $idFakultas,
            'kode_prodi' => $kodeProdi,
            'nama_prodi' => $namaProdi,
            'jenjang' => 'S1',
            'sks_min_lulus' => 144,
            'biaya_registrasi' => 1500000,
            'biaya_bpp' => 1000000,
            'biaya_per_sks' => 225000,
        ]);
    }

    private function createPeriode(
        Carbon $now,
        string $tahunAjaran,
        string $tipeSemester,
        int $startOffset,
        int $regFrom,
        int $regTo,
        int $krsFrom,
        int $krsTo,
        bool $isAktif,
    ): int {
        return DB::table('periode_akademik')->insertGetId([
            'tahun_ajaran' => $tahunAjaran,
            'tipe_semester' => $tipeSemester,
            'tgl_mulai' => $now->copy()->addDays($startOffset)->toDateString(),
            'tgl_selesai' => $now->copy()->addDays($startOffset + 150)->toDateString(),
            'reg_ulang_buka' => $now->copy()->addDays($regFrom),
            'reg_ulang_tutup' => $now->copy()->addDays($regTo),
            'krs_buka' => $now->copy()->addDays($krsFrom),
            'krs_tutup' => $now->copy()->addDays($krsTo),
            'is_aktif' => $isAktif,
        ]);
    }

    private function createKelas(
        string $kodeMk,
        int $idPeriode,
        string $kodeDosen,
        int $hari,
        string $jamMulai,
        string $jamSelesai,
        int $idRuang,
        int $kuota = 30,
        string $kodeKelas = 'A',
    ): int {
        $idKelas = DB::table('kelas')->insertGetId([
            'kode_mk' => $kodeMk,
            'id_periode' => $idPeriode,
            'kode_kelas' => $kodeKelas,
            'kuota' => $kuota,
        ]);

        DB::table('dosen_kelas')->insert([
            'id_kelas' => $idKelas,
            'kode_dosen' => $kodeDosen,
            'peran' => 'KOORDINATOR',
        ]);

        DB::table('jadwal_kelas')->insert([
            'id_kelas' => $idKelas,
            'id_ruang' => $idRuang,
            'hari' => $hari,
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
        ]);

        return $idKelas;
    }

    /**
     * @param  list<array{0: string, 1: int}>  $items
     */
    private function createTagihan(
        string $nim,
        int $idPeriode,
        string $jenis,
        array $items,
        string $status,
        string $suffix,
        Carbon $now,
    ): void {
        $total = array_sum(array_column($items, 1));

        $idTagihan = DB::table('tagihan')->insertGetId([
            'nim' => $nim,
            'id_periode' => $idPeriode,
            'jenis' => $jenis,
            'no_tagihan' => "INV-DEMO-{$suffix}",
            'jatuh_tempo' => $now->copy()->addDays(30)->toDateString(),
            'total_tagihan' => $total,
            'status' => $status,
            'tgl_lunas' => $status === 'LUNAS' ? $now->copy()->addDays(-5) : null,
            'created_at' => $now->copy()->addDays(-7),
        ]);

        foreach ($items as [$namaKomponen, $nominal]) {
            DB::table('tagihan_detail')->insert([
                'id_tagihan' => $idTagihan,
                'nama_komponen' => $namaKomponen,
                'nominal' => $nominal,
            ]);
        }

        if ($status === 'LUNAS') {
            $idVa = DB::table('virtual_account')->insertGetId([
                'id_tagihan' => $idTagihan,
                'nomor_va' => '8808'.str_pad((string) $idTagihan, 12, '0', STR_PAD_LEFT),
                'nominal' => $total,
                'expired_at' => $now->copy()->addDays(-4),
                'status' => 'TERBAYAR',
                'created_at' => $now->copy()->addDays(-5),
            ]);

            DB::table('pembayaran')->insert([
                'id_va' => $idVa,
                'waktu_bayar' => $now->copy()->addDays(-5),
                'nominal_bayar' => $total,
                'channel' => 'MOBILE_BANKING',
                'ref_bank' => "SEED-{$suffix}",
                'created_at' => $now->copy()->addDays(-5),
            ]);
        }
    }

    /**
     * @return array{0: string, 1: float}
     */
    private function gradeFromScore(int|float $score): array
    {
        return match (true) {
            $score >= 85 => ['A', 4.0],
            $score >= 80 => ['AB', 3.5],
            $score >= 70 => ['B', 3.0],
            $score >= 65 => ['BC', 2.5],
            $score >= 55 => ['C', 2.0],
            default => ['D', 1.0],
        };
    }
}
