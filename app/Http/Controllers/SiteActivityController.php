<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** The "a person is here" ping sent once per session by MeasureSiteActivity's script. */
class SiteActivityController extends Controller
{
    public function seen(Request $request)
    {
        $hash = hash_hmac('sha256', $request->session()->getId(), config('app.key'));
        DB::table('site_activity_events')->where('visitor_hash', $hash)
            ->where('created_at', '>=', now()->subHours(6))->update(['is_human' => true]);
        $request->session()->put('activity_human', true);

        return response()->noContent();
    }
}
