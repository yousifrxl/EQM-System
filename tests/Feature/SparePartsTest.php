<?php

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\MaintenanceTask;
use App\Models\SparePart;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SparePartsTest extends TestCase
{
    private User $officer;

    private MaintenanceTask $task;

    protected function setUp(): void
    {
        parent::setUp();
        $this->officer = $this->user(Role::MaintenanceOfficer);
        $this->task = MaintenanceTask::factory()->inProgress()->create();
    }

    private function part(int $stock, int $reorder = 2, float $cost = 8): SparePart
    {
        return SparePart::factory()->create(['quantity_in_stock' => $stock, 'reorder_level' => $reorder, 'unit_cost' => $cost]);
    }

    private function usePart(SparePart $part, int|string $quantity)
    {
        return $this->actingAs($this->task->technician)
            ->put(route('tasks.parts.add', $this->task), ['spare_part_id' => $part->id, 'quantity' => $quantity, 'diagnosis' => 'Unsaved note']);
    }

    public function test_using_a_part_deducts_stock_and_keeps_the_price_and_unsaved_notes(): void
    {
        $part = $this->part(12);
        $this->usePart($part, 3)->assertSessionHasNoErrors()->assertSessionHasInput('diagnosis', 'Unsaved note');
        $part->update(['unit_cost' => 99]);

        $this->assertSame(9, $part->fresh()->quantity_in_stock);
        $this->assertSame(24.0, $this->task->fresh()->partsCost());
        $this->assertSame(['quantity' => 9, 'task' => $this->task->id], AuditLog::firstWhere('action', 'stock.used')->new_values);
    }

    public function test_using_more_than_the_stock_is_refused_and_changes_nothing(): void
    {
        $part = $this->part(2);

        $this->usePart($part, 3)->assertSessionHasErrors(['quantity' => "Only 2 of {$part->name} in stock."]);
        $this->usePart($part, 0)->assertSessionHasErrors('quantity');
        $this->usePart($part, -5)->assertSessionHasErrors('quantity');
        $this->usePart($part, '1.5')->assertSessionHasErrors('quantity');

        $this->assertSame(2, $part->fresh()->quantity_in_stock);
        $this->assertSame(0, DB::table('part_usage')->count());
        $this->assertSame(0, AuditLog::count());
    }

    public function test_the_same_part_twice_adds_up_even_after_a_price_change(): void
    {
        $part = $this->part(10, cost: 10);
        $this->usePart($part, 1);
        $part->update(['unit_cost' => 20]);
        $this->usePart($part, 1);

        $this->assertSame(2, $this->task->parts()->sole()->pivot->quantity_used);
        $this->assertSame(30.0, $this->task->fresh()->partsCost());
        $this->assertSame(8, $part->fresh()->quantity_in_stock);
    }

    public function test_removing_a_part_returns_it_once(): void
    {
        $part = $this->part(10);
        $this->usePart($part, 4);

        $this->put(route('tasks.parts.remove', [$this->task, $part]))->assertSessionHasNoErrors();
        $this->put(route('tasks.parts.remove', [$this->task, $part]));

        $this->assertSame(10, $part->fresh()->quantity_in_stock);
        $this->assertSame(0, $this->task->parts()->count());
    }

    public function test_parts_are_locked_outside_a_running_task(): void
    {
        $part = $this->part(10);
        $this->task->update(['status' => 'Assigned']);
        $this->usePart($part, 1)->assertSessionHasErrors('action');
        $this->task->update(['status' => 'Complete']);
        $this->usePart($part, 1)->assertForbidden();

        $this->actingAs($this->user(Role::Technician))
            ->put(route('tasks.parts.add', $this->task), ['spare_part_id' => $part->id, 'quantity' => 1])->assertForbidden();
        $this->assertSame(10, $part->fresh()->quantity_in_stock);
    }

    public function test_low_stock_alerts_officer_and_technician_once(): void
    {
        $part = $this->part(4, reorder: 2);
        $this->usePart($part, 1);
        $this->assertSame(0, $this->officer->notifications()->count());

        $this->usePart($part, 1);
        $this->usePart($part, 1);

        foreach ([$this->officer, $this->task->technician] as $user) {
            $this->assertSame(NotificationType::LowStock, $user->notifications()->sole()->type);
        }
    }

    public function test_officer_manages_parts_and_stock(): void
    {
        $this->actingAs($this->officer);
        $data = ['part_number' => 'HC-2', 'name' => 'HDMI cable', 'reorder_level' => 5, 'unit_cost' => '8.00'];

        $this->post(route('parts.store'), [...$data, 'opening_stock' => 12])->assertSessionHasNoErrors();
        $part = SparePart::firstWhere('part_number', 'HC-2');
        $this->assertSame(12, $part->quantity_in_stock);
        $this->post(route('parts.store'), [...$data, 'opening_stock' => 1])->assertSessionHasErrors('part_number');

        // Stock cannot be changed through the ordinary edit form.
        $this->put(route('parts.update', $part), [...$data, 'name' => 'HDMI cable 2 m', 'quantity_in_stock' => 500])->assertSessionHasNoErrors();
        $this->assertSame(12, $part->fresh()->quantity_in_stock);

        $this->patch(route('parts.adjust', $part), ['change' => -13, 'reason' => 'Count'])->assertSessionHasErrors('change');
        $this->patch(route('parts.adjust', $part), ['change' => -8, 'reason' => ''])->assertSessionHasErrors('reason');
        $this->patch(route('parts.adjust', $part), ['change' => -8, 'reason' => 'Damaged in storage'])->assertSessionHasNoErrors();
        $this->assertSame(4, $part->fresh()->quantity_in_stock);
        $this->assertSame('Damaged in storage', AuditLog::firstWhere('action', 'stock.adjusted')->new_values['reason']);

        $this->get(route('parts.index', ['low' => 1]))->assertOk()->assertSee('Low stock')->assertSee('HDMI cable 2 m');
        $this->get(route('parts.create'))->assertOk();
        $this->get(route('parts.edit', $part))->assertOk();
    }
}
