<?php

namespace App\Http\Requests;

use App\Models\Clinic;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClinicUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // авторизация через middleware role
    }

    public function rules(): array
    {
        $clinicParam = $this->route('clinic');
        $clinicId = $clinicParam instanceof Clinic ? (int) $clinicParam->getKey() : (int) $clinicParam;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                'alpha_dash',
                Rule::unique('clinics', 'slug')->ignore($clinicId),
            ],
            'timezone' => ['sometimes', 'nullable', 'string', 'max:64'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:64'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'address' => ['sometimes', 'nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
