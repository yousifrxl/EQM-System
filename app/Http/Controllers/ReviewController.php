<?php

namespace App\Http\Controllers;

use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Http\Requests\AssignTaskRequest;
use App\Models\MaintenanceRequest;
use App\Models\User;
use App\Services\EquipmentHistory;
use App\Services\PrioritySuggester;
use App\Services\RequestWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The Maintenance Officer assesses a request and assigns a technician (Fig. 7). */
class ReviewController extends Controller
{
    public function __construct(private RequestWorkflow $workflow) {}

    public function start(Request $http, MaintenanceRequest $request): RedirectResponse
    {
        $this->workflow->startReview($request, $http->user());

        return redirect()->route('review.edit', $request);
    }

    public function edit(MaintenanceRequest $request, EquipmentHistory $history, PrioritySuggester $suggester): View|RedirectResponse
    {
        if (in_array($request->status, [RequestStatus::Submitted, RequestStatus::Closed], true)) {
            return redirect()->route('requests.show', $request);
        }

        $request->load(['equipment.department', 'reporter', 'attachments', 'currentTask.technician', 'statusLogs']);
        $alternatives = $request->equipment->alternatives()->with('department')->orderBy('asset_code')->get();

        return view('requests.review', [
            'request' => $request,
            'history' => $history->for($request->equipment, 8, except: $request),
            'alternatives' => $alternatives,
            'suggestions' => $suggester->table($request->equipment->importance, $alternatives->isNotEmpty()),
            'technicians' => User::active()->withRole(Role::Technician)->withCount('openTasks')->orderBy('full_name')->get()
                ->mapWithKeys(fn (User $t) => [$t->id => "{$t->full_name} — ".($t->specialization ?? 'General')." ({$t->open_tasks_count} open)"])->all(),
        ]);
    }

    public function assign(AssignTaskRequest $http, MaintenanceRequest $request): RedirectResponse
    {
        $technician = User::findOrFail($http->validated('technician_id'));
        $this->workflow->assign(
            $request, $http->user(), $technician, $http->enum('seen_status', RequestStatus::class),
            $http->safe()->only(['service_impact', 'priority', 'target_completion_date', 'instructions']),
            $http->validated('reason'),
        );

        return redirect()->route('requests.show', $request)->with('status', "{$request->request_no} was assigned to {$technician->full_name}.");
    }

    public function requestInfo(Request $http, MaintenanceRequest $request): RedirectResponse
    {
        $note = $http->validate(['note' => ['required', 'string', 'max:500']], ['note.required' => 'Write what you need to know, or why the request is rejected.'])['note'];
        $this->workflow->requestInfo($request, $http->user(), $note);

        return redirect()->route('requests.index')->with('status', "{$request->request_no} was returned to the reporter.");
    }

    public function reject(Request $http, MaintenanceRequest $request): RedirectResponse
    {
        $note = $http->validate(['note' => ['required', 'string', 'max:500']], ['note.required' => 'Write what you need to know, or why the request is rejected.'])['note'];
        $this->workflow->reject($request, $http->user(), $note);

        return redirect()->route('requests.index')->with('status', "{$request->request_no} was rejected and closed.");
    }
}
