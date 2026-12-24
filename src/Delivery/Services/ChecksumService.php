<?php

declare(strict_types=1);

namespace Webjob\Delivery\Services;

use Webjob\Delivery\Data\ChecksumResult;
use Webjob\Delivery\Enums\CarrierType;
use Webjob\Delivery\Registry\CarrierRegistry;
use Webjob\Delivery\Validators\Checksums\FedexValidator;
use Webjob\Delivery\Validators\Checksums\S10ChecksumValidator;
use Webjob\Delivery\Validators\Checksums\UpsValidator;
use Webjob\Delivery\Validators\Checksums\UspsValidator;

final class ChecksumService
{
    public static function inspect(mixed $track, mixed $code): ?ChecksumResult
    {
        $track = TrackingNormalizer::normalize($track);

        if ($track === '') {
            return null;
        }

        return self::inspectNormalized($track, $code);
    }

    public static function inspectNormalized(string $track, mixed $code): ?ChecksumResult
    {
        if ($code === 's10') {
            return (new S10ChecksumValidator())->inspect($track);
        }

        $carrier = CarrierRegistry::get($code);

        if ($carrier === null) {
            return null;
        }

        if ($carrier->type === CarrierType::POSTAL
            && $carrier->country !== null
            && substr($track, -2) === $carrier->country
        ) {
            $s10 = (new S10ChecksumValidator())->inspect($track);

            if ($s10 !== null) {
                return $s10;
            }
        }

        $validator = match ($carrier->code) {
            'ups' => new UpsValidator(),
            'usps' => new UspsValidator(),
            'fedex' => new FedexValidator(),
            default => null,
        };

        return $validator?->inspect($track);
    }
}
