<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProdiRequest extends FormRequest
{
    /**
     * Largest value that fits decimal(12,2).
     */
    private const MAX_BIAYA = 9999999999.99;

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
        if (is_string($this->input('kode_prodi'))) {
            $this->merge([
                'kode_prodi' => Str::upper(trim($this->input('kode_prodi'))),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'id_fakultas' => ['required', 'integer', Rule::exists('fakultas', 'id_fakultas')],
            'kode_prodi' => [
                'required',
                'string',
                'max:10',
                'regex:/^[A-Z0-9]+$/',
                Rule::unique('prodi', 'kode_prodi')->ignore($this->route('idProdi'), 'id_prodi'),
            ],
            'nama_prodi' => ['required', 'string', 'max:100'],
            'jenjang' => ['required', Rule::in(['D3', 'D4', 'S1', 'S2', 'S3'])],
            'sks_min_lulus' => ['required', 'integer', 'min:1', 'max:400'],
            'biaya_registrasi' => $this->biayaRules(),
            'biaya_bpp' => $this->biayaRules(),
            'biaya_per_sks' => $this->biayaRules(),
        ];
    }

    /**
     * @return list<string>
     */
    private function biayaRules(): array
    {
        return ['required', 'numeric', 'min:0', 'max:'.self::MAX_BIAYA, 'decimal:0,2'];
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
            'numeric' => ':attribute harus berupa angka.',
            'min' => ':attribute tidak boleh kurang dari :min.',
            'max' => ':attribute tidak boleh lebih dari :max.',
            'decimal' => ':attribute maksimal 2 angka di belakang koma.',
            'id_fakultas.exists' => 'Fakultas yang dipilih tidak ditemukan.',
            'kode_prodi.max' => 'Kode program studi maksimal :max karakter.',
            'nama_prodi.max' => 'Nama program studi maksimal :max karakter.',
            'kode_prodi.regex' => 'Kode program studi hanya boleh berisi huruf dan angka tanpa spasi.',
            'kode_prodi.unique' => 'Kode program studi sudah dipakai.',
            'jenjang.in' => 'Jenjang harus D3, D4, S1, S2, atau S3.',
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
            'id_fakultas' => 'Fakultas',
            'kode_prodi' => 'Kode program studi',
            'nama_prodi' => 'Nama program studi',
            'jenjang' => 'Jenjang',
            'sks_min_lulus' => 'SKS minimal lulus',
            'biaya_registrasi' => 'Biaya registrasi',
            'biaya_bpp' => 'Biaya BPP',
            'biaya_per_sks' => 'Biaya per SKS',
        ];
    }
}
