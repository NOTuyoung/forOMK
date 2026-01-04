<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MyAppointmentsRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'status' => ['nullable', 'string', 'max:32'],
        ];
    }
}
