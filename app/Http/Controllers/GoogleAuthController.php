<?php

namespace App\Http\Controllers;

use App\Services\GoogleDrive\GoogleDriveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;

class GoogleAuthController extends Controller
{
    public function __construct(private readonly GoogleDriveService $driveService) {}

    public function redirect(Request $request): RedirectResponse
    {
        $state = Str::random(40);
        $url = $this->driveService->getAuthUrl($state);
        $request->session()->put('google_oauth_state', $state);

        return redirect()->away($url);
    }

    public function callback(Request $request): RedirectResponse
    {
        $expectedState = $request->session()->get('google_oauth_state');
        $state = $request->query('state');

        if (! is_string($expectedState) || ! is_string($state) || ! hash_equals($expectedState, $state)) {
            return redirect()
                ->route('settings', ['tab' => 'google'])
                ->with('google_error', 'Invalid Google OAuth state. Please try connecting again.');
        }

        $request->session()->forget('google_oauth_state');

        if ($request->filled('error')) {
            return redirect()
                ->route('settings', ['tab' => 'google'])
                ->with('google_error', 'Google OAuth authorization was denied or failed.');
        }

        $code = $request->query('code');
        if (! is_string($code) || $code === '') {
            return redirect()
                ->route('settings', ['tab' => 'google'])
                ->with('google_error', 'Missing authorization code from Google.');
        }

        try {
            $this->driveService->handleCallback($code);

            return redirect()
                ->route('settings', ['tab' => 'google'])
                ->with('google_status', 'Google Drive connected successfully.');
        } catch (RuntimeException $e) {
            return redirect()
                ->route('settings', ['tab' => 'google'])
                ->with('google_error', $e->getMessage());
        }
    }

    public function status(): JsonResponse
    {
        $connected = $this->driveService->isAuthenticated();

        return response()->json([
            'connected' => $connected,
            'account' => $connected ? $this->driveService->getConnectedAccount() : null,
        ]);
    }

    public function disconnect(): JsonResponse
    {
        $this->driveService->disconnect();

        return response()->json([
            'connected' => false,
            'message' => 'Google Drive disconnected.',
        ]);
    }
}
