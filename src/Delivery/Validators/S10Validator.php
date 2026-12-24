<?php

declare(strict_types=1);

namespace Webjob\Delivery\Validators;

use Webjob\Delivery\Data\S10Details;
use Webjob\Delivery\Enums\PostalServiceType;
use Webjob\Delivery\Services\CountryCodes;
use Webjob\Delivery\Services\TrackingNormalizer;

final class S10Validator
{
    private const S10_PATTERN = '/\A([A-Z]{2})([0-9]{8})([0-9])([A-Z]{2})\z/';

    private const S10_WEIGHTS = [8, 6, 4, 2, 3, 5, 9, 7];

    public static function isS10Format(mixed $track = ''): bool
    {
        return preg_match(self::S10_PATTERN, TrackingNormalizer::normalize($track)) === 1;
    }

    public static function calculateS10CheckDigit(mixed $serialNumber = ''): ?int
    {
        $serialNumber = TrackingNormalizer::normalize($serialNumber);

        if (preg_match('/\A[0-9]{8}\z/', $serialNumber) !== 1) {
            return null;
        }

        return self::s10CheckDigit($serialNumber);
    }

    /** @return array{tracking_number: string, service_indicator: string, serial_number: string, check_digit: int, expected_check_digit: int, country_code: string, checksum_valid: bool}|null */
    public static function parseS10(mixed $track = ''): ?array
    {
        $track = TrackingNormalizer::normalize($track);

        if (preg_match(self::S10_PATTERN, $track, $matches) !== 1) {
            return null;
        }

        $serialNumber = $matches[2];
        $checkDigit = (int) $matches[3];
        $expectedCheckDigit = self::s10CheckDigit($serialNumber);

        return [
            'tracking_number' => $track,
            'service_indicator' => $matches[1],
            'serial_number' => $serialNumber,
            'check_digit' => $checkDigit,
            'expected_check_digit' => $expectedCheckDigit,
            'country_code' => $matches[4],
            'checksum_valid' => $checkDigit === $expectedCheckDigit,
        ];
    }

    public static function validateS10(mixed $track = ''): bool
    {
        return self::parseS10($track)['checksum_valid'] ?? false;
    }

    public static function parseDetails(mixed $track = ''): ?S10Details
    {
        $parsed = self::parseS10($track);

        if ($parsed === null) {
            return null;
        }

        return new S10Details(
            trackingNumber: $parsed['tracking_number'],
            serviceIndicator: $parsed['service_indicator'],
            serialNumber: $parsed['serial_number'],
            checkDigit: $parsed['check_digit'],
            expectedCheckDigit: $parsed['expected_check_digit'],
            countryCode: $parsed['country_code'],
            checksumValid: $parsed['checksum_valid'],
            countryCodeValid: CountryCodes::contains($parsed['country_code']),
            serviceType: PostalServiceType::fromIndicator($parsed['service_indicator']),
            requiresAgreement: PostalServiceType::requiresAgreement($parsed['service_indicator']),
        );
    }

    public static function validateStrict(mixed $track = '', bool $allowRestricted = false): bool
    {
        return self::parseDetails($track)?->isStrictlyValid($allowRestricted) ?? false;
    }

    private static function s10CheckDigit(string $serialNumber): int
    {
        $sum = 0;

        foreach (self::S10_WEIGHTS as $position => $weight) {
            $sum += (int) $serialNumber[$position] * $weight;
        }

        $result = 11 - ($sum % 11);

        return match ($result) {
            10 => 0,
            11 => 5,
            default => $result,
        };
    }
}
