<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class BukaKunciSemesterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tahun_ajaran_id' => ['required', 'exists:tahun_ajarans,id'],
            'semester' => ['required', 'integer', 'between:1,6'],
            'alasan' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'alasan.required' => 'Alasan membuka kunci wajib diisi.',
        ];
    }
}
