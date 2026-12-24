<?php

declare(strict_types=1);

use Webjob\Delivery\Enums\CarrierType;

return [
    '4px' => [
        'name' => '4PX Express',
        'patterns' => ['/^P000000([0-9]{6})$/iu'],
        'type' => CarrierType::LOGISTICS,
        'website' => 'https://track.4px.com/?locale=en',
        'tracking_url' => 'https://track.4px.com/?locale=en',
        'aliases' => ['4PX'],
        'active' => true,
    ],
    'cainiao' => [
        'name' => 'Aliexpress Standard Shipping',
        'patterns' => [
            '/^AECA([0-9]{10})RU2$/iu',
            '/^(ZA)([0-9]{9})LV$/iu',
            '/^(RV|UA|ZA|ZH|ZN)([0-9]{9})HK$/iu',
            '/^(LP)([0-9]{14})$/iu',
        ],
        'type' => CarrierType::MARKETPLACE,
        'aliases' => ['Cainiao', 'AliExpress Standard Shipping'],
        'website' => 'https://global.cainiao.com/',
        'tracking_url' => 'https://global.cainiao.com/',
        'active' => true,
    ],
    'amazon' => [
        'name' => 'Amazon Logistics',
        'patterns' => ['/^TBA([0-9]{12})$/iu'],
        'type' => CarrierType::MARKETPLACE,
    ],
    '8256ru' => [
        'name' => 'BEL',
        'patterns' => ['/^BELLY([0-9]{10})YQ$/iu'],
        'type' => CarrierType::UNKNOWN,
    ],
    'dhl' => [
        'name' => 'DHL Express',
        'patterns' => [
            '/^559([0-9]{7})$/iu',
            '/^228([0-9]{7})$/iu',
        ],
        'type' => CarrierType::COURIER,
        'website' => 'https://www.dhl.com/',
        'tracking_url' => 'https://www.dhl.com/de-de/home/tracking.html',
        'aliases' => ['DHL'],
        'active' => true,
    ],
    'dhlglobalmail' => [
        'name' => 'DHL Global Mail',
        'patterns' => ['/^R(S|X)([0-9]{9})DE$/iu'],
        'type' => CarrierType::LOGISTICS,
        'website' => 'https://www.dhl.com/',
        'tracking_url' => 'https://ecommerceportal.dhl.com/track/pages/customer/trackItNowPublic.xhtml?locale=en',
        'aliases' => ['DHL eCommerce'],
    ],
    'fedex' => [
        'name' => 'FedEx',
        'patterns' => [
            '/^([0-9]{22})$/iu',
            '/^639([0-9]{9})$/iu',
        ],
        'type' => CarrierType::COURIER,
        'website' => 'https://www.fedex.com/',
        'tracking_url' => 'https://www.fedex.com/fedextrack/?trknbr={tracking_number}',
    ],
    'iml' => [
        'name' => 'IML',
        'patterns' => ['/^([0-9]{13})$/iu'],
        'type' => CarrierType::LOGISTICS,
    ],
    'jnet' => [
        'name' => 'J-NET',
        'patterns' => ['/^JNTCU([0-9]{10})YQ$/iu'],
        'type' => CarrierType::LOGISTICS,
    ],
    'joom' => [
        'name' => 'Joom Logistics',
        'patterns' => ['/^(ZJ)([0-9]{9})HK$/iu'],
        'type' => CarrierType::MARKETPLACE,
    ],
    'mailamericas' => [
        'name' => 'MailAmericas',
        'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})MH$/iu'],
        'type' => CarrierType::LOGISTICS,
    ],
    'meestexpress' => [
        'name' => 'Meest Express',
        'patterns' => ['/^(R)([A-Z]{1})([0-9]{9})MG$/iu'],
        'type' => CarrierType::COURIER,
    ],
    'pony' => [
        'name' => 'Pony Express',
        'patterns' => ['/^PN([0-9]{8})$/iu'],
        'type' => CarrierType::COURIER,
        'website' => 'https://www.ponyexpress.ru/',
        'tracking_url' => 'https://www.ponyexpress.ru/',
        'aliases' => ['PONY EXPRESS'],
        'active' => true,
    ],
    'qwintry' => [
        'name' => 'Qwintry Logistics',
        'patterns' => ['/^QR([0-9]{8})$/iu'],
        'type' => CarrierType::LOGISTICS,
    ],
    'sypost' => [
        'name' => 'SunYou',
        'patterns' => [
            '/^SYLLD([0-9]{8})$/iu',
            '/^SY([0-9]{11})$/iu',
        ],
        'type' => CarrierType::LOGISTICS,
    ],
    'yanwen' => [
        'name' => 'YANWEN international express',
        'patterns' => ['/^(UB|UD|UG|UR|VR)([0-9]{9})YP$/iu'],
        'type' => CarrierType::LOGISTICS,
    ],
    'yuntrack' => [
        'name' => 'Yun Express',
        'patterns' => ['/^YT([0-9]{16})$/iu'],
        'type' => CarrierType::COURIER,
        'website' => 'https://www.yunexpress.com/',
        'tracking_url' => 'https://www.yunexpress.com/',
        'aliases' => ['YunExpress'],
        'active' => true,
    ],
    'dpd' => [
        'name' => 'DPD',
        'patterns' => [],
        'type' => CarrierType::COURIER,
        'website' => 'https://www.dpd.com/',
        'tracking_url' => 'https://www.dpd.com/de/en/support/recipients/parcel-tracking/',
        'active' => true,
    ],
    'uniuni' => [
        'name' => 'UniUni',
        'patterns' => [],
        'type' => CarrierType::COURIER,
        'website' => 'https://www.uniuni.com/',
        'tracking_url' => 'https://www.uniuni.com/tracking/',
        'active' => true,
    ],
    'jtexpress' => [
        'name' => 'J&T Express',
        'patterns' => [],
        'type' => CarrierType::COURIER,
        'website' => 'https://jtexpress.com/en/',
        'tracking_url' => 'https://www.jtexpress.ph/trajectoryQuery',
        'active' => true,
    ],
    'ninjavan' => [
        'name' => 'Ninja Van',
        'patterns' => [],
        'type' => CarrierType::COURIER,
        'website' => 'https://www.ninjavan.co/',
        'tracking_url' => 'https://www.ninjavan.co/en-sg/international/tracking',
        'active' => true,
    ],
];
