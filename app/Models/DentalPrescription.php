<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DentalPrescription extends Model
{
    protected $table = 'dental_prescriptions';

    protected $fillable = [
        'dental_appointment_id', 'patient_id', 'dentist_id', 'medication_name',
        'dosage', 'frequency', 'duration', 'instructions', 'prescribed_at', 'prescribed_by',
    ];

    protected function casts(): array
    {
        return ['prescribed_at' => 'datetime'];
    }

    public function appointment(): BelongsTo { return $this->belongsTo(DentalAppointment::class, 'dental_appointment_id'); }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function dentist(): BelongsTo { return $this->belongsTo(Dentist::class); }
    public function prescriber(): BelongsTo { return $this->belongsTo(User::class, 'prescribed_by'); }
}
