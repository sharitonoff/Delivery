<?php

declare(strict_types=1);

namespace Webjob\Delivery\Services;

final class TrackingNormalizer
{
    public const MAX_RAW_BYTES = 16384;

    public const MAX_NORMALIZED_LENGTH = 1024;

    public static function normalize(mixed $track = ''): string
    {
        if (!is_string($track) && !is_int($track)) {
            return '';
        }

        $track = (string) $track;

        if (strlen($track) > self::MAX_RAW_BYTES) {
            return '';
        }

        $normalized = preg_replace('/[\h\v]+/u', '', $track);

        if ($normalized === null
            || strlen($normalized) > self::MAX_NORMALIZED_LENGTH
            || preg_match('/\A[A-Za-z0-9]+\z/', $normalized) !== 1
        ) {
            return '';
        }

        return strtoupper($normalized);
    }
}
