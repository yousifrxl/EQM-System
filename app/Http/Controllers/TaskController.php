<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Http\Requests\RepairRequest;
use App\Models\MaintenanceTask;
use App\Models\SparePart;
use App\Services\EquipmentHistory;
use App\Services\RequestWorkflow;
use App\Services\StockService;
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
            'stock' => SparePart::where('quantity_in_stock', '>', 0)->orderBy('name')->get()
                ->mapWithKeys(fn (SparePart $part) => [$part->id => "{$part->name} ({$part->part_number}), {$part->quantity_in_stock} in stock"])->all(),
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

    /** The part buttons sit inside the repair form, so withInput() keeps unsaved notes on the page. */
    public function addPart(Request $http, MaintenanceTask $task, StockService $stock): RedirectResponse
    {
        Gate::authorize('update', $task);
        $data = $http->validate([
            'spare_part_id' => ['required', 'exists:spare_parts,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
        ], ['spare_part_id.required' => 'Choose a part.']);
        $part = SparePart::findOrFail($data['spare_part_id']);
        $stock->use($task, $part, (int) $data['quantity']);

        return redirect()->route('tasks.show', $task)->withFragment('parts')->withInput($http->except(['spare_part_id', 'quantity']))
            ->with('status', "Added {$data['quantity']} × {$part->name}. Stock was updated.");
    }

    public function removePart(Request $http, MaintenanceTask $task, SparePart $part, StockService $stock): RedirectResponse
    {
        Gate::authorize('update', $task);
        $stock->undoUse($task, $part);

        return redirect()->route('tasks.show', $task)->withFragment('parts')->withInput($http->except(['spare_part_id', 'quantity']))
            ->with('status', "{$part->name} was returned to stock.");
    }

    public function complete(RepairRequest $http, MaintenanceTask $task): RedirectResponse
    {
        $this->workflow->complete($task, $http->user(), $http->validated());

        return redirect()->route('tasks.index')->with('status', "{$task->request->request_no} is complete. The department has been notified.");
    }
}
