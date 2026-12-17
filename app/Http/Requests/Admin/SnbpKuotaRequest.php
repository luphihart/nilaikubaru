<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SnbpKuotaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kuota' => ['required', 'array'],
            'kuota.*' => ['required', 'integer', 'min:0', 'max:1000'],
        ];
    }
}
