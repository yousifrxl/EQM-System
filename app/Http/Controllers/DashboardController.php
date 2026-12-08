<?php

namespace App\Http\Controllers;

use App\Enums\Level;
use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Enums\TaskStatus;
use App\Models\MaintenanceRequest;
use App\Models\MaintenanceTask;
use App\Models\PreventiveSchedule;
use App\Models\SparePart;
use App\Services\ReportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Rows shown per work list. The full list is one click away. */
    private const ROWS = 6;

    public function __invoke(Request $request, ReportService $reports): View
    {
        $isOfficer = $request->user()->hasRole(Role::MaintenanceOfficer);
        $waiting = fn (Builder $query) => $query->with(['equipment.department', 'latestLog'])->oldest('reported_at');

        return view('dashboard', [
            ...$reports->dashboard(),
            'isOfficer' => $isOfficer,
            'overdueWork' => $this->first(PreventiveSchedule::overdue()->with(['equipment.department', 'technician'])->orderBy('next_due_date')),
            ...($isOfficer ? [
                'toReview' => $this->first($waiting(MaintenanceRequest::whereIn('status', [RequestStatus::Submitted, RequestStatus::UnderReview]))),
                'lateRepairs' => $this->first(MaintenanceTask::with(['request.equipment.department', 'technician'])->current()
                    ->whereIn('status', [TaskStatus::Assigned, TaskStatus::InProgress])->whereDate('target_completion_date', '<', today())->orderBy('target_completion_date')),
                'toClose' => $this->first($waiting(MaintenanceRequest::where('status', RequestStatus::Complete))),
                'lowStock' => $this->first(SparePart::lowStock()->orderBy('name')),
            ] : [
                'critical' => $this->first($waiting(MaintenanceRequest::open()->where('priority', Level::Critical))),
            ]),
        ]);
    }

    /** @return array{total: int, rows: Collection} */
    private function first(Builder $query): array
    {
        return ['total' => (clone $query)->count(), 'rows' => $query->limit(self::ROWS)->get()];
    }
}
