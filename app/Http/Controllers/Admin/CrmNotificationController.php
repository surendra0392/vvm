<?php

namespace App\Http\Controllers\Admin;

use App\Models\Admin;
use App\Models\AdminNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CrmNotificationController
{
    public function index(Request $request): Response
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $filter = trim((string) $request->query('filter', 'all'));

        $notifications = AdminNotification::query()
            ->where('admin_id', $admin->id)
            ->when($filter === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (AdminNotification $n): array => [
                'id' => $n->id,
                'category' => $n->category->value,
                'event_key' => $n->event_key,
                'title' => $n->title,
                'summary' => $n->summary,
                'action_url' => $n->action_url,
                'read_at' => $n->read_at?->toIso8601String(),
                'created_at' => $n->created_at->toIso8601String(),
            ]);

        return Inertia::render('admin/notifications/index', [
            'notifications' => $notifications,
            'unreadCount' => AdminNotification::query()->where('admin_id', $admin->id)->whereNull('read_at')->count(),
            'filter' => $filter,
        ]);
    }

    public function markRead(Request $request, AdminNotification $notification): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $notification->admin_id === $admin->id, 404);

        $notification->update(['read_at' => $notification->read_at === null ? now() : null]);

        return back()->with('admin_status', 'Notification updated.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        AdminNotification::query()
            ->where('admin_id', $admin->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('admin_status', 'All notifications marked as read.');
    }
}
