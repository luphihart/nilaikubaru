<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KelasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $kelasId = $this->route('kela')?->id ?? $this->route('kelas')?->id;

        return [
            'tahun_ajaran_id' => ['required', 'exists:tahun_ajarans,id'],
            'jurusan_id' => ['required', 'exists:jurusans,id'],
            'tingkat' => ['required', 'integer', Rule::in([10, 11, 12])],
            'nama' => [
                'required',
                'string',
                'max:30',
                Rule::unique('kelas', 'nama')
                    ->where('tahun_ajaran_id', $this->input('tahun_ajaran_id'))
                    ->ignore($kelasId),
            ],
            'wali_kelas' => ['nullable', 'string', 'max:120'],
            'wali_kelas_user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('role', Role::WaliKelas->value),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'tahun_ajaran_id.required' => 'Tahun ajaran wajib dipilih.',
            'jurusan_id.required' => 'Jurusan wajib dipilih.',
            'tingkat.in' => 'Tingkat harus 10, 11, atau 12.',
            'nama.required' => 'Nama kelas wajib diisi.',
            'nama.unique' => 'Nama kelas sudah ada pada tahun ajaran tersebut.',
            'wali_kelas_user_id.exists' => 'Akun wali kelas yang dipilih tidak valid.',
        ];
    }
}
