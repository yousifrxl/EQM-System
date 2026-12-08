<?php

namespace App\Enums;

/**
 * Low / Medium / High / Critical. The class diagram names this scale twice
 * (Priority and ImportanceLevel); service impact uses the same four values.
 */
enum Level: string
{
    use HasValues;

    case Low = 'Low';
    case Medium = 'Medium';
    case High = 'High';
    case Critical = 'Critical';

    public function points(): int
    {
        return match ($this) {
            self::Low => 1,
            self::Medium => 2,
            self::High => 3,
            self::Critical => 4,
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Low => 'neutral',
            self::Medium => 'info',
            self::High => 'warn',
            self::Critical => 'danger',
        };
    }
}
