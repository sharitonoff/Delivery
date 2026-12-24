<?php

declare(strict_types=1);

namespace Webjob\Delivery\Enums;

enum PostalServiceType: string
{
    case EMS = 'ems';
    case TRACKED_MAIL = 'tracked_mail';
    case M_BAG = 'm_bag';
    case BUSINESS_REPLY = 'business_reply';
    case REGISTERED_MAIL = 'registered_mail';
    case UNTRACKED_GOODS = 'untracked_goods';
    case INSURED_MAIL = 'insured_mail';
    case PARCEL = 'parcel';
    case ECOMPRO_PARCEL = 'ecompro_parcel';
    case RESTRICTED = 'restricted';
    case UNKNOWN = 'unknown';

    public static function fromIndicator(string $indicator): self
    {
        if (preg_match('/\A[A-Z]{2}\z/', $indicator) !== 1) {
            return self::UNKNOWN;
        }

        return match (true) {
            $indicator[0] === 'E' => self::EMS,
            $indicator[0] === 'L' => self::TRACKED_MAIL,
            $indicator[0] === 'M' => self::M_BAG,
            $indicator >= 'QA' && $indicator <= 'QM' => self::BUSINESS_REPLY,
            $indicator[0] === 'R' => self::REGISTERED_MAIL,
            $indicator[0] === 'U' => self::UNTRACKED_GOODS,
            $indicator[0] === 'V' => self::INSURED_MAIL,
            $indicator[0] === 'C' => self::PARCEL,
            $indicator[0] === 'H' => self::ECOMPRO_PARCEL,
            ($indicator >= 'AV' && $indicator <= 'AZ')
                || str_contains('BDNPZ', $indicator[0])
                || in_array($indicator, ['GA', 'GD'], true) => self::RESTRICTED,
            default => self::UNKNOWN,
        };
    }

    public static function requiresAgreement(string $indicator): bool
    {
        return in_array($indicator, [
            'EX', 'EY', 'EZ', 'LZ', 'RZ', 'UZ', 'VZ', 'CZ', 'HX', 'HY', 'HZ',
        ], true);
    }
}
