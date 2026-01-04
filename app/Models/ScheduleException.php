<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleException extends Model
{
    protected $fillable = [
        'clinic_id',
        'doctor_id',
        'date',
        'is_day_off',
        'timezone',
        'work_start_time',
        'work_end_time',
        'slot_duration_minutes',
        'comment',
    ];

    protected $casts = [
        'date'                  => 'date',
        'is_day_off'            => 'boolean',
        'slot_duration_minutes' => 'integer',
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
