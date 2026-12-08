<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;

/** Writes the "who changed what, and when" record required by NFR-04. */
class AuditLogger
{
    private const NEVER_LOGGED = ['password_hash', 'remember_token', 'created_at', 'updated_at'];

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    public function record(string $action, Model $entity, array $old = [], array $new = []): void
    {
        AuditLog::create([
            'actor_id' => Auth::id(),
            'action' => $action,
            'entity_type' => class_basename($entity),
            'entity_id' => $entity->getKey(),
            'old_values' => Arr::except($old, self::NEVER_LOGGED) ?: null,
            'new_values' => Arr::except($new, self::NEVER_LOGGED) ?: null,
            'occurred_at' => now(),
        ]);
    }

    /** Saves the model and logs only the fields that changed. */
    public function saveAndRecord(string $action, Model $entity): void
    {
        $old = $entity->exists ? array_intersect_key($entity->getRawOriginal(), $entity->getDirty()) : [];
        $new = $entity->getDirty();
        $entity->save();

        if ($new !== []) {
            $this->record($action, $entity, $old, $new);
        }
    }
}
