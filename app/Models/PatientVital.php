<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientVital extends Model
{
    use HasFactory;

    protected $fillable = [
        'appointment_id',
        'patient_id',
        'recorded_by',
        'bp_systolic',
        'bp_diastolic',
        'pulse_bpm',
        'temperature_c',
        'spo2_percent',
        'weight_kg',
        'triage_level',
        'red_flags_json',
    ];

    protected function casts(): array
    {
        return [
            'bp_systolic' => 'integer',
            'bp_diastolic' => 'integer',
            'pulse_bpm' => 'integer',
            'temperature_c' => 'decimal:1',
            'spo2_percent' => 'integer',
            'weight_kg' => 'decimal:2',
            'red_flags_json' => 'array',
        ];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
