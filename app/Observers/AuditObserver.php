<?php

namespace App\Observers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;

class AuditObserver
{
    private const OMITTED_KEYS = [
        'password',
        'remember_token',
        'claim_code_hash',
    ];

    private const MASKED_KEYS = [
        'encrypted_value',
    ];

    public function created(Model $model): void
    {
        $this->record('created', $model, null, $this->redact($model->getAttributes()));
    }

    public function updated(Model $model): void
    {
        $changes = Arr::except($model->getChanges(), ['updated_at']);
        if ($changes === []) {
            return;
        }

        $old = [];
        foreach (array_keys($changes) as $key) {
            $old[$key] = $model->getOriginal($key);
        }

        $this->record('updated', $model, $this->redact($old), $this->redact($changes));
    }

    public function deleted(Model $model): void
    {
        $this->record('deleted', $model, $this->redact($model->getOriginal()), null);
    }

    /**
     * @param  array<string, mixed>|null  $values
     * @return array<string, mixed>|null
     */
    private function redact(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        $cleaned = Arr::except($values, self::OMITTED_KEYS);

        foreach (self::MASKED_KEYS as $maskedKey) {
            if (array_key_exists($maskedKey, $cleaned) && $cleaned[$maskedKey] !== null && $cleaned[$maskedKey] !== '') {
                $cleaned[$maskedKey] = '[REDACTED]';
            }
        }

        return $cleaned;
    }

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    private function record(string $action, Model $model, ?array $oldValues, ?array $newValues): void
    {
        $user = Auth::user();

        AuditLog::create([
            'actor_user_id' => $user?->getAuthIdentifier(),
            'actor_role' => $user?->role,
            'action' => $action,
            'auditable_type' => $model->getMorphClass(),
            'auditable_id' => (int) $model->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
