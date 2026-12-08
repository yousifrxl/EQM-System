<?php

namespace App\Services;

use App\Enums\EquipmentStatus;
use App\Enums\NotificationType;
use App\Enums\RequestStatus;
use App\Models\Equipment;
use App\Models\MaintenanceRequest;
use App\Models\User;
use Illuminate\Http\UploadedFile;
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
        return $this->withPhotos($photos, fn (array $files) => DB::transaction(function () use ($reporter, $equipment, $description, $deviceUnusable, $files) {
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
        }, attempts: 3));
    }

    /**
     * REQ-2026-0183. Locking the newest row makes a second, simultaneous report wait
     * its turn, so two requests can never get the same number (FR-14).
     */
    private function nextNumber(int $year): string
    {
        $last = MaintenanceRequest::where('request_no', 'like', "REQ-$year-%")
            ->latest('id')->lockForUpdate()->value('request_no');

        return sprintf('REQ-%d-%04d', $year, $last ? (int) substr($last, 9) + 1 : 1);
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
