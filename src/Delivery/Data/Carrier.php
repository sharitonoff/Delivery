<?php

declare(strict_types=1);

namespace Webjob\Delivery\Data;

use JsonSerializable;
use Webjob\Delivery\Enums\CarrierType;

final readonly class Carrier implements JsonSerializable
{
    /** @param list<string> $aliases */
    public function __construct(
        public string $code,
        public string $name,
        public bool $autodetect,
        public ?string $country = null,
        public CarrierType $type = CarrierType::UNKNOWN,
        public ?string $website = null,
        public ?string $trackingUrl = null,
        public array $aliases = [],
        public ?bool $active = null,
    ) {
    }

    /** @return array{code: string, name: string, autodetect: bool} */
    public function toLegacyArray(): array
    {
        return ['code' => $this->code, 'name' => $this->name, 'autodetect' => $this->autodetect];
    }

    /** @return array{code: string, name: string, autodetect: bool, country: ?string, type: string, website: ?string, tracking_url: ?string, aliases: list<string>, active: ?bool} */
    public function toArray(): array
    {
        return [
            ...$this->toLegacyArray(),
            'country' => $this->country,
            'type' => $this->type->value,
            'website' => $this->website,
            'tracking_url' => $this->trackingUrl,
            'aliases' => $this->aliases,
            'active' => $this->active,
        ];
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
