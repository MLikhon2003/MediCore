<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'symbol',
        'name',
        'rate_from_bdt',
        'is_primary',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'rate_from_bdt' => 'decimal:6',
            'is_primary' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
