<?php

namespace App\Events;

use App\Models\OrbitalRing;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrbitalPositionUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly string $userId,
        public readonly OrbitalRing $ring,
    ) {}

    /**
     * Frontend listens via:
     * Echo.private(`orbit.${userId}`)
     *      .listen('.orbital.position.updated', (e) => {})
     */
    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel("orbit.{$this->userId}");
    }

    public function broadcastAs(): string
    {
        return 'orbital.position.updated';
    }

    /**
     * Payload sent to the React canvas to animate node drift.
     */
    public function broadcastWith(): array
    {
        return [
            'friend_id'      => $this->ring->friend_id,
            'ring_level'     => $this->ring->ring_level,
            'angle_position' => $this->ring->angle_position,
            'node_scale'     => $this->ring->node_scale,
            'last_drift_at'  => $this->ring->last_drift_at?->toIso8601String(),
        ];
    }
}
