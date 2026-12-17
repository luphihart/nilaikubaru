<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SalinKurikulumRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sumber_jurusan_id' => ['required', 'exists:jurusans,id'],
            'sumber_tingkat' => ['required', 'integer', Rule::in([10, 11, 12])],
            'target_jurusan_id' => ['required', 'exists:jurusans,id'],
            'target_tingkat' => ['required', 'integer', Rule::in([10, 11, 12])],
        ];
    }
}
