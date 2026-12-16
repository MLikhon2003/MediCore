<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_id',
        'received_by',
        'amount_bdt',
        'paid_currency_code',
        'paid_amount_foreign',
        'payment_method',
        'reference_no',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_bdt' => 'decimal:2',
            'paid_amount_foreign' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
