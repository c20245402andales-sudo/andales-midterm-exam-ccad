<?php

namespace App\Http\Requests;

use App\Rules\UniqueProcedureToothCombinations;
use App\Support\AppointmentDateRestriction;
use App\Models\Procedure;
use App\Support\ProcedureToothRequirement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;

class UpdateDentalAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'patient_id' => [
                'required',
                'integer',
                'exists:patients,id',
            ],
            'dentist_id' => [
                'required',
                'integer',
                'exists:dentists,id',
            ],
            'scheduled_datetime' => [
                'required',
                'date',
                'after_or_equal:today',
                'before_or_equal:'.AppointmentDateRestriction::maximumDateTime(),
            ],
            'payment_status' => [
                'required',
                'in:unpaid,paid,partial',
            ],
            'procedures' => [
                'required',
                'array',
                'min:1',
                new UniqueProcedureToothCombinations,
            ],
            'procedures.*.procedure_id' => [
                'required',
                'integer',
                'exists:procedures,id',
            ],
            'procedures.*.tooth_number' => [
                'nullable',
                'integer',
                'between:1,32',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'patient_id.required' => 'Please select a patient.',
            'patient_id.exists' => 'The selected patient does not exist.',
            'dentist_id.required' => 'Please select a dentist.',
            'dentist_id.exists' => 'The selected dentist does not exist.',
            'scheduled_datetime.required' => 'Please provide an appointment date and time.',
            'scheduled_datetime.date' => 'Please enter a valid appointment date and time.',
            'scheduled_datetime.after_or_equal' => 'The appointment date cannot be in the past.',
            'scheduled_datetime.before_or_equal' => 'The appointment date cannot be more than 10 years from today.',
            'payment_status.required' => 'Please select a payment status.',
            'payment_status.in' => 'Choose unpaid, paid, or partial.',
            'procedures.required' => 'Please add at least one procedure.',
            'procedures.array' => 'The procedures must be submitted as a list.',
            'procedures.min' => 'An appointment must have at least one procedure.',
            'procedures.*.procedure_id.required' => 'Please select a procedure.',
            'procedures.*.procedure_id.exists' => 'A selected procedure does not exist.',
            'procedures.*.tooth_number.required' => 'Please enter the tooth number.',
            'procedures.*.tooth_number.between' => 'Tooth number must be between 1 and 32.',
        ];
    }

    public function prepareForValidation(): void
    {
        $procedures = $this->input('procedures', []);

        if (! is_array($procedures)) {
            return;
        }

        foreach ($procedures as $index => $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $procedure = Procedure::find($entry['procedure_id'] ?? null);

            if ($procedure && ProcedureToothRequirement::isConsultation($procedure)) {
                $procedures[$index]['tooth_number'] = null;
            }
        }

        $this->merge(['procedures' => $procedures]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            foreach ($this->input('procedures', []) as $index => $entry) {
                if (! is_array($entry)) {
                    continue;
                }

                $procedure = Procedure::find($entry['procedure_id'] ?? null);

                if (! $procedure || ! ProcedureToothRequirement::requiresTooth($procedure)) {
                    continue;
                }

                $toothNumber = filter_var($entry['tooth_number'] ?? null, FILTER_VALIDATE_INT);

                if ($toothNumber === false) {
                    $validator->errors()->add("procedures.{$index}.tooth_number", 'Please enter the tooth number for this procedure.');
                } elseif ($toothNumber < 1 || $toothNumber > 32) {
                    $validator->errors()->add("procedures.{$index}.tooth_number", 'Tooth number must be between 1 and 32.');
                }
            }
        });
    }
}
