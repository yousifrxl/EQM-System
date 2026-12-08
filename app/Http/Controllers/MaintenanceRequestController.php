<?php

namespace App\Http\Controllers;

use App\Enums\Level;
use App\Enums\RequestStatus;
use App\Http\Requests\FaultReportRequest;
use App\Http\Requests\InfoResponseRequest;
use App\Models\Attachment;
use App\Models\Department;
use App\Models\Equipment;
use App\Models\MaintenanceRequest;
use App\Services\RequestWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaintenanceRequestController extends Controller
{
    /** Staff see their department's requests; the officer sees all of them. */
    public function index(Request $request): View
    {
        return view('requests.index', [
            'requests' => MaintenanceRequest::with(['equipment.department', 'reporter', 'latestLog', 'currentTask.technician'])
                ->visibleTo($request->user())
                ->when($request->boolean('mine'), fn ($query) => $query->where('reporter_id', $request->user()->id))
                ->when($request->string('q')->trim()->value(), fn ($query, $term) => $query->where(fn ($q) => $q
                    ->search($term, ['request_no'])
                    ->orWhereHas('equipment', fn ($e) => $e->search($term, ['name', 'model', 'asset_code']))))
                ->when($request->input('status') === 'open', fn ($query) => $query->open())
                ->when(RequestStatus::tryFrom((string) $request->input('status')), fn ($query, $status) => $query->where('status', $status))
                ->when(Level::tryFrom((string) $request->input('priority')), fn ($query, $level) => $query->where('priority', $level))
                ->when($request->integer('department'), fn ($query, $id) => $query->whereRelation('equipment', 'department_id', $id))
                ->latest('reported_at')->latest('id')
                ->paginate(config('mems.per_page'))
                ->withQueryString(),
            'departments' => Department::orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }

    public function create(Request $request): View
    {
        $equipment = Equipment::inUse()
            ->where('department_id', $request->user()->department_id)
            ->with('openRequests')
            ->orderBy('asset_code')->get();

        return view('requests.create', [
            'equipment' => $equipment->mapWithKeys(fn (Equipment $e) => [$e->id => "{$e->asset_code} — {$e->title()}".($e->location ? " ({$e->location})" : '')])->all(),
            // Device id => open request numbers, so the form can warn about a double report.
            'alreadyReported' => $equipment->filter(fn (Equipment $e) => $e->openRequests->isNotEmpty())
                ->mapWithKeys(fn (Equipment $e) => [$e->id => $e->openRequests->pluck('request_no')->implode(', ')]),
        ]);
    }

    public function store(FaultReportRequest $request, RequestWorkflow $workflow): RedirectResponse
    {
        $report = $workflow->submit(
            $request->user(),
            Equipment::findOrFail($request->validated('equipment_id')),
            $request->validated('description'),
            $request->boolean('device_unusable'),
            $request->file('photos', []),
        );

        return redirect()->route('requests.show', $report)
            ->with('status', "Request {$report->request_no} was submitted. The maintenance officer has been notified.");
    }

    public function show(MaintenanceRequest $request): View
    {
        Gate::authorize('view', $request);

        return view('requests.show', [
            'request' => $request->load([
                'equipment.department', 'reporter', 'attachments', 'latestLog', 'currentTask.technician', 'tasks.technician',
                'statusLogs' => fn ($query) => $query->with('actor')->orderBy('id'),
            ]),
        ]);
    }

    public function respond(InfoResponseRequest $http, MaintenanceRequest $request, RequestWorkflow $workflow): RedirectResponse
    {
        $workflow->respond($request, $http->user(), $http->validated('answer'), $http->file('photos', []));

        return redirect()->route('requests.show', $request)->with('status', 'Your answer was sent to the maintenance officer.');
    }

    public function close(Request $http, MaintenanceRequest $request, RequestWorkflow $workflow): RedirectResponse
    {
        Gate::authorize('close', $request);
        $workflow->close($request, $http->user());

        return redirect()->route('requests.show', $request)->with('status', "{$request->request_no} is closed.");
    }

    public function photo(Attachment $attachment): StreamedResponse
    {
        Gate::authorize('view', $attachment->request);
        $disk = Storage::disk(config('mems.uploads.disk'));
        abort_unless($disk->exists($attachment->file_path), 404);

        return $disk->response($attachment->file_path, headers: ['X-Content-Type-Options' => 'nosniff']);
    }
}
