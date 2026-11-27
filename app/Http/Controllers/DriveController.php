<?php

namespace App\Http\Controllers;

use App\Services\GoogleDriveService;
use Google\Service\Exception as GoogleServiceException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

class DriveController extends Controller
{
    public function __construct(private readonly GoogleDriveService $driveService) {}

    public function search(Request $request): JsonResponse
    {
        $rawDomains = $request->input('domains');
        if (is_string($rawDomains)) {
            $parsedDomains = preg_split('/[\r\n,]+/', $rawDomains, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $request->merge(['domains' => $parsedDomains]);
        }

        $validated = $request->validate([
            'domains' => ['required', 'array', 'min:1'],
            'domains.*' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', Rule::in(['all', 'backlinks', 'overview'])],
            'status' => ['nullable', 'string', Rule::in(['all', 'found', 'partial', 'missing'])],
            'category' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $result = $this->driveService->searchDomains(
                domains: $validated['domains'],
                type: $validated['type'] ?? 'all',
                status: $validated['status'] ?? 'all',
                category: $validated['category'] ?? null,
            );

            return response()->json($result);
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 500);
        } catch (GoogleServiceException $e) {
            $status = $e->getCode();
            $httpStatus = ($status >= 400 && $status < 600) ? $status : 502;

            return response()->json([
                'message' => 'Failed to query Google Drive API.',
                'errors' => $e->getErrors(),
            ], $httpStatus);
        }
    }
}
