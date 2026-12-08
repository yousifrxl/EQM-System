<?php

namespace App\Models;

use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Query\Builder as QueryBuilder;

class MaintenanceTask extends Model
{
    use HasFactory;

    protected $fillable = [
        'request_id', 'technician_id', 'assigned_by', 'assigned_at', 'target_completion_date', 'instructions',
        'started_at', 'ended_at', 'diagnosis', 'work_performed', 'test_result', 'labor_cost', 'status',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'target_completion_date' => 'date',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'labor_cost' => 'decimal:2',
            'status' => TaskStatus::class,
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(MaintenanceRequest::class, 'request_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    /** Parts consumed by this repair, with quantity and unit cost on the link row. */
    public function parts(): BelongsToMany
    {
        return $this->belongsToMany(SparePart::class, 'part_usage', 'task_id', 'spare_part_id')
            ->using(PartUsage::class)
            ->withPivot('quantity_used', 'cost_at_use', 'used_at');
    }

    /** Leaves out tasks that were replaced by a later assignment. */
    public function scopeCurrent(Builder $query): void
    {
        $query->whereNotExists(fn (QueryBuilder $q) => $q
            ->from('maintenance_tasks as newer')
            ->whereColumn('newer.request_id', 'maintenance_tasks.request_id')
            ->whereColumn('newer.id', '>', 'maintenance_tasks.id'));
    }

    public function isCurrent(): bool
    {
        return ! self::where('request_id', $this->request_id)->where('id', '>', $this->id)->exists();
    }

    public function partsCost(): float
    {
        return (float) $this->parts->sum(fn (SparePart $part) => $part->pivot->lineCost());
    }
}
