<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class AccessKeyController extends Controller
{
    public const REMEMBER_COOKIE = 'access_key_remember';

    public const REMEMBER_MINUTES = 43200; // 30 days

    public static function rememberToken(): string
    {
        return hash_hmac('sha256', (string) config('app.access_key'), (string) config('app.key'));
    }

    public static function hasValidRememberCookie(Request $request): bool
    {
        $cookie = $request->cookie(self::REMEMBER_COOKIE);

        return is_string($cookie) && $cookie !== '' && hash_equals(self::rememberToken(), $cookie);
    }

    /**
     * Show the access key login form.
     */
    public function showLogin(Request $request)
    {
        if (session('authenticated') || self::hasValidRememberCookie($request)) {
            session(['authenticated' => true]);

            return redirect()->intended('/');
        }

        return view('pages.login');
    }

    /**
     * Handle the access key login attempt.
     */
    public function login(Request $request)
    {
        $request->validate([
            'access_key' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $validKey = config('app.access_key');

        if ($request->input('access_key') === $validKey) {
            session(['authenticated' => true]);

            if ($request->boolean('remember')) {
                Cookie::queue(cookie(
                    self::REMEMBER_COOKIE,
                    self::rememberToken(),
                    self::REMEMBER_MINUTES,
                    '/',
                    null,
                    $request->isSecure(),
                    true,
                    false,
                    'lax'
                ));
            } else {
                Cookie::queue(Cookie::forget(self::REMEMBER_COOKIE));
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'authenticated' => true,
                    'message' => 'Login successful.',
                ]);
            }

            return redirect()->intended(route('dashboard'));
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'authenticated' => false,
                'message' => 'Invalid access key. Please try again.',
            ], 401);
        }

        return back()
            ->withErrors(['access_key' => 'Invalid access key. Please try again.'])
            ->withInput();
    }

    /**
     * Log the user out.
     */
    public function logout(Request $request)
    {
        $request->session()->forget('authenticated');

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'authenticated' => false,
                'message' => 'Logged out.',
            ]);
        }

        return redirect()->route('login');
    }
}
