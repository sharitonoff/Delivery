<?php

declare(strict_types=1);

namespace Webjob\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Webjob\Data\Carrier;
use Webjob\Data\DetectionResult;
use Webjob\Delivery;
use Webjob\Enums\CarrierType;
use Webjob\Enums\MatchType;
use Webjob\Enums\TrackingFormat;

final class DeliveryTest extends TestCase
{
    public function testNormalization(): void
    {
        self::assertSame('RR123456785RU', Delivery::normalize(' rr 123456785 ru '));
        self::assertSame('RV123456785HK', Delivery::normalize("RV\u{00A0}123456785\u{202F}HK"));
        self::assertSame('TBA123456789012', Delivery::normalize("tba\t123456\n789012"));
        self::assertSame('0000123456789', Delivery::normalize('0000123456789'));
        self::assertSame('1234567890', Delivery::normalize(1234567890));
        self::assertSame('ABC', Delivery::normalize('abc'));
    }

    public function testInvalidTrackingNumbers(): void
    {
        $invalid = [
            '', '   ', null, [], true, false, 1.5, -123,
            '123-4567890', 'RR123456785РУ', "RR123456785RU\0",
            "\xFF", new \stdClass(),
        ];

        foreach ($invalid as $track) {
            self::assertSame('', Delivery::normalize($track));
            self::assertSame([], Delivery::getService($track));
            self::assertFalse(Delivery::validate($track, 'cdek'));
        }

        self::assertSame([], Delivery::getService('ABC'));
        self::assertSame([], Delivery::getService());
    }

    public static function trackingCases(): iterable
    {
        foreach (require __DIR__ . '/fixtures/tracking.php' as [$track, $expected]) {
            yield 'track ' . $track => [$track, $expected];
        }
    }

    #[DataProvider('trackingCases')]
    public function testOriginalDetectionRules(string $track, array $expected): void
    {
        self::assertSame($expected, Delivery::getService($track), $track);
        self::assertSame($expected, Delivery::getService(strtolower($track)), $track);
        self::assertSame($expected, Delivery::getService(' ' . $track . ' '), $track);
        $detectedCodes = array_column(Delivery::detect($track)->toArray()['carriers'], 'code');
        $expectedCodes = $expected;
        sort($detectedCodes);
        sort($expectedCodes);
        self::assertSame($expectedCodes, $detectedCodes, $track);


        foreach (Delivery::getCarriers() as $carrier) {
            self::assertSame(
                in_array($carrier['code'], $expected, true),
                Delivery::validate($track, $carrier['code']),
                $track . ' / ' . $carrier['code']
            );
        }
    }

    public function testMultipleMatchesKeepTheirOrder(): void
    {
        self::assertSame(['cainiao', 'hkpost'], Delivery::getService('RV123456785HK'));
        self::assertSame(['meestexpress', 'madagascarpost'], Delivery::getService('RR123456785MG'));
        self::assertSame(['boxberry', 'iml'], Delivery::getService('0000123456789'));
    }

    public function testLegacyGetInfo(): void
    {
        self::assertSame('СДЭК', Delivery::getInfo('cdek'));
        self::assertSame('Деловые линии', Delivery::getInfo('dellin'));
        self::assertSame('', Delivery::getInfo('unknown'));
        self::assertSame('', Delivery::getInfo());
        self::assertSame('', Delivery::getInfo([]));
        self::assertSame('', Delivery::getInfo(null));
    }

    public function testRegistryLookup(): void
    {
        self::assertTrue(Delivery::exists('cdek'));
        self::assertTrue(Delivery::exists('dellin'));
        self::assertFalse(Delivery::exists('CDEK'));
        self::assertFalse(Delivery::exists('unknown'));
        self::assertFalse(Delivery::exists());
        self::assertFalse(Delivery::exists(null));
        self::assertFalse(Delivery::exists([]));

        self::assertSame([
            'code' => 'cdek',
            'name' => 'СДЭК',
            'autodetect' => true,
        ], Delivery::getCarrier('cdek'));

        self::assertSame([
            'code' => 'dellin',
            'name' => 'Деловые линии',
            'autodetect' => false,
        ], Delivery::getCarrier('dellin'));

        self::assertNull(Delivery::getCarrier('unknown'));
        self::assertNull(Delivery::getCarrier([]));
    }

    public function testAllCarriers(): void
    {
        $carriers = Delivery::getCarriers();

        self::assertCount(111, $carriers);
        self::assertSame(111, Delivery::count());
        self::assertCount(111, array_unique(array_column($carriers, 'code')));
        self::assertSame('4px', $carriers[0]['code']);

        $manual = [];

        foreach ($carriers as $carrier) {
            $code = $carrier['code'];
            self::assertTrue(Delivery::exists($code));
            self::assertSame($carrier, Delivery::getCarrier($code));
            self::assertSame($carrier['name'], Delivery::getInfo($code));
            self::assertSame($carrier['autodetect'], Delivery::supportsAutoDetection($code));

            if (!$carrier['autodetect']) {
                $manual[] = $code;
            }
        }

        self::assertSame([
            'dellin',
            'cse',
            'dpd',
            'gls',
            'ontrac',
            'uniuni',
            'purolator',
            'jtexpress',
            'spxth',
            'flashexpressth',
            'sfexpress',
            'ninjavan',
            'yandexdelivery',
            '5post',
            'ozondelivery',
            'phlpost',
            'spl',
            'swisspost',
            'laposte',
        ], $manual);
    }

    public function testCarrierSpecificValidation(): void
    {
        self::assertTrue(Delivery::validate('1234567890', 'cdek'));
        self::assertTrue(Delivery::validate(' rr 123456785 ru ', 'ruspost'));
        self::assertFalse(Delivery::validate('RR123456785RU', 'cdek'));
        self::assertTrue(Delivery::validate('RV123456785HK', 'cainiao'));
        self::assertTrue(Delivery::validate('RV123456785HK', 'hkpost'));
        self::assertFalse(Delivery::validate('1234567890', 'dellin'));
        self::assertFalse(Delivery::validate('1234567890', 'cse'));
        self::assertFalse(Delivery::validate('1234567890', 'unknown'));
        self::assertFalse(Delivery::validate('1234567890', []));
        self::assertFalse(Delivery::validate());
        self::assertFalse(Delivery::supportsAutoDetection('unknown'));
        self::assertFalse(Delivery::supportsAutoDetection('dellin'));
    }

    public function testS10CheckDigitCalculation(): void
    {
        // Serial number and expected digit from the UPU S10 example.
        self::assertSame(9, Delivery::calculateS10CheckDigit('47312482'));
        self::assertSame(5, Delivery::calculateS10CheckDigit('12345678'));
        self::assertSame(5, Delivery::calculateS10CheckDigit('00000000'));
        self::assertSame(0, Delivery::calculateS10CheckDigit('00000008'));
        self::assertSame(4, Delivery::calculateS10CheckDigit('00000001'));
        self::assertSame(9, Delivery::calculateS10CheckDigit('4731 2482'));
        self::assertSame(9, Delivery::calculateS10CheckDigit(47312482));

        foreach (['', '1234567', '123456789', '1234567A', '-1234567', null, [], true, 1.5] as $invalid) {
            self::assertNull(Delivery::calculateS10CheckDigit($invalid));
        }
    }

    public function testS10ParsingAndChecksum(): void
    {
        $expected = [
            'tracking_number' => 'RR473124829RU',
            'service_indicator' => 'RR',
            'serial_number' => '47312482',
            'check_digit' => 9,
            'expected_check_digit' => 9,
            'country_code' => 'RU',
            'checksum_valid' => true,
        ];

        self::assertSame($expected, Delivery::parseS10(' rr 473124829 ru '));
        self::assertTrue(Delivery::isS10Format('RR473124829RU'));
        self::assertTrue(Delivery::validateS10('RR473124829RU'));

        $invalid = Delivery::parseS10('RR473124828RU');
        self::assertNotNull($invalid);
        self::assertSame(8, $invalid['check_digit']);
        self::assertSame(9, $invalid['expected_check_digit']);
        self::assertFalse($invalid['checksum_valid']);
        self::assertTrue(Delivery::isS10Format('RR473124828RU'));
        self::assertFalse(Delivery::validateS10('RR473124828RU'));

        self::assertTrue(Delivery::validateS10('RR000000005RU'));
        self::assertTrue(Delivery::validateS10('RR000000080RU'));
        self::assertSame('00000008', Delivery::parseS10('RR000000080RU')['serial_number']);
    }

    public function testS10MalformedAndNonS10Numbers(): void
    {
        foreach (['', '1234567890', 'RR12345678RU', 'RR123456785R', 'R1123456785RU',
            'RR123456785РU', 'RR123456785-RU', null, [], 1234567890123, false, "\xFF"] as $invalid) {
            self::assertFalse(Delivery::isS10Format($invalid));
            self::assertNull(Delivery::parseS10($invalid));
            self::assertFalse(Delivery::validateS10($invalid));
        }
    }

    public function testS10DoesNotChangeCarrierDetection(): void
    {
        // Typing and checksum validation are separate from carrier pattern matching.
        $track = 'RR473124828RU';

        self::assertSame(['ruspost'], Delivery::getService($track));
        self::assertTrue(Delivery::validate($track, 'ruspost'));
        self::assertFalse(Delivery::validateS10($track));

        // A syntactically valid checksum does not prove codes are assigned by UPU.
        self::assertTrue(Delivery::validateS10('ZZ473124829ZZ'));
    }

    public function testDetailedDetectionAndRanking(): void
    {
        $result = Delivery::detect(' rr 473124829 ru ');
        self::assertInstanceOf(DetectionResult::class, $result);
        self::assertSame(TrackingFormat::S10, $result->format);
        self::assertTrue($result->checksumValid);
        self::assertSame([
            'tracking_number' => 'RR473124829RU',
            'format' => 's10',
            'checksum_valid' => true,
            'carriers' => [
                ['code' => 'ruspost', 'name' => 'Почта России', 'match_type' => 'postal_format'],
            ],
        ], $result->toArray());

        $ambiguous = Delivery::detect('RV123456785HK');
        self::assertSame(['cainiao', 'hkpost'], array_column($ambiguous->toArray()['carriers'], 'code'));
        self::assertSame(MatchType::CARRIER_PATTERN, $ambiguous->carriers[0]->matchType);
        self::assertSame(MatchType::POSTAL_FORMAT, $ambiguous->carriers[1]->matchType);

        $numeric = Delivery::detect('0000123456789');
        self::assertSame(TrackingFormat::NUMERIC, $numeric->format);
        self::assertNull($numeric->checksumValid);
        self::assertSame(['boxberry', 'iml'], array_column($numeric->toArray()['carriers'], 'code'));
        self::assertSame(MatchType::CARRIER_PATTERN, $numeric->carriers[0]->matchType);
        self::assertSame(MatchType::NUMERIC_LENGTH, $numeric->carriers[1]->matchType);
        self::assertFalse(Delivery::detect('RR473124828RU')->checksumValid);
        self::assertSame(TrackingFormat::INVALID, Delivery::detect([])->format);
        self::assertSame([], Delivery::detect([])->carriers);
        self::assertSame(TrackingFormat::ALPHANUMERIC, Delivery::detect('abc')->format);
        self::assertSame([], Delivery::detect('abc')->carriers);
        self::assertSame($result->toArray(), json_decode(json_encode($result, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR));
    }

    public function testExtendedCarrierRegistry(): void
    {
        $carrier = Delivery::getCarrierDetails('ruspost');
        self::assertInstanceOf(Carrier::class, $carrier);
        self::assertSame('RU', $carrier->country);
        self::assertSame(CarrierType::POSTAL, $carrier->type);
        self::assertSame('https://www.pochta.ru/', $carrier->website);
        self::assertContains('Russian Post', $carrier->aliases);
        self::assertTrue($carrier->autodetect);
        self::assertSame(Delivery::getCarrier('ruspost'), $carrier->toLegacyArray());
        self::assertCount(111, Delivery::getCarrierDetailsList());
        self::assertNull(Delivery::getCarrierDetails('unknown'));
        self::assertNull(Delivery::getCarrierDetails([]));
        self::assertNull(Delivery::getCarrierDetails('8256ru')->active);

        foreach (Delivery::getCarrierDetailsList() as $item) {
            self::assertSame(Delivery::getCarrier($item->code), $item->toLegacyArray());
        }

        $ru = Delivery::getByCountry('ru');
        self::assertContains('ruspost', array_map(static fn (Carrier $item): string => $item->code, $ru));
        self::assertContains('cdek', array_map(static fn (Carrier $item): string => $item->code, $ru));
        foreach ($ru as $item) {
            self::assertSame('RU', $item->country);
        }

        $postal = Delivery::getByType(CarrierType::POSTAL);
        self::assertNotEmpty($postal);
        self::assertEquals($postal, Delivery::getByType('postal'));
        foreach ($postal as $item) {
            self::assertSame(CarrierType::POSTAL, $item->type);
        }

        self::assertSame([], Delivery::getByCountry('invalid'));
        self::assertSame([], Delivery::getByType('invalid'));
        self::assertSame([], Delivery::getByType([]));
    }

    public function testTrackingLinks(): void
    {
        self::assertSame('https://www.pochta.ru/tracking#RR473124829RU', Delivery::getTrackingUrl('ruspost', ' rr 473124829 ru '));
        self::assertSame('https://www.cdek.ru/ru/tracking/', Delivery::getTrackingUrl('cdek', '1234567890'));
        self::assertNull(Delivery::getTrackingUrl('ruspost', []));
        self::assertNull(Delivery::getTrackingUrl('unknown', '1234567890'));
        self::assertNull(Delivery::getTrackingUrl('8256ru', '1234567890'));
    }

    public function testExpandedCarrierDetection(): void
    {
        $cases = [
            ['1Z123ABC4567890123', 'ups', MatchType::CARRIER_PATTERN],
            ['1234567890123456', 'evri', MatchType::NUMERIC_LENGTH],
            ['123456789012345678901234', 'inpost', MatchType::NUMERIC_LENGTH],
            ['EE473124829TH', 'thailandpost', MatchType::POSTAL_FORMAT],
            ['RR473124829TH', 'thailandpost', MatchType::POSTAL_FORMAT],
        ];

        foreach ($cases as [$track, $code, $type]) {
            self::assertSame([$code], Delivery::getService($track));
            self::assertSame([$code], Delivery::getService(strtolower($track)));
            self::assertTrue(Delivery::validate($track, $code));
            self::assertTrue(Delivery::supportsAutoDetection($code));
            $result = Delivery::detect($track);
            self::assertCount(1, $result->carriers);
            self::assertSame($code, $result->carriers[0]->carrier->code);
            self::assertSame($type, $result->carriers[0]->matchType);
        }

        self::assertFalse(Delivery::validate('1Z123ABC456789012', 'ups'));
        self::assertFalse(Delivery::validate('123456789012345', 'evri'));
        self::assertFalse(Delivery::validate('12345678901234567890123', 'inpost'));
        self::assertFalse(Delivery::validate('RR473124829RU', 'thailandpost'));
        self::assertTrue(Delivery::validateS10('RR473124829TH'));

        // DPD's 14-digit format is deliberately not added to legacy detection.
        self::assertSame(['ruspost'], Delivery::getService('12345678901234'));
        self::assertFalse(Delivery::supportsAutoDetection('dpd'));
        self::assertFalse(Delivery::validate('12345678901234', 'dpd'));
    }

    public function testCarrierCatalogueRefresh(): void
    {
        $boxberry = Delivery::getCarrierDetails('boxberry');
        self::assertNotNull($boxberry);
        self::assertFalse($boxberry->active);
        self::assertSame('Boxberry', $boxberry->name);
        self::assertTrue($boxberry->autodetect);
        self::assertSame(['boxberry', 'iml'], Delivery::getService('0000123456789'));

        $evri = Delivery::getCarrierDetails('evri');
        self::assertNotNull($evri);
        self::assertContains('Hermes UK', $evri->aliases);
        self::assertSame('GB', $evri->country);
        self::assertTrue($evri->active);

        $yandex = Delivery::getCarrierDetails('yandexdelivery');
        self::assertNotNull($yandex);
        self::assertSame('RU', $yandex->country);
        self::assertFalse($yandex->autodetect);
        self::assertSame('https://dostavka.yandex.ru/ndd/tracking/', $yandex->trackingUrl);
        self::assertFalse(Delivery::exists('Hermes UK'));
        self::assertSame('DHL Global Mail', Delivery::getInfo('dhlglobalmail'));

        self::assertSame('https://www.ups.com/track?loc=EN_EN', Delivery::getTrackingUrl('ups', '1Z123ABC4567890123'));
        self::assertSame('https://fivepost.ru/tracking/', Delivery::getTrackingUrl('5post', '1234567890'));
        self::assertNull(Delivery::getTrackingUrl('ozondelivery', '1234567890'));
    }

    public function testLocalisedNamesAndSearch(): void
    {
        self::assertSame('Почта России', Delivery::getInfo('ruspost'));
        self::assertSame('Russian Post', Delivery::getInfo('ruspost', 'en'));
        self::assertSame('Russian Post', Delivery::getInfo('ruspost', 'EN_us'));
        self::assertSame('Почта России', Delivery::getInfo('ruspost', 'ru-RU'));
        self::assertSame('Почта России', Delivery::getInfo('ruspost', 'de'));
        self::assertSame('', Delivery::getInfo('missing', 'en'));
        self::assertSame('CDEK', Delivery::getInfo('cdek', 'en'));
        self::assertSame('СДЭК', Delivery::getInfo('cdek', 'ru'));
        self::assertSame(['evri'], array_column(Delivery::search('hermes'), 'code'));
        self::assertSame(['cdek'], array_column(Delivery::search('сдэк'), 'code'));
        self::assertSame(['ruspost'], array_column(Delivery::search('russian post'), 'code'));
        self::assertContains('dhl', array_column(Delivery::search('DHL'), 'code'));
        self::assertContains('dhlglobalmail', array_column(Delivery::search('DHL'), 'code'));
        self::assertSame([], Delivery::search('.*'));
        self::assertSame([], Delivery::search([]));
        self::assertSame([], Delivery::search(''));
        self::assertSame([], Delivery::search("\xFF"));
        self::assertFalse(Delivery::exists('Hermes UK'));

        foreach (Delivery::getCarriers() as $carrier) {
            self::assertNotEmpty(Delivery::getInfo($carrier['code'], 'en'));
            self::assertSame($carrier['name'], Delivery::getInfo($carrier['code'], 'ru'));
        }
    }

    public function testStrictS10Details(): void
    {
        $details = Delivery::parseS10Details(' rr 473124829 ru ');
        self::assertNotNull($details);
        self::assertSame(\Webjob\Enums\PostalServiceType::REGISTERED_MAIL, $details->serviceType);
        self::assertTrue($details->countryCodeValid);
        self::assertTrue($details->isStrictlyValid());
        self::assertSame('registered_mail', $details->toArray()['service_type']);

        self::assertTrue(Delivery::validateS10Strict('RR473124829RU'));
        self::assertFalse(Delivery::validateS10Strict('RR473124828RU'));
        self::assertFalse(Delivery::validateS10Strict('RR473124829ZZ'));
        self::assertFalse(Delivery::validateS10Strict('AA473124829RU'));
        self::assertTrue(Delivery::validateS10('AA473124829RU'));
        self::assertFalse(Delivery::validateS10Strict('ZA473124829RU'));
        self::assertTrue(Delivery::validateS10Strict('ZA473124829RU', allowRestricted: true));
        self::assertFalse(Delivery::validateS10Strict('QQ473124829RU', allowRestricted: true));
        self::assertTrue(Delivery::validateS10Strict('QM473124829RU'));
        self::assertTrue(Delivery::parseS10Details('EX473124829RU')?->requiresAgreement);
        self::assertFalse(Delivery::parseS10Details('EE473124829RU')?->requiresAgreement);
        self::assertNull(Delivery::parseS10Details('123456'));
        self::assertTrue(Delivery::validateS10('ZZ473124829ZZ'));

        $result = Delivery::detect('RR473124829RU');
        self::assertSame($details->toArray(), $result->s10?->toArray());
        self::assertSame($details->toArray(), $result->toDetailedArray()['s10']);
        self::assertSame(['tracking_number', 'format', 'checksum_valid', 'carriers'], array_keys($result->toArray()));
        self::assertNull(Delivery::detect('123456')->s10);
        self::assertNull(Delivery::detect([])->s10);
    }

    public function testCombinedFiltersAndExport(): void
    {
        self::assertSame(['boxberry'], array_column(Delivery::getInactiveCarriers(), 'code'));
        self::assertCount(92, Delivery::getAutoDetectableCarriers());
        self::assertCount(19, Delivery::getManualCarriers());
        $active = Delivery::getActiveCarriers();
        foreach ($active as $item) {
            self::assertTrue($item->active);
        }
        $filtered = Delivery::filterCarriers(country: 'ru', type: CarrierType::COURIER, active: true);
        self::assertNotEmpty($filtered);
        foreach ($filtered as $item) {
            self::assertSame('RU', $item->country);
            self::assertSame(CarrierType::COURIER, $item->type);
            self::assertTrue($item->active);
        }
        self::assertSame(
            array_map(static fn (Carrier $item): array => $item->toLegacyArray(), $filtered),
            Delivery::getCarriers(country: 'ru', type: 'courier', active: true),
        );
        self::assertSame([], Delivery::filterCarriers(country: [], type: 'postal'));
        self::assertSame([], Delivery::getCarriers(type: 'invalid'));
        $export = json_decode(Delivery::exportJson('en'), true, 512, JSON_THROW_ON_ERROR);
        self::assertCount(111, $export);
        self::assertSame('4px', $export[0]['code']);
        self::assertSame('Russian Post', array_column($export, 'name', 'code')['ruspost']);
        self::assertSame(Delivery::getCarrierDetails('ruspost')?->toArray(), array_column(
            json_decode(Delivery::exportJson(), true, 512, JSON_THROW_ON_ERROR),
            null,
            'code',
        )['ruspost']);
    }

    public function testBestAndBatchDetection(): void
    {
        self::assertSame('ups', Delivery::detectBest('1Z123ABC4567890123')?->carrier->code);
        self::assertSame('ruspost', Delivery::detectBest('RR473124829RU')?->carrier->code);
        self::assertNull(Delivery::detectBest('RR473124828RU'));
        self::assertNull(Delivery::detectBest('RV123456785HK'));
        self::assertNull(Delivery::detectBest('1234567890123456'));
        self::assertNull(Delivery::detectBest('1234567890'));
        self::assertNull(Delivery::detectBest('ABR123456789'));
        self::assertNull(Delivery::detectBest('unknown'));
        $tracks = ['RR473124829RU', '1Z123ABC4567890123', [], 'RR473124829RU'];
        $batch = Delivery::detectBatch($tracks);
        self::assertCount(4, $batch);
        self::assertEquals(Delivery::detect($tracks[0]), $batch[0]);
        self::assertEquals($batch[0], $batch[3]);
        self::assertSame(TrackingFormat::INVALID, $batch[2]->format);
        $generator = static function (): iterable {
            yield 'a' => 'RR473124829RU';
            yield 'a' => '1Z123ABC4567890123';
        };
        self::assertCount(2, Delivery::detectBatch($generator()));
        self::assertSame([], Delivery::detectBatch([]));
    }

    public function testCustomCarrierLifecycle(): void
    {
        try {
            Delivery::registerCarrier(
                code: 'custom',
                name: 'Custom Express',
                patterns: ['/^CUSTOM[0-9]{10}$/'],
                country: 'ru',
                type: CarrierType::COURIER,
                aliases: ['Example Courier'],
                active: true,
            );
            self::assertSame(112, Delivery::count());
            self::assertSame('custom', Delivery::getCarriers()[111]['code']);
            self::assertSame(['custom'], Delivery::getService('CUSTOM0123456789'));
            self::assertTrue(Delivery::validate('CUSTOM0123456789', 'custom'));
            self::assertSame('custom', Delivery::detectBest('CUSTOM0123456789')?->carrier->code);
            self::assertSame('Custom Express', Delivery::getInfo('custom', 'en'));
            self::assertSame(['custom'], array_column(Delivery::search('Example Courier'), 'code'));
            self::assertContains('custom', array_column(Delivery::getByCountry('RU'), 'code'));
            self::assertFalse(Delivery::unregisterCarrier('ruspost'));
            self::assertTrue(Delivery::unregisterCarrier('custom'));
            self::assertFalse(Delivery::unregisterCarrier('custom'));
            self::assertSame([], Delivery::getService('CUSTOM0123456789'));

            Delivery::registerCarrier('manual-custom', 'Manual Custom');
            self::assertFalse(Delivery::supportsAutoDetection('manual-custom'));
            self::assertSame(112, Delivery::count());
        } finally {
            Delivery::resetCustomCarriers();
        }
        self::assertSame(111, Delivery::count());
        self::assertFalse(Delivery::exists('manual-custom'));
    }

    public function testCustomCarrierRejection(): void
    {
        foreach ([
            ['ruspost', 'Duplicate', [], null],
            ['123', 'Numeric', [], null],
            ['INVALID', 'Uppercase', [], null],
            ['test', '', [], null],
            ['test', 'Bad regex', ['/[/'], null],
            ['test', 'Bad country', [], 'ZZ'],
            ['test', 'Bad pattern type', [false], null],
        ] as [$code, $name, $patterns, $country]) {
            $rejected = false;
            try {
                Delivery::registerCarrier($code, $name, $patterns, $country);
            } catch (\InvalidArgumentException) {
                $rejected = true;
            }
            self::assertTrue($rejected, $code);
        }
        self::assertSame(111, Delivery::count());
    }

    public function testReadonlyDataObjects(): void
    {
        self::assertTrue((new \ReflectionClass(Carrier::class))->isReadOnly());
        self::assertTrue((new \ReflectionClass(DetectionResult::class))->isReadOnly());
        self::assertTrue((new \ReflectionClass(\Webjob\Data\CarrierMatch::class))->isReadOnly());
    }

    public function testCarrierChecksums(): void
    {
        foreach ([
            ['1Z963V54DK46309411', 'ups', 'ups_1z'],
            ['9212391234567812345670', 'usps', 'usps_impb_pic'],
            ['93' . str_repeat('0', 24), 'usps', 'usps_impb_pic'],
            ['986578788855', 'fedex', 'fedex_express_12'],
            ['RR473124829RU', 'ruspost', 'upu_s10'],
        ] as [$track, $code, $scheme]) {
            $checksum = Delivery::inspectChecksum($track, $code);
            self::assertSame($scheme, $checksum?->scheme);
            self::assertTrue(Delivery::validateChecksum($track, $code));
            self::assertSame($checksum?->expected, $checksum?->actual);
            $offset = $scheme === 'upu_s10' ? 10 : strlen($track) - 1;
            $wrong = substr_replace($track, (string) (((int) $track[$offset] + 1) % 10), $offset, 1);
            self::assertFalse(Delivery::validateChecksum($wrong, $code));
            self::assertFalse(Delivery::inspectChecksum($wrong, $code)?->jsonSerialize()['valid']);
        }

        self::assertTrue(Delivery::validateChecksum('RR473124829RU', 's10'));
        self::assertNull(Delivery::validateChecksum('RR473124829RU', 'usps'));
        self::assertNull(Delivery::validateChecksum('1234567890123456789012', 'fedex'));
        self::assertNull(Delivery::validateChecksum('1Z963V54DK4630941A', 'ups'));
        self::assertNull(Delivery::validateChecksum('123', 'unknown'));
        self::assertNull(Delivery::validateChecksum([], 'ups'));
        self::assertTrue((new \ReflectionClass(\Webjob\Data\ChecksumResult::class))->isReadOnly());
    }

    public function testEnhancedDetection(): void
    {
        self::assertFalse(Delivery::validate('986578788855', 'fedex'));
        self::assertTrue(Delivery::validateAdvanced('986578788855', 'fedex'));
        self::assertContains('fedex', array_column(Delivery::detect('986578788855', enhanced: true)->toArray()['carriers'], 'code'));
        self::assertTrue(Delivery::validateAdvanced('T1234567890', 'ups'));
        self::assertTrue(Delivery::validateAdvanced('12345678901234', 'dpd'));
        self::assertTrue(Delivery::validateAdvanced('ZB473124829HK', 'hkpost'));
        self::assertFalse(Delivery::validate('ZB473124829HK', 'hkpost'));

        $canada = Delivery::detect('1234567890123456', country: 'ca');
        self::assertSame(['canadapost'], array_column($canada->toArray()['carriers'], 'code'));
        self::assertSame([], Delivery::detect('1234567890123456', country: 'ZZ')->carriers);
        self::assertSame([], Delivery::detect('1234567890123456', country: [])->carriers);

        $usps = Delivery::detect('9212391234567812345670', enhanced: true);
        self::assertSame('usps', $usps->carriers[0]->carrier->code);
        self::assertTrue($usps->carriers[0]->checksum?->isValid());
        self::assertNull($usps->checksumValid);
        self::assertTrue($usps->toDetailedArray()['carriers'][0]['checksum']['valid']);
        self::assertSame(['code', 'name', 'match_type'], array_keys($usps->toArray()['carriers'][0]));
        self::assertSame('fedex', Delivery::detect('9212391234567812345671', enhanced: true)->carriers[0]->carrier->code);
        self::assertSame('ups', Delivery::detectBest('1Z963V54DK46309411', enhanced: true)?->carrier->code);
        self::assertNull(Delivery::detectBest('1Z963V54DK46309412', enhanced: true));
        self::assertNull(Delivery::detectBest('1Z963V54DK4630941A', enhanced: true));
        self::assertNull(Delivery::detectBest('986578788855', enhanced: true));
    }

    public function testPatternIndexParity(): void
    {
        $tracks = array_column(require __DIR__ . '/fixtures/tracking.php', 0);
        for ($i = 1; $i <= 500; ++$i) {
            $length = $i % 35 + 1;
            $tracks[] = strtoupper(substr(hash('sha256', (string) $i), 0, $length));
            $tracks[] = substr(str_repeat((string) $i, 35), 0, $length);
        }
        foreach ($tracks as $track) {
            $normalized = Delivery::normalize($track);
            foreach ([false, true] as $enhanced) {
                $expected = [];
                if ($normalized !== '') {
                    foreach (\Webjob\Registry\CarrierRegistry::rules() as $code => $record) {
                        $patterns = $enhanced
                            ? [...$record['patterns'], ...\Webjob\Services\PatternIndex::additionalPatterns($code)]
                            : $record['patterns'];
                        foreach ($patterns as $pattern) {
                            if (preg_match($pattern, $normalized) === 1) {
                                $expected[] = $code;
                                break;
                            }
                        }
                    }
                }
                if (!$enhanced) {
                    self::assertSame($expected, Delivery::getService($track), $track);
                }
                $actual = array_column(Delivery::detect($track, enhanced: $enhanced)->toArray()['carriers'], 'code');
                sort($expected);
                sort($actual);
                self::assertSame($expected, $actual, $track);
            }
        }
    }

    public function testCacheInvalidationAndStream(): void
    {
        $carrier = Delivery::getCarrierDetails('ups');
        self::assertSame($carrier, Delivery::getCarrierDetails('ups'));
        self::assertSame([], Delivery::getService('XXCUSTOMXX'));
        try {
            Delivery::registerCarrier('custom-index', 'Custom index', ['/CUSTOM/']);
            self::assertSame(['custom-index'], Delivery::getService('XXCUSTOMXX'));
            self::assertSame('custom-index', Delivery::detect('XXCUSTOMXX', enhanced: true)->carriers[0]->carrier->code);
            self::assertTrue(Delivery::unregisterCarrier('custom-index'));
            self::assertSame([], Delivery::getService('XXCUSTOMXX'));
            Delivery::registerCarrier('custom-index', 'Custom index', ['/CUSTOM/']);
            self::assertSame(['custom-index'], Delivery::getService('XXCUSTOMXX'));
        } finally {
            Delivery::resetCustomCarriers();
        }
        self::assertSame([], Delivery::getService('XXCUSTOMXX'));

        $consumed = 0;
        $tracks = static function () use (&$consumed): iterable {
            foreach (['986578788855', '986578788855', null] as $track) {
                ++$consumed;
                yield 'same' => $track;
            }
        };
        $stream = Delivery::detectStream($tracks(), enhanced: true);
        self::assertSame(0, $consumed);
        self::assertSame('986578788855', $stream->current()->trackingNumber);
        self::assertSame(1, $consumed);
        $results = iterator_to_array($stream, false);
        self::assertCount(3, $results);
        self::assertSame(3, $consumed);
        self::assertEquals($results[0], $results[1]);
        self::assertEquals($results, Delivery::detectBatch($tracks(), enhanced: true));
        self::assertSame(TrackingFormat::INVALID, $results[2]->format);
    }

    public function testInputLimits(): void
    {
        self::assertSame(str_repeat('A', 1024), Delivery::normalize(str_repeat('A', 1024)));
        self::assertSame('', Delivery::normalize(str_repeat('A', 1025)));
        self::assertSame('', Delivery::normalize(str_repeat(' ', 16384) . 'A'));
        self::assertSame('A', Delivery::normalize(str_repeat(' ', 16383) . 'A'));
    }

    public function testOptionsReasonsAndLegacyAliases(): void
    {
        $options = new \Webjob\Delivery\Data\DetectionOptions(
            country: 'us',
            activeOnly: true,
            requireValidChecksum: true,
        );
        self::assertSame('US', $options->country);
        $result = Delivery::detectWithOptions('9212391234567812345670', $options);
        self::assertInstanceOf(\Webjob\Delivery\Data\DetectionResult::class, $result);
        self::assertInstanceOf(DetectionResult::class, $result);
        self::assertCount(1, $result->carriers);
        self::assertSame('usps', $result->carriers[0]->carrier->code);
        self::assertContains(\Webjob\Delivery\Enums\MatchReason::CHECKSUM_VALID, $result->carriers[0]->reasons);
        self::assertContains(\Webjob\Delivery\Enums\MatchReason::COUNTRY_MATCH, $result->carriers[0]->reasons);
        self::assertContains('pattern_match', $result->toDetailedArray()['carriers'][0]['reasons']);
        self::assertSame([], Delivery::detectWithOptions('9212391234567812345671', $options)->carriers);
        self::assertSame([], Delivery::detectWithOptions('12345678901234', $options)->carriers);
        self::assertSame(CarrierType::POSTAL, \Webjob\Delivery\Enums\CarrierType::POSTAL);
        self::assertInstanceOf(Carrier::class, Delivery::getCarrierDetails('usps'));
        $match = Delivery::detect('1Z963V54DK46309411', enhanced: true)->carriers[0];
        self::assertContains(\Webjob\Delivery\Enums\MatchReason::PREFIX_MATCH, $match->reasons);
        self::assertContains(\Webjob\Delivery\Enums\MatchReason::LENGTH_MATCH, $match->reasons);
        self::assertSame(['code', 'name', 'match_type'], array_keys($match->toArray()));
        self::assertTrue((new \ReflectionClass(\Webjob\Delivery\Data\DetectionOptions::class))->isReadOnly());

        try {
            new \Webjob\Delivery\Data\DetectionOptions(country: 'ZZ');
            self::assertTrue(false);
        } catch (\InvalidArgumentException) {
            self::assertTrue(true);
        }
    }

    public function testScopedRegistryAndPcreLimits(): void
    {
        try {
            Delivery::registerCarrier('outer', 'Outer', ['/OUTER/']);
            $value = Delivery::withCustomCarriers(static function (): string {
                self::assertFalse(Delivery::exists('outer'));
                Delivery::registerCarrier('inner', 'Inner', ['/INNER/'], active: true);
                self::assertSame(['inner'], Delivery::getService('INNER'));
                Delivery::withCustomCarriers(static function (): void {
                    self::assertTrue(Delivery::exists('inner'));
                    Delivery::registerCarrier('nested', 'Nested');
                }, inherit: true);
                self::assertFalse(Delivery::exists('nested'));

                return 'done';
            });
            self::assertSame('done', $value);
            self::assertTrue(Delivery::exists('outer'));
            self::assertFalse(Delivery::exists('inner'));
            try {
                Delivery::withCustomCarriers(static function (): never {
                    Delivery::registerCarrier('failing', 'Failing');
                    throw new \RuntimeException('scope');
                });
            } catch (\RuntimeException $exception) {
                self::assertSame('scope', $exception->getMessage());
            }
            self::assertTrue(Delivery::exists('outer'));
            self::assertFalse(Delivery::exists('failing'));

            $backtrack = ini_get('pcre.backtrack_limit');
            $recursion = ini_get('pcre.recursion_limit');
            Delivery::registerCarrier('complex', 'Complex', ['/^(A+)+$/']);
            self::assertFalse(Delivery::validate(str_repeat('A', 500) . 'B', 'complex'));
            self::assertTrue(Delivery::validate('AAA', 'complex'));
            self::assertSame($backtrack, ini_get('pcre.backtrack_limit'));
            self::assertSame($recursion, ini_get('pcre.recursion_limit'));
            // Historic custom code remains legal; s10 in the checksum API is a scheme identifier.
            Delivery::registerCarrier('s10', 'Custom name', ['/CUSTOMS10/']);
            self::assertSame(['s10'], Delivery::getService('CUSTOMS10'));
            self::assertTrue(Delivery::validateChecksum('RR473124829RU', 's10'));
        } finally {
            Delivery::resetCustomCarriers();
        }
    }

    public function testCatalogueIntegrity(): void
    {
        $records = \Webjob\Delivery\Registry\CarrierRegistry::rules();
        $advanced = require __DIR__ . '/../src/Delivery/Resources/Carriers/advanced.php';
        $ru = require __DIR__ . '/../src/Delivery/Resources/Lang/ru.php';
        $en = require __DIR__ . '/../src/Delivery/Resources/Lang/en.php';
        self::assertCount(111, $records);
        self::assertCount(111, $ru);
        self::assertCount(111, $en);
        self::assertSame(102, array_sum(array_map(static fn (array $record): int => count($record['patterns']), $records)));
        self::assertSame(7, array_sum(array_map('count', $advanced)));
        foreach ($records as $code => $record) {
            self::assertTrue(isset($ru[$code], $en[$code]));
            self::assertTrue(preg_match('//u', $ru[$code]) === 1 && preg_match('//u', $en[$code]) === 1);
            foreach ([...$record['patterns'], ...($advanced[$code] ?? [])] as $pattern) {
                self::assertTrue(preg_match($pattern, '') !== false, $code);
            }
            $carrier = Delivery::getCarrierDetails($code);
            self::assertNotNull($carrier);
            if ($carrier->country !== null) {
                self::assertTrue(\Webjob\Delivery\Services\CountryCodes::contains($carrier->country), $code);
            }
            foreach ([$carrier->website, $carrier->trackingUrl] as $url) {
                if ($url !== null) {
                    self::assertTrue(filter_var(str_replace('{tracking_number}', 'TEST', $url), FILTER_VALIDATE_URL) !== false, $code);
                    self::assertTrue(in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true), $code);
                }
            }
        }
        foreach (array_keys($advanced) as $code) {
            self::assertTrue(isset($records[$code]), $code);
        }
    }
}
