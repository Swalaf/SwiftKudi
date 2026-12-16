<?php

namespace Tests\Feature;

use App\Models\SiteReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteReviewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_write_a_review(): void
    {
        $this->get(route('reviews.create'))->assertRedirect(route('login'));
        $this->post(route('reviews.store'), ['rating' => 5, 'comment' => str_repeat('good ', 10)])->assertRedirect(route('login'));
        $this->assertSame(0, SiteReview::count());
    }

    public function test_a_member_review_waits_for_approval_then_shows_publicly(): void
    {
        $member = User::factory()->create(['name' => 'Aisha Bello']);

        $this->actingAs($member)->post(route('reviews.store'), [
            'rating' => 4, 'role' => 'job-seeker', 'comment' => 'Found a sales job in Ikeja within a week.',
        ])->assertRedirect(route('reviews.index'));

        $review = SiteReview::firstOrFail();
        $this->assertSame('pending', $review->status);
        auth()->logout();
        $this->get(route('reviews.index'))->assertOk()->assertDontSee('Found a sales job');
        $this->get(route('home'))->assertOk()->assertDontSee('Found a sales job');

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get(route('admin.site-reviews'))->assertOk()->assertSee('Found a sales job');
        $this->actingAs($admin)->post(route('admin.site-reviews.moderate', $review), ['status' => 'approved'])->assertRedirect();
        auth()->logout();

        $this->get(route('reviews.index'))->assertOk()->assertSee('Found a sales job')->assertSee('Aisha B.')->assertDontSee('Aisha Bello');
        $this->get(route('home'))->assertOk()->assertSee('Found a sales job')->assertSee('4.0');
    }

    public function test_one_review_per_member_and_editing_resets_approval(): void
    {
        $member = User::factory()->create();
        SiteReview::create(['user_id' => $member->id, 'rating' => 5, 'comment' => 'Great place to find work fast.', 'status' => 'approved', 'approved_at' => now()]);

        $this->actingAs($member)->post(route('reviews.store'), ['rating' => 2, 'comment' => 'Changed my mind after a slow week.'])->assertRedirect();

        $this->assertSame(1, SiteReview::count());
        $this->assertSame('pending', SiteReview::first()->status);
        $this->assertSame(2, SiteReview::first()->rating);
    }

    public function test_signed_in_pages_render_the_new_header_and_footer(): void
    {
        $member = User::factory()->create();
        $this->actingAs($member)->get(route('reviews.create'))->assertOk()
            ->assertSee('Review SwiftKudi')->assertSee('skt-avatar', false)->assertSee('class="skf"', false);
    }

    public function test_review_input_is_validated(): void
    {
        $member = User::factory()->create();
        $this->actingAs($member)->post(route('reviews.store'), ['rating' => 9, 'comment' => 'short'])->assertSessionHasErrors(['rating', 'comment']);
    }

    public function test_only_admins_can_moderate(): void
    {
        $review = SiteReview::create(['user_id' => User::factory()->create()->id, 'rating' => 5, 'comment' => 'Twenty characters at least here.']);
        $this->actingAs(User::factory()->create())->post(route('admin.site-reviews.moderate', $review), ['status' => 'approved']);
        $this->assertSame('pending', $review->fresh()->status);
    }
}
