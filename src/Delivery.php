<?php

declare(strict_types=1);

namespace Webjob;

use Webjob\Delivery\Data\Carrier;
use Webjob\Delivery\Data\CarrierMatch;
use Webjob\Delivery\Data\ChecksumResult;
use Webjob\Delivery\Data\DetectionOptions;
use Webjob\Delivery\Data\DetectionResult;
use Webjob\Delivery\Data\S10Details;
use Webjob\Delivery\Enums\CarrierType;
use Webjob\Delivery\Registry\CarrierRegistry;
use Webjob\Delivery\Services\CarrierCatalogue;
use Webjob\Delivery\Services\CarrierDetector;
use Webjob\Delivery\Services\ChecksumService;
use Webjob\Delivery\Services\TrackingNormalizer;
use Webjob\Delivery\Validators\S10Validator;

// Keep manual inclusion working without Composer.
require_once __DIR__ . '/compat.php';

/**
 * Класс определения служб доставки по формату трек-номера.
 *
 * @version 4.1.0
 * @author Sergey Haritonof <info@haritonof.site>
 * @copyright 2025 (c) Sergey Haritonof
 */
class Delivery
{
    public static function normalize(mixed $track = ''): string
    {
        return TrackingNormalizer::normalize($track);
    }

    /** @return list<string> */
    public static function getService(mixed $track = ''): array
    {
        return CarrierDetector::getService($track);
    }

    public static function getInfo(mixed $code = '', mixed $locale = null): string
    {
        $carrier = CarrierRegistry::get($code);

        return $carrier === null ? '' : CarrierCatalogue::name($carrier, $locale);
    }

    public static function exists(mixed $code = ''): bool
    {
        return CarrierRegistry::exists($code);
    }

    /** @return array{code: string, name: string, autodetect: bool}|null */
    public static function getCarrier(mixed $code = ''): ?array
    {
        return CarrierRegistry::get($code)?->toLegacyArray();
    }

    /** @return list<array{code: string, name: string, autodetect: bool}> */
    public static function getCarriers(
        mixed $country = null,
        mixed $type = null,
        ?bool $active = null,
        ?bool $autodetect = null,
    ): array {
        return array_map(
            static fn (Carrier $carrier): array => $carrier->toLegacyArray(),
            CarrierRegistry::filter($country, $type, $active, $autodetect),
        );
    }

    public static function count(): int
    {
        return CarrierRegistry::count();
    }

    public static function supportsAutoDetection(mixed $code = ''): bool
    {
        return CarrierRegistry::patterns($code) !== [];
    }

    public static function validate(mixed $track = '', mixed $code = ''): bool
    {
        return CarrierDetector::validate($track, $code);
    }

    public static function isS10Format(mixed $track = ''): bool
    {
        return S10Validator::isS10Format($track);
    }

    public static function calculateS10CheckDigit(mixed $serialNumber = ''): ?int
    {
        return S10Validator::calculateS10CheckDigit($serialNumber);
    }

    /** @return array{tracking_number: string, service_indicator: string, serial_number: string, check_digit: int, expected_check_digit: int, country_code: string, checksum_valid: bool}|null */
    public static function parseS10(mixed $track = ''): ?array
    {
        return S10Validator::parseS10($track);
    }

    public static function validateS10(mixed $track = ''): bool
    {
        return S10Validator::validateS10($track);
    }

    public static function detect(
        mixed $track = '',
        mixed $country = null,
        bool $enhanced = false,
    ): DetectionResult {
        return CarrierDetector::detect($track, $country, $enhanced);
    }

    public static function detectWithOptions(mixed $track, DetectionOptions $options): DetectionResult
    {
        return CarrierDetector::detectWithOptions($track, $options);
    }

    public static function inspectChecksum(mixed $track = '', mixed $code = ''): ?ChecksumResult
    {
        return ChecksumService::inspect($track, $code);
    }

    public static function validateChecksum(mixed $track = '', mixed $code = ''): ?bool
    {
        return self::inspectChecksum($track, $code)?->isValid();
    }

    public static function validateAdvanced(mixed $track = '', mixed $code = ''): bool
    {
        return CarrierDetector::validate($track, $code, enhanced: true);
    }

    public static function parseS10Details(mixed $track = ''): ?S10Details
    {
        return S10Validator::parseDetails($track);
    }

    public static function validateS10Strict(mixed $track = '', bool $allowRestricted = false): bool
    {
        return S10Validator::validateStrict($track, $allowRestricted);
    }

    public static function detectBest(
        mixed $track = '',
        mixed $country = null,
        bool $enhanced = false,
    ): ?CarrierMatch {
        return CarrierDetector::detectBest($track, $country, $enhanced);
    }

    /**
     * @param iterable<mixed> $tracks
     * @return list<DetectionResult>
     */
    public static function detectBatch(
        iterable $tracks,
        mixed $country = null,
        bool $enhanced = false,
    ): array {
        return CarrierDetector::detectBatch($tracks, $country, $enhanced);
    }

    /**
     * @param iterable<mixed> $tracks
     * @return \Generator<int, DetectionResult>
     */
    public static function detectStream(
        iterable $tracks,
        mixed $country = null,
        bool $enhanced = false,
    ): \Generator {
        return CarrierDetector::detectStream($tracks, $country, $enhanced);
    }

    /** @return list<Carrier> */
    public static function search(mixed $query = ''): array
    {
        return CarrierCatalogue::search($query);
    }

    /** @return list<Carrier> */
    public static function filterCarriers(
        mixed $country = null,
        mixed $type = null,
        ?bool $active = null,
        ?bool $autodetect = null,
    ): array {
        return CarrierRegistry::filter($country, $type, $active, $autodetect);
    }

    /** @return list<Carrier> */
    public static function getActiveCarriers(): array
    {
        return self::filterCarriers(active: true);
    }

    /** @return list<Carrier> */
    public static function getInactiveCarriers(): array
    {
        return self::filterCarriers(active: false);
    }

    /** @return list<Carrier> */
    public static function getAutoDetectableCarriers(): array
    {
        return self::filterCarriers(autodetect: true);
    }

    /** @return list<Carrier> */
    public static function getManualCarriers(): array
    {
        return self::filterCarriers(autodetect: false);
    }

    public static function exportJson(mixed $locale = null): string
    {
        return CarrierCatalogue::exportJson($locale);
    }

    /**
     * @param array<array-key, mixed> $patterns
     * @param array<array-key, mixed> $aliases
     */
    public static function registerCarrier(
        string $code,
        string $name,
        array $patterns = [],
        ?string $country = null,
        CarrierType $type = CarrierType::UNKNOWN,
        array $aliases = [],
        ?bool $active = null,
    ): void {
        CarrierRegistry::register($code, $name, $patterns, $country, $type, $aliases, $active);
    }

    public static function unregisterCarrier(string $code): bool
    {
        return CarrierRegistry::unregister($code);
    }

    public static function resetCustomCarriers(): void
    {
        CarrierRegistry::resetCustom();
    }

    /**
     * Isolate temporary registrations in synchronous jobs.
     *
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public static function withCustomCarriers(callable $callback, bool $inherit = false): mixed
    {
        return CarrierRegistry::withCustomScope($callback, $inherit);
    }

    public static function getCarrierDetails(mixed $code = ''): ?Carrier
    {
        return CarrierRegistry::get($code);
    }

    /** @return list<Carrier> */
    public static function getCarrierDetailsList(): array
    {
        return CarrierRegistry::all();
    }

    /** @return list<Carrier> */
    public static function getByCountry(mixed $country = ''): array
    {
        return CarrierRegistry::byCountry($country);
    }

    /** @return list<Carrier> */
    public static function getByType(mixed $type = ''): array
    {
        return CarrierRegistry::byType($type);
    }

    public static function getTrackingUrl(mixed $code = '', mixed $track = ''): ?string
    {
        $carrier = CarrierRegistry::get($code);
        $track = TrackingNormalizer::normalize($track);

        if ($carrier?->trackingUrl === null || $track === '') {
            return null;
        }

        return str_replace('{tracking_number}', rawurlencode($track), $carrier->trackingUrl);
    }
}
