<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'patient_id',
        'appointment_id',
        'admission_id',
        'created_by',
        'subtotal_bdt',
        'discount_bdt',
        'total_bdt',
        'paid_bdt',
        'display_currency_code',
        'exchange_rate_snapshot',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'subtotal_bdt' => 'decimal:2',
            'discount_bdt' => 'decimal:2',
            'total_bdt' => 'decimal:2',
            'paid_bdt' => 'decimal:2',
            'exchange_rate_snapshot' => 'decimal:6',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
