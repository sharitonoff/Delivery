<?php

declare(strict_types=1);

namespace Webjob\Data;

use JsonSerializable;
use Webjob\Enums\MatchType;

final readonly class CarrierMatch implements JsonSerializable
{
    public function __construct(
        public Carrier $carrier,
        public MatchType $matchType,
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
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
