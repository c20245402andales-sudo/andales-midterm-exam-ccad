<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicAuditLog extends Model
{
    protected $table = 'clinic_audit_logs';

    protected $fillable = [
        'user_id', 'action', 'auditable_type', 'auditable_id',
        'changes', 'ip_address', 'user_agent',
    ];

    protected function casts(): array
    {
        return ['changes' => 'array'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
