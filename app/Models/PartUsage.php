<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class PartUsage extends Pivot
{
    protected $table = 'part_usage';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'quantity_used' => 'integer',
            'cost_at_use' => 'decimal:2',
            'used_at' => 'datetime',
        ];
    }

    public function lineCost(): float
    {
        return round($this->quantity_used * (float) $this->cost_at_use, 2);
    }
}
