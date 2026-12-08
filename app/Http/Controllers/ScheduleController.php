<?php

namespace App\Http\Controllers;

use App\Enums\EquipmentStatus;
use App\Enums\Role;
use App\Enums\ScheduleStatus;
use App\Models\Equipment;
use App\Models\PreventiveSchedule;
use App\Models\User;
use App\Services\PreventiveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Preventive maintenance: the officer plans it, the assigned technician carries it out (Fig. 9). */
class ScheduleController extends Controller
{
    public function __construct(private PreventiveService $preventive) {}

    public function index(Request $request): View
    {
        $status = ScheduleStatus::tryFrom((string) $request->input('status'));

        return view('schedules.index', [
            'schedules' => PreventiveSchedule::with(['equipment.department', 'technician'])
                ->when($request->user()->hasRole(Role::Technician), fn ($query) => $query->where('assigned_technician_id', $request->user()->id))
                ->when($status, fn ($query) => $query->withCurrentStatus($status), fn ($query) => $query->active())
                ->when($request->input('due') === 'month', fn ($query) => $query->whereBetween('next_due_date', [today()->startOfMonth(), today()->endOfMonth()]))
                ->orderBy('next_due_date')->orderBy('id')
                ->paginate(config('mems.per_page'))
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new PreventiveSchedule);
    }

    public function store(Request $request): RedirectResponse
    {
        $schedule = new PreventiveSchedule($this->validated($request));
        $this->preventive->save($schedule, $request->user());

        return redirect()->route('schedules.index')->with('status', "Scheduled \"{$schedule->title}\".");
    }

    public function show(PreventiveSchedule $schedule): View
    {
        Gate::authorize('view', $schedule);

        return view('schedules.show', [
            'schedule' => $schedule->load(['equipment.department', 'technician']),
            'logs' => $schedule->logs()->with('technician')->latest('completed_at')->limit(50)->get(),
        ]);
    }

    public function edit(PreventiveSchedule $schedule): View
    {
        abort_unless($schedule->is_active, 404);

        return $this->form($schedule);
    }

    public function update(Request $request, PreventiveSchedule $schedule): RedirectResponse
    {
        abort_unless($schedule->is_active, 404);
        $schedule->fill($this->validated($request, $schedule));
        $this->preventive->save($schedule, $request->user());

        return redirect()->route('schedules.show', $schedule)->with('status', 'Schedule saved.');
    }

    public function end(PreventiveSchedule $schedule): RedirectResponse
    {
        $this->preventive->end($schedule);

        return redirect()->route('schedules.index')->with('status', "\"{$schedule->title}\" has ended. Its history is kept.");
    }

    public function complete(Request $request, PreventiveSchedule $schedule): RedirectResponse
    {
        Gate::authorize('complete', $schedule);
        $work = $request->validate([
            'completed_at' => ['required', 'date', 'before_or_equal:now', Rule::when($schedule->last_done_date !== null, 'after_or_equal:'.$schedule->last_done_date?->toDateString())],
            'work_performed' => ['required', 'string', 'max:5000'],
            'test_result' => ['required', 'string', 'max:2000'],
        ], ['completed_at.after_or_equal' => 'This date is before the last completed work.', 'completed_at.before_or_equal' => 'This time is in the future.']);
        $schedule = $this->preventive->complete($schedule, $request->user(), $work);

        return redirect()->route('schedules.show', $schedule)->with('status', "Recorded. Next due {$schedule->next_due_date->format('j M Y')}.");
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?PreventiveSchedule $schedule = null): array
    {
        return $request->validate([
            // The device of an existing schedule cannot change, or its history would move with it.
            'equipment_id' => $schedule ? ['prohibited'] : ['required', Rule::exists('equipment', 'id')->whereNot('status', EquipmentStatus::Retired->value)],
            'title' => ['required', 'string', 'max:160'],
            'interval_days' => ['required', 'integer', 'between:1,3650'],
            // An overdue schedule may keep its past date; a new date may not be in the past.
            'next_due_date' => ['required', 'date', Rule::when($request->input('next_due_date') !== $schedule?->next_due_date?->toDateString(), 'after_or_equal:today')],
            'assigned_technician_id' => ['required', Rule::exists('users', 'id')->where('role', Role::Technician->value)->where('is_active', true)],
        ], [
            'next_due_date.after_or_equal' => 'The due date cannot be in the past.',
            'assigned_technician_id.exists' => 'Choose an active technician.',
        ]);
    }

    private function form(PreventiveSchedule $schedule): View
    {
        return view('schedules.form', [
            'schedule' => $schedule->exists ? $schedule->load('equipment') : $schedule,
            'equipment' => Equipment::inUse()->orderBy('asset_code')->get()->mapWithKeys(fn (Equipment $e) => [$e->id => "{$e->asset_code} — {$e->title()}"])->all(),
            'technicians' => User::active()->withRole(Role::Technician)->orderBy('full_name')->get()
                ->mapWithKeys(fn (User $t) => [$t->id => "{$t->full_name} — ".($t->specialization ?? 'General')])->all(),
        ]);
    }
}
