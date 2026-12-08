<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DriveFile;
use App\Models\DriveSyncState;
use App\Services\GoogleDrive\GoogleDriveService;
use Google\Service\Exception as GoogleServiceException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DriveController extends Controller
{
    public function __construct(private readonly GoogleDriveService $driveService) {}

    public function categories(): JsonResponse
    {
        $fromDrive = [];
        try {
            if ($this->driveService->isAuthenticated()) {
                $fromDrive = $this->driveService->listCategoryFolders();
            }
        } catch (\Throwable) {
            // Fall back to already-synced local categories if Drive API fails
        }

        $fromFiles = DriveFile::query()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->where('category', '!=', 'Root')
            ->distinct()
            ->pluck('category')
            ->all();

        $fromFolders = [];
        foreach (DriveSyncState::query()->pluck('folder_map') as $folderMap) {
            if (! is_array($folderMap)) {
                continue;
            }
            foreach ($folderMap as $meta) {
                $cat = is_array($meta) ? ($meta['category'] ?? null) : null;
                if (is_string($cat) && $cat !== '' && $cat !== 'Root') {
                    $fromFolders[] = $cat;
                }
            }
        }

        $categories = array_values(array_unique(array_merge($fromDrive, $fromFiles, $fromFolders)));
        sort($categories, SORT_NATURAL | SORT_FLAG_CASE);

        return response()->json([
            'categories' => $categories,
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $validated = $this->validateDomainRequest($request, [
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['bail', 'nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        try {
            $result = $this->driveService->searchDomains(
                domains: $validated['domains'],
                type: $validated['type'] ?? 'all',
                status: $validated['status'] ?? 'all',
                category: $validated['category'] ?? null,
                dateFrom: $validated['date_from'] ?? null,
                dateTo: $validated['date_to'] ?? null,
            );

            if (isset($validated['page']) || isset($validated['per_page'])) {
                $page = (int) ($validated['page'] ?? 1);
                $perPage = (int) ($validated['per_page'] ?? 25);
                $lastPage = max(1, (int) ceil($result['total'] / $perPage));

                $result['results'] = $page <= $lastPage
                    ? array_slice($result['results'], ($page - 1) * $perPage, $perPage)
                    : [];
                $result['pagination'] = [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'last_page' => $lastPage,
                    'has_more_pages' => $page < $lastPage,
                ];
            }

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

    public function export(Request $request): BinaryFileResponse|JsonResponse
    {
        $validated = $this->validateDomainRequest($request);

        try {
            $timezone = $validated['timezone'] ?? $request->header('X-Timezone');
            if ($timezone !== null && ! in_array($timezone, timezone_identifiers_list(), true)) {
                $timezone = null;
            }

            $export = $this->driveService->exportDomainsZip(
                domains: $validated['domains'],
                type: $validated['type'] ?? 'all',
                status: $validated['status'] ?? 'all',
                category: $validated['category'] ?? null,
                timezone: $timezone,
            );

            return response()
                ->download($export['path'], $export['filename'], ['Content-Type' => 'application/zip'])
                ->deleteFileAfterSend(true);
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 404);
        } catch (GoogleServiceException $e) {
            $status = $e->getCode();
            $httpStatus = ($status >= 400 && $status < 600) ? $status : 502;

            return response()->json([
                'message' => 'Failed to export files from Google Drive API.',
                'errors' => $e->getErrors(),
            ], $httpStatus);
        }
    }

    public function exportStream(Request $request): StreamedResponse|JsonResponse
    {
        $validated = $this->validateDomainRequest($request);

        try {
            $timezone = $validated['timezone'] ?? $request->header('X-Timezone');
            if ($timezone !== null && ! in_array($timezone, timezone_identifiers_list(), true)) {
                $timezone = null;
            }

            $prepared = $this->driveService->prepareStreamDomainsZip(
                domains: $validated['domains'],
                type: $validated['type'] ?? 'all',
                status: $validated['status'] ?? 'all',
                category: $validated['category'] ?? null,
                timezone: $timezone,
            );

            $headers = [
                'Content-Type' => 'application/zip',
                'Content-Disposition' => 'attachment; filename="'.$prepared['filename'].'"',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'X-Accel-Buffering' => 'no',
            ];

            if (! empty($prepared['content_length'])) {
                $headers['Content-Length'] = (string) $prepared['content_length'];
            }

            return response()->stream($prepared['stream'], 200, $headers);
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 404);
        } catch (GoogleServiceException $e) {
            $status = $e->getCode();
            $httpStatus = ($status >= 400 && $status < 600) ? $status : 502;

            return response()->json([
                'message' => 'Failed to export files from Google Drive API.',
                'errors' => $e->getErrors(),
            ], $httpStatus);
        }
    }

    /**
     * @param  array<string, list<string>>  $additionalRules
     */
    private function validateDomainRequest(Request $request, array $additionalRules = []): array
    {
        $rawDomains = $request->input('domains');
        if (is_string($rawDomains)) {
            $parsedDomains = preg_split('/[\r\n,]+/', $rawDomains, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $request->merge(['domains' => $parsedDomains]);
        }

        return $request->validate([
            'domains' => ['required', 'array', 'min:1'],
            'domains.*' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', Rule::in(['all', 'backlinks', 'overview'])],
            'status' => ['nullable', 'string', Rule::in(['all', 'found', 'partial', 'missing'])],
            'category' => ['nullable', 'string', 'max:100'],
            'timezone' => ['nullable', 'string', 'timezone:all'],
            ...$additionalRules,
        ]);
    }
}
