<?php

declare(strict_types=1);

use Webjob\Delivery;
use Webjob\Registry\CarrierRegistry;

require_once __DIR__ . '/../src/Delivery.php';

$iterations = filter_var($argv[1] ?? '10000', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 1000000],
]);

if ($iterations === false) {
    throw new InvalidArgumentException('Use an iteration count from 1 to 1000000.');
}

$tracks = array_column(require __DIR__ . '/../tests/fixtures/tracking.php', 0);
$rules = CarrierRegistry::rules();

$linear = static function (string $track) use ($rules): array {
    $track = Delivery::normalize($track);
    $matches = [];

    if ($track === '') {
        return $matches;
    }

    foreach ($rules as $code => $record) {
        foreach ($record['patterns'] as $pattern) {
            if (preg_match($pattern, $track) === 1) {
                $matches[] = $code;
                break;
            }
        }
    }

    return $matches;
};

foreach ($tracks as $track) {
    if ($linear($track) !== Delivery::getService($track)) {
        throw new RuntimeException('Indexed and linear results differ.');
    }
}

$measure = static function (callable $detect) use ($tracks, $iterations): array {
    $start = hrtime(true);
    $matches = 0;
    $count = count($tracks);

    for ($i = 0; $i < $iterations; ++$i) {
        $matches += count($detect($tracks[$i % $count]));
    }

    return [(hrtime(true) - $start) / 1e6, $matches];
};

[$linearMs, $linearMatches] = $measure($linear);
[$indexedMs, $indexedMatches] = $measure(Delivery::getService(...));

if ($linearMatches !== $indexedMatches) {
    throw new RuntimeException('Unexpected mismatch in benchmark.');
}

printf("PHP %s; %d iterations; %d total matches\n", PHP_VERSION, $iterations, $indexedMatches);
printf("Linear: %.2f ms; indexed: %.2f ms; ratio: %.2fx\n", $linearMs, $indexedMs, $linearMs / max($indexedMs, 0.001));

$input = static function () use ($tracks, $iterations): iterable {
    for ($i = 0; $i < $iterations; ++$i) {
        yield $tracks[$i % count($tracks)];
    }
};

foreach (['stream', 'batch'] as $mode) {
    memory_reset_peak_usage();
    $baseline = memory_get_usage();
    $start = hrtime(true);
    $results = $mode === 'stream' ? Delivery::detectStream($input()) : Delivery::detectBatch($input());
    $count = 0;

    foreach ($results as $result) {
        ++$count;
    }

    $elapsed = (hrtime(true) - $start) / 1e6;
    printf("%s: %d results; %.2f ms; peak delta %.2f KiB\n", $mode, $count, $elapsed, (memory_get_peak_usage() - $baseline) / 1024);
    unset($results, $result);
}
