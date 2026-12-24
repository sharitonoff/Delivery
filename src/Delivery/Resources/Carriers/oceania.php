<?php

declare(strict_types=1);

use Webjob\Delivery\Enums\CarrierType;

return [
    'australiapost' => [
        'name' => 'Почта Австралии',
        'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})AU$/iu'],
        'type' => CarrierType::POSTAL,
        'country' => 'AU',
        'website' => 'https://auspost.com.au/',
        'tracking_url' => 'https://auspost.com.au/personal/receiving/tracking-service',
        'aliases' => ['Australia Post'],
        'active' => true,
    ],
    'nzpost' => [
        'name' => 'Почта Новой Зеландии',
        'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})NZ$/iu'],
        'type' => CarrierType::POSTAL,
        'country' => 'NZ',
    ],
];
