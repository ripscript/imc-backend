<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUniversitasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('ms_universitas', 'name')->ignore($this->route('id')),
            ],
            'address' => 'nullable|string',
            'is_active' => 'required|boolean',
        ];
    }
}