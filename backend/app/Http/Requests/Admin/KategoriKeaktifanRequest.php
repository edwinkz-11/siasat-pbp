<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class KategoriKeaktifanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('nama_kategori'))) {
            $this->merge(['nama_kategori' => trim($this->input('nama_kategori'))]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'nama_kategori' => ['required', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'nama_kategori.max' => 'Nama kategori maksimal :max karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama_kategori' => 'Nama kategori',
        ];
    }

    /**
     * The name must be unique regardless of letter case.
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

                $exists = DB::table('kategori_keaktifan')
                    ->whereRaw('lower(nama_kategori) = ?', [Str::lower($this->input('nama_kategori'))])
                    ->when($this->route('idKategori') !== null, fn ($query) => $query->where('id_kategori', '!=', $this->route('idKategori')))
                    ->exists();

                if ($exists) {
                    $validator->errors()->add('nama_kategori', 'Nama kategori sudah dipakai.');
                }
            },
        ];
    }
}
