<?php

declare(strict_types=1);

// Canonical namespaces are isolated; manual inclusion uses this fallback PSR-4 loader.
// Composer is tried first when present.
spl_autoload_register(static function (string $class): void {
    $prefix = 'Webjob\\Delivery\\';

    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));

    if (preg_match('/\A[A-Za-z_][A-Za-z0-9_]*(?:\\\\[A-Za-z_][A-Za-z0-9_]*)*\z/', $relative) !== 1) {
        return;
    }

    $path = __DIR__ . '/Delivery/' . str_replace('\\', '/', $relative) . '.php';

    if (is_file($path)) {
        require_once $path;
    }
});

$aliases = [
    \Webjob\Delivery\Contracts\ChecksumValidator::class => 'Webjob\Contracts\ChecksumValidator',
    \Webjob\Delivery\Data\Carrier::class => 'Webjob\Data\Carrier',
    \Webjob\Delivery\Data\CarrierMatch::class => 'Webjob\Data\CarrierMatch',
    \Webjob\Delivery\Data\ChecksumResult::class => 'Webjob\Data\ChecksumResult',
    \Webjob\Delivery\Data\DetectionResult::class => 'Webjob\Data\DetectionResult',
    \Webjob\Delivery\Data\S10Details::class => 'Webjob\Data\S10Details',
    \Webjob\Delivery\Enums\CarrierType::class => 'Webjob\Enums\CarrierType',
    \Webjob\Delivery\Enums\MatchType::class => 'Webjob\Enums\MatchType',
    \Webjob\Delivery\Enums\PostalServiceType::class => 'Webjob\Enums\PostalServiceType',
    \Webjob\Delivery\Enums\TrackingFormat::class => 'Webjob\Enums\TrackingFormat',
    \Webjob\Delivery\Registry\CarrierRegistry::class => 'Webjob\Registry\CarrierRegistry',
    \Webjob\Delivery\Services\CarrierCatalogue::class => 'Webjob\Services\CarrierCatalogue',
    \Webjob\Delivery\Services\CarrierDetector::class => 'Webjob\Services\CarrierDetector',
    \Webjob\Delivery\Services\ChecksumService::class => 'Webjob\Services\ChecksumService',
    \Webjob\Delivery\Services\CountryCodes::class => 'Webjob\Services\CountryCodes',
    \Webjob\Delivery\Services\PatternIndex::class => 'Webjob\Services\PatternIndex',
    \Webjob\Delivery\Services\TrackingNormalizer::class => 'Webjob\Services\TrackingNormalizer',
    \Webjob\Delivery\Validators\Checksums\FedexValidator::class => 'Webjob\Validators\Checksums\FedexValidator',
    \Webjob\Delivery\Validators\Checksums\Modulo10::class => 'Webjob\Validators\Checksums\Modulo10',
    \Webjob\Delivery\Validators\Checksums\S10ChecksumValidator::class => 'Webjob\Validators\Checksums\S10ChecksumValidator',
    \Webjob\Delivery\Validators\Checksums\UpsValidator::class => 'Webjob\Validators\Checksums\UpsValidator',
    \Webjob\Delivery\Validators\Checksums\UspsValidator::class => 'Webjob\Validators\Checksums\UspsValidator',
    \Webjob\Delivery\Validators\S10Validator::class => 'Webjob\Validators\S10Validator',
];

foreach ($aliases as $canonical => $legacy) {
    if (!class_exists($legacy) && !interface_exists($legacy)) {
        class_alias($canonical, $legacy);
    }
}
