<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Patient extends Model
{
    protected $fillable = [
        'user_id',
        'first_name',
        'last_name',
        'middle_name',
        'birth_date',
        'gender',
        'phone',
        'email',
        'snils',
        'document_type',
        'document_number',
        'comment',
        'is_active',
    ];

    protected $casts = [
        'user_id'    => 'integer',
        'birth_date' => 'date',
        'is_active'  => 'boolean',
    ];

    public function clinics(): BelongsToMany
    {
        return $this->belongsToMany(Clinic::class, 'clinic_patients')
            ->withPivot(['card_number', 'comment', 'is_active'])
            ->withTimestamps();
    }

    public function clinicPatients(): HasMany
    {
        return $this->hasMany(ClinicPatient::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
