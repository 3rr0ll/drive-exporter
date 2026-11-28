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
        @set_time_limit(300);
        @ini_set('memory_limit', '512M');

        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP zip extension (ZipArchive) is not enabled.');
        }

        $searchResult = $this->searchService->searchDomains($domains, $type, $status, $category);

        $filesToDownload = [];
        $allSizesKnown = true;
        $estimatedZipSize = 22; // End of Central Directory record (22 bytes)

        foreach ($searchResult['results'] as $entry) {
            $domain = $entry['domain'];

            foreach (['backlinks', 'overview'] as $fileType) {
                $file = $entry[$fileType] ?? null;
                if (is_array($file) && ! empty($file['exists']) && ! empty($file['file_id'])) {
                    $fileName = $file['file_name'] ?? "{$domain}_{$fileType}.csv";
                    $fileSize = isset($file['file_size']) ? (int) $file['file_size'] : null;

                    $filesToDownload[] = [
                        'domain' => $domain,
                        'type' => $fileType,
                        'file_id' => $file['file_id'],
                        'file_name' => $fileName,
                        'file_size' => $fileSize,
                    ];

                    if ($fileSize === null) {
                        $allSizesKnown = false;
                    } elseif ($allSizesKnown) {
                        $safeName = str_replace(['/', '\\'], '_', $fileName);
                        $entryNameLen = strlen("{$domain}/{$fileType}/{$safeName}");
                        // 30 (local header) + entryNameLen + fileSize + 46 (central dir header) + entryNameLen
                        $estimatedZipSize += 76 + ($entryNameLen * 2) + $fileSize;
                    }
                }
            }
        }

        if (empty($filesToDownload)) {
            throw new RuntimeException('No matching CSV files found to export.');
        }

        $contentLength = $allSizesKnown ? $estimatedZipSize : null;

        $exportDir = storage_path('app/private/exports');
        if (! is_dir($exportDir)) {
            mkdir($exportDir, 0755, true);
        }

        $tz = ($timezone !== null && $timezone !== '') ? $timezone : config('app.timezone', 'UTC');
        $filename = 'drive-export-'.now($tz)->format('Y-m-d_H-i-s').'.zip';
        $zipPath = $exportDir.DIRECTORY_SEPARATOR.uniqid('export_', true).'.zip';

        $added = 0;
        $isFirstChunk = true;

        foreach (array_chunk($filesToDownload, 20) as $chunk) {
            $chunkIds = array_column($chunk, 'file_id');
            $downloaded = $this->client->downloadFilesBatch($chunkIds, concurrency: 10);

            $zip = new ZipArchive;
            $flags = $isFirstChunk ? (ZipArchive::CREATE | ZipArchive::OVERWRITE) : ZipArchive::CREATE;
            if ($zip->open($zipPath, $flags) !== true) {
                throw new RuntimeException('Failed to create ZIP archive.');
            }
            $isFirstChunk = false;

            foreach ($chunk as $item) {
                if (! array_key_exists($item['file_id'], $downloaded)) {
                    continue;
                }

                $safeName = str_replace(['/', '\\'], '_', $item['file_name']);
                $zipEntryPath = "{$item['domain']}/{$item['type']}/{$safeName}";
                $zip->addFromString($zipEntryPath, $downloaded[$item['file_id']]);
                unset($downloaded[$item['file_id']]);
                $added++;
            }

            $zip->close();
            unset($downloaded, $zip);
            gc_collect_cycles();
        }

        if ($added === 0) {
            @unlink($zipPath);
            throw new RuntimeException('Failed to download any CSV files from Google Drive.');
        }

        return [
            'path' => $zipPath,
            'filename' => $filename,
        ];
    }

    /**
     * Prepare a live-streamed ZIP archive so the browser starts downloading immediately.
     *
     * @return array{filename: string, stream: callable}
     */
    public function prepareStreamZip(
        array $domains,
        string $type = 'all',
        string $status = 'all',
        ?string $category = null,
        ?string $timezone = null,
    ): array {
        $searchResult = $this->searchService->searchDomains($domains, $type, $status, $category);

        $filesToDownload = [];
        $allSizesKnown = true;
        $estimatedZipSize = 22; // End of Central Directory record (22 bytes)

        foreach ($searchResult['results'] as $entry) {
            $domain = $entry['domain'];

            foreach (['backlinks', 'overview'] as $fileType) {
                $file = $entry[$fileType] ?? null;
                if (is_array($file) && ! empty($file['exists']) && ! empty($file['file_id'])) {
                    $fileName = $file['file_name'] ?? "{$domain}_{$fileType}.csv";
                    $fileSize = isset($file['file_size']) ? (int) $file['file_size'] : null;

                    $filesToDownload[] = [
                        'domain' => $domain,
                        'type' => $fileType,
                        'file_id' => $file['file_id'],
                        'file_name' => $fileName,
                        'file_size' => $fileSize,
                    ];

                    if ($fileSize === null) {
                        $allSizesKnown = false;
                    } elseif ($allSizesKnown) {
                        $safeName = str_replace(['/', '\\'], '_', $fileName);
                        $entryNameLen = strlen("{$domain}/{$fileType}/{$safeName}");
                        // 30 (local header) + entryNameLen + fileSize + 46 (central dir header) + entryNameLen
                        $estimatedZipSize += 76 + ($entryNameLen * 2) + $fileSize;
                    }
                }
            }
        }

        if (empty($filesToDownload)) {
            throw new RuntimeException('No matching CSV files found to export.');
        }

        $contentLength = $allSizesKnown ? $estimatedZipSize : null;

        $tz = ($timezone !== null && $timezone !== '') ? $timezone : config('app.timezone', 'UTC');
        $filename = 'drive-export-'.now($tz)->format('Y-m-d_H-i-s').'.zip';

        $stream = function () use ($filesToDownload): void {
            @set_time_limit(0);
            @ini_set('memory_limit', '512M');

            while (ob_get_level() > 0) {
                @ob_end_clean();
            }

            $out = fopen('php://output', 'wb');
            if ($out === false) {
                return;
            }

            $centralDirectory = '';
            $offset = 0;
            $entryCount = 0;
            [$dosTime, $dosDate] = $this->currentDosTimeDate();

            foreach (array_chunk($filesToDownload, 10) as $chunk) {
                $chunkIds = array_column($chunk, 'file_id');
                $downloaded = $this->client->downloadFilesBatch($chunkIds, concurrency: 10);

                foreach ($chunk as $item) {
                    if (! array_key_exists($item['file_id'], $downloaded)) {
                        continue;
                    }

                    $data = $downloaded[$item['file_id']];
                    unset($downloaded[$item['file_id']]);

                    $safeName = str_replace(['/', '\\'], '_', $item['file_name']);
                    $entryName = "{$item['domain']}/{$item['type']}/{$safeName}";
                    $nameLen = strlen($entryName);
                    $size = strlen($data);
                    $crc = crc32($data);

                    // Local file header (STORE method = 0)
                    $localHeader = pack(
                        'VvvvvvVVVvv',
                        0x04034B50, // signature
                        20,         // version needed
                        0x0800,     // UTF-8 filename flag
                        0,          // compression method: STORE
                        $dosTime,
                        $dosDate,
                        $crc,
                        $size,
                        $size,
                        $nameLen,
                        0           // extra field length
                    );

                    fwrite($out, $localHeader.$entryName.$data);
                    fflush($out);
                    flush();

                    // Central directory header
                    $centralDirectory .= pack(
                        'VvvvvvvVVVvvvvvVV',
                        0x02014B50, // signature
                        20,         // version made by
                        20,         // version needed
                        0x0800,     // UTF-8 filename flag
                        0,          // compression method: STORE
                        $dosTime,
                        $dosDate,
                        $crc,
                        $size,
                        $size,
                        $nameLen,
                        0,          // extra length
                        0,          // comment length
                        0,          // disk number
                        0,          // internal attributes
                        0,          // external attributes
                        $offset     // relative offset of local header
                    ).$entryName;

                    $offset += strlen($localHeader) + $nameLen + $size;
                    $entryCount++;
                    unset($data);
                }

                unset($downloaded);
                gc_collect_cycles();
            }

            // End of central directory record
            $cdSize = strlen($centralDirectory);
            $eocd = pack(
                'VvvvvVVv',
                0x06054B50,
                0,
                0,
                $entryCount,
                $entryCount,
                $cdSize,
                $offset,
                0
            );

            fwrite($out, $centralDirectory.$eocd);
            fflush($out);
            flush();
            fclose($out);
        };

        return [
            'filename' => $filename,
            'content_length' => $contentLength,
            'stream' => $stream,
        ];
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function currentDosTimeDate(): array
    {
        $now = getdate();
        $year = max(1980, (int) $now['year']);
        $dosTime = (($now['hours'] << 11) | ($now['minutes'] << 5) | ($now['seconds'] >> 1)) & 0xFFFF;
        $dosDate = ((($year - 1980) << 9) | ($now['mon'] << 5) | $now['mday']) & 0xFFFF;

        return [$dosTime, $dosDate];
    }
}
