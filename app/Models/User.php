<?php

namespace App\Models;

use App\Enums\Role;
use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * One class for all five roles. The class diagram shows a subclass per role;
 * here the `role` column decides what a user may do (see routes and policies).
 */
class User extends Authenticatable
{
    use HasFactory, Searchable;

    /** Tells Laravel's login which column holds the hashed password. */
    protected $authPasswordName = 'password_hash';

    protected $fillable = [
        'department_id', 'full_name', 'email', 'password_hash', 'role', 'specialization', 'is_active',
    ];

    protected $hidden = ['password_hash', 'remember_token'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return [
            'password_hash' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(MaintenanceTask::class, 'technician_id');
    }

    /** Repairs this technician still has to finish (FR-22 workload). */
    public function openTasks(): HasMany
    {
        return $this->tasks()->current()->where('status', '!=', TaskStatus::Complete);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeWithRole(Builder $query, Role $role): void
    {
        $query->where('role', $role);
    }
}
