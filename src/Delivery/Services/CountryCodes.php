<?php

declare(strict_types=1);

namespace Webjob\Delivery\Services;

final class CountryCodes
{
    /** @var list<string>|null */
    private static ?array $codes = null;

    public static function contains(string $code): bool
    {
        if (self::$codes === null) {
            /** @var list<string> $codes */
            $codes = require __DIR__ . '/../Resources/countries.php';
            self::$codes = $codes;
        }

        return in_array($code, self::$codes, true);
    }
}
