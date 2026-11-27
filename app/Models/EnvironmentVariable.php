<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnvironmentVariable extends Model
{
    protected $table = 'environment_variables';

    protected $fillable = [
        'key',
        'value',
        'type',
        'environments',
        'note',
        'is_secret',
        'is_required',
        'user_id',
    ];

    protected $attributes = ['type' => 'other', 'is_secret' => false, 'is_required' => false];

    protected $hidden = ['value'];

    protected $casts = [
        'is_secret' => 'boolean',
        'is_required' => 'boolean',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Retrieve value by key (like env()).
     */
    public static function getValue(string $key, mixed $default = null): mixed
    {
        return static::where('key', $key)->value('value') ?? $default;
    }

    /**
     * Upsert a single key/value.
     */
    public static function setValue(string $key, mixed $value): void
    {
        static::where('key', $key)->update(['value' => $value]);
    }

    /**
     * Mask value for display if the variable is marked secret.
     */
    public function getMaskedValueAttribute(): string
    {
        if ($this->is_secret && $this->value) {
            return str_repeat('•', min(strlen($this->value), 20));
        }

        return $this->value ?? '';
    }
}
