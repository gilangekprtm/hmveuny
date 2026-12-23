<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CabinetArchiveRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->periode)) {
            $this->merge(['periode' => preg_replace('~\s*[-/–—]\s*~u', '-', $this->periode)]);
        }

        if (is_array($this->pengurus)) {
            $this->merge(['pengurus' => array_values(array_filter($this->pengurus, fn ($group) => ! is_array($group)
                || filled($group['unit'] ?? null) || filled($group['anggota'] ?? null)))]);
        }
    }

    public function rules(): array
    {
        return [
            'nama' => 'required|string|max:150',
            'periode' => [
                'bail', 'required', 'string', 'regex:/^[1-9][0-9]{3}(?:-[1-9][0-9]{3})?$/D',
                function (string $attribute, string $value, \Closure $fail): void {
                    $years = explode('-', $value);
                    if (isset($years[1]) && $years[1] <= $years[0]) {
                        $fail('Tahun akhir harus lebih besar dari tahun awal.');
                    }
                },
            ],
            'ketua' => 'nullable|string|max:255',
            'wakil' => 'nullable|string|max:255',
            'pembina' => 'nullable|string|max:2000',
            'deskripsi' => 'nullable|string|max:10000',
            'visi' => 'nullable|string|max:2000',
            'misi' => 'nullable|string|max:5000',
            'pengurus' => 'sometimes|array|max:100',
            'pengurus.*' => 'array:unit,anggota',
            'pengurus.*.unit' => 'required|string|max:255',
            'pengurus.*.anggota' => 'required|string|max:10000',
            'foto' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:5120',
            'hapus_foto' => 'sometimes|boolean',
            'terbit' => 'sometimes|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Masukkan nama kabinet.',
            'periode.required' => 'Masukkan periode kepengurusan.',
            'periode.regex' => 'Gunakan tahun seperti 2025 atau rentang seperti 2025-2026.',
            'pengurus.*.unit.required' => 'Lengkapi nama biro atau divisi pada kelompok ke-:position.',
            'pengurus.*.anggota.required' => 'Isi daftar pengurus untuk kelompok ke-:position atau hapus kelompok tersebut.',
            'foto.image' => 'Gunakan foto kabinet berformat JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto kabinet maksimal 5 MB.',
        ];
    }
}
