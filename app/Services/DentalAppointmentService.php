<?php

namespace App\Services;

use App\Models\DentalAppointment;
use App\Models\Dentist;
use App\Models\Procedure;
use App\Models\DentalClinicalRecord;
use App\Models\ClinicAuditLog;
use App\Support\ProcedureToothRequirement;
use App\Support\UniqueConstraintValidation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DentalAppointmentService
{
    /**
     * Create a new dental appointment.
     */
    public function create(array $data): DentalAppointment
    {
        return UniqueConstraintValidation::run(
            fn () => DB::transaction(function () use ($data) {
                $this->checkDentistSchedule(
                    $data['dentist_id'],
                    $data['scheduled_datetime']
                );

                $appointment = DentalAppointment::create([
                    'patient_id' => $data['patient_id'],
                    'dentist_id' => $data['dentist_id'],
                    'scheduled_datetime' => $data['scheduled_datetime'],
                    'payment_status' => $data['payment_status'] ?? 'unpaid',
                    'status' => 'scheduled',
                ]);

                $appointment->update([
                    'appointment_code' => 'ADC-'.str_pad((string) $appointment->id, 6, '0', STR_PAD_LEFT),
                ]);

                $this->syncProcedures(
                    $appointment,
                    $data['procedures']
                );

                return $appointment->load([
                    'patient',
                    'dentist',
                    'procedureEntries.procedure',
                ]);
            }),
            'procedures',
            'A procedure and tooth combination is already assigned to this appointment.'
        );
    }

    /**
     * Update an existing dental appointment.
     */
    public function update(
        DentalAppointment $appointment,
        array $data
    ): DentalAppointment {
        return UniqueConstraintValidation::run(
            fn () => DB::transaction(function () use ($appointment, $data) {
                $this->checkDentistSchedule(
                    $data['dentist_id'],
                    $data['scheduled_datetime'],
                    $appointment->id
                );

                $appointment->update([
                    'patient_id' => $data['patient_id'],
                    'dentist_id' => $data['dentist_id'],
                    'scheduled_datetime' => $data['scheduled_datetime'],
                    'payment_status' => $data['payment_status'],
                ]);

                $this->syncProcedures(
                    $appointment,
                    $data['procedures']
                );

                return $appointment->load([
                    'patient',
                    'dentist',
                    'procedureEntries.procedure',
                ]);
            }),
            'procedures',
            'A procedure and tooth combination is already assigned to this appointment.'
        );
    }

    public function updatePaymentStatus(DentalAppointment $appointment, string $paymentStatus): DentalAppointment
    {
        return DB::transaction(function () use ($appointment, $paymentStatus): DentalAppointment {
            $previousStatus = $appointment->payment_status;
            $appointment->update(['payment_status' => $paymentStatus]);

            if ($previousStatus !== $paymentStatus) {
                $this->audit('appointment.payment_status_updated', $appointment, [
                    'from' => $previousStatus,
                    'to' => $paymentStatus,
                ]);
            }

            return $appointment->fresh();
        });
    }

    /**
     * Delete an existing dental appointment.
     */
    public function delete(DentalAppointment $appointment): void
    {
        DB::transaction(function () use ($appointment) {

            $appointment->procedureEntries()->delete();

            $appointment->delete();
        });
    }

    /**
     * Check whether the dentist already has an appointment
     * at the requested date and time.
     */
    private function checkDentistSchedule(
        int $dentistId,
        string $scheduledDatetime,
        ?int $ignoreId = null
    ): void {
        Dentist::query()
            ->whereKey($dentistId)
            ->lockForUpdate()
            ->firstOrFail();

        $appointmentStart = Carbon::parse($scheduledDatetime, config('app.timezone'));
        $appointmentEnd = $appointmentStart->copy()->addHour();

        $query = DentalAppointment::query()
            ->where('dentist_id', $dentistId)
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->whereBetween('scheduled_datetime', [
                $appointmentStart->copy()->subHour(),
                $appointmentEnd,
            ]);

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        $conflict = $query
            ->get(['id', 'scheduled_datetime'])
            ->contains(function (DentalAppointment $existing) use ($appointmentStart, $appointmentEnd): bool {
                $existingStart = $existing->scheduled_datetime;
                $existingEnd = $existingStart->copy()->addHour();

                return $existingStart->lt($appointmentEnd)
                    && $appointmentStart->lt($existingEnd);
            });

        if ($conflict) {
            throw ValidationException::withMessages([
                'scheduled_datetime' => 'This dentist already has an overlapping appointment at that time.',
            ]);
        }
    }

    /**
     * Synchronize the procedures associated with an appointment.
     */
    private function syncProcedures(
        DentalAppointment $appointment,
        array $procedures
    ): void {
        $existingCosts = $appointment->procedureEntries()
            ->get()
            ->keyBy(fn ($entry) => $entry->procedure_id.':'.($entry->tooth_number ?? 'none'));

        $appointment->procedureEntries()->delete();

        $procedureIds = array_values(array_unique(
            array_column($procedures, 'procedure_id')
        ));

        $procedureRecords = Procedure::query()
            ->whereKey($procedureIds)
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($procedures as $item) {
            $procedure = $procedureRecords->get($item['procedure_id']);

            if (! $procedure) {
                throw ValidationException::withMessages([
                    'procedures' => 'A selected procedure does not exist.',
                ]);
            }
            $combination = $procedure->id.':'.($item['tooth_number'] ?? 'none');

            $toothNumber = ProcedureToothRequirement::isConsultation($procedure)
                ? null
                : $item['tooth_number'];

            $appointment->procedureEntries()->create([
                'procedure_id' => $procedure->id,
                'tooth_number' => $toothNumber,
                'unit_cost' => $existingCosts->get($combination)?->unit_cost
                    ?? $procedure->procedure_cost,
            ]);
        }
    }

    /**
     * Cancel an existing dental appointment.
     */
    public function cancel(DentalAppointment $appointment, array $data): DentalAppointment
    {
        if (in_array($appointment->status, ['cancelled', 'completed'], true)) {
            throw ValidationException::withMessages([
                'appointment' => $appointment->status === 'completed'
                    ? 'Completed appointments cannot be cancelled.'
                    : 'This appointment is already cancelled.',
            ]);
        }

        return DB::transaction(function () use ($appointment, $data): DentalAppointment {
            $appointment->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancellation_reason' => $data['cancellation_reason'],
                'cancellation_comments' => $data['cancellation_comments'] ?? null,
                'cancelled_by' => auth()->id(),
            ]);

            $this->audit('appointment.cancelled', $appointment, [
                'reason' => $data['cancellation_reason'],
                'comments' => $data['cancellation_comments'] ?? null,
            ]);

            return $appointment->fresh();
        });
    }

    /**
     * Complete an existing dental appointment.
     */
    public function complete(DentalAppointment $appointment, array $data): DentalAppointment
    {
        if ($appointment->status === 'cancelled') {
            throw ValidationException::withMessages(['appointment' => 'Cancelled appointments cannot be completed.']);
        }

        if ($appointment->status === 'completed' || $appointment->clinicalRecord()->exists()) {
            throw ValidationException::withMessages(['appointment' => 'This appointment is already completed.']);
        }

        return DB::transaction(function () use ($appointment, $data): DentalAppointment {
            $completedAt = now();

            DentalClinicalRecord::create([
                'dental_appointment_id' => $appointment->id,
                'patient_id' => $appointment->patient_id,
                'dentist_id' => $appointment->dentist_id,
                'diagnosis' => $data['diagnosis'] ?? null,
                'clinical_observations' => $data['clinical_observations'] ?? null,
                'treatment_notes' => $data['treatment_notes'] ?? null,
                'prescribed_medication' => $data['prescribed_medication'] ?? null,
                'recommendations' => $data['recommendations'] ?? null,
                'follow_up_instructions' => $data['follow_up_instructions'] ?? null,
                'completed_at' => $completedAt,
                'created_by' => auth()->id(),
            ]);

            $appointment->update([
                'status' => 'completed',
                'completed_at' => $completedAt,
                'completed_by' => auth()->id(),
            ]);

            $this->audit('appointment.completed', $appointment, ['completed_at' => $completedAt->toISOString()]);

            return $appointment->fresh(['clinicalRecord']);
        });
    }

    /**
     * Audit changes to an appointment.
     */
    private function audit(string $action, DentalAppointment $appointment, array $changes): void
    {
        ClinicAuditLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'auditable_type' => DentalAppointment::class,
            'auditable_id' => $appointment->id,
            'changes' => $changes,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
