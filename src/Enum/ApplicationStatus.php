<?php

namespace App\Enum;

enum ApplicationStatus: string
{
    case SUBMITTED = 'Submitted';
    case ACCEPTED = 'Accepted';
    case REJECTED = 'Rejected';
    case WITHDRAWN = 'Withdrawn';
}
