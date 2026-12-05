<?php

namespace App\Http\Requests\Mahasiswa;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class DataAdministrasiRequest extends FormRequest
{
    /**
     * @var list<string>
     */
    public const BANK_OPTIONS = [
        'BCA',
        'BNI',
        'BRI',
        'BSI',
        'BTN',
        'CIMB Niaga',
        'Danamon',
        'Mandiri',
        'OCBC',
        'Permata',
        'Bank Jateng',
        'Lainnya',
    ];

    /**
     * @var list<string>
     */
    public const HUBUNGAN_OPTIONS = [
        'Pribadi',
        'Orang Tua',
        'Wali',
        'Saudara',
        'Lainnya',
    ];

    /** Minimal satu huruf, tanpa karakter kendali atau karakter tak terlihat. */
    private const TEKS_BERHURUF = '/^(?=.*\p{L})[^\p{C}]+$/u';

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Trim string inputs and convert empty strings to null so blank sensitive fields stay unchanged.
     */
    protected function prepareForValidation(): void
    {
        $fields = [
            'tempat_lahir',
            'tanggal_lahir',
            'no_kk',
            'nik',
            'no_hp',
            'email_kontak',
            'no_rekening',
            'nama_bank',
            'atas_nama_rekening',
            'hubungan_pemilik_rekening',
        ];

        $normalized = [];

        foreach ($fields as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $trimmed = trim($value);
                $normalized[$field] = $trimmed === '' ? null : $trimmed;
            }
        }

        if (isset($normalized['email_kontak']) && is_string($normalized['email_kontak'])) {
            $normalized['email_kontak'] = strtolower($normalized['email_kontak']);
        }

        $this->merge($normalized);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'tempat_lahir' => ['nullable', 'string', 'max:50', 'regex:'.self::TEKS_BERHURUF],
            'tanggal_lahir' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:today'],
            'no_kk' => ['nullable', 'string', 'regex:/^\d{16}$/'],
            'nik' => ['nullable', 'string', 'regex:/^\d{16}$/'],
            'no_hp' => ['nullable', 'string', 'max:20', 'regex:/^(?=(?:\D*\d){8,15}\D*$)\+?\d[\d\-\s]{6,18}$/'],
            'email_kontak' => ['nullable', 'string', 'email:rfc', 'max:100'],
            'no_rekening' => ['nullable', 'string', 'regex:/^\d{5,30}$/'],
            'nama_bank' => ['nullable', 'string', 'max:50', Rule::in(self::BANK_OPTIONS)],
            'atas_nama_rekening' => ['nullable', 'string', 'max:100', 'regex:'.self::TEKS_BERHURUF],
            'hubungan_pemilik_rekening' => ['nullable', 'string', 'max:50', Rule::in(self::HUBUNGAN_OPTIONS)],
        ];
    }

    /**
     * Enforce NIK uniqueness via HMAC hash without leaking other students' NIKs.
     *
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $nik = $this->input('nik');

                if (! is_string($nik) || $nik === '' || $validator->errors()->has('nik')) {
                    return;
                }

                $nim = DB::table('mahasiswa')
                    ->where('id_akun', $this->user()?->id_akun)
                    ->value('nim');

                if (! is_string($nim)) {
                    return;
                }

                $nikHash = hash_hmac('sha256', $nik, (string) config('app.key'));

                $existsOnOther = DB::table('data_administrasi')
                    ->where('nik_hash', $nikHash)
                    ->where('nim', '!=', $nim)
                    ->exists();

                if ($existsOnOther) {
                    $validator->errors()->add('nik', 'NIK sudah terdaftar pada mahasiswa lain.');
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
            'string' => ':attribute harus berupa teks.',
            'max' => ':attribute maksimal :max karakter.',
            'email' => ':attribute harus berupa alamat email yang valid.',
            'tanggal_lahir.date_format' => 'Tanggal lahir tidak valid.',
            'tempat_lahir.regex' => 'Tempat lahir harus memuat huruf dan tanpa karakter tersembunyi.',
            'atas_nama_rekening.regex' => 'Atas nama rekening harus memuat huruf dan tanpa karakter tersembunyi.',
            'tanggal_lahir.after_or_equal' => 'Tanggal lahir paling lama 1 Januari 1900.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
            'no_kk.regex' => 'Nomor Kartu Keluarga harus terdiri dari 16 digit angka.',
            'nik.regex' => 'NIK harus terdiri dari 16 digit angka.',
            'no_hp.regex' => 'Nomor handphone tidak valid.',
            'no_rekening.regex' => 'Nomor rekening harus terdiri dari 5 sampai 30 digit angka.',
            'nama_bank.in' => 'Bank yang dipilih tidak valid.',
            'hubungan_pemilik_rekening.in' => 'Hubungan pemilik rekening tidak valid.',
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
            'tempat_lahir' => 'Tempat lahir',
            'tanggal_lahir' => 'Tanggal lahir',
            'no_kk' => 'Nomor Kartu Keluarga',
            'nik' => 'NIK',
            'no_hp' => 'Nomor Handphone',
            'email_kontak' => 'Email',
            'no_rekening' => 'Nomor Rekening',
            'nama_bank' => 'Bank',
            'atas_nama_rekening' => 'Atas Nama Rekening',
            'hubungan_pemilik_rekening' => 'Hubungan Pemilik Rekening',
        ];
    }
}

