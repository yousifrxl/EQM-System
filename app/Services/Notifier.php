<?php

namespace App\Services;

use App\Enums\NotificationType;
use App\Enums\Role;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/** Creates in-app notifications (FR-34 to FR-38). */
class Notifier
{
    /**
     * @param  iterable<User|null>  $users
     * @param  bool  $includeActor  Normally people get no alert for their own action.
     */
    public function send(iterable $users, NotificationType $type, string $message, Model $related, bool $includeActor = false): void
    {
        collect($users)
            ->filter(fn (?User $user) => $user?->is_active && ($includeActor || $user->id !== Auth::id()))
            ->unique('id')
            ->each(fn (User $user) => Notification::create([
                'user_id' => $user->id,
                'type' => $type,
                'message' => Str::limit($message, 490),
                'related_type' => class_basename($related),
                'related_id' => $related->getKey(),
                'created_at' => now(),
            ]));
    }

    /** @return Collection<int, User|null> */
    public function officers(): Collection
    {
        return User::active()->withRole(Role::MaintenanceOfficer)->get()->toBase();
    }
}
