<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TahunAjaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $taId = $this->route('tahun_ajaran')?->id;

        return [
            'nama' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/', Rule::unique('tahun_ajarans', 'nama')->ignore($taId)],
            'tahun_mulai' => ['required', 'integer', 'min:2000', 'max:2100'],
            'is_aktif' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama tahun ajaran wajib diisi.',
            'nama.regex' => 'Format tahun ajaran harus seperti 2025/2026.',
            'nama.unique' => 'Tahun ajaran tersebut sudah ada.',
            'tahun_mulai.required' => 'Tahun mulai wajib diisi.',
        ];
    }
}
