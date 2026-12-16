<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Admin accounts are not members: signed in as an admin, every member-only page or action
 * (dashboard, onboarding, applying, posting, wallet, profile…) sends you to the admin panel.
 * Public pages stay viewable so admins can check what visitors see.
 */
class AdminOnlyArea
{
    private const ALLOWED = ['logout', 'activity.seen', 'notifications.feed'];

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $route = $request->route();
        if (!$user || !$user->is_admin || !$route || is_string($route) || str_starts_with($request->path(), 'admin') || in_array($route->getName(), self::ALLOWED, true)
            // Admins answer support chats from the admin support inbox, which opens the shared chat pages.
            || str_starts_with((string) $route->getName(), 'chat.')) {
            return $next($request);
        }
        $middleware = $route->gatherMiddleware();
        $adminRoute = in_array('admin', $middleware, true) || in_array(EnsureAdmin::class, $middleware, true) || str_starts_with((string) $route->getName(), 'admin.');
        $memberOnly = collect($middleware)->contains(fn ($m) => is_string($m) && ($m === 'auth' || str_starts_with($m, 'auth:') || $m === Authenticate::class));
        if ($adminRoute || !$memberOnly) {
            return $next($request);
        }
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Admin accounts use the admin panel only.'], 403);
        }

        return redirect()->route('admin.index')->with('info', 'Admin accounts use the admin panel only. Member features are for member accounts.');
    }
}
