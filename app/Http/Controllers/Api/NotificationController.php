<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = Notification::with('actor.profile')
            ->where('recipient_id', $request->user()->id)
            ->latest()
            ->paginate(30);

        return response()->json($notifications);
    }

    public function read(Request $request, Notification $notification)
    {
        abort_unless($request->user()->id === $notification->recipient_id, 403);
        $notification->update(['read_at' => now()]);

        return response()->json(['data' => $notification]);
    }

    public function readAll(Request $request)
    {
        Notification::where('recipient_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['message' => 'Notifications marked as read']);
    }
}
