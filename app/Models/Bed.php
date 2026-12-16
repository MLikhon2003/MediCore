<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bed extends Model
{
    use HasFactory;

    protected $fillable = [
        'ward_id',
        'bed_number',
        'status',
        'current_admission_id',
    ];

    protected function casts(): array
    {
        return [
            'current_admission_id' => 'integer',
        ];
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }

    public function currentAdmission(): BelongsTo
    {
        return $this->belongsTo(Admission::class, 'current_admission_id');
    }

    public function wardStays(): HasMany
    {
        return $this->hasMany(WardStay::class);
    }
}
