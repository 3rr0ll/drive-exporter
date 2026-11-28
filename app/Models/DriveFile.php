<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DriveFile extends Model
{
    protected $fillable = [
        'file_id',
        'domain',
        'type',
        'category',
        'file_name',
        'file_size',
        'file_date',
        'file_datetime',
    ];
}
