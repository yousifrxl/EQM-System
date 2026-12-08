<?php

namespace App\Enums;

enum TaskStatus: string
{
    use HasValues;

    case Assigned = 'Assigned';
    case InProgress = 'InProgress';
    case Complete = 'Complete';
}
