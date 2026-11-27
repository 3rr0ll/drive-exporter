<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoogleAccount extends Model
{
    protected $fillable = [
        'access_token',
        'refresh_token',
        'token_type',
        'scope',
        'expires_in',
        'created',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'expires_in' => 'integer',
            'created' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Convert the stored record into the token array format expected by Google\Client.
     *
     * @return array<string, mixed>
     */
    public function toGoogleTokenArray(): array
    {
        return array_filter([
            'access_token' => $this->access_token,
            'refresh_token' => $this->refresh_token,
            'token_type' => $this->token_type,
            'scope' => $this->scope,
            'expires_in' => $this->expires_in,
            'created' => $this->created,
        ], fn ($value) => $value !== null);
    }
}
