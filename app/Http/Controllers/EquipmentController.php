<?php

namespace App\Http\Controllers;

use App\Enums\EquipmentStatus;
use App\Enums\Level;
use App\Enums\ScheduleStatus;
use App\Http\Requests\EquipmentRequest;
use App\Models\Department;
use App\Models\Equipment;
use App\Services\AuditLogger;
use App\Services\EquipmentHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EquipmentController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): View
    {
        return view('equipment.index', [
            'equipment' => Equipment::with('department')
                ->search($request->string('q')->trim()->value(), ['name', 'model', 'asset_code', 'serial_number'])
                ->when($request->integer('department'), fn ($query, $id) => $query->where('department_id', $id))
                ->when(EquipmentStatus::tryFrom((string) $request->input('status')), fn ($query, $status) => $query->where('status', $status))
                ->when(Level::tryFrom((string) $request->input('importance')), fn ($query, $level) => $query->where('importance', $level))
                ->orderBy('asset_code')
                ->paginate(config('mems.per_page'))
                ->withQueryString(),
            'departments' => $this->departments(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Equipment(['status' => EquipmentStatus::Operational]));
    }

    public function store(EquipmentRequest $request): RedirectResponse
    {
        $equipment = $this->save($request, new Equipment, 'equipment.created');

        return redirect()->route('equipment.show', $equipment)->with('status', "Registered {$equipment->asset_code}.");
    }

    public function show(Equipment $equipment, EquipmentHistory $history): View
    {
        return view('equipment.show', [
            'equipment' => $equipment->load('department'),
            'history' => $history->for($equipment),
            'schedules' => $equipment->schedules()->with('technician')->active()->orderBy('next_due_date')->get(),
        ]);
    }

    public function edit(Equipment $equipment): View
    {
        return $this->form($equipment);
    }

    public function update(EquipmentRequest $request, Equipment $equipment): RedirectResponse
    {
        $this->save($request, $equipment, 'equipment.updated');

        return redirect()->route('equipment.show', $equipment)->with('status', "Saved {$equipment->asset_code}.");
    }

    /** Takes a device out of use but keeps its history (FR-12). */
    public function retire(Equipment $equipment): RedirectResponse
    {
        if ($equipment->openRequests()->exists()) {
            throw ValidationException::withMessages(['action' => Equipment::CANNOT_RETIRE]);
        }

        DB::transaction(function () use ($equipment) {
            $equipment->status = EquipmentStatus::Retired;
            $this->audit->saveAndRecord('equipment.retired', $equipment);
            $this->endSchedules($equipment);
        });

        return back()->with('status', "{$equipment->asset_code} is retired. Its history is kept.");
    }

    public function photo(Equipment $equipment): StreamedResponse
    {
        $disk = Storage::disk(config('mems.uploads.disk'));
        abort_unless($equipment->photo_path && $disk->exists($equipment->photo_path), 404);

        return $disk->response($equipment->photo_path, headers: ['X-Content-Type-Options' => 'nosniff']);
    }

    private function save(EquipmentRequest $request, Equipment $equipment, string $action): Equipment
    {
        $disk = Storage::disk(config('mems.uploads.disk'));
        $oldPhoto = $equipment->exists ? $equipment->photo_path : null;
        $equipment->fill($request->safe()->except('photo'));

        if ($request->hasFile('photo')) {
            $equipment->photo_path = $request->file('photo')->store('equipment', config('mems.uploads.disk'));
        }

        DB::transaction(function () use ($equipment, $action) {
            $this->audit->saveAndRecord($action, $equipment);

            if ($equipment->status === EquipmentStatus::Retired) {
                $this->endSchedules($equipment);
            }
        });

        if ($oldPhoto && $oldPhoto !== $equipment->photo_path) {
            $disk->delete($oldPhoto);
        }

        return $equipment;
    }

    private function endSchedules(Equipment $equipment): void
    {
        $equipment->schedules()->active()->update(['is_active' => false, 'status' => ScheduleStatus::Done]);
    }

    private function form(Equipment $equipment): View
    {
        return view('equipment.form', [
            'equipment' => $equipment,
            'departments' => $this->departments(),
            'names' => Equipment::distinct()->orderBy('name')->pluck('name'),
        ]);
    }

    /** @return array<int, string> */
    private function departments(): array
    {
        return Department::orderBy('name')->pluck('name', 'id')->all();
    }
}
