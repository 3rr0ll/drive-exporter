<?php

namespace App\Services\GoogleDrive\Search;

use App\Services\GoogleDrive\Client\GoogleDriveClient;

class GoogleDriveFolderResolver
{
    public function __construct(
        private readonly GoogleDriveClient $client,
    ) {}

    public function getFolderMap(string $rootFolderId, ?string $category = null): array
    {
        $map = [
            $rootFolderId => [
                'category' => 'Root',
                'type' => null,
            ],
        ];

        $rootSubfolders = $this->listSubfoldersBatch([$rootFolderId]);
        $currentLevel = [];

        foreach ($rootSubfolders as $categoryFolder) {
            $categoryName = $categoryFolder['name'];

            if ($category !== null && $category !== '' && strcasecmp($categoryName, $category) !== 0) {
                continue;
            }

            $initialType = $this->detectFolderType($categoryName);
            $map[$categoryFolder['id']] = [
                'category' => $categoryName,
                'type' => $initialType,
            ];

            $currentLevel[$categoryFolder['id']] = [
                'category' => $categoryName,
                'type' => $initialType,
            ];
        }

        if ($category !== null && $category !== '') {
            unset($map[$rootFolderId]);
        }

        while (! empty($currentLevel)) {
            $subfolders = $this->listSubfoldersBatch(array_keys($currentLevel));
            $nextLevel = [];

            foreach ($subfolders as $folder) {
                $parentMeta = null;
                foreach ($folder['parents'] as $parentId) {
                    if (isset($currentLevel[$parentId])) {
                        $parentMeta = $currentLevel[$parentId];
                        break;
                    }
                }

                if ($parentMeta === null || isset($map[$folder['id']])) {
                    continue;
                }

                $type = $this->detectFolderType($folder['name']) ?? $parentMeta['type'];
                $meta = [
                    'category' => $parentMeta['category'],
                    'type' => $type,
                ];

                $map[$folder['id']] = $meta;
                $nextLevel[$folder['id']] = $meta;
            }

            $currentLevel = $nextLevel;
        }

        return $map;
    }

    public function detectFolderType(string $folderName): ?string
    {
        $normalized = strtolower(trim($folderName));

        return in_array($normalized, ['backlinks', 'overview'], true) ? $normalized : null;
    }

    private function listSubfoldersBatch(array $parentIds): array
    {
        $queries = array_map(
            fn (string $id): string => "'".$this->client->escapeQueryValue($id)."' in parents and mimeType = '".GoogleDriveClient::FOLDER_MIME_TYPE."' and trashed = false",
            $parentIds,
        );

        return $this->client->listFilesBatch($queries, concurrency: 10);
    }
}
