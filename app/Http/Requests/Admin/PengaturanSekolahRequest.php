<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class PengaturanSekolahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('kktp')) {
            $this->merge([
                'kktp' => str_replace(',', '.', trim((string) $this->input('kktp'))),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'nama_sekolah' => ['required', 'string', 'max:150'],
            'npsn' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'kktp' => ['required', 'numeric', 'min:0', 'max:100'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'hapus_logo' => ['nullable', 'boolean'],
            'kop_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'hapus_kop_logo' => ['nullable', 'boolean'],
            'kop_baris1' => ['nullable', 'string', 'max:150'],
            'kop_baris2' => ['nullable', 'string', 'max:150'],
            'kop_baris3' => ['nullable', 'string', 'max:150'],
            'kop_baris4' => ['nullable', 'string', 'max:150'],
            'kop_alamat' => ['nullable', 'string', 'max:255'],
            'kop_telp' => ['nullable', 'string', 'max:100'],
            'kop_email' => ['nullable', 'string', 'max:120'],
            'kop_web' => ['nullable', 'string', 'max:120'],
            'kop_sosmed' => ['nullable', 'string', 'max:150'],
            'kota_ttd' => ['nullable', 'string', 'max:100'],
            'kepsek_nama' => ['nullable', 'string', 'max:150'],
            'kepsek_nip' => ['nullable', 'string', 'max:50'],
            'kepsek_ttd' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'hapus_kepsek_ttd' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_sekolah.required' => 'Nama sekolah wajib diisi.',
            'kktp.required' => 'Nilai KKTP wajib diisi.',
            'kktp.numeric' => 'Nilai KKTP harus berupa angka.',
            'kktp.min' => 'Nilai KKTP minimal 0.',
            'kktp.max' => 'Nilai KKTP maksimal 100.',
            'logo.image' => 'Logo sekolah harus berupa file gambar.',
            'logo.mimes' => 'Format logo harus PNG, JPG, JPEG, atau WEBP.',
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
            'kop_logo.image' => 'Logo kop surat harus berupa file gambar.',
            'kop_logo.mimes' => 'Format logo kop harus PNG, JPG, JPEG, atau WEBP.',
            'kop_logo.max' => 'Ukuran logo kop maksimal 2 MB.',
            'kepsek_ttd.image' => 'Tanda tangan kepala sekolah harus berupa file gambar.',
            'kepsek_ttd.mimes' => 'Format tanda tangan harus PNG, JPG, JPEG, atau WEBP.',
            'kepsek_ttd.max' => 'Ukuran tanda tangan maksimal 2 MB.',
        ];
    }
}
