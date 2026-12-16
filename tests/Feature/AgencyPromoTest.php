<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgencyPromoTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_show_the_banner_and_whatsapp_button(): void
    {
        foreach (['/', '/jobs', '/support', '/login', '/register', '/forgot-password', '/download'] as $path) {
            $this->get($path)->assertOk()
                ->assertSee('sk-agency', false)
                ->assertSee('sk-wa-fab', false)
                ->assertSee('https://wa.me/2347011401387?text=', false);
        }
    }

    public function test_footer_links_the_android_download_and_support_chat(): void
    {
        $this->get('/')->assertSee(route('app.download'), false)->assertSee(route('support.chat'), false)->assertSee('sm-credit', false);
    }
}
