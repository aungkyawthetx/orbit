<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrbitalWeight extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'target_user_id',
        'gravity_score',
        'interaction_count',
        'direct_message_count',
        'memory_shared_count',
        'reaction_count',
        'co_created_count',
        'last_interaction_at',
        'recalculated_at',
    ];

    protected function casts(): array
    {
        return [
            'gravity_score'       => 'float',
            'last_interaction_at' => 'datetime',
            'recalculated_at'     => 'datetime',
        ];
    }

    // ── Relationships ──────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    // ── Gravity Formula ────────────────────────────────────────

    /**
     * Recalculate gravity score using exponential decay:
     *
     *   gravity = weighted_interactions × e^(-λ × days_since_last_interaction)
     *
     * Weights:
     *   co_created   = 4.0  (highest — shared experience)
     *   dm_sent      = 2.0  (intentional direct contact)
     *   memory_share = 1.5  (sharing personal moment)
     *   reaction     = 0.5  (passive engagement)
     *
     * λ = 0.02 → half-life of ~35 days
     * Normalized to [0.0, 1.0] via sigmoid
     */
    public function recalculate(): void
    {
        $weighted =
            ($this->co_created_count     * 4.0) +
            ($this->direct_message_count * 2.0) +
            ($this->memory_shared_count  * 1.5) +
            ($this->reaction_count       * 0.5);

        $daysSinceLast = $this->last_interaction_at
            ? now()->diffInDays($this->last_interaction_at)
            : 365;

        $lambda  = 0.02;
        $decayed = $weighted * exp(-$lambda * $daysSinceLast);

        // Sigmoid normalization: keeps score between 0 and 1
        $this->gravity_score    = 1 / (1 + exp(-$decayed / 10));
        $this->recalculated_at  = now();
        $this->save();
    }

    /**
     * Map gravity score to ring level.
     */
    public function getRingLevel(): int
    {
        return match(true) {
            $this->gravity_score >= 0.65 => 1, // Inner — close friends
            $this->gravity_score >= 0.35 => 2, // Middle — regular contacts
            default                      => 3, // Outer — acquaintances
        };
    }

    /**
     * Node size for the canvas (0.6 minimum, 2.0 maximum).
     */
    public function getNodeScale(): float
    {
        return round(0.6 + ($this->gravity_score * 1.4), 2);
    }
}
