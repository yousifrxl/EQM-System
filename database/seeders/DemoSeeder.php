<?php

namespace Database\Seeders;

use App\Enums\EquipmentStatus;
use App\Enums\Level;
use App\Enums\NotificationType;
use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Enums\ScheduleStatus;
use App\Enums\TaskStatus;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Equipment;
use App\Models\MaintenanceRequest;
use App\Models\MaintenanceTask;
use App\Models\Notification;
use App\Models\PreventiveMaintenanceLog;
use App\Models\PreventiveSchedule;
use App\Models\RequestStatusLog;
use App\Models\SparePart;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Fictional demo data based on the wireframes: accounts for all five roles,
 * equipment, six months of repairs, and one request in every status.
 */
class DemoSeeder extends Seeder
{
    /** @var array<string, User> */
    private array $users = [];

    /** @var array<string, Equipment> */
    private array $equipment = [];

    /** @var array<string, SparePart> */
    private array $parts = [];

    /** @var array<int, int> Last request number used in each year. */
    private array $sequence = [];

    public function run(): void
    {
        if (! config('mems.demo_password')) {
            throw new RuntimeException('Set DEMO_PASSWORD in .env before seeding the demo accounts.');
        }

        DB::transaction(function () {
            $this->users();
            $this->equipment();
            $this->parts();
            $this->repairHistory();
            $this->openRequests();
            $this->preventive();
        });
    }

    private function users(): void
    {
        $departments = collect([
            'Radiology' => 'Ground floor, west wing',
            'ICU' => 'Second floor',
            'Surgery' => 'First floor, theatres',
            'Cardiology' => 'Third floor',
            'Maintenance' => 'Basement workshop',
        ])->map(fn (string $location, string $name) => Department::create(compact('name', 'location')));

        foreach ([
            ['admin', 'L. Mansour', Role::SystemAdministrator, null, null],
            ['officer', 'H. Faraj', Role::MaintenanceOfficer, 'Maintenance', null],
            ['management', 'R. Nasser', Role::HospitalManagement, null, null],
            ['f.ali', 'F. Ali', Role::DepartmentStaff, 'Radiology', null],
            ['n.khaled', 'N. Khaled', Role::DepartmentStaff, 'ICU', null],
            ['s.younis', 'S. Younis', Role::DepartmentStaff, 'Cardiology', null],
            ['d.hamad', 'D. Hamad', Role::DepartmentStaff, 'Surgery', null],
            ['a.salem', 'A. Salem', Role::Technician, 'Maintenance', 'Radiology equipment'],
            ['m.omar', 'M. Omar', Role::Technician, 'Maintenance', 'Life-support equipment'],
        ] as [$key, $name, $role, $department, $specialization]) {
            $this->users[$key] = User::create([
                'full_name' => $name,
                'email' => "$key@mems.test",
                'password_hash' => config('mems.demo_password'),
                'role' => $role,
                'department_id' => $department ? $departments[$department]->id : null,
                'specialization' => $specialization,
            ]);
        }
    }

    private function equipment(): void
    {
        $departments = Department::pluck('id', 'name');

        foreach ([
            // code, name, model, manufacturer, department, location, importance, bought (years ago)
            ['EQ-0012', 'X-Ray Machine', 'RX-12', 'ACME Medical', 'Radiology', 'Room R2', Level::Critical, 5],
            ['EQ-0013', 'X-Ray Machine', 'RX-10', 'ACME Medical', 'Radiology', 'Room R3', Level::High, 7],
            ['EQ-0020', 'Ultrasound Scanner', 'US-4', 'Sonaris', 'Radiology', 'Room R5', Level::Medium, 3],
            ['EQ-0045', 'Ventilator', 'V-204', 'BreathWell', 'ICU', 'Bed 4', Level::Critical, 4],
            ['EQ-0046', 'Ventilator', 'V-204', 'BreathWell', 'ICU', 'Bed 5', Level::Critical, 4],
            ['EQ-0051', 'Patient Monitor', 'PM-7', 'VitaSign', 'ICU', 'Bed 2', Level::High, 2],
            ['EQ-0052', 'Patient Monitor', 'PM-7', 'VitaSign', 'ICU', 'Bed 3', Level::High, 2],
            ['EQ-0101', 'Infusion Pump', 'IP-9', 'FlowMed', 'Surgery', 'OR 1', Level::High, 3],
            ['EQ-0102', 'Infusion Pump', 'IP-9', 'FlowMed', 'Surgery', 'OR 2', Level::High, 3],
            ['EQ-0110', 'Anesthesia Machine', 'AN-3', 'BreathWell', 'Surgery', 'OR 1', Level::Critical, 6],
            ['EQ-0133', 'ECG', 'EC-33', 'CardioLine', 'Cardiology', 'Room C1', Level::Medium, 5],
            ['EQ-0134', 'ECG', 'EC-40', 'CardioLine', 'Cardiology', 'Room C2', Level::Medium, 1],
            ['EQ-0140', 'Defibrillator', 'DF-2', 'CardioLine', 'Cardiology', 'Crash cart', Level::Critical, 4],
            ['EQ-0008', 'Film Processor', 'FP-1', 'ACME Medical', 'Radiology', 'Store', Level::Low, 14],
        ] as [$code, $name, $model, $manufacturer, $department, $location, $importance, $years]) {
            $bought = today()->subYears($years)->subDays(40);

            $this->equipment[$code] = Equipment::create([
                'asset_code' => $code,
                'name' => $name,
                'model' => $model,
                'manufacturer' => $manufacturer,
                'serial_number' => 'SN-'.(48000 + (int) substr($code, 3)).'-77',
                'department_id' => $departments[$department],
                'location' => $location,
                'importance' => $importance,
                'status' => $code === 'EQ-0008' ? EquipmentStatus::Retired : EquipmentStatus::Operational,
                'purchase_date' => $bought,
                'warranty_expiry' => $bought->copy()->addYears(5),
            ]);
        }
    }

    private function parts(): void
    {
        foreach ([
            ['HC-2', 'HDMI cable', 12, 5, 8],
            ['PB-31', 'Power board X-Ray', 1, 2, 240],
            ['FL-8', 'Ventilator filter', 30, 10, 15],
            ['BT-12', 'Backup battery 12 V', 9, 4, 45],
            ['EL-3', 'ECG lead set', 6, 6, 32],
            ['PS-9', 'Infusion pump sensor', 7, 3, 28],
        ] as [$number, $name, $stock, $reorder, $cost]) {
            $part = new SparePart(['part_number' => $number, 'name' => $name, 'reorder_level' => $reorder, 'unit_cost' => $cost]);
            $part->quantity_in_stock = $stock;
            $part->save();
            $this->parts[$number] = $part;
        }
    }

    /** Finished repairs, oldest first. */
    private function repairHistory(): void
    {
        foreach ([
            // days ago, equipment, priority, hours until start, repair hours, fault, work done, parts, labor cost
            [176, 'EQ-0012', Level::High, 3, 5.0, 'Exposure stops halfway.', 'Reseated the high-voltage connector.', [], 60],
            [168, 'EQ-0045', Level::Critical, 1, 2.5, 'High-pressure alarm will not clear.', 'Replaced the blocked filter.', ['FL-8' => 1], 40],
            [155, 'EQ-0101', Level::Medium, 5, 1.5, 'Pump reports the wrong flow rate.', 'Replaced and calibrated the flow sensor.', ['PS-9' => 1], 30],
            [149, 'EQ-0012', Level::High, 2, 4.0, 'Image is too dark.', 'Adjusted the exposure settings and tested.', [], 50],
            [141, 'EQ-0133', Level::Low, 20, 1.0, 'Lead II trace is noisy.', 'Replaced the lead set.', ['EL-3' => 1], 20],
            [133, 'EQ-0051', Level::Medium, 4, 1.5, 'Screen goes blank now and then.', 'Replaced the display cable.', ['HC-2' => 1], 25],
            [121, 'EQ-0045', Level::Critical, 1, 3.5, 'Switches off when moved.', 'Replaced the backup battery.', ['BT-12' => 1], 45],
            [112, 'EQ-0110', Level::Critical, 2, 4.5, 'Vaporizer warning light stays on.', 'Cleaned the sensor and ran the leak test.', [], 70],
            [104, 'EQ-0012', Level::Critical, 1, 8.0, 'Machine does not power on.', 'Replaced the power board.', ['PB-31' => 1], 110],
            [97, 'EQ-0101', Level::High, 3, 2.0, 'Occlusion alarm with a clear line.', 'Replaced the pressure sensor.', ['PS-9' => 1], 35],
            [90, 'EQ-0020', Level::Low, 26, 1.0, 'Trolley wheel is stuck.', 'Freed and greased the wheel.', [], 15],
            [83, 'EQ-0046', Level::High, 2, 2.0, 'Filter change alarm.', 'Replaced both filters.', ['FL-8' => 2], 30],
            [74, 'EQ-0045', Level::Critical, 1, 3.0, 'Oxygen reading drifts.', 'Calibrated the oxygen sensor.', [], 45],
            [66, 'EQ-0012', Level::High, 4, 6.5, 'Table does not move.', 'Repaired the motor wiring.', [], 90],
            [58, 'EQ-0140', Level::Critical, 1, 1.5, 'Battery fails the self-test.', 'Replaced the battery.', ['BT-12' => 1], 25],
            [51, 'EQ-0102', Level::Medium, 6, 1.5, 'Keypad does not respond.', 'Cleaned the keypad contacts.', [], 25],
            [43, 'EQ-0052', Level::Medium, 5, 2.0, 'No blood pressure reading.', 'Replaced the cuff connector.', [], 30],
            [36, 'EQ-0045', Level::Critical, 1, 2.5, 'Low-volume alarm.', 'Replaced the filter and checked for leaks.', ['FL-8' => 1], 40],
            [29, 'EQ-0133', Level::Medium, 8, 1.5, 'Prints blank pages.', 'Cleaned the print head.', [], 20],
            [22, 'EQ-0101', Level::High, 2, 2.5, 'Will not charge.', 'Replaced the backup battery.', ['BT-12' => 1], 35],
        ] as [$daysAgo, $code, $priority, $wait, $hours, $fault, $work, $parts, $labor]) {
            $reported = CarbonImmutable::today()->subDays($daysAgo)->setTime(8 + $daysAgo % 5, ($daysAgo * 7) % 60);
            $started = $reported->addHours($wait);
            $ended = $started->addMinutes((int) ($hours * 60));

            $request = $this->request($code, $reported, $fault, $priority, $priority->points() >= 3);
            $task = $this->assign($request, $reported->addMinutes(40));
            $this->start($request, $task, $started);
            $this->complete($request, $task, $ended, $work, $parts, $labor);
            $this->move($request, RequestStatus::Closed, $request->reporter, $ended->addHours(2), ['closed_at' => $ended->addHours(2)]);
        }
    }

    /** One request in each unfinished status, so every screen has something to show. */
    private function openRequests(): void
    {
        $now = CarbonImmutable::now()->startOfMinute();

        $complete = $this->request('EQ-0051', $now->subDays(6), 'Alarm volume is too low to hear.', Level::Medium, false);
        $task = $this->assign($complete, $now->subDays(6)->addHour());
        $this->start($complete, $task, $now->subDays(5));
        $this->complete($complete, $task, $now->subDays(5)->addMinutes(95), 'Replaced the speaker and tested all alarm levels.', [], 25);

        $assigned = $this->request('EQ-0133', $now->subDays(2), 'Paper feed is jammed and the cover does not close.', Level::Medium, true);
        $this->assign($assigned, $now->subDay());

        $inProgress = $this->request('EQ-0012', $now->subHours(28), 'Powered on, no image on screen.', Level::Critical, true);
        $task = $this->assign($inProgress, $now->subHours(27), 'Check the power board first.');
        $this->start($inProgress, $task, $now->subHours(3));

        $review = $this->request('EQ-0102', $now->subHours(7), 'Pump stops after ten minutes and shows error E4.', null, true);
        $this->move($review, RequestStatus::UnderReview, $this->users['officer'], $now->subHours(5));

        $new = $this->request('EQ-0046', $now->subMinutes(50), 'Screen flickers when the arm is moved.', null, false);
        $this->notify('officer', NotificationType::NewRequest, "New request {$new->request_no}: Ventilator V-204 (ICU).", $new, $now->subMinutes(50));
    }

    private function preventive(): void
    {
        foreach ([
            // equipment, task, interval in days, days until due, technician
            ['EQ-0045', 'Quarterly inspection', 90, 5, 'm.omar'],
            ['EQ-0133', 'Calibration check', 180, -7, 'a.salem'],
            ['EQ-0012', 'Annual service', 365, 38, 'a.salem'],
            ['EQ-0140', 'Monthly battery test', 30, 11, 'm.omar'],
            ['EQ-0110', 'Leak and alarm test', 60, -2, 'm.omar'],
            ['EQ-0101', 'Flow calibration', 120, 64, 'm.omar'],
        ] as [$code, $title, $interval, $dueIn, $technician]) {
            $due = CarbonImmutable::today()->addDays($dueIn);
            $lastDone = $due->subDays($interval);

            $schedule = PreventiveSchedule::create([
                'equipment_id' => $this->equipment[$code]->id,
                'assigned_technician_id' => $this->users[$technician]->id,
                'created_by' => $this->users['officer']->id,
                'title' => $title,
                'interval_days' => $interval,
                'last_done_date' => $lastDone,
                'next_due_date' => $due,
                'status' => ScheduleStatus::forDueDate($due, $interval),
            ]);

            PreventiveMaintenanceLog::create([
                'schedule_id' => $schedule->id,
                'technician_id' => $this->users[$technician]->id,
                'completed_at' => $lastDone->setTime(10, 30),
                'work_performed' => "$title carried out to the manufacturer's checklist.",
                'test_result' => 'Passed',
                'next_due_date' => $due,
            ]);

            if ($schedule->status === ScheduleStatus::Overdue) {
                $message = "Overdue: $title for {$this->equipment[$code]->title()}, due {$due->format('j M Y')}.";
                $this->notify('officer', NotificationType::PreventiveDue, $message, $schedule, $due->addDay()->setTime(8, 0));
                $this->notify($technician, NotificationType::PreventiveDue, $message, $schedule, $due->addDay()->setTime(8, 0));
            }
        }
    }

    private function request(string $code, CarbonImmutable $at, string $fault, ?Level $priority, bool $deviceUnusable): MaintenanceRequest
    {
        $equipment = $this->equipment[$code];
        $reporter = collect($this->users)->first(
            fn (User $user) => $user->role === Role::DepartmentStaff && $user->department_id === $equipment->department_id
        );
        $number = $this->sequence[$at->year] = ($this->sequence[$at->year] ?? 0) + 1;

        $request = MaintenanceRequest::create([
            'request_no' => sprintf('REQ-%d-%04d', $at->year, $number),
            'equipment_id' => $equipment->id,
            'reporter_id' => $reporter->id,
            'description' => $fault,
            'reported_at' => $at,
            'service_impact' => $priority,
            'priority' => $priority,
            'status' => RequestStatus::Submitted,
            'downtime_start' => $deviceUnusable ? $at : null,
        ]);
        $request->setRelation('reporter', $reporter);
        $this->log($request, null, RequestStatus::Submitted, $reporter, $at);

        if ($deviceUnusable) {
            $equipment->update(['status' => EquipmentStatus::OutOfService]);
        }

        return $request;
    }

    private function assign(MaintenanceRequest $request, CarbonImmutable $at, ?string $instructions = null): MaintenanceTask
    {
        $officer = $this->users['officer'];
        $forSalem = [$this->equipment['EQ-0012']->id, $this->equipment['EQ-0020']->id, $this->equipment['EQ-0133']->id];
        $key = in_array($request->equipment_id, $forSalem, true) ? 'a.salem' : 'm.omar';
        $technician = $this->users[$key];

        $this->move($request, RequestStatus::UnderReview, $officer, $at->subMinutes(20));
        $this->move($request, RequestStatus::Assigned, $officer, $at);

        $task = MaintenanceTask::create([
            'request_id' => $request->id,
            'technician_id' => $technician->id,
            'assigned_by' => $officer->id,
            'assigned_at' => $at,
            'target_completion_date' => $at->addDays(2),
            'instructions' => $instructions,
            'status' => TaskStatus::Assigned,
        ]);
        $task->setRelation('technician', $technician);

        AuditLog::create([
            'actor_id' => $officer->id,
            'action' => 'task.assigned',
            'entity_type' => 'MaintenanceTask',
            'entity_id' => $task->id,
            'new_values' => ['request' => $request->request_no, 'technician' => $technician->full_name],
            'occurred_at' => $at,
        ]);

        if ($at->gt(now()->subDays(3))) {
            $this->notify($key, NotificationType::TaskAssigned, "You were assigned {$request->request_no}.", $task, $at);
        }

        return $task;
    }

    private function start(MaintenanceRequest $request, MaintenanceTask $task, CarbonImmutable $at): void
    {
        $task->update(['status' => TaskStatus::InProgress, 'started_at' => $at]);
        $this->move($request, RequestStatus::InProgress, $task->technician, $at, ['downtime_start' => $request->downtime_start ?? $at]);
        $this->setEquipmentStatus($request, EquipmentStatus::UnderMaintenance);
    }

    /** @param array<string, int> $parts */
    private function complete(MaintenanceRequest $request, MaintenanceTask $task, CarbonImmutable $at, string $work, array $parts, int $labor): void
    {
        $task->update([
            'status' => TaskStatus::Complete,
            'ended_at' => $at,
            'diagnosis' => "Confirmed the reported fault: {$request->description}",
            'work_performed' => $work,
            'test_result' => 'Tested after repair. Working correctly.',
            'labor_cost' => $labor,
        ]);

        foreach ($parts as $number => $quantity) {
            $task->parts()->attach($this->parts[$number]->id, [
                'quantity_used' => $quantity,
                'cost_at_use' => $this->parts[$number]->unit_cost,
                'used_at' => $at,
            ]);
        }

        $this->move($request, RequestStatus::Complete, $task->technician, $at, ['downtime_end' => $at]);
        $this->setEquipmentStatus($request, EquipmentStatus::Operational);
    }

    private function setEquipmentStatus(MaintenanceRequest $request, EquipmentStatus $status): void
    {
        collect($this->equipment)->firstWhere('id', $request->equipment_id)->update(['status' => $status]);
    }

    /** @param array<string, mixed> $changes */
    private function move(MaintenanceRequest $request, RequestStatus $to, User $by, CarbonImmutable $at, array $changes = []): void
    {
        $from = $request->status;
        $request->update([...$changes, 'status' => $to]);
        $this->log($request, $from, $to, $by, $at);
    }

    private function log(MaintenanceRequest $request, ?RequestStatus $from, RequestStatus $to, User $by, CarbonImmutable $at): void
    {
        RequestStatusLog::create([
            'request_id' => $request->id,
            'old_status' => $from,
            'new_status' => $to,
            'changed_by' => $by->id,
            'changed_at' => $at,
        ]);
    }

    private function notify(string $user, NotificationType $type, string $message, Model $related, CarbonImmutable $at): void
    {
        Notification::create([
            'user_id' => $this->users[$user]->id,
            'type' => $type,
            'message' => $message,
            'related_type' => class_basename($related),
            'related_id' => $related->getKey(),
            'created_at' => $at,
        ]);
    }
}
