<?php

declare(strict_types=1);

namespace Webjob\Services;

final class TrackingNormalizer
{
    public static function normalize(mixed $track = ''): string
    {
        if (!is_string($track) && !is_int($track)) {
            return '';
        }

        $normalized = preg_replace('/[\h\v]+/u', '', (string) $track);

        if ($normalized === null || preg_match('/\A[A-Za-z0-9]+\z/', $normalized) !== 1) {
            return '';
        }

        return strtoupper($normalized);
    }
}
