<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Fills the TEST database with the volume named in NFR-05: 5,000 devices and 50,000
 * requests over three years. See "Performance check" in README.md.
 */
class LoadTestSeeder extends Seeder
{
    private const EQUIPMENT = 5_000;

    private const REQUESTS = 50_000;

    private const OPEN = 400; // the newest requests are still open

    public function run(): void
    {
        if (DB::getDatabaseName() !== 'mems_test') {
            throw new RuntimeException('The load test only runs on mems_test, never on real data.');
        }

        mt_srand(2026); // the same data every time
        $now = now()->toDateTimeString();
        $password = Hash::make(config('mems.demo_password'));

        $this->insert('departments', range(1, 20), fn (int $i) => ['id' => $i, 'name' => "Department $i", 'location' => "Floor $i", 'created_at' => $now]);
        $roles = ['SystemAdministrator', 'MaintenanceOfficer', 'HospitalManagement', 'DepartmentStaff', 'Technician'];
        $this->insert('users', range(1, 135), fn (int $i) => [
            'id' => $i, 'full_name' => "User $i", 'email' => "user$i@mems.test", 'password_hash' => $password, 'created_at' => $now,
            'role' => $roles[$i <= 4 ? $i - 1 : ($i <= 105 ? 3 : 4)], 'department_id' => ($i % 20) + 1,
        ]);
        $names = ['X-Ray Machine', 'Ventilator', 'Infusion Pump', 'Patient Monitor', 'ECG', 'Defibrillator', 'Ultrasound Scanner', 'Anesthesia Machine'];
        $levels = ['Low', 'Medium', 'High', 'Critical'];
        $this->insert('equipment', range(1, self::EQUIPMENT), fn (int $i) => [
            'id' => $i, 'asset_code' => sprintf('EQ-%05d', $i), 'name' => $names[$i % 8], 'model' => 'M-'.($i % 40), 'serial_number' => "SN-$i",
            'department_id' => ($i % 20) + 1, 'location' => 'Room '.($i % 60), 'importance' => $levels[mt_rand(0, 3)], 'status' => 'Operational', 'created_at' => $now,
        ]);
        $this->insert('spare_parts', range(1, 300), fn (int $i) => [
            'id' => $i, 'part_number' => "P-$i", 'name' => "Part $i", 'quantity_in_stock' => mt_rand(0, 60), 'reorder_level' => 5, 'unit_cost' => mt_rand(5, 300), 'created_at' => $now,
        ]);

        $step = intdiv(3 * 365 * 86400, self::REQUESTS);
        $start = now()->timestamp - self::REQUESTS * $step;
        $at = fn (int $i, int $hours = 0) => date('Y-m-d H:i:s', $start + $i * $step + $hours * 3600);
        $closed = fn (int $i) => $i <= self::REQUESTS - self::OPEN;

        $this->insert('maintenance_requests', range(1, self::REQUESTS), function (int $i) use ($at, $closed, $levels, $now) {
            $device = mt_rand(1, self::EQUIPMENT);

            return [
                'id' => $i, 'request_no' => sprintf('REQ-%s-%05d', substr($at($i), 0, 4), $i), 'equipment_id' => $device,
                'reporter_id' => 4 + mt_rand(0, 100), 'description' => "Fault number $i on this device.", 'reported_at' => $at($i),
                'priority' => $levels[mt_rand(0, 3)], 'status' => $closed($i) ? 'Closed' : 'Submitted', 'downtime_start' => $at($i),
                'downtime_end' => $closed($i) ? $at($i, 8) : null, 'closed_at' => $closed($i) ? $at($i, 10) : null, 'created_at' => $now,
            ];
        });
        $repaired = range(1, self::REQUESTS - self::OPEN);
        $this->insert('maintenance_tasks', $repaired, fn (int $i) => [
            'id' => $i, 'request_id' => $i, 'technician_id' => mt_rand(106, 135), 'assigned_by' => 2, 'assigned_at' => $at($i, 1), 'started_at' => $at($i, 3),
            'ended_at' => $at($i, 8), 'work_performed' => 'Repaired.', 'test_result' => 'Passed', 'labor_cost' => mt_rand(10, 90), 'status' => 'Complete', 'created_at' => $now,
        ]);
        $this->insert('part_usage', array_filter($repaired, fn (int $i) => $i % 2 === 0), fn (int $i) => [
            'task_id' => $i, 'spare_part_id' => mt_rand(1, 300), 'quantity_used' => mt_rand(1, 3), 'cost_at_use' => mt_rand(5, 300), 'used_at' => $at($i, 8),
        ]);

        foreach (['Submitted', 'UnderReview', 'Assigned', 'InProgress', 'Complete', 'Closed'] as $n => $status) {
            $this->insert('request_status_logs', $n === 0 ? range(1, self::REQUESTS) : $repaired, fn (int $i) => [
                'request_id' => $i, 'new_status' => $status, 'changed_by' => 2, 'changed_at' => $at($i, $n),
            ]);
        }
        $this->insert('preventive_schedules', range(1, self::EQUIPMENT), fn (int $i) => [
            'equipment_id' => $i, 'assigned_technician_id' => mt_rand(106, 135), 'created_by' => 2, 'title' => 'Inspection', 'interval_days' => 180,
            'next_due_date' => today()->addDays(mt_rand(20, 180))->toDateString(), 'status' => 'Scheduled', 'created_at' => $now,
        ]);

        $this->command?->info('Sign in as user1 to user5@mems.test. Users: '.User::count());
    }

    /**
     * @param  iterable<int>  $ids
     * @param  callable(int): array<string, mixed>  $row
     */
    private function insert(string $table, iterable $ids, callable $row): void
    {
        foreach (collect($ids)->chunk(1000) as $chunk) {
            DB::table($table)->insert($chunk->map($row)->values()->all());
        }
    }
}
