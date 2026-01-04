<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AppointmentStoreRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'patient_id' => ['nullable', 'integer', 'min:1'], // если null — попробуем взять "me" по user_id
            'timeslot_id' => ['required', 'integer', 'min:1'],

            'reason' => ['nullable', 'string', 'max:255'],
            'comment' => ['nullable', 'string'],
        ];
    }
}
