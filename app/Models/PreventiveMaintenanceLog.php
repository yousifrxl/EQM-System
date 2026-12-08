<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreventiveMaintenanceLog extends Model
{
    use AppendOnly;

    public $timestamps = false;

    protected $fillable = [
        'schedule_id', 'technician_id', 'completed_at', 'work_performed', 'test_result', 'next_due_date',
    ];

    protected function casts(): array
    {
        return ['completed_at' => 'datetime', 'next_due_date' => 'date'];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(PreventiveSchedule::class, 'schedule_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }
}
