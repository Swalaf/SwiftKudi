<?php

namespace Tests\Feature;

use App\Models\MarketplaceConversation;
use App\Models\MarketplaceMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessagingTest extends TestCase
{
    use RefreshDatabase;

    protected function member(string $name): User
    {
        return User::factory()->create(['name' => $name, 'account_type' => 'freelancer', 'onboarding_completed' => true]);
    }

    public function test_members_can_open_read_and_reply_to_a_conversation()
    {
        $buyer = $this->member('Bola Buyer');
        $seller = $this->member('Sade Seller');
        $conversation = MarketplaceConversation::create(['type' => 'professional_service', 'reference_id' => 0, 'buyer_id' => $buyer->id, 'seller_id' => $seller->id, 'status' => 'active', 'last_message_at' => now()]);
        $mine = MarketplaceMessage::create(['conversation_id' => $conversation->id, 'sender_id' => $buyer->id, 'message' => 'Can you start Monday?', 'is_read' => false]);
        $theirs = MarketplaceMessage::create(['conversation_id' => $conversation->id, 'sender_id' => $seller->id, 'message' => 'Yes, Monday works.', 'is_read' => false]);

        $this->actingAs($buyer)->get(route('chat.index'))->assertOk()->assertSee('Sade Seller');
        $this->actingAs($buyer)->getJson(route('chat.unread'))->assertOk()->assertJson(['unread_count' => 1]);

        $this->actingAs($buyer)->get(route('chat.show', $conversation))->assertOk()->assertSee('Yes, Monday works.');
        // Opening marks only the other person's message as read.
        $this->assertTrue($theirs->fresh()->is_read);
        $this->assertFalse($mine->fresh()->is_read);

        $this->actingAs($buyer)->postJson(route('chat.send'), ['conversation_id' => $conversation->id, 'message' => 'Great, see you then.'])
            ->assertOk()->assertJson(['success' => true]);
        $this->actingAs($seller)->getJson(route('chat.messages', $conversation))->assertOk()->assertJsonFragment(['message' => 'Great, see you then.']);
        $this->actingAs($buyer)->postJson(route('chat.read', $conversation))->assertOk();
    }

    public function test_strangers_cannot_read_a_conversation()
    {
        $conversation = MarketplaceConversation::create(['type' => 'professional_service', 'reference_id' => 0, 'buyer_id' => $this->member('A')->id, 'seller_id' => $this->member('B')->id, 'status' => 'active']);

        $this->actingAs($this->member('Stranger'))->get(route('chat.show', $conversation))->assertForbidden();
        $this->actingAs($this->member('Stranger 2'))->getJson(route('chat.messages', $conversation))->assertForbidden();
    }
}
