<?php

declare(strict_types=1);

namespace Webjob\Services;

use Webjob\Data\CarrierMatch;
use Webjob\Data\DetectionResult;
use Webjob\Enums\CarrierType;
use Webjob\Enums\MatchType;
use Webjob\Enums\TrackingFormat;
use Webjob\Registry\CarrierRegistry;
use Webjob\Validators\S10Validator;

final class CarrierDetector
{
    /** @return list<string> */
    public static function getService(mixed $track = ''): array
    {
        $track = TrackingNormalizer::normalize($track);

        if ($track === '') {
            return [];
        }

        $services = [];

        foreach (CarrierRegistry::rules() as $code => $service) {
            if (self::matchesFormat($track, $service['patterns'])) {
                $services[] = $code;
            }
        }

        return $services;
    }

    public static function validate(mixed $track, mixed $code): bool
    {
        $track = TrackingNormalizer::normalize($track);

        return $track !== '' && self::matchesFormat($track, CarrierRegistry::patterns($code));
    }

    public static function detect(mixed $track = ''): DetectionResult
    {
        $track = TrackingNormalizer::normalize($track);

        if ($track === '') {
            return new DetectionResult('', TrackingFormat::INVALID, null, []);
        }

        $s10 = S10Validator::parseDetails($track);
        $format = $s10 !== null
            ? TrackingFormat::S10
            : (preg_match('/\A[0-9]+\z/', $track) === 1 ? TrackingFormat::NUMERIC : TrackingFormat::ALPHANUMERIC);

        $matches = [];

        foreach (CarrierRegistry::rules() as $code => $service) {
            $carrier = CarrierRegistry::get($code);

            if ($carrier === null) {
                continue;
            }

            $best = null;

            foreach ($service['patterns'] as $pattern) {
                if (preg_match($pattern, $track) !== 1) {
                    continue;
                }

                $type = match (true) {
                    $s10 !== null && $carrier->type === CarrierType::POSTAL
                        && $carrier->country === $s10->countryCode => MatchType::POSTAL_FORMAT,
                    in_array($pattern, [
                        '/^([0-9]{13})$/iu',
                        '/^([0-9]{14})$/iu',
                        '/^([0-9]{16})$/iu',
                        '/^([0-9]{22})$/iu',
                        '/^([0-9]{24})$/iu',
                    ], true) => MatchType::NUMERIC_LENGTH,
                    default => MatchType::CARRIER_PATTERN,
                };

                if ($best === null || $type->priority() > $best->priority()) {
                    $best = $type;
                }
            }

            if ($best !== null) {
                $matches[] = new CarrierMatch($carrier, $best);
            }
        }

        // Stable ordering for equal priorities; no claim of actual carrier identity.
        usort($matches, static fn (CarrierMatch $a, CarrierMatch $b): int => $b->matchType->priority() <=> $a->matchType->priority());

        return new DetectionResult(
            $track,
            $format,
            $s10?->checksumValid,
            $matches,
            $s10,
        );
    }

    public static function detectBest(mixed $track = ''): ?CarrierMatch
    {
        $result = self::detect($track);

        if ($result->format === TrackingFormat::NUMERIC
            || count($result->carriers) !== 1
            || $result->checksumValid === false
            || ($result->s10 !== null && !$result->s10->isStrictlyValid())
        ) {
            return null;
        }

        $match = $result->carriers[0];

        return $match->matchType === MatchType::NUMERIC_LENGTH || $match->carrier->active === false
            ? null
            : $match;
    }

    /**
     * @param iterable<mixed> $tracks
     * @return list<DetectionResult>
     */
    public static function detectBatch(iterable $tracks): array
    {
        $results = [];

        foreach ($tracks as $track) {
            $results[] = self::detect($track);
        }

        return $results;
    }

    /** @param list<string> $patterns */
    private static function matchesFormat(string $track, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $track) === 1) {
                return true;
            }
        }

        return false;
    }
}
