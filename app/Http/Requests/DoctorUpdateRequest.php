<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DoctorUpdateRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'user_id' => ['sometimes', 'nullable', 'integer', 'min:1'],

            'first_name' => ['sometimes', 'required', 'string', 'max:255'],
            'last_name'  => ['sometimes', 'required', 'string', 'max:255'],
            'middle_name'=> ['sometimes', 'nullable', 'string', 'max:255'],

            'description' => ['sometimes', 'nullable', 'string'],
            'experience_years' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:80'],
            'is_active' => ['sometimes', 'boolean'],

            // pivot
            'room' => ['sometimes', 'nullable', 'string', 'max:64'],
            'clinic_is_active' => ['sometimes', 'boolean'],
        ];
    }
}
