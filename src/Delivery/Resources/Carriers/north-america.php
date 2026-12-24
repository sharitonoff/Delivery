<?php

declare(strict_types=1);

use Webjob\Delivery\Enums\CarrierType;

return [
    'canadapost' => [
        'name' => 'Почта Канады',
        'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})CA$/iu'],
        'type' => CarrierType::POSTAL,
        'country' => 'CA',
        'website' => 'https://www.canadapost-postescanada.ca/',
        'tracking_url' => 'https://www.canadapost-postescanada.ca/track-reperage/en/search',
        'aliases' => ['Canada Post'],
        'active' => true,
    ],
    'correosmx' => [
        'name' => 'Почта Мексики',
        'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})MX$/iu'],
        'type' => CarrierType::POSTAL,
        'country' => 'MX',
    ],
    'usps' => [
        'name' => 'Почта США',
        'patterns' => ['/^(CF|CH|CJ|CW|EY|EZ|LC|LH|LJ|LK|RU|SX|UA|UJ|UM)([0-9]{9})US$/iu'],
        'type' => CarrierType::POSTAL,
        'country' => 'US',
        'aliases' => ['USPS'],
        'website' => 'https://www.usps.com/',
        'tracking_url' => 'https://www.usps.com/manage/',
        'active' => true,
    ],
    'ups' => [
        'name' => 'UPS',
        'patterns' => ['/^1Z([A-Z0-9]{16})$/iu'],
        'type' => CarrierType::COURIER,
        'country' => 'US',
        'website' => 'https://www.ups.com/',
        'tracking_url' => 'https://www.ups.com/track?loc=EN_EN',
        'aliases' => ['United Parcel Service'],
        'active' => true,
    ],
    'ontrac' => [
        'name' => 'OnTrac',
        'patterns' => [],
        'type' => CarrierType::COURIER,
        'country' => 'US',
        'website' => 'https://www.ontrac.com/',
        'tracking_url' => 'https://www.ontrac.com/tracking/',
        'active' => true,
    ],
    'purolator' => [
        'name' => 'Purolator',
        'patterns' => [],
        'type' => CarrierType::COURIER,
        'country' => 'CA',
        'website' => 'https://www.purolator.com/',
        'tracking_url' => 'https://www.purolator.com/en/shipping/tracker',
        'active' => true,
    ],
];
