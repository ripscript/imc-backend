<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Informasi Login
            'account_type' => ['required', Rule::in(['industri', 'akademisi', 'instansi'])],
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => [
                'required',
                'string',
                'confirmed',
                'regex:/^[a-zA-Z0-9]/',
                'regex:/[A-Z]/',
                'regex:/[0-9]/',
                'regex:/[^a-zA-Z0-9]/',
            ],
            'password_confirmation' => 'required|string',
            'password_hint' => 'nullable|string|max:255',

            // Profil (dinamis sesuai account_type)
            'profile_name' => 'required|string|max:255',
            'universitas_id' => [
                Rule::requiredIf($this->account_type === 'akademisi'),
                'nullable',
                'exists:ms_universitas,id',
            ],
            'kategori_id' => 'required|exists:ms_kategori_perusahaan,id',
            'address' => 'required|string',
            'phone_number' => 'required|string|max:50',
            'description' => 'nullable|string',
            'license_no' => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'account_type.required' => 'Tipe akun wajib dipilih',
            'account_type.in' => 'Tipe akun tidak valid',
            'universitas_id.required' => 'Universitas wajib dipilih',
            'password.min' => 'Password minimal 8 karakter',
            'password.confirmed' => 'Konfirmasi password tidak cocok',
            'password.regex' => 'Password harus mengandung huruf besar, angka, dan karakter spesial, serta tidak boleh diawali karakter spesial',
        ];
    }
}