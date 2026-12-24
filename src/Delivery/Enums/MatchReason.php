<?php

declare(strict_types=1);

namespace Webjob\Delivery\Enums;

enum MatchReason: string
{
    case PREFIX_MATCH = 'prefix_match';
    case LENGTH_MATCH = 'length_match';
    case PATTERN_MATCH = 'pattern_match';
    case CHECKSUM_VALID = 'checksum_valid';
    case CHECKSUM_INVALID = 'checksum_invalid';
    case COUNTRY_MATCH = 'country_match';
    case POSTAL_STANDARD_MATCH = 'postal_standard_match';
}
