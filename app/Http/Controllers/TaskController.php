<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Http\Requests\RepairRequest;
use App\Models\MaintenanceTask;
use App\Services\EquipmentHistory;
use App\Services\RequestWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** The technician's own repair tasks (Fig. 8). */
class TaskController extends Controller
{
    public function __construct(private RequestWorkflow $workflow) {}

    public function index(Request $http): View
    {
        $finished = $http->input('show') === 'finished';

        return view('tasks.index', [
            'finished' => $finished,
            'tasks' => MaintenanceTask::with(['request.equipment.department'])
                ->where('technician_id', $http->user()->id)
                ->current()
                ->where('status', $finished ? '=' : '!=', TaskStatus::Complete)
                ->latest($finished ? 'ended_at' : 'assigned_at')
                ->paginate(config('mems.per_page'))
                ->withQueryString(),
        ]);
    }

    public function show(MaintenanceTask $task, EquipmentHistory $history): View
    {
        Gate::authorize('view', $task);
        $task->load(['request.equipment.department', 'request.reporter', 'request.attachments', 'assigner', 'parts']);

        return view('tasks.show', [
            'task' => $task,
            'canUpdate' => Gate::allows('update', $task),
            'isCurrent' => $task->isCurrent(),
            'history' => $history->for($task->request->equipment, 8, except: $task->request),
        ]);
    }

    public function start(Request $http, MaintenanceTask $task): RedirectResponse
    {
        Gate::authorize('update', $task);
        $this->workflow->start($task, $http->user());

        return redirect()->route('tasks.show', $task)->with('status', 'Task started.');
    }

    public function update(RepairRequest $http, MaintenanceTask $task): RedirectResponse
    {
        $this->workflow->saveProgress($task, $http->validated());

        return redirect()->route('tasks.show', $task)->with('status', 'Progress saved.');
    }

    public function complete(RepairRequest $http, MaintenanceTask $task): RedirectResponse
    {
        $this->workflow->complete($task, $http->user(), $http->validated());

        return redirect()->route('tasks.index')->with('status', "{$task->request->request_no} is complete. The department has been notified.");
    }
}
