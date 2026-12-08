<?php

namespace App\Services;

use App\Enums\NotificationType;
use App\Enums\ScheduleStatus;
use App\Models\PreventiveSchedule;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Repeating preventive maintenance: due dates, completion and alerts (FR-31 to FR-33, FR-36). */
class PreventiveService
{
    public function __construct(private AuditLogger $audit, private Notifier $notifier) {}

    public function save(PreventiveSchedule $schedule, User $officer): void
    {
        DB::transaction(function () use ($schedule, $officer) {
            $isNew = ! $schedule->exists;
            $schedule->created_by ??= $officer->id;

            // Start again from "Scheduled", so a new date or technician gets its own alert.
            if ($isNew || $schedule->isDirty(['next_due_date', 'interval_days', 'assigned_technician_id'])) {
                $schedule->status = ScheduleStatus::Scheduled;
            }

            $this->audit->saveAndRecord($isNew ? 'schedule.created' : 'schedule.updated', $schedule);
            $this->updateStatus($schedule);
        });
    }

    public function end(PreventiveSchedule $schedule): void
    {
        DB::transaction(function () use ($schedule) {
            $schedule->fill(['is_active' => false, 'status' => ScheduleStatus::Done]);
            $this->audit->saveAndRecord('schedule.ended', $schedule);
        });
    }

    /**
     * Records the finished work and plans the next one: completion date + interval (FR-32).
     *
     * @param  array{completed_at: string, work_performed: string, test_result: ?string}  $work
     */
    public function complete(PreventiveSchedule $schedule, User $technician, array $work): PreventiveSchedule
    {
        return DB::transaction(function () use ($schedule, $technician, $work) {
            $schedule = PreventiveSchedule::lockForUpdate()->findOrFail($schedule->id);

            if (! $schedule->is_active) {
                throw ValidationException::withMessages(['action' => 'This schedule has ended.']);
            }

            $done = now()->parse($work['completed_at']);

            if ($schedule->last_done_date?->isSameDay($done)) {
                throw ValidationException::withMessages(['completed_at' => 'This work is already recorded for that day.']);
            }

            $next = $done->copy()->startOfDay()->addDays($schedule->interval_days);
            $schedule->logs()->create([...$work, 'technician_id' => $technician->id, 'next_due_date' => $next]);
            $schedule->update(['last_done_date' => $done->toDateString(), 'next_due_date' => $next, 'status' => ScheduleStatus::Scheduled]);
            $this->updateStatus($schedule);

            return $schedule;
        }, attempts: 3);
    }

    /** The daily check. Returns how many schedules changed status. */
    public function checkAll(): int
    {
        $changed = 0;

        PreventiveSchedule::active()
            ->whereDate('next_due_date', '<=', today()->addDays(config('mems.preventive_due_soon_days')))
            ->with(['equipment', 'technician'])
            ->chunkById(200, function ($schedules) use (&$changed) {
                foreach ($schedules as $schedule) {
                    $changed += (int) $this->updateStatus($schedule);
                }
            });

        return $changed;
    }

    /** Stores today's status and alerts once when the work becomes due soon or overdue. */
    private function updateStatus(PreventiveSchedule $schedule): bool
    {
        $status = $schedule->currentStatus();

        // The "where status" makes this safe if two checks run together: only one sees a change.
        $updated = PreventiveSchedule::whereKey($schedule->id)->where('status', $schedule->status)->where('status', '!=', $status)->update(['status' => $status]);

        if (! $updated) {
            return false;
        }

        $schedule->status = $status;
        $schedule->syncOriginalAttribute('status');

        if (in_array($status, [ScheduleStatus::Upcoming, ScheduleStatus::Overdue], true)) {
            $this->notifier->send(
                $this->notifier->officers()->push($schedule->technician),
                NotificationType::PreventiveDue,
                ($status === ScheduleStatus::Overdue ? 'Overdue' : 'Due soon').": {$schedule->title} for {$schedule->equipment->title()}, due {$schedule->next_due_date->format('j M Y')}.",
                $schedule,
                includeActor: true, // whoever opened the first page today needs the alert too
            );
        }

        return true;
    }
}
