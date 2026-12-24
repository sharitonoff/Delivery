<?php

declare(strict_types=1);

use Webjob\Delivery\Enums\CarrierType;

return [
    'correoargentino' => [
        'name' => 'Correo Argentino',
        'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})AR$/iu'],
        'type' => CarrierType::POSTAL,
        'country' => 'AR',
    ],
    'brazilcorreios' => [
        'name' => 'Почта Бразилии',
        'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})BR$/iu'],
        'type' => CarrierType::POSTAL,
        'country' => 'BR',
    ],
    'colombiapost' => [
        'name' => 'Почта Колумбии',
        'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})CO$/iu'],
        'type' => CarrierType::POSTAL,
        'country' => 'CO',
    ],
];
