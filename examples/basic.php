<?php

declare(strict_types=1);

use Webjob\Delivery;
use Webjob\Delivery\Data\DetectionOptions;

require_once __DIR__ . '/../src/Delivery.php';

$track = 'RR473124829RU';
print_r(Delivery::getService($track));
print_r(Delivery::detectWithOptions(
    $track,
    new DetectionOptions(country: 'RU', requireValidChecksum: true),
)->toDetailedArray());
