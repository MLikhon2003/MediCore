<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'actor_user_id',
        'actor_role',
        'action',
        'auditable_type',
        'auditable_id',
        'old_values',
        'new_values',
        'ip_address',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'auditable_id' => 'integer',
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    /**
     * Format old/new audit payloads into concise, human-readable entries without raw JSON.
     *
     * @return array<int, array{label: string, text: string}>
     */
    public function formattedChanges(): array
    {
        $ignoredKeys = ['id', 'created_at', 'updated_at', 'password', 'remember_token', 'claim_code_hash'];
        $old = is_array($this->old_values) ? $this->old_values : [];
        $new = is_array($this->new_values) ? $this->new_values : [];

        $labelMap = [
            'is_active' => 'Active status',
            'is_available' => 'Availability',
            'is_secret' => 'Secret flag',
            'plain_value' => 'Value',
            'encrypted_value' => 'Encrypted secret',
            'updated_by' => 'Updated by user',
            'current_bed_id' => 'Bed',
            'department_id' => 'Department',
            'doctor_id' => 'Doctor',
            'patient_id' => 'Patient',
            'user_id' => 'User',
            'consultation_fee_bdt' => 'Consultation fee',
            'display_currency_code' => 'Currency',
            'subtotal_bdt' => 'Subtotal (BDT)',
            'discount_bdt' => 'Discount (BDT)',
            'total_bdt' => 'Total (BDT)',
            'paid_bdt' => 'Paid (BDT)',
            'amount_bdt' => 'Amount (BDT)',
            'paid_amount_foreign' => 'Paid amount',
            'paid_currency_code' => 'Paid currency',
            'exchange_rate_snapshot' => 'Exchange rate',
        ];

        $formatLabel = static fn (string $key): string => $labelMap[$key] ?? ucfirst(str_replace('_', ' ', $key));

        $formatValue = static function (string $key, mixed $value): string {
            if ($value === null || $value === '') {
                return 'None';
            }
            if (is_bool($value)) {
                if (in_array($key, ['is_active', 'is_available'], true)) {
                    return $value ? 'Active' : 'Inactive';
                }

                return $value ? 'Yes' : 'No';
            }
            if (is_array($value)) {
                return count($value).' item(s)';
            }

            $text = (string) $value;
            if (in_array($key, ['status', 'role', 'gender', 'payment_method', 'booking_source'], true)) {
                return ucfirst(str_replace('_', ' ', $text));
            }
            if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $text)) {
                return substr($text, 0, 16);
            }

            return $text;
        };

        $items = [];

        if ($old !== []) {
            $keys = array_values(array_diff(array_unique(array_merge(array_keys($old), array_keys($new))), $ignoredKeys));
            foreach (array_slice($keys, 0, 5) as $key) {
                $from = $formatValue($key, $old[$key] ?? null);
                $to = $formatValue($key, $new[$key] ?? null);
                $items[] = [
                    'label' => $formatLabel($key),
                    'text' => "{$from} → {$to}",
                ];
            }

            return $items;
        }

        $keys = array_values(array_diff(array_keys($new), $ignoredKeys));
        foreach ($keys as $key) {
            if (($new[$key] ?? null) === null || $new[$key] === '') {
                continue;
            }
            $items[] = [
                'label' => $formatLabel($key),
                'text' => $formatValue($key, $new[$key]),
            ];
            if (count($items) >= 4) {
                break;
            }
        }

        return $items;
    }
}
