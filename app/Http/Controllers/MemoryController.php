<?php

namespace App\Http\Controllers;

use App\Models\Memory;
use App\Models\MemoryParticipant;
use App\Services\GravityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MemoryController extends Controller
{
    public function __construct(private readonly GravityService $gravityService) {}

    /**
     * Show a single memory.
     */
    public function show(Request $request, Memory $memory): JsonResponse
    {
        $currentUser = $request->user();

        // Check visibility
        if (
            $memory->visibility === 'selected' &&
            !in_array($currentUser->id, $memory->visible_to ?? []) &&
            $memory->creator_id !== $currentUser->id
        ) {
            abort(403, 'You cannot view this memory.');
        }

        return response()->json([
            'memory'       => $memory->load('creator:id,display_name,username,avatar_url', 'participants.user:id,display_name,username,avatar_url'),
        ]);
    }

    /**
     * Create a new memory.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'type'          => 'required|in:photo,voice_note,co_created,location,text',
            'caption'       => 'nullable|string|max:500',
            'content_url'   => 'nullable|string',
            'visibility'    => 'required|in:orbit,selected',
            'visible_to'    => 'nullable|array',
            'visible_to.*'  => 'uuid|exists:users,id',
            'latitude'      => 'nullable|numeric',
            'longitude'     => 'nullable|numeric',
            'location_name' => 'nullable|string|max:100',
            'participants'  => 'nullable|array',
            'participants.*'=> 'uuid|exists:users,id',
        ]);

        $memory = Memory::create([
            'creator_id'    => $request->user()->id,
            'type'          => $request->type,
            'caption'       => $request->caption,
            'content_url'   => $request->content_url,
            'visibility'    => $request->visibility,
            'visible_to'    => $request->visible_to,
            'latitude'      => $request->latitude,
            'longitude'     => $request->longitude,
            'location_name' => $request->location_name,
        ]);

        // Add creator as participant
        MemoryParticipant::create([
            'memory_id'    => $memory->id,
            'user_id'      => $request->user()->id,
            'is_co_creator' => true,
        ]);

        // Add other participants and record gravity interactions
        if ($request->participants) {
            foreach ($request->participants as $participantId) {
                MemoryParticipant::create([
                    'memory_id'     => $memory->id,
                    'user_id'       => $participantId,
                    'is_co_creator' => $request->type === 'co_created',
                ]);

                // Record memory_shared interaction for gravity
                $participant = \App\Models\User::find($participantId);
                if ($participant) {
                    $this->gravityService->recordInteraction(
                        $request->user(),
                        $participant,
                        $request->type === 'co_created' ? 'co_created' : 'memory_shared',
                        $memory->id
                    );
                }
            }
        }

        return response()->json([
            'status' => 'created',
            'memory' => $memory,
        ], 201);
    }

    /**
     * Delete a memory.
     */
    public function destroy(Request $request, Memory $memory): JsonResponse
    {
        if ($memory->creator_id !== $request->user()->id) {
            abort(403, 'You can only delete your own memories.');
        }

        $memory->delete();

        return response()->json(['status' => 'deleted']);
    }
}
