<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SiteReview;
use Illuminate\Http\Request;

/**
 * Member reviews of SwiftKudi for the app: the same reviews as /reviews on the website.
 * Only approved reviews are listed; a member's own review is sent back for approval on every edit.
 */
class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $reviews = SiteReview::query()->approved()->with('user:id,name')->latest('approved_at')->paginate(20);
        $summary = SiteReview::summary();

        return response()->json([
            'data' => $reviews->getCollection()->map(fn ($r) => $this->item($r))->values(),
            'meta' => [
                'current_page' => $reviews->currentPage(),
                'last_page' => $reviews->lastPage(),
                'total' => $reviews->total(),
            ],
            'summary' => ['count' => $summary['count'], 'average' => $summary['average']],
            'roles' => SiteReview::ROLES,
            'web_url' => route('reviews.index'),
        ]);
    }

    public function mine(Request $request)
    {
        $review = SiteReview::where('user_id', $request->user()->id)->first();

        return response()->json(['data' => $review ? $this->own($review) : null, 'roles' => SiteReview::ROLES]);
    }

    public function store(Request $request)
    {
        $review = SiteReview::submit($request->user()->id, $request->validate(SiteReview::rules()));

        return response()->json([
            'data' => $this->own($review->fresh()),
            'message' => 'Thank you! Your review will appear once our team has checked it.',
        ], 201);
    }

    private function item(SiteReview $r): array
    {
        return [
            'id' => $r->id,
            'rating' => $r->rating,
            'comment' => $r->comment,
            'role' => $r->role,
            'role_label' => $r->role_label,
            'author_name' => $r->author_name,
            'approved_at' => optional($r->approved_at)->toIso8601String(),
        ];
    }

    private function own(SiteReview $r): array
    {
        return [
            'rating' => $r->rating,
            'comment' => $r->comment,
            'role' => $r->role,
            'status' => $r->status, // pending, approved or hidden
            'updated_at' => optional($r->updated_at)->toIso8601String(),
        ];
    }
}
