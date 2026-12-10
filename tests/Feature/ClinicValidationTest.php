<?php

namespace Tests\Feature;

use App\Models\DentalAppointment;
use App\Models\Dentist;
use App\Models\Patient;
use App\Models\Procedure;
use App\Models\User;
use App\Services\ProcedureService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ClinicValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_appointment_update_rejects_an_unchanged_past_datetime(): void
    {
        [$appointment, $patient, $dentist, $procedure] = $this->createAppointment(
            now()->subDay()->startOfMinute()
        );

        $response = $this->putJson(
            "/dental-appointments/{$appointment->id}",
            $this->appointmentPayload($appointment->scheduled_datetime->toDateTimeString(), $patient, $dentist, $procedure)
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('scheduled_datetime');
    }

    public function test_appointment_update_preserves_existing_procedure_cost_snapshots(): void
    {
        [$appointment, $patient, $dentist, $procedure] = $this->createAppointment(
            now()->addDays(2)->startOfMinute()
        );

        $procedure->update(['procedure_cost' => '75.00']);
        $payload = $this->appointmentPayload(
            $appointment->scheduled_datetime->toDateTimeString(),
            $patient,
            $dentist,
            $procedure
        );
        $payload['procedures'][0]['unit_cost'] = 0;
        $payload['procedures'][] = [
            'procedure_id' => $procedure->id,
            'tooth_number' => 2,
            'unit_cost' => 0,
        ];

        $this->putJson("/dental-appointments/{$appointment->id}", $payload)
            ->assertRedirect(route('dental-appointments.index'));

        $this->assertDatabaseHas('dental_appointment_procedure', [
            'dental_appointment_id' => $appointment->id,
            'procedure_id' => $procedure->id,
            'tooth_number' => 1,
            'unit_cost' => '40.00',
        ]);
        $this->assertDatabaseHas('dental_appointment_procedure', [
            'dental_appointment_id' => $appointment->id,
            'procedure_id' => $procedure->id,
            'tooth_number' => 2,
            'unit_cost' => '75.00',
        ]);
    }

    public function test_dentist_cannot_be_scheduled_for_the_same_datetime_twice(): void
    {
        [, $patient, $dentist, $procedure] = $this->createAppointment(
            now()->addDays(2)->startOfMinute()
        );

        $this->postJson('/dental-appointments', $this->appointmentPayload(
            now()->addDays(2)->startOfMinute()->toDateTimeString(),
            $patient,
            $dentist,
            $procedure
        ))->assertUnprocessable()
            ->assertJsonValidationErrors('scheduled_datetime');
    }

    public function test_finished_appointment_does_not_block_dentist_from_being_booked_again(): void
    {
        [$appointment, $patient, $dentist, $procedure] = $this->createAppointment(
            now()->addDays(2)->startOfMinute()
        );

        $this->patchJson("/dental-appointments/{$appointment->id}/complete", [])
            ->assertRedirect(route('dental-appointments.index'));

        $this->postJson('/dental-appointments', $this->appointmentPayload(
            $appointment->scheduled_datetime->toDateTimeString(),
            $patient,
            $dentist,
            $procedure
        ))->assertRedirect(route('dental-appointments.index'));

        $this->assertDatabaseCount('dental_appointments', 2);
    }

    public function test_appointment_rejects_yesterday_and_accepts_today(): void
    {
        [, $patient, $dentist, $procedure] = $this->createAppointment(
            now()->addDays(2)->startOfMinute()
        );

        $this->postJson('/dental-appointments', $this->appointmentPayload(
            now()->subDay()->startOfMinute()->toDateTimeString(),
            $patient,
            $dentist,
            $procedure
        ))->assertUnprocessable()
            ->assertJsonValidationErrors('scheduled_datetime');

        $this->postJson('/dental-appointments', $this->appointmentPayload(
            now()->startOfDay()->toDateTimeString(),
            $patient,
            $dentist,
            $procedure
        ))->assertRedirect(route('dental-appointments.index'));
    }

    public function test_dentist_cannot_be_scheduled_for_an_overlapping_hour(): void
    {
        [, $patient, $dentist, $procedure] = $this->createAppointment(
            now()->addDays(2)->startOfHour()
        );

        $this->postJson('/dental-appointments', $this->appointmentPayload(
            now()->addDays(2)->startOfHour()->addMinutes(30)->toDateTimeString(),
            $patient,
            $dentist,
            $procedure
        ))->assertUnprocessable()
            ->assertJsonValidationErrors('scheduled_datetime');
    }

    public function test_back_to_back_appointments_are_allowed(): void
    {
        [, $patient, $dentist, $procedure] = $this->createAppointment(
            now()->addDays(2)->startOfHour()
        );

        $this->postJson('/dental-appointments', $this->appointmentPayload(
            now()->addDays(2)->startOfHour()->addHour()->toDateTimeString(),
            $patient,
            $dentist,
            $procedure
        ))->assertRedirect(route('dental-appointments.index'));
    }

    public function test_appointment_must_be_within_ten_years(): void
    {
        [, $patient, $dentist, $procedure] = $this->createAppointment(
            now()->addDays(2)->startOfMinute()
        );

        $withinLimit = now()->addYears(10)->startOfMinute()->toDateTimeString();
        $beyondLimit = now()->addYears(10)->addDay()->startOfMinute()->toDateTimeString();

        $this->postJson('/dental-appointments', $this->appointmentPayload(
            $withinLimit,
            $patient,
            $dentist,
            $procedure
        ))->assertRedirect(route('dental-appointments.index'));

        $this->postJson('/dental-appointments', $this->appointmentPayload(
            $beyondLimit,
            $patient,
            $dentist,
            $procedure
        ))->assertUnprocessable()
            ->assertJsonValidationErrors('scheduled_datetime');
    }

    public function test_create_and_edit_appointment_form_options_include_every_procedure(): void
    {
        Procedure::create([
            'procedure_name' => 'Dental Cleaning',
            'procedure_cost' => '1000.00',
        ]);
        Procedure::create([
            'procedure_name' => 'Tooth Extraction',
            'procedure_cost' => '1500.00',
        ]);

        $this->get('/dental-appointments/create')
            ->assertInertia(fn ($page) => $page
                ->has('procedures', 2)
                ->where('procedures.0.procedure_name', 'Dental Cleaning')
                ->where('procedures.1.procedure_name', 'Tooth Extraction'));

        [$appointment] = $this->createAppointment(now()->addDays(2)->startOfMinute());

        $this->get("/dental-appointments/{$appointment->id}/edit")
            ->assertInertia(fn ($page) => $page
                ->has('procedures', 3));
    }

    public function test_appointment_print_slip_includes_the_patient_dentist_and_scheduled_datetime(): void
    {
        [$appointment, $patient, $dentist] = $this->createAppointment(
            now()->addDays(2)->setTime(14, 30)->startOfMinute()
        );

        $response = $this->get("/dental-appointments/{$appointment->id}/print");

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('dental-appointments/print')
            ->where('appointment.patient_name', $patient->patient_name)
            ->where('appointment.dentist_name', $dentist->dentist_name)
            ->where('appointment.scheduled_datetime', $appointment->scheduled_datetime->toIso8601String()));
    }

    public function test_create_uses_database_prices_instead_of_submitted_unit_costs(): void
    {
        [, $patient, $dentist, $procedure] = $this->createAppointment(
            now()->addDays(2)->startOfMinute()
        );

        $procedure->update(['procedure_cost' => '1500.25']);
        $payload = $this->appointmentPayload(
            now()->addDays(3)->startOfMinute()->toDateTimeString(),
            $patient,
            $dentist,
            $procedure
        );
        $payload['procedures'][0]['unit_cost'] = 0.01;

        $this->postJson('/dental-appointments', $payload)
            ->assertRedirect(route('dental-appointments.index'));

        $this->assertDatabaseHas('dental_appointment_procedure', [
            'procedure_id' => $procedure->id,
            'tooth_number' => 1,
            'unit_cost' => '1500.25',
        ]);
    }

    public function test_appointment_index_calculates_total_from_saved_procedure_cost_snapshots(): void
    {
        [$appointment] = $this->createAppointment(
            now()->addDays(2)->startOfMinute()
        );

        $this->get('/dental-appointments')
            ->assertInertia(fn ($page) => $page
                ->where('appointments.data.0.id', $appointment->id)
                ->where('appointments.data.0.total_cost', 40));
    }

    public function test_appointment_update_rejects_a_changed_past_datetime(): void
    {
        [$appointment, $patient, $dentist, $procedure] = $this->createAppointment(
            now()->subDay()->startOfMinute()
        );

        $response = $this->putJson(
            "/dental-appointments/{$appointment->id}",
            $this->appointmentPayload(now()->subDays(2)->startOfMinute()->toDateTimeString(), $patient, $dentist, $procedure)
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('scheduled_datetime');
    }

    public function test_appointment_rejects_duplicate_procedure_and_tooth_combinations(): void
    {
        [, $patient, $dentist, $procedure] = $this->createAppointment(
            now()->addDays(2)->startOfMinute()
        );

        $payload = $this->appointmentPayload(now()->addDays(3)->startOfMinute()->toDateTimeString(), $patient, $dentist, $procedure);
        $payload['procedures'][] = $payload['procedures'][0];

        $this->postJson('/dental-appointments', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('procedures');
    }

    public function test_patient_store_and_update_reject_whitespace_only_fields(): void
    {
        $this->postJson('/patients', [
            'patient_code' => '   ',
            'patient_name' => "\t  ",
            'patient_contact' => '5551234',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['patient_code', 'patient_name']);

        $patient = Patient::create([
            'patient_code' => 'PAT-1',
            'patient_name' => 'Patient One',
            'patient_contact' => '5551234',
        ]);

        $this->putJson("/patients/{$patient->id}", [
            'patient_code' => 'PAT-1',
            'patient_name' => '   ',
            'patient_contact' => '   ',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['patient_name', 'patient_contact']);
    }

    public function test_dentist_store_and_update_reject_whitespace_only_fields(): void
    {
        $this->postJson('/dentists', [
            'dentist_name' => '   ',
            'dentist_license' => "\t",
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['dentist_name', 'dentist_license']);

        $dentist = Dentist::create([
            'dentist_name' => 'Dr. One',
            'dentist_license' => 'LIC-1',
        ]);

        $this->putJson("/dentists/{$dentist->id}", [
            'dentist_name' => '   ',
            'dentist_license' => 'LIC-1',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('dentist_name');
    }

    public function test_procedure_store_and_update_reject_whitespace_only_names(): void
    {
        $this->postJson('/procedures', [
            'procedure_name' => " \t ",
            'procedure_cost' => '20.00',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('procedure_name');

        $procedure = Procedure::create([
            'procedure_name' => 'Cleaning',
            'procedure_cost' => '20.00',
        ]);

        $this->putJson("/procedures/{$procedure->id}", [
            'procedure_name' => '   ',
            'procedure_cost' => '20.00',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('procedure_name');
    }

    public function test_procedure_cost_cannot_exceed_the_database_decimal_limit(): void
    {
        $this->postJson('/procedures', [
            'procedure_name' => 'Expensive procedure',
            'procedure_cost' => '100000000.00',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('procedure_cost');
    }

    public function test_guests_cannot_access_clinic_records(): void
    {
        auth()->logout();

        $this->get('/patients')->assertRedirect('/login');
        $this->post('/dental-appointments')->assertRedirect('/login');
    }

    public function test_patient_and_dentist_search_filters_records_server_side(): void
    {
        Patient::create([
            'patient_code' => 'FIND-1',
            'patient_name' => 'Searchable Patient',
            'patient_contact' => '5551001',
        ]);
        Patient::create([
            'patient_code' => 'OTHER-1',
            'patient_name' => 'Other Patient',
            'patient_contact' => '5551002',
        ]);
        Dentist::create([
            'dentist_name' => 'Dr. Searchable',
            'dentist_license' => 'FIND-LIC',
        ]);
        Dentist::create([
            'dentist_name' => 'Dr. Other',
            'dentist_license' => 'OTHER-LIC',
        ]);

        $this->get('/patients?search=FIND')
            ->assertInertia(fn ($page) => $page
                ->where('search', 'FIND')
                ->where('patients.total', 1)
                ->where('patients.data.0.patient_code', 'FIND-1'));

        $this->get('/dentists?search=FIND')
            ->assertInertia(fn ($page) => $page
                ->where('search', 'FIND')
                ->where('dentists.total', 1)
                ->where('dentists.data.0.dentist_license', 'FIND-LIC'));
    }

    public function test_procedure_uniqueness_uses_the_normalized_name_on_store_and_update(): void
    {
        Procedure::create([
            'procedure_name' => 'Routine cleaning',
            'procedure_cost' => '40.00',
        ]);
        $procedure = Procedure::create([
            'procedure_name' => 'Filling',
            'procedure_cost' => '60.00',
        ]);

        $this->postJson('/procedures', [
            'procedure_name' => '  <strong>Routine   cleaning</strong>  ',
            'procedure_cost' => '45.00',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('procedure_name');

        $this->putJson("/procedures/{$procedure->id}", [
            'procedure_name' => '<span>Routine cleaning</span>',
            'procedure_cost' => '65.00',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('procedure_name');
    }

    public function test_procedure_service_translates_database_unique_conflicts(): void
    {
        Procedure::create([
            'procedure_name' => 'Polishing',
            'procedure_cost' => '30.00',
        ]);

        try {
            app(ProcedureService::class)->create([
                'procedure_name' => '<b>Polishing</b>',
                'procedure_cost' => '30.00',
            ]);
            $this->fail('A duplicate normalized procedure should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('procedure_name', $exception->errors());
        }
    }

    public function test_dental_consultation_saves_without_tooth_number(): void
    {
        $patient = Patient::create(['patient_code' => 'CON-1', 'patient_name' => 'Consult Patient', 'patient_contact' => '5551001']);
        $dentist = Dentist::create(['dentist_name' => 'Dr. Consult', 'dentist_license' => 'LIC-CON-1']);
        $consultation = Procedure::create(['procedure_name' => 'Dental Consultation', 'procedure_cost' => '500.00']);

        $payload = [
            'patient_id' => $patient->id,
            'dentist_id' => $dentist->id,
            'scheduled_datetime' => now()->addDays(2)->startOfMinute()->toDateTimeString(),
            'payment_status' => 'paid',
            'procedures' => [[
                'procedure_id' => $consultation->id,
                'tooth_number' => null,
            ]],
        ];

        $this->postJson('/dental-appointments', $payload)
            ->assertRedirect(route('dental-appointments.index'));

        $this->assertDatabaseHas('dental_appointment_procedure', [
            'procedure_id' => $consultation->id,
            'tooth_number' => null,
            'unit_cost' => '500.00',
        ]);
    }

    public function test_dental_consultation_update_saves_without_tooth_number(): void
    {
        $patient = Patient::create(['patient_code' => 'CON-UPD-1', 'patient_name' => 'Consult Update Patient', 'patient_contact' => '5551004']);
        $dentist = Dentist::create(['dentist_name' => 'Dr. Consult Update', 'dentist_license' => 'LIC-CON-UPD-1']);
        $consultation = Procedure::create(['procedure_name' => 'Dental Consultation', 'procedure_cost' => '500.00']);

        $appointment = DentalAppointment::create([
            'patient_id' => $patient->id,
            'dentist_id' => $dentist->id,
            'scheduled_datetime' => now()->addDays(5)->startOfMinute()->toDateTimeString(),
            'payment_status' => 'unpaid',
        ]);

        $payload = [
            'patient_id' => $patient->id,
            'dentist_id' => $dentist->id,
            'scheduled_datetime' => now()->addDays(6)->startOfMinute()->toDateTimeString(),
            'payment_status' => 'paid',
            'procedures' => [[
                'procedure_id' => $consultation->id,
                'tooth_number' => null,
            ]],
        ];

        $this->putJson("/dental-appointments/{$appointment->id}", $payload)
            ->assertRedirect(route('dental-appointments.index'));

        $this->assertDatabaseHas('dental_appointment_procedure', [
            'dental_appointment_id' => $appointment->id,
            'procedure_id' => $consultation->id,
            'tooth_number' => null,
        ]);
    }

    public function test_tooth_extraction_requires_a_tooth_number(): void
    {
        $patient = Patient::create(['patient_code' => 'EXT-1', 'patient_name' => 'Extraction Patient', 'patient_contact' => '5551002']);
        $dentist = Dentist::create(['dentist_name' => 'Dr. Extraction', 'dentist_license' => 'LIC-EXT-1']);
        $extraction = Procedure::create(['procedure_name' => 'Tooth Extraction', 'procedure_cost' => '1500.00']);

        $payload = [
            'patient_id' => $patient->id,
            'dentist_id' => $dentist->id,
            'scheduled_datetime' => now()->addDays(3)->startOfMinute()->toDateTimeString(),
            'payment_status' => 'unpaid',
            'procedures' => [[
                'procedure_id' => $extraction->id,
                'tooth_number' => null,
            ]],
        ];

        $this->postJson('/dental-appointments', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('procedures.0.tooth_number');
    }

    public function test_multiple_tooth_specific_procedures_retain_their_tooth_numbers(): void
    {
        $patient = Patient::create(['patient_code' => 'MUL-1', 'patient_name' => 'Multiple Patient', 'patient_contact' => '5551003']);
        $dentist = Dentist::create(['dentist_name' => 'Dr. Multiple', 'dentist_license' => 'LIC-MUL-1']);
        $extraction = Procedure::create(['procedure_name' => 'Tooth Extraction', 'procedure_cost' => '1500.00']);
        $filling = Procedure::create(['procedure_name' => 'Tooth Filling', 'procedure_cost' => '800.00']);

        $payload = [
            'patient_id' => $patient->id,
            'dentist_id' => $dentist->id,
            'scheduled_datetime' => now()->addDays(4)->startOfMinute()->toDateTimeString(),
            'payment_status' => 'partial',
            'procedures' => [
                ['procedure_id' => $extraction->id, 'tooth_number' => 3],
                ['procedure_id' => $filling->id, 'tooth_number' => 14],
            ],
        ];

        $this->postJson('/dental-appointments', $payload)
            ->assertRedirect(route('dental-appointments.index'));

        $this->assertDatabaseHas('dental_appointment_procedure', ['procedure_id' => $extraction->id, 'tooth_number' => 3]);
        $this->assertDatabaseHas('dental_appointment_procedure', ['procedure_id' => $filling->id, 'tooth_number' => 14]);
    }

    public function test_cancellation_requires_a_reason_and_preserves_the_cancelled_appointment(): void
    {
        [$appointment] = $this->createAppointment(now()->addDays(7)->startOfMinute());

        $this->patchJson("/dental-appointments/{$appointment->id}/cancel", [
            'cancellation_reason' => '',
            'cancellation_comments' => '',
        ])->assertUnprocessable()->assertJsonValidationErrors('cancellation_reason');

        $this->patchJson("/dental-appointments/{$appointment->id}/cancel", [
            'cancellation_reason' => 'Other',
            'cancellation_comments' => 'The patient rescheduled due to work.',
        ])->assertRedirect(route('dental-appointments.index'));

        $appointment->refresh();
        $this->assertSame('cancelled', $appointment->status);
        $this->assertNotNull($appointment->cancelled_at);
    }

    public function test_appointment_completion_creates_one_clinical_record(): void
    {
        [$appointment] = $this->createAppointment(now()->addDays(8)->startOfMinute());

        $this->patchJson("/dental-appointments/{$appointment->id}/complete", [
            'diagnosis' => 'Routine dental assessment',
            'clinical_observations' => 'No acute complications',
            'treatment_notes' => 'Treatment performed as scheduled',
        ])->assertRedirect(route('dental-appointments.index'));

        $this->assertDatabaseHas('dental_clinical_records', [
            'dental_appointment_id' => $appointment->id,
            'diagnosis' => 'Routine dental assessment',
        ]);

        $this->patchJson("/dental-appointments/{$appointment->id}/complete", [])
            ->assertUnprocessable();
    }

    public function test_payment_status_can_be_updated_for_a_finished_past_appointment(): void
    {
        [$appointment] = $this->createAppointment(now()->subDay()->startOfMinute());
        $appointment->update(['status' => 'completed']);

        $this->patchJson("/dental-appointments/{$appointment->id}/payment-status", [
            'payment_status' => 'paid',
        ])->assertRedirect(route('dental-appointments.index'));

        $this->assertDatabaseHas('dental_appointments', [
            'id' => $appointment->id,
            'payment_status' => 'paid',
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('clinic_audit_logs', [
            'action' => 'appointment.payment_status_updated',
            'auditable_id' => $appointment->id,
        ]);
        $this->assertSame(1, $appointment->procedureEntries()->count());
    }

    public function test_payment_status_update_rejects_unknown_statuses(): void
    {
        [$appointment] = $this->createAppointment(now()->subDay()->startOfMinute());

        $this->patchJson("/dental-appointments/{$appointment->id}/payment-status", [
            'payment_status' => 'refunded',
        ])->assertUnprocessable()->assertJsonValidationErrors('payment_status');

        $this->assertSame('unpaid', $appointment->fresh()->payment_status);
    }

    public function test_cancelled_appointment_cannot_be_completed(): void
    {
        [$appointment] = $this->createAppointment(now()->addDays(9)->startOfMinute());

        $this->patchJson("/dental-appointments/{$appointment->id}/cancel", [
            'cancellation_reason' => 'Patient Unavailable',
            'cancellation_comments' => null,
        ])->assertRedirect(route('dental-appointments.index'));

        $this->patchJson("/dental-appointments/{$appointment->id}/complete", [])
            ->assertUnprocessable();
    }

    private function createAppointment(Carbon $scheduledDatetime): array
    {
        $patient = Patient::create([
            'patient_code' => 'PAT-1',
            'patient_name' => 'Patient One',
            'patient_contact' => '5551234',
        ]);
        $dentist = Dentist::create([
            'dentist_name' => 'Dr. One',
            'dentist_license' => 'LIC-1',
        ]);
        $procedure = Procedure::create([
            'procedure_name' => 'Cleaning',
            'procedure_cost' => '40.00',
        ]);
        $appointment = DentalAppointment::create([
            'patient_id' => $patient->id,
            'dentist_id' => $dentist->id,
            'scheduled_datetime' => $scheduledDatetime,
            'payment_status' => 'unpaid',
        ]);
        $appointment->procedureEntries()->create([
            'procedure_id' => $procedure->id,
            'tooth_number' => 1,
            'unit_cost' => $procedure->procedure_cost,
        ]);

        return [$appointment, $patient, $dentist, $procedure];
    }

    private function appointmentPayload(
        string $scheduledDatetime,
        Patient $patient,
        Dentist $dentist,
        Procedure $procedure
    ): array {
        return [
            'patient_id' => $patient->id,
            'dentist_id' => $dentist->id,
            'scheduled_datetime' => $scheduledDatetime,
            'payment_status' => 'paid',
            'procedures' => [[
                'procedure_id' => $procedure->id,
                'tooth_number' => 1,
            ]],
        ];
    }
}
