<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Admission extends Model
{
    use HasFactory;

    protected $fillable = [
        'admission_code',
        'patient_id',
        'admitting_doctor_id',
        'linked_appointment_id',
        'current_bed_id',
        'admitted_at',
        'discharged_at',
        'status',
        'admission_reason',
        'discharge_summary',
    ];

    protected function casts(): array
    {
        return [
            'admitted_at' => 'datetime',
            'discharged_at' => 'datetime',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function admittingDoctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'admitting_doctor_id');
    }

    public function linkedAppointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'linked_appointment_id');
    }

    public function currentBed(): BelongsTo
    {
        return $this->belongsTo(Bed::class, 'current_bed_id');
    }

    public function wardStays(): HasMany
    {
        return $this->hasMany(WardStay::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }
}
