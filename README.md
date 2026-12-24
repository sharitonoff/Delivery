# Webjob Delivery

[![Packagist version](https://img.shields.io/packagist/v/webjob/delivery)](https://packagist.org/packages/webjob/delivery)
[![Downloads](https://img.shields.io/packagist/dt/webjob/delivery)](https://packagist.org/packages/webjob/delivery)
[![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777bb4)](composer.json)
[![License](https://img.shields.io/badge/license-Apache--2.0-blue)](LICENSE)
[![CI](https://github.com/sharitonoff/Delivery/actions/workflows/ci.yml/badge.svg)](https://github.com/sharitonoff/Delivery/actions/workflows/ci.yml)

**Version 4.1.0** · [Документация на русском](README.ru.md)

A small, framework-independent PHP library that identifies possible parcel carriers from tracking-number patterns. It works offline and needs no external API or runtime package dependencies.

- 111 built-in carriers, 102 legacy patterns; 7 additional opt-in patterns.
- Stable legacy facade, typed immutable results, RU/EN catalogue, country and type filters.
- UPU S10, UPS 1Z, selected USPS PIC and FedEx Express checksum validation.
- Indexed matching, lazy batch streaming, application-defined carriers.

A format match or correct checksum does **not** prove that a shipment exists, belongs to a specific carrier, or has been delivered.

## Requirements

PHP 8.2–8.x and PCRE. Composer is recommended; the complete source tree can also be loaded directly.

## Install

After the package is published on Packagist:

```bash
composer require webjob/delivery:^4.1
```

Before publication, use the public GitHub repository after the tag exists:

```bash
composer config repositories.delivery vcs https://github.com/sharitonoff/Delivery.git
composer require webjob/delivery:^4.1
```

## Quick start

```php
require 'vendor/autoload.php';

use Webjob\Delivery;

$codes = Delivery::getService('RR473124829RU'); // ['ruspost']
echo Delivery::getInfo('ruspost', 'en');         // Russian Post
Delivery::validate('RR473124829RU', 'ruspost');  // format only
Delivery::validateS10Strict('RR473124829RU');    // true
```

Without Composer, copy the full `src/` directory and require `src/Delivery.php`. The legacy root `delivery.class.php` entry point also works when the source tree is present.

## Enhanced detection

```php
use Webjob\Delivery\Data\DetectionOptions;

$result = Delivery::detectWithOptions(
    '9212391234567812345670',
    new DetectionOptions(
        country: 'US',
        enhanced: true,
        activeOnly: true,
        requireValidChecksum: true,
    ),
);

print_r($result->toDetailedArray());
```

The optional country is the ISO 3166-1 alpha-2 country attached to the carrier, not a destination. Carriers without a country are excluded by this filter. `activeOnly` accepts only confirmed active records; unknown status is excluded. `requireValidChecksum` enables enhanced matching and excludes unknown or failed checksums. Invalid country in the options constructor throws InvalidArgumentException. Legacy `detect()` instead returns no candidates.

Detailed carrier matches contain a score, checksum result and reasons: pattern, known length, known first character, selected country, postal format or checksum outcome. Scores are ranking priorities, not probabilities. Ordinary `toArray()` and JSON retain their old schema. Enhanced matching is opt-in for existing methods; the new options method defaults to enhanced mode.

```php
Delivery::detect($track, enhanced: true);
Delivery::detect($track, country: 'CA');
Delivery::detectBest($track, enhanced: true); // null for ambiguity or numeric-only input
Delivery::validateAdvanced($track, 'ups');   // format only
```

Additional formats: UPS T + 10 digits, USPS 92/93 + 20/24 digits, FedEx Express 12 digits, Canada Post 16 digits, DPD 14 digits, and a tentative correction to an old Hongkong Post regex. Legacy patterns and their order remain unchanged.

## Checksum validation

```php
Delivery::validateChecksum('1Z963V54DK46309411', 'ups'); // true
Delivery::validateChecksum('1Z963V54DK46309412', 'ups'); // false
Delivery::validateChecksum('1234567890123456789012', 'fedex'); // null
Delivery::inspectChecksum('986578788855', 'fedex')?->jsonSerialize();
```

| Scheme | Supported format |
|---|---|
| UPU S10 | 13-character identifier, use `s10` or matching postal carrier |
| UPS 1Z | 18 characters, final digit |
| USPS PIC | 22/26 digits beginning 92 or 93, without routing barcode |
| FedEx Express | 12 digits |

The return value is true (valid check digit), false (invalid check digit) or null (unsupported/malformed input). The FedEx algorithm is based on publicly described technical examples, not an official tracking API. Other carrier formats are not assumed to use the same algorithm. See [UPS tracking support](https://www.ups.com/us/en/support/tracking-support), [USPS Publication 199](https://postalpro.usps.com/pub199) and [FedEx tracking](https://www.fedex.com/en-us/tracking.html).

## Catalogue and batches

```php
Delivery::getCarriers(country: 'RU');
Delivery::search('Russian Post');
Delivery::getCarrierDetails('ruspost');
Delivery::getTrackingUrl('ruspost', $track);
Delivery::exportJson('en');

foreach (Delivery::detectStream($tracks, enhanced: true) as $result) {
    // Process a result without collecting the entire iterable.
}
$results = Delivery::detectBatch($tracks);
```

Batch and stream preserve order and duplicates, but not input keys. The catalogue is local data; carrier availability and tracking links may change over time.

## Custom carriers

```php
Delivery::withCustomCarriers(static function (): array {
    Delivery::registerCarrier('local', 'Local Courier', ['/^LOCAL[0-9]+$/']);
    return Delivery::getService('LOCAL123');
});
```

The scope restores previous registrations even on exceptions. It starts with no custom carriers unless `inherit: true` is used. It is suitable for synchronous work only. Do not yield or suspend a callback, and do not mutate global registrations during concurrent Octane requests or Fibers. Register shared rules at worker boot or use synchronous scopes in sequential queue jobs. Never accept regular expressions from untrusted users. Input is limited to 16,384 raw bytes and 1,024 normalized ASCII characters; custom regex evaluation uses lower PCRE limits where runtime settings allow.

## Public API

| Method | Return |
|---|---|
| `getService($track)` | list of carrier codes |
| `getInfo($code, $locale = null)` | string |
| `normalize($track)` | string |
| `exists($code)`, `supportsAutoDetection($code)` | bool |
| `getCarrier($code)`, `getCarriers(...)`, `count()` | legacy array, list, int |
| `validate($track, $code)`, `validateAdvanced(...)` | bool |
| `isS10Format($track)`, `validateS10($track)`, `validateS10Strict(...)` | bool |
| `calculateS10CheckDigit($serialNumber)` | ?int |
| `parseS10($track)`, `parseS10Details($track)` | ?array, ?S10Details |
| `detect($track, $country = null, $enhanced = false)` | DetectionResult |
| `detectWithOptions($track, $options)` | DetectionResult |
| `detectBest($track, $country = null, $enhanced = false)` | ?CarrierMatch |
| `detectBatch(...)`, `detectStream(...)` | list, Generator |
| `validateChecksum($track, $code)`, `inspectChecksum(...)` | ?bool, ?ChecksumResult |
| `getCarrierDetails($code)`, `getCarrierDetailsList()` | ?Carrier, list |
| `getByCountry(...)`, `getByType(...)`, `filterCarriers(...)`, `search(...)` | list |
| `getActiveCarriers()`, `getInactiveCarriers()`, `getAutoDetectableCarriers()`, `getManualCarriers()` | list |
| `getTrackingUrl($code, $track)`, `exportJson($locale)` | ?string, string |
| `registerCarrier(...)`, `unregisterCarrier($code)`, `resetCustomCarriers()` | void, bool, void |
| `withCustomCarriers($callback, $inherit = false)` | callback result |

Canonical DTOs and enums are under `Webjob\Delivery\…`; the original facade and class aliases remain supported. See [UPGRADE.md](UPGRADE.md) for compatibility caveats, and [README.ru.md](README.ru.md) for the full historical catalogue and additional examples.

## Development

```bash
composer update
composer check
composer audit
composer benchmark -- 10000
composer coverage  # PCOV or Xdebug required
```

CI checks PHP 8.2–8.5, minimum development dependencies, Composer distribution installation and coverage. PHPStan level 6 is required; level 8 is advisory while the types are improved. See [CONTRIBUTING.md](CONTRIBUTING.md) and [RELEASE.md](RELEASE.md).

## License

Apache-2.0. See [LICENSE](LICENSE), [CHANGELOG.md](CHANGELOG.md), and [SECURITY.md](SECURITY.md).
