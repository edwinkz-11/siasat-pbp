<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class TarikKrsRequest extends FormRequest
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
            'alasan.required' => 'Alasan wajib diisi.',
            'alasan.string' => 'Alasan harus berupa teks.',
            'alasan.min' => 'Alasan minimal 5 karakter.',
            'alasan.max' => 'Alasan maksimal 255 karakter.',
            'alasan.regex' => 'Alasan harus berisi huruf atau angka.',
        ];
    }
}
