<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, HasUuids, Notifiable, SoftDeletes;

    protected $fillable = [
        'username',
        'display_name',
        'email',
        'password',
        'avatar_url',
        'bio',
        'last_active_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'last_active_at' => 'datetime',
            'password'       => 'hashed',
        ];
    }

    // ── Relationships ──────────────────────────────────────────

    public function connections(): HasMany
    {
        return $this->hasMany(Connection::class);
    }

    public function orbitalWeights(): HasMany
    {
        return $this->hasMany(OrbitalWeight::class);
    }

    public function orbitalRings(): HasMany
    {
        return $this->hasMany(OrbitalRing::class);
    }

    public function memories(): HasMany
    {
        return $this->hasMany(Memory::class, 'creator_id');
    }

    public function sentMessages(): HasMany
    {
        return $this->hasMany(DirectMessage::class, 'sender_id');
    }

    public function receivedMessages(): HasMany
    {
        return $this->hasMany(DirectMessage::class, 'recipient_id');
    }

    public function interactions(): HasMany
    {
        return $this->hasMany(Interaction::class, 'actor_id');
    }

    // ── Helpers ────────────────────────────────────────────────

    public function gravityToward(string $targetUserId): ?OrbitalWeight
    {
        return $this->orbitalWeights()
            ->where('target_user_id', $targetUserId)
            ->first();
    }
}
