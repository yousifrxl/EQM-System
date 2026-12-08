<?php

namespace App\Services;

use App\Models\Equipment;
use App\Models\MaintenanceRequest;
use App\Models\PreventiveMaintenanceLog;
use App\Models\SparePart;
use Illuminate\Support\Collection;

/** One timeline of faults, repairs, parts and preventive work for a device (FR-10). */
class EquipmentHistory
{
    /** @return Collection<int, array<string, mixed>> Newest first. */
    public function for(Equipment $equipment, int $limit = 50, ?MaintenanceRequest $except = null): Collection
    {
        $faults = $equipment->requests()
            ->with(['tasks.parts', 'currentTask.technician'])
            ->when($except, fn ($query) => $query->whereKeyNot($except->getKey()))
            ->latest('reported_at')->limit($limit)->get()
            ->map(fn (MaintenanceRequest $request) => [
                'date' => $request->reported_at,
                'type' => 'Corrective',
                'technician' => $request->currentTask?->technician->full_name,
                'fault' => $request->description,
                'work' => $request->currentTask?->work_performed,
                'parts' => $request->tasks->flatMap->parts
                    ->map(fn (SparePart $part) => "{$part->name} × {$part->pivot->quantity_used}")->implode(', '),
                'status' => $request->status,
                'request' => $request,
            ]);

        $preventive = PreventiveMaintenanceLog::with(['schedule', 'technician'])
            ->whereRelation('schedule', 'equipment_id', $equipment->id)
            ->latest('completed_at')->limit($limit)->get()
            ->map(fn (PreventiveMaintenanceLog $log) => [
                'date' => $log->completed_at,
                'type' => 'Preventive',
                'technician' => $log->technician->full_name,
                'fault' => null,
                'work' => $log->schedule->title.($log->work_performed ? ': '.$log->work_performed : ''),
                'parts' => '',
                'status' => null,
                'request' => null,
            ]);

        return $faults->toBase()->concat($preventive)->sortByDesc('date')->take($limit)->values();
    }
}
