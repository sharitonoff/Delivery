<?php

declare(strict_types=1);

namespace Webjob;

use Webjob\Data\Carrier;
use Webjob\Data\CarrierMatch;
use Webjob\Data\DetectionResult;
use Webjob\Data\S10Details;
use Webjob\Enums\CarrierType;
use Webjob\Registry\CarrierRegistry;
use Webjob\Services\CarrierCatalogue;
use Webjob\Services\CarrierDetector;
use Webjob\Services\TrackingNormalizer;
use Webjob\Validators\S10Validator;

// Preserve manual inclusion of src/Delivery.php without Composer.
require_once __DIR__ . '/Enums/CarrierType.php';
require_once __DIR__ . '/Enums/TrackingFormat.php';
require_once __DIR__ . '/Enums/MatchType.php';
require_once __DIR__ . '/Enums/PostalServiceType.php';
require_once __DIR__ . '/Data/Carrier.php';
require_once __DIR__ . '/Data/CarrierMatch.php';
require_once __DIR__ . '/Data/S10Details.php';
require_once __DIR__ . '/Data/DetectionResult.php';
require_once __DIR__ . '/Services/CountryCodes.php';
require_once __DIR__ . '/Registry/CarrierRegistry.php';
require_once __DIR__ . '/Services/TrackingNormalizer.php';
require_once __DIR__ . '/Validators/S10Validator.php';
require_once __DIR__ . '/Services/CarrierDetector.php';
require_once __DIR__ . '/Services/CarrierCatalogue.php';

/**
 * Класс определения служб доставки по формату трек-номера.
 *
 * @version 4.0.0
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

    public static function detect(mixed $track = ''): DetectionResult
    {
        return CarrierDetector::detect($track);
    }

    public static function parseS10Details(mixed $track = ''): ?S10Details
    {
        return S10Validator::parseDetails($track);
    }

    public static function validateS10Strict(mixed $track = '', bool $allowRestricted = false): bool
    {
        return S10Validator::validateStrict($track, $allowRestricted);
    }

    public static function detectBest(mixed $track = ''): ?CarrierMatch
    {
        return CarrierDetector::detectBest($track);
    }

    /**
     * @param iterable<mixed> $tracks
     * @return list<DetectionResult>
     */
    public static function detectBatch(iterable $tracks): array
    {
        return CarrierDetector::detectBatch($tracks);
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
