<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemoryParticipant extends Model
{
    use HasUuids;

    protected $fillable = [
        'memory_id',
        'user_id',
        'is_co_creator',
        'joined_at',
    ];

    protected function casts(): array
    {
        return [
            'is_co_creator' => 'boolean',
            'joined_at'     => 'datetime',
        ];
    }

    // ── Relationships ──────────────────────────────────────────

    public function memory(): BelongsTo
    {
        return $this->belongsTo(Memory::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
