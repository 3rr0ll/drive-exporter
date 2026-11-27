<?php

namespace App\Services;

use App\Models\GoogleAccount;
use Google\Client;
use Google\Service\Drive;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class GoogleDriveService
{
    private const FOLDER_MIME_TYPE = 'application/vnd.google-apps.folder';

    private const BACKLINKS_PATTERN = '/^(.+)-backlinks-subdomains_(\d{4}-\d{2}-\d{2})[_ ](\d{2}-\d{2}-\d{2})\.csv$/i';

    private const OVERVIEW_PATTERN = '/^(.+)_perf_(\d{4}-\d{2}-\d{2})[_ ](\d{2}-\d{2}-\d{2})\.csv$/i';

    private ?Drive $drive = null;

    private ?string $clientId;

    private ?string $clientSecret;

    private ?string $redirectUri;

    private ?string $rootFolderId;

    public function __construct(
        ?string $clientId = null,
        ?string $clientSecret = null,
        ?string $redirectUri = null,
        ?string $rootFolderId = null,
    ) {
        $this->clientId = $clientId ?? config('services.google_drive.client_id');
        $this->clientSecret = $clientSecret ?? config('services.google_drive.client_secret');
        $this->redirectUri = $redirectUri ?? config('services.google_drive.redirect_uri');
        $this->rootFolderId = $rootFolderId ?? config('services.google_drive.root_folder_id');
    }

    /**
     * Build the Google OAuth consent URL.
     */
    public function getAuthUrl(string $state): string
    {
        $client = $this->makeOAuthClient();
        $client->setState($state);

        return $client->createAuthUrl();
    }

    /**
     * Exchange the OAuth callback code for tokens and persist them in the database.
     *
     * @return array<string, mixed>
     */
    public function handleCallback(string $code): array
    {
        $client = $this->makeOAuthClient();
        $token = $client->fetchAccessTokenWithAuthCode($code);

        if (isset($token['error'])) {
            $description = $token['error_description'] ?? $token['error'];
            throw new RuntimeException("Google OAuth failed: {$description}");
        }

        if (empty($token['refresh_token'])) {
            $existing = $this->loadToken();
            if (! empty($existing['refresh_token'])) {
                $token['refresh_token'] = $existing['refresh_token'];
            }
        }

        $this->saveToken($token);
        $this->drive = null;

        return $token;
    }

    public function isAuthenticated(): bool
    {
        return GoogleAccount::query()->exists();
    }

    public function disconnect(): void
    {
        GoogleAccount::query()->delete();
        $this->drive = null;
    }

    /**
     * Bulk search domains across the Ahrefs Drive folder structure:
     * Root -> {Category} -> {backlinks|overview} -> CSV files.
     *
     * @param  array<int, string>  $domains
     * @return array{
     *     total: int,
     *     filters: array{type: string, status: string, category: ?string},
     *     results: array<int, array<string, mixed>>
     * }
     */
    public function searchDomains(
        array $domains,
        string $type = 'all',
        string $status = 'all',
        ?string $category = null,
    ): array {
        if (empty($this->rootFolderId)) {
            throw new RuntimeException('GOOGLE_DRIVE_ROOT_FOLDER_ID is not configured.');
        }

        $normalizedDomains = $this->normalizeDomains($domains);
        $domainLookup = array_fill_keys($normalizedDomains, true);

        $typesToScan = $type === 'all' ? ['backlinks', 'overview'] : [$type];

        // Index latest matching file per [domain][type]
        $latestFiles = [];

        $categoryFolders = $this->listSubfolders($this->rootFolderId);
        foreach ($categoryFolders as $categoryFolder) {
            $categoryName = $categoryFolder['name'];

            if ($category !== null && $category !== '' && strcasecmp($categoryName, $category) !== 0) {
                continue;
            }

            $typeFolders = $this->listSubfolders($categoryFolder['id']);
            foreach ($typeFolders as $typeFolder) {
                $folderType = strtolower(trim($typeFolder['name']));
                if (! in_array($folderType, $typesToScan, true)) {
                    continue;
                }

                $files = $this->listCsvFilesInFolder($typeFolder['id']);
                foreach ($files as $file) {
                    $parsed = $this->parseFilename($file['name'], $folderType);
                    if ($parsed === null) {
                        Log::warning('Skipped unrecognized Ahrefs Drive filename.', [
                            'category' => $categoryName,
                            'type' => $folderType,
                            'file_name' => $file['name'],
                            'file_id' => $file['id'],
                        ]);

                        continue;
                    }

                    $fileDomain = $parsed['domain'];
                    if (! isset($domainLookup[$fileDomain])) {
                        continue;
                    }

                    $candidate = [
                        'exists' => true,
                        'date' => $parsed['date'],
                        'datetime' => $parsed['datetime'],
                        'file_id' => $file['id'],
                        'file_name' => $file['name'],
                        'category' => $categoryName,
                    ];

                    $existing = $latestFiles[$fileDomain][$folderType] ?? null;
                    if ($existing === null || $candidate['datetime'] > $existing['datetime']) {
                        $latestFiles[$fileDomain][$folderType] = $candidate;
                    }
                }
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
            ],
            'results' => $results,
        ];
    }

    /**
     * Parse an Ahrefs CSV filename anchored on the type marker.
     *
     * @return ?array{domain: string, date: string, datetime: string}
     */
    public function parseFilename(string $filename, string $type): ?array
    {
        $pattern = match ($type) {
            'backlinks' => self::BACKLINKS_PATTERN,
            'overview' => self::OVERVIEW_PATTERN,
            default => null,
        };

        if ($pattern === null || ! preg_match($pattern, $filename, $matches)) {
            return null;
        }

        $domain = $this->normalizeDomain($matches[1]);
        $date = $matches[2];
        $time = str_replace('-', ':', $matches[3]);

        return [
            'domain' => $domain,
            'date' => $date,
            'datetime' => "{$date} {$time}",
        ];
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    private function listSubfolders(string $parentId): array
    {
        $escapedParentId = $this->escapeQueryValue($parentId);
        $q = "'{$escapedParentId}' in parents and mimeType = '".self::FOLDER_MIME_TYPE."' and trashed = false";

        return $this->listAllDriveItems($q);
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    private function listCsvFilesInFolder(string $folderId): array
    {
        $escapedFolderId = $this->escapeQueryValue($folderId);
        $q = "'{$escapedFolderId}' in parents and mimeType != '".self::FOLDER_MIME_TYPE."' and trashed = false";

        return $this->listAllDriveItems($q);
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    private function listAllDriveItems(string $q): array
    {
        $drive = $this->getDriveClient();
        $items = [];
        $pageToken = null;

        do {
            $params = [
                'q' => $q,
                'pageSize' => 1000,
                'fields' => 'nextPageToken, files(id, name)',
                'supportsAllDrives' => true,
                'includeItemsFromAllDrives' => true,
            ];

            if ($pageToken !== null) {
                $params['pageToken'] = $pageToken;
            }

            $response = $drive->files->listFiles($params);
            foreach ($response->getFiles() as $file) {
                $items[] = [
                    'id' => $file->getId(),
                    'name' => $file->getName(),
                ];
            }

            $pageToken = $response->getNextPageToken();
        } while (! empty($pageToken));

        return $items;
    }

    /**
     * @param  array<int, string>  $domains
     * @return array<int, string>
     */
    private function normalizeDomains(array $domains): array
    {
        $normalized = [];
        foreach ($domains as $raw) {
            $domain = $this->normalizeDomain($raw);
            if ($domain !== '') {
                $normalized[$domain] = $domain;
            }
        }

        return array_values($normalized);
    }

    private function normalizeDomain(string $domain): string
    {
        $domain = strtolower(trim($domain));
        $domain = preg_replace('#^https?://#', '', $domain) ?? $domain;
        $domain = preg_replace('#^www\.#', '', $domain) ?? $domain;
        $domain = explode('/', $domain)[0];

        return trim($domain);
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

    /**
     * @return array{exists: bool, date: null, datetime: null, file_id: null, file_name: null, category: null}
     */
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

    private function makeOAuthClient(): Client
    {
        if (empty($this->clientId) || empty($this->clientSecret) || empty($this->redirectUri)) {
            throw new RuntimeException('GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, and GOOGLE_REDIRECT_URI must be configured.');
        }

        $client = new Client;
        $client->setClientId($this->clientId);
        $client->setClientSecret($this->clientSecret);
        $client->setRedirectUri($this->redirectUri);
        $client->setScopes([Drive::DRIVE_READONLY]);
        $client->setAccessType('offline');
        $client->setPrompt('select_account consent');

        return $client;
    }

    private function getDriveClient(): Drive
    {
        if ($this->drive !== null) {
            return $this->drive;
        }

        $token = $this->loadToken();
        if ($token === null) {
            throw new RuntimeException('Google Drive is not connected. Visit /google/auth in your browser to sign in first.');
        }

        $client = $this->makeOAuthClient();
        $client->setAccessToken($token);

        if ($client->isAccessTokenExpired()) {
            $refreshToken = $client->getRefreshToken() ?: ($token['refresh_token'] ?? null);
            if (empty($refreshToken)) {
                throw new RuntimeException('Google OAuth token expired and no refresh token is available. Visit /google/auth to reconnect.');
            }

            $newToken = $client->fetchAccessTokenWithRefreshToken($refreshToken);
            if (isset($newToken['error'])) {
                $description = $newToken['error_description'] ?? $newToken['error'];
                throw new RuntimeException("Failed to refresh Google OAuth token: {$description}");
            }

            if (empty($newToken['refresh_token'])) {
                $newToken['refresh_token'] = $refreshToken;
            }

            $this->saveToken($newToken);
            $client->setAccessToken($newToken);
        }

        $this->drive = new Drive($client);

        return $this->drive;
    }

    /**
     * @return ?array<string, mixed>
     */
    private function loadToken(): ?array
    {
        $account = GoogleAccount::query()->latest('id')->first();

        return $account?->toGoogleTokenArray();
    }

    /**
     * @param  array<string, mixed>  $token
     */
    private function saveToken(array $token): void
    {
        $created = isset($token['created']) ? (int) $token['created'] : time();
        $expiresIn = isset($token['expires_in']) ? (int) $token['expires_in'] : null;
        $expiresAt = $expiresIn !== null ? Carbon::createFromTimestamp($created + $expiresIn) : null;

        $account = GoogleAccount::query()->latest('id')->first();

        $attributes = [
            'access_token' => $token['access_token'],
            'refresh_token' => $token['refresh_token'] ?? $account?->refresh_token,
            'token_type' => $token['token_type'] ?? null,
            'scope' => $token['scope'] ?? null,
            'expires_in' => $expiresIn,
            'created' => $created,
            'expires_at' => $expiresAt,
        ];

        if ($account !== null) {
            $account->update($attributes);
        } else {
            GoogleAccount::query()->create($attributes);
        }
    }

    private function escapeQueryValue(string $value): string
    {
        return str_replace(['\\', "'"], ['\\\\', "\\'"], $value);
    }
}
