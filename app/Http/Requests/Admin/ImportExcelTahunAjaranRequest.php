<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ImportExcelTahunAjaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tahun_ajaran_id' => ['required', 'exists:tahun_ajarans,id'],
            'file' => ['required', 'file', 'mimes:xls,xlsx', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Pilih file Excel (.xls atau .xlsx) terlebih dahulu.',
            'file.mimes' => 'Format file harus .xls atau .xlsx.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ];
    }
}
