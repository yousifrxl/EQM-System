<?php

namespace App\Enums;

enum EquipmentStatus: string
{
    use HasValues;

    case Operational = 'Operational';
    case UnderMaintenance = 'UnderMaintenance';
    case OutOfService = 'OutOfService';
    case Retired = 'Retired';
}
