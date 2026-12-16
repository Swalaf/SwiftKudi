<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Notification as AppNotification;
use Illuminate\Http\Request;

/** In-app notifications (user_notifications table), same rows as the website bell. */
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $uid = $request->user()->id;
        $page = AppNotification::where('user_id', $uid)->orderByDesc('created_at')
            ->paginate(30, ['id', 'title', 'message', 'type', 'is_read', 'created_at', 'data']);

        return response()->json([
            'data' => $page->items(),
            'unread_count' => AppNotification::where('user_id', $uid)->where('is_read', false)->count(),
            'meta' => ['page' => $page->currentPage(), 'has_more' => $page->hasMorePages()],
        ]);
    }

    public function read(Request $request, int $id)
    {
        AppNotification::where('id', $id)->where('user_id', $request->user()->id)->update(['is_read' => true, 'read_at' => now()]);

        return response()->json(['success' => true]);
    }

    public function readAll(Request $request)
    {
        AppNotification::where('user_id', $request->user()->id)->where('is_read', false)->update(['is_read' => true, 'read_at' => now()]);

        return response()->json(['success' => true]);
    }
}
