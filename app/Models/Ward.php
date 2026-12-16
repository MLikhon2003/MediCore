<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ward extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'ward_type',
        'daily_rate_bdt',
        'floor_label',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'daily_rate_bdt' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function beds(): HasMany
    {
        return $this->hasMany(Bed::class);
    }

    public function wardStays(): HasMany
    {
        return $this->hasMany(WardStay::class);
    }
}
