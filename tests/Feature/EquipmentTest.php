<?php

namespace Tests\Feature;

use App\Enums\EquipmentStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Equipment;
use App\Models\MaintenanceRequest;
use App\Models\PreventiveSchedule;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EquipmentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->actingAs($this->user(Role::MaintenanceOfficer));
    }

    /** @param array<string, mixed> $changes */
    private function details(array $changes = []): array
    {
        return [
            'asset_code' => 'EQ-0012', 'name' => 'X-Ray Machine', 'model' => 'RX-12', 'manufacturer' => 'ACME Medical',
            'serial_number' => 'SN-48291-77', 'department_id' => Department::factory()->create()->id, 'location' => 'Room R2',
            'importance' => 'Critical', 'status' => 'Operational', 'purchase_date' => '2021-03-14', 'warranty_expiry' => '2026-03-14',
            ...$changes,
        ];
    }

    public function test_officer_registers_equipment_with_a_photo(): void
    {
        $this->post(route('equipment.store'), $this->details(['photo' => $this->png()]))->assertSessionHasNoErrors();

        $equipment = Equipment::sole();
        $this->assertSame('X-Ray Machine RX-12', $equipment->title());
        Storage::disk('local')->assertExists($equipment->photo_path);
        $this->get(route('equipment.photo', $equipment))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertTrue(AuditLog::where('action', 'equipment.created')->exists());
    }

    public function test_duplicate_codes_and_serials_are_rejected_with_clear_messages(): void
    {
        Equipment::factory()->create(['asset_code' => 'EQ-0012', 'serial_number' => 'SN-48291-77']);

        $this->post(route('equipment.store'), $this->details())->assertSessionHasErrors([
            'asset_code' => 'This asset code is already registered.',
            'serial_number' => 'This serial number is already registered.',
        ]);
        $this->assertSame(1, Equipment::count());
    }

    public function test_two_devices_may_have_no_serial_number(): void
    {
        $this->post(route('equipment.store'), $this->details(['serial_number' => '']))->assertSessionHasNoErrors();
        $this->post(route('equipment.store'), $this->details(['asset_code' => 'EQ-0013', 'serial_number' => '']))->assertSessionHasNoErrors();
        $this->assertSame(2, Equipment::count());
    }

    public function test_wrong_dates_and_files_are_rejected(): void
    {
        $this->post(route('equipment.store'), $this->details([
            'purchase_date' => today()->addDay()->toDateString(),
            'warranty_expiry' => '2020-01-01',
            'photo' => $this->upload('photo.png', '<?php echo "not an image";'),
        ]))->assertSessionHasErrors(['purchase_date', 'warranty_expiry', 'photo']);
    }

    public function test_search_and_filters(): void
    {
        $pump = Equipment::factory()->create(['name' => 'Infusion Pump', 'importance' => 'High']);
        Equipment::factory()->create(['name' => 'Ventilator', 'importance' => 'Critical', 'status' => 'OutOfService']);

        foreach ([['q' => 'infusion'], ['q' => $pump->asset_code], ['q' => $pump->serial_number], ['department' => $pump->department_id], ['status' => 'Operational'], ['importance' => 'High']] as $filter) {
            $this->get(route('equipment.index', $filter))->assertOk()
                ->assertViewHas('equipment', fn ($page) => $page->pluck('id')->all() === [$pump->id]);
        }
    }

    public function test_retiring_keeps_history_and_ends_schedules(): void
    {
        $equipment = Equipment::factory()->create();
        $schedule = PreventiveSchedule::factory()->for($equipment)->create();
        $request = MaintenanceRequest::factory()->for($equipment)->create();

        $this->patch(route('equipment.retire', $equipment))->assertSessionHasErrors(['action' => Equipment::CANNOT_RETIRE]);
        $this->put(route('equipment.update', $equipment), $this->details(['status' => 'Retired']))->assertSessionHasErrors('status');

        $request->update(['status' => 'Closed']);
        $this->patch(route('equipment.retire', $equipment))->assertSessionHasNoErrors();

        $this->assertSame(EquipmentStatus::Retired, $equipment->fresh()->status);
        $this->assertFalse($schedule->fresh()->is_active);
        $this->assertModelExists($request);
    }

    public function test_history_shows_repairs_parts_and_preventive_work(): void
    {
        $this->seed(DatabaseSeeder::class);
        $ventilator = Equipment::firstWhere('asset_code', 'EQ-0045');

        $this->get(route('equipment.show', $ventilator))->assertOk()
            ->assertSee('Replaced the backup battery.')
            ->assertSee('Backup battery 12 V × 1')
            ->assertSee('Quarterly inspection');
    }

    public function test_management_can_view_but_not_change(): void
    {
        $equipment = Equipment::factory()->create();
        $this->actingAs($this->user(Role::HospitalManagement));

        $this->get(route('equipment.index'))->assertOk()->assertDontSee('Add equipment');
        $this->get(route('equipment.show', $equipment))->assertOk()->assertDontSee('Retire');
        $this->get(route('equipment.edit', $equipment))->assertForbidden();
        $this->put(route('equipment.update', $equipment), $this->details())->assertForbidden();
    }
}
