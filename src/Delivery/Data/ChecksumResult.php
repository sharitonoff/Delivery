<?php

declare(strict_types=1);

namespace Webjob\Delivery\Data;

use JsonSerializable;

final readonly class ChecksumResult implements JsonSerializable
{
    public function __construct(
        public string $scheme,
        public int $actual,
        public int $expected,
    ) {
    }

    public function isValid(): bool
    {
        return $this->actual === $this->expected;
    }

    /** @return array{scheme: string, actual: int, expected: int, valid: bool} */
    public function jsonSerialize(): array
    {
        return [
            'scheme' => $this->scheme,
            'actual' => $this->actual,
            'expected' => $this->expected,
            'valid' => $this->isValid(),
        ];
    }
}
