<?php

declare(strict_types=1);

namespace Panelume\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Panelume\Models\PanelumeNotification;

class NotificationCreated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public PanelumeNotification $notification,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('fastpanel.notifications.'.$this->notification->user_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'notification.new';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->notification->id,
            'type' => $this->notification->type,
            'title' => $this->notification->title,
            'body' => $this->notification->body,
            'created_at' => (string) $this->notification->created_at,
        ];
    }
}
