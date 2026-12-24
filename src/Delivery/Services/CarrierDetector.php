<?php

declare(strict_types=1);

namespace Webjob\Delivery\Services;

use Webjob\Delivery\Data\CarrierMatch;
use Webjob\Delivery\Data\DetectionOptions;
use Webjob\Delivery\Data\DetectionResult;
use Webjob\Delivery\Enums\CarrierType;
use Webjob\Delivery\Enums\MatchReason;
use Webjob\Delivery\Enums\MatchType;
use Webjob\Delivery\Enums\TrackingFormat;
use Webjob\Delivery\Registry\CarrierRegistry;
use Webjob\Delivery\Validators\S10Validator;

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

        foreach (PatternIndex::candidates($track) as $rule) {
            if (!isset($services[$rule['code']]) && RegexMatcher::matches($rule['pattern'], $track, CarrierRegistry::isCustom($rule['code']))) {
                $services[$rule['code']] = $rule['code'];
            }
        }

        return array_values($services);
    }

    public static function validate(mixed $track, mixed $code, bool $enhanced = false): bool
    {
        $track = TrackingNormalizer::normalize($track);

        if ($track === '' || !is_string($code) || !CarrierRegistry::exists($code)) {
            return false;
        }

        $patterns = CarrierRegistry::patterns($code);

        if ($enhanced) {
            $patterns = [...$patterns, ...PatternIndex::additionalPatterns($code)];
        }

        foreach ($patterns as $pattern) {
            if (RegexMatcher::matches($pattern, $track, CarrierRegistry::isCustom($code))) {
                return true;
            }
        }

        return false;
    }

    public static function detect(
        mixed $track = '',
        mixed $country = null,
        bool $enhanced = false,
    ): DetectionResult {
        $track = TrackingNormalizer::normalize($track);
        $enhanced = $enhanced || $country !== null;

        if ($track === '') {
            return new DetectionResult('', TrackingFormat::INVALID, null, [], enhanced: $enhanced);
        }

        $s10 = S10Validator::parseDetails($track);
        $format = $s10 !== null
            ? TrackingFormat::S10
            : (preg_match('/\A[0-9]+\z/', $track) === 1 ? TrackingFormat::NUMERIC : TrackingFormat::ALPHANUMERIC);

        $matches = [];

        if ($country !== null) {
            if (!is_string($country) || preg_match('/\A[A-Za-z]{2}\z/', $country) !== 1
                || !CountryCodes::contains(strtoupper($country))
            ) {
                return new DetectionResult($track, $format, $s10?->checksumValid, [], $s10, $enhanced);
            }

            $country = strtoupper($country);
        }

        foreach (PatternIndex::candidates($track, $enhanced) as $rule) {
            $code = $rule['code'];
            $pattern = $rule['pattern'];

            if (!RegexMatcher::matches($pattern, $track, CarrierRegistry::isCustom($code))) {
                continue;
            }

            $carrier = CarrierRegistry::get($code);

            if ($carrier === null || ($country !== null && $carrier->country !== $country)) {
                continue;
            }

            $type = match (true) {
                $s10 !== null && $carrier->type === CarrierType::POSTAL
                    && $carrier->country === $s10->countryCode => MatchType::POSTAL_FORMAT,
                self::isNumericLength($pattern, $enhanced) => MatchType::NUMERIC_LENGTH,
                default => MatchType::CARRIER_PATTERN,
            };

            if (isset($matches[$code]) && $matches[$code]->matchType->priority() >= $type->priority()) {
                continue;
            }

            $checksum = $enhanced ? ChecksumService::inspectNormalized($track, $code) : null;
            $score = $enhanced
                ? $type->priority() * 10 + match ($checksum?->isValid()) {
                    true => 100,
                    false => -100,
                    null => 0,
                } - ($carrier->active === false ? 5 : 0)
                : null;

            $reasons = [];

            if ($enhanced) {
                $reasons = [MatchReason::PATTERN_MATCH, ...PatternIndex::reasons($code, $pattern, $track)];

                if ($type === MatchType::POSTAL_FORMAT) {
                    $reasons[] = MatchReason::POSTAL_STANDARD_MATCH;
                }

                if ($country !== null) {
                    $reasons[] = MatchReason::COUNTRY_MATCH;
                }

                if ($checksum !== null) {
                    $reasons[] = $checksum->isValid() ? MatchReason::CHECKSUM_VALID : MatchReason::CHECKSUM_INVALID;
                }
            }

            $matches[$code] = new CarrierMatch($carrier, $type, $checksum, $score, $reasons);
        }

        $matches = array_values($matches);
        // Equal scores retain the original registry order (PHP 8 stable sort).
        usort($matches, static fn (CarrierMatch $a, CarrierMatch $b): int =>
            ($b->score ?? $b->matchType->priority()) <=> ($a->score ?? $a->matchType->priority()));

        return new DetectionResult($track, $format, $s10?->checksumValid, $matches, $s10, $enhanced);
    }

    public static function detectWithOptions(mixed $track, DetectionOptions $options): DetectionResult
    {
        $result = self::detect($track, $options->country, $options->enhanced || $options->requireValidChecksum);
        $matches = array_values(array_filter(
            $result->carriers,
            static fn (CarrierMatch $match): bool =>
                (!$options->activeOnly || $match->carrier->active === true)
                && (!$options->requireValidChecksum || $match->checksum?->isValid() === true),
        ));

        return new DetectionResult(
            $result->trackingNumber,
            $result->format,
            $result->checksumValid,
            $matches,
            $result->s10,
            $result->enhanced,
        );
    }

    public static function detectBest(
        mixed $track = '',
        mixed $country = null,
        bool $enhanced = false,
    ): ?CarrierMatch {
        $result = self::detect($track, $country, $enhanced);

        if ($result->format === TrackingFormat::NUMERIC
            || count($result->carriers) !== 1
            || $result->checksumValid === false
            || ($result->s10 !== null && !$result->s10->isStrictlyValid())
        ) {
            return null;
        }

        $match = $result->carriers[0];

        return $match->matchType === MatchType::NUMERIC_LENGTH
            || $match->carrier->active === false
            || $match->checksum?->isValid() === false
            || ($result->enhanced && $match->carrier->code === 'ups'
                && str_starts_with($result->trackingNumber, '1Z') && $match->checksum === null)
            ? null
            : $match;
    }

    /**
     * @param iterable<mixed> $tracks
     * @return list<DetectionResult>
     */
    public static function detectBatch(iterable $tracks, mixed $country = null, bool $enhanced = false): array
    {
        return iterator_to_array(self::detectStream($tracks, $country, $enhanced), false);
    }

    /**
     * @param iterable<mixed> $tracks
     * @return \Generator<int, DetectionResult>
     */
    public static function detectStream(iterable $tracks, mixed $country = null, bool $enhanced = false): \Generator
    {
        foreach ($tracks as $track) {
            yield self::detect($track, $country, $enhanced);
        }
    }

    private static function isNumericLength(string $pattern, bool $enhanced): bool
    {
        return in_array($pattern, [
            '/^([0-9]{13})$/iu',
            '/^([0-9]{14})$/iu',
            '/^([0-9]{16})$/iu',
            '/^([0-9]{22})$/iu',
            '/^([0-9]{24})$/iu',
        ], true) || ($enhanced && $pattern === '/^([0-9]{12})$/iu');
    }
}
