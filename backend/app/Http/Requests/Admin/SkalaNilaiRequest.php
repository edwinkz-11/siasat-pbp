<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SkalaNilaiRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Trim and uppercase the letter grade so uniqueness does not depend on letter case.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('nilai_huruf'))) {
            $this->merge([
                'nilai_huruf' => Str::upper(trim($this->input('nilai_huruf'))),
            ]);
        }
    }

    /**
     * The letter is the primary key that grades refer to, so it is only accepted when creating.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $rules = [
            'bobot' => ['required', 'numeric', 'min:0', 'max:4', 'decimal:0,2'],
            'nilai_min' => ['required', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'nilai_max' => ['required', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
        ];

        if ($this->route('nilaiHuruf') === null) {
            $rules['nilai_huruf'] = [
                'bail',
                'required',
                'string',
                'max:2',
                'regex:/^[A-Z]{1,2}$/',
                Rule::unique('skala_nilai', 'nilai_huruf'),
            ];
        }

        return $rules;
    }

    /**
     * The minimum may not exceed the maximum, and the range may not overlap another grade.
     *
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['nilai_min', 'nilai_max'])) {
                    return;
                }

                $min = (float) $this->input('nilai_min');
                $max = (float) $this->input('nilai_max');

                if ($min > $max) {
                    $validator->errors()->add('nilai_min', 'Nilai minimum tidak boleh lebih besar dari nilai maksimum.');

                    return;
                }

                $nilaiHuruf = $this->route('nilaiHuruf');

                // Unknown letters are answered with 404 by the controller, so skip the overlap check for them.
                if ($nilaiHuruf !== null && ! DB::table('skala_nilai')->where('nilai_huruf', strtoupper((string) $nilaiHuruf))->exists()) {
                    return;
                }

                $bentrok = DB::table('skala_nilai')
                    ->where('nilai_min', '<=', $max)
                    ->where('nilai_max', '>=', $min)
                    ->when(
                        $this->route('nilaiHuruf') !== null,
                        fn ($query) => $query->where('nilai_huruf', '!=', strtoupper((string) $this->route('nilaiHuruf'))),
                    )
                    ->value('nilai_huruf');

                if ($bentrok !== null) {
                    $validator->errors()->add('nilai_min', "Rentang nilai bertabrakan dengan nilai huruf {$bentrok}.");
                }
            },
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
            'numeric' => ':attribute harus berupa angka.',
            'decimal' => ':attribute maksimal 2 angka di belakang koma.',
            'min' => ':attribute minimal :min.',
            'max' => ':attribute maksimal :max.',
            'nilai_huruf.max' => 'Nilai huruf maksimal :max karakter.',
            'nilai_huruf.regex' => 'Nilai huruf hanya boleh 1 atau 2 huruf tanpa angka dan spasi.',
            'nilai_huruf.unique' => 'Nilai huruf sudah ada.',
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
            'nilai_huruf' => 'Nilai huruf',
            'bobot' => 'Bobot',
            'nilai_min' => 'Nilai minimum',
            'nilai_max' => 'Nilai maksimum',
        ];
    }
}
