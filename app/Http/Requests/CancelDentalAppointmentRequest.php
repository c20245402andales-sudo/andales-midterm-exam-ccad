<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelDentalAppointmentRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'cancellation_reason' => ['required', 'string', 'in:Patient Requested Cancellation,Patient Unavailable,Patient Unable to Attend,Dentist Unavailable,Emergency,Scheduling Conflict,Duplicate Appointment,Other'],
            'cancellation_comments' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if (($this->input('cancellation_reason') === 'Other') && blank($this->input('cancellation_comments'))) {
                $validator->errors()->add('cancellation_comments', 'Please explain why this appointment was cancelled.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'cancellation_reason.required' => 'Please select a cancellation reason.',
            'cancellation_reason.in' => 'Please select a valid cancellation reason.',
            'cancellation_comments.max' => 'Cancellation comments cannot exceed 500 characters.',
        ];
    }
}
