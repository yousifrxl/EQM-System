<?php

namespace App\Enums;

enum ReportType: string
{
    use HasValues;

    case FaultsByEquipment = 'FaultsByEquipment';
    case RepairTime = 'RepairTime';
    case Downtime = 'Downtime';
    case PartsUsage = 'PartsUsage';
    case MaintenanceCost = 'MaintenanceCost';
}
