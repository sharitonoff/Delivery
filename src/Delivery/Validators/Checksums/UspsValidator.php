<?php

declare(strict_types=1);

namespace Webjob\Delivery\Validators\Checksums;

use Webjob\Delivery\Contracts\ChecksumValidator;
use Webjob\Delivery\Data\ChecksumResult;

final class UspsValidator implements ChecksumValidator
{
    public function inspect(string $track): ?ChecksumResult
    {
        // Commercial PIC (not the concatenated postal routing barcode).
        if (preg_match('/\A9[23](?:[0-9]{20}|[0-9]{24})\z/', $track) !== 1) {
            return null;
        }

        return new ChecksumResult(
            'usps_impb_pic',
            (int) substr($track, -1),
            Modulo10::calculate(substr($track, 0, -1)),
        );
    }
}
