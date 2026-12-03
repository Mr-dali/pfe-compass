<?php

namespace App\Enum;

enum DefenseStatus: string
{
    case TO_PLAN = 'TO_PLAN';
    case PLANNED = 'PLANNED';
    case PUBLISHED = 'PUBLISHED';
    case RESCHEDULED = 'RESCHEDULED';
    case COMPLETED = 'COMPLETED';
    case CANCELLED = 'CANCELLED';
}
