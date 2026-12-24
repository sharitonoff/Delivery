<?php

declare(strict_types=1);

namespace Webjob\Delivery\Data;

use JsonSerializable;
use Webjob\Delivery\Enums\MatchReason;
use Webjob\Delivery\Enums\MatchType;

final readonly class CarrierMatch implements JsonSerializable
{
    /** @param list<MatchReason> $reasons */
    public function __construct(
        public Carrier $carrier,
        public MatchType $matchType,
        public ?ChecksumResult $checksum = null,
        public ?int $score = null,
        public array $reasons = [],
    ) {
    }

    /** @return array{code: string, name: string, match_type: string} */
    public function toArray(): array
    {
        return [
            'code' => $this->carrier->code,
            'name' => $this->carrier->name,
            'match_type' => $this->matchType->value,
        ];
    }

    /** @return array<string, mixed> */
    public function toDetailedArray(): array
    {
        return [
            ...$this->toArray(),
            'checksum' => $this->checksum?->jsonSerialize(),
            'score' => $this->score,
            'reasons' => array_map(static fn (MatchReason $reason): string => $reason->value, $this->reasons),
        ];
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
