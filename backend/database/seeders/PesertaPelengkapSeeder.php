<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Teman sekelas fiktif supaya daftar peserta tidak kosong. Akunnya nonaktif (tidak bisa login).
 * Mengikuti alur aplikasi: punya dosen wali, tagihan registrasi lunas, baru KRS disetujui.
 * Aman dijalankan berulang.
 *
 * php artisan db:seed --class=PesertaPelengkapSeeder
 */
class PesertaPelengkapSeeder extends Seeder
{
    private const KODE_PRODI = '672';

    private const DOMAIN = 'pelengkap.siasat.test';

    private const BEBAN_SKS = 21;

    private const PESERTA = [
        '672025901' => 'Eko Prasetyo',
        '672025902' => 'Fransiska Dewi',
        '672025903' => 'Gabriel Simanjuntak',
        '672025904' => 'Hana Puspitasari',
        '672025905' => 'Ivan Kurniawan',
        '672025906' => 'Jessica Tanujaya',
        '672025907' => 'Kevin Latuheru',
        '672025908' => 'Lidya Rahmawati',
        '672025909' => 'Michael Wattimena',
        '672025910' => 'Natalia Siregar',
        '672025911' => 'Oktavianus Riwu',
        '672025912' => 'Putri Anggraini',
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Peserta pelengkap tidak boleh ditambahkan di production.');
        }

        $idPeriode = DB::table('periode_akademik')->where('is_aktif', true)->value('id_periode');
        $idProdi = DB::table('prodi')->where('kode_prodi', self::KODE_PRODI)->value('id_prodi');

        if ($idPeriode === null || $idProdi === null) {
            $this->command?->warn('Tidak ada periode aktif atau prodi '.self::KODE_PRODI.'. Tidak ada yang ditambahkan.');

            return;
        }

        DB::transaction(function () use ($idPeriode, $idProdi): void {
            $kelasBerjalan = $this->kelasBerjalan((int) $idPeriode, (int) $idProdi);

            if ($kelasBerjalan === []) {
                $this->command?->warn('Belum ada kelas berpeserta di periode aktif. Tidak ada yang ditambahkan.');

                return;
            }

            // Satu hash untuk semua, dari teks acak yang tidak disimpan di mana pun.
            $passwordHash = Hash::make(Str::random(40));

            $dosen = DB::table('dosen')->orderBy('kode_dosen')->pluck('kode_dosen')->all();
            $urutan = 0;

            foreach (self::PESERTA as $nim => $nama) {
                $nim = (string) $nim;
                $wali = $dosen === [] ? null : $dosen[$urutan++ % count($dosen)];

                if (! $this->siapkanMahasiswa($nim, $nama, (int) $idProdi, $passwordHash)) {
                    continue;
                }

                $this->daftarkan($nim, (int) $idPeriode, $kelasBerjalan);
                $this->hubungkanDosenWali($nim, $wali, (int) $idPeriode);
                $this->lunasiRegistrasi($nim, (int) $idPeriode, (int) $idProdi);
            }
        });
    }

    /** Membuat akun dan mahasiswa bila belum ada. False bila NIM atau akun sudah dipakai data lain. */
    private function siapkanMahasiswa(string $nim, string $nama, int $idProdi, string $passwordHash): bool
    {
        $email = "{$nim}@".self::DOMAIN;
        $akun = DB::table('akun')->where('username', $nim)->orWhere('email', $email)->first();
        $mahasiswa = DB::table('mahasiswa')->where('nim', $nim)->first();

        if ($akun !== null || $mahasiswa !== null) {
            return $akun !== null && $mahasiswa !== null
                && $akun->email === $email
                && (int) $mahasiswa->id_akun === (int) $akun->id_akun;
        }

        $idAkun = DB::table('akun')->insertGetId([
            'username' => $nim,
            'email' => $email,
            'password_hash' => $passwordHash,
            'role' => 'MAHASISWA',
            'is_aktif' => false,
            'created_at' => now(),
        ]);

        DB::table('mahasiswa')->insert([
            'nim' => $nim,
            'id_prodi' => $idProdi,
            'id_akun' => $idAkun,
            'nama' => $nama,
            'angkatan' => 2025,
            'status_akademik' => 'AKTIF',
            'created_at' => now(),
        ]);

        return true;
    }

    /** Dosen wali diisi bila kosong, dan KRS yang disetujui tercatat atas namanya. */
    private function hubungkanDosenWali(string $nim, ?string $wali, int $idPeriode): void
    {
        DB::table('mahasiswa')->where('nim', $nim)->whereNull('kode_dosen_pa')->update(['kode_dosen_pa' => $wali]);

        DB::table('krs')
            ->where('nim', $nim)
            ->where('status', 'DISETUJUI')
            ->whereNull('disetujui_oleh')
            ->whereIn('id_kelas', DB::table('kelas')->where('id_periode', $idPeriode)->select('id_kelas'))
            ->update(['disetujui_oleh' => DB::table('mahasiswa')->where('nim', $nim)->value('kode_dosen_pa')]);
    }

    /** Tagihan registrasi sebesar biaya prodi beserta VA dan pembayarannya (awalan 8808 = data seed). */
    private function lunasiRegistrasi(string $nim, int $idPeriode, int $idProdi): void
    {
        $terdaftar = DB::table('registrasi_ulang')->where('nim', $nim)->where('id_periode', $idPeriode)->exists();
        $sudahAda = DB::table('tagihan')->where('nim', $nim)->where('id_periode', $idPeriode)->where('jenis', 'REGISTRASI')->exists();

        if (! $terdaftar || $sudahAda) {
            return;
        }

        $prodi = DB::table('prodi')->where('id_prodi', $idProdi)->first();
        $detail = array_filter([
            'Biaya registrasi' => (float) $prodi->biaya_registrasi,
            'BPP' => (float) $prodi->biaya_bpp,
        ], fn (float $nominal): bool => $nominal > 0);

        if ($detail === []) {
            return;
        }

        $total = round(array_sum($detail), 2);
        $sekarang = now();
        $tutup = DB::table('periode_akademik')->where('id_periode', $idPeriode)->value('reg_ulang_tutup');

        $idTagihan = DB::table('tagihan')->insertGetId([
            'nim' => $nim,
            'id_periode' => $idPeriode,
            'jenis' => 'REGISTRASI',
            'no_tagihan' => "INV/{$idPeriode}/{$nim}/R/1",
            'jatuh_tempo' => Carbon::parse($tutup)->toDateString(),
            'total_tagihan' => $total,
            'status' => 'LUNAS',
            'tgl_lunas' => $sekarang,
            'created_at' => $sekarang,
        ]);

        foreach ($detail as $komponen => $nominal) {
            DB::table('tagihan_detail')->insert(['id_tagihan' => $idTagihan, 'nama_komponen' => $komponen, 'nominal' => $nominal]);
        }

        $idVa = DB::table('virtual_account')->insertGetId([
            'id_tagihan' => $idTagihan,
            'nomor_va' => '8808'.str_pad((string) $idTagihan, 12, '0', STR_PAD_LEFT),
            'nominal' => $total,
            'expired_at' => $sekarang->copy()->endOfDay(),
            'status' => 'TERBAYAR',
            'created_at' => $sekarang,
        ]);

        DB::table('pembayaran')->insert([
            'id_va' => $idVa,
            'waktu_bayar' => $sekarang,
            'nominal_bayar' => $total,
            'channel' => 'MOBILE_BANKING',
            'ref_bank' => "PELENGKAP-{$nim}",
            'created_at' => $sekarang,
        ]);
    }

    /**
     * Kelas periode aktif milik prodi ini yang sudah punya peserta disetujui selain pelengkap.
     *
     * @return array<int, object>
     */
    private function kelasBerjalan(int $idPeriode, int $idProdi): array
    {
        return DB::table('kelas')
            ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
            ->where('kelas.id_periode', $idPeriode)
            ->where('matakuliah.id_prodi', $idProdi)
            ->whereExists(fn ($query) => $query->from('krs')
                ->join('mahasiswa', 'mahasiswa.nim', '=', 'krs.nim')
                ->join('akun', 'akun.id_akun', '=', 'mahasiswa.id_akun')
                ->whereColumn('krs.id_kelas', 'kelas.id_kelas')
                ->where('krs.status', 'DISETUJUI')
                ->where('akun.email', 'not like', '%@'.self::DOMAIN))
            ->orderBy('kelas.id_kelas')
            ->select(['kelas.id_kelas', 'kelas.kode_mk', 'kelas.kuota', 'matakuliah.sks'])
            ->get()
            ->all();
    }

    /** @param array<int, object> $kelasBerjalan */
    private function daftarkan(string $nim, int $idPeriode, array $kelasBerjalan): void
    {
        foreach ($kelasBerjalan as $kelas) {
            $diambil = DB::table('krs')
                ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
                ->join('matakuliah', 'matakuliah.kode_mk', '=', 'kelas.kode_mk')
                ->where('krs.nim', $nim)
                ->where('kelas.id_periode', $idPeriode)
                ->get(['krs.id_kelas', 'kelas.kode_mk', 'matakuliah.sks']);

            $terisi = DB::table('krs')
                ->where('id_kelas', $kelas->id_kelas)
                ->whereIn('status', ['DIAJUKAN', 'DISETUJUI'])
                ->count();

            if ($diambil->contains('kode_mk', $kelas->kode_mk)
                || $terisi >= (int) $kelas->kuota
                || $diambil->sum('sks') + (int) $kelas->sks > self::BEBAN_SKS
                || $this->bentrok((int) $kelas->id_kelas, $diambil->pluck('id_kelas')->all())) {
                continue;
            }

            DB::table('registrasi_ulang')->insertOrIgnore([
                'nim' => $nim,
                'id_periode' => $idPeriode,
                'semester_ke' => 3,
                'beban_sks_maks' => self::BEBAN_SKS,
                'status' => 'SELESAI',
                'tgl_registrasi' => now(),
            ]);

            DB::table('krs')->insert([
                'nim' => $nim,
                'id_kelas' => $kelas->id_kelas,
                'jenis_ambil' => 'B',
                'status' => 'DISETUJUI',
                'tgl_persetujuan' => now(),
                'tgl_ambil' => now(),
            ]);
        }
    }

    /** @param array<int, int> $idKelasDiambil */
    private function bentrok(int $idKelas, array $idKelasDiambil): bool
    {
        $diambil = DB::table('jadwal_kelas')->whereIn('id_kelas', $idKelasDiambil)->get();

        foreach (DB::table('jadwal_kelas')->where('id_kelas', $idKelas)->get() as $baru) {
            foreach ($diambil as $lama) {
                if ((int) $baru->hari === (int) $lama->hari
                    && $baru->jam_mulai < $lama->jam_selesai
                    && $lama->jam_mulai < $baru->jam_selesai) {
                    return true;
                }
            }
        }

        return false;
    }
}
