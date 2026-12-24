<?php

declare(strict_types=1);

namespace Webjob\Data;

use JsonSerializable;
use Webjob\Enums\TrackingFormat;

final readonly class DetectionResult implements JsonSerializable
{
    /** @param list<CarrierMatch> $carriers */
    public function __construct(
        public string $trackingNumber,
        public TrackingFormat $format,
        public ?bool $checksumValid,
        public array $carriers,
        public ?S10Details $s10 = null,
    ) {
    }

    /** @return array{tracking_number: string, format: string, checksum_valid: ?bool, carriers: list<array{code: string, name: string, match_type: string}>} */
    public function toArray(): array
    {
        return [
            'tracking_number' => $this->trackingNumber,
            'format' => $this->format->value,
            'checksum_valid' => $this->checksumValid,
            'carriers' => array_map(static fn (CarrierMatch $match): array => $match->toArray(), $this->carriers),
        ];
    }

    /** @return array<string, mixed> */
    public function toDetailedArray(): array
    {
        return [
            ...$this->toArray(),
            's10' => $this->s10?->toArray(),
        ];
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
