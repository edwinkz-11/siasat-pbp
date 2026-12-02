<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class KeaktifanRequest extends FormRequest
{
    public const POIN_MAKS = 100;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalised = [];

        if (is_string($this->input('nim'))) {
            $normalised['nim'] = Str::upper(trim($this->input('nim')));
        }

        if (is_string($this->input('nama_kegiatan'))) {
            $normalised['nama_kegiatan'] = trim($this->input('nama_kegiatan'));
        }

        if ($normalised !== []) {
            $this->merge($normalised);
        }
    }

    /**
     * The student cannot change once the activity is recorded, so `nim` only applies on create.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $rules = [
            'id_kategori' => ['required', 'integer', Rule::exists('kategori_keaktifan', 'id_kategori')],
            'nama_kegiatan' => ['required', 'string', 'max:150'],
            'tanggal_kegiatan' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'poin' => ['required', 'integer', 'min:1', 'max:'.self::POIN_MAKS],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];

        if ($this->route('idKeaktifan') === null) {
            $rules['nim'] = ['required', 'string', 'max:15', Rule::exists('mahasiswa', 'nim')];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa bilangan bulat.',
            'min' => ':attribute minimal :min.',
            'poin.max' => 'Poin maksimal :max.',
            'nama_kegiatan.max' => 'Nama kegiatan maksimal :max karakter.',
            'keterangan.max' => 'Keterangan maksimal :max karakter.',
            'nim.exists' => 'Mahasiswa dengan NIM tersebut tidak ditemukan.',
            'id_kategori.exists' => 'Kategori tidak ditemukan.',
            'id_kategori.integer' => 'Kategori tidak valid.',
            'tanggal_kegiatan.date_format' => 'Tanggal kegiatan harus berformat tahun-bulan-tanggal.',
            'tanggal_kegiatan.before_or_equal' => 'Tanggal kegiatan tidak boleh di masa depan.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nim' => 'NIM',
            'id_kategori' => 'Kategori',
            'nama_kegiatan' => 'Nama kegiatan',
            'tanggal_kegiatan' => 'Tanggal kegiatan',
            'poin' => 'Poin',
            'keterangan' => 'Keterangan',
        ];
    }
}
