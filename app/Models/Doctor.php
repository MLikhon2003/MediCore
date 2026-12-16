<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Doctor extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'department_id',
        'qualification',
        'specialization',
        'registration_no',
        'consultation_fee_bdt',
        'bio',
        'avatar_path',
        'is_available',
    ];

    protected function casts(): array
    {
        return [
            'consultation_fee_bdt' => 'decimal:2',
            'is_available' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(DoctorShift::class);
    }

    public function shiftCounters(): HasMany
    {
        return $this->hasMany(DoctorShiftCounter::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class);
    }

    public function admissions(): HasMany
    {
        return $this->hasMany(Admission::class, 'admitting_doctor_id');
    }
}
