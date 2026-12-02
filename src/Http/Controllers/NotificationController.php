<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Panelume\Notifications\NotificationRequestHandler;

class NotificationController extends Controller
{
    public function __construct(
        private ?NotificationRequestHandler $notificationRequestHandler = null,
    ) {
        $this->notificationRequestHandler ??= new NotificationRequestHandler;
    }

    public function index(Request $request): JsonResponse
    {
        return $this->notificationRequestHandler->index($request);
    }

    public function markAsRead(Request $request, int $id): JsonResponse
    {
        return $this->notificationRequestHandler->markAsRead($request, $id);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        return $this->notificationRequestHandler->markAllAsRead($request);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return $this->notificationRequestHandler->unreadCount($request);
    }
}
