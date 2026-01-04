<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TimeslotGenerateRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'doctor_id' => ['required', 'integer', 'min:1'],
            'from' => ['required', 'date'], // YYYY-MM-DD
            'to' => ['required', 'date'],   // YYYY-MM-DD (включительно)
            'force' => ['nullable', 'boolean'], // если true — перегенерируем free slots на диапазон
        ];
    }
}
