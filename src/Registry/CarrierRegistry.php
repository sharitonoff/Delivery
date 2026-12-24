<?php

declare(strict_types=1);

namespace Webjob\Registry;

use InvalidArgumentException;
use Webjob\Data\Carrier;
use Webjob\Enums\CarrierType;
use Webjob\Services\CountryCodes;

/**
 * @phpstan-type Record array{name: string, patterns: list<string>, type: CarrierType, country?: string|null, website?: string|null, tracking_url?: string|null, aliases?: list<string>, active?: bool|null}
 */
final class CarrierRegistry
{
    /** @var array<string, Record>|null */
    private static ?array $builtIn = null;

    /** @var array<string, Record> */
    private static array $custom = [];

    /** @return array<string, Record> */
    private static function builtIn(): array
    {
        if (self::$builtIn !== null) {
            return self::$builtIn;
        }

        $directory = __DIR__ . '/../Resources/Carriers/';
        /** @var array<string, Record> $records */
        $records = array_merge(
            require $directory . 'europe.php',
            require $directory . 'asia.php',
            require $directory . 'north-america.php',
            require $directory . 'south-america.php',
            require $directory . 'africa.php',
            require $directory . 'oceania.php',
            require $directory . 'international.php',
        );
        /** @var list<string> $order */
        $order = require $directory . 'order.php';
        $ordered = [];

        foreach ($order as $code) {
            $ordered[$code] = $records[$code];
        }

        return self::$builtIn = $ordered;
    }

    /** @return array<string, Record> */
    private static function records(): array
    {
        return self::builtIn() + self::$custom;
    }

    public static function exists(mixed $code): bool
    {
        return is_string($code) && isset(self::records()[$code]);
    }

    /** @return array<string, array{name: string, patterns: list<string>}> */
    public static function rules(): array
    {
        $rules = [];

        foreach (self::records() as $code => $record) {
            $rules[$code] = ['name' => $record['name'], 'patterns' => $record['patterns']];
        }

        return $rules;
    }

    /** @return list<string> */
    public static function patterns(mixed $code): array
    {
        return is_string($code) ? (self::records()[$code]['patterns'] ?? []) : [];
    }

    public static function get(mixed $code): ?Carrier
    {
        if (!is_string($code)) {
            return null;
        }

        $record = self::records()[$code] ?? null;

        return $record === null ? null : self::makeCarrier($code, $record);
    }

    /** @return list<Carrier> */
    public static function all(): array
    {
        $carriers = [];

        foreach (self::records() as $code => $record) {
            $carriers[] = self::makeCarrier($code, $record);
        }

        return $carriers;
    }

    public static function count(): int
    {
        return count(self::records());
    }

    /** @return list<Carrier> */
    public static function byCountry(mixed $country): array
    {
        if (!is_string($country) || preg_match('/\A[A-Za-z]{2}\z/', $country) !== 1) {
            return [];
        }

        return self::filter(country: $country);
    }

    /** @return list<Carrier> */
    public static function byType(mixed $type): array
    {
        $type = is_string($type) ? CarrierType::tryFrom($type) : $type;

        return $type instanceof CarrierType ? self::filter(type: $type) : [];
    }

    /** @return list<Carrier> */
    public static function filter(
        mixed $country = null,
        mixed $type = null,
        ?bool $active = null,
        ?bool $autodetect = null,
    ): array {
        if ($country !== null) {
            if (!is_string($country) || preg_match('/\A[A-Za-z]{2}\z/', $country) !== 1) {
                return [];
            }

            $country = strtoupper($country);
        }

        if ($type !== null) {
            $type = is_string($type) ? CarrierType::tryFrom($type) : $type;

            if (!$type instanceof CarrierType) {
                return [];
            }
        }

        return array_values(array_filter(
            self::all(),
            static fn (Carrier $carrier): bool =>
                ($country === null || $carrier->country === $country)
                && ($type === null || $carrier->type === $type)
                && ($active === null || $carrier->active === $active)
                && ($autodetect === null || $carrier->autodetect === $autodetect),
        ));
    }

    /**
     * Registers trusted application code only, for the current PHP process.
     *
     * @param array<array-key, mixed> $patterns
     * @param array<array-key, mixed> $aliases
     */
    public static function register(
        string $code,
        string $name,
        array $patterns = [],
        ?string $country = null,
        CarrierType $type = CarrierType::UNKNOWN,
        array $aliases = [],
        ?bool $active = null,
    ): void {
        if (preg_match('/\A[a-z0-9][a-z0-9_-]{0,63}\z/', $code) !== 1
            || preg_match('/\A[0-9]+\z/', $code) === 1 || self::exists($code)
        ) {
            throw new InvalidArgumentException('Invalid or already registered carrier code.');
        }

        if (trim($name) === '' || preg_match('//u', $name) !== 1) {
            throw new InvalidArgumentException('Carrier name must be non-empty UTF-8.');
        }

        if (!array_is_list($patterns) || count($patterns) > 32 || !array_is_list($aliases)) {
            throw new InvalidArgumentException('Patterns and aliases must be lists; at most 32 patterns are allowed.');
        }

        $validPatterns = [];

        foreach ($patterns as $pattern) {
            if (!is_string($pattern) || strlen($pattern) > 1024 || @preg_match($pattern, '') === false) {
                throw new InvalidArgumentException('Invalid carrier regular expression.');
            }

            $validPatterns[] = $pattern;
        }

        $validAliases = [];

        foreach ($aliases as $alias) {
            if (!is_string($alias) || trim($alias) === '' || preg_match('//u', $alias) !== 1) {
                throw new InvalidArgumentException('Aliases must be non-empty UTF-8 strings.');
            }

            $validAliases[] = $alias;
        }

        if ($country !== null) {
            $country = strtoupper($country);

            if (!CountryCodes::contains($country)) {
                throw new InvalidArgumentException('Unknown ISO 3166-1 alpha-2 country code.');
            }
        }

        self::$custom[$code] = [
            'name' => $name,
            'patterns' => $validPatterns,
            'type' => $type,
            'country' => $country,
            'aliases' => $validAliases,
            'active' => $active,
        ];
    }

    public static function unregister(string $code): bool
    {
        if (!isset(self::$custom[$code])) {
            return false;
        }

        unset(self::$custom[$code]);

        return true;
    }

    public static function resetCustom(): void
    {
        self::$custom = [];
    }

    /** @param Record $record */
    private static function makeCarrier(string $code, array $record): Carrier
    {
        return new Carrier(
            code: $code,
            name: $record['name'],
            autodetect: $record['patterns'] !== [],
            country: $record['country'] ?? null,
            type: $record['type'],
            website: $record['website'] ?? null,
            trackingUrl: $record['tracking_url'] ?? null,
            aliases: $record['aliases'] ?? [],
            active: $record['active'] ?? null,
        );
    }
}
