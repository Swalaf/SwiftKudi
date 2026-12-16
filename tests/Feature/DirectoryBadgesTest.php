<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DirectoryBadgesTest extends TestCase
{
    use RefreshDatabase;

    private const LINKS = [
        'https://dailypings.com/p/swiftkudi',
        'https://findly.tools/swiftkudi?utm_source=swiftkudi',
        'https://huzzler.so/products/vYso48UEC4/swiftkudi?utm_source=huzzler_product_website&amp;utm_medium=badge&amp;utm_campaign=free_listing',
        'https://www.showmysites.com',
        'https://startupfa.me/s/swiftkudi?utm_source=swiftkudi.com',
        'https://twelve.tools',
        'https://launchnest.io/p/swiftkudi',
        'https://tooldirs.com',
        'https://uno.directory',
    ];

    public function test_badges_show_on_the_homepage_with_exact_links()
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('Featured on', $html);
        foreach (self::LINKS as $link) {
            $this->assertStringContainsString('href="'.$link.'"', $html);
        }
        // Startup Fame's checker wants a plain link to its homepage and its own badge image.
        $this->assertStringContainsString('<a href="https://startupfa.me">Startup Fame</a>', $html);
        $this->assertStringContainsString('src="https://startupfa.me/badges/featured-badge.webp"', $html);
        $this->assertStringNotContainsString('nofollow', substr($html, strpos($html, 'skf-badges')));
    }

    public function test_badges_are_not_on_other_pages()
    {
        $this->assertStringNotContainsString('dailypings.com', $this->get('/copyright')->getContent());
    }
}
