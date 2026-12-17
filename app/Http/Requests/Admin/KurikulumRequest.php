<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KurikulumRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'jurusan_id' => ['required', 'exists:jurusans,id'],
            'tingkat' => ['required', 'integer', Rule::in([10, 11, 12])],
            'mapel_id' => ['required', 'exists:mapels,id'],
        ];
    }
}
