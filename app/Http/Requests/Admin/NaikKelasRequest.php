<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class NaikKelasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kelas_asal_id' => ['required', 'exists:kelas,id'],
            'kelas_tujuan_id' => ['required', 'exists:kelas,id'],
        ];
    }
}
