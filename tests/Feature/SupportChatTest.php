<?php

namespace Tests\Feature;

use App\Models\MarketplaceConversation;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupportChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_opens_one_private_support_chat_with_the_admin()
    {
        $admin = User::factory()->create(['is_admin' => true, 'name' => 'Owner']);
        $member = User::factory()->create(['account_type' => 'buyer', 'onboarding_completed' => true, 'buyer_onboarding_completed' => true]);
        Wallet::updateOrCreate(['user_id' => $member->id], ['withdrawable_balance' => 0, 'promo_credit_balance' => 0, 'total_earned' => 0, 'total_spent' => 0, 'pending_balance' => 0, 'escrow_balance' => 0, 'is_activated' => true]);

        $this->get('/opportunities')->assertSee('Chat with support')->assertSee(route('support.chat'), false);
        $this->actingAs($member)->get('/opportunities')->assertSee(route('support.chat'), false);

        $first = $this->actingAs($member)->get(route('support.chat'))->assertRedirect();
        $this->actingAs($member)->get(route('support.chat'));
        $this->assertSame(1, MarketplaceConversation::where('type', 'support')->count(), 'one thread per member');

        $conversation = MarketplaceConversation::where('type', 'support')->first();
        $this->assertSame([$member->id, $admin->id], [(int) $conversation->buyer_id, (int) $conversation->seller_id]);
        $this->actingAs($member)->get(route('chat.show', $conversation))->assertOk()->assertSee('SwiftKudi Support')->assertDontSee('sk-support-fab', false);
        $this->actingAs($admin)->get(route('chat.show', $conversation))->assertOk()->assertSee('Support chat');
        $this->actingAs($admin)->get(route('chat.index'))->assertOk();
    }
}
