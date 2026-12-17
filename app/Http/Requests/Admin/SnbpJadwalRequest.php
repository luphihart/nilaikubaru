<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SnbpJadwalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $aturanTutup = ['required', 'date'];
        if ($this->filled('tanggal_buka')) {
            $aturanTutup[] = 'after:tanggal_buka';
        }

        return [
            'tanggal_buka' => ['nullable', 'date'],
            'tanggal_tutup' => $aturanTutup,
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal_tutup.required' => 'Deadline pendaftaran (tanggal tutup) wajib diisi.',
            'tanggal_tutup.after' => 'Tanggal tutup harus setelah tanggal buka.',
        ];
    }
}
