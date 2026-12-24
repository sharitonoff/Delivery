<?php

declare(strict_types=1);

namespace Webjob\Delivery\Validators\Checksums;

use Webjob\Delivery\Contracts\ChecksumValidator;
use Webjob\Delivery\Data\ChecksumResult;

final class FedexValidator implements ChecksumValidator
{
    public function inspect(string $track): ?ChecksumResult
    {
        if (preg_match('/\A[0-9]{12}\z/', $track) === 1) {
            $weights = [3, 1, 7];
            $sum = 0;

            for ($i = 0; $i < 11; ++$i) {
                $sum += (int) $track[$i] * $weights[$i % 3];
            }

            return new ChecksumResult('fedex_express_12', (int) $track[11], $sum % 11 % 10);
        }

        // Other FedEx formats use different algorithms; do not guess.
        return null;
    }
}
