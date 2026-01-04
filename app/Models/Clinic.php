<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Clinic extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'is_active',
        'timezone',
        'phone',
        'email',
        'address',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function userRoles(): HasMany
    {
        return $this->hasMany(ClinicUserRole::class);
    }

    public function clinicDoctors(): HasMany
    {
        return $this->hasMany(ClinicDoctor::class);
    }

    public function clinicPatients(): HasMany
    {
        return $this->hasMany(ClinicPatient::class);
    }

    public function scheduleRules(): HasMany
    {
        return $this->hasMany(ScheduleRule::class);
    }

    public function scheduleExceptions(): HasMany
    {
        return $this->hasMany(ScheduleException::class);
    }

    public function timeslots(): HasMany
    {
        return $this->hasMany(Timeslot::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
