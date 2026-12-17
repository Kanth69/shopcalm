<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * List authenticated customer's in-app notifications (paginated) + unread count.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min(50, max(10, (int) $request->input('per_page', 20)));

        $paginator = UserNotification::where('user_id', $user->id)
            ->orderByDesc('id')
            ->paginate($perPage);

        $unreadCount = UserNotification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        $items = collect($paginator->items())->map(fn (UserNotification $n) => [
            'id'         => $n->id,
            'title'      => $n->title,
            'body'       => $n->body,
            'type'       => $n->type,
            'data'       => $n->data ?? (object) [],
            'image_url'  => $n->image_url,
            'is_read'    => $n->read_at !== null,
            'read_at'    => $n->read_at?->toIso8601String(),
            'created_at' => $n->created_at?->toIso8601String(),
            'time_ago'   => $n->created_at?->diffForHumans(),
        ])->values();

        return response()->json([
            'success'      => true,
            'unread_count' => $unreadCount,
            'data'         => [
                'notifications' => $items,
                'unread_count'  => $unreadCount,
                'current_page'  => $paginator->currentPage(),
                'last_page'     => $paginator->lastPage(),
                'total'         => $paginator->total(),
            ],
        ]);
    }

    /**
     * Mark a single notification as read.
     */
    public function markRead(Request $request, int $id): JsonResponse
    {
        $notification = UserNotification::where('user_id', $request->user()->id)
            ->findOrFail($id);

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        $unreadCount = UserNotification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->count();

        return response()->json([
            'success'      => true,
            'unread_count' => $unreadCount,
        ]);
    }

    /**
     * Mark all unread notifications as read.
     */
    public function markAllRead(Request $request): JsonResponse
    {
        UserNotification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json([
            'success'      => true,
            'unread_count' => 0,
        ]);
    }

    /**
     * Delete a single notification for the authenticated customer.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $notification = UserNotification::where('user_id', $request->user()->id)
            ->findOrFail($id);

        $notification->delete();

        $unreadCount = UserNotification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->count();

        return response()->json([
            'success'      => true,
            'unread_count' => $unreadCount,
        ]);
    }

    /**
     * Delete multiple selected notifications for the authenticated customer.
     */
    public function destroySelected(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids'   => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'min:1'],
        ]);

        $userId = $request->user()->id;

        UserNotification::where('user_id', $userId)
            ->whereIn('id', $validated['ids'])
            ->delete();

        $unreadCount = UserNotification::where('user_id', $userId)
            ->whereNull('read_at')
            ->count();

        return response()->json([
            'success'      => true,
            'unread_count' => $unreadCount,
        ]);
    }

    /**
     * Clear all notifications for the authenticated customer.
     */
    public function clearAll(Request $request): JsonResponse
    {
        UserNotification::where('user_id', $request->user()->id)->delete();

        return response()->json([
            'success'      => true,
            'unread_count' => 0,
        ]);
    }
}
