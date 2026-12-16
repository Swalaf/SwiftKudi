<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Session\TokenMismatchException;
use Throwable;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Validation\ValidationException;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        // Gracefully handle oversized POST uploads (PHP limits like upload_max_filesize/post_max_size)
        $this->renderable(function (PostTooLargeException $e, $request) {
            $max = ini_get('upload_max_filesize') ?: 'unknown';

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => "Uploaded file is too large. Max allowed: {$max}",
                ], 413);
            }

            return redirect()->back()->withInput()->with('error', "Uploaded file is too large. Max allowed: {$max}");
        });

        // A page left open too long (or restored with Back) sends an old security token. Laravel 8
        // turns that into a plain 419 before TokenMismatchException callbacks run, which showed
        // members a bare "CSRF token mismatch." Catch the 419 itself: background requests get a
        // fresh token to retry with (public/js/ui-feedback.js does it automatically), normal forms
        // go back to the same page with what was typed, ready to press the button again.
        $stale = function ($request) {
            $request->session()->regenerateToken();
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'This page had been open a while. Please press the button again.',
                    'csrf_token' => csrf_token(),
                ], 419);
            }
            // Back to the form page as a fresh GET (e.g. POST /login goes back to GET /login).
            return redirect()->to(url()->previous() ?: url('/'))
                ->withInput($request->except(['password', 'password_confirmation', '_token']))
                ->with('status', 'This page had been open a while, so we refreshed it. Please press the button again.');
        };
        $this->renderable(fn (TokenMismatchException $e, $request) => $stale($request));
        $this->renderable(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, $request) use ($stale) {
            return $e->getStatusCode() === 419 ? $stale($request) : null;
        });

        // Opening a button-only address (e.g. after signing in, the browser reopens the last POST URL,
        // or a refresh/bookmark) used to show "405 Method Not Allowed". Send the visitor to the nearest
        // page above it instead: /admin/settings/test-gateway/stripe -> /admin/settings.
        $this->renderable(function (\Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException $e, $request) {
            if (!$request->isMethod('GET') || $request->expectsJson()) {
                return null;
            }
            $segments = array_values(array_filter(explode('/', $request->path())));
            while (array_pop($segments) !== null) {
                $path = '/' . implode('/', $segments);
                try {
                    $route = app('router')->getRoutes()->match(\Illuminate\Http\Request::create($path, 'GET'));
                    if (!str_contains($route->uri(), '{')) {
                        return redirect($path)->with('info', 'That action runs from a button. Please use the button on this page.');
                    }
                } catch (\Throwable $notFound) {
                    // keep walking up
                }
            }

            return redirect('/');
        });

        // Return user-friendly validation details for all JSON form submissions.
        $this->renderable(function (ValidationException $e, $request) {
            if (!$request->expectsJson()) {
                return null;
            }

            $errors = $e->errors();
            $errorList = [];

            foreach ($errors as $field => $messages) {
                $label = ucwords(str_replace('_', ' ', $field));
                $firstMessage = $messages[0] ?? 'This field is invalid.';
                $errorList[] = "{$label}: {$firstMessage}";
            }

            $summary = count($errorList) > 0
                ? 'Please correct the highlighted fields and submit again.'
                : 'Some submitted data is invalid. Please review the form and try again.';

            return response()->json([
                'success' => false,
                'message' => $summary,
                'errors' => $errors,
                'error_list' => $errorList,
            ], 422);
        });
    }
}
