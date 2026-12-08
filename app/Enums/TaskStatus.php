<?php

namespace App\Enums;

enum TaskStatus: string
{
    use HasValues;

    case Assigned = 'Assigned';
    case InProgress = 'InProgress';
    case Complete = 'Complete';

    public function tone(): string
    {
        return match ($this) {
            self::Assigned => 'info',
            self::InProgress => 'warn',
            self::Complete => 'ok',
        };
    }
}
