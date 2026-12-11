<?php

declare(strict_types=1);

namespace Panelume\Notifications;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Panelume\Models\PanelumeNotification;

class NotificationRequestHandler
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->query('per_page', '20'), 100);

        $notifications = PanelumeNotification::where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return response()->json([
            'notifications' => $notifications->items(),
            'total' => $notifications->total(),
            'per_page' => $notifications->perPage(),
            'current_page' => $notifications->currentPage(),
            'last_page' => $notifications->lastPage(),
        ]);
    }

    public function markAsRead(Request $request, int $id): JsonResponse
    {
        $notification = PanelumeNotification::where('user_id', $request->user()->id)
            ->where('id', $id)
            ->firstOrFail();

        $notification->markAsRead();

        return response()->json(['success' => true]);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        PanelumeNotification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['success' => true]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $count = PanelumeNotification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->count();

        return response()->json(['count' => $count]);
    }
}
