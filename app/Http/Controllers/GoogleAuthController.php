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

    public function callback(Request $request): JsonResponse
    {
        $expectedState = $request->session()->get('google_oauth_state');
        $state = $request->query('state');

        if (! is_string($expectedState) || ! is_string($state) || ! hash_equals($expectedState, $state)) {
            return response()->json([
                'connected' => false,
                'message' => 'Invalid Google OAuth state. Start the connection again.',
            ], 400);
        }

        $request->session()->forget('google_oauth_state');

        if ($request->filled('error')) {
            return response()->json([
                'connected' => false,
                'message' => 'Google OAuth authorization was denied or failed.',
                'error' => $request->query('error'),
            ], 400);
        }

        $code = $request->query('code');
        if (! is_string($code) || $code === '') {
            return response()->json([
                'connected' => false,
                'message' => 'Missing authorization code from Google.',
            ], 400);
        }

        try {
            $this->driveService->handleCallback($code);

            return response()->json([
                'connected' => true,
                'message' => 'Google Drive connected successfully. You can now call /api/drive/search.',
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'connected' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function status(): JsonResponse
    {
        return response()->json([
            'connected' => $this->driveService->isAuthenticated(),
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
