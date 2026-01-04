<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ClinicStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // авторизация через middleware role
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', 'unique:clinics,slug'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'phone' => ['required', 'string', 'max:64'],
            'email' => ['required', 'email', 'max:255'],
            'address' => ['required', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
