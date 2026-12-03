<?php

namespace App\Enum;

enum MilestoneStatus: string
{
    case PLANNED = 'PLANNED';
    case OPEN = 'OPEN';
    case SUBMITTED = 'SUBMITTED';
    case VALIDATED = 'VALIDATED';
    case REVISION_REQUESTED = 'REVISION_REQUESTED';
    case OVERDUE = 'OVERDUE';
}
