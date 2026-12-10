<?php

use App\Http\Controllers\DentalAppointmentController;
use App\Http\Controllers\DentistController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\ProcedureController;
use App\Models\DentalAppointment;
use App\Models\Dentist;
use App\Models\Patient;
use App\Models\Procedure;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::resource('patients', PatientController::class);
    Route::resource('dentists', DentistController::class);
    Route::resource('procedures', ProcedureController::class);
    Route::resource('dental-appointments', DentalAppointmentController::class);
    Route::get('/dental-appointments/{dentalAppointment}/print', [DentalAppointmentController::class, 'printSlip'])
        ->name('dental-appointments.print');
    Route::patch('/dental-appointments/{dentalAppointment}/cancel', [DentalAppointmentController::class, 'cancel'])
        ->name('dental-appointments.cancel');
    Route::patch('/dental-appointments/{dentalAppointment}/complete', [DentalAppointmentController::class, 'complete'])
        ->name('dental-appointments.complete');
    Route::patch('/dental-appointments/{dentalAppointment}/payment-status', [DentalAppointmentController::class, 'updatePaymentStatus'])
        ->name('dental-appointments.payment-status');

    Route::get('/dashboard', function () {

        return Inertia::render('dashboard', [

            // Dashboard Statistics
            'statistics' => [
                'patients' => Patient::count(),
                'dentists' => Dentist::count(),
                'procedures' => Procedure::count(),
                'appointments' => DentalAppointment::count(),
            ],

            // Recent Appointments
            'recentAppointments' => DentalAppointment::with([
                'patient',
                'dentist',
                'procedureEntries.procedure',
            ])
                ->orderByDesc('scheduled_datetime')
                ->limit(5)
                ->get()
                ->map(fn ($appointment) => [
                    'id' => $appointment->id,

                    'patient' => $appointment->patient?->patient_name ?? 'Unknown',

                    'dentist' => $appointment->dentist?->dentist_name ?? 'Unknown',

                    'scheduled_datetime' => $appointment->scheduled_datetime?->format('M d, Y h:i A'),

                    'payment_status' => $appointment->payment_status,

                    'procedures' => $appointment->procedureEntries
                        ->map(fn ($entry) => $entry->procedure?->procedure_name)
                        ->filter()
                        ->values(),
                ]),
        ]);

    })->name('dashboard');

});

require __DIR__.'/settings.php';

require __DIR__.'/auth.php';
