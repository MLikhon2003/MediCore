<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Appointment extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'doctor_id',
        'doctor_shift_id',
        'shift_counter_id',
        'appointment_date',
        'serial_number',
        'queue_order',
        'booking_source',
        'status',
        'reason_for_visit',
        'checked_in_at',
        'completed_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'appointment_date' => 'date',
            'serial_number' => 'integer',
            'queue_order' => 'integer',
            'checked_in_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function doctorShift(): BelongsTo
    {
        return $this->belongsTo(DoctorShift::class);
    }

    public function shiftCounter(): BelongsTo
    {
        return $this->belongsTo(DoctorShiftCounter::class, 'shift_counter_id');
    }

    public function vital(): HasOne
    {
        return $this->hasOne(PatientVital::class);
    }

    public function consultation(): HasOne
    {
        return $this->hasOne(Consultation::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function formattedSerial(): string
    {
        return '#'.str_pad((string) $this->serial_number, 2, '0', STR_PAD_LEFT);
    }
}
