<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FakultasRequest extends FormRequest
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
        if (is_string($this->input('kode_fakultas'))) {
            $this->merge([
                'kode_fakultas' => Str::upper(trim($this->input('kode_fakultas'))),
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
            'kode_fakultas' => [
                'required',
                'string',
                'max:10',
                'regex:/^[A-Z0-9]+$/',
                Rule::unique('fakultas', 'kode_fakultas')->ignore($this->route('idFakultas'), 'id_fakultas'),
            ],
            'nama_fakultas' => ['required', 'string', 'max:100'],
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
            'max' => ':attribute maksimal :max karakter.',
            'kode_fakultas.regex' => 'Kode fakultas hanya boleh berisi huruf dan angka tanpa spasi.',
            'kode_fakultas.unique' => 'Kode fakultas sudah dipakai.',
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
            'kode_fakultas' => 'Kode fakultas',
            'nama_fakultas' => 'Nama fakultas',
        ];
    }
}
