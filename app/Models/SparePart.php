<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SparePart extends Model
{
    use HasFactory, Searchable;

    // quantity_in_stock changes only through StockService, so every change is checked and logged.
    protected $fillable = ['part_number', 'name', 'reorder_level', 'unit_cost'];

    protected function casts(): array
    {
        return [
            'quantity_in_stock' => 'integer',
            'reorder_level' => 'integer',
            'unit_cost' => 'decimal:2',
        ];
    }

    public function isLowStock(): bool
    {
        return $this->quantity_in_stock <= $this->reorder_level;
    }

    public function scopeLowStock(Builder $query): void
    {
        $query->whereColumn('quantity_in_stock', '<=', 'reorder_level');
    }
}
