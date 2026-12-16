<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiInteraction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'role_context',
        'feature_type',
        'model_used',
        'latency_ms',
        'prompt_tokens',
        'completion_tokens',
        'was_fallback',
        'accepted_by_user',
    ];

    protected function casts(): array
    {
        return [
            'latency_ms' => 'integer',
            'prompt_tokens' => 'integer',
            'completion_tokens' => 'integer',
            'was_fallback' => 'boolean',
            'accepted_by_user' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
