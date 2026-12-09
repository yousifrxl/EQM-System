<?php

namespace App\Services;

use App\Enums\RequestStatus;
use App\Models\MaintenanceRequest;
use App\Models\PreventiveMaintenanceLog;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * The last six months of each device on one line: faults (open or repaired) and completed
 * preventive checks. Two queries for a whole list of devices, so a list stays fast.
 */
class MaintenancePulse
{
    public const DAYS = 182;

    /**
     * @param  iterable<int>  $equipmentIds
     * @return array<int, list<array{at: CarbonInterface, kind: 'open'|'repaired'|'check'}>>
     */
    public function for(iterable $equipmentIds): array
    {
        $ids = collect($equipmentIds)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return [];
        }
        $since = today()->subDays(self::DAYS);

        $faults = MaintenanceRequest::query()->countable()
            ->whereIn('equipment_id', $ids)->where('reported_at', '>=', $since)
            ->get(['equipment_id', 'reported_at', 'status'])
            ->map(fn (MaintenanceRequest $r) => [
                'device' => $r->equipment_id,
                'at' => $r->reported_at,
                'kind' => in_array($r->status, RequestStatus::open(), true) ? 'open' : 'repaired',
            ]);

        $checks = PreventiveMaintenanceLog::query()
            ->join('preventive_schedules', 'preventive_schedules.id', '=', 'preventive_maintenance_logs.schedule_id')
            ->whereIn('preventive_schedules.equipment_id', $ids)
            ->where('preventive_maintenance_logs.completed_at', '>=', $since)
            ->get(['preventive_schedules.equipment_id', 'preventive_maintenance_logs.completed_at'])
            ->map(fn ($log) => ['device' => $log->equipment_id, 'at' => $log->completed_at, 'kind' => 'check']);

        return $faults->concat($checks)
            ->sortBy(fn (array $e) => $e['at']->getTimestamp())
            ->groupBy('device')
            ->map(fn (Collection $events) => $events->map(fn (array $e) => ['at' => $e['at'], 'kind' => $e['kind']])->values()->all())
            ->all();
    }

    /** Position on the line, 0 to 100, for an event date. */
    public static function position(CarbonInterface $at): float
    {
        $days = today()->subDays(self::DAYS)->diffInDays($at, false);

        return round(max(1.5, min(98.5, 100 * $days / self::DAYS)), 1);
    }
}
