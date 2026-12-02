<?php

declare(strict_types=1);

namespace Panelume\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $name
 * @property string $status
 * @property int $progress
 * @property string|null $message
 * @property string|null $error_message
 * @property string|null $output_url
 * @property string|null $tenant_id
 * @property string|null $panel_id
 * @property string|null $resource_slug
 * @property int|null $user_id
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 */
class JobStatus extends Model
{
    protected $table = 'fastpanel_job_statuses';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = [
        'progress' => 'integer',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];
}
