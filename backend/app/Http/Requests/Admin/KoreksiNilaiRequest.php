<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class KoreksiNilaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'nilai_angka' => ['bail', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
            // Minimal satu huruf atau angka, supaya karakter tak terlihat tidak lolos sebagai alasan.
            'alasan' => ['bail', 'required', 'string', 'min:5', 'max:255', 'regex:/[\p{L}\p{N}]/u'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nilai_angka.required' => 'Nilai wajib diisi.',
            'nilai_angka.numeric' => 'Nilai harus berupa angka.',
            'nilai_angka.decimal' => 'Nilai paling banyak dua angka di belakang koma.',
            'nilai_angka.min' => 'Nilai minimal 0.',
            'nilai_angka.max' => 'Nilai maksimal 100.',
            'alasan.required' => 'Alasan koreksi wajib diisi.',
            'alasan.string' => 'Alasan koreksi harus berupa teks.',
            'alasan.min' => 'Alasan koreksi minimal 5 karakter.',
            'alasan.max' => 'Alasan koreksi maksimal 255 karakter.',
            'alasan.regex' => 'Alasan koreksi harus berisi huruf atau angka.',
        ];
    }
}
