<?php

namespace App\Services;

use App\Enums\NotificationType;
use App\Enums\TaskStatus;
use App\Models\MaintenanceRequest;
use App\Models\MaintenanceTask;
use App\Models\PartUsage;
use App\Models\SparePart;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The only place where stock changes. Each change locks the part, checks the stock,
 * and saves the new quantity, the usage and the log together (FR-26, FR-29, NFR-07).
 */
class StockService
{
    public function __construct(private AuditLogger $audit, private Notifier $notifier) {}

    /** Takes parts from stock for a repair. */
    public function use(MaintenanceTask $task, SparePart $part, int $quantity): void
    {
        DB::transaction(function () use ($task, $part, $quantity) {
            $this->lockOpenTask($task);
            $part = SparePart::lockForUpdate()->findOrFail($part->id);

            if ($quantity > $part->quantity_in_stock) {
                throw ValidationException::withMessages([
                    'quantity' => "Only {$part->quantity_in_stock} of {$part->name} in stock.",
                ]);
            }

            /** @var PartUsage|null $used The same part may be added twice to one repair. */
            $used = $task->parts()->find($part->id)?->pivot;
            $total = $quantity + ($used?->quantity_used ?? 0);
            $cost = ($quantity * (float) $part->unit_cost + ($used?->lineCost() ?? 0)) / $total; // average if the price changed

            $task->parts()->syncWithoutDetaching([$part->id => [
                'quantity_used' => $total,
                'cost_at_use' => round($cost, 2),
                'used_at' => now(),
            ]]);
            $this->change($part, -$quantity, 'stock.used', ['task' => $task->id], $task->technician);
        }, attempts: 3);
    }

    /** Puts a part back when it was recorded by mistake. */
    public function undoUse(MaintenanceTask $task, SparePart $part): void
    {
        DB::transaction(function () use ($task, $part) {
            $this->lockOpenTask($task);
            $part = SparePart::lockForUpdate()->findOrFail($part->id);
            $used = $task->parts()->find($part->id)?->pivot;

            if ($used) {
                $task->parts()->detach($part->id);
                $this->change($part, $used->quantity_used, 'stock.returned', ['task' => $task->id]);
            }
        }, attempts: 3);
    }

    /** The officer adds a delivery or corrects the count (FR-28). */
    public function adjust(SparePart $part, int $change, string $reason): void
    {
        DB::transaction(function () use ($part, $change, $reason) {
            $part = SparePart::lockForUpdate()->findOrFail($part->id);

            if ($part->quantity_in_stock + $change < 0) {
                throw ValidationException::withMessages([
                    'change' => "Only {$part->quantity_in_stock} in stock, so you cannot remove ".abs($change).'.',
                ]);
            }

            $this->change($part, $change, 'stock.adjusted', ['reason' => $reason]);
        }, attempts: 3);
    }

    /** @param array<string, mixed> $details */
    private function change(SparePart $part, int $change, string $action, array $details, ?User $technician = null): void
    {
        $before = $part->quantity_in_stock;
        $wasLow = $part->isLowStock();
        $part->quantity_in_stock = $before + $change;
        $part->save();

        $this->audit->record($action, $part, ['quantity' => $before], ['quantity' => $part->quantity_in_stock, ...$details]);

        // Alert once, when stock falls to the reorder level, not on every later use (FR-36).
        if (! $wasLow && $part->isLowStock()) {
            $this->notifier->send(
                $this->notifier->officers()->push($technician),
                NotificationType::LowStock,
                "Low stock: {$part->name} ({$part->part_number}), {$part->quantity_in_stock} left, reorder level {$part->reorder_level}.",
                $part,
                includeActor: true,
            );
        }
    }

    /** Parts can change only while the repair is running and still belongs to this technician. */
    private function lockOpenTask(MaintenanceTask $task): void
    {
        MaintenanceRequest::lockForUpdate()->findOrFail($task->request_id);

        if ($task->fresh()->status !== TaskStatus::InProgress || ! $task->isCurrent()) {
            throw ValidationException::withMessages(['action' => 'Parts can only be changed while the task is in progress.']);
        }
    }
}
