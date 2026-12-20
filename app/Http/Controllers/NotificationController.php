<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = $request->user()->notifications()
            ->when($request->input('read') === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->when($request->input('read') === 'read', fn ($q) => $q->whereNotNull('read_at'))
            ->paginate(15)
            ->withQueryString();

        return view('backend.notification.index', compact('notifications'));
    }
    public function show(Request $request, $id)
    {
        // Only the signed-in admin's own notifications.
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return redirect($notification->data['actionURL'] ?? route('all.notification'));
    }

    public function delete(Request $request, $id)
    {
        $request->user()->notifications()->findOrFail($id)->delete();

        return back()->with('success', 'Notification deleted');
    }
}
