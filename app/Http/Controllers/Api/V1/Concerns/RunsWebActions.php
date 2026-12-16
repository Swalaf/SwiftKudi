<?php

namespace App\Http\Controllers\Api\V1\Concerns;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Run one of the website's own controller actions for an API (token) member, so the app gets
 * exactly the website's rules, fees and side effects instead of a re-implementation.
 * The web action sees this member as Auth::user() and a throwaway in-memory session.
 */
trait RunsWebActions
{
    protected function asWebMember(Request $request): void
    {
        Auth::guard('web')->setUser($request->user());
        $request->setLaravelSession(app('session')->driver('array'));
    }

    /**
     * Turn the web action's redirect into JSON: an external redirect is a Paystack checkout
     * (authorization_url); flash messages become message / error.
     */
    protected function webResult(Request $request, Response $response): array
    {
        $session = $request->session();
        $out = array_filter([
            'message' => $session->get('success') ?? $session->get('info'),
            'error' => $session->get('error'),
        ]);
        if ($response instanceof RedirectResponse && !str_starts_with($response->getTargetUrl(), url('/'))) {
            $out['authorization_url'] = $response->getTargetUrl();
        }

        return $out;
    }
}
