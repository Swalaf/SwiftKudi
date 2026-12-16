<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Permanently redirects retired sections (config/niche.php) so links and Google rankings carry over. */
class RetiredSections
{
    public function handle(Request $request, Closure $next)
    {
        $first = explode('/', trim($request->path(), '/'))[0] ?? '';
        $target = config('niche.retired.'.$first);
        if ($first === '' || !$target) {
            return $next($request);
        }

        [$route, $params] = $target;
        if ($request->filled('q')) {
            $params['q'] = mb_substr((string) $request->query('q'), 0, 120);
        }

        return redirect()->route($route, $params, $request->isMethod('GET') || $request->isMethod('HEAD') ? 301 : 303);
    }
}
