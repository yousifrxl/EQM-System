<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Query\Builder;

/** The period, department and device chosen for a report (FR-40). Both dates are included. */
readonly class ReportFilter
{
    public function __construct(
        public CarbonImmutable $from,
        public CarbonImmutable $to,
        public ?int $departmentId = null,
        public ?int $equipmentId = null,
    ) {}

    /** @return array{CarbonImmutable, CarbonImmutable} */
    public function range(): array
    {
        return [$this->from->startOfDay(), $this->to->endOfDay()];
    }

    /** Hours in the period so far. Days in the future do not count. */
    public function hours(): float
    {
        [$from, $to] = $this->range();

        return max(1, min($to, CarbonImmutable::now())->getTimestamp() - $from->getTimestamp()) / 3600;
    }

    /** The query must already be joined to the equipment table. */
    public function apply(Builder $query): Builder
    {
        return $query
            ->when($this->departmentId, fn (Builder $q, int $id) => $q->where('equipment.department_id', $id))
            ->when($this->equipmentId, fn (Builder $q, int $id) => $q->where('equipment.id', $id));
    }
}
