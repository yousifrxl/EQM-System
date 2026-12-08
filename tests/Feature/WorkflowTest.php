<?php

namespace Tests\Feature;

use App\Enums\EquipmentStatus;
use App\Enums\Level;
use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Enums\TaskStatus;
use App\Models\AuditLog;
use App\Models\Equipment;
use App\Models\MaintenanceRequest;
use App\Models\MaintenanceTask;
use App\Models\User;
use App\Services\PrioritySuggester;
use App\Services\RequestWorkflow;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    private User $staff;

    private User $officer;

    private User $technician;

    private Equipment $device;

    private RequestWorkflow $workflow;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2026-11-13 09:10:20');
        $this->staff = $this->user(Role::DepartmentStaff);
        $this->officer = $this->user(Role::MaintenanceOfficer);
        $this->technician = $this->user(Role::Technician, ['specialization' => 'Radiology equipment']);
        $this->device = Equipment::factory()->create(['department_id' => $this->staff->department_id, 'importance' => Level::Critical]);
        $this->workflow = app(RequestWorkflow::class);
    }

    private function submitted(bool $unusable = true, ?Equipment $device = null): MaintenanceRequest
    {
        $this->actingAs($this->staff);

        return $this->workflow->submit($this->staff, $device ?? $this->device, 'No image on screen.', $unusable);
    }

    private function underReview(bool $unusable = true): MaintenanceRequest
    {
        $request = $this->submitted($unusable);
        $this->actingAs($this->officer)->post(route('review.start', $request))->assertRedirect(route('review.edit', $request));

        return $request->fresh();
    }

    /** @param array<string, mixed> $changes */
    private function assignment(array $changes = []): array
    {
        return [
            'seen_status' => 'UnderReview', 'service_impact' => 'High', 'priority' => 'Critical', 'technician_id' => $this->technician->id,
            'target_completion_date' => '2026-11-14', 'instructions' => 'Check the power board first', ...$changes,
        ];
    }

    private function assigned(bool $unusable = true): MaintenanceTask
    {
        $request = $this->underReview($unusable);
        $this->post(route('review.assign', $request), $this->assignment())->assertSessionHasNoErrors();

        return $request->fresh()->currentTask;
    }

    private function started(bool $unusable = true): MaintenanceTask
    {
        $task = $this->assigned($unusable);
        $this->travelTo('2026-11-13 11:00:40');
        $this->actingAs($this->technician)->post(route('tasks.start', $task))->assertSessionHasNoErrors();

        return $task->fresh();
    }

    /** @param array<string, mixed> $changes */
    private function repair(array $changes = []): array
    {
        return [
            'started_at' => '2026-11-13T11:00', 'ended_at' => '2026-11-13T13:30', 'diagnosis' => 'Display cable is broken.',
            'work_performed' => 'Display cable replaced.', 'test_result' => 'Image is correct.', 'labor_cost' => '45.50', ...$changes,
        ];
    }

    public function test_normal_path_from_report_to_closure(): void
    {
        $task = $this->started();
        $request = $task->request;
        $this->assertSame(RequestStatus::InProgress, $request->status);
        $this->assertSame(EquipmentStatus::UnderMaintenance, $this->device->fresh()->status);

        $this->travelTo('2026-11-13 14:00:00');
        $this->put(route('tasks.complete', $task), $this->repair())->assertSessionHasNoErrors()->assertRedirect(route('tasks.index'));

        $request->refresh();
        $this->assertSame(RequestStatus::Complete, $request->status);
        $this->assertSame(EquipmentStatus::Operational, $this->device->fresh()->status);
        $this->assertSame('2026-11-13 09:10:20', $request->downtime_start->toDateTimeString());
        $this->assertSame('2026-11-13 13:30:00', $request->downtime_end->toDateTimeString());
        $this->assertSame('45.50', $task->fresh()->labor_cost);

        $this->actingAs($this->staff)->patch(route('requests.close', $request))->assertSessionHasNoErrors();
        $this->assertSame(RequestStatus::Closed, $request->fresh()->status);
        $this->assertNotNull($request->fresh()->closed_at);

        $this->assertSame(
            ['Submitted', 'UnderReview', 'Assigned', 'InProgress', 'Complete', 'Closed'],
            $request->statusLogs()->orderBy('id')->get()->map(fn ($log) => $log->new_status->value)->all(),
        );
        $this->assertSame(5, AuditLog::where('action', 'request.status_changed')->count());
    }

    public function test_the_right_people_are_notified(): void
    {
        $task = $this->started();
        $this->travelTo('2026-11-13 14:00');
        $this->put(route('tasks.complete', $task), $this->repair());

        $this->assertSame(['TaskAssigned'], $this->technician->notifications->map(fn ($n) => $n->type->value)->all());
        $this->assertCount(4, $this->staff->notifications); // under review, assigned, in progress, complete
        $this->assertSame(['NewRequest', 'StatusChange'], $this->officer->notifications()->orderBy('id')->get()->map(fn ($n) => $n->type->value)->all());
    }

    public function test_complete_needs_a_test_result_diagnosis_and_work(): void
    {
        $task = $this->started();
        $this->travelTo('2026-11-13 14:00');

        $this->put(route('tasks.complete', $task), $this->repair(['test_result' => '', 'diagnosis' => '', 'work_performed' => '']))
            ->assertSessionHasErrors(['test_result', 'diagnosis', 'work_performed']);
        $this->assertSame(TaskStatus::InProgress, $task->fresh()->status);

        // Saving progress is allowed with blanks.
        $this->put(route('tasks.update', $task), $this->repair(['test_result' => '', 'ended_at' => '']))->assertSessionHasNoErrors();
        $this->assertSame('Display cable is broken.', $task->fresh()->diagnosis);
        $this->assertSame(TaskStatus::InProgress, $task->fresh()->status);
    }

    public function test_impossible_times_are_refused(): void
    {
        $task = $this->started();
        $this->travelTo('2026-11-13 14:00');

        $this->put(route('tasks.complete', $task), $this->repair(['started_at' => '2026-11-13T08:00']))->assertSessionHasErrors('started_at');
        $this->put(route('tasks.complete', $task), $this->repair(['ended_at' => '2026-11-13T10:00']))->assertSessionHasErrors('ended_at');
        $this->put(route('tasks.complete', $task), $this->repair(['ended_at' => '2026-11-13T15:00']))->assertSessionHasErrors('ended_at');
        $this->put(route('tasks.complete', $task), $this->repair(['labor_cost' => '-1']))->assertSessionHasErrors('labor_cost');
    }

    public function test_downtime_of_a_usable_device_begins_with_the_repair(): void
    {
        $task = $this->started(unusable: false);
        $this->travelTo('2026-11-13 14:00');
        $this->put(route('tasks.complete', $task), $this->repair(['started_at' => '2026-11-13T10:45']));

        $this->assertSame('2026-11-13 10:45:00', $task->request->fresh()->downtime_start->toDateTimeString());
    }

    public function test_steps_cannot_be_skipped_or_repeated(): void
    {
        $request = $this->submitted();
        $this->actingAs($this->officer);

        $this->post(route('review.assign', $request), $this->assignment())->assertSessionHasErrors('action');
        $this->post(route('review.reject', $request), ['note' => 'No'])->assertSessionHasErrors('action');
        $this->patch(route('requests.close', $request))->assertForbidden();

        $this->post(route('review.start', $request))->assertSessionHasNoErrors();
        $this->post(route('review.start', $request))->assertSessionHasErrors('action');
        $this->assertSame(RequestStatus::UnderReview, $request->fresh()->status);
        $this->assertSame(0, MaintenanceTask::count());
    }

    public function test_a_second_officer_with_an_old_screen_does_not_overwrite_the_first(): void
    {
        $task = $this->assigned();

        $this->actingAs($this->user(Role::MaintenanceOfficer))
            ->post(route('review.assign', $task->request), $this->assignment(['technician_id' => $this->user(Role::Technician)->id]))
            ->assertSessionHasErrors('action');

        $this->assertSame(1, MaintenanceTask::count());
    }

    public function test_request_for_information_and_answer(): void
    {
        $request = $this->underReview();
        $this->post(route('review.info', $request), ['note' => ''])->assertSessionHasErrors('note');
        $this->post(route('review.info', $request), ['note' => 'Which error code?'])->assertSessionHasNoErrors();
        $this->assertTrue($request->fresh()->isWaitingForInfo());

        $this->actingAs($this->user(Role::DepartmentStaff))->post(route('requests.respond', $request), ['answer' => 'E4'])->assertForbidden();

        $this->actingAs($this->staff)->get(route('requests.show', $request))->assertSee('Which error code?')->assertSee('Send answer');
        $this->post(route('requests.respond', $request), ['answer' => 'E4', 'photos' => [$this->png()]])->assertSessionHasNoErrors();

        $this->assertFalse($request->fresh()->isWaitingForInfo());
        $this->assertSame(1, $request->attachments()->count());
        $this->post(route('requests.respond', $request), ['answer' => 'Again'])->assertForbidden();
        $this->actingAs($this->officer)->post(route('review.start', $request))->assertSessionHasNoErrors();
    }

    public function test_reject_closes_the_request_and_frees_the_device(): void
    {
        $request = $this->underReview();
        $this->post(route('review.reject', $request), ['note' => 'The plug was out.'])->assertSessionHasNoErrors();

        $request = $request->fresh();
        $this->assertTrue($request->wasRejected());
        $this->assertSame(EquipmentStatus::Operational, $this->device->fresh()->status);
        $this->assertSame(0, MaintenanceRequest::countable()->count());
        $this->get(route('requests.show', $request))->assertSee('The plug was out.');
    }

    public function test_reassigning_keeps_the_old_task_and_locks_it(): void
    {
        $old = $this->started();
        $other = $this->user(Role::Technician);
        $form = $this->assignment(['seen_status' => 'InProgress', 'technician_id' => $other->id]);

        $this->actingAs($this->officer)->post(route('review.assign', $old->request), $form)->assertSessionHasErrors('reason');
        $this->post(route('review.assign', $old->request), [...$form, 'reason' => 'On leave'])->assertSessionHasNoErrors();

        $request = $old->request->fresh();
        $this->assertSame(RequestStatus::Assigned, $request->status);
        $this->assertSame($other->id, $request->currentTask->technician_id);
        $this->assertSame(2, $request->tasks()->count());
        $this->assertSame(0, $this->technician->openTasks()->count());
        $this->assertSame(1, $other->openTasks()->count());

        $this->actingAs($this->technician)->get(route('tasks.show', $old))->assertOk()->assertSee('given to another technician');
        $this->put(route('tasks.update', $old), $this->repair())->assertForbidden();
        $this->get(route('tasks.show', $request->currentTask))->assertForbidden();
    }

    public function test_a_repair_that_failed_can_be_sent_back(): void
    {
        $task = $this->started();
        $this->travelTo('2026-11-13 14:00');
        $this->put(route('tasks.complete', $task), $this->repair());

        $this->actingAs($this->officer)->post(route('review.assign', $task->request), $this->assignment(['seen_status' => 'Complete', 'reason' => 'Fault came back']))
            ->assertSessionHasNoErrors();

        $request = $task->request->fresh();
        $this->assertSame(RequestStatus::Assigned, $request->status);
        $this->assertNull($request->downtime_end);
        $this->assertSame(EquipmentStatus::OutOfService, $this->device->fresh()->status);
        $this->assertSame(TaskStatus::Complete, $task->fresh()->status);
    }

    public function test_device_stays_out_of_service_while_another_fault_keeps_it_down(): void
    {
        $this->submitted();
        $task = $this->started();
        $this->travelTo('2026-11-13 14:00');
        $this->put(route('tasks.complete', $task), $this->repair())->assertSessionHasNoErrors();

        $this->assertSame(EquipmentStatus::OutOfService, $this->device->fresh()->status);
    }

    public function test_a_failure_halfway_saves_nothing(): void
    {
        $request = $this->underReview();
        MaintenanceTask::creating(fn () => throw new \RuntimeException('Simulated failure'));

        try {
            $this->workflow->assign($request, $this->officer, $this->technician, RequestStatus::UnderReview, $this->assignment());
            $this->fail('The simulated failure did not happen.');
        } catch (\RuntimeException) {
            MaintenanceTask::flushEventListeners();
        }

        $this->assertSame(RequestStatus::UnderReview, $request->fresh()->status);
        $this->assertSame(2, $request->statusLogs()->count());
        $this->assertSame(0, $this->technician->notifications()->count());
    }

    public function test_the_service_itself_refuses_completion_without_a_test(): void
    {
        $task = $this->started();

        $this->expectException(ValidationException::class);
        $this->workflow->complete($task, $this->technician, ['work_performed' => 'Done', 'started_at' => now()]);
    }

    public function test_review_page_shows_what_the_officer_needs(): void
    {
        $spare = Equipment::factory()->create(['name' => $this->device->name]);
        Equipment::factory()->create(['name' => $this->device->name, 'status' => 'OutOfService']);
        $request = $this->underReview();

        $this->get(route('review.edit', $request))->assertOk()
            ->assertViewHas('alternatives', fn ($list) => $list->pluck('id')->all() === [$spare->id])
            ->assertViewHas('suggestions', ['Low' => 'Medium', 'Medium' => 'High', 'High' => 'Critical', 'Critical' => 'Critical'])
            ->assertSee('Radiology equipment (0 open)');
    }

    public function test_the_dashboard_shows_a_new_fault_and_repair_at_once(): void
    {
        $count = fn () => $this->actingAs($this->officer)->get(route('dashboard'))->viewData('faultsPerMonth')->last()['count'];

        $this->assertSame(0, $count());
        $task = $this->started();
        $this->assertSame(1, $count());
        $this->assertNull($this->get(route('dashboard'))->viewData('averageRepairHours'));

        $this->travelTo('2026-11-13 14:00');
        $this->actingAs($this->technician)->put(route('tasks.complete', $task), $this->repair())->assertSessionHasNoErrors();
        $this->assertEquals(2.5, $this->actingAs($this->officer)->get(route('dashboard'))->viewData('averageRepairHours'));
    }

    public function test_priority_rule(): void
    {
        $rule = new PrioritySuggester;

        $this->assertSame(Level::Critical, $rule->suggest(Level::Critical, Level::High, true)); // the example in Fig. 7
        $this->assertSame(Level::Low, $rule->suggest(Level::Low, Level::Low, true));
        $this->assertSame(Level::Medium, $rule->suggest(Level::Medium, Level::Medium, true));
        $this->assertSame(Level::High, $rule->suggest(Level::High, Level::High, true));
        $this->assertSame(Level::Critical, $rule->suggest(Level::High, Level::High, false));
    }
}
