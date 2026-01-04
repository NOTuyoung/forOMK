<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ScheduleExceptionUpdateRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'date' => ['sometimes', 'required', 'date'],
            'is_day_off' => ['sometimes', 'boolean'],

            'timezone' => ['sometimes', 'nullable', 'string', 'max:64'],
            'work_start_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'work_end_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'slot_duration_minutes' => ['sometimes', 'nullable', 'integer', 'min:5', 'max:240'],

            'comment' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
