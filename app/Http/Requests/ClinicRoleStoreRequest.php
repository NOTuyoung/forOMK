<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClinicRoleStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // решает middleware
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'min:1'],
            'role' => [
                'required',
                'string',
                'max:64',
                Rule::in([
                'clinic_admin',
                'registrar',
                'doctor_manager',
                'analytics_viewer',
                ]),
            ],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
