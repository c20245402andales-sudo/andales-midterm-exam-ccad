<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DentalTreatmentPlan extends Model
{
    protected $table = 'dental_treatment_plans';

    protected $fillable = [
        'patient_id', 'dentist_id', 'source_appointment_id', 'procedure_id',
        'tooth_number', 'estimated_cost', 'treatment_notes', 'status',
        'approved_at', 'scheduled_at', 'completed_at', 'declined_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'estimated_cost' => 'decimal:2',
            'tooth_number' => 'integer',
            'approved_at' => 'datetime', 'scheduled_at' => 'datetime',
            'completed_at' => 'datetime', 'declined_at' => 'datetime',
        ];
    }

    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function dentist(): BelongsTo { return $this->belongsTo(Dentist::class); }
    public function sourceAppointment(): BelongsTo { return $this->belongsTo(DentalAppointment::class, 'source_appointment_id'); }
    public function procedure(): BelongsTo { return $this->belongsTo(Procedure::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
