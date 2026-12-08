<?php

namespace Tests\Feature;

use App\Enums\RequestStatus;
use App\Models\AuditLog;
use App\Models\Equipment;
use App\Models\MaintenanceRequest;
use App\Models\MaintenanceTask;
use App\Models\PreventiveSchedule;
use App\Models\RequestStatusLog;
use App\Models\SparePart;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class DatabaseRulesTest extends TestCase
{
    public function test_tests_run_on_mysql_in_their_own_database(): void
    {
        $this->assertSame('mysql', DB::getDriverName());
        $this->assertSame('mems_test', DB::getDatabaseName());
    }

    public function test_equipment_with_history_cannot_be_deleted(): void
    {
        $equipment = Equipment::factory()->create();
        MaintenanceRequest::factory()->for($equipment)->create();

        $this->expectException(QueryException::class);
        $equipment->delete();
    }

    public function test_serial_number_may_be_blank_but_not_repeated(): void
    {
        Equipment::factory()->count(2)->create(['serial_number' => null]);
        Equipment::factory()->create(['serial_number' => 'SN-1']);

        $this->expectException(QueryException::class);
        Equipment::factory()->create(['serial_number' => 'SN-1']);
    }

    public function test_the_database_itself_refuses_impossible_quantities(): void
    {
        $task = MaintenanceTask::factory()->create();
        $part = SparePart::factory()->create();
        $schedule = PreventiveSchedule::factory()->create();

        $this->assertAllRefused(QueryException::class, [
            fn () => DB::table('part_usage')->insert([
                'task_id' => $task->id, 'spare_part_id' => $part->id, 'quantity_used' => 0, 'cost_at_use' => 1, 'used_at' => now(),
            ]),
            fn () => DB::table('spare_parts')->where('id', $part->id)->update(['quantity_in_stock' => -1]),
            fn () => DB::table('preventive_schedules')->where('id', $schedule->id)->update(['interval_days' => 0]),
        ]);
    }

    public function test_history_rows_cannot_be_changed_or_deleted(): void
    {
        $request = MaintenanceRequest::factory()->create();
        $log = RequestStatusLog::create([
            'request_id' => $request->id, 'new_status' => RequestStatus::Submitted, 'changed_by' => $request->reporter_id, 'changed_at' => now(),
        ]);
        $audit = AuditLog::create(['action' => 'test', 'entity_type' => 'Test', 'occurred_at' => now()]);

        $this->assertAllRefused(LogicException::class, [
            fn () => $log->update(['note' => 'changed']),
            fn () => $log->delete(),
            fn () => $audit->update(['action' => 'changed']),
            fn () => $audit->delete(),
        ]);
    }

    public function test_demo_data_loads_with_a_request_in_every_status(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertEqualsCanonicalizing(
            RequestStatus::values(),
            MaintenanceRequest::toBase()->distinct()->pluck('status')->all(),
        );
    }

    /**
     * @param  class-string<\Throwable>  $exception
     * @param  list<callable>  $attempts
     */
    private function assertAllRefused(string $exception, array $attempts): void
    {
        foreach ($attempts as $index => $attempt) {
            $refused = false;

            try {
                $attempt();
            } catch (\Throwable $error) {
                $this->assertInstanceOf($exception, $error);
                $refused = true;
            }

            $this->assertTrue($refused, "Attempt $index should have been refused.");
        }
    }
}
