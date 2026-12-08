<?php

namespace App\Services;

use App\Enums\EquipmentStatus;
use App\Enums\ReportType;
use App\Enums\TaskStatus;
use App\Models\Equipment;
use App\Models\MaintenanceRequest;
use App\Models\MaintenanceTask;
use App\Models\PreventiveSchedule;
use App\Models\RequestStatusLog;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * All dashboard and report figures, worked out from the operational records (FR-39 to FR-41).
 *
 * One rule for every figure: it counts what happened inside the chosen period.
 *  - a fault counts on the day it was reported; rejected requests never count
 *  - a repair counts on the day it was finished
 *  - downtime counts the hours that fall inside the period, and overlapping faults
 *    on one device are not counted twice
 *  - a part counts on the day it was used; labor on the day the work ended
 */
class ReportService
{
    /**
     * @return array{columns: array<string, string>, rows: Collection<int, array<string, mixed>>, totals: array<string, mixed>, note: string}
     */
    public function build(ReportType $type, ReportFilter $filter): array
    {
        return match ($type) {
            ReportType::FaultsByEquipment => $this->faultsByEquipment($filter),
            ReportType::RepairTime => $this->repairTime($filter),
            ReportType::Downtime => $this->downtimeReport($filter),
            ReportType::PartsUsage => $this->partsUsage($filter),
            ReportType::MaintenanceCost => $this->maintenanceCost($filter),
        };
    }

    /** @return array<string, mixed> */
    public function dashboard(): array
    {
        $period = new ReportFilter(CarbonImmutable::today()->startOfMonth()->subMonths(5), CarbonImmutable::today());
        $history = $this->dashboardHistory($period);
        $mostFaults = collect($history['mostFaults']);
        $downtime = $this->downtime($period, $mostFaults->keys()->all());
        $equipment = Equipment::findMany($mostFaults->keys())->keyBy('id');
        $statuses = Equipment::inUse()->toBase()->groupBy('status')->selectRaw('status, COUNT(*) AS total')->pluck('total', 'status');

        return [
            'since' => $period->from,
            'totalEquipment' => $statuses->sum(),
            'openFaults' => MaintenanceRequest::open()->count(),
            'overdue' => PreventiveSchedule::overdue()->count(),
            'averageRepairHours' => $history['averageRepairHours'],
            'faultsPerMonth' => collect($history['faultsPerMonth'])
                ->map(fn (int $count, string $month) => ['month' => CarbonImmutable::parse("$month-01"), 'count' => $count])->values(),
            'mostFaults' => $mostFaults->map(fn (int $count, int $id) => [
                'equipment' => $equipment[$id],
                'faults' => $count,
                'downtime' => array_sum($downtime->get($id, [])),
            ])->values(),
            'statuses' => collect([EquipmentStatus::Operational, EquipmentStatus::UnderMaintenance, EquipmentStatus::OutOfService])
                ->map(fn (EquipmentStatus $status) => ['status' => $status, 'count' => (int) $statuses->get($status->value, 0)]),
            'frequent' => collect($history['frequent']),
        ];
    }

    /**
     * The dashboard figures that need thousands of rows. They can only change when a request changes
     * status, and every change adds a status log row. So the last result is reused until a new row
     * appears or a new day starts: fast with many viewers, and never out of date.
     *
     * @return array{mostFaults: array<int, int>, averageRepairHours: ?float, faultsPerMonth: array<string, int>, frequent: array<int, int>}
     */
    private function dashboardHistory(ReportFilter $period): array
    {
        $key = DB::getDatabaseName().':dashboard-history';
        $version = today()->toDateString().'/'.RequestStatusLog::max('id'); // read before the figures, so a change in between is not missed
        $saved = Cache::get($key);

        if ($saved && $saved['version'] === $version) {
            return $saved['figures'];
        }

        $figures = [
            'mostFaults' => $this->faultCounts($period)->sortDesc()->take(5)->all(),
            'averageRepairHours' => $this->averageRepairHours($period),
            'faultsPerMonth' => $this->faultsPerMonth($period)->all(),
            'frequent' => $this->frequentFaults()->all(),
        ];
        Cache::put($key, compact('version', 'figures'), now()->addDay());

        return $figures;
    }

    /**
     * Devices at or above the fault limit in config/mems.php, counted back from today (FR-41).
     *
     * @return Collection<int, int> Equipment id => number of faults.
     */
    public function frequentFaults(): Collection
    {
        $rule = config('mems.frequent_faults');

        return $this->faultCounts(new ReportFilter(CarbonImmutable::today()->subMonths($rule['months']), CarbonImmutable::today()))
            ->filter(fn (int $count) => $count >= $rule['count']);
    }

    private function faultsByEquipment(ReportFilter $filter): array
    {
        $faults = $this->faultCounts($filter);
        $repairs = $this->repairs($filter);
        $downtime = $this->downtime($filter)->map(fn (array $outages) => array_sum($outages));
        $parts = $this->partsCost($filter);
        $frequent = $this->frequentFaults();

        $rows = $this->perEquipment([$faults, $repairs, $downtime, $parts], fn (Equipment $e) => [
            'equipment' => $this->name($e),
            'department' => $e->department->name,
            'faults' => $faults->get($e->id, 0),
            'repair' => $repairs->has($e->id) ? $repairs[$e->id]->seconds / $repairs[$e->id]->repairs / 3600 : null,
            'downtime' => $downtime->get($e->id, 0.0),
            'parts' => (float) $parts->get($e->id, 0),
            'flag' => $frequent->has($e->id) ? 'Frequent faults' : '',
        ])->sortBy([['faults', 'desc'], ['downtime', 'desc'], ['equipment', 'asc']])->values();

        return [
            'columns' => ['equipment' => 'Equipment', 'department' => 'Department', 'faults' => 'Faults', 'repair' => 'Avg repair time (h)', 'downtime' => 'Downtime (h)', 'parts' => 'Parts cost', 'flag' => 'Note'],
            'rows' => $rows,
            'totals' => [
                'equipment' => 'Total', 'faults' => $rows->sum('faults'),
                'repair' => $repairs->isEmpty() ? null : $repairs->sum('seconds') / $repairs->sum('repairs') / 3600,
                'downtime' => $rows->sum('downtime'), 'parts' => $rows->sum('parts'),
            ],
            'note' => sprintf('"Frequent faults" marks devices with %d or more faults in the last %d months.', config('mems.frequent_faults.count'), config('mems.frequent_faults.months')),
        ];
    }

    private function repairTime(ReportFilter $filter): array
    {
        $repairs = $this->repairs($filter);
        $rows = $this->perEquipment([$repairs], fn (Equipment $e) => [
            'equipment' => $this->name($e),
            'department' => $e->department->name,
            'count' => (int) $repairs[$e->id]->repairs,
            'average' => $repairs[$e->id]->seconds / $repairs[$e->id]->repairs / 3600,
            'shortest' => $repairs[$e->id]->shortest / 3600,
            'longest' => $repairs[$e->id]->longest / 3600,
            'total' => $repairs[$e->id]->seconds / 3600,
        ])->sortByDesc('average')->values();

        return [
            'columns' => ['equipment' => 'Equipment', 'department' => 'Department', 'count' => 'Repairs', 'average' => 'Average (h)', 'shortest' => 'Shortest (h)', 'longest' => 'Longest (h)', 'total' => 'Total (h)'],
            'rows' => $rows,
            'totals' => [
                'equipment' => 'Total', 'count' => $rows->sum('count'), 'average' => $rows->isEmpty() ? null : $rows->sum('total') / $rows->sum('count'),
                'shortest' => $rows->min('shortest'), 'longest' => $rows->max('longest'), 'total' => $rows->sum('total'),
            ],
            'note' => 'Time from the start to the finish recorded by the technician, for repairs finished in this period.',
        ];
    }

    private function downtimeReport(ReportFilter $filter): array
    {
        $downtime = $this->downtime($filter);
        $rows = $this->perEquipment([$downtime], fn (Equipment $e) => [
            'equipment' => $this->name($e),
            'department' => $e->department->name,
            'outages' => count($downtime[$e->id]),
            'longest' => max($downtime[$e->id]),
            'total' => array_sum($downtime[$e->id]),
            'share' => 100 * array_sum($downtime[$e->id]) / $filter->hours(),
        ])->sortByDesc('total')->values();

        return [
            'columns' => ['equipment' => 'Equipment', 'department' => 'Department', 'outages' => 'Times down', 'longest' => 'Longest (h)', 'total' => 'Downtime (h)', 'share' => 'Share of period (%)'],
            'rows' => $rows,
            'totals' => ['equipment' => 'Total', 'outages' => $rows->sum('outages'), 'longest' => $rows->max('longest'), 'total' => $rows->sum('total')],
            'note' => 'Only hours inside this period count. Devices that are still down are counted up to now.',
        ];
    }

    private function partsUsage(ReportFilter $filter): array
    {
        $rows = $this->usage($filter)
            ->join('spare_parts', 'spare_parts.id', '=', 'part_usage.spare_part_id')
            ->groupBy('spare_parts.id', 'spare_parts.part_number', 'spare_parts.name', 'spare_parts.quantity_in_stock')
            ->selectRaw('spare_parts.part_number, spare_parts.name, spare_parts.quantity_in_stock, SUM(quantity_used) AS quantity, COUNT(*) AS repairs, SUM(quantity_used * cost_at_use) AS cost')
            ->get()
            ->map(fn (object $row) => [
                'number' => $row->part_number, 'part' => $row->name, 'quantity' => (int) $row->quantity,
                'repairs' => (int) $row->repairs, 'cost' => (float) $row->cost, 'stock' => (int) $row->quantity_in_stock,
            ])->sortBy([['quantity', 'desc'], ['part', 'asc']])->values();

        return [
            'columns' => ['number' => 'Part no.', 'part' => 'Part', 'quantity' => 'Quantity used', 'repairs' => 'Repairs', 'cost' => 'Cost', 'stock' => 'In stock now'],
            'rows' => $rows,
            'totals' => ['number' => 'Total', 'quantity' => $rows->sum('quantity'), 'cost' => $rows->sum('cost')],
            'note' => 'Cost uses the unit price on the day each part was used.',
        ];
    }

    private function maintenanceCost(ReportFilter $filter): array
    {
        $parts = $this->partsCost($filter);
        $labor = $this->onEquipment(MaintenanceTask::query()->toBase(), $filter)
            ->whereBetween(DB::raw('COALESCE(maintenance_tasks.ended_at, maintenance_tasks.started_at)'), $filter->range())
            ->where('labor_cost', '>', 0)
            ->groupBy('equipment.id')
            ->selectRaw('equipment.id, SUM(labor_cost) AS cost')->pluck('cost', 'id');

        $rows = $this->perEquipment([$parts, $labor], fn (Equipment $e) => [
            'equipment' => $this->name($e),
            'department' => $e->department->name,
            'parts' => (float) $parts->get($e->id, 0),
            'labor' => (float) $labor->get($e->id, 0),
            'total' => (float) $parts->get($e->id, 0) + (float) $labor->get($e->id, 0),
        ])->sortByDesc('total')->values();

        return [
            'columns' => ['equipment' => 'Equipment', 'department' => 'Department', 'parts' => 'Parts cost', 'labor' => 'Labor cost', 'total' => 'Total cost'],
            'rows' => $rows,
            'totals' => ['equipment' => 'Total', 'parts' => $rows->sum('parts'), 'labor' => $rows->sum('labor'), 'total' => $rows->sum('total')],
            'note' => 'For information only. The system does not handle payments or invoices.',
        ];
    }

    /** @return Collection<int, int> Equipment id => number of faults. */
    private function faultCounts(ReportFilter $filter): Collection
    {
        return $filter->apply(MaintenanceRequest::countable()->toBase()->join('equipment', 'equipment.id', '=', 'maintenance_requests.equipment_id'))
            ->whereBetween('reported_at', $filter->range())
            ->groupBy('equipment.id')
            ->selectRaw('equipment.id, COUNT(*) AS total')->pluck('total', 'id')
            ->map(fn ($total) => (int) $total);
    }

    /** @return Collection<int, object> Equipment id => repairs, seconds, shortest, longest. */
    private function repairs(ReportFilter $filter): Collection
    {
        $seconds = 'TIMESTAMPDIFF(SECOND, started_at, ended_at)';

        return $this->onEquipment(MaintenanceTask::where('maintenance_tasks.status', TaskStatus::Complete)->toBase(), $filter)
            ->whereBetween('ended_at', $filter->range())
            ->groupBy('equipment.id')
            ->selectRaw("equipment.id, COUNT(*) AS repairs, SUM($seconds) AS seconds, MIN($seconds) AS shortest, MAX($seconds) AS longest")
            ->get()->keyBy('id');
    }

    private function averageRepairHours(ReportFilter $filter): ?float
    {
        $seconds = MaintenanceTask::where('status', TaskStatus::Complete)->whereBetween('ended_at', $filter->range())
            ->avg(DB::raw('TIMESTAMPDIFF(SECOND, started_at, ended_at)'));

        return $seconds === null ? null : $seconds / 3600;
    }

    /**
     * Length in hours of each time a device was down. Overlapping requests for the same
     * device are joined first, so one broken day never counts as two.
     *
     * @param  list<int>|null  $only  Limit to these devices.
     * @return Collection<int, list<float>> Equipment id => hours of each outage.
     */
    private function downtime(ReportFilter $filter, ?array $only = null): Collection
    {
        [$from, $to] = $filter->range();
        $end = min($to, CarbonImmutable::now())->getTimestamp();
        $outages = [];

        $rows = $filter->apply(MaintenanceRequest::countable()->toBase()->join('equipment', 'equipment.id', '=', 'maintenance_requests.equipment_id'))
            ->where('downtime_start', '<=', $to)
            ->where(fn (Builder $q) => $q->whereNull('downtime_end')->orWhere('downtime_end', '>', $from))
            ->when($only !== null, fn (Builder $q) => $q->whereIn('equipment.id', $only))
            ->get(['equipment.id', 'downtime_start', 'downtime_end'])
            ->sortBy('downtime_start');

        foreach ($rows as $row) {
            $start = max(strtotime($row->downtime_start), $from->getTimestamp());
            $stop = min($row->downtime_end ? strtotime($row->downtime_end) : $end, $end);
            $last = array_key_last($outages[$row->id] ?? []);

            if ($stop <= $start) {
                continue;
            }
            if ($last !== null && $start <= $outages[$row->id][$last][1]) {
                $outages[$row->id][$last][1] = max($outages[$row->id][$last][1], $stop);
            } else {
                $outages[$row->id][] = [$start, $stop];
            }
        }

        return collect($outages)->map(fn (array $list) => array_map(fn (array $outage) => ($outage[1] - $outage[0]) / 3600, $list));
    }

    /** @return Collection<int, string> Equipment id => cost of parts used. */
    private function partsCost(ReportFilter $filter): Collection
    {
        return $this->usage($filter)->groupBy('equipment.id')
            ->selectRaw('equipment.id, SUM(quantity_used * cost_at_use) AS cost')->pluck('cost', 'id');
    }

    /** @return Collection<string, int> Month (2026-11) => faults, also for months without faults. */
    private function faultsPerMonth(ReportFilter $filter): Collection
    {
        $counts = MaintenanceRequest::countable()->toBase()->whereBetween('reported_at', $filter->range())
            ->groupByRaw("DATE_FORMAT(reported_at, '%Y-%m')")
            ->selectRaw("DATE_FORMAT(reported_at, '%Y-%m') AS month, COUNT(*) AS total")->pluck('total', 'month');

        return collect(range(0, 5))
            ->map(fn (int $i) => $filter->from->addMonths($i)->format('Y-m'))
            ->mapWithKeys(fn (string $month) => [$month => (int) $counts->get($month, 0)]);
    }

    private function usage(ReportFilter $filter): Builder
    {
        return $this->onEquipment(DB::table('part_usage')->join('maintenance_tasks', 'maintenance_tasks.id', '=', 'part_usage.task_id'), $filter)
            ->whereBetween('used_at', $filter->range());
    }

    /** Links a query on tasks to the device and applies the department and device filters. */
    private function onEquipment(Builder $query, ReportFilter $filter): Builder
    {
        return $filter->apply($query
            ->join('maintenance_requests', 'maintenance_requests.id', '=', 'maintenance_tasks.request_id')
            ->join('equipment', 'equipment.id', '=', 'maintenance_requests.equipment_id'));
    }

    /**
     * One row for each device that appears in any of the given figures.
     *
     * @param  list<Collection<int, mixed>>  $figures
     * @param  callable(Equipment): array<string, mixed>  $row
     * @return Collection<int, array<string, mixed>>
     */
    private function perEquipment(array $figures, callable $row): Collection
    {
        $ids = collect($figures)->flatMap(fn (Collection $figure) => $figure->keys())->unique();

        return $ids->chunk(1000)
            ->flatMap(fn (Collection $chunk) => Equipment::with('department')->findMany($chunk))
            ->map($row)->values();
    }

    private function name(Equipment $equipment): string
    {
        return "{$equipment->title()} ({$equipment->asset_code})";
    }
}
