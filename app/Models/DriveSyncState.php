<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DriveSyncState extends Model
{
    protected $fillable = [
        'root_folder_id',
        'page_token',
        'folder_map',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'folder_map' => 'array',
            'last_synced_at' => 'datetime',
        ];
    }
}
