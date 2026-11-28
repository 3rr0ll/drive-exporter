<?php

namespace App\Services\GoogleDrive\Client;

use App\Models\GoogleAccount;
use Google\Client;
use Google\Service\Drive;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleDriveClient
{
    public const FOLDER_MIME_TYPE = 'application/vnd.google-apps.folder';

    private ?Drive $drive = null;

    private ?string $accessToken = null;

    private ?string $clientId;

    private ?string $clientSecret;

    private ?string $redirectUri;

    public function __construct(
        ?string $clientId = null,
        ?string $clientSecret = null,
        ?string $redirectUri = null,
    ) {
        $this->clientId = $clientId ?? config('services.google_drive.client_id');
        $this->clientSecret = $clientSecret ?? config('services.google_drive.client_secret');
        $this->redirectUri = $redirectUri ?? config('services.google_drive.redirect_uri');
    }

    public function makeOAuthClient(): Client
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

    public function getDrive(): Drive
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

        $tokenArray = $client->getAccessToken();
        $this->accessToken = is_array($tokenArray) ? ($tokenArray['access_token'] ?? null) : null;
        $this->drive = new Drive($client);

        return $this->drive;
    }

    public function reset(): void
    {
        $this->drive = null;
        $this->accessToken = null;
    }

    public function loadToken(): ?array
    {
        $account = GoogleAccount::query()->latest('id')->first();

        return $account?->toGoogleTokenArray();
    }

    public function saveToken(array $token): void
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

    public function listFilesBatch(array $queries, int $concurrency = 5, ?callable $onFile = null): array
    {
        if (empty($queries)) {
            return [];
        }

        $this->getDrive();

        if (empty($this->accessToken)) {
            $all = [];
            foreach ($queries as $q) {
                foreach ($this->listFiles($q) as $item) {
                    if ($onFile !== null) {
                        $onFile($item);
                    } else {
                        $all[] = $item;
                    }
                }
            }

            return $all;
        }

        $items = [];
        $token = $this->accessToken;

        foreach (array_chunk($queries, max(1, $concurrency)) as $queryBatch) {
            $responses = Http::pool(function (Pool $pool) use ($queryBatch, $token): array {
                $requests = [];
                foreach ($queryBatch as $index => $q) {
                    $requests[] = $pool->as((string) $index)
                        ->withToken($token)
                        ->timeout(30)
                        ->get('https://www.googleapis.com/drive/v3/files', [
                            'q' => $q,
                            'pageSize' => 1000,
                            'fields' => 'nextPageToken, files(id, name, mimeType, parents, size)',
                            'supportsAllDrives' => 'true',
                            'includeItemsFromAllDrives' => 'true',
                        ]);
                }

                return $requests;
            });

            foreach ($queryBatch as $index => $q) {
                $response = $responses[(string) $index] ?? null;
                if (! ($response instanceof \Illuminate\Http\Client\Response) || ! $response->successful()) {
                    foreach ($this->listFiles($q) as $item) {
                        if ($onFile !== null) {
                            $onFile($item);
                        } else {
                            $items[] = $item;
                        }
                    }
                    continue;
                }

                $data = $response->json();
                foreach ($data['files'] ?? [] as $file) {
                    $item = [
                        'id' => $file['id'],
                        'name' => $file['name'],
                        'mimeType' => $file['mimeType'] ?? '',
                        'parents' => $file['parents'] ?? [],
                        'size' => isset($file['size']) ? (int) $file['size'] : null,
                    ];

                    if ($onFile !== null) {
                        $onFile($item);
                    } else {
                        $items[] = $item;
                    }
                }

                if (! empty($data['nextPageToken'])) {
                    foreach ($this->listFiles($q, $data['nextPageToken']) as $item) {
                        if ($onFile !== null) {
                            $onFile($item);
                        } else {
                            $items[] = $item;
                        }
                    }
                }
            }
        }

        return $items;
    }

    public function listFiles(string $q, ?string $pageToken = null): array
    {
        $drive = $this->getDrive();
        $items = [];

        do {
            $params = [
                'q' => $q,
                'pageSize' => 1000,
                'fields' => 'nextPageToken, files(id, name, mimeType, parents, size)',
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
                    'mimeType' => $file->getMimeType(),
                    'parents' => $file->getParents() ?? [],
                    'size' => $file->getSize() !== null ? (int) $file->getSize() : null,
                ];
            }

            $pageToken = $response->getNextPageToken();
        } while (! empty($pageToken));

        return $items;
    }

    public function getFolderMeta(string $folderId): array
    {
        $file = $this->getDrive()->files->get($folderId, [
            'fields' => 'id, name, parents',
            'supportsAllDrives' => true,
        ]);

        return [
            'id' => $file->getId(),
            'name' => $file->getName(),
            'parents' => $file->getParents() ?? [],
        ];
    }

    public function downloadFilesBatch(array $fileIds, int $concurrency = 10): array
    {
        $fileIds = array_values(array_unique(array_filter($fileIds)));
        if (empty($fileIds)) {
            return [];
        }

        $this->getDrive();

        $contents = [];
        $token = $this->accessToken;

        foreach (array_chunk($fileIds, max(1, $concurrency)) as $idBatch) {
            $responses = Http::pool(function (Pool $pool) use ($idBatch, $token): array {
                $requests = [];
                foreach ($idBatch as $fileId) {
                    $requests[] = $pool->as($fileId)
                        ->withToken((string) $token)
                        ->retry(2, 200)
                        ->timeout(60)
                        ->get("https://www.googleapis.com/drive/v3/files/{$fileId}", [
                            'alt' => 'media',
                            'supportsAllDrives' => 'true',
                        ]);
                }

                return $requests;
            });

            foreach ($idBatch as $fileId) {
                $response = $responses[$fileId] ?? null;
                if ($response instanceof \Illuminate\Http\Client\Response && $response->successful()) {
                    $contents[$fileId] = $response->body();
                }
            }
        }

        return $contents;
    }

    public function getStartPageToken(): string
    {
        $response = $this->getDrive()->changes->getStartPageToken([
            'supportsAllDrives' => true,
        ]);

        return (string) $response->getStartPageToken();
    }

    public function listChanges(string $pageToken): array
    {
        $drive = $this->getDrive();
        $changes = [];
        $currentToken = $pageToken;
        $newStartPageToken = $pageToken;

        do {
            $response = $drive->changes->listChanges($currentToken, [
                'pageSize' => 1000,
                'supportsAllDrives' => true,
                'includeItemsFromAllDrives' => true,
                'fields' => 'nextPageToken, newStartPageToken, changes(fileId, removed, file(id, name, mimeType, trashed, parents, size))',
            ]);

            foreach ($response->getChanges() as $change) {
                $file = $change->getFile();
                $changes[] = [
                    'file_id' => $change->getFileId(),
                    'removed' => (bool) $change->getRemoved(),
                    'file' => $file !== null ? [
                        'id' => $file->getId(),
                        'name' => $file->getName(),
                        'mimeType' => $file->getMimeType(),
                        'trashed' => (bool) $file->getTrashed(),
                        'parents' => $file->getParents() ?? [],
                        'size' => $file->getSize() !== null ? (int) $file->getSize() : null,
                    ] : null,
                ];
            }

            if ($response->getNewStartPageToken() !== null) {
                $newStartPageToken = $response->getNewStartPageToken();
            }

            $currentToken = $response->getNextPageToken();
        } while (! empty($currentToken));

        return [
            'changes' => $changes,
            'newStartPageToken' => $newStartPageToken,
        ];
    }

    public function getAboutUser(): ?array
    {
        try {
            $about = $this->getDrive()->about->get([
                'fields' => 'user(displayName, emailAddress, photoLink)',
            ]);
            $user = $about->getUser();

            if ($user === null) {
                return null;
            }

            return [
                'name' => $user->getDisplayName(),
                'email' => $user->getEmailAddress(),
                'photo' => $user->getPhotoLink(),
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    public function escapeQueryValue(string $value): string
    {
        return str_replace(['\\', "'"], ['\\\\', "\\'"], $value);
    }
}
