<?php

namespace App\Http\Requests\Admin;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class KelasRequest extends FormRequest
{
    public const HARI = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    /** [Admin] Izin akses. */
    public function authorize(): bool
    {
        return true;
    }

    /** [Admin] Seragamkan huruf kode. */
    protected function prepareForValidation(): void
    {
        $normalised = [];

        foreach (['kode_mk', 'kode_kelas'] as $field) {
            if (is_string($this->input($field))) {
                $normalised[$field] = Str::upper(trim($this->input($field)));
            }
        }

        if (is_array($this->input('dosen'))) {
            $normalised['dosen'] = array_map(function (mixed $row): mixed {
                if (is_array($row) && is_string($row['kode_dosen'] ?? null)) {
                    $row['kode_dosen'] = Str::upper(trim($row['kode_dosen']));
                }

                return $row;
            }, $this->input('dosen'));
        }

        $this->merge($normalised);
    }

    /**
     * [Admin] Mata kuliah, periode, dan kode hanya saat tambah.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $rules = [
            'kuota' => ['required', 'integer', 'min:1', 'max:500'],
            'dosen' => ['required', 'array', 'min:1', 'max:5'],
            'dosen.*.kode_dosen' => ['required', 'string', 'distinct', Rule::exists('dosen', 'kode_dosen')],
            'dosen.*.peran' => ['required', Rule::in(['KOORDINATOR', 'ANGGOTA'])],
            'jadwal' => ['required', 'array', 'min:1', 'max:5'],
            'jadwal.*.id_ruang' => ['required', 'integer', Rule::exists('ruang', 'id_ruang')],
            'jadwal.*.hari' => ['required', 'integer', 'between:1,7'],
            'jadwal.*.jam_mulai' => ['bail', 'required', 'string', 'date_format:H:i'],
            'jadwal.*.jam_selesai' => Rule::forEach(fn (mixed $value, string $attribute): array => $this->aturanJamSelesai($attribute)),
        ];

        if ($this->route('idKelas') === null) {
            $rules['kode_mk'] = ['required', 'string', Rule::exists('matakuliah', 'kode_mk')];
            $rules['id_periode'] = ['required', 'integer', Rule::exists('periode_akademik', 'id_periode')];
            $rules['kode_kelas'] = ['required', 'string', 'max:5', 'regex:/^[A-Z0-9]+$/'];
        } else {
            $rules['konfirmasi_bentrok'] = ['nullable', 'integer', 'in:1'];
        }

        return $rules;
    }

    /**
     * [Admin] Urutan jam hanya dibandingkan jika jam mulai berupa teks; angka membuat 'after' error 500.
     *
     * @return list<string>
     */
    private function aturanJamSelesai(string $attribute): array
    {
        $jamMulai = Str::replaceLast('jam_selesai', 'jam_mulai', $attribute);
        $aturan = ['bail', 'required', 'string', 'date_format:H:i'];

        if (is_string($this->input($jamMulai))) {
            $aturan[] = "after:{$jamMulai}";
        }

        return $aturan;
    }

    /**
     * [Admin] Cek kode (BR-04), koordinator, kuota, dan bentrok (FR-20).
     *
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $idKelas = $this->route('idKelas');
                $kelas = $idKelas === null ? null : DB::table('kelas')->where('id_kelas', $idKelas)->first();

                if ($idKelas !== null && $kelas === null) {
                    return;
                }

                $idPeriode = $kelas === null ? (int) $this->input('id_periode') : (int) $kelas->id_periode;

                if ($kelas === null) {
                    $this->checkKodeKelas($validator);
                } else {
                    $this->checkKuota($validator, (int) $kelas->id_kelas);
                }

                $this->checkKoordinator($validator);
                $this->checkJadwalSendiri($validator);
                $this->checkBentrokRuang($validator, $idPeriode, $kelas?->id_kelas);
                $this->checkBentrokDosen($validator, $idPeriode, $kelas?->id_kelas);

                if ($kelas !== null && $validator->errors()->isEmpty() && (int) $this->input('konfirmasi_bentrok') !== 1) {
                    $this->checkBentrokMahasiswa($validator, $idPeriode, (int) $kelas->id_kelas);
                }
            },
        ];
    }

    private function checkKodeKelas(Validator $validator): void
    {
        $exists = DB::table('kelas')
            ->where('kode_mk', $this->input('kode_mk'))
            ->where('id_periode', $this->input('id_periode'))
            ->where('kode_kelas', $this->input('kode_kelas'))
            ->exists();

        if ($exists) {
            $validator->errors()->add('kode_kelas', 'Kode kelas sudah dipakai untuk mata kuliah dan periode ini.');
        }
    }

    private function checkKuota(Validator $validator, int $idKelas): void
    {
        $peserta = DB::table('krs')
            ->where('id_kelas', $idKelas)
            ->whereIn('status', ['DIAJUKAN', 'DISETUJUI'])
            ->count();

        if ((int) $this->input('kuota') < $peserta) {
            $validator->errors()->add('kuota', "Kuota tidak boleh lebih kecil dari jumlah peserta saat ini ({$peserta}).");
        }
    }

    private function checkKoordinator(Validator $validator): void
    {
        $koordinator = collect($this->input('dosen'))->where('peran', 'KOORDINATOR')->count();

        if ($koordinator !== 1) {
            $validator->errors()->add('dosen', 'Kelas harus memiliki tepat satu dosen koordinator.');
        }
    }

    /** [Admin] Jadwal satu kelas tidak boleh tumpang tindih. */
    private function checkJadwalSendiri(Validator $validator): void
    {
        $jadwal = array_values($this->input('jadwal'));

        foreach ($jadwal as $index => $baris) {
            for ($lain = 0; $lain < $index; $lain++) {
                if ($this->bertabrakan($baris, $jadwal[$lain])) {
                    $validator->errors()->add("jadwal.{$index}.jam_mulai", 'Jadwal ini bertabrakan dengan jadwal lain pada kelas yang sama.');
                    break;
                }
            }
        }
    }

    private function checkBentrokRuang(Validator $validator, int $idPeriode, mixed $idKelasSendiri): void
    {
        foreach (array_values($this->input('jadwal')) as $index => $baris) {
            if ($validator->errors()->has("jadwal.{$index}.jam_mulai")) {
                continue;
            }

            $bentrok = $this->jadwalLain($idPeriode, $idKelasSendiri, $baris)
                ->where('jadwal_kelas.id_ruang', $baris['id_ruang'])
                ->join('ruang', 'ruang.id_ruang', '=', 'jadwal_kelas.id_ruang')
                ->select('ruang.kode_ruang', 'kelas.kode_mk', 'kelas.kode_kelas', 'jadwal_kelas.jam_mulai', 'jadwal_kelas.jam_selesai')
                ->first();

            if ($bentrok !== null) {
                $validator->errors()->add(
                    "jadwal.{$index}.jam_mulai",
                    "Ruang {$bentrok->kode_ruang} sudah dipakai {$bentrok->kode_mk} kelas {$bentrok->kode_kelas} pada ".$this->waktu($baris['hari'], $bentrok).'.',
                );
            }
        }
    }

    private function checkBentrokDosen(Validator $validator, int $idPeriode, mixed $idKelasSendiri): void
    {
        $kodeDosen = collect($this->input('dosen'))->pluck('kode_dosen')->all();

        foreach (array_values($this->input('jadwal')) as $index => $baris) {
            if ($validator->errors()->has("jadwal.{$index}.jam_mulai")) {
                continue;
            }

            $bentrok = $this->jadwalLain($idPeriode, $idKelasSendiri, $baris)
                ->join('dosen_kelas', 'dosen_kelas.id_kelas', '=', 'kelas.id_kelas')
                ->join('dosen', 'dosen.kode_dosen', '=', 'dosen_kelas.kode_dosen')
                ->whereIn('dosen_kelas.kode_dosen', $kodeDosen)
                ->select('dosen.nama_dosen', 'kelas.kode_mk', 'kelas.kode_kelas', 'jadwal_kelas.jam_mulai', 'jadwal_kelas.jam_selesai')
                ->first();

            if ($bentrok !== null) {
                $validator->errors()->add(
                    "jadwal.{$index}.jam_mulai",
                    "Dosen {$bentrok->nama_dosen} sudah mengajar {$bentrok->kode_mk} kelas {$bentrok->kode_kelas} pada ".$this->waktu($baris['hari'], $bentrok).'.',
                );
            }
        }
    }

    /** [Admin] Peringatkan bentrok mahasiswa baru, admin boleh konfirmasi. */
    private function checkBentrokMahasiswa(Validator $validator, int $idPeriode, int $idKelas): void
    {
        $jadwalLain = DB::table('krs as ini')
            ->join('krs as lain', 'lain.nim', '=', 'ini.nim')
            ->join('kelas', 'kelas.id_kelas', '=', 'lain.id_kelas')
            ->join('jadwal_kelas', 'jadwal_kelas.id_kelas', '=', 'kelas.id_kelas')
            ->join('mahasiswa', 'mahasiswa.nim', '=', 'ini.nim')
            ->where('ini.id_kelas', $idKelas)
            ->where('lain.id_kelas', '!=', $idKelas)
            ->where('kelas.id_periode', $idPeriode)
            ->whereIn('ini.status', ['DIAJUKAN', 'DISETUJUI'])
            ->whereIn('lain.status', ['DIAJUKAN', 'DISETUJUI'])
            ->orderBy('ini.nim')
            ->orderBy('kelas.kode_mk')
            ->orderBy('jadwal_kelas.hari')
            ->orderBy('jadwal_kelas.jam_mulai')
            ->select('ini.nim', 'mahasiswa.nama', 'kelas.id_kelas', 'kelas.kode_mk', 'kelas.kode_kelas', 'jadwal_kelas.hari', 'jadwal_kelas.jam_mulai', 'jadwal_kelas.jam_selesai')
            ->get();

        $jadwalSekarang = DB::table('jadwal_kelas')->where('id_kelas', $idKelas)->get()
            ->map(fn (object $row): array => $this->slot($row))->all();
        $jadwalBaru = $this->input('jadwal');

        $bentrokDengan = fn (array $jadwal): \Closure => function (object $row) use ($jadwal): bool {
            $slot = $this->slot($row);

            return collect($jadwal)->contains(fn (array $milik): bool => $this->bertabrakan($milik, $slot));
        };
        $kunci = fn (object $row): string => $row->nim.'|'.$row->id_kelas;

        $sudahBentrok = $jadwalLain->filter($bentrokDengan($jadwalSekarang))->map($kunci)->flip();

        $baru = $jadwalLain->filter($bentrokDengan($jadwalBaru))
            ->reject(fn (object $row): bool => $sudahBentrok->has($kunci($row)))
            ->unique($kunci)
            ->values();

        foreach ($baru->take(20) as $row) {
            $validator->errors()->add(
                'bentrok_mahasiswa',
                "{$row->nim} {$row->nama}: bentrok dengan {$row->kode_mk} kelas {$row->kode_kelas} pada ".$this->waktu($row->hari, $row).'.',
            );
        }

        if ($baru->count() > 20) {
            $validator->errors()->add('bentrok_mahasiswa', 'Dan '.($baru->count() - 20).' bentrok lainnya.');
        }
    }

    /**
     * [Admin] Samakan bentuk jadwal tersimpan dengan input.
     *
     * @return array{hari: int, jam_mulai: string, jam_selesai: string}
     */
    private function slot(object $row): array
    {
        return [
            'hari' => (int) $row->hari,
            'jam_mulai' => substr((string) $row->jam_mulai, 0, 5),
            'jam_selesai' => substr((string) $row->jam_selesai, 0, 5),
        ];
    }

    /**
     * [Admin] Jadwal kelas lain yang bertabrakan.
     *
     * @param  array<string, mixed>  $baris
     */
    private function jadwalLain(int $idPeriode, mixed $idKelasSendiri, array $baris): Builder
    {
        return DB::table('jadwal_kelas')
            ->join('kelas', 'kelas.id_kelas', '=', 'jadwal_kelas.id_kelas')
            ->where('kelas.id_periode', $idPeriode)
            ->when($idKelasSendiri !== null, fn ($query) => $query->where('jadwal_kelas.id_kelas', '!=', $idKelasSendiri))
            ->where('jadwal_kelas.hari', $baris['hari'])
            ->where('jadwal_kelas.jam_mulai', '<', $baris['jam_selesai'].':00')
            ->where('jadwal_kelas.jam_selesai', '>', $baris['jam_mulai'].':00');
    }

    /**
     * @param  array<string, mixed>  $satu
     * @param  array<string, mixed>  $dua
     */
    private function bertabrakan(array $satu, array $dua): bool
    {
        return (int) $satu['hari'] === (int) $dua['hari']
            && $satu['jam_mulai'] < $dua['jam_selesai']
            && $satu['jam_selesai'] > $dua['jam_mulai'];
    }

    private function waktu(mixed $hari, object $baris): string
    {
        return self::HARI[(int) $hari].' '.substr((string) $baris->jam_mulai, 0, 5).'-'.substr((string) $baris->jam_selesai, 0, 5);
    }

    /**
     * [Admin] Pesan validasi.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa bilangan bulat.',
            'min.numeric' => ':attribute minimal :min.',
            'max.numeric' => ':attribute maksimal :max.',
            'min.array' => ':attribute minimal :min baris.',
            'max.array' => ':attribute maksimal :max baris.',
            'between' => ':attribute harus antara :min dan :max.',
            'date_format' => ':attribute harus berformat jam:menit, misalnya 07:00.',
            'jadwal.*.jam_mulai.string' => 'Jam mulai harus berformat jam:menit, misalnya 07:00.',
            'jadwal.*.jam_selesai.string' => 'Jam selesai harus berformat jam:menit, misalnya 07:00.',
            'jadwal.*.jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
            'distinct' => 'Dosen yang sama tidak boleh dipilih dua kali.',
            'kode_kelas.max' => 'Kode kelas maksimal :max karakter.',
            'kode_kelas.regex' => 'Kode kelas hanya boleh berisi huruf dan angka tanpa spasi.',
            'kode_mk.exists' => 'Mata kuliah yang dipilih tidak ditemukan.',
            'id_periode.exists' => 'Periode yang dipilih tidak ditemukan.',
            'dosen.*.kode_dosen.exists' => 'Dosen yang dipilih tidak ditemukan.',
            'dosen.*.peran.in' => 'Peran dosen tidak dikenal.',
            'jadwal.*.id_ruang.exists' => 'Ruang yang dipilih tidak ditemukan.',
            'konfirmasi_bentrok.integer' => 'Konfirmasi bentrok tidak valid.',
            'konfirmasi_bentrok.in' => 'Konfirmasi bentrok tidak valid.',
        ];
    }

    /**
     * [Admin] Nama isian.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kode_mk' => 'Mata kuliah',
            'id_periode' => 'Periode',
            'kode_kelas' => 'Kode kelas',
            'kuota' => 'Kuota',
            'dosen' => 'Dosen pengampu',
            'dosen.*.kode_dosen' => 'Dosen',
            'dosen.*.peran' => 'Peran dosen',
            'jadwal' => 'Jadwal',
            'jadwal.*.id_ruang' => 'Ruang',
            'jadwal.*.hari' => 'Hari',
            'jadwal.*.jam_mulai' => 'Jam mulai',
            'jadwal.*.jam_selesai' => 'Jam selesai',
        ];
    }
}
