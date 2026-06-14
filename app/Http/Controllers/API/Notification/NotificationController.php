<?php

namespace App\Http\Controllers\API\Notification;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/notifications
     * Fetch paginated notifications for the authenticated user, grouped by date.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $notifications = $user->notifications()
            ->latest()
            ->get();

        // Grouping by date for the UI
        $grouped = $notifications->groupBy(function ($notification) {
            return $notification->created_at->format('Y-m-d');
        })->map(function ($items, $date) {
            $label = $this->getDateLabel($date);
            return [
                'date'  => $date,
                'label' => $label,
                'items' => $items->map(function ($item) {
                    $payload = $item->data ?? [];

                    return [
                        'id' => $item->id,
                        'title' => $payload['title'] ?? '',
                        'body' => $payload['message'] ?? $payload['body'] ?? '',
                        'type' => $payload['type'] ?? 'general',
                        'data' => $payload['data'] ?? [],
                        'read_at' => $item->read_at,
                        'is_read' => !is_null($item->read_at),
                        'created_at' => $item->created_at,
                        'created_at_human' => $item->created_at->diffForHumans(),
                    ];
                })
            ];
        })->values();

        // Count unread for the notification bell badge in the Flutter UI
        $unreadCount = $notifications->whereNull('read_at')->count();

        return $this->success('Notifications fetched successfully.', [
            'unread_count' => $unreadCount,
            'recent'       => $grouped,
        ]);
    }

    /**
     * POST /api/notifications/{id}/read
     * Mark a specific notification as read.
     */
    public function markAsRead($id)
    {
        $notification = Auth::user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return $this->success('Notification marked as read.', [
            'id' => $id
        ]);
    }

    /**
     * POST /api/notifications/read-all
     */
    public function markAllAsRead()
    {
        Auth::user()->unreadNotifications->markAsRead();

        return $this->success('All notifications marked as read.');
    }

    /**
     * Helper to get relative date labels (Recent, Yesterday, etc.)
     */
    private function getDateLabel($date)
    {
        $today = now()->format('Y-m-d');
        $yesterday = now()->subDay()->format('Y-m-d');

        if ($date === $today) {
            return 'RECENT';
        } elseif ($date === $yesterday) {
            return 'YESTERDAY';
        }

        return date('F j, Y', strtotime($date));
    }

    /**
     * POST /api/notifications/send
     * Send a custom push notification to a user.
     */
    public function sendCustom(Request $request)
    {
        if ($request->user()?->role !== 'Admin') {
            return $this->error('Only an admin can send custom notifications.', 403);
        }

        $request->validate([
            'user_id' => 'required|exists:users,id',
            'title'   => 'required|string',
            'body'    => 'required|string',
            'data'    => 'nullable|array',
        ]);

        $user = \App\Models\User::findOrFail($request->user_id);

        $user->notify(new \App\Notifications\AppNotification(
            $request->title,
            $request->body,
            $request->data ?? [],
            'custom_notification'
        ));

        $notification = $user->notifications()->latest()->first();

        return $this->success('Notification sent successfully.', $notification);
    }
}
