<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class VirtualAccountRequest extends FormRequest
{
    public const MASA_BERLAKU_STANDAR = 7;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'masa_berlaku_hari' => ['nullable', 'integer', 'min:1', 'max:30'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'integer' => ':attribute harus berupa bilangan bulat.',
            'min' => ':attribute minimal :min hari.',
            'max' => ':attribute maksimal :max hari.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'masa_berlaku_hari' => 'Masa berlaku',
        ];
    }

    public function masaBerlaku(): int
    {
        return (int) ($this->validated('masa_berlaku_hari') ?? self::MASA_BERLAKU_STANDAR);
    }
}
