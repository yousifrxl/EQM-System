<?php

namespace App\Models;

use App\Enums\EquipmentStatus;
use App\Enums\Level;
use App\Enums\RequestStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Equipment extends Model
{
    use HasFactory, Searchable;

    public const CANNOT_RETIRE = 'This device has an open maintenance request. Finish or reject the request before retiring the device.';

    protected $table = 'equipment';

    protected $fillable = [
        'department_id', 'asset_code', 'name', 'model', 'serial_number', 'manufacturer', 'location',
        'importance', 'status', 'purchase_date', 'warranty_expiry', 'photo_path',
    ];

    protected function casts(): array
    {
        return [
            'importance' => Level::class,
            'status' => EquipmentStatus::class,
            'purchase_date' => 'date',
            'warranty_expiry' => 'date',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function requests(): HasMany
    {
        return $this->hasMany(MaintenanceRequest::class);
    }

    public function openRequests(): HasMany
    {
        return $this->requests()->whereIn('status', RequestStatus::open());
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(PreventiveSchedule::class);
    }

    /** "X-Ray Machine RX-12" */
    public function title(): string
    {
        return trim($this->name.' '.$this->model);
    }

    public function scopeInUse(Builder $query): void
    {
        $query->where('status', '!=', EquipmentStatus::Retired);
    }

    /** Working devices of the same type with no open fault (FR-21). */
    public function alternatives(): Builder
    {
        return self::query()
            ->where('name', $this->name)
            ->whereKeyNot($this->getKey())
            ->where('status', EquipmentStatus::Operational)
            ->whereDoesntHave('openRequests');
    }
}
