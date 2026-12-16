<?php

namespace App\Http\Controllers;

/** A fresh security token for pages left open a while (used by public/js/ui-feedback.js). */
class CsrfTokenController extends Controller
{
    public function __invoke()
    {
        return response()->json(['token' => csrf_token()])->header('Cache-Control', 'no-store');
    }
}
