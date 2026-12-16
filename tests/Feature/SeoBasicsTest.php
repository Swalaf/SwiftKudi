<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoBasicsTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_has_share_image_organisation_data_and_clean_titles()
    {
        $this->get('/')->assertOk()
            ->assertSee(asset('og-share.jpg'), false)
            ->assertSee('"@type":"Organization"', false)
            ->assertDontSee('&amp;amp;', false);
    }

    public function test_robots_file_points_to_the_sitemap_and_hides_private_areas()
    {
        $robots = file_get_contents(public_path('robots.txt'));
        $this->assertStringContainsString('Sitemap: https://swiftkudi.com/sitemap.xml', $robots);
        $this->assertStringContainsString('Disallow: /admin', $robots);
    }

    public function test_owner_pastes_the_search_console_tag_and_the_site_is_installable()
    {
        $admin = \App\Models\User::factory()->create(['is_admin' => true]);
        $fields = [];
        foreach (\App\Http\Controllers\Admin\GrowthSettingsController::FIELDS as $key => $field) {
            $fields[$key] = $field[2] === 'boolean' ? ($field[3] === 'true' ? '1' : null) : $field[3];
        }
        $fields['google_site_verification'] = '<meta name="google-site-verification" content="abc123-XYZ_9longer-token-0001" />';
        $this->actingAs($admin)->put(route('admin.growth-settings.update'), array_filter($fields, fn ($v) => $v !== null))->assertSessionHasNoErrors();

        auth()->logout();
        $this->get('/')->assertOk()
            ->assertSee('<meta name="google-site-verification" content="abc123-XYZ_9longer-token-0001">', false)
            ->assertSee('rel="manifest"', false);
        $this->assertFileExists(public_path('icons/icon-512.png'));
    }
}
