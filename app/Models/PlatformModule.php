<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformModule extends Model
{
    protected $fillable = [
        'module_id',
        'name',
        'version',
        'validated_at',
        'module_type',
        'status',
        'provider_class',
        'manifest',
        'validation_report',
        'installed_at',
        'enabled_at',
    ];

    protected function casts(): array
    {
        return [
            'manifest' => 'array',
            'validated_at' => 'immutable_datetime',
            'validation_report' => 'array',
            'installed_at' => 'immutable_datetime',
            'enabled_at' => 'immutable_datetime',
        ];
    }
}
