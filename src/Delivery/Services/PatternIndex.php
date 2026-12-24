<?php

declare(strict_types=1);

namespace Webjob\Delivery\Services;

use Webjob\Delivery\Registry\CarrierRegistry;

/**
 * @phpstan-type Rule array{code: string, pattern: string}
 * @phpstan-type Bucket array<int, Rule>
 * @phpstan-type Index array{buckets: array<string, Bucket>, fallback: Bucket}
 */
final class PatternIndex
{
    /** @var array<int, Index> */
    private static array $indexes = [];

    private static int $revision = -1;

    /** @var array<string, list<string>>|null */
    private static ?array $additional = null;

    /** @return list<string> */
    public static function additionalPatterns(string $code): array
    {
        if (self::$additional === null) {
            /** @var array<string, list<string>> $additional */
            $additional = require __DIR__ . '/../Resources/Carriers/advanced.php';
            self::$additional = $additional;
        }

        return self::$additional[$code] ?? [];
    }

    /** @return list<Rule> */
    public static function candidates(string $track, bool $enhanced = false): array
    {
        if ($track === '') {
            return [];
        }

        if (self::$revision !== CarrierRegistry::revision()) {
            self::$indexes = [];
            self::$revision = CarrierRegistry::revision();
        }

        $index = self::$indexes[(int) $enhanced] ??= self::build($enhanced);
        $length = strlen($track);
        $rules = ($index['buckets'][$length . ':' . $track[0]] ?? [])
            + ($index['buckets'][$length . ':*'] ?? [])
            + $index['fallback'];

        ksort($rules, SORT_NUMERIC);

        return array_values($rules);
    }

    /** @return Index */
    private static function build(bool $enhanced): array
    {
        $buckets = [];
        $fallback = [];
        $ordinal = 0;

        foreach (CarrierRegistry::rules() as $code => $record) {
            $patterns = $enhanced
                ? [...$record['patterns'], ...self::additionalPatterns($code)]
                : $record['patterns'];

            foreach ($patterns as $pattern) {
                $rule = ['code' => $code, 'pattern' => $pattern];
                // Never infer constraints from third-party regexes.
                $hints = CarrierRegistry::isCustom($code) ? null : self::cachedHints($pattern);

                if ($hints === null) {
                    $fallback[$ordinal] = $rule;
                } else {
                    foreach ($hints['lengths'] as $length) {
                        foreach ($hints['prefixes'] as $prefix) {
                            $buckets[$length . ':' . $prefix][$ordinal] = $rule;
                        }
                    }
                }

                ++$ordinal;
            }
        }

        return ['buckets' => $buckets, 'fallback' => $fallback];
    }

    /** @var array<string, array{lengths: list<int>, prefixes: list<string>}|null> */
    private static array $hintCache = [];

    /** @return array{lengths: list<int>, prefixes: list<string>}|null */
    private static function cachedHints(string $pattern): ?array
    {
        if (!array_key_exists($pattern, self::$hintCache)) {
            self::$hintCache[$pattern] = self::hints($pattern);
        }

        return self::$hintCache[$pattern];
    }

    /** @return list<\Webjob\Delivery\Enums\MatchReason> */
    public static function reasons(string $code, string $pattern, string $track): array
    {
        if (CarrierRegistry::isCustom($code)) {
            return [];
        }

        $hints = self::cachedHints($pattern);

        if ($hints === null) {
            return [];
        }

        $reasons = [];

        if (in_array(strlen($track), $hints['lengths'], true)) {
            $reasons[] = \Webjob\Delivery\Enums\MatchReason::LENGTH_MATCH;
        }

        if ($track !== '' && in_array($track[0], $hints['prefixes'], true)) {
            $reasons[] = \Webjob\Delivery\Enums\MatchReason::PREFIX_MATCH;
        }

        return $reasons;
    }

    /**
     * Recognize only a deliberately small, fixed-length regex grammar.
     * Unsupported expressions fall back to ordinary PCRE matching.
     *
     * @return array{lengths: list<int>, prefixes: list<string>}|null
     */
    private static function hints(string $pattern): ?array
    {
        if (!str_starts_with($pattern, '/^') || !str_ends_with($pattern, '$/iu')) {
            return null;
        }

        $body = substr($pattern, 2, -4);
        $lengths = [0];
        $prefixes = [];

        while ($body !== '') {
            if (preg_match(
                '/\A(\([A-Z0-9]+(?:\|[A-Z0-9]+)*\)|\(\[[A-Z0-9-]+\](?:\{[0-9]{1,3}\})?\)|\[[A-Z0-9-]+\](?:\{[0-9]{1,3}\})?|[A-Z0-9]+)/',
                $body,
                $matches,
            ) !== 1) {
                return null;
            }

            $token = $matches[1];
            $body = substr($body, strlen($token));
            $atom = str_starts_with($token, '(') ? substr($token, 1, -1) : $token;

            if (preg_match('/\A\[[A-Z0-9-]+\](?:\{([0-9]{1,3})\})?\z/', $atom, $class) === 1) {
                $repeat = isset($class[1]) ? (int) $class[1] : 1;

                if ($repeat < 1) {
                    return null;
                }

                $sizes = [$repeat];
                $initials = ['*'];
            } else {
                $alternatives = explode('|', $atom);
                $sizes = array_map('strlen', $alternatives);
                $initials = array_map(static fn (string $value): string => $value[0], $alternatives);
            }

            if ($prefixes === []) {
                $prefixes = array_values(array_unique($initials));
            }

            $next = [];

            foreach ($lengths as $length) {
                foreach ($sizes as $size) {
                    $next[] = $length + $size;
                }
            }

            $lengths = array_values(array_unique($next));

            if (count($lengths) > 64) {
                return null;
            }
        }

        return $prefixes === [] ? null : ['lengths' => $lengths, 'prefixes' => $prefixes];
    }
}
