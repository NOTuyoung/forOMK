<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ScheduleRuleUpdateRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'weekday' => ['sometimes', 'required', 'integer', 'min:0', 'max:6'],
            'timezone' => ['sometimes', 'nullable', 'string', 'max:64'],
            'work_start_time' => ['sometimes', 'required', 'date_format:H:i'],
            'work_end_time' => ['sometimes', 'required', 'date_format:H:i'],
            'slot_duration_minutes' => ['sometimes', 'nullable', 'integer', 'min:5', 'max:240'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
