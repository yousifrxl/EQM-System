<?php

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Enums\Role;
use App\Enums\ScheduleStatus;
use App\Models\Equipment;
use App\Models\MaintenanceRequest;
use App\Models\Notification;
use App\Models\PreventiveSchedule;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PreventiveTest extends TestCase
{
    private User $officer;

    private User $technician;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-10 09:00');
        $this->officer = $this->user(Role::MaintenanceOfficer);
        $this->technician = $this->user(Role::Technician);
    }

    /** @param array<string, mixed> $attributes */
    private function schedule(array $attributes = []): PreventiveSchedule
    {
        return PreventiveSchedule::factory()->create(['assigned_technician_id' => $this->technician->id, 'created_by' => $this->officer->id, ...$attributes]);
    }

    public function test_officer_creates_a_schedule(): void
    {
        $form = [
            'equipment_id' => Equipment::factory()->create()->id, 'title' => 'Quarterly inspection', 'interval_days' => 90,
            'next_due_date' => '2027-01-15', 'assigned_technician_id' => $this->technician->id,
        ];
        $this->actingAs($this->officer);

        $this->post(route('schedules.store'), [...$form, 'interval_days' => 0])->assertSessionHasErrors('interval_days');
        $this->post(route('schedules.store'), [...$form, 'next_due_date' => '2026-11-09'])->assertSessionHasErrors('next_due_date');
        $this->post(route('schedules.store'), [...$form, 'assigned_technician_id' => $this->officer->id])->assertSessionHasErrors('assigned_technician_id');
        $this->post(route('schedules.store'), [...$form, 'equipment_id' => Equipment::factory()->create(['status' => 'Retired'])->id])->assertSessionHasErrors('equipment_id');
        $this->post(route('schedules.store'), $form)->assertSessionHasNoErrors();

        $schedule = PreventiveSchedule::sole();
        $this->assertSame($this->officer->id, $schedule->created_by);
        $this->assertSame(ScheduleStatus::Scheduled, $schedule->status);
    }

    public function test_completion_sets_the_next_due_date_from_the_day_the_work_was_done(): void
    {
        $schedule = $this->schedule(['next_due_date' => '2026-11-01', 'interval_days' => 90]);
        $work = ['completed_at' => '2026-11-10T08:30', 'work_performed' => 'Checked alarms.', 'test_result' => 'Passed'];

        $this->actingAs($this->user(Role::Technician))->post(route('schedules.complete', $schedule), $work)->assertForbidden();
        $this->actingAs($this->technician);
        $this->post(route('schedules.complete', $schedule), [...$work, 'completed_at' => '2026-11-11T08:00'])->assertSessionHasErrors('completed_at');
        $this->post(route('schedules.complete', $schedule), $work)->assertSessionHasNoErrors();
        $this->post(route('schedules.complete', $schedule), $work)->assertSessionHasErrors('completed_at'); // pressed twice

        $schedule->refresh();
        $this->assertSame('2026-11-10', $schedule->last_done_date->toDateString());
        $this->assertSame('2027-02-08', $schedule->next_due_date->toDateString());
        $this->assertSame(ScheduleStatus::Scheduled, $schedule->status);
        $this->assertSame(1, $schedule->logs()->count());
    }

    public function test_status_follows_the_date(): void
    {
        foreach ([['2026-11-09', 90, 'Overdue'], ['2026-11-10', 90, 'Upcoming'], ['2026-11-24', 90, 'Upcoming'], ['2026-11-25', 90, 'Scheduled'], ['2026-11-14', 7, 'Scheduled'], ['2026-11-13', 7, 'Upcoming']] as [$due, $interval, $expected]) {
            $schedule = $this->schedule(['next_due_date' => $due, 'interval_days' => $interval]);

            $this->assertSame($expected, $schedule->currentStatus()->value, "$due every $interval days");
            $this->assertTrue(PreventiveSchedule::withCurrentStatus(ScheduleStatus::from($expected))->whereKey($schedule->id)->exists(), "Filter: $due every $interval days");
        }
    }

    public function test_the_daily_check_alerts_once_for_due_soon_and_once_for_overdue(): void
    {
        $this->schedule(['next_due_date' => '2026-11-26']);

        $this->artisan('mems:check-preventive')->expectsOutput('0 schedule(s) changed status.');
        $this->travelTo('2026-11-12 06:00');
        $this->artisan('mems:check-preventive')->expectsOutput('1 schedule(s) changed status.');
        $this->artisan('mems:check-preventive')->expectsOutput('0 schedule(s) changed status.');
        $this->travelTo('2026-11-27 06:00');
        $this->artisan('mems:check-preventive')->expectsOutput('1 schedule(s) changed status.');
        $this->artisan('mems:check-preventive')->expectsOutput('0 schedule(s) changed status.');

        foreach ([$this->officer, $this->technician] as $user) {
            $messages = $user->notifications()->orderBy('id')->pluck('message');
            $this->assertCount(2, $messages);
            $this->assertStringStartsWith('Due soon', $messages[0]);
            $this->assertStringStartsWith('Overdue', $messages[1]);
        }
    }

    public function test_the_first_page_of_the_day_runs_the_check_without_a_scheduler(): void
    {
        $this->schedule(['next_due_date' => '2026-11-01']);
        $this->actingAs($this->technician);

        $this->get(route('notifications.index'))->assertOk()->assertSee('Overdue: Quarterly inspection');
        $this->get(route('notifications.index'));
        $this->assertSame(2, Notification::where('type', NotificationType::PreventiveDue)->count());
        $this->assertTrue(Cache::has('mems_test:preventive-check:2026-11-10'));
    }

    public function test_ended_schedules_stay_quiet_and_keep_their_history(): void
    {
        $schedule = $this->schedule(['next_due_date' => '2026-12-01']);
        $this->actingAs($this->officer)->patch(route('schedules.end', $schedule))->assertSessionHasNoErrors();

        $this->travelTo('2026-12-05');
        $this->artisan('mems:check-preventive')->expectsOutput('0 schedule(s) changed status.');
        $this->assertSame(ScheduleStatus::Done, $schedule->fresh()->currentStatus());
        $this->get(route('schedules.edit', $schedule))->assertNotFound();
        $this->get(route('schedules.show', $schedule))->assertOk();
        $this->actingAs($this->technician)->post(route('schedules.complete', $schedule), [])->assertForbidden();
    }

    public function test_editing_the_title_does_not_repeat_an_alert(): void
    {
        $schedule = $this->schedule(['next_due_date' => '2026-11-01']);
        $this->artisan('mems:check-preventive');
        $count = Notification::count();

        $this->actingAs($this->officer)->put(route('schedules.update', $schedule), [
            'title' => 'New title', 'interval_days' => 90, 'next_due_date' => '2026-11-01', 'assigned_technician_id' => $this->technician->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame('New title', $schedule->fresh()->title);
        $this->assertSame($count, Notification::count());
    }

    public function test_technicians_see_only_their_own_schedules(): void
    {
        $mine = $this->schedule(['title' => 'My inspection']);
        $other = PreventiveSchedule::factory()->create(['title' => 'Other inspection']);

        $this->actingAs($this->technician)->get(route('schedules.index'))->assertOk()->assertSee('My inspection')->assertDontSee('Other inspection');
        $this->get(route('schedules.show', $mine))->assertOk()->assertSee('Mark as done');
        $this->get(route('schedules.show', $other))->assertForbidden();
        $this->actingAs($this->officer)->get(route('schedules.index'))->assertSee('My inspection')->assertSee('Other inspection');
    }

    public function test_notifications_open_the_record_and_belong_to_one_user(): void
    {
        $request = MaintenanceRequest::factory()->create();
        $notify = fn (User $user) => $user->notifications()->create([
            'type' => NotificationType::NewRequest, 'message' => 'New request', 'related_type' => 'MaintenanceRequest', 'related_id' => $request->id, 'created_at' => now(),
        ]);
        $first = $notify($this->officer);
        $notify($this->officer);

        $this->actingAs($this->technician)->post(route('notifications.open', $first))->assertNotFound();
        $this->actingAs($this->officer)->get(route('notifications.index'))->assertSee('Notifications, 2 unread', false);
        $this->post(route('notifications.open', $first))->assertRedirect(route('requests.show', $request));
        $this->assertSame(1, $this->officer->notifications()->unread()->count());
        $this->post(route('notifications.read-all'));
        $this->assertSame(0, $this->officer->notifications()->unread()->count());
    }
}
