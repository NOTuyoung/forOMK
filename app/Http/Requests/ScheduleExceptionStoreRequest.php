<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ScheduleExceptionStoreRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'doctor_id' => ['required', 'integer', 'min:1'],
            'date' => ['required', 'date'],

            'is_day_off' => ['nullable', 'boolean'],

            // если is_day_off=true, окна можно не задавать
            'timezone' => ['nullable', 'string', 'max:64'],
            'work_start_time' => ['nullable', 'date_format:H:i'],
            'work_end_time' => ['nullable', 'date_format:H:i'],
            'slot_duration_minutes' => ['nullable', 'integer', 'min:5', 'max:240'],

            'comment' => ['nullable', 'string'],
        ];
    }
}
