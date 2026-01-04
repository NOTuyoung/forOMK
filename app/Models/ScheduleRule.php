<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleRule extends Model
{
    protected $fillable = [
        'clinic_id',
        'doctor_id',
        'weekday',
        'timezone',
        'work_start_time',
        'work_end_time',
        'slot_duration_minutes',
        'is_active',
    ];

    protected $casts = [
        'weekday'               => 'integer',
        'slot_duration_minutes' => 'integer',
        'is_active'             => 'boolean',
    ];

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }
}
