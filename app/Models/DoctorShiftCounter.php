<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DoctorShiftCounter extends Model
{
    use HasFactory;

    protected $fillable = [
        'doctor_id',
        'doctor_shift_id',
        'shift_date',
        'patient_limit',
        'last_issued_serial',
        'active_bookings_count',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'shift_date' => 'date',
            'patient_limit' => 'integer',
            'last_issued_serial' => 'integer',
            'active_bookings_count' => 'integer',
        ];
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function doctorShift(): BelongsTo
    {
        return $this->belongsTo(DoctorShift::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'shift_counter_id');
    }
}
