<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CompleteDentalAppointmentRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'diagnosis' => ['nullable', 'string', 'max:5000'],
            'clinical_observations' => ['nullable', 'string', 'max:5000'],
            'treatment_notes' => ['nullable', 'string', 'max:5000'],
            'prescribed_medication' => ['nullable', 'string', 'max:2000'],
            'recommendations' => ['nullable', 'string', 'max:5000'],
            'follow_up_instructions' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
