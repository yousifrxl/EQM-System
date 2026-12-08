<?php

namespace Tests\Feature;

use App\Enums\EquipmentStatus;
use App\Enums\Level;
use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Models\Department;
use App\Models\Equipment;
use App\Models\MaintenanceRequest;
use App\Models\PreventiveSchedule;
use App\Models\SparePart;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Section 1.1 "General Scenario" of the Scenarios document, played through the web
 * pages only, with each person signing in to their own account.
 */
class GeneralScenarioTest extends TestCase
{
    private function signIn(User $user): void
    {
        $this->post(route('logout'));
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }

    public function test_general_scenario(): void
    {
        Storage::fake('local');
        $this->travelTo('2026-11-13 09:10');

        $admin = $this->user(Role::SystemAdministrator, ['email' => 'admin@mems.test']);
        $officer = $this->user(Role::MaintenanceOfficer);
        $technician = $this->user(Role::Technician, ['full_name' => 'A. Salem', 'specialization' => 'Radiology equipment']);
        $management = $this->user(Role::HospitalManagement);
        $radiology = Department::factory()->create(['name' => 'Radiology']);
        $xray = Equipment::factory()->for($radiology)->create(['name' => 'X-Ray Machine', 'model' => 'RX-12', 'importance' => Level::Critical]);
        $alternative = Equipment::factory()->for($radiology)->create(['name' => 'X-Ray Machine', 'model' => 'RX-10']);
        $cable = SparePart::factory()->create(['name' => 'Display cable', 'quantity_in_stock' => 12, 'unit_cost' => 8]);

        // The system administrator manages user accounts and permissions.
        $this->signIn($admin);
        $this->post(route('users.store'), [
            'full_name' => 'F. Ali', 'email' => 'f.ali@mems.test', 'role' => 'DepartmentStaff', 'department_id' => $radiology->id,
            'password' => 'password1', 'password_confirmation' => 'password1',
        ])->assertSessionHasNoErrors();
        $employee = User::firstWhere('email', 'f.ali@mems.test');

        // The employee signs in, selects the device, describes the problem, attaches a photo and submits.
        $this->post(route('logout'));
        $this->post(route('login'), ['email' => $employee->email, 'password' => 'password1']);
        $this->followingRedirects()->get('/')->assertSee('Requests from my department');
        $this->followRedirects($this->post(route('requests.store'), [
            'equipment_id' => $xray->id, 'description' => 'Powered on, but images do not appear on the screen.', 'device_unusable' => 1, 'photos' => [$this->png()],
        ]))->assertSee('REQ-2026-0001')->assertSee('The maintenance officer has been notified');
        $request = MaintenanceRequest::sole();

        // The officer is notified, reviews the request, checks for an alternative device, sets the priority and assigns.
        $this->signIn($officer);
        $this->get(route('notifications.index'))->assertSee('New request REQ-2026-0001: X-Ray Machine RX-12 (Radiology).');
        $this->followRedirects($this->post(route('review.start', $request)))
            ->assertSee('X-Ray Machine RX-10')->assertSee('A. Salem, Radiology equipment (0 open)')
            ->assertViewHas('suggestions', fn (array $table) => $table['High'] === 'Critical');
        $this->post(route('review.assign', $request), [
            'seen_status' => 'UnderReview', 'service_impact' => 'High', 'priority' => 'Critical', 'technician_id' => $technician->id, 'target_completion_date' => '2026-11-14',
        ])->assertSessionHasNoErrors();

        // The technician is notified, reads the details and history, and carries out the repair.
        $this->travelTo('2026-11-13 11:00');
        $this->signIn($technician);
        $this->get(route('notifications.index'))->assertSee('You were assigned REQ-2026-0001');
        $task = $request->fresh()->currentTask;
        $this->get(route('tasks.show', $task))->assertSee('images do not appear')->assertSee('Earlier work on this device');
        $this->post(route('tasks.start', $task))->assertSessionHasNoErrors();
        $this->assertSame(EquipmentStatus::UnderMaintenance, $xray->fresh()->status);
        $this->put(route('tasks.parts.add', $task), ['spare_part_id' => $cable->id, 'quantity' => 1])->assertSessionHasNoErrors();
        $this->assertSame(11, $cable->fresh()->quantity_in_stock);

        // After testing the device, the technician marks the repair Complete.
        $this->travelTo('2026-11-13 13:30');
        $this->put(route('tasks.complete', $task), [
            'started_at' => '2026-11-13T11:00', 'ended_at' => '2026-11-13T13:30', 'diagnosis' => 'Display cable is broken.',
            'work_performed' => 'Display cable replaced.', 'test_result' => 'Images are correct.', 'labor_cost' => '40',
        ])->assertSessionHasNoErrors();

        // The employee follows the request until it is complete and closes it.
        $this->post(route('logout'));
        $this->post(route('login'), ['email' => $employee->email, 'password' => 'password1']);
        $this->get(route('requests.show', $request))->assertSee('Display cable replaced.')->assertSee('Confirm and close request');
        $this->patch(route('requests.close', $request))->assertSessionHasNoErrors();
        $this->assertSame(RequestStatus::Closed, $request->fresh()->status);
        $this->assertSame(EquipmentStatus::Operational, $xray->fresh()->status);

        // The officer reviews the history and schedules preventive maintenance.
        $this->signIn($officer);
        $this->get(route('equipment.show', $xray))->assertSee('Display cable replaced.')->assertSee('Display cable × 1');
        $this->post(route('schedules.store'), [
            'equipment_id' => $xray->id, 'title' => 'Annual service', 'interval_days' => 365, 'next_due_date' => '2027-01-15', 'assigned_technician_id' => $technician->id,
        ])->assertSessionHasNoErrors();

        // Weeks later, opening the system brings up the alert.
        $this->travelTo('2027-01-05 08:00');
        $this->signIn($technician);
        $this->get(route('notifications.index'))->assertSee('Due soon: Annual service for X-Ray Machine RX-12, due 15 Jan 2027.');
        $this->assertSame(1, PreventiveSchedule::count());

        // Management reviews faults, repair time, downtime and cost.
        $this->signIn($management);
        $this->get(route('dashboard'))->assertOk()->assertSee('X-Ray Machine RX-12');
        $row = $this->get(route('reports.index', ['from' => '2026-11-01', 'to' => '2026-11-30']))->viewData('report')['rows']->sole();
        $this->assertSame(1, $row['faults']);
        $this->assertEquals(2.5, $row['repair']);
        $this->assertEqualsWithDelta(4 + 20 / 60, $row['downtime'], 0.001);
        $this->assertEquals(8, $row['parts']);
        $this->assertSame(EquipmentStatus::Operational, $alternative->fresh()->status);
    }
}
