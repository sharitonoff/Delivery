<?php

declare(strict_types=1);

namespace Webjob\Delivery\Services;

/** Bounds matching work for trusted, application-defined expressions. */
final class RegexMatcher
{
    public static function matches(string $pattern, string $track, bool $custom = false): bool
    {
        if (!$custom || !function_exists('ini_set')) {
            return preg_match($pattern, $track) === 1;
        }

        $limits = [
            'pcre.backtrack_limit' => 100000,
            'pcre.recursion_limit' => 1000,
        ];
        $restore = [];

        try {
            foreach ($limits as $setting => $maximum) {
                $current = ini_get($setting);

                if ($current !== false && (int) $current > $maximum && ini_set($setting, (string) $maximum) !== false) {
                    $restore[$setting] = $current;
                }
            }

            // PCRE resource-limit errors are non-matches; no process-wide setting is left changed.
            return preg_match($pattern, $track) === 1;
        } finally {
            foreach ($restore as $setting => $value) {
                ini_set($setting, $value);
            }
        }
    }
}
