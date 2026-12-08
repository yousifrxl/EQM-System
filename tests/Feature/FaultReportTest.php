<?php

namespace Tests\Feature;

use App\Enums\EquipmentStatus;
use App\Enums\NotificationType;
use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Models\Equipment;
use App\Models\MaintenanceRequest;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FaultReportTest extends TestCase
{
    private User $staff;

    private Equipment $device;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->staff = $this->user(Role::DepartmentStaff);
        $this->device = Equipment::factory()->create(['department_id' => $this->staff->department_id]);
        $this->actingAs($this->staff);
    }

    /** @param array<string, mixed> $changes */
    private function report(array $changes = []): MaintenanceRequest
    {
        $this->post(route('requests.store'), [
            'equipment_id' => $this->device->id, 'description' => 'Powered on, no image on screen.', ...$changes,
        ])->assertSessionHasNoErrors();

        return MaintenanceRequest::latest('id')->first();
    }

    public function test_staff_report_a_fault_with_photos(): void
    {
        $officer = $this->user(Role::MaintenanceOfficer);
        $this->user(Role::MaintenanceOfficer, ['is_active' => false]);

        $request = $this->report(['device_unusable' => '1', 'photos' => [$this->png('a.png'), $this->png('b.png')]]);

        $this->assertSame('REQ-'.now()->year.'-0001', $request->request_no);
        $this->assertSame(RequestStatus::Submitted, $request->status);
        $this->assertSame($this->staff->id, $request->reporter_id);
        $this->assertNotNull($request->downtime_start);
        $this->assertSame(EquipmentStatus::OutOfService, $this->device->fresh()->status);
        $this->assertSame(1, $request->statusLogs()->count());
        $this->assertSame(['png', 'png'], $request->attachments->pluck('file_type')->all());
        $request->attachments->each(fn ($photo) => Storage::disk('local')->assertExists($photo->file_path));

        $notification = Notification::sole();
        $this->assertSame($officer->id, $notification->user_id);
        $this->assertSame(NotificationType::NewRequest, $notification->type);
    }

    public function test_a_usable_device_keeps_its_status_and_has_no_downtime(): void
    {
        $this->assertNull($this->report()->downtime_start);
        $this->assertSame(EquipmentStatus::Operational, $this->device->fresh()->status);
    }

    public function test_request_numbers_count_up_within_the_year(): void
    {
        $this->travelTo('2026-12-31 10:00');
        $this->assertSame('REQ-2026-0001', $this->report()->request_no);
        $this->assertSame('REQ-2026-0002', $this->report()->request_no);
        $this->travelTo('2027-01-01 08:00');
        $this->assertSame('REQ-2027-0001', $this->report()->request_no);

        MaintenanceRequest::latest('id')->first()->update(['request_no' => 'REQ-2027-9999']);
        $this->assertSame('REQ-2027-10000', $this->report()->request_no);
        $this->assertSame('REQ-2027-10001', $this->report()->request_no);
    }

    public function test_bad_reports_are_refused(): void
    {
        $otherDepartment = Equipment::factory()->create();
        $retired = Equipment::factory()->create(['department_id' => $this->staff->department_id, 'status' => 'Retired']);

        $this->post(route('requests.store'), [])->assertSessionHasErrors(['equipment_id', 'description']);
        foreach ([$otherDepartment, $retired] as $device) {
            $this->post(route('requests.store'), ['equipment_id' => $device->id, 'description' => 'Broken screen'])->assertSessionHasErrors('equipment_id');
        }

        $valid = ['equipment_id' => $this->device->id, 'description' => 'Broken screen'];
        $this->post(route('requests.store'), [...$valid, 'photos' => [$this->upload('x.png', '<?php phpinfo();')]])->assertSessionHasErrors('photos.0');
        $this->post(route('requests.store'), [...$valid, 'photos' => [$this->upload('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')]])->assertSessionHasErrors('photos.0');
        $big = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==').str_repeat("\0", 5 * 1024 * 1024);
        $this->post(route('requests.store'), [...$valid, 'photos' => [$this->upload('big.png', $big)]])->assertSessionHasErrors(['photos.0' => 'Each photo must be 5 MB or smaller.']);
        $this->post(route('requests.store'), [...$valid, 'photos' => array_map(fn () => $this->png(), range(1, 6))])->assertSessionHasErrors('photos');

        $this->assertSame(0, MaintenanceRequest::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_only_the_right_people_can_open_a_request_and_its_photos(): void
    {
        $request = $this->report(['photos' => [$this->png()]]);
        $pages = [route('requests.show', $request), route('requests.photo', $request->attachments->first())];

        $colleague = $this->user(Role::DepartmentStaff, ['department_id' => $this->staff->department_id]);
        foreach ([$this->staff, $colleague, $this->user(Role::MaintenanceOfficer), $this->user(Role::HospitalManagement)] as $allowed) {
            foreach ($pages as $page) {
                $this->actingAs($allowed)->get($page)->assertOk();
            }
        }

        foreach ([$this->user(Role::DepartmentStaff), $this->user(Role::Technician), $this->user(Role::SystemAdministrator)] as $refused) {
            foreach ($pages as $page) {
                $this->actingAs($refused)->get($page)->assertForbidden();
            }
        }

        $this->post(route('logout'));
        $this->get($pages[1])->assertRedirect(route('login'));
    }

    public function test_lists_show_only_what_the_user_may_see(): void
    {
        $mine = $this->report();
        $other = MaintenanceRequest::factory()->create();

        $this->get(route('requests.index'))->assertOk()->assertSee($mine->request_no)->assertDontSee($other->request_no);
        $this->get(route('requests.create'))->assertOk()->assertSee($this->device->asset_code)->assertDontSee($other->equipment->asset_code);
        $this->get(route('requests.index', ['q' => $mine->request_no, 'status' => 'open', 'mine' => 1]))->assertSee($mine->request_no);

        $this->actingAs($this->user(Role::MaintenanceOfficer))->get(route('requests.index'))
            ->assertSee($mine->request_no)->assertSee($other->request_no);
        $this->get(route('requests.index', ['department' => $other->equipment->department_id]))
            ->assertDontSee($mine->request_no)->assertSee($other->request_no);
    }

    public function test_fault_text_is_shown_as_text_not_html(): void
    {
        $request = $this->report(['description' => '<script>alert("x")</script>']);

        $this->get(route('requests.show', $request))->assertDontSee('<script>alert("x")</script>', false)->assertSee('<script>alert("x")</script>');
    }
}
