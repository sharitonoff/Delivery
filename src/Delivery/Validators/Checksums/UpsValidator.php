<?php

declare(strict_types=1);

namespace Webjob\Delivery\Validators\Checksums;

use Webjob\Delivery\Contracts\ChecksumValidator;
use Webjob\Delivery\Data\ChecksumResult;

final class UpsValidator implements ChecksumValidator
{
    public function inspect(string $track): ?ChecksumResult
    {
        if (preg_match('/\A1Z[A-Z0-9]{15}[0-9]\z/', $track) !== 1) {
            return null;
        }

        $sum = 0;

        for ($i = 0; $i < 15; ++$i) {
            $char = $track[$i + 2];
            $value = $char >= 'A' && $char <= 'Z'
                ? (ord($char) - ord('A') + 2) % 10
                : (int) $char;
            $sum += $value * ($i % 2 + 1);
        }

        return new ChecksumResult('ups_1z', (int) $track[17], (10 - $sum % 10) % 10);
    }
}
