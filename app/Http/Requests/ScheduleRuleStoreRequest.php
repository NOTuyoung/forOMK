<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ScheduleRuleStoreRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'doctor_id' => ['required', 'integer', 'min:1'],
            'weekday' => ['required', 'integer', 'min:0', 'max:6'], // фиксируем 0..6
            'timezone' => ['nullable', 'string', 'max:64'],
            'work_start_time' => ['required', 'date_format:H:i'],
            'work_end_time' => ['required', 'date_format:H:i'],
            'slot_duration_minutes' => ['nullable', 'integer', 'min:5', 'max:240'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
