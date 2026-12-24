<?php

declare(strict_types=1);

namespace Webjob\Delivery\Validators\Checksums;

final class Modulo10
{
    /** GS1/PIC weighting, rightmost payload digit has weight 3. */
    public static function calculate(string $payload): int
    {
        $sum = 0;
        $weight = 3;

        for ($i = strlen($payload) - 1; $i >= 0; --$i) {
            $sum += (int) $payload[$i] * $weight;
            $weight = 4 - $weight;
        }

        return (10 - ($sum % 10)) % 10;
    }
}
