<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DoctorStoreRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'user_id' => ['nullable', 'integer', 'min:1'],

            'first_name' => ['required', 'string', 'max:255'],
            'last_name'  => ['required', 'string', 'max:255'],
            'middle_name'=> ['required', 'string', 'max:255'],

            'description' => ['nullable', 'string'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:80'],
            'is_active' => ['nullable', 'boolean'],

            // clinic pivot
            'room' => ['nullable', 'string', 'max:64'],
            'clinic_is_active' => ['nullable', 'boolean'],

            // специализации (опционально сразу)
            'specialization_ids' => ['required', 'array'],
            'specialization_ids.*' => ['integer', 'min:1'],
        ];
    }
}
