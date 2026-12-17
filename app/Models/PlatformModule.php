<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformModule extends Model
{
    protected $fillable = [
        'module_id',
        'name',
        'version',
        'module_type',
        'status',
        'provider_class',
        'manifest',
        'installed_at',
        'enabled_at',
    ];

    protected function casts(): array
    {
        return [
            'manifest' => 'array',
            'installed_at' => 'immutable_datetime',
            'enabled_at' => 'immutable_datetime',
        ];
    }
}
