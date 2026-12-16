<?php

namespace App\Http\Controllers;

use App\Models\Promotion;

/** Counts a click on a promotion, then sends the visitor to the advertiser's own page. */
class PromotionClickController extends Controller
{
    public function __invoke(Promotion $promotion)
    {
        abort_unless($promotion->is_active && str_starts_with(strtolower($promotion->url), 'https://'), 404);
        Promotion::whereKey($promotion->id)->increment('clicks');

        return redirect()->away($promotion->url);
    }
}
