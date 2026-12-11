<?php

declare(strict_types=1);

namespace Panelume\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property array $layout
 */
class DashboardLayout extends Model
{
    protected $table = 'dashboard_layouts';

    protected $fillable = ['user_id', 'panel_id', 'layout'];

    protected function casts(): array
    {
        return ['layout' => 'array'];
    }
}
