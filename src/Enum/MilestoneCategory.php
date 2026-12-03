<?php

namespace App\Enum;

enum MilestoneCategory: string
{
    case LITERATURE_REVIEW = 'Literature Review';
    case DESIGN = 'Design';
    case IMPLEMENTATION = 'Implementation';
    case FINAL_REPORT = 'Final Report';
}
