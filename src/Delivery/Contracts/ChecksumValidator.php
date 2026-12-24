<?php

declare(strict_types=1);

namespace Webjob\Delivery\Contracts;

use Webjob\Delivery\Data\ChecksumResult;

interface ChecksumValidator
{
    /** Accepts a normalized tracking number; null means that its format is not supported. */
    public function inspect(string $track): ?ChecksumResult;
}
