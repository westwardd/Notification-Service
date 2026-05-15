<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;

class SubscriberNotificationsController extends Controller
{
    public function index(Request $request, int $subscriberId)
    {
        $notifications = Notification::with(['statuses' => function ($query) {
                $query->orderBy('created_at');
            }])
            ->where('subscriber_id', $subscriberId)
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'subscriber_id' => $subscriberId,
            'notifications' => $notifications->map(function (Notification $notification) {
                return [
                    'id' => $notification->id,
                    'channel' => $notification->channel,
                    'message' => $notification->message,
                    'priority' => $notification->priority,
                    'status' => $notification->status,
                    'attempts' => $notification->attempts,
                    'created_at' => $notification->created_at,
                    'history' => $notification->statuses->map(function ($status) {
                        return [
                            'status' => $status->status,
                            'metadata' => $status->metadata,
                            'created_at' => $status->created_at,
                        ];
                    }),
                ];
            }),
        ]);
    }
}
