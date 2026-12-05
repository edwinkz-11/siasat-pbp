<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TagihanRequest extends FormRequest
{
    public const JENIS = ['REGISTRASI', 'PELUNASAN'];

    /**
     * Student statuses that may still be billed.
     */
    public const STATUS_DAPAT_DITAGIH = ['AKTIF', 'CUTI'];

    public const PESAN_GANDA = 'Mahasiswa ini sudah punya tagihan jenis tersebut pada periode ini. Batalkan tagihan lama jika ingin menerbitkan ulang.';

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Trim text so the same component name is not entered twice with different spacing.
     */
    protected function prepareForValidation(): void
    {
        $normalised = [];

        if (is_string($this->input('nim'))) {
            $normalised['nim'] = Str::upper(trim($this->input('nim')));
        }

        if (is_array($this->input('detail'))) {
            $normalised['detail'] = array_map(function (mixed $row): mixed {
                if (is_array($row) && is_string($row['nama_komponen'] ?? null)) {
                    $row['nama_komponen'] = trim($row['nama_komponen']);
                }

                return $row;
            }, $this->input('detail'));
        }

        if ($normalised !== []) {
            $this->merge($normalised);
        }
    }

    /**
     * Student, period, and type are fixed once the invoice exists, so they only apply on create.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $rules = [
            'jatuh_tempo' => ['nullable', 'date_format:Y-m-d'],
            'detail' => ['required', 'array', 'min:1', 'max:20'],
            'detail.*.nama_komponen' => ['required', 'string', 'max:100'],
            'detail.*.nominal' => ['required', 'numeric', 'gt:0', 'max:999999999', 'decimal:0,2'],
        ];

        if ($this->route('idTagihan') === null) {
            $rules += [
                'nim' => ['required', 'string', 'max:15', Rule::exists('mahasiswa', 'nim')],
                'id_periode' => ['required', 'integer', Rule::exists('periode_akademik', 'id_periode')],
                'jenis' => ['required', Rule::in(self::JENIS)],
            ];
        }

        return $rules;
    }

    /**
     * Get the Indonesian validation messages for the request.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'array' => ':attribute tidak valid.',
            'detail.min' => 'Minimal satu rincian biaya harus diisi.',
            'detail.max' => 'Rincian biaya maksimal :max baris.',
            'numeric' => ':attribute harus berupa angka.',
            'decimal' => ':attribute maksimal dua angka di belakang koma.',
            'gt' => ':attribute harus lebih dari nol.',
            'max' => ':attribute terlalu besar.',
            'detail.*.nama_komponen.max' => 'Nama komponen maksimal :max karakter.',
            'nim.exists' => 'Mahasiswa dengan NIM tersebut tidak ditemukan.',
            'id_periode.exists' => 'Periode akademik tidak ditemukan.',
            'id_periode.integer' => 'Periode akademik tidak valid.',
            'jenis.in' => 'Jenis tagihan tidak valid.',
            'jatuh_tempo.date_format' => 'Jatuh tempo harus berformat tahun-bulan-tanggal.',
        ];
    }

    /**
     * Get the attribute names shown in validation messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nim' => 'NIM',
            'id_periode' => 'Periode akademik',
            'jenis' => 'Jenis tagihan',
            'jatuh_tempo' => 'Jatuh tempo',
            'detail' => 'Rincian biaya',
            'detail.*.nama_komponen' => 'Nama komponen',
            'detail.*.nominal' => 'Nominal',
        ];
    }

    /**
     * Rules that need the database: billable student, one live invoice per student, period, and type.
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

                $this->checkKomponenKembar($validator);

                if ($this->route('idTagihan') === null) {
                    $this->checkMahasiswa($validator);
                    $this->checkTagihanGanda($validator);
                }

                $this->checkTotal($validator);
            },
        ];
    }

    private function checkKomponenKembar(Validator $validator): void
    {
        $seen = [];

        foreach ($this->input('detail', []) as $index => $row) {
            $key = Str::lower($row['nama_komponen']);

            if (isset($seen[$key])) {
                $validator->errors()->add("detail.{$index}.nama_komponen", 'Nama komponen sudah ada pada rincian lain.');
            }

            $seen[$key] = true;
        }
    }

    private function checkMahasiswa(Validator $validator): void
    {
        $status = DB::table('mahasiswa')->where('nim', $this->input('nim'))->value('status_akademik');

        if (! in_array($status, self::STATUS_DAPAT_DITAGIH, true)) {
            $validator->errors()->add('nim', "Mahasiswa berstatus {$status} tidak dapat ditagih.");
        }
    }

    private function checkTagihanGanda(Validator $validator): void
    {
        if (self::tagihanHidupAda($this->input('nim'), $this->input('id_periode'), $this->input('jenis'))) {
            $validator->errors()->add('jenis', self::PESAN_GANDA);
        }
    }

    /**
     * Whether the student already has an invoice of this type and period that is not cancelled.
     */
    public static function tagihanHidupAda(string $nim, int|string $idPeriode, string $jenis): bool
    {
        return DB::table('tagihan')
            ->where('nim', $nim)
            ->where('id_periode', $idPeriode)
            ->where('jenis', $jenis)
            ->where('status', '!=', 'BATAL')
            ->exists();
    }

    private function checkTotal(Validator $validator): void
    {
        $total = array_sum(array_map(fn (array $row): float => (float) $row['nominal'], $this->input('detail', [])));

        if ($total > 9999999999) {
            $validator->errors()->add('detail', 'Total tagihan terlalu besar.');
        }
    }
}
