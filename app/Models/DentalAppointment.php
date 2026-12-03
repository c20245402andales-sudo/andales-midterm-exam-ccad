<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class DentalAppointment extends Model
{
    protected $fillable = [
        'patient_id',
        'dentist_id',
        'scheduled_datetime',
        'payment_status',
        'appointment_code',
        'status',
        'cancelled_at',
        'cancellation_reason',
        'cancellation_comments',
        'cancelled_by',
        'completed_at',
        'completed_by',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_datetime' => 'datetime',
            'cancelled_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function dentist(): BelongsTo
    {
        return $this->belongsTo(Dentist::class);
    }

    public function procedureEntries(): HasMany
    {
        return $this->hasMany(DentalAppointmentProcedure::class);
    }

    public function procedures(): BelongsToMany
    {
        return $this->belongsToMany(
            Procedure::class,
            'dental_appointment_procedure'
        )->withPivot('tooth_number', 'unit_cost')
         ->withTimestamps();
    }

    public function clinicalRecord(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(DentalClinicalRecord::class);
    }

    public function treatmentPlans(): HasMany
    {
        return $this->hasMany(DentalTreatmentPlan::class, 'source_appointment_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(DentalPayment::class);
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(DentalPrescription::class);
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }
}
