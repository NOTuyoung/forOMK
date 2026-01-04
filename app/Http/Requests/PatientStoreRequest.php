<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PatientStoreRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'user_id' => ['nullable', 'integer', 'min:1'],

            'first_name' => ['required', 'string', 'max:255'],
            'last_name'  => ['required', 'string', 'max:255'],
            'middle_name'=> ['required', 'string', 'max:255'],

            'birth_date' => ['required', 'date'],
            'gender'     => ['required', 'string', 'max:32'],

            'phone' => ['required', 'string', 'max:64'],
            'email' => ['required', 'email', 'max:255'],

            'snils' => ['required', 'string', 'max:64'],
            'document_type' => ['nullable', 'string', 'max:64'],
            'document_number' => ['nullable', 'string', 'max:128'],

            'comment' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],

            // clinic pivot
            'card_number' => ['nullable', 'string', 'max:64'],
            'clinic_is_active' => ['nullable', 'boolean'],
            'clinic_comment' => ['nullable', 'string'],
        ];
    }
}
