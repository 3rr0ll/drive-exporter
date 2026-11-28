<?php

namespace App\Services\GoogleDrive\Export;

use App\Services\GoogleDrive\Client\GoogleDriveClient;
use App\Services\GoogleDrive\Search\GoogleDriveSearchService;
use RuntimeException;
use ZipArchive;

class GoogleDriveExportService
{
    public function __construct(
        private readonly GoogleDriveSearchService $searchService,
        private readonly GoogleDriveClient $client,
    ) {}

    public function exportZip(
        array $domains,
        string $type = 'all',
        string $status = 'all',
        ?string $category = null,
        ?string $timezone = null,
    ): array {
        @set_time_limit(180);

        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP zip extension (ZipArchive) is not enabled.');
        }

        $searchResult = $this->searchService->searchDomains($domains, $type, $status, $category);

        $filesToDownload = [];
        foreach ($searchResult['results'] as $entry) {
            $domain = $entry['domain'];

            foreach (['backlinks', 'overview'] as $fileType) {
                $file = $entry[$fileType] ?? null;
                if (is_array($file) && ! empty($file['exists']) && ! empty($file['file_id'])) {
                    $filesToDownload[] = [
                        'domain' => $domain,
                        'type' => $fileType,
                        'file_id' => $file['file_id'],
                        'file_name' => $file['file_name'] ?? "{$domain}_{$fileType}.csv",
                    ];
                }
            }
        }

        if (empty($filesToDownload)) {
            throw new RuntimeException('No matching CSV files found to export.');
        }

        $fileIds = array_column($filesToDownload, 'file_id');
        $downloaded = $this->client->downloadFilesBatch($fileIds, concurrency: 10);

        $exportDir = storage_path('app/private/exports');
        if (! is_dir($exportDir)) {
            mkdir($exportDir, 0755, true);
        }

        $tz = ($timezone !== null && $timezone !== '') ? $timezone : config('app.timezone', 'UTC');
        $filename = 'drive-export-'.now($tz)->format('Y-m-d_H-i-s').'.zip';
        $zipPath = $exportDir.DIRECTORY_SEPARATOR.uniqid('export_', true).'.zip';

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Failed to create ZIP archive.');
        }

        $added = 0;
        foreach ($filesToDownload as $item) {
            if (! array_key_exists($item['file_id'], $downloaded)) {
                continue;
            }

            $safeName = str_replace(['/', '\\'], '_', $item['file_name']);
            $zipEntryPath = "{$item['domain']}/{$item['type']}/{$safeName}";
            $zip->addFromString($zipEntryPath, $downloaded[$item['file_id']]);
            $added++;
        }

        $zip->close();

        if ($added === 0) {
            @unlink($zipPath);
            throw new RuntimeException('Failed to download any CSV files from Google Drive.');
        }

        return [
            'path' => $zipPath,
            'filename' => $filename,
        ];
    }
}
