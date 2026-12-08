<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SetujuiPengajuanKkmRequest extends FormRequest
{
    /** [Admin] Izin akses. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * [Admin] Tanggal kegiatan ditetapkan admin.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'tanggal_kegiatan' => ['bail', 'required', 'string', 'date_format:Y-m-d', 'before_or_equal:today'],
            'poin' => ['required', 'integer', 'min:1', 'max:'.KeaktifanRequest::POIN_MAKS],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'poin.integer' => 'Poin harus berupa bilangan bulat.',
            'poin.min' => 'Poin minimal :min.',
            'poin.max' => 'Poin maksimal :max.',
            'tanggal_kegiatan.string' => 'Tanggal kegiatan harus berformat tahun-bulan-tanggal.',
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
            'tanggal_kegiatan' => 'Tanggal kegiatan',
            'poin' => 'Poin',
        ];
    }
}
