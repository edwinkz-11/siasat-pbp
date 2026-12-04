<?php

namespace App\Http\Requests\Mahasiswa;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PengajuanKkmRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $trimmed = [];

        foreach (['jenis_kegiatan', 'kegiatan', 'posisi', 'nama_kegiatan', 'waktu_kegiatan', 'kategori'] as $field) {
            if (is_string($this->input($field))) {
                $trimmed[$field] = trim($this->input($field));
            }
        }

        if ($trimmed !== []) {
            $this->merge($trimmed);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $tree = config('kkm.tree', []);
        $levels = config('kkm.levels', []);

        return [
            'jenis_kegiatan' => ['required', 'string', Rule::in(array_keys($tree))],
            'kegiatan' => ['required', 'string', 'max:150'],
            'posisi' => ['required', 'string', 'max:150'],
            'nama_kegiatan' => ['required', 'string', 'max:500'],
            'waktu_kegiatan' => ['required', 'string', 'max:100'],
            'kategori' => ['required', 'string', Rule::in($levels)],
            'file_bukti' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'in' => ':attribute tidak valid.',
            'nama_kegiatan.max' => 'Nama kegiatan maksimal :max karakter.',
            'waktu_kegiatan.max' => 'Waktu kegiatan maksimal :max karakter.',
            'file_bukti.file' => 'File bukti harus berupa berkas yang valid.',
            'file_bukti.mimes' => 'File bukti harus berformat PDF, JPG, atau PNG.',
            'file_bukti.max' => 'Ukuran file bukti maksimal 5 MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'jenis_kegiatan' => 'Jenis Kegiatan',
            'kegiatan' => 'Kegiatan',
            'posisi' => 'Posisi',
            'nama_kegiatan' => 'Nama Kegiatan',
            'waktu_kegiatan' => 'Waktu Kegiatan',
            'kategori' => 'Kategori',
            'file_bukti' => 'File Bukti',
        ];
    }

    /**
     * Ensure Kegiatan belongs to Jenis Kegiatan and Posisi belongs to Kegiatan.
     *
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('jenis_kegiatan')) {
                    return;
                }

                $tree = config('kkm.tree', []);
                $jenis = (string) $this->input('jenis_kegiatan');
                $kegiatan = (string) $this->input('kegiatan');
                $posisi = (string) $this->input('posisi');

                $kegiatanMap = $tree[$jenis] ?? [];

                if (! array_key_exists($kegiatan, $kegiatanMap)) {
                    $validator->errors()->add('kegiatan', 'Kegiatan tidak sesuai dengan Jenis Kegiatan yang dipilih.');

                    return;
                }

                if (! in_array($posisi, $kegiatanMap[$kegiatan], true)) {
                    $validator->errors()->add('posisi', 'Posisi tidak sesuai dengan Kegiatan yang dipilih.');
                }
            },
        ];
    }
}

