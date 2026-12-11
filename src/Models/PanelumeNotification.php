<?php

declare(strict_types=1);

namespace Panelume\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Panelume\Events\NotificationCreated;

/**
 * @property int $id
 * @property int $user_id
 * @property string $type
 * @property string $title
 * @property string|null $body
 * @property array|null $data
 * @property Carbon|null $read_at
 * @property string $created_at
 */
class PanelumeNotification extends Model
{
    protected $table = 'fastpanel_notifications';

    protected $fillable = ['user_id', 'type', 'title', 'body', 'data', 'read_at'];

    protected $casts = [
        'data' => 'array',
        'read_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'));
    }

    public function scopeUnread(Builder $query): void
    {
        $query->whereNull('read_at');
    }

    public function markAsRead(): void
    {
        $this->read_at = now();
        $this->save();
    }

    public static function notify(int $userId, string $type, string $title, ?string $body = null, ?array $data = null): self
    {
        $notification = static::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'data' => $data,
        ]);

        event(new NotificationCreated($notification));

        return $notification;
    }
}
