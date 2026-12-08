<?php

namespace App\Services;

use App\Enums\EquipmentStatus;
use App\Enums\NotificationType;
use App\Enums\RequestStatus;
use App\Enums\TaskStatus;
use App\Models\Equipment;
use App\Models\MaintenanceRequest;
use App\Models\MaintenanceTask;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * The life of a maintenance request, from report to closure. Every step runs in one
 * database transaction, so the request, task, device, status log, audit log and
 * notifications are saved together or not at all (NFR-07).
 */
class RequestWorkflow
{
    public function __construct(private AuditLogger $audit, private Notifier $notifier) {}

    /**
     * Department Staff report a fault (FR-13 to FR-15).
     *
     * @param  list<UploadedFile>  $photos
     */
    public function submit(User $reporter, Equipment $equipment, string $description, bool $deviceUnusable, array $photos = []): MaintenanceRequest
    {
        return $this->withPhotos($photos, fn (array $files) => $this->oneAtATime(fn () => DB::transaction(function () use ($reporter, $equipment, $description, $deviceUnusable, $files) {
            $equipment = Equipment::lockForUpdate()->findOrFail($equipment->id);

            if ($equipment->status === EquipmentStatus::Retired) {
                throw ValidationException::withMessages(['equipment_id' => 'This device is retired.']);
            }

            $now = now();
            $request = MaintenanceRequest::create([
                'request_no' => $this->nextNumber($now->year),
                'equipment_id' => $equipment->id,
                'reporter_id' => $reporter->id,
                'description' => $description,
                'reported_at' => $now,
                'status' => RequestStatus::Submitted,
                'downtime_start' => $deviceUnusable ? $now : null,
            ]);
            $this->attach($request, $reporter, $files);
            $this->log($request, null, RequestStatus::Submitted, $reporter);

            if ($deviceUnusable) {
                $this->setEquipmentStatus($equipment, EquipmentStatus::OutOfService);
            }

            $this->notifier->send(
                $this->notifier->officers(),
                NotificationType::NewRequest,
                "New request {$request->request_no}: {$equipment->title()} ({$equipment->department->name}).",
                $request,
            );

            return $request;
        }, attempts: 3)));
    }

    /** The officer opens a new request (Submitted to Under review). */
    public function startReview(MaintenanceRequest $request, User $officer): MaintenanceRequest
    {
        return $this->step($request, fn (MaintenanceRequest $request) => $this->move($request, RequestStatus::UnderReview, $officer));
    }

    /** The officer needs more details before deciding (FR-23). */
    public function requestInfo(MaintenanceRequest $request, User $officer, string $question): MaintenanceRequest
    {
        return $this->step($request, fn (MaintenanceRequest $request) => $this->move($request, RequestStatus::Submitted, $officer, $question));
    }

    /**
     * The reporting department answers the officer's question.
     *
     * @param  list<UploadedFile>  $photos
     */
    public function respond(MaintenanceRequest $request, User $staff, string $answer, array $photos = []): MaintenanceRequest
    {
        return $this->withPhotos($photos, fn (array $files) => $this->step($request, function (MaintenanceRequest $request) use ($staff, $answer, $files) {
            if (! $request->isWaitingForInfo()) {
                $this->refuse('This request is no longer waiting for information.');
            }

            $this->attach($request, $staff, $files);
            $this->log($request, RequestStatus::Submitted, RequestStatus::Submitted, $staff, $answer);
            $this->notifier->send($this->notifier->officers(), NotificationType::NewRequest, "More information was added to {$request->request_no}.", $request);
        }));
    }

    /** The officer closes a request that needs no repair, such as a duplicate. */
    public function reject(MaintenanceRequest $request, User $officer, string $reason): MaintenanceRequest
    {
        return $this->step($request, function (MaintenanceRequest $request) use ($officer, $reason) {
            if ($request->status !== RequestStatus::UnderReview) {
                $this->refuse('Only a request under review can be rejected.');
            }

            $wasDown = $request->downtime_start !== null;
            $this->move($request, RequestStatus::Closed, $officer, $reason, [
                'closed_at' => now(),
                'downtime_end' => $wasDown ? now() : null,
            ]);

            if ($wasDown) {
                $this->refreshEquipmentStatus($request);
            }
        });
    }

    /**
     * Gives the repair to a technician (FR-20, FR-22), or to a different one (FR-23).
     * Each assignment is a new task, so earlier attempts stay in the history.
     *
     * @param  RequestStatus  $seen  Status on the officer's screen. If the request has moved on since, nothing is changed.
     * @param  array{service_impact: string, priority: string, target_completion_date?: ?string, instructions?: ?string}  $details
     */
    public function assign(MaintenanceRequest $request, User $officer, User $technician, RequestStatus $seen, array $details, ?string $reason = null): MaintenanceRequest
    {
        return $this->step($request, function (MaintenanceRequest $request) use ($officer, $technician, $seen, $details, $reason) {
            if ($request->status !== $seen) {
                $this->refuse("This request changed to \"{$request->status->label()}\" while you were working on it. Check it and try again.");
            }

            $previous = $request->currentTask;
            $this->move($request, RequestStatus::Assigned, $officer, $reason, [
                'service_impact' => $details['service_impact'],
                'priority' => $details['priority'],
                'downtime_end' => null, // a repeated repair means the device is down again
            ]);

            $task = $request->tasks()->create([
                'technician_id' => $technician->id,
                'assigned_by' => $officer->id,
                'assigned_at' => now(),
                'target_completion_date' => $details['target_completion_date'] ?? null,
                'instructions' => $details['instructions'] ?? null,
                'status' => TaskStatus::Assigned,
            ]);

            $this->audit->record($previous ? 'task.reassigned' : 'task.assigned', $task,
                $previous ? ['technician' => $previous->technician->full_name] : [],
                ['request' => $request->request_no, 'technician' => $technician->full_name, 'priority' => $details['priority']]);
            $this->notifier->send([$technician], NotificationType::TaskAssigned,
                "You were assigned {$request->request_no}: {$request->equipment->title()}, priority {$request->priority->label()}.", $task);

            if ($previous && $previous->technician_id !== $technician->id) {
                $this->notifier->send([$previous->technician], NotificationType::StatusChange, "{$request->request_no} was given to another technician.", $previous);
            }
            if ($request->downtime_start) {
                $this->refreshEquipmentStatus($request);
            }
        });
    }

    /** The technician begins the repair. */
    public function start(MaintenanceTask $task, User $technician): MaintenanceRequest
    {
        return $this->taskStep($task, function (MaintenanceRequest $request, MaintenanceTask $task) use ($technician) {
            if ($task->status !== TaskStatus::Assigned) {
                $this->refuse('This task has already been started.');
            }

            $now = now();
            $task->update(['status' => TaskStatus::InProgress, 'started_at' => $now]);
            $this->move($request, RequestStatus::InProgress, $technician, changes: ['downtime_start' => $request->downtime_start ?? $now]);
            $this->refreshEquipmentStatus($request);
        });
    }

    /**
     * The technician saves notes without finishing (FR-25).
     *
     * @param  array<string, mixed>  $work
     */
    public function saveProgress(MaintenanceTask $task, array $work): MaintenanceRequest
    {
        return $this->taskStep($task, function (MaintenanceRequest $request, MaintenanceTask $task) use ($work) {
            $this->requireInProgress($task);
            $this->recordWork($request, $task, $work);
        });
    }

    /**
     * The technician finishes, after testing the device (FR-27).
     *
     * @param  array<string, mixed>  $work
     */
    public function complete(MaintenanceTask $task, User $technician, array $work): MaintenanceRequest
    {
        return $this->taskStep($task, function (MaintenanceRequest $request, MaintenanceTask $task) use ($technician, $work) {
            $this->requireInProgress($task);

            if (blank($work['test_result'] ?? null)) {
                throw ValidationException::withMessages(['test_result' => 'Record the test result before completing the task.']);
            }

            $this->recordWork($request, $task, $work);
            $task->update(['status' => TaskStatus::Complete, 'ended_at' => $work['ended_at'] ?? now()]);
            $this->move($request, RequestStatus::Complete, $technician, changes: ['downtime_end' => $task->ended_at->max($request->downtime_start)]);
            $this->notifier->send([$task->assigner], NotificationType::StatusChange, "{$request->request_no} is repaired and waiting to be closed.", $request);
            $this->refreshEquipmentStatus($request);
        });
    }

    /** The department or the officer confirms the repair (FR-18). */
    public function close(MaintenanceRequest $request, User $actor, ?string $note = null): MaintenanceRequest
    {
        return $this->step($request, function (MaintenanceRequest $request) use ($actor, $note) {
            if ($request->status !== RequestStatus::Complete) {
                $this->refuse('Only a completed repair can be closed.');
            }

            $this->move($request, RequestStatus::Closed, $actor, $note, ['closed_at' => now()]);
        });
    }

    /**
     * Runs one step on a locked, up-to-date copy of the request, so two people
     * acting at the same moment cannot overwrite each other. The device is locked first:
     * its status depends on all its requests, so steps on one device must take turns.
     *
     * @param  callable(MaintenanceRequest): mixed  $step
     */
    private function step(MaintenanceRequest $request, callable $step): MaintenanceRequest
    {
        return DB::transaction(function () use ($request, $step) {
            Equipment::lockForUpdate()->findOrFail($request->equipment_id);
            $locked = MaintenanceRequest::lockForUpdate()->findOrFail($request->id);
            $step($locked);

            return $locked;
        }, attempts: 3);
    }

    /** @param callable(MaintenanceRequest, MaintenanceTask): void $step */
    private function taskStep(MaintenanceTask $task, callable $step): MaintenanceRequest
    {
        return $this->step($task->request, function (MaintenanceRequest $request) use ($task, $step) {
            $task = $task->fresh();

            if (! $task->isCurrent()) {
                $this->refuse('This task was given to another technician.');
            }

            $step($request, $task);
        });
    }

    /** @param array<string, mixed> $changes */
    private function move(MaintenanceRequest $request, RequestStatus $to, User $actor, ?string $note = null, array $changes = []): void
    {
        $from = $request->status;

        if (! $from->canMoveTo($to)) {
            $this->refuse("A request that is \"{$from->label()}\" cannot change to \"{$to->label()}\".");
        }

        $request->update([...$changes, 'status' => $to]);
        $this->log($request, $from, $to, $actor, $note);
        $this->audit->record('request.status_changed', $request, ['status' => $from->value], ['status' => $to->value]);

        $message = match (true) {
            $to === RequestStatus::Submitted => "{$request->request_no} needs more information: $note",
            $from === RequestStatus::UnderReview && $to === RequestStatus::Closed => "{$request->request_no} was closed without a repair: $note",
            $to === RequestStatus::Complete => "{$request->request_no} is repaired. Check the device and close the request.",
            default => "{$request->request_no} is now \"{$to->label()}\".",
        };
        $this->notifier->send([$request->reporter], NotificationType::StatusChange, $message, $request);
    }

    /** @param array<string, mixed> $work */
    private function recordWork(MaintenanceRequest $request, MaintenanceTask $task, array $work): void
    {
        $oldStart = $task->started_at;
        $task->update(Arr::only($work, ['diagnosis', 'work_performed', 'test_result', 'labor_cost', 'started_at']));

        // If downtime began with the repair, a corrected start time corrects the downtime too.
        if ($request->downtime_start->equalTo($oldStart)) {
            $request->update(['downtime_start' => $task->started_at]);
        }
    }

    private function requireInProgress(MaintenanceTask $task): void
    {
        if ($task->status !== TaskStatus::InProgress) {
            $this->refuse($task->status === TaskStatus::Complete ? 'This task is already complete.' : 'Start the task first.');
        }
    }

    /** Works out the device status from all its unfinished requests, not only this one. */
    private function refreshEquipmentStatus(MaintenanceRequest $request): void
    {
        $equipment = Equipment::findOrFail($request->equipment_id); // already locked by step()
        $open = $equipment->openRequests()->get();

        $this->setEquipmentStatus($equipment, match (true) {
            $open->contains('status', RequestStatus::InProgress) => EquipmentStatus::UnderMaintenance,
            $open->contains(fn (MaintenanceRequest $r) => $r->downtime_start && ! $r->downtime_end) => EquipmentStatus::OutOfService,
            default => EquipmentStatus::Operational,
        });
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['action' => $message]);
    }

    /** REQ-2026-0183. Only called inside oneAtATime(), so no two requests get the same number (FR-14). */
    private function nextNumber(int $year): string
    {
        $last = MaintenanceRequest::where('request_no', 'like', "REQ-$year-%")->latest('id')->value('request_no');

        return sprintf('REQ-%d-%04d', $year, $last ? (int) substr($last, 9) + 1 : 1);
    }

    /**
     * Makes simultaneous reports wait for each other, using a named lock in MySQL. Locking table
     * rows instead leads to deadlocks when many people report at the same moment.
     *
     * @param  callable(): MaintenanceRequest  $step
     */
    private function oneAtATime(callable $step): MaintenanceRequest
    {
        $name = DB::getDatabaseName().'.request_no';

        if (! DB::scalar('SELECT GET_LOCK(?, 15)', [$name])) {
            $this->refuse('The system is busy. Your report was not saved. Try again.');
        }

        try {
            return $step();
        } finally {
            DB::scalar('SELECT RELEASE_LOCK(?)', [$name]);
        }
    }

    private function log(MaintenanceRequest $request, ?RequestStatus $from, RequestStatus $to, User $actor, ?string $note = null): void
    {
        $request->statusLogs()->create([
            'old_status' => $from,
            'new_status' => $to,
            'changed_by' => $actor->id,
            'changed_at' => now(),
            'note' => $note,
        ]);
    }

    private function setEquipmentStatus(Equipment $equipment, EquipmentStatus $status): void
    {
        $equipment->status = $status;
        $this->audit->saveAndRecord('equipment.status_changed', $equipment);
    }

    /** @param list<array{path: string, type: string}> $files */
    private function attach(MaintenanceRequest $request, User $uploader, array $files): void
    {
        foreach ($files as $file) {
            $request->attachments()->create([
                'uploaded_by' => $uploader->id,
                'file_path' => $file['path'],
                'file_type' => $file['type'],
                'uploaded_at' => now(),
            ]);
        }
    }

    /**
     * Saves the photos, runs the step, and removes the photos again if the step fails.
     *
     * @param  list<UploadedFile>  $photos
     * @param  callable(list<array{path: string, type: string}>): MaintenanceRequest  $step
     */
    private function withPhotos(array $photos, callable $step): MaintenanceRequest
    {
        $disk = config('mems.uploads.disk');
        $files = array_map(fn (UploadedFile $photo) => [
            'path' => $photo->store('requests', $disk),
            'type' => $photo->extension(), // from the file's content, not its name
        ], array_values($photos));

        try {
            return $step($files);
        } catch (Throwable $error) {
            Storage::disk($disk)->delete(array_column($files, 'path'));
            throw $error;
        }
    }
}
