<?php

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Enums\Role;
use App\Models\Attachment;
use App\Models\MaintenanceRequest;
use App\Models\MaintenanceTask;
use App\Models\PreventiveSchedule;
use App\Models\SparePart;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Routes;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Checks every route against every role (FR-04, NFR-02). A new route that is missing
 * from this table fails the first test, so nothing can be added without a decision
 * about who may use it.
 */
class PermissionTest extends TestCase
{
    private const ADMIN = ['SystemAdministrator'];

    private const STAFF = ['DepartmentStaff'];

    private const OFFICER = ['MaintenanceOfficer'];

    private const TECHNICIAN = ['Technician'];

    private const REPORTS = ['MaintenanceOfficer', 'HospitalManagement'];

    private const EVERYONE = ['SystemAdministrator', 'DepartmentStaff', 'MaintenanceOfficer', 'Technician', 'HospitalManagement'];

    /** @return array<string, list<string>> Route name => roles that may use it. */
    private static function rules(): array
    {
        return [
            'home' => self::EVERYONE, 'logout' => self::EVERYONE, 'password.edit' => self::EVERYONE, 'password.update' => self::EVERYONE,
            'notifications.index' => self::EVERYONE, 'notifications.read-all' => self::EVERYONE, 'notifications.open' => self::EVERYONE,

            'users.index' => self::ADMIN, 'users.create' => self::ADMIN, 'users.store' => self::ADMIN, 'users.edit' => self::ADMIN,
            'users.update' => self::ADMIN, 'users.toggle' => self::ADMIN, 'users.password' => self::ADMIN, 'audit.index' => self::ADMIN,
            'departments.index' => self::ADMIN, 'departments.store' => self::ADMIN, 'departments.edit' => self::ADMIN,
            'departments.update' => self::ADMIN, 'departments.destroy' => self::ADMIN,

            'equipment.index' => self::REPORTS, 'equipment.show' => [...self::REPORTS, 'Technician'], 'equipment.photo' => [...self::REPORTS, 'Technician'],
            'equipment.create' => self::OFFICER, 'equipment.store' => self::OFFICER, 'equipment.edit' => self::OFFICER,
            'equipment.update' => self::OFFICER, 'equipment.retire' => self::OFFICER,

            'requests.index' => ['DepartmentStaff', 'MaintenanceOfficer'], 'requests.create' => self::STAFF, 'requests.store' => self::STAFF,
            'requests.show' => ['DepartmentStaff', 'MaintenanceOfficer', 'HospitalManagement'], 'requests.respond' => self::STAFF,
            'requests.close' => ['DepartmentStaff', 'MaintenanceOfficer'],
            'requests.photo' => ['DepartmentStaff', 'MaintenanceOfficer', 'HospitalManagement', 'Technician'],
            'review.edit' => self::OFFICER, 'review.start' => self::OFFICER, 'review.assign' => self::OFFICER, 'review.info' => self::OFFICER, 'review.reject' => self::OFFICER,

            'tasks.index' => self::TECHNICIAN, 'tasks.show' => self::TECHNICIAN, 'tasks.start' => self::TECHNICIAN, 'tasks.update' => self::TECHNICIAN,
            'tasks.complete' => self::TECHNICIAN, 'tasks.parts.add' => self::TECHNICIAN, 'tasks.parts.remove' => self::TECHNICIAN,

            'parts.index' => self::OFFICER, 'parts.create' => self::OFFICER, 'parts.store' => self::OFFICER, 'parts.edit' => self::OFFICER,
            'parts.update' => self::OFFICER, 'parts.adjust' => self::OFFICER,
            'schedules.index' => ['MaintenanceOfficer', 'Technician'], 'schedules.show' => ['MaintenanceOfficer', 'Technician'],
            'schedules.create' => self::OFFICER, 'schedules.store' => self::OFFICER, 'schedules.edit' => self::OFFICER,
            'schedules.update' => self::OFFICER, 'schedules.end' => self::OFFICER, 'schedules.complete' => self::TECHNICIAN,

            'dashboard' => self::REPORTS, 'reports.index' => self::REPORTS, 'reports.print' => self::REPORTS, 'reports.csv' => self::REPORTS,
        ];
    }

    /** @return array<string, Route> */
    private function protectedRoutes(): array
    {
        return collect(Routes::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => in_array('auth', $route->gatherMiddleware(), true))
            ->keyBy(fn (Route $route) => (string) $route->getName())->all();
    }

    public function test_every_route_is_protected_and_listed_here(): void
    {
        $this->assertEqualsCanonicalizing(array_keys(self::rules()), array_keys($this->protectedRoutes()));

        $open = collect(Routes::getRoutes()->getRoutes())
            ->reject(fn (Route $route) => in_array('auth', $route->gatherMiddleware(), true))
            ->map(fn (Route $route) => $route->methods()[0].' '.$route->uri())->values()->all();
        $this->assertEqualsCanonicalizing(['GET login', 'POST login', 'GET up'], $open);
    }

    public function test_guests_reach_nothing(): void
    {
        foreach ($this->protectedRoutes() as $name => $route) {
            $this->call($route->methods()[0], '/'.preg_replace('/\{\w+\}/', '1', $route->uri()))->assertRedirect(route('login'), $name);
        }
    }

    public function test_each_role_reaches_only_its_own_routes(): void
    {
        Storage::fake('local');

        foreach (Role::cases() as $role) {
            foreach ($this->protectedRoutes() as $name => $route) {
                if ($name === 'logout') {
                    continue;
                }

                // Fresh records each time, all belonging to this user, so only the role can cause a refusal.
                $user = $this->user($role);
                $request = MaintenanceRequest::factory()->create(['reporter_id' => $user->id, 'status' => $name === 'requests.close' ? 'Complete' : 'Submitted']);
                $request->equipment->update(['department_id' => $user->department_id, 'photo_path' => 'photo.png']);
                $task = MaintenanceTask::factory()->create(['request_id' => $request->id, 'technician_id' => $user->id]);
                $photo = Attachment::create(['request_id' => $request->id, 'uploaded_by' => $user->id, 'file_path' => 'photo.png', 'file_type' => 'png', 'uploaded_at' => now()]);
                Storage::disk('local')->put('photo.png', 'x');

                if ($name === 'requests.respond') {
                    $request->statusLogs()->create(['old_status' => 'UnderReview', 'new_status' => 'Submitted', 'changed_by' => $user->id, 'changed_at' => now()]);
                }

                $ids = [
                    'user' => $this->user(Role::Technician)->id,
                    'department' => $request->equipment->department_id,
                    'equipment' => $request->equipment_id,
                    'request' => $request->request_no,
                    'attachment' => $photo->id,
                    'task' => $task->id,
                    'part' => SparePart::factory()->create()->id,
                    'schedule' => PreventiveSchedule::factory()->create(['assigned_technician_id' => $user->id])->id,
                    'notification' => $user->notifications()->create(['type' => NotificationType::StatusChange, 'message' => 'x', 'created_at' => now()])->id,
                ];
                $url = '/'.preg_replace_callback('/\{(\w+)\}/', fn (array $match) => $ids[$match[1]], $route->uri());
                $status = $this->actingAs($user)->call($route->methods()[0], $url)->getStatusCode();

                if (in_array($role->value, self::rules()[$name], true)) {
                    $this->assertContains($status, [200, 302], "{$role->value} should reach $name, got $status");
                } else {
                    $this->assertSame(403, $status, "{$role->value} must not reach $name");
                }
            }
        }
    }

    public function test_the_menu_only_offers_pages_the_role_can_open(): void
    {
        foreach (Role::cases() as $role) {
            $this->actingAs($this->user($role));
            $this->assertArrayHasKey($role->homeRoute(), $role->menu());

            foreach (array_keys($role->menu()) as $route) {
                $this->get(route($route))->assertOk();
            }
        }
    }
}
