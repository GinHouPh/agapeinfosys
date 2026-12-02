<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Models\Crm\CrmNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CrmNotificationController extends Controller
{
    public function index(): View
    {
        $notifications = CrmNotification::query()
            ->where('user_id', auth()->id())
            ->latest('id')
            ->paginate(25);

        return view('admin.crm.notifications.index', compact('notifications'));
    }

    public function markRead(CrmNotification $notification): RedirectResponse
    {
        abort_unless($notification->user_id === auth()->id(), 403);
        $notification->update(['read_at' => now()]);

        if ($notification->action_url) {
            return redirect($notification->action_url);
        }

        return back()->with('status', 'Notification marked as read.');
    }

    public function markAllRead(): RedirectResponse
    {
        CrmNotification::query()
            ->where('user_id', auth()->id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('status', 'All notifications marked as read.');
    }
}
