<?php

namespace App\Http\Controllers;

use App\Models\DirectMessage;
use App\Models\User;
use App\Services\GravityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DirectMessageController extends Controller
{
    public function __construct(private readonly GravityService $gravityService) {}

    /**
     * Show conversation between current user and a friend.
     */
    public function conversation(Request $request, User $friend): Response
    {
        $currentUser = $request->user();

        $messages = DirectMessage::conversation($currentUser->id, $friend->id)
            ->orderBy('sent_at')
            ->get(['id', 'sender_id', 'content', 'is_read', 'sent_at']);

        // Mark all received messages as read
        DirectMessage::where('sender_id', $friend->id)
            ->where('recipient_id', $currentUser->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return Inertia::render('Messages/Conversation', [
            'friend'   => $friend->only('id', 'display_name', 'username', 'avatar_url'),
            'messages' => $messages,
        ]);
    }

    /**
     * Return conversation data as JSON for the Orbit chat drawer.
     */
    public function thread(Request $request, User $friend): JsonResponse
    {
        $currentUser = $request->user();

        $messages = DirectMessage::conversation($currentUser->id, $friend->id)
            ->orderBy('sent_at')
            ->get(['id', 'sender_id', 'recipient_id', 'content', 'is_read', 'sent_at']);

        // Mark all received messages as read
        DirectMessage::where('sender_id', $friend->id)
            ->where('recipient_id', $currentUser->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return response()->json([
            'friend'   => $friend->only('id', 'display_name', 'username', 'avatar_url', 'bio'),
            'messages' => $messages,
        ]);
    }

    /**
     * Send a direct message to a friend.
     */
    public function send(Request $request, User $friend): JsonResponse
    {
        $request->validate([
            'content' => 'required|string|max:2000',
        ]);

        $currentUser = $request->user();

        $message = DirectMessage::create([
            'sender_id'    => $currentUser->id,
            'recipient_id' => $friend->id,
            'content'      => $request->content,
        ]);

        // Record dm_sent interaction for gravity
        $this->gravityService->recordInteraction(
            $currentUser,
            $friend,
            'dm_sent'
        );

        return response()->json([
            'status'  => 'sent',
            'message' => $message,
        ], 201);
    }
}
