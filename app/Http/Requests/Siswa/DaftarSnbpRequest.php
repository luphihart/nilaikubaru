<?php

namespace App\Http\Requests\Siswa;

use App\Enums\TingkatPrestasi;
use App\Models\SnbpPendaftaran;
use App\Models\SnbpSetting;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class DaftarSnbpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'punya_prestasi' => ['nullable', 'boolean'],
            'prestasi_nama' => ['required_if:punya_prestasi,1', 'nullable', 'string', 'max:200'],
            'prestasi_tingkat' => ['required_if:punya_prestasi,1', 'nullable', Rule::enum(TingkatPrestasi::class)],
            'prestasi_keterangan' => ['nullable', 'string', 'max:255'],
            'prestasi_bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'prestasi_nama.required_if' => 'Nama prestasi tertinggi wajib diisi.',
            'prestasi_tingkat.required_if' => 'Tingkat prestasi (minimal Kota/Kabupaten) wajib dipilih.',
            'prestasi_bukti.mimes' => 'Bukti sertifikat harus berformat JPG, PNG, atau PDF.',
            'prestasi_bukti.max' => 'Ukuran file bukti sertifikat maksimal 2 MB.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if (! $this->boolean('punya_prestasi') || $this->hasFile('prestasi_bukti')) {
                return;
            }

            $siswa = $this->user()?->siswa;
            $taAktif = TahunAjaran::aktif()->first();
            $setting = $taAktif ? SnbpSetting::where('tahun_ajaran_id', $taAktif->id)->first() : null;

            $adaBuktiLama = false;
            if ($siswa && $setting) {
                $lama = SnbpPendaftaran::where('snbp_setting_id', $setting->id)
                    ->where('siswa_id', $siswa->id)
                    ->first();

                if ($lama?->prestasi_bukti_path && is_file(public_path($lama->prestasi_bukti_path))) {
                    $adaBuktiLama = true;
                }
            }

            if (! $adaBuktiLama) {
                $validator->errors()->add('prestasi_bukti', 'Bukti sertifikat prestasi (JPG, PNG, atau PDF) wajib diunggah.');
            }
        });
    }
}
