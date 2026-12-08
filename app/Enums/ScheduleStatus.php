<?php

namespace App\Enums;

use Carbon\CarbonInterface;

enum ScheduleStatus: string
{
    use HasValues;

    case Scheduled = 'Scheduled';
    case Upcoming = 'Upcoming';
    case Overdue = 'Overdue';
    case Done = 'Done'; // the schedule has ended and will not repeat

    /** Status of a running schedule, worked out from its due date (FR-33). */
    public static function forDueDate(CarbonInterface $due): self
    {
        $today = today();

        return match (true) {
            $due->lt($today) => self::Overdue,
            $due->lte($today->copy()->addDays(config('mems.preventive_due_soon_days'))) => self::Upcoming,
            default => self::Scheduled,
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Scheduled => 'neutral',
            self::Upcoming => 'warn',
            self::Overdue => 'danger',
            self::Done => 'ok',
        };
    }
}
