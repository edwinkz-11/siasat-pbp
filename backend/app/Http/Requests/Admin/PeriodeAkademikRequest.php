<?php

namespace App\Http\Requests\Admin;

use Carbon\Carbon;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PeriodeAkademikRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $idPeriode = $this->route('idPeriode');

        return [
            'tahun_ajaran' => [
                'bail',
                'required',
                'string',
                'regex:/^\d{4}\/\d{4}$/',
                function (string $attribute, mixed $value, Closure $fail): void {
                    [$awal, $akhir] = array_map('intval', explode('/', (string) $value));

                    if ($akhir !== $awal + 1) {
                        $fail('Tahun ajaran harus berurutan, misalnya 2026/2027.');
                    }
                },
            ],
            'tipe_semester' => [
                'required',
                Rule::in(['GANJIL', 'GENAP', 'PENDEK']),
                Rule::unique('periode_akademik', 'tipe_semester')
                    ->where('tahun_ajaran', $this->input('tahun_ajaran'))
                    ->ignore($idPeriode, 'id_periode'),
            ],
            'tgl_mulai' => ['required', 'date'],
            'tgl_selesai' => ['required', 'date', 'after:tgl_mulai'],
            'reg_ulang_buka' => ['required', 'date'],
            'reg_ulang_tutup' => ['required', 'date', 'after:reg_ulang_buka'],
            'krs_buka' => ['required', 'date'],
            'krs_tutup' => ['required', 'date', 'after:krs_buka'],
        ];
    }

    /**
     * Keep the registration and KRS windows near the semester they belong to.
     *
     * Windows may open up to 180 days before the semester starts, but must close before it ends.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                try {
                    $mulai = Carbon::parse((string) $this->input('tgl_mulai'))->startOfDay();
                    $selesai = Carbon::parse((string) $this->input('tgl_selesai'))->endOfDay();
                } catch (\Throwable) {
                    return;
                }

                $palingAwal = $mulai->copy()->subDays(180);

                foreach (['reg_ulang' => 'registrasi ulang', 'krs' => 'KRS'] as $kunci => $nama) {
                    $buka = Carbon::parse((string) $this->input("{$kunci}_buka"));
                    $tutup = Carbon::parse((string) $this->input("{$kunci}_tutup"));

                    if ($buka->lt($palingAwal)) {
                        $validator->errors()->add("{$kunci}_buka", "Pembukaan {$nama} terlalu jauh sebelum semester dimulai (maksimal 180 hari).");
                    }

                    if ($tutup->gt($selesai)) {
                        $validator->errors()->add("{$kunci}_tutup", "Penutupan {$nama} tidak boleh melewati tanggal selesai semester.");
                    }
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
            'date' => ':attribute harus berupa tanggal yang valid.',
            'tahun_ajaran.regex' => 'Tahun ajaran harus berformat 2026/2027.',
            'tipe_semester.in' => 'Tipe semester harus GANJIL, GENAP, atau PENDEK.',
            'tipe_semester.unique' => 'Periode untuk tahun ajaran dan tipe semester ini sudah ada.',
            'tgl_selesai.after' => 'Tanggal selesai harus setelah tanggal mulai.',
            'reg_ulang_tutup.after' => 'Penutupan registrasi ulang harus setelah pembukaannya.',
            'krs_tutup.after' => 'Penutupan KRS harus setelah pembukaannya.',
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
            'tahun_ajaran' => 'Tahun ajaran',
            'tipe_semester' => 'Tipe semester',
            'tgl_mulai' => 'Tanggal mulai',
            'tgl_selesai' => 'Tanggal selesai',
            'reg_ulang_buka' => 'Pembukaan registrasi ulang',
            'reg_ulang_tutup' => 'Penutupan registrasi ulang',
            'krs_buka' => 'Pembukaan KRS',
            'krs_tutup' => 'Penutupan KRS',
        ];
    }
}
