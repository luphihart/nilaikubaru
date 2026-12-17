<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SnbpBobotPrestasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'poin_prestasi_kota' => ['required', 'numeric', 'min:0', 'max:50'],
            'poin_prestasi_provinsi' => ['required', 'numeric', 'min:0', 'max:50'],
            'poin_prestasi_nasional' => ['required', 'numeric', 'min:0', 'max:50'],
            'poin_prestasi_internasional' => ['required', 'numeric', 'min:0', 'max:50'],
        ];
    }
}
