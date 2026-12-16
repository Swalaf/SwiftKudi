<?php

namespace Tests\Feature;

use App\Models\SiteReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReviewsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_list_shows_only_approved_reviews_with_short_names(): void
    {
        $a = User::factory()->create(['name' => 'Aisha Bello']);
        $b = User::factory()->create(['name' => 'Tunde Okafor']);
        SiteReview::create(['user_id' => $a->id, 'rating' => 4, 'comment' => 'Found a sales job in Ikeja within a week.', 'status' => 'approved', 'approved_at' => now()]);
        SiteReview::create(['user_id' => $b->id, 'rating' => 1, 'comment' => 'Still waiting for this one to be checked.', 'status' => 'pending']);

        $this->getJson('/api/v1/reviews')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.author_name', 'Aisha B.')
            ->assertJsonPath('summary.count', 1)
            ->assertJsonPath('summary.average', 4)
            ->assertJsonMissing(['author_name' => 'Aisha Bello'])
            ->assertDontSee('Still waiting')
            ->assertDontSee($a->email);
    }

    public function test_guests_cannot_post_a_review(): void
    {
        $this->postJson('/api/v1/reviews', ['rating' => 5, 'comment' => str_repeat('good ', 10)])->assertUnauthorized();
        $this->getJson('/api/v1/me/review')->assertUnauthorized();
        $this->assertSame(0, SiteReview::count());
    }

    public function test_a_member_posts_edits_and_sees_their_review_status(): void
    {
        Sanctum::actingAs($user = User::factory()->create());

        $this->getJson('/api/v1/me/review')->assertOk()->assertJsonPath('data', null);

        $this->postJson('/api/v1/reviews', ['rating' => 5, 'role' => 'freelancer', 'comment' => 'Got two design gigs from here last month.'])
            ->assertCreated()->assertJsonPath('data.status', 'pending');

        SiteReview::first()->update(['status' => 'approved', 'approved_at' => now()]);
        $this->postJson('/api/v1/reviews', ['rating' => 3, 'comment' => 'Slower this month but still useful.'])
            ->assertCreated()->assertJsonPath('data.status', 'pending')->assertJsonPath('data.rating', 3);

        $this->assertSame(1, SiteReview::where('user_id', $user->id)->count());
        $this->getJson('/api/v1/me/review')->assertOk()->assertJsonPath('data.rating', 3);
    }

    public function test_the_api_uses_the_same_validation_as_the_website(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/reviews', ['rating' => 6, 'role' => 'boss', 'comment' => 'short'])
            ->assertStatus(422)->assertJsonValidationErrors(['rating', 'role', 'comment']);
        $this->assertSame(0, SiteReview::count());
    }
}
