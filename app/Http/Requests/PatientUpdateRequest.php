<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PatientUpdateRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'user_id' => ['sometimes', 'nullable', 'integer', 'min:1'],

            'first_name' => ['sometimes', 'required', 'string', 'max:255'],
            'last_name'  => ['sometimes', 'required', 'string', 'max:255'],
            'middle_name'=> ['sometimes', 'nullable', 'string', 'max:255'],

            'birth_date' => ['sometimes', 'nullable', 'date'],
            'gender'     => ['sometimes', 'nullable', 'string', 'max:32'],

            'phone' => ['sometimes', 'nullable', 'string', 'max:64'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],

            'snils' => ['sometimes', 'nullable', 'string', 'max:64'],
            'document_type' => ['sometimes', 'nullable', 'string', 'max:64'],
            'document_number' => ['sometimes', 'nullable', 'string', 'max:128'],

            'comment' => ['sometimes', 'nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],

            // pivot
            'card_number' => ['sometimes', 'nullable', 'string', 'max:64'],
            'clinic_is_active' => ['sometimes', 'boolean'],
            'clinic_comment' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
