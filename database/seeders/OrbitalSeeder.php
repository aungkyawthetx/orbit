<?php

namespace Database\Seeders;

use App\Models\OrbitalRing;
use App\Models\OrbitalWeight;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrbitalSeeder extends Seeder
{
    public function run(): void
    {
        $aung  = User::where('username', 'aungkyawthet')->first();
        $maya  = User::where('username', 'maya')->first();
        $zaw   = User::where('username', 'zaw')->first();
        $su    = User::where('username', 'su')->first();
        $kyaw  = User::where('username', 'kyaw')->first();
        $thida = User::where('username', 'thida')->first();

        // Define gravity data per friend
        // [user, gravity_score, ring_level, angle, dm_count, memory_count, reaction_count, co_created]
        $orbits = [
            [$maya,  0.85, 1,  45,  120, 30, 50, 10], // Inner — very close
            [$zaw,   0.75, 1, 180,   80, 20, 40,  5], // Inner — close
            [$su,    0.45, 2, 270,   30, 10, 20,  1], // Middle
            [$kyaw,  0.25, 3, 120,   10,  3,  8,  0], // Outer
            [$thida, 0.15, 3, 315,    5,  1,  3,  0], // Outer
        ];

        foreach ($orbits as [$friend, $score, $ring, $angle, $dms, $memories, $reactions, $co]) {
            // Orbital weight
            OrbitalWeight::create([
                'user_id'              => $aung->id,
                'target_user_id'       => $friend->id,
                'gravity_score'        => $score,
                'interaction_count'    => $dms + $memories + $reactions + $co,
                'direct_message_count' => $dms,
                'memory_shared_count'  => $memories,
                'reaction_count'       => $reactions,
                'co_created_count'     => $co,
                'last_interaction_at'  => now()->subDays(rand(1, 14)),
                'recalculated_at'      => now(),
            ]);

            // Orbital ring position
            OrbitalRing::create([
                'user_id'        => $aung->id,
                'friend_id'      => $friend->id,
                'ring_level'     => $ring,
                'angle_position' => $angle,
                'node_scale'     => round(0.6 + ($score * 1.4), 2),
                'last_drift_at'  => now(),
            ]);
        }
    }
}
