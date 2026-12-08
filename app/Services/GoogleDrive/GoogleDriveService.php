<?php

namespace App\Services\GoogleDrive;

use App\Services\GoogleDrive\Auth\GoogleDriveAuthService;
use App\Services\GoogleDrive\Client\GoogleDriveClient;
use App\Services\GoogleDrive\Export\GoogleDriveExportService;
use App\Services\GoogleDrive\Parsers\AhrefsFilenameParser;
use App\Services\GoogleDrive\Search\GoogleDriveSearchService;

class GoogleDriveService
{
    public function __construct(
        private readonly GoogleDriveAuthService $authService,
        private readonly GoogleDriveSearchService $searchService,
        private readonly GoogleDriveExportService $exportService,
        private readonly AhrefsFilenameParser $parser,
        private readonly GoogleDriveClient $client,
    ) {}

    /**
     * Build the Google OAuth consent URL.
     */
    public function getAuthUrl(string $state): string
    {
        return $this->authService->getAuthUrl($state);
    }

    public function handleCallback(string $code): array
    {
        return $this->authService->handleCallback($code);
    }

    public function isAuthenticated(): bool
    {
        return $this->authService->isAuthenticated();
    }

    public function getConnectedAccount(): ?array
    {
        if (! $this->isAuthenticated()) {
            return null;
        }

        return $this->client->getAboutUser();
    }

    public function disconnect(): void
    {
        $this->authService->disconnect();
    }

    public function sync(): void
    {
        $this->searchService->sync();
    }

    /**
     * List the live category subfolder names directly under the configured root Drive folder.
     *
     * @return list<string>
     */
    public function listCategoryFolders(): array
    {
        $rootFolderId = (string) config('services.google_drive.root_folder_id', '');
        if ($rootFolderId === '' || ! $this->isAuthenticated()) {
            return [];
        }

        $query = "'".$this->client->escapeQueryValue($rootFolderId)."' in parents and mimeType = '".GoogleDriveClient::FOLDER_MIME_TYPE."' and trashed = false";
        $folders = $this->client->listFiles($query);

        return array_values(array_filter(array_map(
            fn (array $folder): string => trim((string) ($folder['name'] ?? '')),
            $folders,
        )));
    }

    public function searchDomains(
        array $domains,
        string $type = 'all',
        string $status = 'all',
        ?string $category = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
    ): array {
        return $this->searchService->searchDomains($domains, $type, $status, $category, $dateFrom, $dateTo);
    }

    public function exportDomainsZip(
        array $domains,
        string $type = 'all',
        string $status = 'all',
        ?string $category = null,
        ?string $timezone = null,
    ): array {
        return $this->exportService->exportZip($domains, $type, $status, $category, $timezone);
    }

    public function prepareStreamDomainsZip(
        array $domains,
        string $type = 'all',
        string $status = 'all',
        ?string $category = null,
        ?string $timezone = null,
    ): array {
        return $this->exportService->prepareStreamZip($domains, $type, $status, $category, $timezone);
    }

    public function parseFilename(string $filename, string $type): ?array
    {
        return $this->parser->parse($filename, $type);
    }
}
