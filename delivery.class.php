<?php

namespace Haritonof;

/**
 * Класс определения служб доставки по формату трек-номера.
 *
 * @version 2.2.0
 * @author Sergey Haritonof <info@haritonof.site>
 * @copyright 2025 (c) Sergey Haritonof
 */
class Delivery
{
    /**
     * Единый справочник служб доставки.
     *
     * Порядок записей сохраняет прежний порядок результатов getService().
     * Пустой список patterns означает, что служба доступна по коду,
     * но не определяется автоматически.
     *
     * @var array<string, array{name: string, patterns: list<string>}>
     */
    private const SERVICES = [
        '4px' => [
            'name' => '4PX Express',
            'patterns' => ['/^P000000([0-9]{6})$/iu'],
        ],
        'cainiao' => [
            'name' => 'Aliexpress Standard Shipping',
            'patterns' => [
                '/^AECA([0-9]{10})RU2$/iu',
                '/^(ZA)([0-9]{9})LV$/iu',
                '/^(RV|UA|ZA|ZH|ZN)([0-9]{9})HK$/iu',
                '/^(LP)([0-9]{14})$/iu',
            ],
        ],
        'amazon' => [
            'name' => 'Amazon Logistics',
            'patterns' => ['/^TBA([0-9]{12})$/iu'],
        ],
        '8256ru' => [
            'name' => 'BEL',
            'patterns' => ['/^BELLY([0-9]{10})YQ$/iu'],
        ],
        'boxberry' => [
            'name' => 'Boxberry',
            'patterns' => [
                '/^0000([0-9]{9})$/iu',
                '/^(ABR|AFOX|AAQ|ALP)([0-9]{9})$/iu',
            ],
        ],
        'chinaems' => [
            'name' => 'China EMS ePacket',
            'patterns' => ['/^(A|E|L)([A-Z]{1})([0-9]{9})CN$/iu'],
        ],
        'correoargentino' => [
            'name' => 'Correo Argentino',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})AR$/iu'],
        ],
        'dhl' => [
            'name' => 'DHL Express',
            'patterns' => [
                '/^559([0-9]{7})$/iu',
                '/^228([0-9]{7})$/iu',
            ],
        ],
        'dhlglobalmail' => [
            'name' => 'DHL Global Mail',
            'patterns' => ['/^R(S|X)([0-9]{9})DE$/iu'],
        ],
        'rusdpd' => [
            'name' => 'DPD в России',
            'patterns' => ['/^RU00([0-9]{7})$/iu'],
        ],
        'fedex' => [
            'name' => 'FedEx',
            'patterns' => [
                '/^([0-9]{22})$/iu',
                '/^639([0-9]{9})$/iu',
            ],
        ],
        'iml' => [
            'name' => 'IML',
            'patterns' => ['/^([0-9]{13})$/iu'],
        ],
        'jnet' => [
            'name' => 'J-NET',
            'patterns' => ['/^JNTCU([0-9]{10})YQ$/iu'],
        ],
        'joom' => [
            'name' => 'Joom Logistics',
            'patterns' => ['/^(ZJ)([0-9]{9})HK$/iu'],
        ],
        'mailamericas' => [
            'name' => 'MailAmericas',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})MH$/iu'],
        ],
        'meestexpress' => [
            'name' => 'Meest Express',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})MG$/iu'],
        ],
        'pony' => [
            'name' => 'Pony Express',
            'patterns' => ['/^PN([0-9]{8})$/iu'],
        ],
        'postnorddk' => [
            'name' => 'Postnord Denmark',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})DK$/iu'],
        ],
        'qwintry' => [
            'name' => 'Qwintry Logistics',
            'patterns' => ['/^QR([0-9]{8})$/iu'],
        ],
        'sypost' => [
            'name' => 'SunYou',
            'patterns' => [
                '/^SYLLD([0-9]{8})$/iu',
                '/^SY([0-9]{11})$/iu',
            ],
        ],
        'yanwen' => [
            'name' => 'YANWEN international express',
            'patterns' => ['/^(UB|UD|UG|UR|VR)([0-9]{9})YP$/iu'],
        ],
        'yuntrack' => [
            'name' => 'Yun Express',
            'patterns' => ['/^YT([0-9]{16})$/iu'],
        ],
        'evropochta' => [
            'name' => 'Европочта',
            'patterns' => ['/^BY([0-9]{12})$/iu'],
        ],
        'australiapost' => [
            'name' => 'Почта Австралии',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})AU$/iu'],
        ],
        'austrianpost' => [
            'name' => 'Почта Австрии',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})AT$/iu'],
        ],
        'azerpost' => [
            'name' => 'Почта Азербайджана',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})AZ$/iu'],
        ],
        'albanianpost' => [
            'name' => 'Почта Албании',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})AL$/iu'],
        ],
        'haypost' => [
            'name' => 'Почта Армении',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})AM$/iu'],
        ],
        'belpost' => [
            'name' => 'Почта Беларуси',
            'patterns' => ['/^(C|R|U)([A-Z]{1})([0-9]{9})BY$/iu'],
        ],
        'bpost' => [
            'name' => 'Почта Бельгии',
            'patterns' => ['/^(C|R|U)([A-Z]{1})([0-9]{9})BE$/iu'],
        ],
        'bgpost' => [
            'name' => 'Почта Болгарии',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})BG$/iu'],
        ],
        'postaba' => [
            'name' => 'Почта Боснии и Герцеговины',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})BA$/iu'],
        ],
        'brazilcorreios' => [
            'name' => 'Почта Бразилии',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})BR$/iu'],
        ],
        'royalmail' => [
            'name' => 'Почта Великобритании',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})GB$/iu'],
        ],
        'magyarposta' => [
            'name' => 'Почта Венгрии',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})HU$/iu'],
        ],
        'vnpost' => [
            'name' => 'Почта Вьетнама',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})VN$/iu'],
        ],
        'deutschepost' => [
            'name' => 'Почта Германии',
            'patterns' => [
                '/^(C|E)([A-Z]{1})([0-9]{9})DE$/iu',
                '/^R([A-RT-WYZ]{1})([0-9]{9})DE$/iu',
            ],
        ],
        'hkpost' => [
            'name' => 'Почта Гонконга',
            'patterns' => [
                '/^R([A-Z]{1})([0-9]{9})HK$/iu',
                '/^Z(B-IK-Z)([0-9]{9})HK$/iu',
            ],
        ],
        'eltacourier' => [
            'name' => 'Почта Греции',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})GR$/iu'],
        ],
        'georgianpost' => [
            'name' => 'Почта Грузии',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})GE$/iu'],
        ],
        'israelpost' => [
            'name' => 'Почта Израиля',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})IL$/iu'],
        ],
        'indonesiaint' => [
            'name' => 'Почта Индонезии',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})ID$/iu'],
        ],
        'anpost' => [
            'name' => 'Почта Ирландии',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})IE$/iu'],
        ],
        'islandicpost' => [
            'name' => 'Почта Исландии',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})IS$/iu'],
        ],
        'correoses' => [
            'name' => 'Почта Испании',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})ES$/iu'],
        ],
        'posteitaliane' => [
            'name' => 'Почта Италии',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})IT$/iu'],
        ],
        'kazpochta' => [
            'name' => 'Почта Казахстана',
            'patterns' => ['/^(AP|CO|CP|EE|EL|IA|RR|RW)([0-9]{9})KZ$/iu'],
        ],
        'canadapost' => [
            'name' => 'Почта Канады',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})CA$/iu'],
        ],
        'cypruspost' => [
            'name' => 'Почта Кипра',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})CY$/iu'],
        ],
        'kyrgyzpost' => [
            'name' => 'Почта Киргизстана',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})KG$/iu'],
        ],
        'chinapost' => [
            'name' => 'Почта Китая',
            'patterns' => ['/^(C|R|U)([A-Z]{1})([0-9]{9})CN$/iu'],
        ],
        'colombiapost' => [
            'name' => 'Почта Колумбии',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})CO$/iu'],
        ],
        'latvijaspasts' => [
            'name' => 'Почта Латвии',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})LV$/iu'],
        ],
        'libanpost' => [
            'name' => 'Почта Ливана',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})LB$/iu'],
        ],
        'lietuvospastas' => [
            'name' => 'Почта Литвы',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})LT$/iu'],
        ],
        'luxembourgpost' => [
            'name' => 'Почта Люксембурга',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})LU$/iu'],
        ],
        'madagascarpost' => [
            'name' => 'Почта Мадагаскара',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})MG$/iu'],
        ],
        'malaysiapost' => [
            'name' => 'Почта Малайзии',
            'patterns' => ['/^(RQ|UD)([0-9]{9})MY$/iu'],
        ],
        'maltapost' => [
            'name' => 'Почта Мальты',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})MT$/iu'],
        ],
        'postemaroc' => [
            'name' => 'Почта Марокко',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})MA$/iu'],
        ],
        'correosmx' => [
            'name' => 'Почта Мексики',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})MX$/iu'],
        ],
        'postamd' => [
            'name' => 'Почта Молдавии',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})MD$/iu'],
        ],
        'mongolpost' => [
            'name' => 'Почта Монголии',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})MN$/iu'],
        ],
        'postnl' => [
            'name' => 'Почта Нидерландов',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})NL$/iu'],
        ],
        'nzpost' => [
            'name' => 'Почта Новой Зеландии',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})NZ$/iu'],
        ],
        'norwaypost' => [
            'name' => 'Почта Норвегии',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})NO$/iu'],
        ],
        'emiratespost' => [
            'name' => 'Почта ОАЭ',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})AE$/iu'],
        ],
        'omanpost' => [
            'name' => 'Почта Омана',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})OM$/iu'],
        ],
        'pakpost' => [
            'name' => 'Почта Пакистана',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})PK$/iu'],
        ],
        'pocztapolska' => [
            'name' => 'Почта Польши',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})PL$/iu'],
        ],
        'ctt' => [
            'name' => 'Почта Португалии',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})PT$/iu'],
        ],
        'ruspost' => [
            'name' => 'Почта России',
            'patterns' => [
                '/^([0-9]{14})$/iu',
                '/^(C|E|L|R)([A-Z]{1})([0-9]{9})RU$/iu',
            ],
        ],
        'postaromana' => [
            'name' => 'Почта Румынии',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})RO$/iu'],
        ],
        'singaporepost' => [
            'name' => 'Почта Сингапура',
            'patterns' => ['/^(L|R)([A-Z]{1})([0-9]{9})SG$/iu'],
        ],
        'slovenskaposta' => [
            'name' => 'Почта Словакии',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})SK$/iu'],
        ],
        'postaslovenije' => [
            'name' => 'Почта Словении',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})SI$/iu'],
        ],
        'usps' => [
            'name' => 'Почта США',
            'patterns' => ['/^(CF|CH|CJ|CW|EY|EZ|LC|LH|LJ|LK|RU|SX|UA|UJ|UM)([0-9]{9})US$/iu'],
        ],
        'tajikpost' => [
            'name' => 'Почта Таджикистана',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})TJ$/iu'],
        ],
        'pttposta' => [
            'name' => 'Почта Турции',
            'patterns' => ['/^(C|R|U)([A-Z]{1})([0-9]{9})TR$/iu'],
        ],
        'ukrposhta' => [
            'name' => 'Почта Украины',
            'patterns' => ['/^R([A-Z]{1})([0-9]{9})UA$/iu'],
        ],
        'posti' => [
            'name' => 'Почта Финляндии',
            'patterns' => ['/^R([A-Z]{1})([0-9]{9})FI$/iu'],
        ],
        'ceskaposta' => [
            'name' => 'Почта Чехии',
            'patterns' => ['/^R([A-Z]{1})([0-9]{9})CZ$/iu'],
        ],
        'swedenposten' => [
            'name' => 'Почта Швеции',
            'patterns' => ['/^R([A-Z]{1})([0-9]{9})SE$/iu'],
        ],
        'omniva' => [
            'name' => 'Почта Эстонии',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})EE$/iu'],
        ],
        'koreapost' => [
            'name' => 'Почта Южной Кореи',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})KR$/iu'],
        ],
        'japanpost' => [
            'name' => 'Почта Японии',
            'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})JP$/iu'],
        ],
        'sber' => [
            'name' => 'СберЛогистика',
            'patterns' => ['/^RP([0-9]{9})$/iu'],
        ],
        'cdek' => [
            'name' => 'СДЭК',
            'patterns' => ['/^1([0-9]{9})$/iu'],
        ],
        'dellin' => [
            'name' => 'Деловые линии',
            'patterns' => [],
        ],
        'cse' => [
            'name' => 'КурьерСервисЭкспресс',
            'patterns' => [],
        ],
    ];

    /**
     * Нормализует трек-номер и проверяет допустимость его символов.
     *
     * Удаляет пробельные символы (в том числе Unicode), приводит латинские
     * буквы к верхнему регистру и сохраняет ведущие нули строкового номера.
     * Пустые и недопустимые значения возвращаются как пустая строка.
     *
     * @param mixed $track Строковый или целочисленный трек-номер.
     */
    public static function normalize($track = ''): string
    {
        if (!is_string($track) && !is_int($track)) {
            return '';
        }

        $normalized = preg_replace('/[\h\v]+/u', '', (string) $track);

        if ($normalized === null || preg_match('/\A[A-Za-z0-9]+\z/', $normalized) !== 1) {
            return '';
        }

        return strtoupper($normalized);
    }

    /**
     * Возвращает коды всех служб, форматы которых совпадают с трек-номером.
     *
     * Нормализует номер перед определением. Сохраняет прежний порядок
     * результатов и допускает несколько совпадений.
     *
     * @param mixed $track Строковый или целочисленный трек-номер.
     * @return list<string>
     */
    public static function getService($track = ''): array
    {
        $track = self::normalize($track);

        if ($track === '') {
            return [];
        }

        $services = [];

        foreach (self::SERVICES as $code => $service) {
            foreach ($service['patterns'] as $pattern) {
                if (preg_match($pattern, $track) === 1) {
                    $services[] = $code;

                    break;
                }
            }
        }

        return $services;
    }

    /**
     * Возвращает название службы доставки по её коду.
     *
     * Для неизвестного кода возвращает пустую строку.
     *
     * @param string $code Код службы доставки.
     */
    public static function getInfo($code = ''): string
    {
        return self::SERVICES[$code]['name'] ?? '';
    }
}
