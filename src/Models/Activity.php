<?php

declare(strict_types=1);

namespace Panelume\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Activity extends Model
{
    protected $table = 'fastpanel_activities';

    protected $fillable = [
        'panel_id',
        'tenant_id',
        'resource_slug',
        'action',
        'record_id',
        'user_id',
        'payload',
    ];

    protected $hidden = ['tenant_id'];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }

    /** @return BelongsTo<Model, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(config('fastpanel.permissions.user_model', 'App\\Models\\User'), 'user_id');
    }
}
