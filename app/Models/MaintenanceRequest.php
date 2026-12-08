<?php

namespace App\Models;

use App\Enums\Level;
use App\Enums\RequestStatus;
use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MaintenanceRequest extends Model
{
    use HasFactory, Searchable;

    protected $fillable = [
        'request_no', 'equipment_id', 'reporter_id', 'description', 'reported_at', 'service_impact',
        'priority', 'status', 'downtime_start', 'downtime_end', 'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'reported_at' => 'datetime',
            'service_impact' => Level::class,
            'priority' => Level::class,
            'status' => RequestStatus::class,
            'downtime_start' => 'datetime',
            'downtime_end' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /** Web addresses use the request number: /requests/REQ-2026-0183 */
    public function getRouteKeyName(): string
    {
        return 'request_no';
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class, 'request_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(MaintenanceTask::class, 'request_id');
    }

    /** The newest task is the live one; older tasks are reassignment history. */
    public function currentTask(): HasOne
    {
        return $this->hasOne(MaintenanceTask::class, 'request_id')->latestOfMany();
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(RequestStatusLog::class, 'request_id');
    }

    public function latestLog(): HasOne
    {
        return $this->hasOne(RequestStatusLog::class, 'request_id')->latestOfMany();
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', RequestStatus::open());
    }

    /** Real faults: everything except requests rejected before any repair. */
    public function scopeCountable(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q
            ->where('maintenance_requests.status', '!=', RequestStatus::Closed)
            ->orWhereHas('tasks'));
    }

    /** Department staff see their own requests and their department's devices. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->hasRole(Role::DepartmentStaff)) {
            $query->where(fn (Builder $q) => $q
                ->where('reporter_id', $user->id)
                ->orWhereHas('equipment', fn (Builder $e) => $e->where('department_id', $user->department_id)));
        }
    }

    /** The officer sent this back and the reporter has not answered yet (FR-23). */
    public function isWaitingForInfo(): bool
    {
        return $this->status === RequestStatus::Submitted
            && $this->latestLog?->old_status === RequestStatus::UnderReview;
    }

    public function wasRejected(): bool
    {
        return $this->status === RequestStatus::Closed && ! $this->currentTask;
    }
}
