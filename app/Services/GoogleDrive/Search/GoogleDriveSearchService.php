<?php

namespace App\Services\GoogleDrive\Search;

use App\Models\DriveFile;
use App\Models\DriveSyncState;
use App\Services\GoogleDrive\Client\GoogleDriveClient;
use App\Services\GoogleDrive\Parsers\AhrefsFilenameParser;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class GoogleDriveSearchService
{
    private ?string $rootFolderId;

    public function __construct(
        private readonly GoogleDriveClient $client,
        private readonly GoogleDriveFolderResolver $folderResolver,
        private readonly AhrefsFilenameParser $parser,
        ?string $rootFolderId = null,
    ) {
        $this->rootFolderId = $rootFolderId ?? config('services.google_drive.root_folder_id');
    }

    public function sync(): void
    {
        if (empty($this->rootFolderId)) {
            throw new RuntimeException('GOOGLE_DRIVE_ROOT_FOLDER_ID is not configured.');
        }

        $this->ensureSynced((string) $this->rootFolderId);
    }

    public function searchDomains(
        array $domains,
        string $type = 'all',
        string $status = 'all',
        ?string $category = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
    ): array {
        if (empty($this->rootFolderId)) {
            throw new RuntimeException('GOOGLE_DRIVE_ROOT_FOLDER_ID is not configured.');
        }

        $rootFolderId = (string) $this->rootFolderId;
        $this->ensureSynced($rootFolderId, $category);

        $normalizedDomains = $this->parser->normalizeDomains($domains);
        $typesToScan = $type === 'all' ? ['backlinks', 'overview'] : [$type];

        $query = DriveFile::query()
            ->whereIn('domain', $normalizedDomains)
            ->whereIn('type', $typesToScan);

        if ($category !== null && trim($category) !== '') {
            $normalizedCategory = strtolower(trim($category));
            $query->whereRaw('LOWER(TRIM(category)) LIKE ?', ['%'.$normalizedCategory.'%']);
        }

        if ($dateFrom !== null) {
            $query->where('file_date', '>=', $dateFrom);
        }

        if ($dateTo !== null) {
            $query->where('file_date', '<=', $dateTo);
        }

        $latestFiles = [];
        foreach ($query->get() as $row) {
            $existing = $latestFiles[$row->domain][$row->type] ?? null;

            if ($existing === null || ($row->file_datetime ?? '') > ($existing['datetime'] ?? '')) {
                $latestFiles[$row->domain][$row->type] = [
                    'exists' => true,
                    'date' => $row->file_date,
                    'datetime' => $row->file_datetime,
                    'file_id' => $row->file_id,
                    'file_name' => $row->file_name,
                    'file_size' => $row->file_size,
                    'category' => $row->category,
                ];
            }
        }

        $results = [];
        foreach ($normalizedDomains as $domain) {
            $backlinks = $latestFiles[$domain]['backlinks'] ?? $this->emptyFileEntry();
            $overview = $latestFiles[$domain]['overview'] ?? $this->emptyFileEntry();
            $domainStatus = $this->resolveDomainStatus($type, $backlinks['exists'], $overview['exists']);

            if ($status !== 'all' && $domainStatus !== $status) {
                continue;
            }

            $entry = [
                'domain' => $domain,
                'status' => $domainStatus,
            ];

            if ($type === 'all' || $type === 'backlinks') {
                $entry['backlinks'] = $backlinks;
            }

            if ($type === 'all' || $type === 'overview') {
                $entry['overview'] = $overview;
            }

            $results[] = $entry;
        }

        return [
            'total' => count($results),
            'filters' => [
                'type' => $type,
                'status' => $status,
                'category' => $category !== '' ? $category : null,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'results' => $results,
        ];
    }

    private function ensureSynced(string $rootFolderId, ?string $category = null): void
    {
        $state = DriveSyncState::query()->where('root_folder_id', $rootFolderId)->first();

        if ($state === null || empty($state->page_token)) {
            $this->performFullSync($rootFolderId);

            return;
        }

        $folderMapChanged = $this->performIncrementalSync($state);

        if ($folderMapChanged) {
            $this->performFullSync($rootFolderId);

            return;
        }

        if ($category !== null && trim($category) !== '') {
            $normalizedCategory = strtolower(trim($category));
            $hasIndexedFiles = DriveFile::query()
                ->whereRaw('LOWER(TRIM(category)) LIKE ?', ['%'.$normalizedCategory.'%'])
                ->exists();

            if (! $hasIndexedFiles) {
                $this->performFullSync($rootFolderId);
            }
        }
    }

    private function performFullSync(string $rootFolderId): void
    {
        @set_time_limit(180);

        $startPageToken = $this->client->getStartPageToken();
        $folderMap = $this->folderResolver->getFolderMap($rootFolderId);

        DriveFile::query()->delete();

        if (! empty($folderMap)) {
            $queries = array_map(
                fn (string $folderId): string => "'".$this->client->escapeQueryValue($folderId)."' in parents and mimeType != '".GoogleDriveClient::FOLDER_MIME_TYPE."' and trashed = false",
                array_keys($folderMap),
            );

            $buffer = [];
            $now = now();

            $this->client->listFilesBatch(
                queries: $queries,
                concurrency: 10,
                onFile: function (array $file) use ($folderMap, &$buffer, $now): void {
                    $row = $this->buildDriveFileRow($file, $folderMap, $now);
                    if ($row === null) {
                        return;
                    }

                    $buffer[] = $row;
                    if (count($buffer) >= 500) {
                        $this->upsertRows($buffer);
                        $buffer = [];
                    }
                },
            );

            if (! empty($buffer)) {
                $this->upsertRows($buffer);
            }
        }

        DriveSyncState::query()->updateOrCreate(
            ['root_folder_id' => $rootFolderId],
            [
                'page_token' => $startPageToken,
                'folder_map' => $folderMap,
                'last_synced_at' => now(),
            ],
        );
    }

    private function performIncrementalSync(DriveSyncState $state): bool
    {
        $result = $this->client->listChanges((string) $state->page_token);
        $folderMap = is_array($state->folder_map) ? $state->folder_map : [];
        $folderMapChanged = false;
        $now = now();

        $toDelete = [];
        $toUpsert = [];

        foreach ($result['changes'] as $change) {
            $fileId = $change['file_id'];
            $file = $change['file'];

            if ($change['removed'] || $file === null || $file['trashed']) {
                $toDelete[] = $fileId;
                if (isset($folderMap[$fileId])) {
                    unset($folderMap[$fileId]);
                    $folderMapChanged = true;
                }

                continue;
            }

            if ($file['mimeType'] === GoogleDriveClient::FOLDER_MIME_TYPE) {
                $parentMeta = $this->matchParentFolder($file['parents'], $folderMap);
                if ($parentMeta !== null) {
                    $category = $parentMeta['category'] === 'Root' ? $file['name'] : $parentMeta['category'];
                    $type = $this->folderResolver->detectFolderType($file['name']) ?? $parentMeta['type'];
                    $folderMap[$file['id']] = [
                        'category' => $category,
                        'type' => $type,
                    ];
                    $folderMapChanged = true;
                }

                continue;
            }

            $row = $this->buildDriveFileRow($file, $folderMap, $now);
            if ($row !== null) {
                $toUpsert[] = $row;
            }
        }

        if (! empty($toDelete)) {
            foreach (array_chunk($toDelete, 500) as $chunk) {
                DriveFile::query()->whereIn('file_id', $chunk)->delete();
            }
        }

        if (! empty($toUpsert)) {
            foreach (array_chunk($toUpsert, 500) as $chunk) {
                $this->upsertRows($chunk);
            }
        }

        $state->update([
            'page_token' => $result['newStartPageToken'],
            'folder_map' => $folderMapChanged ? $folderMap : $state->folder_map,
            'last_synced_at' => now(),
        ]);

        return $folderMapChanged;
    }

    private function buildDriveFileRow(array $file, array $folderMap, mixed $now): ?array
    {
        if (! str_ends_with(strtolower($file['name']), '.csv')) {
            return null;
        }

        $matchedFolder = $this->matchParentFolder($file['parents'], $folderMap);
        if ($matchedFolder === null) {
            return null;
        }

        $detectedType = $this->parser->detectTypeFromName($file['name']) ?? $matchedFolder['type'];
        if ($detectedType === null) {
            return null;
        }

        $parsed = $this->parser->parse($file['name'], $detectedType);
        if ($parsed === null) {
            Log::warning('Skipped unrecognized Ahrefs Drive filename.', [
                'category' => $matchedFolder['category'],
                'type' => $detectedType,
                'file_name' => $file['name'],
                'file_id' => $file['id'],
            ]);

            return null;
        }

        return [
            'file_id' => $file['id'],
            'domain' => $parsed['domain'],
            'type' => $detectedType,
            'category' => $matchedFolder['category'],
            'file_name' => $file['name'],
            'file_size' => $file['size'] ?? null,
            'file_date' => $parsed['date'],
            'file_datetime' => $parsed['datetime'],
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function matchParentFolder(array $parents, array $folderMap): ?array
    {
        foreach ($parents as $parentId) {
            if (isset($folderMap[$parentId])) {
                return $folderMap[$parentId];
            }
        }

        return null;
    }

    private function upsertRows(array $rows): void
    {
        DriveFile::query()->upsert(
            $rows,
            ['file_id'],
            ['domain', 'type', 'category', 'file_name', 'file_size', 'file_date', 'file_datetime', 'updated_at'],
        );
    }

    private function resolveDomainStatus(string $type, bool $hasBacklinks, bool $hasOverview): string
    {
        if ($type === 'backlinks') {
            return $hasBacklinks ? 'found' : 'missing';
        }

        if ($type === 'overview') {
            return $hasOverview ? 'found' : 'missing';
        }

        if ($hasBacklinks && $hasOverview) {
            return 'found';
        }

        if ($hasBacklinks || $hasOverview) {
            return 'partial';
        }

        return 'missing';
    }

    private function emptyFileEntry(): array
    {
        return [
            'exists' => false,
            'date' => null,
            'datetime' => null,
            'file_id' => null,
            'file_name' => null,
            'category' => null,
        ];
    }
}
