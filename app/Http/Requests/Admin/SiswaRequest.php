<?php

namespace App\Http\Requests\Admin;

use App\Enums\JenisKelamin;
use App\Enums\StatusSiswa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SiswaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $siswa = $this->route('siswa');
        $siswaId = $siswa?->id;
        $userId = $siswa?->user_id;

        return [
            'nis' => [
                'required',
                'string',
                'max:20',
                Rule::unique('siswas', 'nis')->ignore($siswaId),
                Rule::unique('users', 'username')->ignore($userId),
            ],
            'nisn' => ['nullable', 'string', 'max:20', Rule::unique('siswas', 'nisn')->ignore($siswaId)],
            'nama' => ['required', 'string', 'max:120'],
            'jenis_kelamin' => ['nullable', Rule::enum(JenisKelamin::class)],
            'jurusan_id' => ['required', 'exists:jurusans,id'],
            'angkatan' => ['required', 'integer', 'min:2000', 'max:2100'],
            'status' => ['required', Rule::enum(StatusSiswa::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'nis.required' => 'NIS wajib diisi.',
            'nis.unique' => 'NIS sudah terdaftar pada siswa atau akun lain.',
            'nisn.unique' => 'NISN sudah terdaftar.',
            'nama.required' => 'Nama siswa wajib diisi.',
            'jurusan_id.required' => 'Jurusan wajib dipilih.',
            'angkatan.required' => 'Tahun masuk (angkatan) wajib diisi.',
        ];
    }
}
