<?php

namespace App\Http\Controllers;

use App\Models\SiteReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SiteReviewController extends Controller
{
    public function index(): View
    {
        $reviews = SiteReview::query()->approved()->with('user:id,name')->latest('approved_at')->paginate(20);

        return view('reviews.index', [
            'reviews' => $reviews,
            'summary' => SiteReview::summary(),
            'mine' => auth()->check() ? SiteReview::where('user_id', auth()->id())->first() : null,
        ]);
    }

    public function create(Request $request): View
    {
        return view('reviews.create', ['review' => SiteReview::where('user_id', $request->user()->id)->first()]);
    }

    public function store(Request $request): RedirectResponse
    {
        SiteReview::submit($request->user()->id, $request->validate(SiteReview::rules()));

        return redirect()->route('reviews.index')->with('success', 'Thank you! Your review will appear once our team has checked it.');
    }
}
