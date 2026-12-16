<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WardStay extends Model
{
    use HasFactory;

    protected $fillable = [
        'admission_id',
        'ward_id',
        'bed_id',
        'started_at',
        'ended_at',
        'daily_rate_bdt_snapshot',
        'billed_days',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'daily_rate_bdt_snapshot' => 'decimal:2',
            'billed_days' => 'integer',
        ];
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }

    public function bed(): BelongsTo
    {
        return $this->belongsTo(Bed::class);
    }
}
