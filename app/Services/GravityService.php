<?php

namespace App\Services;

use App\Models\Interaction;
use App\Models\OrbitalRing;
use App\Models\OrbitalWeight;
use App\Models\User;

class GravityService
{
    // Gravity delta values per interaction type
    const GRAVITY_WEIGHTS = [
        'co_created'    => 4.0,
        'dm_sent'       => 2.0,
        'memory_shared' => 1.5,
        'reaction'      => 0.5,
        'profile_visit' => 0.1,
        'node_clicked'  => 0.05,
    ];

    /**
     * Record an interaction and apply gravity nudge immediately.
     * Full recalculation runs via queue job.
     */
    public function recordInteraction(
        User $actor,
        User $targetUser,
        string $type,
        ?string $memoryId = null
    ): void {
        $delta = self::GRAVITY_WEIGHTS[$type] ?? 0;

        // Log the interaction
        Interaction::create([
            'actor_id'       => $actor->id,
            'target_user_id' => $targetUser->id,
            'memory_id'      => $memoryId,
            'type'           => $type,
            'gravity_delta'  => $delta,
        ]);

        // Update counters both directions
        $this->updateWeightCounters($actor->id, $targetUser->id, $type);
        $this->updateWeightCounters($targetUser->id, $actor->id, $type);

        // Sync orbital rings both directions
        $this->syncOrbitalRing($actor->id, $targetUser->id);
        $this->syncOrbitalRing($targetUser->id, $actor->id);
    }

    /**
     * Full gravity recalculation for all of a user's connections.
     * Called by RecalculateGravityJob.
     */
    public function recalculateAllForUser(User $user): void
    {
        $user->orbitalWeights->each(function (OrbitalWeight $weight) use ($user) {
            $weight->recalculate();
            $this->syncOrbitalRingFromWeight($user->id, $weight);
        });
    }

    /**
     * Sync orbital ring position from a recalculated weight.
     */
    public function syncOrbitalRingFromWeight(
        string $userId,
        OrbitalWeight $weight
    ): void {
        OrbitalRing::updateOrCreate(
            [
                'user_id'   => $userId,
                'friend_id' => $weight->target_user_id,
            ],
            [
                'ring_level'    => $weight->getRingLevel(),
                'node_scale'    => $weight->getNodeScale(),
                'last_drift_at' => now(),
            ]
        );
    }

    // ── Private Helpers ────────────────────────────────────────

    private function updateWeightCounters(
        string $userId,
        string $targetId,
        string $type
    ): void {
        $weight = OrbitalWeight::firstOrCreate(
            ['user_id' => $userId, 'target_user_id' => $targetId],
            ['gravity_score' => 0.3]
        );

        $columnMap = [
            'dm_sent'       => 'direct_message_count',
            'memory_shared' => 'memory_shared_count',
            'reaction'      => 'reaction_count',
            'co_created'    => 'co_created_count',
        ];

        if (isset($columnMap[$type])) {
            $weight->increment($columnMap[$type]);
        }

        $weight->increment('interaction_count');
        $weight->update(['last_interaction_at' => now()]);
    }

    private function syncOrbitalRing(string $userId, string $friendId): void
    {
        $weight = OrbitalWeight::where('user_id', $userId)
            ->where('target_user_id', $friendId)
            ->first();

        if (!$weight) return;

        $weight->recalculate();
        $this->syncOrbitalRingFromWeight($userId, $weight);
    }
}
