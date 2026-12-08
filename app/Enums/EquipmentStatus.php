<?php

namespace App\Enums;

enum EquipmentStatus: string
{
    use HasValues;

    case Operational = 'Operational';
    case UnderMaintenance = 'UnderMaintenance';
    case OutOfService = 'OutOfService';
    case Retired = 'Retired';

    public function tone(): string
    {
        return match ($this) {
            self::Operational => 'ok',
            self::UnderMaintenance => 'warn',
            self::OutOfService => 'danger',
            self::Retired => 'neutral',
        };
    }
}
