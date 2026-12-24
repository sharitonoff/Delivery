<?php

declare(strict_types=1);

use Webjob\Delivery\Enums\CarrierType;

return [
    'madagascarpost' => [
        'name' => 'Почта Мадагаскара',
        'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})MG$/iu'],
        'type' => CarrierType::POSTAL,
        'country' => 'MG',
    ],
    'postemaroc' => [
        'name' => 'Почта Марокко',
        'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})MA$/iu'],
        'type' => CarrierType::POSTAL,
        'country' => 'MA',
    ],
];
