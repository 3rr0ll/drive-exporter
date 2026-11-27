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
            return redirect()->intended('/');
        }

        return back()
            ->withErrors(['access_key' => 'Invalid access key. Please try again.'])
            ->withInput();
    }

    /**
     * Verify an access key via JSON API (e.g. for Postman).
     */
    public function verify(Request $request)
    {
        $validated = $request->validate([
            'access_key' => ['required', 'string'],
        ]);

        $validKey = config('app.access_key');

        if (! empty($validKey) && hash_equals($validKey, $validated['access_key'])) {
            return response()->json([
                'authenticated' => true,
                'message' => 'Access key is valid.',
            ]);
        }

        return response()->json([
            'authenticated' => false,
            'message' => 'Invalid access key.',
        ], 401);
    }

    /**
     * Log the user out.
     */
    public function logout(Request $request)
    {
        $request->session()->forget('authenticated');
        return redirect()->route('login');
    }
}
