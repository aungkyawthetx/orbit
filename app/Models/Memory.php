<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Memory extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'creator_id',
        'type',
        'caption',
        'content_url',
        'visibility',
        'visible_to',
        'latitude',
        'longitude',
        'location_name',
    ];

    protected function casts(): array
    {
        return [
            'visible_to' => 'array',
            'latitude'   => 'decimal:7',
            'longitude'  => 'decimal:7',
        ];
    }

    // ── Relationships ──────────────────────────────────────────

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(MemoryParticipant::class);
    }

    public function interactions(): HasMany
    {
        return $this->hasMany(Interaction::class);
    }

    // ── Scopes ─────────────────────────────────────────────────

    public function scopePublicToOrbit($query)
    {
        return $query->where('visibility', 'orbit');
    }

    public function scopeVisibleTo($query, string $userId)
    {
        return $query->where(function ($q) use ($userId) {
            $q->where('visibility', 'orbit')->orWhereJsonContains('visible_to', $userId);
        });
    }
}
