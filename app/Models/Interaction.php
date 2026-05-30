<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Interaction extends Model
{
    use HasUuids;

    protected $fillable = [
        'actor_id',
        'target_user_id',
        'memory_id',
        'type',
        'gravity_delta',
    ];

    protected function casts(): array
    {
        return [
            'gravity_delta' => 'float',
        ];
    }

    // ── Relationships ──────────────────────────────────────────

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public function memory(): BelongsTo
    {
        return $this->belongsTo(Memory::class);
    }

    // ── Scopes ─────────────────────────────────────────────────

    public function scopeByType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function scopeRecent($query, int $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }
}
