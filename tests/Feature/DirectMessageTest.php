<?php

namespace Tests\Feature;

use App\Models\DirectMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Tests\TestCase;

class DirectMessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_send_a_direct_message(): void
    {
        $this->withoutMiddleware(PreventRequestForgery::class);

        $sender = User::create([
            'username' => 'sender',
            'display_name' => 'Sender',
            'email' => 'sender@example.com',
            'email_verified_at' => now(),
            'password' => 'password',
        ]);

        $recipient = User::create([
            'username' => 'recipient',
            'display_name' => 'Recipient',
            'email' => 'recipient@example.com',
            'email_verified_at' => now(),
            'password' => 'password',
        ]);

        $response = $this
            ->actingAs($sender)
            ->postJson(route('messages.send', $recipient), [
                'content' => 'Hello from orbit.',
            ]);

        $response
            ->assertCreated()
            ->assertJsonPath('status', 'sent')
            ->assertJsonPath('message.sender_id', $sender->id)
            ->assertJsonPath('message.recipient_id', $recipient->id)
            ->assertJsonPath('message.content', 'Hello from orbit.');

        $this->assertDatabaseHas('direct_messages', [
            'sender_id' => $sender->id,
            'recipient_id' => $recipient->id,
            'content' => 'Hello from orbit.',
        ]);

        $this->assertNotNull(DirectMessage::first()?->sent_at);
    }
}
