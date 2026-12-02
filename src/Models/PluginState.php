<?php

declare(strict_types=1);

namespace Panelume\Models;

use Illuminate\Database\Eloquent\Model;

class PluginState extends Model
{
    protected $table = 'fastpanel_plugin_states';

    protected $fillable = [
        'name',
        'enabled',
        'config',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'config' => 'array',
        ];
    }
}
