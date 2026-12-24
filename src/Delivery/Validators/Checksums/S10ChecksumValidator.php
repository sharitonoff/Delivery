<?php

declare(strict_types=1);

namespace Webjob\Delivery\Validators\Checksums;

use Webjob\Delivery\Contracts\ChecksumValidator;
use Webjob\Delivery\Data\ChecksumResult;
use Webjob\Delivery\Validators\S10Validator;

final class S10ChecksumValidator implements ChecksumValidator
{
    public function inspect(string $track): ?ChecksumResult
    {
        $parsed = S10Validator::parseS10($track);

        return $parsed === null ? null : new ChecksumResult(
            'upu_s10',
            $parsed['check_digit'],
            $parsed['expected_check_digit'],
        );
    }
}
