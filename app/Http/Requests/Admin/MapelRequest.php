<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MapelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $mapelId = $this->route('mapel')?->id;

        return [
            'kode' => ['required', 'string', 'max:20', Rule::unique('mapels', 'kode')->ignore($mapelId)],
            'nama' => ['required', 'string', 'max:150'],
            'kelompok' => ['nullable', 'string', 'max:50'],
            'is_aktif' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'kode.required' => 'Kode mapel wajib diisi.',
            'kode.unique' => 'Kode mapel sudah digunakan.',
            'nama.required' => 'Nama mapel wajib diisi.',
        ];
    }
}
