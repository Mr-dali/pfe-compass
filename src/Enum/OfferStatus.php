<?php

namespace App\Enum;

enum OfferStatus: string
{
    case DRAFT = 'Draft';
    case PUBLISHED = 'Published';
    case CLOSED = 'Closed';
    case ARCHIVED = 'Archived';
}
