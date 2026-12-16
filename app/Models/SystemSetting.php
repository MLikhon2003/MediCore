<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class SystemSetting extends Model
{
    protected $fillable = [
        'key',
        'encrypted_value',
        'plain_value',
        'is_secret',
        'updated_by',
    ];

    protected $hidden = [
        'encrypted_value',
    ];

    protected function casts(): array
    {
        return [
            'encrypted_value' => 'encrypted',
            'is_secret' => 'boolean',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function getSecret(string $key, ?string $default = null): ?string
    {
        try {
            $cached = Cache::remember(self::cacheKey($key), 300, static function () use ($key): array {
                $row = self::query()->where('key', $key)->first();
                if (! $row || $row->getRawOriginal('encrypted_value') === null) {
                    return ['found' => false, 'cipher' => null];
                }

                return [
                    'found' => true,
                    'cipher' => (string) $row->getRawOriginal('encrypted_value'),
                ];
            });

            if (! ($cached['found'] ?? false) || empty($cached['cipher'])) {
                return $default;
            }

            return Crypt::decryptString((string) $cached['cipher']);
        } catch (Throwable) {
            return $default;
        }
    }

    public static function setSecret(string $key, ?string $value, ?int $userId = null): void
    {
        if ($value === null || trim($value) === '') {
            $existing = self::query()->where('key', $key)->first();
            if ($existing) {
                $existing->update([
                    'encrypted_value' => null,
                    'is_secret' => true,
                    'updated_by' => $userId,
                ]);
            }
            Cache::forget(self::cacheKey($key));

            return;
        }

        self::query()->updateOrCreate(
            ['key' => $key],
            [
                'encrypted_value' => trim($value),
                'plain_value' => null,
                'is_secret' => true,
                'updated_by' => $userId,
            ]
        );

        Cache::forget(self::cacheKey($key));
    }

    public static function getValue(string $key, ?string $default = null): ?string
    {
        try {
            $cached = Cache::remember(self::cacheKey($key), 300, static function () use ($key): array {
                $value = self::query()->where('key', $key)->value('plain_value');

                return ['found' => $value !== null, 'value' => $value];
            });

            if (! ($cached['found'] ?? false)) {
                return $default;
            }

            return $cached['value'] !== null ? (string) $cached['value'] : $default;
        } catch (Throwable) {
            return $default;
        }
    }

    public static function setValue(string $key, ?string $value, ?int $userId = null): void
    {
        self::query()->updateOrCreate(
            ['key' => $key],
            [
                'plain_value' => $value,
                'encrypted_value' => null,
                'is_secret' => false,
                'updated_by' => $userId,
            ]
        );

        Cache::forget(self::cacheKey($key));
    }

    public static function maskedSecret(string $key): ?string
    {
        $secret = self::getSecret($key);
        if ($secret === null || $secret === '') {
            return null;
        }

        $prefix = substr($secret, 0, min(4, strlen($secret)));
        $suffix = strlen($secret) > 8 ? substr($secret, -4) : '';

        return "{$prefix}••••{$suffix}";
    }

    private static function cacheKey(string $key): string
    {
        return "setting:{$key}";
    }
}
