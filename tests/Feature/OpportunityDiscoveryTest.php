<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\JobBookmark;
use App\Models\OnboardingAccountConfig;
use App\Models\OpportunityCandidate;
use App\Models\SavedListing;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OpportunityDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'array']);
        OnboardingAccountConfig::query()->update(['activation_required' => false]);
    }

    protected function job(string $title, array $attributes = []): Job
    {
        return Job::forceCreate(array_merge([
            'user_id' => User::factory()->create(['is_suspended' => true])->id,
            'title' => $title,
            'description' => str_repeat("Details about $title. ", 5),
            'status' => 'active',
            'country_code' => 'NG',
            'delivery_mode' => 'remote',
            'listing_origin' => 'member',
            'published_at' => now()->subHours(3),
        ], $attributes));
    }

    protected function titles($response): array
    {
        preg_match_all('/<h2><a href="[^"]+"[^>]*>([^<]+)/', $response->getContent(), $m);

        return array_map(fn ($t) => trim(html_entity_decode($t)), $m[1]);
    }

    // ------------------------------------------------------------ location

    public function test_first_visit_country_comes_from_browser_timezone_and_is_shown()
    {
        $this->job('Lagos remote writer');

        $this->withUnencryptedCookie('sk_tz', 'Africa/Lagos')->get('/opportunities')
            ->assertOk()
            ->assertSee('Showing Nigeria based on your browser')
            ->assertSee('Lagos remote writer');
    }

    public function test_browser_language_region_is_a_fallback_and_explicit_worldwide_is_respected()
    {
        $this->withHeader('Accept-Language', 'en-NG,en;q=0.9')->get('/opportunities')->assertSee('open to people in Nigeria');

        // Choosing "Worldwide only" sticks for the session and is never replaced by a guess.
        $this->get('/opportunities?country=')->assertSee('open worldwide');
        $this->withHeader('Accept-Language', 'en-NG')->get('/opportunities')->assertSee('open worldwide');
    }

    public function test_scope_switch_filters_by_where_the_work_happens()
    {
        $this->job('Remote NG support', ['delivery_mode' => 'remote']);
        $this->job('Ikeja electrician', ['delivery_mode' => 'local', 'city' => 'Ikeja', 'location' => 'Ikeja']);
        $this->job('Worldwide designer', ['delivery_mode' => 'global', 'country_code' => null]);
        $this->job('Nairobi analyst', ['delivery_mode' => 'local', 'country_code' => 'KE']);

        $base = '/opportunities?country=NG&scope=';
        $this->assertEqualsCanonicalizing(['Ikeja electrician'], $this->titles($this->get($base . 'local')));
        $this->assertEqualsCanonicalizing(['Remote NG support', 'Ikeja electrician'], $this->titles($this->get($base . 'national')));
        $this->assertEqualsCanonicalizing(['Remote NG support', 'Worldwide designer'], $this->titles($this->get($base . 'remote')));
        $this->assertEqualsCanonicalizing(['Worldwide designer'], $this->titles($this->get($base . 'international')));
        $this->assertNotContains('Nairobi analyst', $this->titles($this->get($base . 'all')), 'A Kenya-only role must not be shown to a Nigerian visitor');

        // The choice is remembered.
        $this->assertEqualsCanonicalizing(['Remote NG support', 'Worldwide designer'], $this->titles($this->get($base . 'remote')));
        $this->assertEqualsCanonicalizing(['Remote NG support', 'Worldwide designer'], $this->titles($this->get('/opportunities')));
    }

    // ------------------------------------------------------------ ranking & learning

    public function test_listings_shown_repeatedly_without_a_click_sink_below_fresh_ones()
    {
        $user = User::factory()->create(['discovery_country' => 'NG']);
        $stale = $this->job('Often ignored listing', ['published_at' => now()->subHours(2)]);
        $this->job('Never shown listing', ['published_at' => now()->subHours(2)]);

        DB::table('discovery_impressions')->insert([
            'visitor_key' => 'u:' . $user->id, 'listing_key' => 'job:' . $stale->id, 'shown_count' => 9,
            'last_shown_at' => now()->subHour(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $titles = $this->titles($this->actingAs($user)->get('/opportunities'));
        $this->assertSame('Never shown listing', $titles[0]);
    }

    public function test_page_views_record_impressions_once_per_half_hour()
    {
        $user = User::factory()->create(['discovery_country' => 'NG']);
        $job = $this->job('Counted listing');

        $this->actingAs($user)->get('/opportunities');
        $this->actingAs($user)->get('/opportunities');

        $this->assertSame(1, DB::table('discovery_impressions')->where('listing_key', 'job:' . $job->id)->value('shown_count'));
    }

    public function test_open_route_records_the_click_and_only_redirects_to_known_listings()
    {
        $user = User::factory()->create();
        $job = $this->job('Clickable listing');
        $candidate = OpportunityCandidate::create([
            'source_key' => 'test', 'reference' => 'r1', 'fingerprint' => 'f1', 'kind' => 'funding', 'title' => 'Grant', 'summary' => 'A grant',
            'source_url' => 'https://example.org/grant', 'status' => 'approved', 'worldwide' => true, 'checked_at' => now(), 'payload' => [],
        ]);

        $this->actingAs($user)->get("/opportunities/open/job/{$job->id}")->assertRedirect(route('jobs.show', $job));
        $this->assertSame(1, DB::table('discovery_impressions')->where('visitor_key', 'u:' . $user->id)->value('click_count'));

        // Funding opens on SwiftKudi, never on the source website.
        $this->get("/opportunities/open/opportunity/{$candidate->id}")->assertRedirect(route('funding.show', $candidate->id));
        $this->get('/opportunities/open/elsewhere/1')->assertNotFound();
        $candidate->update(['status' => 'rejected']);
        $this->get("/opportunities/open/opportunity/{$candidate->id}")->assertNotFound();
    }

    public function test_new_and_older_listings_are_labelled()
    {
        $this->job('Fresh listing', ['published_at' => now()->subHours(5)]);
        $this->job('Old listing', ['published_at' => now()->subDays(18)]);

        $this->get('/opportunities?country=NG')->assertSeeInOrder(['New', 'Fresh listing'])->assertSee('Older listing');
    }

    // ------------------------------------------------------------ tasks & alternatives

    public function test_member_tasks_appear_but_the_referral_programme_is_not_presented_as_a_task()
    {
        config(['niche.retired' => []]); // paid tasks are retired from the site; the code is still tested
        $owner = User::factory()->create();
        $base = ['user_id' => $owner->id, 'description' => 'Do the thing', 'is_active' => true, 'is_approved' => true, 'total_slots' => 10, 'completed_slots' => 0, 'worker_reward_per_task' => 150, 'budget' => 1500];
        Task::forceCreate($base + ['title' => 'Test our app and report bugs']);
        Task::forceCreate($base + ['title' => 'Referral Bonus - Earn for referrals', 'is_permanent_referral' => true]);

        $this->get('/opportunities?country=NG&type=paid-task')
            ->assertSee('Test our app and report bugs')
            ->assertSee('Reward ₦150 per completed task')
            ->assertDontSee('Referral Bonus - Earn for referrals');
    }

    public function test_thin_results_offer_real_alternatives()
    {
        $this->job('Only listing');

        $this->get('/opportunities?country=NG')
            ->assertSee('Other ways to move forward')
            ->assertSee('Offer your skills');
    }

    public function test_hire_view_lists_professionals_and_artisans_in_the_visitors_area()
    {
        $owner = User::factory()->create(['name' => 'Kemi Adeyemi']);
        $base = ['user_id' => $owner->id, 'description' => str_repeat('Quality work. ', 10), 'status' => 'active', 'listing_origin' => 'native', 'country_code' => 'NG', 'delivery_days' => 3];
        $designer = \App\Models\ProfessionalService::forceCreate(array_merge($base, ['title' => 'Logo and brand design', 'slug' => 'logo-design', 'price' => 25000, 'delivery_mode' => 'remote', 'provider_kind' => 'professional']));
        \App\Models\ProfessionalService::forceCreate(array_merge($base, ['title' => 'Tailoring in Ikeja', 'slug' => 'tailor-ikeja', 'price' => 0, 'delivery_mode' => 'local', 'city' => 'Ikeja', 'provider_kind' => 'artisan']));
        \App\Models\ProfessionalService::forceCreate(array_merge($base, ['title' => 'Plumber in Nairobi', 'slug' => 'plumber-nbo', 'price' => 0, 'delivery_mode' => 'local', 'country_code' => 'KE', 'provider_kind' => 'artisan']));
        $this->job('A job that must not appear here');

        $response = $this->get('/opportunities?country=NG&type=hire')->assertOk()
            ->assertSee('Professionals and artisans')
            ->assertSee('From ₦25,000 · 3-day delivery')
            ->assertSee('View and contact');
        $this->assertEqualsCanonicalizing(['Logo and brand design', 'Tailoring in Ikeja'], $this->titles($response));
        $this->assertEqualsCanonicalizing(['Tailoring in Ikeja'], $this->titles($this->get('/opportunities?country=NG&type=hire&scope=local')));

        $this->get("/opportunities/open/service/{$designer->id}")->assertRedirect(route('professional-services.show', $designer));
    }

    // ------------------------------------------------------------ saves

    public function test_members_save_any_listing_type_and_see_them_in_one_place()
    {
        $user = User::factory()->create();
        $job = $this->job('Saved job');
        $task = Task::forceCreate(['user_id' => User::factory()->create()->id, 'title' => 'Saved task', 'description' => 'x', 'is_active' => true, 'is_approved' => true, 'total_slots' => 5, 'completed_slots' => 0, 'budget' => 500]);

        $this->actingAs($user)->post("/saved/job/{$job->id}")->assertRedirect();
        $this->actingAs($user)->postJson("/saved/task/{$task->id}")->assertJson(['saved' => true]);

        $this->assertTrue(JobBookmark::where(['user_id' => $user->id, 'job_id' => $job->id])->exists(), 'Saved jobs use the existing job bookmarks');
        $this->assertTrue(SavedListing::where(['user_id' => $user->id, 'listing_type' => 'task', 'listing_id' => $task->id])->exists());

        $this->actingAs($user)->get('/saved')->assertOk()->assertSee('Saved job')->assertSee('Saved task');
        $this->actingAs($user)->get('/opportunities?country=NG')->assertSee('aria-pressed="true"', false);

        $this->actingAs($user)->postJson("/saved/task/{$task->id}")->assertJson(['saved' => false]);
        $this->assertFalse(SavedListing::where('user_id', $user->id)->exists());
    }

    public function test_guests_are_asked_to_sign_in_to_save()
    {
        $job = $this->job('Guest view');
        $this->post("/saved/job/{$job->id}")->assertRedirect(route('login'));
        $this->get('/opportunities?country=NG')->assertSee(route('login'), false);
    }

    // ------------------------------------------------------------ simplified pages

    public function test_header_shows_four_grouped_destinations_and_phone_tab_bar()
    {
        $html = $this->get('/opportunities')->assertOk()->getContent();

        foreach (['Find work', 'Hire', 'Funding', 'Earn more'] as $label) {
            $this->assertStringContainsString('>' . $label, $html);
        }
        $this->assertStringContainsString('skx-tabbar', $html);
        $this->assertStringNotContainsString('Explore all features →', $html);
    }

    public function test_landing_leads_with_find_work_hire_and_real_listings()
    {
        $this->get('/')->assertOk()
            ->assertSeeInOrder(['Find work you can apply to', route('opportunities.index'), route('jobs.index'), route('professionals.index'), route('funding.index')], false)
            ->assertDontSee('Why Businesses Choose SwiftKudi')
            ->assertDontSee('Digital products');
    }

    public function test_dashboard_shows_the_next_setup_step_until_done()
    {
        $user = User::factory()->create(['email_verified_at' => now(), 'account_type' => 'buyer', 'onboarding_completed' => true, 'buyer_onboarding_completed' => true]);

        $this->actingAs($user)->get('/dashboard')->assertOk()
            ->assertSee('Finish setting up')
            ->assertSee('Next:');
    }
}
