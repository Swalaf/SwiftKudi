<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SiteReviewController extends Controller
{
    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), SiteReview::STATUSES, true) ? $request->query('status') : 'pending';

        return view('admin.site-reviews', [
            'status' => $status,
            'reviews' => SiteReview::query()->where('status', $status)->with('user:id,name,email')->latest()->paginate(30)->withQueryString(),
            'counts' => SiteReview::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function moderate(Request $request, SiteReview $review): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['approved', 'hidden'])]]);
        $review->update(['status' => $data['status'], 'approved_at' => $data['status'] === 'approved' ? now() : null]);

        return back()->with('success', $data['status'] === 'approved' ? 'Review approved and now public.' : 'Review hidden.');
    }
}
