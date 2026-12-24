<?php

declare(strict_types=1);

namespace Webjob\Delivery\Data;

use InvalidArgumentException;
use Webjob\Delivery\Services\CountryCodes;

final readonly class DetectionOptions
{
    public ?string $country;

    public function __construct(
        ?string $country = null,
        public bool $enhanced = true,
        public bool $activeOnly = false,
        public bool $requireValidChecksum = false,
    ) {
        $country = $country === null ? null : strtoupper($country);

        if ($country !== null && !CountryCodes::contains($country)) {
            throw new InvalidArgumentException('Unknown ISO 3166-1 alpha-2 country code.');
        }

        $this->country = $country;
    }
}
