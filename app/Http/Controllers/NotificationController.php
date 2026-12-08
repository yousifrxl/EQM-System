<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\MaintenanceRequest;
use App\Models\Notification;
use App\Models\SparePart;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('notifications.index', [
            'notifications' => $request->user()->notifications()->latest('created_at')->latest('id')->paginate(20),
        ]);
    }

    /** Marks one notification as read and goes to the record it is about. */
    public function open(Request $request, int $notification): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($notification); // 404 for someone else's
        $notification->read_at ??= now();
        $notification->save();

        return redirect($this->target($notification, $request->user()) ?? route('notifications.index'));
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->notifications()->unread()->update(['read_at' => now()]);

        return redirect()->route('notifications.index')->with('status', 'All notifications are marked as read.');
    }

    private function target(Notification $notification, User $user): ?string
    {
        $isOfficer = $user->hasRole(Role::MaintenanceOfficer);

        return match ($notification->related_type) {
            'MaintenanceRequest' => $user->hasRole(Role::Technician) ? null : route('requests.show', MaintenanceRequest::findOrFail($notification->related_id)),
            'MaintenanceTask' => $user->hasRole(Role::Technician) ? route('tasks.show', $notification->related_id) : null,
            'PreventiveSchedule' => $isOfficer || $user->hasRole(Role::Technician) ? route('schedules.show', $notification->related_id) : null,
            'SparePart' => $isOfficer ? route('parts.index', ['q' => SparePart::find($notification->related_id)?->part_number]) : null,
            default => null,
        };
    }
}
