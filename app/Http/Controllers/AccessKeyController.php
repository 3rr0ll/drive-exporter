<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AccessKeyController extends Controller
{
    /**
     * Show the access key login form.
     */
    public function showLogin()
    {
        if (session('authenticated')) {
            return redirect()->intended('/');
        }

        return view('auth.login');
    }

    /**
     * Handle the access key login attempt.
     */
    public function login(Request $request)
    {
        $request->validate([
            'access_key' => ['required', 'string'],
        ]);

        $validKey = config('app.access_key');

        if ($request->input('access_key') === $validKey) {
            session(['authenticated' => true]);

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
