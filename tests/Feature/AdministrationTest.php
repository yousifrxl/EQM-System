<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->user(Role::SystemAdministrator);
        $this->actingAs($this->admin);
    }

    public function test_admin_creates_a_user_and_it_is_logged_without_the_password(): void
    {
        $department = Department::factory()->create();

        $this->post(route('users.store'), [
            'full_name' => 'A. Salem', 'email' => 'salem@mems.test', 'role' => 'Technician',
            'department_id' => $department->id, 'specialization' => 'Radiology equipment',
            'password' => 'first-pass-1', 'password_confirmation' => 'first-pass-1',
        ])->assertRedirect(route('users.index'));

        $user = User::firstWhere('email', 'salem@mems.test');
        $this->assertTrue(Hash::check('first-pass-1', $user->password_hash));

        $log = AuditLog::firstWhere('action', 'user.created');
        $this->assertSame($this->admin->id, $log->actor_id);
        $this->assertSame('Technician', $log->new_values['role']);
        $this->assertArrayNotHasKey('password_hash', $log->new_values);
    }

    public function test_role_change_records_before_and_after(): void
    {
        $user = $this->user(Role::Technician);

        $this->put(route('users.update', $user), [
            'full_name' => $user->full_name, 'email' => $user->email, 'role' => 'MaintenanceOfficer', 'department_id' => $user->department_id,
        ])->assertSessionHasNoErrors();

        $log = AuditLog::firstWhere('action', 'user.role_changed');
        $this->assertSame(['role' => 'Technician'], $log->old_values);
        $this->assertSame(['role' => 'MaintenanceOfficer'], $log->new_values);
    }

    public function test_bad_accounts_are_refused(): void
    {
        $this->post(route('users.store'), [
            'full_name' => '', 'email' => $this->admin->email, 'role' => 'DepartmentStaff', 'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors(['full_name', 'email', 'department_id', 'password']);
    }

    public function test_admin_cannot_lock_themselves_out(): void
    {
        $this->patch(route('users.toggle', $this->admin))->assertSessionHasErrors('action');
        $this->put(route('users.update', $this->admin), [
            'full_name' => 'X', 'email' => $this->admin->email, 'role' => 'Technician',
        ])->assertSessionHasErrors('role');

        $this->assertTrue($this->admin->fresh()->is_active);
        $this->assertSame(Role::SystemAdministrator, $this->admin->fresh()->role);
    }

    public function test_deactivate_and_reset_password(): void
    {
        $user = $this->user(Role::Technician);

        $this->patch(route('users.toggle', $user));
        $this->assertFalse($user->fresh()->is_active);

        $this->put(route('users.password', $user), ['new_password' => 'fresh-pass-2', 'new_password_confirmation' => 'fresh-pass-2']);
        $this->assertTrue(Hash::check('fresh-pass-2', $user->fresh()->password_hash));

        $this->assertEqualsCanonicalizing(['user.deactivated', 'user.password_reset'], AuditLog::pluck('action')->all());
    }

    public function test_any_user_can_change_their_own_password_with_the_current_one(): void
    {
        $user = $this->user(Role::HospitalManagement);
        $this->actingAs($user);
        $new = ['new_password' => 'my-own-pass-3', 'new_password_confirmation' => 'my-own-pass-3'];

        $this->put(route('password.update'), ['current_password' => 'wrong', ...$new])->assertSessionHasErrors('current_password');
        $this->put(route('password.update'), ['current_password' => 'password', ...$new])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('my-own-pass-3', $user->fresh()->password_hash));
    }

    public function test_department_in_use_cannot_be_deleted(): void
    {
        $used = Equipment::factory()->create()->department;
        $empty = Department::factory()->create();

        $this->delete(route('departments.destroy', $used))->assertSessionHasErrors('action');
        $this->delete(route('departments.destroy', $empty))->assertSessionHasNoErrors();

        $this->assertModelExists($used);
        $this->assertModelMissing($empty);
    }

    public function test_pages_open_and_search_works(): void
    {
        $this->user(Role::Technician, ['full_name' => 'Findable Person']);
        $this->user(Role::Technician, ['full_name' => 'Somebody Else']);

        $this->get(route('users.index', ['q' => 'findable']))->assertOk()->assertSee('Findable Person')->assertDontSee('Somebody Else');
        $this->get(route('users.index', ['q' => '%']))->assertOk()->assertDontSee('Findable Person');
        $this->get(route('users.create'))->assertOk();
        $this->get(route('users.edit', $this->admin))->assertOk();
        $this->get(route('departments.index'))->assertOk();
        $this->get(route('departments.edit', Department::factory()->create()))->assertOk();
        $this->get(route('audit.index'))->assertOk();
        $this->get(route('password.edit'))->assertOk();
    }
}
