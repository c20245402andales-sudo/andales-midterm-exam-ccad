<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DentalPayment extends Model
{
    protected $table = 'dental_payments';

    protected $fillable = [
        'dental_appointment_id', 'patient_id', 'amount', 'payment_method',
        'reference_number', 'paid_at', 'notes', 'recorded_by',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_at' => 'datetime'];
    }

    public function appointment(): BelongsTo { return $this->belongsTo(DentalAppointment::class, 'dental_appointment_id'); }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function recorder(): BelongsTo { return $this->belongsTo(User::class, 'recorded_by'); }
}
