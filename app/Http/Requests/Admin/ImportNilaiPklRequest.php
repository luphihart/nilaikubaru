<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportNilaiPklRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tahun_ajaran_id' => ['required', 'exists:tahun_ajarans,id'],
            'cakupan' => ['required', Rule::in(['kelas', 'jurusan', 'semua'])],
            'kelas_id' => ['required_if:cakupan,kelas', 'nullable', 'exists:kelas,id'],
            'jurusan_id' => ['required_if:cakupan,jurusan', 'nullable', 'exists:jurusans,id'],
            'file' => ['required', 'file', 'mimes:xls,xlsx', 'max:5120'],
            'konfirmasi_timpa' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Pilih file Excel PKL (.xls atau .xlsx) terlebih dahulu.',
            'file.mimes' => 'Format file harus .xls atau .xlsx.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ];
    }
}
