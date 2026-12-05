<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PembayaranRequest extends FormRequest
{
    public const CHANNEL = ['MOBILE_BANKING', 'INTERNET_BANKING', 'ATM', 'TELLER', 'LAINNYA'];

    public const PESAN_REF_GANDA = 'Referensi bank ini sudah tercatat pada pembayaran lain.';

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('ref_bank'))) {
            $this->merge(['ref_bank' => Str::upper(trim($this->input('ref_bank')))]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'channel' => ['required', Rule::in(self::CHANNEL)],
            'ref_bank' => ['required', 'string', 'max:50', Rule::unique('pembayaran', 'ref_bank')],
            'nominal_bayar' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'numeric' => ':attribute harus berupa angka.',
            'gt' => ':attribute harus lebih dari nol.',
            'decimal' => ':attribute maksimal dua angka di belakang koma.',
            'channel.in' => 'Channel pembayaran tidak valid.',
            'ref_bank.max' => 'Referensi bank maksimal :max karakter.',
            'ref_bank.unique' => self::PESAN_REF_GANDA,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'channel' => 'Channel',
            'ref_bank' => 'Referensi bank',
            'nominal_bayar' => 'Nominal bayar',
        ];
    }
}
