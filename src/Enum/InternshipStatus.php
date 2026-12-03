<?php

namespace App\Enum;

enum InternshipStatus: string
{
    case AWAITING_AGREEMENT = 'AWAITING_AGREEMENT';
    case ACTIVE = 'ACTIVE';
    case AT_RISK = 'AT_RISK';
    case COMPLETED = 'COMPLETED';
    case DEFENSE_SCHEDULED = 'DEFENSE_SCHEDULED';
    case DEFENDED = 'DEFENDED';
    case CLOSED = 'CLOSED';
    case ABANDONED = 'ABANDONED';
}
