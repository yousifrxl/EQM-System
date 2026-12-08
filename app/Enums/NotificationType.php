<?php

namespace App\Enums;

enum NotificationType: string
{
    use HasValues;

    case NewRequest = 'NewRequest';
    case TaskAssigned = 'TaskAssigned';
    case StatusChange = 'StatusChange';
    case PreventiveDue = 'PreventiveDue';
    case LowStock = 'LowStock';
}
