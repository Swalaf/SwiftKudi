<?php

namespace App\Http\Controllers;

/** Practical guides (config/guides.php) at /guides and /guides/{slug}. */
class GuideController extends Controller
{
    public function index()
    {
        return view('guides.index', ['guides' => config('guides', [])]);
    }

    public function show(string $slug)
    {
        $guide = config('guides.' . $slug);
        abort_unless(is_array($guide), 404);

        return view('guides.show', ['slug' => $slug, 'guide' => $guide, 'others' => collect(config('guides'))->except($slug)->take(3)]);
    }
}
