<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class DriveFile extends Model
{
    protected $fillable = [
        'drive_file_id',
        'name',
        'domain',
        'type',
        'category',
        'file_datetime',
        'is_latest',
    ];

    protected $casts = [
        'file_datetime' => 'datetime',
        'is_latest'     => 'boolean',
    ];

    // ── Scopes ──────────────────────────────────────────────

    public function scopeLatest(Builder $query): Builder
    {
        return $query->where('is_latest', true);
    }

    public function scopeForDomain(Builder $query, string $domain): Builder
    {
        return $query->where('domain', strtolower($domain));
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function scopeInCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }

    // ── Helpers ─────────────────────────────────────────────

    /**
     * Mark this file as the latest and clear the flag on all older sibling files.
     */
    public function markAsLatest(): void
    {
        static::where('domain', $this->domain)
              ->where('type', $this->type)
              ->where('id', '!=', $this->id)
              ->update(['is_latest' => false]);

        $this->update(['is_latest' => true]);
    }
}
