<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportNilaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tahun_ajaran_id' => ['required', 'exists:tahun_ajarans,id'],
            'semester' => ['required', 'integer', 'between:1,5'],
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
            'file.required' => 'Pilih file Excel (.xls atau .xlsx) terlebih dahulu.',
            'file.mimes' => 'Format file harus .xls atau .xlsx.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
            'kelas_id.required_if' => 'Pilih kelas untuk cakupan per kelas.',
            'jurusan_id.required_if' => 'Pilih jurusan untuk cakupan per jurusan.',
        ];
    }
}
