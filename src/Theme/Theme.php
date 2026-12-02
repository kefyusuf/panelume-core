<?php

declare(strict_types=1);

namespace Panelume\Theme;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $name
 * @property bool $is_active
 * @property bool $is_dark
 * @property array $config
 */
class Theme extends Model
{
    protected $table = 'themes';

    protected $fillable = [
        'name',
        'is_active',
        'is_dark',
        'user_id',
        'config',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('fastpanel.permissions.user_model', 'App\\Models\\User'));
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_dark' => 'boolean',
            'config' => 'array',
        ];
    }
}
