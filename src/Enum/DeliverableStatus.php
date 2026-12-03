<?php

namespace App\Enum;

enum DeliverableStatus: string
{
    case SUBMITTED = 'SUBMITTED';
    case VALIDATED = 'VALIDATED';
    case REVISION_REQUESTED = 'REVISION_REQUESTED';
}
