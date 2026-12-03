<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DentalClinicalRecord extends Model
{
    protected $fillable = [
        'dental_appointment_id', 'patient_id', 'dentist_id', 'diagnosis',
        'clinical_observations', 'treatment_notes', 'prescribed_medication',
        'recommendations', 'follow_up_instructions', 'completed_at', 'created_by',
    ];

    protected function casts(): array
    {
        return ['completed_at' => 'datetime'];
    }

    public function appointment(): BelongsTo { return $this->belongsTo(DentalAppointment::class, 'dental_appointment_id'); }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function dentist(): BelongsTo { return $this->belongsTo(Dentist::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
