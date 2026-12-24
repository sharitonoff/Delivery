<?php

declare(strict_types=1);

namespace Webjob\Delivery\Data;

use JsonSerializable;
use Webjob\Delivery\Enums\PostalServiceType;

final readonly class S10Details implements JsonSerializable
{
    public function __construct(
        public string $trackingNumber,
        public string $serviceIndicator,
        public string $serialNumber,
        public int $checkDigit,
        public int $expectedCheckDigit,
        public string $countryCode,
        public bool $checksumValid,
        public bool $countryCodeValid,
        public PostalServiceType $serviceType,
        public bool $requiresAgreement,
    ) {
    }

    public function isStrictlyValid(bool $allowRestricted = false): bool
    {
        return $this->checksumValid
            && $this->countryCodeValid
            && $this->serviceType !== PostalServiceType::UNKNOWN
            && ($allowRestricted || $this->serviceType !== PostalServiceType::RESTRICTED);
    }

    /** @return array{tracking_number: string, service_indicator: string, serial_number: string, check_digit: int, expected_check_digit: int, country_code: string, checksum_valid: bool, country_code_valid: bool, service_type: string, requires_agreement: bool, strict_valid: bool} */
    public function toArray(): array
    {
        return [
            'tracking_number' => $this->trackingNumber,
            'service_indicator' => $this->serviceIndicator,
            'serial_number' => $this->serialNumber,
            'check_digit' => $this->checkDigit,
            'expected_check_digit' => $this->expectedCheckDigit,
            'country_code' => $this->countryCode,
            'checksum_valid' => $this->checksumValid,
            'country_code_valid' => $this->countryCodeValid,
            'service_type' => $this->serviceType->value,
            'requires_agreement' => $this->requiresAgreement,
            'strict_valid' => $this->isStrictlyValid(),
        ];
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
