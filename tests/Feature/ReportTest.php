<?php

namespace Tests\Feature;

use App\Enums\EquipmentStatus;
use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Enums\TaskStatus;
use App\Models\Department;
use App\Models\Equipment;
use App\Models\MaintenanceRequest;
use App\Models\MaintenanceTask;
use App\Models\PreventiveSchedule;
use App\Models\SparePart;
use Illuminate\Support\Collection;
use Tests\TestCase;

/**
 * Hand-worked example for November 2026, seen on 30 November at 12:00.
 *
 * X-ray (Radiology)
 *   fault 1  reported 2 Nov 08:00, down from 08:00, repaired 10:00-14:00 (4 h), labor 50, 2 cables at 8.00
 *            downtime 08:00-14:00 = 6 h
 *   fault 2  reported 10 Nov 08:00, down from 08:00, repaired 09:00-11:00 (2 h), labor 30
 *   fault 3  reported 10 Nov 10:00, down from 10:00, repaired 11:00-12:00 (1 h), labor 0
 *            faults 2 and 3 overlap: downtime 08:00-12:00 = 4 h, not 5 h
 *   total    3 faults, 3 repairs, 7 h repair, 2 outages, 10 h downtime, labor 80, parts 16
 *
 * Pump (Surgery)
 *   fault 4  reported 30 Oct 12:00, down from 31 Oct 22:00, repaired 1 Nov 01:00-03:00 (2 h), labor 20, 1 sensor at 28.00
 *            not a November fault, but the repair, the cost and 3 h of downtime are in November
 *   fault 5  reported 30 Nov 09:00, still down at 12:00 = 3 h
 *   rejected 15 Nov, never counts
 *   total    1 fault, 1 repair, 2 h repair, 2 outages, 6 h downtime, labor 20, parts 28
 */
class ReportTest extends TestCase
{
    private Equipment $xray;

    private Equipment $pump;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-30 12:00:00');

        $this->xray = Equipment::factory()->for(Department::factory()->create(['name' => 'Radiology']))->create(['name' => 'X-Ray Machine', 'model' => 'RX-12', 'asset_code' => 'EQ-0012']);
        $this->pump = Equipment::factory()->for(Department::factory()->create(['name' => 'Surgery']))->create(['name' => 'Infusion Pump', 'model' => 'IP-9', 'asset_code' => 'EQ-0101']);
        $cable = SparePart::factory()->create(['part_number' => 'HC-2', 'name' => 'HDMI cable', 'unit_cost' => 99]);
        $sensor = SparePart::factory()->create(['part_number' => 'PS-9', 'name' => 'Sensor', 'unit_cost' => 99]);

        $this->fault($this->xray, '2026-11-02 08:00', '2026-11-02 08:00', ['2026-11-02 10:00', '2026-11-02 14:00'], 50, [$cable->id => [2, 8]]);
        $this->fault($this->xray, '2026-11-10 08:00', '2026-11-10 08:00', ['2026-11-10 09:00', '2026-11-10 11:00'], 30);
        $this->fault($this->xray, '2026-11-10 10:00', '2026-11-10 10:00', ['2026-11-10 11:00', '2026-11-10 12:00'], 0);
        $this->fault($this->pump, '2026-10-30 12:00', '2026-10-31 22:00', ['2026-11-01 01:00', '2026-11-01 03:00'], 20, [$sensor->id => [1, 28]]);
        MaintenanceRequest::factory()->for($this->pump)->create(['reported_at' => '2026-11-30 09:00', 'downtime_start' => '2026-11-30 09:00']);
        MaintenanceRequest::factory()->for($this->pump)->status(RequestStatus::Closed)
            ->create(['reported_at' => '2026-11-15 09:00', 'downtime_start' => '2026-11-15 09:00', 'downtime_end' => '2026-11-15 18:00']);

        $this->actingAs($this->user(Role::HospitalManagement));
    }

    /**
     * @param  array{string, string}  $repair
     * @param  array<int, array{int, float}>  $parts
     */
    private function fault(Equipment $equipment, string $reported, string $down, array $repair, float $labor, array $parts = []): void
    {
        $request = MaintenanceRequest::factory()->for($equipment)->status(RequestStatus::Closed)
            ->create(['reported_at' => $reported, 'downtime_start' => $down, 'downtime_end' => $repair[1]]);
        $task = MaintenanceTask::factory()->create([
            'request_id' => $request->id, 'started_at' => $repair[0], 'ended_at' => $repair[1], 'labor_cost' => $labor, 'status' => TaskStatus::Complete,
        ]);
        foreach ($parts as $id => [$quantity, $cost]) {
            $task->parts()->attach($id, ['quantity_used' => $quantity, 'cost_at_use' => $cost, 'used_at' => $repair[1]]);
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{rows: Collection<int, array<string, mixed>>, totals: array<string, mixed>}
     */
    private function report(string $type, array $filters = []): array
    {
        return $this->get(route('reports.index', ['type' => $type, 'from' => '2026-11-01', 'to' => '2026-11-30', ...$filters]))
            ->assertOk()->viewData('report');
    }

    public function test_faults_by_equipment(): void
    {
        ['rows' => $rows, 'totals' => $totals] = $this->report('FaultsByEquipment');

        $this->assertSame(['X-Ray Machine RX-12 (EQ-0012)', 'Infusion Pump IP-9 (EQ-0101)'], $rows->pluck('equipment')->all());
        $this->assertSame([3, 1], $rows->pluck('faults')->all());
        $this->assertEqualsWithDelta([7 / 3, 2.0], $rows->pluck('repair')->all(), 0.001);
        $this->assertEquals([10, 6], $rows->pluck('downtime')->all());
        $this->assertEquals([16, 28], $rows->pluck('parts')->all());
        $this->assertSame(['Frequent faults', ''], $rows->pluck('flag')->all());
        $this->assertEquals(['equipment' => 'Total', 'faults' => 4, 'repair' => 9 / 4, 'downtime' => 16, 'parts' => 44], $totals);
    }

    public function test_repair_time(): void
    {
        ['rows' => $rows, 'totals' => $totals] = $this->report('RepairTime');
        $xray = $rows->firstWhere('equipment', 'X-Ray Machine RX-12 (EQ-0012)');

        $this->assertEquals([3, 1, 4, 7], [$xray['count'], $xray['shortest'], $xray['longest'], $xray['total']]);
        $this->assertEquals(['equipment' => 'Total', 'count' => 4, 'average' => 9 / 4, 'shortest' => 1, 'longest' => 4, 'total' => 9], $totals);
    }

    public function test_downtime(): void
    {
        ['rows' => $rows, 'totals' => $totals] = $this->report('Downtime');

        $this->assertEquals([2, 2], $rows->pluck('outages')->all());
        $this->assertEquals([6, 3], $rows->pluck('longest')->all());
        $this->assertEquals([10, 6], $rows->pluck('total')->all());
        $this->assertEqualsWithDelta(100 * 10 / (29 * 24 + 12), $rows[0]['share'], 0.001);
        $this->assertEquals(16, $totals['total']);
    }

    public function test_parts_usage_and_cost(): void
    {
        ['rows' => $parts, 'totals' => $partTotals] = $this->report('PartsUsage');
        $this->assertSame([['HC-2', 2, 16.0], ['PS-9', 1, 28.0]], $parts->map(fn ($row) => [$row['number'], $row['quantity'], $row['cost']])->all());
        $this->assertEquals([3, 44], [$partTotals['quantity'], $partTotals['cost']]);

        ['rows' => $cost, 'totals' => $costTotals] = $this->report('MaintenanceCost');
        $this->assertEquals([[16, 80, 96], [28, 20, 48]], $cost->map(fn ($row) => [$row['parts'], $row['labor'], $row['total']])->all());
        $this->assertEquals(['equipment' => 'Total', 'parts' => 44, 'labor' => 100, 'total' => 144], $costTotals);
    }

    public function test_period_department_and_equipment_filters(): void
    {
        foreach (['FaultsByEquipment', 'RepairTime', 'Downtime', 'MaintenanceCost'] as $type) {
            $this->assertCount(1, $this->report($type, ['department' => $this->pump->department_id])['rows'], $type);
            $this->assertStringContainsString('EQ-0012', $this->report($type, ['equipment' => $this->xray->id])['rows']->sole()['equipment']);
            $this->assertCount(0, $this->report($type, ['from' => '2026-01-01', 'to' => '2026-01-31'])['rows'], $type);
        }
        $this->assertSame('PS-9', $this->report('PartsUsage', ['department' => $this->pump->department_id])['rows']->sole()['number']);

        // October holds the pump's fault and the first two hours of its downtime.
        $october = $this->report('FaultsByEquipment', ['from' => '2026-10-01', 'to' => '2026-10-31'])['rows']->sole();
        $this->assertEquals([1, null, 0], [$october['faults'], $october['repair'], $october['parts']]);
        $this->assertEqualsWithDelta(2, $october['downtime'], 0.001);

        $this->get(route('reports.index', ['from' => '2026-11-30', 'to' => '2026-11-01']))->assertSessionHasErrors('to');
        $this->get(route('reports.index', ['type' => 'Nonsense']))->assertSessionHasErrors('type');
    }

    public function test_csv_matches_the_report_and_disarms_formulas(): void
    {
        $this->xray->update(['name' => '=HYPERLINK("http://example.test")', 'model' => null]);
        $response = $this->get(route('reports.csv', ['type' => 'MaintenanceCost', 'from' => '2026-11-01', 'to' => '2026-11-30']))
            ->assertOk()->assertDownload('MaintenanceCost_2026-11-01_2026-11-30.csv');
        $csv = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBFEquipment,Department,\"Parts cost\"", $csv);
        $lines = array_map(fn ($line) => str_getcsv($line, escape: ''), explode("\n", trim($csv)));
        $this->assertSame('\'=HYPERLINK("http://example.test") (EQ-0012)', $lines[1][0]);
        $this->assertSame(['Total', '', '44', '100', '144'], $lines[3]);
    }

    public function test_print_page(): void
    {
        $this->get(route('reports.print', ['type' => 'Downtime', 'from' => '2026-11-01', 'to' => '2026-11-30', 'department' => $this->xray->department_id]))
            ->assertOk()->assertSee('Radiology')->assertSee('10.00')->assertDontSee('Infusion Pump');
    }

    public function test_dashboard_figures(): void
    {
        Equipment::factory()->create(['status' => EquipmentStatus::Retired]);
        $this->pump->update(['status' => EquipmentStatus::OutOfService]);
        PreventiveSchedule::factory()->for($this->xray)->create(['next_due_date' => '2026-11-29']);
        PreventiveSchedule::factory()->for($this->xray)->create(['next_due_date' => '2026-11-29', 'is_active' => false]);

        $page = $this->get(route('dashboard'))->assertOk()->assertSee('2.3 h');

        $this->assertSame([2, 1, 1], [$page->viewData('totalEquipment'), $page->viewData('openFaults'), $page->viewData('overdue')]);
        $this->assertSame([0, 0, 0, 0, 1, 4], $page->viewData('faultsPerMonth')->pluck('count')->all());
        $this->assertSame([3, 2], $page->viewData('mostFaults')->pluck('faults')->all());
        $this->assertEquals([10, 8], $page->viewData('mostFaults')->pluck('downtime')->all());
        $this->assertSame([1, 0, 1], $page->viewData('statuses')->pluck('count')->all());
        $this->assertSame([$this->xray->id], $page->viewData('frequent')->keys()->all());
    }

    public function test_the_officer_sees_late_repairs_that_are_still_open(): void
    {
        $assigned = MaintenanceTask::factory()->create(['target_completion_date' => today()->subDays(2)]);
        $started = MaintenanceTask::factory()->inProgress()->create(['target_completion_date' => today()->subDay()]);
        MaintenanceTask::factory()->create(['target_completion_date' => today()]);
        MaintenanceTask::factory()->create(['target_completion_date' => today()->subDay(), 'status' => 'Complete', 'started_at' => now()->subHours(2), 'ended_at' => now(), 'test_result' => 'Passed']);

        $late = $this->actingAs($this->user(Role::MaintenanceOfficer))->get(route('dashboard'))->assertOk()->viewData('lateRepairs');
        $this->assertSame([2, [$assigned->id, $started->id]], [$late['total'], $late['rows']->modelKeys()]);
    }

    public function test_empty_system_shows_a_working_dashboard_for_the_officer(): void
    {
        MaintenanceTask::query()->each(fn ($task) => $task->parts()->detach());
        MaintenanceTask::query()->delete();
        MaintenanceRequest::query()->delete();
        Equipment::query()->delete();

        $this->actingAs($this->user(Role::MaintenanceOfficer))->get(route('dashboard'))->assertOk()->assertSee('No faults in this period.');
        $this->get(route('reports.index'))->assertOk()->assertSee('Nothing was recorded');
    }
}
