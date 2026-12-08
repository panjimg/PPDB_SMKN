<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'step' => ['required', 'integer', 'between:1,4'],
            'nisn' => ['sometimes', 'required', 'digits:10', 'unique:users,nisn,'.$this->user()->id],
            'nik' => ['sometimes', 'required', 'digits:16'],
            'birth_place' => ['sometimes', 'required', 'string', 'max:100'],
            'birth_date' => ['sometimes', 'required', 'date', 'before:today'],
            'gender' => ['sometimes', 'required', 'in:Laki-laki,Perempuan'],
            'religion' => ['sometimes', 'required', 'string', 'max:32'],
            'address' => ['sometimes', 'required', 'string', 'max:1000'],
            'origin_school' => ['sometimes', 'required', 'string', 'max:160'],
            'guardian_name' => ['sometimes', 'required', 'string', 'max:160'],
            'guardian_relationship' => ['sometimes', 'required', 'string', 'max:32'],
            'guardian_phone' => ['sometimes', 'required', 'string', 'max:20'],
            'guardian_occupation' => ['sometimes', 'nullable', 'string', 'max:100'],
            'registration_path_id' => ['sometimes', 'required', Rule::exists('registration_paths', 'id')->where('is_active', true)],
            'first_major_id' => ['sometimes', 'required', Rule::exists('majors', 'id')->where('is_active', true)],
            'second_major_id' => ['sometimes', 'required', 'different:first_major_id', Rule::exists('majors', 'id')->where('is_active', true)],
            'average_score' => ['sometimes', 'required', 'numeric', 'between:0,100'],
        ];
    }

    public function messages(): array
    {
        return [
            'nisn.digits' => 'NISN harus 10 angka. Cek lagi di rapor atau kartu NISN.',
            'nik.digits' => 'NIK harus 16 angka. Periksa kembali Kartu Keluarga.',
            'second_major_id.different' => 'Pilihan jurusan kedua harus berbeda dari pilihan pertama.',
        ];
    }
}
