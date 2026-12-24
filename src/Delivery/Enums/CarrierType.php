<?php

declare(strict_types=1);

namespace Webjob\Delivery\Enums;

enum CarrierType: string
{
    case POSTAL = 'postal';
    case COURIER = 'courier';
    case LOGISTICS = 'logistics';
    case MARKETPLACE = 'marketplace';
    case FREIGHT = 'freight';
    case UNKNOWN = 'unknown';
}
