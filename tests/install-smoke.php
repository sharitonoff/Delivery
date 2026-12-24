<?php

declare(strict_types=1);

use Webjob\Delivery;
use Webjob\Delivery\Data\DetectionOptions;
use Webjob\Delivery\Data\DetectionResult;
use Webjob\Delivery\Enums\MatchReason;

$loader = require $argv[1] ?? __DIR__ . '/../vendor/autoload.php';

if ($loader instanceof \Composer\Autoload\ClassLoader) {
    foreach ([Delivery::class, DetectionOptions::class, DetectionResult::class, MatchReason::class] as $class) {
        if ($loader->findFile($class) === false) {
            throw new RuntimeException('Composer mapping missing for ' . $class);
        }
    }
}

$result = Delivery::detectWithOptions('1Z963V54DK46309411', new DetectionOptions(requireValidChecksum: true));

if (
    Delivery::count() !== 111
    || Delivery::getService('RR473124829RU') !== ['ruspost']
    || !$result instanceof DetectionResult
    || !$result instanceof \Webjob\Data\DetectionResult
    || count($result->carriers) !== 1
    || $result->carriers[0]->carrier->code !== 'ups'
    || !in_array(MatchReason::CHECKSUM_VALID, $result->carriers[0]->reasons, true)
    || Delivery::getInfo('ruspost', 'en') !== 'Russian Post'
) {
    throw new RuntimeException('Consumer smoke test failed.');
}

echo "Consumer smoke test passed.\n";
