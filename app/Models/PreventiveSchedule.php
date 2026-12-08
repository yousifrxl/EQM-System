<?php

namespace App\Models;

use App\Enums\ScheduleStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PreventiveSchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'equipment_id', 'assigned_technician_id', 'created_by', 'title', 'interval_days',
        'last_done_date', 'next_due_date', 'status', 'is_active',
    ];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return [
            'interval_days' => 'integer',
            'last_done_date' => 'date',
            'next_due_date' => 'date',
            'status' => ScheduleStatus::class,
            'is_active' => 'boolean',
        ];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_technician_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(PreventiveMaintenanceLog::class, 'schedule_id');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeOverdue(Builder $query): void
    {
        $query->active()->whereDate('next_due_date', '<', today());
    }

    /** Filters by today's real status. The date rule is the same as in ScheduleStatus::forDueDate(). */
    public function scopeWithCurrentStatus(Builder $query, ScheduleStatus $status): void
    {
        $dueSoon = 'next_due_date <= DATE_ADD(?, INTERVAL LEAST(?, FLOOR(interval_days / 2)) DAY)';
        $bindings = [today()->toDateString(), config('mems.preventive_due_soon_days')];

        match ($status) {
            ScheduleStatus::Done => $query->where('is_active', false),
            ScheduleStatus::Overdue => $query->overdue(),
            ScheduleStatus::Upcoming => $query->active()->whereDate('next_due_date', '>=', today())->whereRaw($dueSoon, $bindings),
            ScheduleStatus::Scheduled => $query->active()->whereRaw("NOT ($dueSoon)", $bindings),
        };
    }

    /** Always correct for today, even before the daily check has run. */
    public function currentStatus(): ScheduleStatus
    {
        return $this->is_active ? ScheduleStatus::forDueDate($this->next_due_date, $this->interval_days) : ScheduleStatus::Done;
    }
}
