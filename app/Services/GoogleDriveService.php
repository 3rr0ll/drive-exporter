<?php

namespace App\Services;

use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Google\Service\Drive\Resource\Files;
use Google\Service\Exception as GoogleException;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\TransferException;
use RuntimeException;

class GoogleDriveService
{
    private const FOLDER_MIME_TYPE = 'application/vnd.google-apps.folder';

    private const ROOT_LABEL = 'Ahrefs CSV files';

    private const FOLDERS = [
        'Daily Spamcheck' => ['backlinks' => [], 'overview' => []],
        'Marketplace' => ['backlinks' => [], 'overview' => []],
        'Preparing' => ['backlinks' => [], 'overview' => []],
    ];

    public function __construct(private Client $client) {}

    /**
     * @return list<array{path: string, status: string, detail: string}>
     */
    public function testConnection(string $rootId, string $credentialsPath): array
    {
        if (! preg_match('/\A[A-Za-z0-9_-]{1,255}\z/', $rootId) || $rootId === 'root') {
            return $this->unavailable(self::ROOT_LABEL, self::FOLDERS, 'Setup needed', 'Save the Google Drive root folder ID first.');
        }

        if (! $this->configureClient($credentialsPath)) {
            return $this->unavailable(self::ROOT_LABEL, self::FOLDERS, 'Setup needed', 'Set the path to a valid Google service account JSON key in Env Variables.');
        }

        $files = (new Drive($this->client))->files;

        try {
            $root = $files->get($rootId, [
                'supportsAllDrives' => true,
                'fields' => 'id,name,mimeType,trashed,driveId,capabilities(canListChildren)',
            ]);
        } catch (GoogleException|RuntimeException $exception) {
            [$status, $detail] = $this->failure($exception);

            return $this->unavailable(self::ROOT_LABEL, self::FOLDERS, $status, $detail);
        }

        if ($root->getTrashed()) {
            return $this->unavailable(self::ROOT_LABEL, self::FOLDERS, 'Missing', 'The configured folder is in the trash.');
        }

        if ($root->getMimeType() !== self::FOLDER_MIME_TYPE) {
            return $this->unavailable(self::ROOT_LABEL, self::FOLDERS, 'Invalid folder', 'The configured ID points to a Drive item that is not a folder.');
        }

        return $this->inspect($files, $root, $root->getName() ?: self::ROOT_LABEL, self::FOLDERS, $root->getDriveId());
    }

    private function configureClient(string $path): bool
    {
        if ($path === '' || str_contains($path, '://') || str_contains($path, "\0")) {
            return false;
        }

        $absolute = str_starts_with($path, '/') || str_starts_with($path, '\\') || preg_match('/\A[A-Za-z]:/', $path);
        $path = realpath($absolute ? $path : base_path($path));

        if ($path === false || ! is_file($path)) {
            return false;
        }

        $contents = @file_get_contents($path);
        $credentials = $contents === false ? null : json_decode($contents, true);

        if (($credentials['type'] ?? null) !== 'service_account'
            || ! is_string($credentials['client_id'] ?? null)
            || ! filter_var($credentials['client_email'] ?? null, FILTER_VALIDATE_EMAIL)
            || ! is_string($credentials['private_key'] ?? null)
            || @openssl_pkey_get_private($credentials['private_key']) === false) {
            return false;
        }

        $this->client->setAuthConfig($credentials);
        $this->client->setScopes(Drive::DRIVE_METADATA_READONLY);
        $this->client->setHttpClient(new HttpClient(['connect_timeout' => 3, 'timeout' => 5]));

        return true;
    }

    /**
     * @param  array<string, array>  $expected
     * @return list<array{path: string, status: string, detail: string}>
     */
    private function inspect(Files $files, DriveFile $folder, string $path, array $expected, ?string $driveId): array
    {
        if ($folder->getCapabilities()?->getCanListChildren() === false) {
            return $this->unavailable($path, $expected, 'Inaccessible', 'The service account cannot list this folder.');
        }

        try {
            $names = array_keys($expected);
            $matches = $names === [] ? [] : $this->listChildren($files, $folder->getId(), $driveId, $names);
            $hasItems = $matches !== [] || $this->listChildren($files, $folder->getId(), $driveId) !== [];
        } catch (GoogleException|RuntimeException $exception) {
            [$status, $detail] = $this->failure($exception);

            return $this->unavailable($path, $expected, $status, $detail);
        }

        $checks = [[
            'path' => $path,
            'status' => $hasItems ? 'Accessible' : 'Empty',
            'detail' => $hasItems ? 'The service account can see items in this folder.' : 'No items are visible to the service account.',
        ]];

        foreach ($expected as $name => $children) {
            $childPath = $path.' / '.$name;
            $folders = $matches[$name] ?? [];
            $childChecks = match (count($folders)) {
                0 => $this->unavailable($childPath, $children, 'Missing', 'No folder with this name is visible under its parent.'),
                1 => $this->inspect($files, $folders[0], $childPath, $children, $driveId),
                default => $this->unavailable($childPath, $children, 'Duplicate folders', 'More than one folder has this name under its parent.'),
            };

            array_push($checks, ...$childChecks);
        }

        return $checks;
    }

    /**
     * @param  list<string>  $names
     * @return array<string, list<DriveFile>>
     */
    private function listChildren(Files $files, string $folderId, ?string $driveId, array $names = []): array
    {
        $query = "'{$folderId}' in parents and trashed = false";

        if ($names !== []) {
            $namesQuery = implode(' or ', array_map(fn (string $name) => "name = '{$name}'", $names));
            $query .= " and mimeType = '".self::FOLDER_MIME_TYPE."' and ({$namesQuery})";
        }

        $parameters = [
            'q' => $query,
            'fields' => 'nextPageToken,incompleteSearch,files(id,name,capabilities(canListChildren))',
            'pageSize' => $names === [] ? 1 : 100,
            'supportsAllDrives' => true,
            'includeItemsFromAllDrives' => true,
        ];

        if ($driveId) {
            $parameters['corpora'] = 'drive';
            $parameters['driveId'] = $driveId;
        }

        $matches = [];

        do {
            $page = $files->listFiles($parameters);

            if ($page->getIncompleteSearch()) {
                throw new RuntimeException('Google Drive returned an incomplete folder listing.');
            }

            foreach ($page->getFiles() ?? [] as $file) {
                if ($names === []) {
                    return [$file->getName() => [$file]];
                }

                if (in_array($file->getName(), $names, true)) {
                    $matches[$file->getName()][] = $file;
                }
            }

            $parameters['pageToken'] = $page->getNextPageToken();
        } while ($parameters['pageToken']);

        return $matches;
    }

    /**
     * @return array{string, string}
     */
    private function failure(GoogleException|RuntimeException $exception): array
    {
        if ($exception instanceof GoogleException) {
            $reasons = array_column($exception->getErrors() ?? [], 'reason');

            if ($exception->getCode() === 404) {
                return ['Missing or inaccessible', 'Google Drive could not find this folder with the current service account.'];
            }

            if ($exception->getCode() === 403 && array_intersect($reasons, ['forbidden', 'insufficientFilePermissions', 'teamDriveMembershipRequired'])) {
                return ['Inaccessible', 'Google Drive denied access. Check the service account’s folder permissions.'];
            }

            if ($exception->getCode() === 401) {
                return ['Connection error', 'Google rejected the service account credentials. Check the JSON key.'];
            }

            if (array_intersect($reasons, ['accessNotConfigured', 'serviceDisabled'])) {
                return ['Connection error', 'Enable the Google Drive API in the service account’s Google Cloud project.'];
            }
        }

        if ($exception instanceof TransferException) {
            return ['Connection error', 'Could not reach Google Drive. Check the connection and try again.'];
        }

        return ['Check failed', 'The folder check could not be completed. Try again.'];
    }

    /**
     * @param  array<string, array>  $expected
     * @return list<array{path: string, status: string, detail: string}>
     */
    private function unavailable(string $path, array $expected, string $status, string $detail): array
    {
        $checks = [compact('path', 'status', 'detail')];

        foreach ($expected as $name => $children) {
            array_push($checks, ...$this->unavailable($path.' / '.$name, $children, 'Not checked', 'The parent folder could not be checked.'));
        }

        return $checks;
    }
}
