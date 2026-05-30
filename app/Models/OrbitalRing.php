<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrbitalRing extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'friend_id',
        'ring_level',
        'angle_position',
        'node_scale',
        'last_drift_at',
    ];

    protected function casts(): array
    {
        return [
            'angle_position' => 'float',
            'node_scale'     => 'float',
            'last_drift_at'  => 'datetime',
        ];
    }

    // ── Relationships ──────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function friend(): BelongsTo
    {
        return $this->belongsTo(User::class, 'friend_id');
    }

    // ── Scopes ─────────────────────────────────────────────────

    public function scopeInnerRing($query)
    {
        return $query->where('ring_level', 1);
    }

    public function scopeMiddleRing($query)
    {
        return $query->where('ring_level', 2);
    }

    public function scopeOuterRing($query)
    {
        return $query->where('ring_level', 3);
    }
}
