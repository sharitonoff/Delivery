<?php

declare(strict_types=1);

namespace Webjob\Delivery\Services;

use Webjob\Delivery\Data\Carrier;
use Webjob\Delivery\Registry\CarrierRegistry;

final class CarrierCatalogue
{
    /** @var array<string, array<string, string>> */
    private static array $translations = [];

    public static function name(Carrier $carrier, mixed $locale = null): string
    {
        if (!is_string($locale)) {
            return $carrier->name;
        }

        $locale = strtolower(str_replace('_', '-', trim($locale)));
        $locale = explode('-', $locale, 2)[0];

        if (!in_array($locale, ['ru', 'en'], true)) {
            return $carrier->name;
        }

        if (!isset(self::$translations[$locale])) {
            /** @var array<string, string> $translations */
            $translations = require __DIR__ . '/../Resources/Lang/' . $locale . '.php';
            self::$translations[$locale] = $translations;
        }

        return self::$translations[$locale][$carrier->code] ?? $carrier->name;
    }

    /** @return list<Carrier> */
    public static function search(mixed $query): array
    {
        if (!is_string($query)) {
            return [];
        }

        $query = trim($query);

        if (preg_match('/\A.{1,200}\z/us', $query) !== 1) {
            return [];
        }

        $pattern = '/' . preg_quote($query, '/') . '/iu';
        $matches = [];

        foreach (CarrierRegistry::all() as $carrier) {
            $names = [
                $carrier->code,
                $carrier->name,
                self::name($carrier, 'ru'),
                self::name($carrier, 'en'),
                ...$carrier->aliases,
            ];

            foreach ($names as $name) {
                if (preg_match($pattern, $name) === 1) {
                    $matches[] = $carrier;
                    break;
                }
            }
        }

        return $matches;
    }

    public static function exportJson(mixed $locale = null): string
    {
        $records = [];

        foreach (CarrierRegistry::all() as $carrier) {
            $record = $carrier->toArray();
            $record['name'] = self::name($carrier, $locale);
            $records[] = $record;
        }

        return json_encode($records, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
