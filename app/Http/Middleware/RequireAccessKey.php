<?php

namespace App\Http\Middleware;

use App\Http\Controllers\AccessKeyController;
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
        if (! session('authenticated')) {
            if (AccessKeyController::hasValidRememberCookie($request)) {
                session(['authenticated' => true]);

                return $next($request);
            }

            if ($request->is('api/*')) {
                return response()->json(['message' => 'Sign in with your access key.'], 401);
            }

            return redirect()->route('login');
        }

        return $next($request);
    }
}
