<?php

declare(strict_types=1);

namespace Webjob\Delivery\Enums;

enum TrackingFormat: string
{
    case INVALID = 'invalid';
    case S10 = 's10';
    case NUMERIC = 'numeric';
    case ALPHANUMERIC = 'alphanumeric';
}
