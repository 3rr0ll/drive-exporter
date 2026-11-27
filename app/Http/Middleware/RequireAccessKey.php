<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireAccessKey
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $validKey = config('app.access_key');
        $headerKey = $request->header('X-Access-Key');

        $hasValidHeader = ! empty($validKey)
            && is_string($headerKey)
            && hash_equals($validKey, $headerKey);

        if (! session('authenticated') && ! $hasValidHeader) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Unauthorized. Provide a valid X-Access-Key header.',
                ], 401);
            }

            return redirect()->route('login');
        }

        return $next($request);
    }
}
