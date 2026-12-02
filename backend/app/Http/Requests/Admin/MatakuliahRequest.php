<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class MatakuliahRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Trim and uppercase the code so uniqueness does not depend on letter case.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('kode_mk'))) {
            $this->merge([
                'kode_mk' => Str::upper(trim($this->input('kode_mk'))),
            ]);
        }
    }

    /**
     * The code is the primary key that classes refer to, so it is only accepted when creating.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $rules = [
            'id_prodi' => ['required', 'integer', Rule::exists('prodi', 'id_prodi')],
            'nama_mk' => ['required', 'string', 'max:150'],
            'sks_teori' => ['required', 'integer', 'min:0', 'max:10'],
            'sks_praktik' => ['required', 'integer', 'min:0', 'max:10'],
            'semester_paket' => ['nullable', 'integer', 'min:1', 'max:14'],
        ];

        if ($this->route('kodeMk') === null) {
            $rules['kode_mk'] = [
                'bail',
                'required',
                'string',
                'max:15',
                'regex:/^[A-Z0-9]+$/',
                Rule::unique('matakuliah', 'kode_mk'),
            ];
        }

        return $rules;
    }

    /**
     * BR-05: the total credits come from theory plus practice, so at least one must be above zero.
     *
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['sks_teori', 'sks_praktik'])) {
                    return;
                }

                if ((int) $this->input('sks_teori') + (int) $this->input('sks_praktik') < 1) {
                    $validator->errors()->add('sks_teori', 'Total SKS harus minimal 1 (SKS teori ditambah SKS praktik).');
                }
            },
        ];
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
            'kode_mk.max' => 'Kode mata kuliah maksimal :max karakter.',
            'nama_mk.max' => 'Nama mata kuliah maksimal :max karakter.',
            'kode_mk.regex' => 'Kode mata kuliah hanya boleh berisi huruf dan angka tanpa spasi.',
            'kode_mk.unique' => 'Kode mata kuliah sudah dipakai.',
            'id_prodi.exists' => 'Program studi yang dipilih tidak ditemukan.',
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
            'kode_mk' => 'Kode mata kuliah',
            'id_prodi' => 'Program studi',
            'nama_mk' => 'Nama mata kuliah',
            'sks_teori' => 'SKS teori',
            'sks_praktik' => 'SKS praktik',
            'semester_paket' => 'Semester paket',
        ];
    }
}
