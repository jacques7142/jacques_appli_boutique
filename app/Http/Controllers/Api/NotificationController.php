<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index()
    {
        return response()->json(
            Notification::where('user_id', auth()->id())
                ->orWhereNull('user_id')
                ->latest()
                ->get()
        );
    }

    public function markAsRead($id)
    {
        $notif = Notification::findOrFail($id);
        $notif->update(['read' => true]);
        return response()->json(['message' => 'Notification marquée comme lue']);
    }
}