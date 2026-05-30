<?php

namespace App\Http\Controllers;

use App\Jobs\RecalculateGravityJob;
use App\Models\User;
use App\Services\GravityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrbitController extends Controller
{
    public function __construct(private readonly GravityService $gravityService) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $orbitNodes = $user->orbitalRings()
            ->with('friend:id,display_name,username,avatar_url')
            ->get()
            ->map(fn ($ring) => [
                'friend_id'      => $ring->friend_id,
                'display_name'   => $ring->friend->display_name,
                'username'       => $ring->friend->username,
                'avatar_url'     => $ring->friend->avatar_url,
                'ring_level'     => $ring->ring_level,
                'angle_position' => $ring->angle_position,
                'node_scale'     => $ring->node_scale,
            ]);

        return Inertia::render('Orbit/Canvas', [
            'currentUser' => $user->only('id', 'display_name', 'username', 'avatar_url'),
            'orbitNodes'  => $orbitNodes,
        ]);
    }

    /**
     * Expand a friend node — returns their recent memories + gravity info.
     */
    public function expandNode(Request $request, User $friend): JsonResponse
    {
        $currentUser = $request->user();

        // Log node click as low-weight interaction
        try {
            $this->gravityService->recordInteraction(
                $currentUser,
                $friend,
                'node_clicked'
            );
        } catch (\Throwable $e) {
            report($e);
        }

        $memories = $friend->memories()
            ->visibleTo($currentUser->id)
            ->latest()
            ->limit(6)
            ->get(['id', 'type', 'caption', 'content_url', 'created_at']);

        $weight = $currentUser->gravityToward($friend->id);

        return response()->json([
            'friend'        => $friend->only('id', 'display_name', 'username', 'avatar_url', 'bio'),
            'memories'      => $memories,
            'gravity_score' => $weight?->gravity_score ?? 0,
            'ring_level'    => $weight?->getRingLevel() ?? 3,
        ]);
    }

    /**
     * Record an interaction and queue gravity recalculation.
     */
    public function recordInteraction(Request $request): JsonResponse
    {
        $request->validate([
            'target_user_id' => 'required|uuid|exists:users,id',
            'type'           => 'required|in:dm_sent,memory_shared,reaction,co_created,profile_visit',
            'memory_id'      => 'nullable|uuid|exists:memories,id',
        ]);

        $currentUser = $request->user();
        $targetUser  = User::findOrFail($request->target_user_id);

        $this->gravityService->recordInteraction(
            $currentUser,
            $targetUser,
            $request->type,
            $request->memory_id
        );

        // Queue full recalculation with 5 min delay
        RecalculateGravityJob::dispatch($currentUser->id)
            ->delay(now()->addMinutes(5));

        return response()->json(['status' => 'ok']);
    }
}
