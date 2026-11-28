<?php

namespace App\Services\GoogleDrive\Auth;

use App\Models\GoogleAccount;
use App\Services\GoogleDrive\Client\GoogleDriveClient;
use RuntimeException;

class GoogleDriveAuthService
{
    public function __construct(
        private readonly GoogleDriveClient $client,
    ) {}

    /**
     * Build the Google OAuth consent URL.
     */
    public function getAuthUrl(string $state): string
    {
        $oauthClient = $this->client->makeOAuthClient();
        $oauthClient->setState($state);

        return $oauthClient->createAuthUrl();
    }

    public function handleCallback(string $code): array
    {
        $oauthClient = $this->client->makeOAuthClient();
        $token = $oauthClient->fetchAccessTokenWithAuthCode($code);

        if (isset($token['error'])) {
            $description = $token['error_description'] ?? $token['error'];
            throw new RuntimeException("Google OAuth failed: {$description}");
        }

        if (empty($token['refresh_token'])) {
            $existing = $this->client->loadToken();
            if (! empty($existing['refresh_token'])) {
                $token['refresh_token'] = $existing['refresh_token'];
            }
        }

        $this->client->saveToken($token);
        $this->client->reset();

        return $token;
    }

    public function isAuthenticated(): bool
    {
        return GoogleAccount::query()->exists();
    }

    public function disconnect(): void
    {
        GoogleAccount::query()->delete();
        $this->client->reset();
    }
}
