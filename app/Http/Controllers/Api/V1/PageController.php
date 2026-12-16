<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Cache;

/**
 * Legal pages for the app's native reader: the website's own Blade content turned into simple
 * blocks (h1/h2/h3/p/li), so the text never drifts from swiftkudi.com.
 */
class PageController extends Controller
{
    private const PAGES = ['terms' => 'legal.terms', 'privacy' => 'legal.privacy'];

    public function show(string $slug)
    {
        abort_unless(isset(self::PAGES[$slug]), 404);

        $blocks = Cache::remember("api:page:$slug:" . filemtime(resource_path('views/' . str_replace('.', '/', self::PAGES[$slug]) . '.blade.php')), now()->addDay(), function () use ($slug) {
            // The site layout expects $errors (shared by web middleware); give it an empty bag.
            $html = view(self::PAGES[$slug])->with('errors', new \Illuminate\Support\ViewErrorBag())->renderSections()['content'] ?? '';
            $dom = new \DOMDocument();
            libxml_use_internal_errors(true);
            $dom->loadHTML('<?xml encoding="utf-8"?><div>' . $html . '</div>');
            libxml_clear_errors();
            $out = [];
            foreach ((new \DOMXPath($dom))->query('//h1|//h2|//h3|//p|//li') as $node) {
                $text = trim(preg_replace('/\s+/u', ' ', $node->textContent));
                if ($text !== '') {
                    $out[] = ['type' => $node->nodeName, 'text' => $text];
                }
            }

            return $out;
        });

        return response()->json(['data' => ['slug' => $slug, 'blocks' => $blocks]]);
    }
}
