<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appointment extends Model
{
    public const STATUS_CREATED   = 'created';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'clinic_id',
        'patient_id',
        'doctor_id',
        'timeslot_id',
        'status',
        'reason',
        'comment',
        'created_by_user_id',
        'cancelled_by_user_id',
        'cancelled_reason',
        'cancelled_at',
    ];

    protected $casts = [
        'created_by_user_id'   => 'integer',
        'cancelled_by_user_id' => 'integer',
        'cancelled_at'         => 'datetime',
    ];

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function timeslot(): BelongsTo
    {
        return $this->belongsTo(Timeslot::class);
    }
}
