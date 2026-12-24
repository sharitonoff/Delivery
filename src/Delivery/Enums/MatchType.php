<?php

declare(strict_types=1);

namespace Webjob\Delivery\Enums;

enum MatchType: string
{
    case CARRIER_PATTERN = 'carrier_pattern';
    case POSTAL_FORMAT = 'postal_format';
    case NUMERIC_LENGTH = 'numeric_length';

    public function priority(): int
    {
        return match ($this) {
            self::CARRIER_PATTERN => 3,
            self::POSTAL_FORMAT => 2,
            self::NUMERIC_LENGTH => 1,
        };
    }
}
