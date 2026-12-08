<?php

namespace App\Enums;

enum RequestStatus: string
{
    use HasValues;

    case Submitted = 'Submitted';
    case UnderReview = 'UnderReview';
    case Assigned = 'Assigned';
    case InProgress = 'InProgress';
    case Complete = 'Complete';
    case Closed = 'Closed';

    /**
     * The only status moves the system allows (FR-17, FR-18, FR-23).
     *
     * @return list<self>
     */
    public function next(): array
    {
        return match ($this) {
            self::Submitted => [self::UnderReview],
            // Back to Submitted = more information needed. Closed = rejected.
            self::UnderReview => [self::Assigned, self::Submitted, self::Closed],
            // Assigned again = given to another technician.
            self::Assigned => [self::InProgress, self::Assigned],
            self::InProgress => [self::Complete, self::Assigned],
            // Assigned again = the fault came back before closure.
            self::Complete => [self::Closed, self::Assigned],
            self::Closed => [],
        };
    }

    public function canMoveTo(self $status): bool
    {
        return in_array($status, $this->next(), true);
    }

    public function isOpen(): bool
    {
        return in_array($this, self::open(), true);
    }

    /** @return list<self> Statuses where the fault is not yet repaired. */
    public static function open(): array
    {
        return [self::Submitted, self::UnderReview, self::Assigned, self::InProgress];
    }

    public function tone(): string
    {
        return match ($this) {
            self::Submitted, self::UnderReview => 'info',
            self::Assigned, self::InProgress => 'warn',
            self::Complete => 'ok',
            self::Closed => 'neutral',
        };
    }
}
