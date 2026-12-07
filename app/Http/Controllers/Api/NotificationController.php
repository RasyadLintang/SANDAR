<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $query = UserNotification::where('user_id', $request->user()->id);

        return response()->json([
            'unread' => (clone $query)->whereNull('read_at')->count(),
            'notifications' => $query->latest()->limit(30)->get(),
        ]);
    }

    public function markRead(Request $request)
    {
        UserNotification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['message' => 'Notifikasi ditandai sudah dibaca']);
    }
}