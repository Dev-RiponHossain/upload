<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class File extends Model
{
    protected $fillable = [
        'original_name',
        'file_name',
        'file_path',
        'file_size',
        'file_type',
        'mime_type',
        'status',
    ];
}