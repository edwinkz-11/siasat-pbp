<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class MahasiswaRequest extends FormRequest
{
    public const STATUS = ['AKTIF', 'CUTI', 'NONAKTIF', 'LULUS', 'DO'];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalise the NIM and email so uniqueness does not depend on letter case.
     */
    protected function prepareForValidation(): void
    {
        $normalised = [];

        if (is_string($this->input('nim'))) {
            $normalised['nim'] = Str::upper(trim($this->input('nim')));
        }

        if (is_string($this->input('email'))) {
            $normalised['email'] = Str::lower(trim($this->input('email')));
        }

        $this->merge($normalised);
    }

    /**
     * The NIM is only accepted when creating. It also becomes the username of the account.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $nim = $this->route('nim');
        $idAkun = $nim === null
            ? null
            : DB::table('mahasiswa')->where('nim', strtoupper((string) $nim))->value('id_akun');

        $rules = [
            'id_prodi' => ['required', 'integer', Rule::exists('prodi', 'id_prodi')],
            'kode_dosen_pa' => ['nullable', 'string', Rule::exists('dosen', 'kode_dosen')],
            'nama' => ['required', 'string', 'max:100'],
            'angkatan' => ['required', 'integer', 'min:1990', 'max:'.((int) date('Y') + 1)],
            'status_akademik' => ['required', Rule::in(self::STATUS)],
            'email' => [
                'required',
                'string',
                'email:rfc',
                'max:100',
                Rule::unique('akun', 'email')->ignore($idAkun, 'id_akun'),
            ],
        ];

        if ($nim === null) {
            $rules['nim'] = [
                'bail',
                'required',
                'string',
                'max:15',
                'regex:/^[A-Z0-9]+$/',
                Rule::unique('mahasiswa', 'nim'),
            ];
        }

        return $rules;
    }

    /**
     * The NIM is used as the username, so it must not collide with an existing username.
     *
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->route('nim') !== null && ! $validator->errors()->has('id_prodi')) {
                    $this->checkPindahProdi($validator, strtoupper((string) $this->route('nim')));
                }
            },
            function (Validator $validator): void {
                if ($this->route('nim') !== null || $validator->errors()->has('nim')) {
                    return;
                }

                if (DB::table('akun')->where('username', strtolower((string) $this->input('nim')))->exists()) {
                    $validator->errors()->add('nim', 'NIM ini sudah dipakai sebagai username akun lain.');
                }
            },
        ];
    }

    /**
     * Enrolments of the active period belong to courses of the current study programme.
     */
    private function checkPindahProdi(Validator $validator, string $nim): void
    {
        $prodiSekarang = DB::table('mahasiswa')->where('nim', $nim)->value('id_prodi');

        if ($prodiSekarang === null || (int) $prodiSekarang === (int) $this->input('id_prodi')) {
            return;
        }

        $jumlah = DB::table('krs')
            ->join('kelas', 'kelas.id_kelas', '=', 'krs.id_kelas')
            ->join('periode_akademik', 'periode_akademik.id_periode', '=', 'kelas.id_periode')
            ->where('krs.nim', $nim)
            ->where('periode_akademik.is_aktif', true)
            ->whereIn('krs.status', ['DIAJUKAN', 'DISETUJUI'])
            ->count();

        if ($jumlah > 0) {
            $validator->errors()->add('id_prodi', "Program studi tidak dapat diubah karena mahasiswa masih memiliki {$jumlah} KRS pada periode aktif.");
        }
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
            'integer' => ':attribute harus berupa bilangan bulat.',
            'min' => ':attribute minimal :min.',
            'max' => ':attribute maksimal :max.',
            'email' => ':attribute harus berupa alamat email yang valid.',
            'nim.max' => 'NIM maksimal :max karakter.',
            'nama.max' => 'Nama maksimal :max karakter.',
            'email.max' => 'Email maksimal :max karakter.',
            'nim.regex' => 'NIM hanya boleh berisi huruf dan angka tanpa spasi.',
            'nim.unique' => 'NIM sudah terdaftar.',
            'id_prodi.exists' => 'Program studi yang dipilih tidak ditemukan.',
            'kode_dosen_pa.exists' => 'Dosen pembimbing akademik yang dipilih tidak ditemukan.',
            'status_akademik.in' => 'Status akademik tidak dikenal.',
            'email.unique' => 'Email sudah dipakai akun lain.',
        ];
    }

    /**
     * Get the Indonesian attribute names for the request.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nim' => 'NIM',
            'id_prodi' => 'Program studi',
            'kode_dosen_pa' => 'Dosen pembimbing akademik',
            'nama' => 'Nama',
            'angkatan' => 'Angkatan',
            'status_akademik' => 'Status akademik',
            'email' => 'Email',
        ];
    }
}
