<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Patient extends Model
{
    protected $fillable = [
        'patient_code',
        'patient_name',
        'patient_contact',
    ];

    public function appointments(): HasMany
    {
        return $this->hasMany(DentalAppointment::class);
    }

    public function clinicalRecords(): HasMany
    {
        return $this->hasMany(DentalClinicalRecord::class);
    }

    public function treatmentPlans(): HasMany
    {
        return $this->hasMany(DentalTreatmentPlan::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(DentalPayment::class);
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(DentalPrescription::class);
    }
}